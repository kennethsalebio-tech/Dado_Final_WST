<?php

namespace App\Enums;

enum TokenAbility: string
{
    case EventsRead = 'events:read';
    case EventsWrite = 'events:write';
}
