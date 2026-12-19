<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotificationDelivery extends Model
{
    use HasFactory;

    public const STATUS_SENT = 'sent';
    public const STATUS_SKIPPED_DISABLED = 'skipped_disabled';
    public const STATUS_SKIPPED_DUPLICATE = 'skipped_duplicate';
    public const STATUS_SKIPPED_EXPIRED = 'skipped_expired';
    public const STATUS_FAILED = 'failed';

    public const STATUSES = [
        self::STATUS_SENT,
        self::STATUS_SKIPPED_DISABLED,
        self::STATUS_SKIPPED_DUPLICATE,
        self::STATUS_SKIPPED_EXPIRED,
        self::STATUS_FAILED,
    ];

    protected $fillable = [
        'user_id',
        'device_id',
        'event_type',
        'occurrence_id',
        'route_key',
        'entity_type',
        'entity_id',
        'status',
        'fcm_message_id',
        'error',
    ];

    protected function casts(): array
    {
        return [
            'entity_id' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }
}
