<?php

namespace App\Policies;

use App\Enums\UserRole;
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
        return $this->canManage($user, $event);
    }

    /**
     * Determine whether the user can update a guest.
     */
    public function update(User $user, Guest $guest, Event $event): bool
    {
        return $guest->event_id === $event->id && $this->canManage($user, $event);
    }

    /**
     * Determine whether the user can delete a guest.
     */
    public function delete(User $user, Guest $guest, Event $event): bool
    {
        return $guest->event_id === $event->id && $this->canManage($user, $event);
    }

    private function canManage(User $user, Event $event): bool
    {
        return $user->role === UserRole::Admin
            || $user->role === UserRole::Staff
            || $event->user_id === $user->id;
    }
}
