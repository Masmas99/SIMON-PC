<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeviceMonitoring extends Model
{
    protected $table = 'device_monitoring';

    public $timestamps = false;

    protected $fillable = [
        'device_id',
        'cpu_usage',
        'ram_usage',
        'disk_usage',
        'network_upload_kbps',
        'network_download_kbps',
        'internet_speed_mbps',
        'battery_percent',
        'temperature_c',
        'user_login',
        'uptime_seconds',
        'recorded_at',
    ];

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }
}
