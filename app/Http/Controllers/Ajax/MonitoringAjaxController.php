<?php

namespace App\Http\Controllers\Ajax;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Device;
use App\Models\DeviceScreenshot;
use App\Services\AlertService;
use App\Services\GeoLocationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class MonitoringAjaxController extends Controller
{
    public function handle(Request $request): JsonResponse
    {
        $action = (string) $request->query('action', '');
        if (in_array($action, ['summary', 'devices', 'device_list', 'map'], true)) {
            AlertService::syncOfflineStatusesIfDue();
        }

        return match ($action) {
            'summary' => $this->summary(),
            'devices' => $this->devices(),
            'trend' => $this->trend(),
            'device_list' => $this->deviceList(),
            'screenshot' => $this->screenshot($request),
            'history' => $this->history($request),
            'map' => $this->mapDevices(),
            'update_location' => $this->updateLocation($request),
            default => response()->json(['success' => false, 'message' => 'Action tidak dikenal.', 'data' => null], 400),
        };
    }

    private function summary(): JsonResponse
    {
        $avg = DB::selectOne("
            SELECT AVG(latest.cpu_usage) AS avg_cpu,
                   AVG(latest.ram_usage) AS avg_ram,
                   AVG(latest.disk_usage) AS avg_disk
            FROM (
                SELECT dm.device_id, dm.cpu_usage, dm.ram_usage, dm.disk_usage,
                       ROW_NUMBER() OVER (PARTITION BY dm.device_id ORDER BY dm.recorded_at DESC) AS rn
                FROM device_monitoring dm
            ) latest
            WHERE latest.rn = 1
        ");

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => [
                'total_devices' => DB::table('devices')->where('is_active', 1)->count(),
                'online_devices' => DB::table('devices')->where('is_active', 1)->where('status', 'online')->count(),
                'offline_devices' => DB::table('devices')->where('is_active', 1)->where('status', 'offline')->count(),
                'avg_cpu' => round((float) ($avg->avg_cpu ?? 0), 1),
                'avg_ram' => round((float) ($avg->avg_ram ?? 0), 1),
                'avg_disk' => round((float) ($avg->avg_disk ?? 0), 1),
            ],
        ]);
    }

    private function devices(): JsonResponse
    {
        $rows = DB::select("
            SELECT d.id, d.hostname, d.computer_name, d.ip_address, d.status,
                   d.last_seen_at, d.os_name, d.agent_version,
                   latest.cpu_usage, latest.ram_usage, latest.disk_usage,
                   latest.network_upload_kbps, latest.network_download_kbps,
                   latest.internet_speed_mbps, latest.battery_percent,
                   latest.temperature_c, latest.uptime_seconds, latest.recorded_at,
                   latest_screenshot.screenshot_id, latest_screenshot.screenshot_path, latest_screenshot.screenshot_at
            FROM devices d
            LEFT JOIN (
                SELECT dm.device_id, dm.cpu_usage, dm.ram_usage, dm.disk_usage,
                       dm.network_upload_kbps, dm.network_download_kbps,
                       dm.internet_speed_mbps, dm.battery_percent,
                       dm.temperature_c, dm.uptime_seconds, dm.recorded_at,
                       ROW_NUMBER() OVER (PARTITION BY dm.device_id ORDER BY dm.recorded_at DESC) AS rn
                FROM device_monitoring dm
            ) latest ON latest.device_id = d.id AND latest.rn = 1
            LEFT JOIN (
                SELECT ds.id AS screenshot_id, ds.device_id, ds.file_path AS screenshot_path, ds.captured_at AS screenshot_at,
                       ROW_NUMBER() OVER (PARTITION BY ds.device_id ORDER BY ds.captured_at DESC) AS rn
                FROM device_screenshots ds
            ) latest_screenshot ON latest_screenshot.device_id = d.id AND latest_screenshot.rn = 1
            WHERE d.is_active = 1
            ORDER BY CASE WHEN d.status = 'online' THEN 0 ELSE 1 END ASC, latest.recorded_at DESC, d.hostname ASC
            LIMIT 200
        ");

        foreach ($rows as $row) {
            if (! empty($row->screenshot_id)) {
                $row->screenshot_path = route('monitoring.screenshot.file', ['screenshot' => $row->screenshot_id]);
            }
        }

        return response()->json(['success' => true, 'message' => 'OK', 'data' => $rows]);
    }

    private function trend(): JsonResponse
    {
        $rows = DB::select("
            WITH hours AS (
                SELECT 0 AS h UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3
                UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7
                UNION ALL SELECT 8 UNION ALL SELECT 9 UNION ALL SELECT 10 UNION ALL SELECT 11
                UNION ALL SELECT 12 UNION ALL SELECT 13 UNION ALL SELECT 14 UNION ALL SELECT 15
                UNION ALL SELECT 16 UNION ALL SELECT 17 UNION ALL SELECT 18 UNION ALL SELECT 19
                UNION ALL SELECT 20 UNION ALL SELECT 21 UNION ALL SELECT 22 UNION ALL SELECT 23
            )
            SELECT DATE_FORMAT(bucket.ts, '%H:00') AS hour_label,
                   ROUND(AVG(dm.cpu_usage), 1) AS avg_cpu,
                   ROUND(AVG(dm.ram_usage), 1) AS avg_ram,
                   ROUND(AVG(dm.disk_usage), 1) AS avg_disk,
                   ROUND(AVG(dm.internet_speed_mbps), 1) AS avg_network
            FROM (
                SELECT DATE_SUB(DATE_FORMAT(NOW(), '%Y-%m-%d %H:00:00'), INTERVAL h HOUR) AS ts
                FROM hours
            ) AS bucket
            LEFT JOIN device_monitoring dm
                ON dm.recorded_at >= bucket.ts
               AND dm.recorded_at < bucket.ts + INTERVAL 1 HOUR
            GROUP BY bucket.ts, DATE_FORMAT(bucket.ts, '%H:00')
            ORDER BY bucket.ts ASC
        ");

        return response()->json(['success' => true, 'message' => 'OK', 'data' => $rows]);
    }

    private function deviceList(): JsonResponse
    {
        $rows = DB::table('devices')
            ->where('is_active', 1)
            ->select('id', 'hostname', 'computer_name', 'status')
            ->orderByDesc('status')
            ->orderBy('hostname')
            ->get();

        return response()->json(['success' => true, 'message' => 'OK', 'data' => $rows]);
    }

    private function screenshot(Request $request): JsonResponse
    {
        $deviceId = (int) $request->query('device_id', 0);
        if ($deviceId <= 0) {
            return response()->json(['success' => false, 'message' => 'Device ID tidak valid.', 'data' => null], 400);
        }

        $row = DB::table('device_screenshots as ds')
            ->join('devices as d', 'd.id', '=', 'ds.device_id')
            ->where('ds.device_id', $deviceId)
            ->select('ds.id', 'ds.file_path', 'ds.captured_at', 'd.hostname')
            ->orderByDesc('ds.captured_at')
            ->orderByDesc('ds.id')
            ->first();

        if (! $row) {
            return response()->json(['success' => false, 'message' => 'Screenshot tidak ditemukan untuk device ini.', 'data' => null], 404);
        }

        $fullPath = $this->resolveScreenshotFilePath((string) $row->file_path);
        if ($fullPath === null) {
            return response()->json(['success' => false, 'message' => 'Screenshot file tidak ditemukan di server.', 'data' => null], 404);
        }

        $fileUrl = route('monitoring.screenshot.file', ['screenshot' => $row->id]);

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => [
                'id' => $row->id,
                'file_path' => $fileUrl,
                'file_url' => $fileUrl,
                'captured_at' => $row->captured_at,
                'hostname' => $row->hostname,
            ],
        ]);
    }

    public function serveScreenshot(int $screenshot): BinaryFileResponse
    {
        $record = DeviceScreenshot::find($screenshot);
        if (! $record) {
            abort(404);
        }

        $fullPath = $this->resolveScreenshotFilePath((string) $record->file_path);
        if ($fullPath === null) {
            abort(404);
        }

        return response()->file($fullPath, [
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function resolveScreenshotFilePath(string $storedPath): ?string
    {
        $filename = basename(str_replace('\\', '/', $storedPath));
        if ($filename === '' || $filename === '.' || $filename === '..') {
            return null;
        }

        $privatePath = rtrim((string) config('simonpc.screenshots.path', storage_path('app/private/screenshots')), '/\\')
            . DIRECTORY_SEPARATOR . $filename;
        if (is_file($privatePath)) {
            return $privatePath;
        }

        return null;
    }

    private function history(Request $request): JsonResponse
    {
        $deviceId = (int) $request->query('device_id', 0);
        if ($deviceId <= 0) {
            return response()->json(['success' => false, 'message' => 'Device ID tidak valid.', 'data' => null], 400);
        }

        $rawFrom = trim((string) $request->query('from', ''));
        $rawTo = trim((string) $request->query('to', ''));

        $from = $rawFrom !== ''
            ? str_replace('T', ' ', $rawFrom)
            : now()->subHours(24)->format('Y-m-d H:i:s');
        $to = $rawTo !== ''
            ? str_replace('T', ' ', $rawTo)
            : now()->format('Y-m-d H:i:s');

        if (strlen($from) === 16) {
            $from .= ':00';
        }
        if (strlen($to) === 16) {
            $to .= ':59';
        }

        $rows = DB::table('device_monitoring')
            ->where('device_id', $deviceId)
            ->whereBetween('recorded_at', [$from, $to])
            ->select(
                'recorded_at', 'cpu_usage', 'ram_usage', 'disk_usage',
                'network_upload_kbps', 'network_download_kbps', 'internet_speed_mbps',
                'battery_percent', 'temperature_c', 'uptime_seconds'
            )
            ->orderByDesc('recorded_at')
            ->limit(200)
            ->get();

        return response()->json(['success' => true, 'message' => 'OK', 'data' => $rows]);
    }

    private function mapDevices(): JsonResponse
    {
        // Auto-resolve coordinates for active devices that have a public IP but no lat/lng yet (limit 10 per request)
        $missing = Device::where('is_active', true)
            ->whereNull('latitude')
            ->whereNotNull('public_ip')
            ->where('public_ip', '!=', '')
            ->limit(10)
            ->get();

        foreach ($missing as $device) {
            GeoLocationService::syncDeviceLocation($device);
        }

        $rows = DB::select("
            SELECT d.id, d.hostname, d.status, d.ip_address, d.public_ip,
                   d.latitude, d.longitude, d.location_label, d.location_source, d.last_seen_at,
                   d.os_name, e.full_name AS employee_name,
                   latest.cpu_usage, latest.ram_usage, latest.disk_usage
            FROM devices d
            LEFT JOIN employees e ON e.id = d.employee_id
            LEFT JOIN (
                SELECT dm.device_id, dm.cpu_usage, dm.ram_usage, dm.disk_usage,
                       ROW_NUMBER() OVER (PARTITION BY dm.device_id ORDER BY dm.recorded_at DESC) AS rn
                FROM device_monitoring dm
            ) latest ON latest.device_id = d.id AND latest.rn = 1
            WHERE d.is_active = 1
            ORDER BY d.status DESC, d.hostname ASC
        ");

        return response()->json(['success' => true, 'message' => 'OK', 'data' => $rows]);
    }

    private function updateLocation(Request $request): JsonResponse
    {
        if (! $request->isMethod('post')) {
            return response()->json(['success' => false, 'message' => 'Method tidak diizinkan.', 'data' => null], 405);
        }

        $user = $request->user();
        if (! $user || ! $user->hasRole(['super_admin', 'admin'])) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak. Hanya Admin yang dapat mengatur lokasi device.', 'data' => null], 403);
        }

        $deviceId = (int) $request->input('device_id', 0);
        $device = Device::where('id', $deviceId)->where('is_active', true)->first();
        if (! $device) {
            return response()->json(['success' => false, 'message' => 'Device tidak ditemukan.', 'data' => null], 404);
        }

        if ($request->boolean('reset_auto')) {
            $device->update([
                'latitude' => null,
                'longitude' => null,
                'location_label' => null,
                'location_source' => null,
            ]);
            GeoLocationService::syncDeviceLocation($device);
            $device->refresh();

            ActivityLog::record($user->id, $device->id, 'update_device_location', "Reset lokasi otomatis device {$device->hostname}", $request->ip());

            return response()->json([
                'success' => true,
                'message' => 'Lokasi direset ke deteksi otomatis (GPS/IP).',
                'data' => [
                    'id' => $device->id,
                    'latitude' => $device->latitude,
                    'longitude' => $device->longitude,
                    'location_label' => $device->location_label,
                    'location_source' => $device->location_source,
                ],
            ]);
        }

        $lat = $request->input('latitude');
        $lng = $request->input('longitude');
        if (! is_numeric($lat) || ! is_numeric($lng)) {
            return response()->json(['success' => false, 'message' => 'Koordinat latitude dan longitude wajib berupa angka valid.', 'data' => null], 422);
        }

        $latVal = round((float) $lat, 7);
        $lngVal = round((float) $lng, 7);
        if ($latVal < -90 || $latVal > 90 || $lngVal < -180 || $lngVal > 180) {
            return response()->json(['success' => false, 'message' => 'Koordinat di luar rentang valid (-90..90, -180..180).', 'data' => null], 422);
        }

        $label = trim((string) $request->input('location_label', ''));
        if ($label === '') {
            $label = GeoLocationService::reverseGeocode($latVal, $lngVal)
                ?? sprintf('%.5f, %.5f', $latVal, $lngVal);
        }

        $device->update([
            'latitude' => $latVal,
            'longitude' => $lngVal,
            'location_label' => mb_substr($label, 0, 190),
            'location_source' => 'manual',
        ]);

        ActivityLog::record($user->id, $device->id, 'update_device_location', "Pin lokasi manual {$device->hostname}: {$latVal}, {$lngVal}", $request->ip());

        return response()->json([
            'success' => true,
            'message' => 'Lokasi tepat device berhasil disimpan.',
            'data' => [
                'id' => $device->id,
                'latitude' => $device->latitude,
                'longitude' => $device->longitude,
                'location_label' => $device->location_label,
                'location_source' => $device->location_source,
            ],
        ]);
    }
}
