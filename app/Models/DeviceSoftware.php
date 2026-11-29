<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeviceSoftware extends Model
{
    protected $table = 'device_software';

    public const UPDATED_AT = null;

    protected $fillable = [
        'device_id',
        'name',
        'version',
        'publisher',
        'install_date',
    ];

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }
}
