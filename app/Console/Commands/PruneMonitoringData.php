<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use App\Models\DeviceMonitoring;
use App\Models\DeviceProcess;
use Illuminate\Console\Command;

class PruneMonitoringData extends Command
{
    protected $signature = 'monitoring:prune
                            {--days=7 : Hapus data monitoring & processes yang lebih tua dari N hari}
                            {--dry-run : Tampilkan jumlah baris tanpa menghapus}';

    protected $description = 'Hapus otomatis riwayat device_monitoring & device_processes yang lebih tua dari 7 hari agar database tetap ringan';

    public function handle(): int
    {
        $days = max(1, (int) $this->option('days'));
        $dryRun = (bool) $this->option('dry-run');
        $cutoff = now()->subDays($days);

        $monitoringCount = DeviceMonitoring::where('recorded_at', '<', $cutoff)->count();
        $processCount = DeviceProcess::where('recorded_at', '<', $cutoff)->count();

        if ($dryRun) {
            $this->info("[DRY-RUN] Akan menghapus {$monitoringCount} baris device_monitoring dan {$processCount} baris device_processes (lebih tua dari {$days} hari / sebelum {$cutoff->format('Y-m-d H:i:s')}).");

            return self::SUCCESS;
        }

        $deletedMonitoring = DeviceMonitoring::where('recorded_at', '<', $cutoff)->delete();
        $deletedProcesses = DeviceProcess::where('recorded_at', '<', $cutoff)->delete();

        ActivityLog::record(
            null,
            null,
            'monitoring_pruned',
            "Auto-prune harian (> {$days} hari): {$deletedMonitoring} baris monitoring dan {$deletedProcesses} baris processes dihapus.",
            '127.0.0.1'
        );

        $this->info("Selesai: {$deletedMonitoring} baris device_monitoring dan {$deletedProcesses} baris device_processes dihapus.");

        return self::SUCCESS;
    }
}
