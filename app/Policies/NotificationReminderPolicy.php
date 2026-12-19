<?php

namespace App\Policies;

use App\Models\NotificationReminder;
use App\Models\User;

class NotificationReminderPolicy
{
    public function view(User $user, NotificationReminder $reminder): bool
    {
        return $reminder->user_id === $user->id;
    }

    public function update(User $user, NotificationReminder $reminder): bool
    {
        return $reminder->user_id === $user->id;
    }

    public function delete(User $user, NotificationReminder $reminder): bool
    {
        return $reminder->user_id === $user->id;
    }
}
