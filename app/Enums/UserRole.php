<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Organizer = 'organizer';
    case Staff = 'staff';
    case Viewer = 'viewer';

    /**
     * The abilities granted to the role.
     *
     * @return list<string>
     */
    public function abilities(): array
    {
        $abilities = match ($this) {
            self::Admin => TokenAbility::cases(),
            self::Organizer => [
                TokenAbility::EventsRead,
                TokenAbility::EventsCreate,
                TokenAbility::EventsUpdate,
                TokenAbility::EventsDelete,
                TokenAbility::GuestsManage,
                TokenAbility::ExpensesManage,
                TokenAbility::ContributionsManage,
            ],
            self::Staff => [
                TokenAbility::EventsRead,
                TokenAbility::GuestsManage,
                TokenAbility::ExpensesManage,
                TokenAbility::ContributionsManage,
            ],
            self::Viewer => [
                TokenAbility::EventsRead,
            ],
        };

        return array_map(fn (TokenAbility $ability) => $ability->value, $abilities);
    }
}
