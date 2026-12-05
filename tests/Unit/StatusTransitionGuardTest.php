<?php

namespace Tests\Unit;

use App\Exceptions\InvalidTransitionException;
use App\Services\StatusTransitionGuard;
use App\Support\Status;
use PHPUnit\Framework\TestCase;

class StatusTransitionGuardTest extends TestCase
{
    public function test_allowed_and_forbidden_transitions(): void
    {
        $g = new StatusTransitionGuard();
        $this->assertTrue($g->isAllowed(null, Status::NEW));
        $this->assertTrue($g->isAllowed(Status::IN_PROGRESS, Status::AWAITING)); // T8
        $this->assertFalse($g->isAllowed(Status::NEW, Status::COMPLETED));
        $this->assertFalse($g->isAllowed(Status::COMPLETED, Status::NEW));       // кінцевий статус
        $this->assertFalse($g->isAllowed(Status::REJECTED, Status::APPROVED));   // кінцевий статус
    }

    public function test_invalid_transition_throws(): void   // TC-BIZ-04
    {
        $this->expectException(InvalidTransitionException::class);
        (new StatusTransitionGuard())->assertAllowed(Status::NEW, Status::COMPLETED);
    }
}
