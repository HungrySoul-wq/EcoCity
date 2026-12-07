<?php

namespace App\Support;

class PhoneNumberNormalizer
{
    public static function normalize(?string $phone): ?string
    {
        if ($phone === null) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if (strlen($digits) === 11 && $digits[0] === '8') {
            $digits = '7'.substr($digits, 1);
        } elseif (strlen($digits) === 10) {
            $digits = '7'.$digits;
        }

        if (strlen($digits) !== 11 || $digits[0] !== '7') {
            return null;
        }

        return '+'.$digits;
    }

    public static function format(?string $phone): string
    {
        if ($phone === null || $phone === '') {
            return '';
        }

        $normalized = self::normalize($phone);

        if ($normalized === null) {
            return $phone;
        }

        $digits = substr($normalized, 1);

        return sprintf(
            '+%s (%s) %s-%s-%s',
            $digits[0],
            substr($digits, 1, 3),
            substr($digits, 4, 3),
            substr($digits, 7, 2),
            substr($digits, 9, 2),
        );
    }

    public static function searchTokens(string $query): array
    {
        $trimmed = trim($query);
        $digits = preg_replace('/\D+/', '', $trimmed) ?? '';
        $tokens = [$trimmed];

        if ($digits !== '') {
            if (strlen($digits) === 11 && $digits[0] === '8') {
                $tokens[] = '7'.substr($digits, 1);
                $tokens[] = '+7'.substr($digits, 1);
            } else {
                $tokens[] = $digits;
                if (str_starts_with($digits, '8') && strlen($digits) > 1) {
                    $tokens[] = '7'.substr($digits, 1);
                }
            }
        }

        return array_values(array_unique(array_filter($tokens, static fn (string $v): bool => $v !== '')));
    }
}
