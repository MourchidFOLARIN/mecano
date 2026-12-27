<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\FuelType;
use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use App\Enums\TransmissionType;
use App\Enums\VehicleCondition;
use App\Enums\VehicleStatus;
use App\Models\ActivityLog;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Feature;
use App\Models\Lead;
use App\Models\SiteSetting;
use App\Models\Vehicle;
use App\Models\VehicleImage;
use App\Models\WhatsappClick;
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
        SiteSetting::setValue('hero_title', 'Trouvez votre prochain véhicule en toute confiance');
        SiteSetting::setValue('hero_subtitle', 'Véhicules contrôlés, prix transparents, contact direct sur WhatsApp.');
        SiteSetting::setValue('hero_cta_label', 'Voir les véhicules');
        SiteSetting::setValue('hero_image_path', 'images/hero-placeholder.jpg');
        SiteSetting::setValue('whatsapp_number', '0000000000');
        SiteSetting::setValue('about_content', "Texte de démonstration locale.\nIl ne décrit aucune entreprise réelle et doit être remplacé.");
        SiteSetting::setValue('opening_hours', [
            'Lundi – Vendredi' => 'Horaires de démonstration',
            'Samedi' => 'Horaires de démonstration',
        ]);

        $toyota = Brand::query()->where('slug', 'toyota')->first() ?? Brand::factory()->create(['slug' => 'toyota', 'name' => 'Toyota']);
        $hyundai = Brand::query()->where('slug', 'hyundai')->first() ?? Brand::factory()->create(['slug' => 'hyundai', 'name' => 'Hyundai']);
        $berline = Category::query()->where('slug', 'berline')->first() ?? Category::factory()->create(['slug' => 'berline', 'name' => 'Berline']);
        $suv = Category::query()->where('slug', 'suv')->first() ?? Category::factory()->create(['slug' => 'suv', 'name' => 'SUV']);

        $corolla = $this->vehicle('DEMO-0001', [
            'slug' => 'demo-toyota-corolla-2020',
            'brand_id' => $toyota->id,
            'category_id' => $berline->id,
            'model' => 'Corolla',
            'version' => 'Confort (démonstration)',
            'year' => 2020,
            'mileage_km' => 52000,
            'price_fcfa' => 8500000,
            'fuel' => FuelType::Essence,
            'transmission' => TransmissionType::Automatique,
            'condition' => VehicleCondition::Bon,
            'color' => 'Gris',
            'engine_cc' => 1800,
            'power_hp' => 140,
            'doors' => 4,
            'seats' => 5,
            'location' => 'Ville de démonstration',
            'description' => 'Annonce de démonstration locale. Ne pas utiliser en production.',
            'status' => VehicleStatus::Published,
            'is_featured' => true,
            'published_at' => now()->subDays(2),
        ]);

        $tucson = $this->vehicle('DEMO-0002', [
            'slug' => 'demo-hyundai-tucson-2021',
            'brand_id' => $hyundai->id,
            'category_id' => $suv->id,
            'model' => 'Tucson',
            'version' => 'Démonstration',
            'year' => 2021,
            'mileage_km' => 41000,
            'price_fcfa' => 12500000,
            'promo_price_fcfa' => 11900000,
            'fuel' => FuelType::Diesel,
            'transmission' => TransmissionType::Automatique,
            'condition' => VehicleCondition::Excellent,
            'color' => 'Blanc',
            'location' => 'Ville de démonstration',
            'description' => 'Seconde annonce de démonstration locale.',
            'status' => VehicleStatus::Published,
            'is_featured' => false,
            'published_at' => now()->subDay(),
        ]);

        $this->vehicle('DEMO-0003', [
            'slug' => 'demo-toyota-rav4-2019',
            'brand_id' => $toyota->id,
            'category_id' => $suv->id,
            'model' => 'RAV4',
            'version' => 'Démonstration',
            'year' => 2019,
            'mileage_km' => 78000,
            'price_fcfa' => 14200000,
            'fuel' => FuelType::Hybride,
            'transmission' => TransmissionType::Automatique,
            'condition' => VehicleCondition::Bon,
            'status' => VehicleStatus::Reserved,
            'published_at' => now()->subDays(6),
        ]);

        $this->vehicle('DEMO-0004', [
            'slug' => 'demo-toyota-hilux-2018',
            'brand_id' => $toyota->id,
            'category_id' => $suv->id,
            'model' => 'Hilux',
            'version' => 'Démonstration',
            'year' => 2018,
            'mileage_km' => 99000,
            'price_fcfa' => 11000000,
            'fuel' => FuelType::Diesel,
            'transmission' => TransmissionType::Manuelle,
            'condition' => VehicleCondition::Bon,
            'status' => VehicleStatus::Sold,
            'published_at' => now()->subDays(20),
            'sold_at' => now()->subDays(3),
        ]);

        $feature = Feature::query()->where('slug', 'climatisation')->first();
        if ($feature !== null) {
            $corolla->features()->syncWithoutDetaching([$feature->id]);
        }

        Lead::query()->updateOrCreate(
            [
                'vehicle_id' => $corolla->id,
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

        WhatsappClick::query()->updateOrCreate(
            [
                'vehicle_id' => $corolla->id,
                'referer_path' => '/vehicules/demo-toyota-corolla-2020',
            ],
            [
                'ip_hash' => hash('sha256', 'demo-click'),
                'referer_host' => 'localhost',
                'created_at' => now()->subHours(3),
            ],
        );
        $corolla->forceFill(['whatsapp_clicks_count' => 1])->save();

        ActivityLog::query()->updateOrCreate(
            ['action' => 'demo.seed', 'subject_type' => Vehicle::class, 'subject_id' => $corolla->id],
            [
                'user_id' => null,
                'properties' => ['note' => 'Jeu de démonstration local'],
                'created_at' => now(),
            ],
        );

        unset($tucson);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function vehicle(string $reference, array $attributes): Vehicle
    {
        $vehicle = Vehicle::query()->updateOrCreate(['reference' => $reference], $attributes);

        VehicleImage::query()->where('vehicle_id', $vehicle->id)->delete();

        VehicleImage::query()->updateOrCreate(
            [
                'vehicle_id' => $vehicle->id,
                'path' => 'images/vehicle-placeholder.jpg',
            ],
            [
                'disk' => 'public',
                'mime' => 'image/jpeg',
                'bytes' => 180000,
                'width' => 1152,
                'height' => 864,
                'alt' => 'Photo de démonstration',
                'position' => 0,
                'is_main' => true,
            ],
        );

        if ($reference === 'DEMO-0001') {
            VehicleImage::query()->updateOrCreate(
                [
                    'vehicle_id' => $vehicle->id,
                    'path' => 'images/hero-placeholder.jpg',
                ],
                [
                    'disk' => 'public',
                    'mime' => 'image/jpeg',
                    'bytes' => 180000,
                    'width' => 1280,
                    'height' => 720,
                    'alt' => 'Seconde photo de démonstration',
                    'position' => 1,
                    'is_main' => false,
                ],
            );
        }

        return $vehicle;
    }
}
