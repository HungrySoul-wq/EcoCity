<?php

namespace App\Enums;

enum TeamJoinRequestStatus: string
{
    case PENDING = 'pending';
    case APPROVED = 'approved';
    case REJECTED = 'rejected';
    case WITHDRAWN = 'withdrawn';
    case ANNULLED = 'annulled';

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'На рассмотрении',
            self::APPROVED => 'Одобрена',
            self::REJECTED => 'Отклонена',
            self::WITHDRAWN => 'Отозвана',
            self::ANNULLED => 'Аннулирована',
        };
    }

    public function isPending(): bool
    {
        return $this === self::PENDING;
    }

    /**
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::PENDING => [
                self::APPROVED,
                self::REJECTED,
                self::WITHDRAWN,
                self::ANNULLED,
            ],
            self::APPROVED,
            self::REJECTED,
            self::WITHDRAWN,
            self::ANNULLED => [],
        };
    }
}
