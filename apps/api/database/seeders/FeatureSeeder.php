<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Feature;
use Illuminate\Database\Seeder;

final class FeatureSeeder extends Seeder
{
    public function run(): void
    {
        $features = [
            ['slug' => 'climatisation', 'name' => 'Climatisation', 'group' => 'confort'],
            ['slug' => 'direction-assistee', 'name' => 'Direction assistée', 'group' => 'confort'],
            ['slug' => 'vitres-electriques', 'name' => 'Vitres électriques', 'group' => 'confort'],
            ['slug' => 'sieges-cuir', 'name' => 'Sièges cuir', 'group' => 'confort'],
            ['slug' => 'abs', 'name' => 'ABS', 'group' => 'securite'],
            ['slug' => 'airbags', 'name' => 'Airbags', 'group' => 'securite'],
            ['slug' => 'camera-recul', 'name' => 'Caméra de recul', 'group' => 'securite'],
            ['slug' => 'radar-recul', 'name' => 'Radar de recul', 'group' => 'securite'],
            ['slug' => 'bluetooth', 'name' => 'Bluetooth', 'group' => 'multimedia'],
            ['slug' => 'gps', 'name' => 'GPS', 'group' => 'multimedia'],
            ['slug' => 'ecran-tactile', 'name' => 'Écran tactile', 'group' => 'multimedia'],
        ];

        foreach ($features as $feature) {
            Feature::query()->updateOrCreate(
                ['slug' => $feature['slug']],
                [
                    'name' => $feature['name'],
                    'group' => $feature['group'],
                ],
            );
        }
    }
}
