<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\GameMatch;
use App\Models\User;

class GameMatchPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(UserRole::values());
    }

    public function operate(User $user, GameMatch $match): bool
    {
        if (! $user->can('operate_live_match')) {
            return false;
        }

        return $user->isAssignedToMatch($match);
    }

    public function judge(User $user, GameMatch $match): bool
    {
        return $user->can('judge_match');
    }

    public function editSchedule(User $user, GameMatch $match): bool
    {
        return $user->can('edit_schedule');
    }

    public function editDsp(User $user, GameMatch $match): bool
    {
        return $user->can('edit_dsp');
    }

    public function overrideWinner(User $user, GameMatch $match): bool
    {
        if (! $user->can('override_winner')) {
            return false;
        }

        return $user->isAssignedToMatch($match);
    }

    public function managePublication(User $user, GameMatch $match): bool
    {
        return $user->can('manage_publication');
    }

    public function reset(User $user, GameMatch $match): bool
    {
        if (! $user->canAny(['operate_live_match', 'judge_match', 'override_winner'])) {
            return false;
        }

        return $user->isAssignedToMatch($match);
    }
}
