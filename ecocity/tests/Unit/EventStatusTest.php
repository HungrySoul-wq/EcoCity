<?php

namespace Tests\Unit;

use App\Enums\EventStatus;
use PHPUnit\Framework\TestCase;

class EventStatusTest extends TestCase
{
    public function test_labels_and_allowed_transitions(): void
    {
        $this->assertSame('Черновик', EventStatus::DRAFT->label());
        $this->assertSame('Регистрация открыта', EventStatus::REGISTRATION_OPEN->label());
        $this->assertTrue(EventStatus::DRAFT->canTransitionTo(EventStatus::REGISTRATION_OPEN));
        $this->assertFalse(EventStatus::DRAFT->canTransitionTo(EventStatus::COMPLETED));
        $this->assertSame([], EventStatus::CANCELLED->allowedTransitions());
        $this->assertSame([], EventStatus::COMPLETED->allowedTransitions());
    }
}
