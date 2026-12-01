<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Contribution;
use App\Models\Event;
use App\Models\User;

class ContributionPolicy
{
    /**
     * Determine whether the user can browse contributions.
     */
    public function viewAny(User $user, Event $event): bool
    {
        return true;
    }

    /**
     * Determine whether the user can view a contribution.
     */
    public function view(User $user, Contribution $contribution, Event $event): bool
    {
        return $contribution->event_id === $event->id;
    }

    /**
     * Determine whether the user can record a contribution.
     */
    public function create(User $user, Event $event): bool
    {
        return $this->canManage($user, $event);
    }

    /**
     * Determine whether the user can update a contribution.
     */
    public function update(User $user, Contribution $contribution, Event $event): bool
    {
        return $contribution->event_id === $event->id && $this->canManage($user, $event);
    }

    /**
     * Determine whether the user can delete a contribution.
     */
    public function delete(User $user, Contribution $contribution, Event $event): bool
    {
        return $contribution->event_id === $event->id && $this->canManage($user, $event);
    }

    private function canManage(User $user, Event $event): bool
    {
        return $user->role === UserRole::Admin
            || $user->role === UserRole::Staff
            || $event->user_id === $user->id;
    }
}
