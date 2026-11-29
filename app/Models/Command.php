<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Command extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'device_id',
        'user_id',
        'command_type',
        'payload',
        'status',
        'result_message',
        'sent_at',
        'executed_at',
    ];

    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime',
            'executed_at' => 'datetime',
        ];
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
