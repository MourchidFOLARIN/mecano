<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Brand;
use Illuminate\Database\Seeder;

final class BrandSeeder extends Seeder
{
    public function run(): void
    {
        $brands = [
            ['slug' => 'toyota', 'name' => 'Toyota', 'position' => 1],
            ['slug' => 'mercedes-benz', 'name' => 'Mercedes-Benz', 'position' => 2],
            ['slug' => 'peugeot', 'name' => 'Peugeot', 'position' => 3],
            ['slug' => 'hyundai', 'name' => 'Hyundai', 'position' => 4],
            ['slug' => 'kia', 'name' => 'Kia', 'position' => 5],
            ['slug' => 'nissan', 'name' => 'Nissan', 'position' => 6],
            ['slug' => 'renault', 'name' => 'Renault', 'position' => 7],
            ['slug' => 'volkswagen', 'name' => 'Volkswagen', 'position' => 8],
            ['slug' => 'bmw', 'name' => 'BMW', 'position' => 9],
            ['slug' => 'ford', 'name' => 'Ford', 'position' => 10],
            ['slug' => 'mitsubishi', 'name' => 'Mitsubishi', 'position' => 11],
            ['slug' => 'honda', 'name' => 'Honda', 'position' => 12],
            ['slug' => 'suzuki', 'name' => 'Suzuki', 'position' => 13],
            ['slug' => 'mazda', 'name' => 'Mazda', 'position' => 14],
        ];

        foreach ($brands as $brand) {
            Brand::query()->updateOrCreate(
                ['slug' => $brand['slug']],
                [
                    'name' => $brand['name'],
                    'position' => $brand['position'],
                    'is_active' => true,
                ],
            );
        }
    }
}
