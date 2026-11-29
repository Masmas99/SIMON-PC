<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Device extends Model
{
    protected $fillable = [
        'employee_id',
        'agent_uuid',
        'api_token',
        'hostname',
        'computer_name',
        'mac_address',
        'ip_address',
        'public_ip',
        'server_url',
        'latitude',
        'longitude',
        'location_label',
        'location_source',
        'os_name',
        'os_version',
        'os_build',
        'serial_number',
        'agent_version',
        'status',
        'last_seen_at',
        'registered_at',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'last_seen_at' => 'datetime',
            'registered_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function hardware(): HasOne
    {
        return $this->hasOne(DeviceHardware::class);
    }

    public function monitorings(): HasMany
    {
        return $this->hasMany(DeviceMonitoring::class);
    }

    public function processes(): HasMany
    {
        return $this->hasMany(DeviceProcess::class);
    }

    public function screenshots(): HasMany
    {
        return $this->hasMany(DeviceScreenshot::class);
    }

    public function software(): HasMany
    {
        return $this->hasMany(DeviceSoftware::class);
    }

    public function alerts(): HasMany
    {
        return $this->hasMany(Alert::class);
    }

    public function commands(): HasMany
    {
        return $this->hasMany(Command::class);
    }
}
