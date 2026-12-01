<?php

namespace App\Policies;

use App\Models\Event;
use App\Models\Guest;
use App\Models\User;

class GuestPolicy
{
    /**
     * Determine whether the user can browse the guest list.
     */
    public function viewAny(User $user, Event $event): bool
    {
        return true;
    }

    /**
     * Determine whether the user can view a guest.
     */
    public function view(User $user, Guest $guest, Event $event): bool
    {
        return $guest->event_id === $event->id;
    }

    /**
     * Determine whether the user can add a guest.
     */
    public function create(User $user, Event $event): bool
    {
        return $event->user_id === $user->id;
    }

    /**
     * Determine whether the user can update a guest.
     */
    public function update(User $user, Guest $guest, Event $event): bool
    {
        return $guest->event_id === $event->id && $event->user_id === $user->id;
    }

    /**
     * Determine whether the user can delete a guest.
     */
    public function delete(User $user, Guest $guest, Event $event): bool
    {
        return $guest->event_id === $event->id && $event->user_id === $user->id;
    }
}
