<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\AgentInstallerController;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Command;
use App\Models\Device;
use App\Models\DeviceHardware;
use App\Models\DeviceMonitoring;
use App\Models\DeviceProcess;
use App\Models\DeviceScreenshot;
use App\Models\DeviceSoftware;
use App\Services\AlertService;
use App\Services\GeoLocationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AgentController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $data = $request->all();
        $agentUuid = trim((string) ($data['agent_uuid'] ?? ''));

        if ($agentUuid === '') {
            $agentUuid = (string) Str::uuid();
        } elseif (! preg_match('/^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$/', $agentUuid)) {
            return $this->fail('Format agent_uuid tidak valid.', 422);
        }

        $device = Device::where('agent_uuid', $agentUuid)->first();
        $apiToken = trim((string) ($data['api_token'] ?? ''));

        if ($device) {
            if (! $device->is_active) {
                return response()->json([
                    'success' => false,
                    'message' => 'Device telah dihapus oleh administrator.',
                    'data' => ['action' => 'self_uninstall'],
                ], 410);
            }

            if ($apiToken === '' || ! hash_equals($device->api_token, $apiToken)) {
                return $this->fail('Token perangkat tidak valid untuk agent_uuid ini.', 401);
            }

            $existingHostname = trim((string) ($device->hostname ?? ''));
            $resolvedHostname = ($existingHostname !== '' && strtolower($existingHostname) !== 'unknown')
                ? $existingHostname
                : ($data['hostname'] ?? 'unknown');

            $device->update([
                'hostname' => $resolvedHostname,
                'computer_name' => $data['computer_name'] ?? $data['hostname'] ?? $device->computer_name,
                'mac_address' => $data['mac_address'] ?? $device->mac_address,
                'ip_address' => $data['ip_address'] ?? $request->ip(),
                'public_ip' => $data['public_ip'] ?? $request->ip() ?? $device->public_ip,
                'os_name' => $data['os_name'] ?? $device->os_name,
                'os_version' => $data['os_version'] ?? $device->os_version,
                'os_build' => $data['os_build'] ?? $device->os_build,
                'serial_number' => $data['serial_number'] ?? $device->serial_number,
                'agent_version' => $data['agent_version'] ?? $device->agent_version,
                'status' => 'online',
                'last_seen_at' => now(),
            ]);

            $isNew = false;
        } else {
            // Always generate strong api_token server-side for newly registered devices
            $apiToken = bin2hex(random_bytes(24));

            $device = Device::create([
                'agent_uuid' => $agentUuid,
                'api_token' => $apiToken,
                'hostname' => $data['hostname'] ?? 'unknown',
                'computer_name' => $data['computer_name'] ?? null,
                'mac_address' => $data['mac_address'] ?? null,
                'ip_address' => $data['ip_address'] ?? $request->ip(),
                'public_ip' => $data['public_ip'] ?? null,
                'os_name' => $data['os_name'] ?? null,
                'os_version' => $data['os_version'] ?? null,
                'os_build' => $data['os_build'] ?? null,
                'serial_number' => $data['serial_number'] ?? null,
                'agent_version' => $data['agent_version'] ?? null,
                'status' => 'online',
                'last_seen_at' => now(),
                'registered_at' => now(),
                'is_active' => true,
            ]);

            $isNew = true;
        }

        if (
            isset($data['latitude'], $data['longitude'])
            && is_numeric($data['latitude'])
            && is_numeric($data['longitude'])
        ) {
            GeoLocationService::applyAgentCoordinates(
                $device,
                (float) $data['latitude'],
                (float) $data['longitude'],
                isset($data['location_label']) ? (string) $data['location_label'] : null
            );
        } else {
            GeoLocationService::syncDeviceLocation($device);
        }

        ActivityLog::record(null, $device->id, 'agent_register', 'Agent terdaftar/diperbarui: '.$device->hostname, $request->ip());

        return $this->ok([
            'message' => 'Agent berhasil diregister.',
            'device_id' => $device->id,
            'agent_uuid' => $device->agent_uuid,
            'api_token' => $device->api_token,
            'is_new' => $isNew,
        ]);
    }

    public function heartbeat(Request $request): JsonResponse
    {
        $device = $this->authenticateDevice($request);
        if ($device instanceof JsonResponse) {
            return $device;
        }

        $body = $request->all();
        $this->touchDevice($device, $body, $request->ip());

        if ($this->hasMonitoringMetrics($body)) {
            $this->storeMonitoring($device, $body);
        }

        return $this->ok([
            'message' => 'Heartbeat berhasil diterima.',
            'device_id' => $device->id,
            'status' => 'online',
            'server_time' => now()->toIso8601String(),
            'latest_agent_version' => AgentInstallerController::latestAgentVersion(),
        ]);
    }

    public function status(Request $request): JsonResponse
    {
        $device = $this->authenticateDevice($request);
        if ($device instanceof JsonResponse) {
            return $device;
        }

        $body = $request->all();
        $this->touchDevice($device, $body, $request->ip());
        $this->storeMonitoring($device, $body);

        return $this->ok([
            'message' => 'Status monitoring berhasil diterima.',
        ]);
    }

    public function hardware(Request $request): JsonResponse
    {
        $device = $this->authenticateDevice($request);
        if ($device instanceof JsonResponse) {
            return $device;
        }

        $hardware = $request->input('hardware', []);
        if (! is_array($hardware)) {
            return $this->fail('Field hardware harus berupa object.', 422);
        }

        DeviceHardware::updateOrCreate(
            ['device_id' => $device->id],
            [
                'cpu_model' => $hardware['cpu_model'] ?? null,
                'cpu_cores' => $hardware['cpu_cores'] ?? null,
                'cpu_threads' => $hardware['cpu_threads'] ?? null,
                'ram_total_mb' => $hardware['ram_total_mb'] ?? null,
                'disk_total_gb' => $hardware['disk_total_gb'] ?? null,
                'gpu_model' => $hardware['gpu_model'] ?? null,
                'motherboard' => $hardware['motherboard'] ?? null,
                'bios_version' => $hardware['bios_version'] ?? null,
                'monitor_info' => $hardware['monitor_info'] ?? null,
                'printer_info' => $hardware['printer_info'] ?? null,
            ]
        );

        return $this->ok(['message' => 'Hardware berhasil disimpan.']);
    }

    public function software(Request $request): JsonResponse
    {
        $device = $this->authenticateDevice($request);
        if ($device instanceof JsonResponse) {
            return $device;
        }

        $softwareList = $request->input('software', []);
        if (! is_array($softwareList)) {
            return $this->fail('Field software harus berupa array.', 422);
        }
        if (count($softwareList) > 2000) {
            return $this->fail('Jumlah item software melebihi batas maksimal (2000).', 422);
        }

        DB::transaction(function () use ($device, $softwareList) {
            DeviceSoftware::where('device_id', $device->id)->delete();

            foreach ($softwareList as $item) {
                if (! is_array($item) || empty($item['name'])) {
                    continue;
                }

                $installDate = null;
                if (! empty($item['install_date'])) {
                    $ts = strtotime((string) $item['install_date']);
                    $installDate = $ts !== false ? date('Y-m-d', $ts) : null;
                }

                DeviceSoftware::create([
                    'device_id' => $device->id,
                    'name' => trim(strip_tags((string) $item['name'])),
                    'version' => isset($item['version']) ? trim(strip_tags((string) $item['version'])) : null,
                    'publisher' => isset($item['publisher']) ? trim(strip_tags((string) $item['publisher'])) : null,
                    'install_date' => $installDate,
                ]);
            }
        });

        return $this->ok(['count' => count($softwareList)], 'Data software tersimpan.');
    }

    public function processes(Request $request): JsonResponse
    {
        $device = $this->authenticateDevice($request);
        if ($device instanceof JsonResponse) {
            return $device;
        }

        $processes = $request->input('processes', []);
        if (! is_array($processes)) {
            return $this->fail('Field processes harus berupa array.', 422);
        }
        if (count($processes) > 500) {
            return $this->fail('Jumlah item processes melebihi batas maksimal (500).', 422);
        }

        $rows = [];
        $now = now();
        foreach ($processes as $process) {
            if (! is_array($process) || empty($process['name'])) {
                continue;
            }
            $rows[] = [
                'device_id' => $device->id,
                'pid' => $process['pid'] ?? null,
                'name' => (string) $process['name'],
                'cpu_percent' => $process['cpu_percent'] ?? null,
                'ram_mb' => $process['ram_mb'] ?? null,
                'recorded_at' => $now,
            ];
        }

        if (! empty($rows)) {
            DeviceProcess::insert($rows);
        }

        return $this->ok(['message' => 'Process berhasil disimpan.']);
    }

    public function screenshot(Request $request): JsonResponse
    {
        $device = $this->authenticateDevice($request);
        if ($device instanceof JsonResponse) {
            return $device;
        }

        $base64 = trim((string) $request->input('screenshot_base64', ''));
        if ($base64 === '') {
            return $this->fail('Screenshot tidak ditemukan.', 400);
        }

        $maxSize = (int) config('simonpc.screenshots.max_size', 5 * 1024 * 1024);
        if (strlen($base64) > (int) ceil($maxSize * 1.4)) {
            return $this->fail('Ukuran payload screenshot melebihi batas maksimal (5 MB).', 413);
        }

        if (preg_match('/^data:image\/(\w+);base64,/', $base64, $match)) {
            $extension = strtolower($match[1]);
            $base64 = substr($base64, strpos($base64, ',') + 1);
        } else {
            $extension = 'jpg';
        }

        if (! in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            $extension = 'jpg';
        }

        $base64 = str_replace(' ', '+', $base64);
        $base64 = preg_replace('/[^A-Za-z0-9+\/=]/', '', $base64) ?? $base64;
        $binary = base64_decode($base64, true);

        $imageInfo = $binary !== false && strlen($binary) <= $maxSize ? @getimagesizefromstring($binary) : false;
        if ($binary === false || strlen($binary) > $maxSize || $imageInfo === false) {
            return $this->fail('Data screenshot tidak valid atau melebihi batas ukuran.', 400);
        }

        $detectedMime = strtolower((string) ($imageInfo['mime'] ?? ''));
        $mimeToExt = [
            'image/webp' => 'webp',
            'image/png' => 'png',
            'image/jpeg' => 'jpg',
        ];
        if (isset($mimeToExt[$detectedMime])) {
            $extension = $mimeToExt[$detectedMime];
        }

        $uploadDir = (string) config('simonpc.screenshots.path');
        if (! is_dir($uploadDir) && ! mkdir($uploadDir, 0755, true) && ! is_dir($uploadDir)) {
            return $this->fail('Folder screenshot gagal dibuat.', 500);
        }

        $filename = sprintf('screen_%s_%s.%s', now()->format('YmdHis'), bin2hex(random_bytes(8)), $extension);
        $fullPath = rtrim($uploadDir, '/\\').DIRECTORY_SEPARATOR.$filename;

        if (file_put_contents($fullPath, $binary, LOCK_EX) === false) {
            return $this->fail('Gagal menyimpan file screenshot.', 500);
        }

        $relativePath = trim((string) config('simonpc.screenshots.relative_dir'), '/').'/'.$filename;

        $screenshot = DeviceScreenshot::create([
            'device_id' => $device->id,
            'file_path' => $relativePath,
            'captured_at' => now(),
        ]);

        return $this->ok([
            'message' => 'Screenshot berhasil diupload.',
            'screenshot_id' => $screenshot->id,
            'file_path' => $relativePath,
        ]);
    }

    public function pendingCommand(Request $request): JsonResponse
    {
        $device = $this->authenticateDevice($request);
        if ($device instanceof JsonResponse) {
            return $device;
        }

        $command = Command::where('device_id', $device->id)
            ->where('status', 'pending')
            ->orderBy('created_at', 'asc')
            ->first();

        if (! $command) {
            return $this->ok([
                'message' => 'Tidak ada command.',
                'command' => null,
            ]);
        }

        $command->update([
            'status' => 'sent',
            'sent_at' => now(),
        ]);

        return $this->ok([
            'message' => 'Command ditemukan.',
            'command' => [
                'id' => $command->id,
                'command_id' => $command->id,
                'device_id' => $command->device_id,
                'command_type' => $command->command_type,
                'payload' => $command->payload,
                'status' => $command->status,
            ],
        ]);
    }

    public function commandResult(Request $request): JsonResponse
    {
        $device = $this->authenticateDevice($request);
        if ($device instanceof JsonResponse) {
            return $device;
        }

        $commandId = (int) $request->input('command_id', 0);
        $status = (string) $request->input('status', '');

        if ($commandId <= 0 || ! in_array($status, ['executed', 'failed'], true)) {
            return $this->fail('command_id dan status (executed/failed) wajib diisi.', 400);
        }

        Command::where('id', $commandId)
            ->where('device_id', $device->id)
            ->update([
                'status' => $status,
                'result_message' => $request->input('result_message'),
                'executed_at' => now(),
            ]);

        return $this->ok(['message' => 'Hasil command berhasil disimpan.']);
    }

    private function authenticateDevice(Request $request): Device|JsonResponse
    {
        $uuid = trim((string) ($request->input('agent_uuid') ?? $request->header('X-Agent-Uuid', '')));
        $token = trim((string) ($request->input('api_token') ?? $request->header('X-Agent-Token', '')));

        if ($uuid === '' || $token === '') {
            return $this->fail('agent_uuid dan api_token wajib diisi.', 400);
        }

        $device = Device::where('agent_uuid', $uuid)->first();

        if (! $device || ! hash_equals($device->api_token, $token)) {
            return $this->fail('Device tidak ditemukan atau token salah.', 401);
        }

        if (! $device->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'Device telah dihapus oleh administrator.',
                'data' => ['action' => 'self_uninstall'],
            ], 410);
        }

        return $device;
    }

    private function touchDevice(Device $device, array $data, ?string $ip): void
    {
        $updates = [
            'status' => 'online',
            'last_seen_at' => now(),
        ];

        $fields = [
            'computer_name', 'ip_address', 'public_ip',
            'mac_address', 'os_name', 'os_version', 'os_build',
            'serial_number', 'agent_version',
        ];

        foreach ($fields as $field) {
            if (isset($data[$field]) && $data[$field] !== '') {
                $updates[$field] = $data[$field];
            }
        }

        if (empty($updates['ip_address']) && $ip) {
            $updates['ip_address'] = $ip;
        }

        if (empty($updates['public_ip']) && $ip) {
            $updates['public_ip'] = $ip;
        }

        $previousPublicIp = $device->public_ip;
        $device->update($updates);
        $ipChanged = $previousPublicIp !== $device->public_ip;

        if (
            isset($data['latitude'], $data['longitude'])
            && is_numeric($data['latitude'])
            && is_numeric($data['longitude'])
        ) {
            GeoLocationService::applyAgentCoordinates(
                $device,
                (float) $data['latitude'],
                (float) $data['longitude'],
                isset($data['location_label']) ? (string) $data['location_label'] : null
            );
        } else {
            GeoLocationService::syncDeviceLocation($device, $ipChanged);
        }

        AlertService::resolveAlertsByType($device->id, ['device_offline', 'agent_offline']);
    }

    private function hasMonitoringMetrics(array $body): bool
    {
        foreach (['cpu_usage', 'ram_usage', 'disk_usage', 'uptime_seconds'] as $key) {
            if (array_key_exists($key, $body) && $body[$key] !== null) {
                return true;
            }
        }

        return false;
    }

    private function storeMonitoring(Device $device, array $body): void
    {
        $metrics = [
            'device_id' => $device->id,
            'cpu_usage' => $body['cpu_usage'] ?? null,
            'ram_usage' => $body['ram_usage'] ?? null,
            'disk_usage' => $body['disk_usage'] ?? null,
            'network_upload_kbps' => $body['network_upload_kbps'] ?? $body['network_upload'] ?? null,
            'network_download_kbps' => $body['network_download_kbps'] ?? $body['network_download'] ?? null,
            'internet_speed_mbps' => $body['internet_speed_mbps'] ?? null,
            'battery_percent' => $body['battery_percent'] ?? null,
            'temperature_c' => $body['temperature_c'] ?? null,
            'user_login' => $body['user_login'] ?? null,
            'uptime_seconds' => $body['uptime_seconds'] ?? null,
            'recorded_at' => now(),
        ];

        DeviceMonitoring::create($metrics);

        try {
            AlertService::evaluateMetricAlerts($device->id, $metrics);
        } catch (\Throwable $e) {
            report($e);
        }
    }

    private function ok(mixed $data = null, string $message = 'OK'): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
        ]);
    }

    private function fail(string $message, int $status = 400): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'data' => null,
        ], $status);
    }
}
