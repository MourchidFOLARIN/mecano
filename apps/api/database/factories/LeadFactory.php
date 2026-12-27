<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use App\Models\Lead;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Lead>
 */
class LeadFactory extends Factory
{
    protected $model = Lead::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'vehicle_id' => Vehicle::factory(),
            'name' => fake()->name(),
            'phone' => fake()->numerify('##########'),
            'email' => fake()->optional()->safeEmail(),
            'message' => fake()->optional()->sentence(),
            'source' => LeadSource::Form,
            'status' => LeadStatus::New,
            'internal_notes' => null,
            'assigned_to' => null,
        ];
    }
}
