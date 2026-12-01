<?php

namespace App\Policies;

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
        return $event->user_id === $user->id;
    }

    /**
     * Determine whether the user can update a contribution.
     */
    public function update(User $user, Contribution $contribution, Event $event): bool
    {
        return $contribution->event_id === $event->id && $event->user_id === $user->id;
    }

    /**
     * Determine whether the user can delete a contribution.
     */
    public function delete(User $user, Contribution $contribution, Event $event): bool
    {
        return $contribution->event_id === $event->id && $event->user_id === $user->id;
    }
}
