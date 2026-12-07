<?php

namespace App\Enums;

enum VolunteerParticipationFormat: string
{
    case INDIVIDUAL = 'individual';
    case TEAM = 'team';

    public function label(): string
    {
        return match ($this) {
            self::INDIVIDUAL => 'Индивидуальное участие',
            self::TEAM => 'Участие в составе команды',
        };
    }
}
