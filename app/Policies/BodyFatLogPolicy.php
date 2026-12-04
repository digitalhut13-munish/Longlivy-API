<?php

namespace App\Policies;

use App\Models\BodyFatLog;
use App\Models\User;

class BodyFatLogPolicy
{
    public function view(User $user, BodyFatLog $bodyFatLog): bool
    {
        return $user->id === $bodyFatLog->user_id;
    }

    public function update(User $user, BodyFatLog $bodyFatLog): bool
    {
        return $user->id === $bodyFatLog->user_id;
    }

    public function delete(User $user, BodyFatLog $bodyFatLog): bool
    {
        return $user->id === $bodyFatLog->user_id;
    }
}
