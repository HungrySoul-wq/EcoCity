<?php

namespace App\Enums;

enum EventRegistrationStatus: string
{
    case CONFIRMED = 'confirmed';
    case WAITLIST = 'waitlist';
    case CANCELLED_BY_TEAM = 'cancelled_by_team';
    case EXCLUDED_BY_ADMIN = 'excluded_by_admin';
    case CANCELLED_EVENT = 'cancelled_event';
    case WAITLIST_EXPIRED = 'waitlist_expired';

    public function label(): string
    {
        return match ($this) {
            self::CONFIRMED => 'Подтверждена',
            self::WAITLIST => 'В листе ожидания',
            self::CANCELLED_BY_TEAM => 'Отменена командой',
            self::EXCLUDED_BY_ADMIN => 'Исключена администратором',
            self::CANCELLED_EVENT => 'Отменена в связи с отменой мероприятия',
            self::WAITLIST_EXPIRED => 'Не подтверждена (лист ожидания истёк)',
        };
    }

    public function occupiesPlaces(): bool
    {
        return $this === self::CONFIRMED;
    }

    public function isActive(): bool
    {
        return in_array($this, [
            self::CONFIRMED,
            self::WAITLIST,
        ], true);
    }

    /**
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::WAITLIST => [
                self::CONFIRMED,
                self::CANCELLED_BY_TEAM,
                self::EXCLUDED_BY_ADMIN,
                self::CANCELLED_EVENT,
                self::WAITLIST_EXPIRED,
            ],
            self::CONFIRMED => [
                self::CANCELLED_BY_TEAM,
                self::EXCLUDED_BY_ADMIN,
                self::CANCELLED_EVENT,
            ],
            self::CANCELLED_BY_TEAM,
            self::EXCLUDED_BY_ADMIN,
            self::CANCELLED_EVENT,
            self::WAITLIST_EXPIRED => [],
        };
    }
}
