<?php

namespace App\Services\Weight;

use App\Events\WeightLogged;
use App\Models\User;
use App\Models\WeightLog;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class WeightService
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function getLogs(
        User $user,
        array $filters = []
    ): LengthAwarePaginator {
        $query = $user->weightLogs()->orderBy('logged_at')->orderBy('id');

        if (isset($filters['from']) && $filters['from'] !== null) {
            $query->whereDate('date', '>=', $filters['from']);
        }

        if (isset($filters['to']) && $filters['to'] !== null) {
            $query->whereDate('date', '<=', $filters['to']);
        }

        $perPage = (int) ($filters['per_page'] ?? $filters['limit'] ?? 50);

        return $query->paginate($perPage)->withQueryString();
    }

    public function latest(User $user): ?WeightLog
    {
        return $user->weightLogs()
            ->orderByDesc('logged_at')
            ->orderByDesc('id')
            ->first();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function store(User $user, array $data): WeightLog
    {
        $timezone = $user->profile?->timezone() ?? 'UTC';

        if (isset($data['logged_at'])) {
            $parsed = Carbon::parse($data['logged_at']);
            $loggedAt = $parsed->copy()->utc();
            $date = $parsed->copy()->setTimezone($timezone)->toDateString();
        } else {
            $now = Carbon::now($timezone);
            $loggedAt = $now->copy()->utc();
            $date = $now->toDateString();
        }

        $log = new WeightLog([
            'user_id' => $user->id,
            'weight' => $data['weight'],
            'unit' => $data['unit'] ?? 'kg',
            'logged_at' => $loggedAt,
            'date' => $date,
            'source' => $data['source'] ?? WeightLog::SOURCE_MANUAL,
            'external_id' => $data['external_id'] ?? null,
            'notes' => $data['notes'] ?? null,
        ]);

        $log->save();

        $this->syncProfileWeightFromLatest($user);

        WeightLogged::dispatch($user, $log);

        return $log;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(WeightLog $log, array $data): WeightLog
    {
        $user = $log->user;

        $timezone = $user->profile?->timezone() ?? 'UTC';

        if (isset($data['logged_at'])) {
            $parsed = Carbon::parse($data['logged_at']);

            $data['logged_at'] = $parsed->copy()->utc();
            $data['date'] = $parsed->copy()->setTimezone($timezone)->toDateString();
        }

        $log->fill($data);
        $log->save();

        $this->syncProfileWeightFromLatest($user);

        WeightLogged::dispatch($user, $log);

        return $log;
    }

    public function delete(WeightLog $log): void
    {
        $user = $log->user;

        $log->delete();

        $this->syncProfileWeightFromLatest($user);

        WeightLogged::dispatch($user, $log);
    }

    private function syncProfileWeightFromLatest(User $user): void
    {
        $profile = $user->profile;
        $latest = $this->latest($user);

        if ($profile === null || $latest === null) {
            return;
        }

        $profile->current_weight = $latest->weight;
        $profile->weight_unit = $latest->unit;
        $profile->save();
    }
}
