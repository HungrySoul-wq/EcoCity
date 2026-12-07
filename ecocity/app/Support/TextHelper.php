<?php

namespace App\Support;

class TextHelper
{
    public static function metaDescription(string $text, int $limit = 160): string
    {
        $clean = trim((string) preg_replace('/\s+/u', ' ', strip_tags($text)));

        if (mb_strlen($clean) <= $limit) {
            return $clean;
        }

        $slice = mb_substr($clean, 0, $limit - 1);
        $lastSpace = mb_strrpos($slice, ' ');

        if ($lastSpace !== false && $lastSpace > 0) {
            $slice = mb_substr($slice, 0, $lastSpace);
        }

        return rtrim($slice, ".,;:!? \t\n\r\0\x0B").'…';
    }
}
