<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use App\Enums\UserRole;
use App\Enums\VehicleStatus;
use App\Livewire\Admin\VehicleForm;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Lead;
use App\Models\SiteSetting;
use App\Models\User;
use App\Models\Vehicle;
use App\Support\CatalogCache;
use App\Support\SiteProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class RouteSmokeAndEdgeCasesTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_public_and_admin_get_routes_render_cleanly_without_500_or_bad_wording(): void
    {
        $brand = Brand::factory()->create(['name' => 'Toyota', 'slug' => 'toyota']);
        $category = Category::factory()->create(['name' => 'Berline', 'slug' => 'berline']);
        $vehicle = Vehicle::factory()->published()->create([
            'brand_id' => $brand->id,
            'category_id' => $category->id,
            'slug' => 'toyota-corolla-smoke',
            'is_featured' => true,
        ]);
        $lead = Lead::factory()->create([
            'vehicle_id' => $vehicle->id,
            'source' => LeadSource::VehicleForm,
            'status' => LeadStatus::New,
        ]);
        $superAdmin = User::factory()->create(['role' => UserRole::SuperAdmin, 'is_active' => true]);
        $otherUser = User::factory()->create(['role' => UserRole::Admin, 'is_active' => true]);

        SiteSetting::setValue('company_name', 'Mecano Test');

        $publicRoutes = [
            route('home'),
            route('catalog.index'),
            route('vehicles.show', $vehicle->slug),
            route('pages.about'),
            route('pages.contact'),
            route('pages.terms'),
            route('pages.privacy'),
            route('seo.sitemap'),
            route('seo.robots'),
        ];

        foreach ($publicRoutes as $url) {
            $resp = $this->get($url);
            $resp->assertOk();
            $body = (string) $resp->getContent();
            $this->assertStringNotContainsString('<\/script>', $body, "Balise script mal fermée sur {$url}");
            $this->assertDoesNotMatchRegularExpression('/whatsapp[^.\n]{0,60}message(s)? envoy[ée]/iu', $body);
        }

        $adminRoutes = [
            route('admin.dashboard'),
            route('admin.dashboard', ['periode' => 7]),
            route('admin.dashboard', ['periode' => 30]),
            route('admin.dashboard', ['periode' => 90]),
            route('admin.vehicles.index'),
            route('admin.vehicles.create'),
            route('admin.vehicles.edit', $vehicle),
            route('admin.leads.index'),
            route('admin.leads.show', $lead),
            route('admin.clicks.index'),
            route('admin.activity.index'),
            route('admin.users.index'),
            route('admin.users.create'),
            route('admin.users.edit', $otherUser),
            route('admin.settings.edit'),
        ];

        foreach ($adminRoutes as $url) {
            $resp = $this->actingAs($superAdmin)->get($url);
            $resp->assertOk();
            $this->assertStringNotContainsString('<\/script>', (string) $resp->getContent());
        }
    }

    public function test_authorization_matrix_for_admin_vs_super_admin_and_inactive_user(): void
    {
        $brand = Brand::factory()->create();
        $vehicle = Vehicle::factory()->published()->create(['brand_id' => $brand->id]);
        $lead = Lead::factory()->create(['vehicle_id' => $vehicle->id]);
        $admin = User::factory()->create(['role' => UserRole::Admin, 'is_active' => true]);
        $target = User::factory()->create(['role' => UserRole::Admin, 'is_active' => true]);
        $inactive = User::factory()->create(['role' => UserRole::SuperAdmin, 'is_active' => false]);

        // Un admin actif accède aux écrans opérationnels
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($admin)->get(route('admin.vehicles.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.leads.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.leads.show', $lead))->assertOk();
        $this->actingAs($admin)->get(route('admin.clicks.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.activity.index'))->assertOk();

        // Un admin standard est bloqué (403) sur toutes les routes super_admin
        $this->actingAs($admin)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.users.create'))->assertForbidden();
        $this->actingAs($admin)->post(route('admin.users.store'), [])->assertForbidden();
        $this->actingAs($admin)->get(route('admin.users.edit', $target))->assertForbidden();
        $this->actingAs($admin)->put(route('admin.users.update', $target), [])->assertForbidden();
        $this->actingAs($admin)->post(route('admin.users.deactivate', $target))->assertForbidden();
        $this->actingAs($admin)->post(route('admin.users.reset', $target))->assertForbidden();
        $this->actingAs($admin)->post(route('admin.users.temporary-password', $target))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.settings.edit'))->assertForbidden();
        $this->actingAs($admin)->put(route('admin.settings.update'), [])->assertForbidden();

        // Un compte désactivé (même super_admin) est déconnecté et redirigé
        $this->actingAs($inactive)->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
        $this->assertGuest();
    }

    public function test_soft_deleted_vehicle_is_hidden_everywhere_publicly(): void
    {
        SiteSetting::setValue('whatsapp_number', '+22901020304');
        $brand = Brand::factory()->create();
        $vehicle = Vehicle::factory()->published()->create([
            'brand_id' => $brand->id,
            'slug' => 'toyota-archive-test',
            'model' => 'ModeleArchiveUnique',
        ]);

        $vehicle->delete();

        $this->get(route('vehicles.show', $vehicle->slug))->assertNotFound();
        $this->get(route('vehicles.whatsapp', $vehicle->slug))->assertNotFound();
        $this->get(route('catalog.index'))->assertOk()->assertDontSee('ModeleArchiveUnique');
        $this->get(route('seo.sitemap'))->assertOk()->assertDontSee($vehicle->slug);
    }

    public function test_sold_vehicle_visibility_and_whatsapp_blocking(): void
    {
        SiteSetting::setValue('whatsapp_number', '+22901020304');
        $brand = Brand::factory()->create();
        $sold = Vehicle::factory()->sold()->create([
            'brand_id' => $brand->id,
            'slug' => 'honda-vendu-test',
            'model' => 'AccordVenduUnique',
        ]);

        // Par défaut (show_sold_vehicles = false) : masqué du catalogue, contact WhatsApp bloqué (404)
        $this->get(route('catalog.index'))->assertOk()->assertDontSee('AccordVenduUnique');
        $this->get(route('catalog.index', ['inclure_vendus' => 1]))->assertOk()->assertSee('AccordVenduUnique');
        $this->get(route('vehicles.whatsapp', $sold->slug))->assertNotFound();

        // Si show_sold_vehicles = true : visible par défaut dans le catalogue
        SiteSetting::setValue('show_sold_vehicles', true);
        $this->get(route('catalog.index'))->assertOk()->assertSee('AccordVenduUnique');
    }

    public function test_promo_date_boundaries_and_vehicle_form_validation_errors(): void
    {
        $brand = Brand::factory()->create();

        $futurePromo = Vehicle::factory()->published()->create([
            'brand_id' => $brand->id,
            'price_fcfa' => 10000000,
            'promo_price_fcfa' => 8500000,
            'promo_starts_at' => now()->addDay(),
            'promo_ends_at' => now()->addDays(5),
        ]);
        $this->assertFalse($futurePromo->hasActivePromo());
        $this->assertSame(10000000, $futurePromo->displayPriceFcfa());

        $expiredPromo = Vehicle::factory()->published()->create([
            'brand_id' => $brand->id,
            'price_fcfa' => 10000000,
            'promo_price_fcfa' => 8500000,
            'promo_starts_at' => now()->subDays(5),
            'promo_ends_at' => now()->subMinute(),
        ]);
        $this->assertFalse($expiredPromo->hasActivePromo());
        $this->assertSame(10000000, $expiredPromo->displayPriceFcfa());

        $invalidPricePromo = Vehicle::factory()->published()->create([
            'brand_id' => $brand->id,
            'price_fcfa' => 10000000,
            'promo_price_fcfa' => 10000000,
        ]);
        $this->assertFalse($invalidPricePromo->hasActivePromo());

        $activePromo = Vehicle::factory()->published()->create([
            'brand_id' => $brand->id,
            'price_fcfa' => 10000000,
            'promo_price_fcfa' => 8900000,
            'promo_starts_at' => now()->subHour(),
            'promo_ends_at' => now()->addHour(),
        ]);
        $this->assertTrue($activePromo->hasActivePromo());
        $this->assertSame(8900000, $activePromo->displayPriceFcfa());

        // Validation Livewire VehicleForm : promo >= prix et fin < début rejetées
        $admin = User::factory()->create(['role' => UserRole::Admin, 'is_active' => true]);
        $this->actingAs($admin);

        Livewire::test(VehicleForm::class)
            ->set('brand_id', (string) $brand->id)
            ->set('model', 'Corolla')
            ->set('year', '2022')
            ->set('mileage_km', '40000')
            ->set('price_fcfa', '8000000')
            ->set('promo_price_fcfa', '9000000')
            ->set('promo_starts_at', '2026-12-30T10:00')
            ->set('promo_ends_at', '2026-12-28T10:00')
            ->call('save')
            ->assertHasErrors(['promo_price_fcfa', 'promo_ends_at']);
    }

    public function test_catalog_and_settings_caches_invalidate_on_mutations(): void
    {
        $this->assertCount(0, CatalogCache::activeBrands());
        $this->assertCount(0, CatalogCache::activeCategories());
        $this->assertCount(0, CatalogCache::homeRecentVehicles());

        $brand = Brand::factory()->create(['name' => 'Kia', 'slug' => 'kia', 'is_active' => true]);
        $category = Category::factory()->create(['name' => 'SUV', 'slug' => 'suv', 'is_active' => true]);

        $this->assertCount(1, CatalogCache::activeBrands());
        $this->assertCount(1, CatalogCache::activeCategories());

        $vehicle = Vehicle::factory()->published()->create([
            'brand_id' => $brand->id,
            'category_id' => $category->id,
            'is_featured' => true,
        ]);

        $this->assertCount(1, CatalogCache::homeFeaturedVehicles());
        $this->assertCount(1, CatalogCache::homeRecentVehicles());

        $vehicle->forceFill(['status' => VehicleStatus::Sold, 'sold_at' => now()])->save();
        $this->assertCount(0, CatalogCache::homeFeaturedVehicles());

        SiteSetting::setValue('company_name', 'Mecano Cache V1');
        $this->assertSame('Mecano Cache V1', SiteProfile::current()['company_name']);

        SiteSetting::setValue('company_name', 'Mecano Cache V2');
        $this->assertSame('Mecano Cache V2', SiteProfile::current()['company_name']);
    }
}
