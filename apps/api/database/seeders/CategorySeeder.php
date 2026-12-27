<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

final class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['slug' => 'berline', 'name' => 'Berline', 'position' => 1],
            ['slug' => 'suv', 'name' => 'SUV', 'position' => 2],
            ['slug' => 'pickup', 'name' => 'Pick-up', 'position' => 3],
            ['slug' => 'citadine', 'name' => 'Citadine', 'position' => 4],
            ['slug' => 'break', 'name' => 'Break', 'position' => 5],
            ['slug' => 'coupe', 'name' => 'Coupé', 'position' => 6],
            ['slug' => 'monospace', 'name' => 'Monospace', 'position' => 7],
            ['slug' => 'utilitaire', 'name' => 'Utilitaire', 'position' => 8],
        ];

        foreach ($categories as $category) {
            Category::query()->updateOrCreate(
                ['slug' => $category['slug']],
                [
                    'name' => $category['name'],
                    'position' => $category['position'],
                    'is_active' => true,
                ],
            );
        }
    }
}
