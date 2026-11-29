<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'user_id',
        'device_id',
        'action',
        'description',
        'ip_address',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    public static function record(?int $userId, ?int $deviceId, string $action, ?string $description = null, ?string $ip = null): void
    {
        try {
            static::create([
                'user_id' => $userId,
                'device_id' => $deviceId,
                'action' => $action,
                'description' => $description,
                'ip_address' => $ip ?? request()?->ip() ?? '0.0.0.0',
            ]);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
