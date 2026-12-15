<?php

namespace App\Policies;

use App\Models\MissionLog;
use App\Models\User;

/**
 * Users can only see, change or delete their own Mission Log entries.
 */
class MissionLogPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, MissionLog $log): bool
    {
        return $user->id === $log->user_id;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, MissionLog $log): bool
    {
        return $user->id === $log->user_id;
    }

    public function delete(User $user, MissionLog $log): bool
    {
        return $user->id === $log->user_id;
    }
}
