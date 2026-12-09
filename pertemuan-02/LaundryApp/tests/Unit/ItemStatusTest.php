<?php

namespace Tests\Unit;

use App\Enums\ItemStatus;
use PHPUnit\Framework\TestCase;

class ItemStatusTest extends TestCase
{
    public function test_ready_only_reachable_from_quality_check(): void
    {
        $this->assertTrue(ItemStatus::QualityCheck->canMoveTo(ItemStatus::Ready));
        $this->assertFalse(ItemStatus::Received->canMoveTo(ItemStatus::Ready));
        $this->assertFalse(ItemStatus::Finishing->canMoveTo(ItemStatus::Ready));
    }

    public function test_ready_is_final(): void
    {
        $this->assertSame([], ItemStatus::Ready->allowedNext());
    }

    public function test_forward_jump_and_rework_allowed(): void
    {
        $this->assertTrue(ItemStatus::Received->canMoveTo(ItemStatus::Ironing)); // "Setrika saja"
        $this->assertTrue(ItemStatus::QualityCheck->canMoveTo(ItemStatus::Washing)); // rework
        $this->assertFalse(ItemStatus::Drying->canMoveTo(ItemStatus::Washing)); // mundur biasa ditolak
    }

    public function test_problem_can_be_raised_and_recovered(): void
    {
        $this->assertTrue(ItemStatus::Washing->canMoveTo(ItemStatus::Problem));
        $this->assertTrue(ItemStatus::Problem->canMoveTo(ItemStatus::Washing));
        $this->assertFalse(ItemStatus::Problem->canMoveTo(ItemStatus::Ready));
    }
}
