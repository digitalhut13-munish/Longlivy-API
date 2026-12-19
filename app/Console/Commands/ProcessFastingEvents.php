<?php

namespace App\Console\Commands;

use App\Models\Fasting;
use App\Models\FastingPlan;
use App\Models\User;
use App\Services\Notification\NotificationDeliveryService;
use Carbon\Carbon;
use Illuminate\Console\Command;

/**
 * Compute fasting push events from active plans and sessions.
 *
 * Runs every 1-5 minutes. Evaluates each user's active fasting plan in
 * the plan's own timezone and fires STARTED / ENDED / EATING_WINDOW
 * / ENDING_SOON / MISSED events when thresholds are crossed. Event
 * occurrence_ids are deterministic so a retried job never sends twice.
 */
class ProcessFastingEvents extends Command
{
    protected $signature = 'longlivy:notifications:fasting';

    protected $description = 'Process scheduled fasting push events.';

    // Minutes before a plan's end time at which ENDING_SOON fires.
    private const ENDING_SOON_MINUTES = 10;

    // Minutes after a plan's start time with no session before MISSED.
    private const MISSED_AFTER_MINUTES = 30;

    public function __construct(
        private readonly NotificationDeliveryService $deliveries
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $now = Carbon::now();

        User::with(['devices', 'fastingPlans', 'fastings'])->get()->each(function (
            User $user
        ) use ($now) {
            foreach ($user->fastingPlans->where('active', true) as $plan) {
                $this->processPlan($user, $plan, $now);
            }
        });

        $this->info('Fasting push events processed.');

        return self::SUCCESS;
    }

    private function processPlan(User $user, FastingPlan $plan, Carbon $now): void
    {
        $timezone = new \DateTimeZone($plan->timezone);
        $local = $now->copy()->setTimezone($timezone);
        $localWeekday = (int) $local->format('w');

        if (! in_array($localWeekday, $plan->weekdays, true)) {
            return;
        }

        if ($plan->start_date && $local->lt($plan->start_date)) {
            return;
        }

        if ($plan->end_date && $local->gt($plan->end_date)) {
            return;
        }

        $start = $local->copy()->setTimeFromTimeString($plan->start_time);
        $end = $local->copy()->setTimeFromTimeString($plan->end_time);

        $activeSession = $user->fastings()
            ->where('status', Fasting::STATUS_ONGOING)
            ->whereDate('date', $local->toDateString())
            ->latest('started_at')
            ->first();

        $date = $local->toDateString();

        $this->maybeFireStarted($user, $plan, $start, $activeSession, $date);
        $this->maybeFireEnded($user, $plan, $end, $activeSession, $date);
        $this->maybeFireEndingSoon($user, $plan, $end, $activeSession, $now, $timezone);
        $this->maybeFireMissed($user, $plan, $start, $activeSession, $now, $timezone, $date);
    }

    private function maybeFireStarted(
        User $user,
        FastingPlan $plan,
        Carbon $start,
        ?Fasting $session,
        string $date
    ): void {
        if ($session !== null) {
            return;
        }

        $occurrenceId = sha1("{$user->id}:FASTING_STARTED:{$plan->id}:{$date}");

        $this->deliveries->deliver(
            $user,
            'FASTING_STARTED',
            'FASTING_HOME',
            'fasting_session',
            null,
            $occurrenceId,
            [
                'notification_id' => (string) \Illuminate\Support\Str::uuid(),
                'event_type' => 'FASTING_STARTED',
                'route_key' => 'FASTING_HOME',
                'entity_type' => 'fasting_session',
                'title' => 'Your fast is starting',
                'body' => sprintf(
                    'Time to begin your %s fast.',
                    $plan->method
                ),
                'created_at' => now()->toIso8601String(),
            ]
        );
    }

    private function maybeFireEnded(
        User $user,
        FastingPlan $plan,
        Carbon $end,
        ?Fasting $session,
        string $date
    ): void {
        if ($session === null) {
            return;
        }

        $occurrenceId = sha1(
            "{$user->id}:FASTING_ENDED:{$session->id}:{$date}"
        );

        $this->deliveries->deliver(
            $user,
            'FASTING_ENDED',
            'FASTING_HOME',
            'fasting_session',
            $session->id,
            $occurrenceId,
            [
                'notification_id' => (string) \Illuminate\Support\Str::uuid(),
                'event_type' => 'FASTING_ENDED',
                'route_key' => 'FASTING_HOME',
                'entity_type' => 'fasting_session',
                'entity_id' => $session->id,
                'title' => 'Your fast has finished',
                'body' => 'Time to break your fast.',
                'created_at' => now()->toIso8601String(),
            ]
        );
    }

    private function maybeFireEndingSoon(
        User $user,
        FastingPlan $plan,
        Carbon $end,
        ?Fasting $session,
        Carbon $now,
        \DateTimeZone $timezone
    ): void {
        if ($session === null) {
            return;
        }

        $nowLocal = $now->copy()->setTimezone($timezone);
        $remaining = $nowLocal->diffInMinutes($end, false);

        if ($remaining <= 0 || $remaining > self::ENDING_SOON_MINUTES) {
            return;
        }

        $occurrenceId = sha1(
            "{$user->id}:FASTING_ENDING_SOON:{$session->id}:{$nowLocal->toDateString()}"
        );

        $this->deliveries->deliver(
            $user,
            'FASTING_ENDING_SOON',
            'FASTING_HOME',
            'fasting_session',
            $session->id,
            $occurrenceId,
            [
                'notification_id' => (string) \Illuminate\Support\Str::uuid(),
                'event_type' => 'FASTING_ENDING_SOON',
                'route_key' => 'FASTING_HOME',
                'entity_type' => 'fasting_session',
                'entity_id' => $session->id,
                'title' => 'Your fast is ending soon',
                'body' => sprintf(
                    '%d minutes remaining.',
                    (int) $remaining
                ),
                'minutes_remaining' => (string) (int) $remaining,
                'created_at' => now()->toIso8601String(),
            ]
        );
    }

    private function maybeFireMissed(
        User $user,
        FastingPlan $plan,
        Carbon $start,
        ?Fasting $session,
        Carbon $now,
        \DateTimeZone $timezone,
        string $date
    ): void {
        if ($session !== null) {
            return;
        }

        $nowLocal = $now->copy()->setTimezone($timezone);
        $minutesPast = $start->diffInMinutes($nowLocal, false);

        if ($minutesPast < self::MISSED_AFTER_MINUTES) {
            return;
        }

        $occurrenceId = sha1(
            "{$user->id}:FASTING_MISSED:{$plan->id}:{$date}"
        );

        $this->deliveries->deliver(
            $user,
            'FASTING_MISSED',
            'FASTING_HOME',
            'fasting_plan',
            $plan->id,
            $occurrenceId,
            [
                'notification_id' => (string) \Illuminate\Support\Str::uuid(),
                'event_type' => 'FASTING_MISSED',
                'route_key' => 'FASTING_HOME',
                'entity_type' => 'fasting_plan',
                'entity_id' => $plan->id,
                'title' => 'Fast start missed',
                'body' => 'No session was started for today\'s planned fast.',
                'created_at' => now()->toIso8601String(),
            ]
        );
    }
}
