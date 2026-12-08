<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Alert;
use App\Models\Device;
use Illuminate\Support\Facades\Cache;

class AlertService
{
    public static function upsertActiveAlert(int $deviceId, string $alertType, string $message, string $severity = 'warning'): int
    {
        $active = Alert::where('device_id', $deviceId)
            ->where('alert_type', $alertType)
            ->where('is_resolved', false)
            ->first();

        if ($active) {
            $active->update([
                'message' => $message,
                'severity' => $severity,
            ]);

            return (int) $active->id;
        }

        $alert = Alert::create([
            'device_id' => $deviceId,
            'alert_type' => $alertType,
            'message' => $message,
            'severity' => $severity,
            'is_resolved' => false,
        ]);

        return (int) $alert->id;
    }

    public static function resolveAlert(int $alertId): bool
    {
        return Alert::where('id', $alertId)
            ->where('is_resolved', false)
            ->update([
                'is_resolved' => true,
                'resolved_at' => now(),
            ]) > 0;
    }

    public static function resolveAlertsByType(int $deviceId, array $alertTypes): void
    {
        if (empty($alertTypes)) {
            return;
        }

        Alert::where('device_id', $deviceId)
            ->whereIn('alert_type', $alertTypes)
            ->where('is_resolved', false)
            ->update([
                'is_resolved' => true,
                'resolved_at' => now(),
            ]);
    }

    public static function syncOfflineStatusesIfDue(int $cooldownSeconds = 5): void
    {
        if (Cache::add('simon_offline_sync_lock', 1, $cooldownSeconds)) {
            self::processOfflineAlerts();
        }
    }

    public static function processOfflineAlerts(): int
    {
        $thresholdSeconds = (int) config('simonpc.thresholds.offline_seconds', 20);
        $cutoff = now()->subSeconds($thresholdSeconds);

        $staleDevices = Device::where('is_active', true)
            ->where('status', 'online')
            ->where(function ($query) use ($cutoff) {
                $query->whereNull('last_seen_at')
                    ->orWhere('last_seen_at', '<', $cutoff);
            })
            ->get(['id', 'hostname', 'last_seen_at']);

        foreach ($staleDevices as $device) {
            $device->update(['status' => 'offline']);

            $message = $device->last_seen_at
                ? 'Device terakhir terlihat pada '.$device->last_seen_at->format('Y-m-d H:i:s').'.'
                : "Device tidak merespon lebih dari {$thresholdSeconds} detik.";

            self::upsertActiveAlert($device->id, 'device_offline', $message, 'critical');
            self::upsertActiveAlert($device->id, 'agent_offline', $message, 'critical');

            ActivityLog::record(
                null,
                $device->id,
                'device_offline',
                "Device '{$device->hostname}' terdeteksi offline (tidak ada heartbeat)."
            );
        }

        return $staleDevices->count();
    }

    public static function evaluateMetricAlerts(int $deviceId, array $metrics): void
    {
        $cpuThreshold = (float) config('simonpc.thresholds.cpu_high', 90);
        $ramThreshold = (float) config('simonpc.thresholds.ram_high', 90);
        $diskThreshold = (float) config('simonpc.thresholds.disk_full', 90);
        $tempThreshold = (float) config('simonpc.thresholds.temperature_high', 75);
        $inetThreshold = (float) config('simonpc.thresholds.internet_speed_low', 1);

        if (isset($metrics['cpu_usage']) && is_numeric($metrics['cpu_usage'])) {
            $value = (float) $metrics['cpu_usage'];
            if ($value > $cpuThreshold) {
                self::upsertActiveAlert($deviceId, 'cpu_high', "CPU usage tinggi: {$value}%.", 'critical');
            } else {
                self::resolveAlertsByType($deviceId, ['cpu_high']);
            }
        }

        if (isset($metrics['ram_usage']) && is_numeric($metrics['ram_usage'])) {
            $value = (float) $metrics['ram_usage'];
            if ($value > $ramThreshold) {
                self::upsertActiveAlert($deviceId, 'ram_high', "RAM usage tinggi: {$value}%.", 'critical');
            } else {
                self::resolveAlertsByType($deviceId, ['ram_high']);
            }
        }

        if (isset($metrics['disk_usage']) && is_numeric($metrics['disk_usage'])) {
            $value = (float) $metrics['disk_usage'];
            if ($value > $diskThreshold) {
                self::upsertActiveAlert($deviceId, 'disk_full', "Disk usage penuh: {$value}%.", 'critical');
            } else {
                self::resolveAlertsByType($deviceId, ['disk_full']);
            }
        }

        if (isset($metrics['temperature_c']) && is_numeric($metrics['temperature_c'])) {
            $value = (float) $metrics['temperature_c'];
            if ($value > $tempThreshold) {
                self::upsertActiveAlert($deviceId, 'temperature_high', "Temperature tinggi: {$value}Â°C.", 'critical');
            } else {
                self::resolveAlertsByType($deviceId, ['temperature_high']);
            }
        }

        if (isset($metrics['internet_speed_mbps']) && is_numeric($metrics['internet_speed_mbps'])) {
            $value = (float) $metrics['internet_speed_mbps'];
            if ($value > 0 && $value < $inetThreshold) {
                self::upsertActiveAlert($deviceId, 'internet_down', "Koneksi internet sangat lambat: {$value} Mbps.", 'critical');
            } else {
                self::resolveAlertsByType($deviceId, ['internet_down']);
            }
        }
    }
}
