<?php

namespace App\Console\Commands;

use App\Models\NotificationReminder;
use App\Models\User;
use App\Services\Notification\NotificationDeliveryService;
use Carbon\Carbon;
use Illuminate\Console\Command;

/**
 * Dispatch due notification reminders once per minute.
 *
 * Matches each user's enabled reminders against the current time in
 * their timezone (reused from devices.timezone, refreshed on device
 * registration). The deterministic occurrence_id (once per day per
 * reminder type) plus the unique constraint on notification_deliveries
 * prevents duplicate sends.
 */
class SendNotificationReminders extends Command
{
    protected $signature = 'longlivy:notifications:reminders';

    protected $description = 'Send due notification reminders to all users.';

    public function __construct(
        private readonly NotificationDeliveryService $deliveries
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $now = Carbon::now();
        $weekday = (int) $now->format('w'); // 0 = Sunday
        $hhmm = $now->format('H:i');

        User::with(['devices', 'notificationReminders'])->get()->each(function (User $user) use (
            $now,
            $weekday,
            $hhmm
        ) {
            $timezone = $this->userTimezone($user);
            $local = $now->copy()->setTimezone($timezone);
            $localHhmm = $local->format('H:i');
            $localWeekday = (int) $local->format('w');

            foreach ($user->notificationReminders->where('enabled', true) as $reminder) {
                if ($localHhmm !== $reminder->time) {
                    continue;
                }

                if (! $reminder->runsOnDay($localWeekday)) {
                    continue;
                }

                $this->deliverReminder($user, $reminder, $local, $now);
            }
        });

        $this->info('Notification reminders processed.');

        return self::SUCCESS;
    }

    private function userTimezone(User $user): \DateTimeZone
    {
        $timezone = $user->devices()
            ->whereNotNull('timezone')
            ->latest('updated_at')
            ->value('timezone');

        return new \DateTimeZone($timezone ?? config('app.timezone', 'UTC'));
    }

    private function deliverReminder(
        User $user,
        NotificationReminder $reminder,
        Carbon $local,
        Carbon $now
    ): void {
        $config = $this->reminderConfig($reminder->reminder_type);

        $baseOccurrenceId = sha1(
            "{$user->id}:{$reminder->reminder_type}:{$local->toDateString()}"
        );

        $expiresAt = Carbon::createFromFormat(
            'Y-m-d H:i:s',
            $local->toDateString() . ' 23:59:59',
            $local->getTimezone()
        );

        $this->deliveries->deliver(
            $user,
            $config['event_type'],
            $config['route_key'],
            $config['entity_type'],
            null,
            $baseOccurrenceId,
            [
                'notification_id' => (string) \Illuminate\Support\Str::uuid(),
                'event_type' => $config['event_type'],
                'route_key' => $config['route_key'],
                'title' => $config['title'],
                'body' => $config['body'],
                'created_at' => $now->toIso8601String(),
                'expires_at' => $expiresAt->toIso8601String(),
            ],
            $expiresAt
        );

        $this->line(
            "Reminder {$reminder->id} ({$reminder->reminder_type}) delivered "
            ."to user {$user->id} at {$local->format('Y-m-d H:i:s e')}."
        );
    }

    /**
     * @return array<string, string>
     */
    private function reminderConfig(string $reminderType): array
    {
        return match ($reminderType) {
            'weight_reminder' => [
                'event_type' => 'WEIGHT_LOG_REMINDER',
                'route_key' => 'LOG_WEIGHT',
                'entity_type' => null,
                'title' => 'Time to log your weight',
                'body' => 'Step on the scale and update your weight.',
            ],
            'activity_reminder' => [
                'event_type' => 'WORKOUT_REMINDER',
                'route_key' => 'ACTIVITY_HOME',
                'entity_type' => null,
                'title' => 'Time to move',
                'body' => "Don't forget today's workout.",
            ],
            'fasting_begins', 'fasting_ends' => [
                'event_type' => strtoupper(str_replace('_', '', $reminderType)),
                'route_key' => 'FASTING_HOME',
                'entity_type' => 'fasting_plan',
                'title' => 'Fasting reminder',
                'body' => 'Your fasting schedule reminder.',
            ],
            default => [
                'event_type' => 'WEIGHT_LOG_REMINDER',
                'route_key' => 'LOG_WEIGHT',
                'entity_type' => null,
                'title' => 'Reminder',
                'body' => 'You have a scheduled reminder.',
            ],
        };
    }
}
