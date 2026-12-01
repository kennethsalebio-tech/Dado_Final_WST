<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Event;
use App\Models\Expense;
use App\Models\User;

class ExpensePolicy
{
    /**
     * Determine whether the user can browse expenses.
     */
    public function viewAny(User $user, Event $event): bool
    {
        return true;
    }

    /**
     * Determine whether the user can view an expense.
     */
    public function view(User $user, Expense $expense, Event $event): bool
    {
        return $expense->event_id === $event->id;
    }

    /**
     * Determine whether the user can record an expense.
     */
    public function create(User $user, Event $event): bool
    {
        return $this->canManage($user, $event);
    }

    /**
     * Determine whether the user can update an expense.
     */
    public function update(User $user, Expense $expense, Event $event): bool
    {
        return $expense->event_id === $event->id && $this->canManage($user, $event);
    }

    /**
     * Determine whether the user can delete an expense.
     */
    public function delete(User $user, Expense $expense, Event $event): bool
    {
        return $expense->event_id === $event->id && $this->canManage($user, $event);
    }

    private function canManage(User $user, Event $event): bool
    {
        return $user->role === UserRole::Admin
            || $user->role === UserRole::Staff
            || $event->user_id === $user->id;
    }
}
