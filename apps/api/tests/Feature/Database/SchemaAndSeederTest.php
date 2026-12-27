<?php

declare(strict_types=1);

namespace Tests\Feature\Database;

use App\Actions\Vehicles\ChangeVehicleStatus;
use App\Enums\VehicleStatus;
use App\Exceptions\VehicleNotPublishableException;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Feature;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleImage;
use App\Support\WhatsAppUrlBuilder;
use Database\Seeders\BrandSeeder;
use Database\Seeders\CategorySeeder;
use Database\Seeders\FeatureSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SchemaAndSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_business_tables_exist(): void
    {
        foreach ([
            'users',
            'brands',
            'categories',
            'vehicles',
            'vehicle_images',
            'features',
            'vehicle_feature',
            'leads',
            'whatsapp_clicks',
            'site_settings',
            'activity_logs',
        ] as $table) {
            $this->assertTrue(Schema::hasTable($table), "Table {$table} manquante");
        }

        $this->assertTrue(Schema::hasColumns('users', ['role', 'is_active']));
        $this->assertTrue(Schema::hasColumns('vehicles', ['reference', 'price_fcfa', 'promo_price_fcfa', 'deleted_at']));
    }

    public function test_reference_seeders_insert_catalog_data_without_vehicles(): void
    {
        $this->seed([BrandSeeder::class, CategorySeeder::class, FeatureSeeder::class]);

        $this->assertGreaterThan(5, Brand::query()->count());
        $this->assertGreaterThan(3, Category::query()->count());
        $this->assertGreaterThan(5, Feature::query()->count());
        $this->assertSame(0, Vehicle::query()->count());
        $this->assertSame(0, User::query()->count());
    }

    public function test_publishing_requires_a_main_image(): void
    {
        $vehicle = Vehicle::factory()->draft()->create();

        $this->expectException(VehicleNotPublishableException::class);

        app(ChangeVehicleStatus::class)->handle($vehicle, VehicleStatus::Published);
    }

    public function test_publishing_succeeds_with_a_main_image(): void
    {
        $vehicle = Vehicle::factory()->draft()->create();
        VehicleImage::factory()->for($vehicle)->main()->create();

        $updated = app(ChangeVehicleStatus::class)->handle($vehicle->fresh(), VehicleStatus::Published);

        $this->assertSame(VehicleStatus::Published, $updated->status);
        $this->assertNotNull($updated->published_at);
    }

    public function test_whatsapp_url_is_null_without_configured_number(): void
    {
        $vehicle = Vehicle::factory()->create();

        $this->assertNull(WhatsAppUrlBuilder::build($vehicle));
    }
}
