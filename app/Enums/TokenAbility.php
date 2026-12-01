<?php

namespace App\Enums;

enum TokenAbility: string
{
    case EventsRead = 'events:read';
    case EventsCreate = 'events:create';
    case EventsUpdate = 'events:update';
    case EventsDelete = 'events:delete';
    case GuestsManage = 'guests:manage';
    case ExpensesManage = 'expenses:manage';
    case ContributionsManage = 'contributions:manage';
    case UsersManage = 'users:manage';
}
