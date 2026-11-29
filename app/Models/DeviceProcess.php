<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeviceProcess extends Model
{
    protected $table = 'device_processes';

    public $timestamps = false;

    protected $fillable = [
        'device_id',
        'pid',
        'name',
        'cpu_percent',
        'ram_mb',
        'recorded_at',
    ];

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }
}
