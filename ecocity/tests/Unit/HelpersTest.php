<?php

namespace Tests\Unit;

use App\Support\DateTimeHelper;
use App\Support\PhoneHelper;
use App\Support\TeamNameNormalizer;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

class HelpersTest extends TestCase
{
    public function test_phone_normalization_and_formatting(): void
    {
        $this->assertSame('+77011234567', PhoneHelper::normalize('+7 (701) 123-45-67'));
        $this->assertSame('+77011234567', PhoneHelper::normalize('87011234567'));
        $this->assertNull(PhoneHelper::normalize('12345'));
        $this->assertSame('+7 (701) 123-45-67', PhoneHelper::format('+77011234567'));
    }

    public function test_team_name_normalizer_collapses_spaces_and_case(): void
    {
        $this->assertSame(
            TeamNameNormalizer::normalize('  Зелёный   Патруль '),
            TeamNameNormalizer::normalize('зелёный патруль')
        );
    }

    public function test_datetime_helper_converts_between_almaty_and_utc(): void
    {
        $utc = DateTimeHelper::fromAlmatyInput('2026-12-10T10:00');
        $this->assertInstanceOf(Carbon::class, $utc);
        $this->assertSame('UTC', $utc->timezoneName);
        $this->assertSame('10.12.2026 10:00', DateTimeHelper::format($utc));
    }
}
