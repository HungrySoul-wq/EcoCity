<?php

namespace App\Enums;

enum TeamInvitationStatus: string
{
    case ACTIVE = 'active';
    case EXPIRED = 'expired';
    case REVOKED = 'revoked';
    case EXHAUSTED = 'exhausted';

    public function label(): string
    {
        return match ($this) {
            self::ACTIVE => 'Действует',
            self::EXPIRED => 'Истекло',
            self::REVOKED => 'Отозвано',
            self::EXHAUSTED => 'Лимит использований исчерпан',
        };
    }
}
