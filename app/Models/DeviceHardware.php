<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeviceHardware extends Model
{
    protected $table = 'device_hardware';

    public const CREATED_AT = null;

    protected $fillable = [
        'device_id',
        'cpu_model',
        'cpu_cores',
        'cpu_threads',
        'ram_total_mb',
        'disk_total_gb',
        'gpu_model',
        'motherboard',
        'bios_version',
        'monitor_info',
        'printer_info',
    ];

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }
}
