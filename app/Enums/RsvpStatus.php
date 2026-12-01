<?php

namespace App\Enums;

enum RsvpStatus: string
{
    case Invited = 'invited';
    case Accepted = 'accepted';
    case Declined = 'declined';
    case Maybe = 'maybe';
}
