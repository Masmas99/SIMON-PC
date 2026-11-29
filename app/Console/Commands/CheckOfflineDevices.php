<?php

namespace App\Console\Commands;

use App\Services\AlertService;
use Illuminate\Console\Command;

class CheckOfflineDevices extends Command
{
    protected $signature = 'devices:check-offline';

    protected $description = 'Detect devices that stopped sending heartbeats and mark them offline with alerts';

    public function handle(): int
    {
        $count = AlertService::processOfflineAlerts();
        $this->info("{$count} device diperbarui menjadi offline.");

        return self::SUCCESS;
    }
}
