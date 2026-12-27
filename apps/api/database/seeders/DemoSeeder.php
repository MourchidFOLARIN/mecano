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
use App\Models\SiteSetting;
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

        SiteSetting::setValue('company_name', 'Concession démonstration');
        SiteSetting::setValue('hero_title', 'Des annonces de démonstration, prêtes à être remplacées.');
        SiteSetting::setValue('about_content', "Texte de démonstration locale.\nIl ne décrit aucune entreprise réelle et doit être remplacé.");
        SiteSetting::setValue('opening_hours', [
            'Lundi – Vendredi' => 'Horaires de démonstration',
            'Samedi' => 'Horaires de démonstration',
        ]);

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

        $secondBrand = Brand::query()->where('slug', 'hyundai')->first() ?? $brand;
        $secondCategory = Category::query()->where('slug', 'suv')->first() ?? $category;

        $second = Vehicle::query()->updateOrCreate(
            ['reference' => 'DEMO-0002'],
            [
                'slug' => 'demo-hyundai-tucson-2021',
                'brand_id' => $secondBrand->id,
                'category_id' => $secondCategory->id,
                'model' => 'Tucson (démonstration)',
                'year' => 2021,
                'mileage_km' => 41000,
                'price_fcfa' => 12500000,
                'promo_price_fcfa' => 11900000,
                'fuel' => FuelType::Diesel,
                'transmission' => TransmissionType::Automatique,
                'condition' => VehicleCondition::Excellent,
                'color' => 'Blanc',
                'description' => 'Seconde annonce de démonstration locale.',
                'status' => VehicleStatus::Published,
                'is_featured' => false,
                'published_at' => now()->subDay(),
            ],
        );

        VehicleImage::query()->updateOrCreate(
            [
                'vehicle_id' => $second->id,
                'path' => 'vehicles/demo/demo-0002-main.jpg',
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
