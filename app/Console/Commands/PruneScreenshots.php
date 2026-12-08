<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use App\Models\DeviceScreenshot;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class PruneScreenshots extends Command
{
    protected $signature = 'screenshots:prune
                            {--dry-run : Tampilkan jumlah file & record tanpa menghapus}';

    protected $description = 'Hapus seluruh file gambar screenshot dan record device_screenshots untuk reset mingguan';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $uploadDir = (string) config('simonpc.screenshots.path', storage_path('app/private/screenshots'));
        $legacyDir = public_path('assets/uploads/screenshots');
        $allowedExt = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

        $filesToDelete = [];
        foreach (array_unique([$uploadDir, $legacyDir]) as $dir) {
            if (is_dir($dir)) {
                foreach (File::allFiles($dir) as $file) {
                    $ext = strtolower($file->getExtension());
                    if (in_array($ext, $allowedExt, true)) {
                        $filesToDelete[] = $file->getPathname();
                    }
                }
            }
        }

        $recordCount = DeviceScreenshot::count();

        if ($dryRun) {
            $this->info("[DRY-RUN] Akan menghapus " . count($filesToDelete) . " file gambar di {$uploadDir} dan {$recordCount} record di device_screenshots.");

            return self::SUCCESS;
        }

        $deletedFiles = 0;
        foreach ($filesToDelete as $path) {
            if (@unlink($path)) {
                $deletedFiles++;
            }
        }

        DeviceScreenshot::query()->delete();

        // Pastikan folder upload tetap ada dan siap menerima screenshot baru
        if (! is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        ActivityLog::record(
            null,
            null,
            'screenshots_pruned',
            "Reset mingguan screenshot: {$deletedFiles} file dan {$recordCount} record dihapus.",
            '127.0.0.1'
        );

        $this->info("Selesai: {$deletedFiles} file gambar dan {$recordCount} record screenshot berhasil dihapus.");

        return self::SUCCESS;
    }
}
