<?php

namespace App\Support;

use Carbon\Carbon;
use Carbon\CarbonInterface;

class DateTimeHelper
{
    public static function timezone(): string
    {
        return (string) config('ecocity.display_timezone', 'Asia/Almaty');
    }

    public static function format(?CarbonInterface $dt, string $format = 'd.m.Y H:i'): string
    {
        if (! $dt) {
            return '—';
        }

        return $dt->copy()->timezone(self::timezone())->format($format);
    }

    public static function toInput(?CarbonInterface $dt): string
    {
        if (! $dt) {
            return '';
        }

        return $dt->copy()->timezone(self::timezone())->format('Y-m-d\TH:i');
    }

    public static function fromAlmatyInput(?string $value): ?Carbon
    {
        if (! $value) {
            return null;
        }

        return Carbon::parse($value, self::timezone())->utc();
    }
}
