<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Vehicle;
use App\Models\VehicleImage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VehicleImage>
 */
class VehicleImageFactory extends Factory
{
    protected $model = VehicleImage::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'vehicle_id' => Vehicle::factory(),
            'disk' => 'public',
            'path' => 'vehicles/demo/'.fake()->uuid().'.jpg',
            'thumb_path' => null,
            'mime' => 'image/jpeg',
            'bytes' => 240000,
            'width' => 1600,
            'height' => 1200,
            'alt' => 'Photo véhicule',
            'position' => 0,
            'is_main' => false,
        ];
    }

    public function main(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_main' => true,
            'position' => 0,
        ]);
    }
}
