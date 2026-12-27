<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\FuelType;
use App\Enums\TransmissionType;
use App\Enums\VehicleCondition;
use App\Enums\VehicleStatus;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Vehicle>
 */
class VehicleFactory extends Factory
{
    protected $model = Vehicle::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $year = fake()->numberBetween(2008, 2025);
        $model = fake()->randomElement(['Corolla', 'RAV4', 'Hilux', '208', 'Tucson', 'Sportage']);
        $suffix = fake()->unique()->numerify('####');

        return [
            'reference' => 'VH-'.$suffix,
            'slug' => Str::slug("vehicule-{$model}-{$year}-{$suffix}"),
            'brand_id' => Brand::factory(),
            'category_id' => Category::factory(),
            'model' => $model,
            'version' => fake()->optional()->randomElement(['Base', 'Confort', 'Luxe']),
            'year' => $year,
            'mileage_km' => fake()->numberBetween(10000, 180000),
            'price_fcfa' => fake()->numberBetween(25, 250) * 100000,
            'promo_price_fcfa' => null,
            'fuel' => fake()->randomElement(FuelType::cases()),
            'transmission' => fake()->randomElement(TransmissionType::cases()),
            'condition' => fake()->randomElement(VehicleCondition::cases()),
            'color' => fake()->randomElement(['Noir', 'Blanc', 'Gris', 'Bleu']),
            'engine_cc' => fake()->optional()->numberBetween(1000, 4000),
            'power_hp' => fake()->optional()->numberBetween(70, 300),
            'doors' => fake()->randomElement([3, 5]),
            'seats' => fake()->randomElement([5, 7]),
            'description' => fake()->optional(0.8)->paragraph(),
            'location' => null,
            'status' => VehicleStatus::Published,
            'is_featured' => false,
            'published_at' => now()->subDays(fake()->numberBetween(1, 40)),
            'sold_at' => null,
            'views_count' => 0,
            'whatsapp_clicks_count' => 0,
        ];
    }

    public function draft(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => VehicleStatus::Draft,
            'published_at' => null,
            'sold_at' => null,
            'is_featured' => false,
        ]);
    }

    public function published(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => VehicleStatus::Published,
            'published_at' => now()->subDays(3),
            'sold_at' => null,
        ]);
    }

    public function reserved(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => VehicleStatus::Reserved,
            'published_at' => now()->subDays(8),
            'sold_at' => null,
        ]);
    }

    public function sold(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => VehicleStatus::Sold,
            'published_at' => now()->subDays(40),
            'sold_at' => now()->subDays(5),
            'is_featured' => false,
        ]);
    }

    public function featured(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_featured' => true,
            'status' => VehicleStatus::Published,
            'published_at' => now()->subDay(),
        ]);
    }

    public function withPromo(): static
    {
        return $this->state(function (array $attributes) {
            $price = (int) $attributes['price_fcfa'];

            return [
                'promo_price_fcfa' => (int) max(1, $price - 200000),
            ];
        });
    }
}
