<?php

namespace Tests\Unit;

use App\Support\PhoneNumberNormalizer;
use PHPUnit\Framework\TestCase;

class PhoneNumberNormalizerTest extends TestCase
{
    public function test_normalizes_and_formats_kazakhstan_numbers(): void
    {
        $this->assertSame('+77011234567', PhoneNumberNormalizer::normalize('+7 (701) 123-45-67'));
        $this->assertSame('+77011234567', PhoneNumberNormalizer::normalize('87011234567'));
        $this->assertSame('+77011234567', PhoneNumberNormalizer::normalize('7 701 123 45 67'));
        $this->assertSame('+77011234567', PhoneNumberNormalizer::normalize('+77011234567'));
        $this->assertNull(PhoneNumberNormalizer::normalize('12345'));
        $this->assertSame('+7 (701) 123-45-67', PhoneNumberNormalizer::format('+77011234567'));
    }
}
