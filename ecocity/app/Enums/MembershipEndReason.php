<?php

namespace App\Enums;

enum MembershipEndReason: string
{
    case LEFT_VOLUNTARILY = 'left_voluntarily';
    case EXCLUDED_BY_CAPTAIN = 'excluded_by_captain';
    case EXCLUDED_BY_ADMIN = 'excluded_by_admin';
    case BLOCKED = 'blocked';
    case TEAM_DISBANDED = 'team_disbanded';

    public function label(): string
    {
        return match ($this) {
            self::LEFT_VOLUNTARILY => 'Вышел сам',
            self::EXCLUDED_BY_CAPTAIN => 'Исключён капитаном',
            self::EXCLUDED_BY_ADMIN => 'Исключён администратором',
            self::BLOCKED => 'Заблокирован',
            self::TEAM_DISBANDED => 'Команда расформирована',
        };
    }
}
