<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\FuelType;
use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use App\Enums\TransmissionType;
use App\Enums\VehicleCondition;
use App\Enums\VehicleStatus;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Feature;
use App\Models\Lead;
use App\Models\Vehicle;
use App\Models\VehicleImage;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Données de démonstration strictement locales.
 * Ne jamais exécuter en production : php artisan db:seed --class=DemoSeeder
 */
final class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            throw new RuntimeException('DemoSeeder est réservé à l\'environnement local et ne doit pas tourner en production.');
        }

        $brand = Brand::query()->where('slug', 'toyota')->first() ?? Brand::factory()->create([
            'slug' => 'toyota',
            'name' => 'Toyota',
        ]);
        $category = Category::query()->where('slug', 'berline')->first() ?? Category::factory()->create([
            'slug' => 'berline',
            'name' => 'Berline',
        ]);

        $vehicle = Vehicle::query()->updateOrCreate(
            ['reference' => 'DEMO-0001'],
            [
                'slug' => 'demo-toyota-corolla-2020',
                'brand_id' => $brand->id,
                'category_id' => $category->id,
                'model' => 'Corolla (démonstration)',
                'year' => 2020,
                'mileage_km' => 52000,
                'price_fcfa' => 8500000,
                'promo_price_fcfa' => null,
                'fuel' => FuelType::Essence,
                'transmission' => TransmissionType::Automatique,
                'condition' => VehicleCondition::Bon,
                'color' => 'Gris',
                'description' => 'Annonce de démonstration locale. Ne pas utiliser en production.',
                'status' => VehicleStatus::Published,
                'is_featured' => true,
                'published_at' => now()->subDays(2),
            ],
        );

        VehicleImage::query()->updateOrCreate(
            [
                'vehicle_id' => $vehicle->id,
                'path' => 'vehicles/demo/demo-0001-main.jpg',
            ],
            [
                'disk' => 'public',
                'mime' => 'image/jpeg',
                'bytes' => 180000,
                'width' => 1600,
                'height' => 1200,
                'alt' => 'Photo de démonstration',
                'position' => 0,
                'is_main' => true,
            ],
        );

        $feature = Feature::query()->where('slug', 'climatisation')->first();
        if ($feature !== null) {
            $vehicle->features()->syncWithoutDetaching([$feature->id]);
        }

        Lead::query()->updateOrCreate(
            [
                'vehicle_id' => $vehicle->id,
                'phone' => '0000000000',
            ],
            [
                'name' => 'Prospect démonstration',
                'email' => null,
                'message' => 'Demande fictive pour les tests locaux.',
                'source' => LeadSource::Form,
                'status' => LeadStatus::New,
            ],
        );
    }
}
