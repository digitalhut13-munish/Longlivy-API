<?php

namespace App\Services\Notification;

use App\Models\NotificationReminder;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class NotificationReminderService
{
    public function list(User $user): Collection
    {
        return $user->notificationReminders()
            ->orderBy('time')
            ->get();
    }

    public function create(User $user, array $data): NotificationReminder
    {
        return $user->notificationReminders()->create($data);
    }

    public function update(
        NotificationReminder $reminder,
        array $data
    ): NotificationReminder {
        $reminder->update($data);

        return $reminder->fresh();
    }

    public function delete(NotificationReminder $reminder): void
    {
        $reminder->delete();
    }
}
