<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeviceScreenshot extends Model
{
    protected $table = 'device_screenshots';

    public $timestamps = false;

    protected $fillable = [
        'device_id',
        'file_path',
        'captured_at',
    ];

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }
}
