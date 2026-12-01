<?php

namespace App\Policies;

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
        return $event->user_id === $user->id;
    }

    /**
     * Determine whether the user can update an expense.
     */
    public function update(User $user, Expense $expense, Event $event): bool
    {
        return $expense->event_id === $event->id && $event->user_id === $user->id;
    }

    /**
     * Determine whether the user can delete an expense.
     */
    public function delete(User $user, Expense $expense, Event $event): bool
    {
        return $expense->event_id === $event->id && $event->user_id === $user->id;
    }
}
