<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotificationReminder extends Model
{
    use HasFactory;

    public const TYPES = [
        'weight_reminder',
        'activity_reminder',
        'fasting_begins',
        'fasting_ends',
    ];

    protected $attributes = [
        'days_of_week' => '[0,1,2,3,4,5,6]',
        'enabled' => true,
    ];

    protected $fillable = [
        'user_id',
        'reminder_type',
        'time',
        'days_of_week',
        'enabled',
    ];

    protected function casts(): array
    {
        return [
            'days_of_week' => 'array',
            'enabled' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function runsOnDay(int $dayOfWeek): bool
    {
        $days = array_map('intval', (array) $this->days_of_week);

        return in_array($dayOfWeek, $days, true);
    }

    /**
     * @return array<int, string>
     */
    public static function types(): array
    {
        return self::TYPES;
    }
}
