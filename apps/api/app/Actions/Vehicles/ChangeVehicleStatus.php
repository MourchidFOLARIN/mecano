<?php

declare(strict_types=1);

namespace App\Actions\Vehicles;

use App\Enums\VehicleStatus;
use App\Exceptions\InvalidStatusTransitionException;
use App\Exceptions\VehicleNotPublishableException;
use App\Models\Vehicle;

final readonly class ChangeVehicleStatus
{
    public function handle(Vehicle $vehicle, VehicleStatus $to): Vehicle
    {
        $from = $vehicle->status;

        if (! $from->canTransitionTo($to)) {
            throw new InvalidStatusTransitionException($from->value, $to->value);
        }

        if ($to === VehicleStatus::Published && ! $vehicle->isPublishable()) {
            throw new VehicleNotPublishableException;
        }

        $vehicle->status = $to;

        if ($to === VehicleStatus::Published && $vehicle->published_at === null) {
            $vehicle->published_at = now();
        }

        if ($to === VehicleStatus::Sold) {
            $vehicle->sold_at = now();
        }

        if ($to === VehicleStatus::Published && $from === VehicleStatus::Sold) {
            $vehicle->sold_at = null;
        }

        $vehicle->save();

        return $vehicle->refresh();
    }
}
