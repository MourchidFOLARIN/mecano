<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Enums\VehicleStatus;
use PHPUnit\Framework\TestCase;

class VehicleStatusTest extends TestCase
{
    public function test_draft_cannot_jump_to_sold(): void
    {
        $this->assertFalse(VehicleStatus::Draft->canTransitionTo(VehicleStatus::Sold));
        $this->assertTrue(VehicleStatus::Draft->canTransitionTo(VehicleStatus::Published));
    }

    public function test_sold_can_return_to_published_but_not_draft(): void
    {
        $this->assertTrue(VehicleStatus::Sold->canTransitionTo(VehicleStatus::Published));
        $this->assertFalse(VehicleStatus::Sold->canTransitionTo(VehicleStatus::Draft));
    }
}
