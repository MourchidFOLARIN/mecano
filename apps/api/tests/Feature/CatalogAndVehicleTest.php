<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\FuelType;
use App\Enums\LeadSource;
use App\Enums\TransmissionType;
use App\Enums\VehicleCondition;
use App\Enums\VehicleStatus;
use App\Livewire\Catalog;
use App\Livewire\VehicleInquiry;
use App\Models\Brand;
use App\Models\Category;
use App\Models\SiteSetting;
use App\Models\Vehicle;
use App\Models\VehicleImage;
use App\Support\WhatsAppUrlBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CatalogAndVehicleTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_matches_brand_model_version_and_reference(): void
    {
        $toyota = Brand::factory()->create(['name' => 'Toyota', 'slug' => 'toyota']);
        $this->vehicle(['brand_id' => $toyota->id, 'model' => 'Corolla', 'version' => 'Style', 'reference' => 'REF-COR']);
        $this->vehicle(['model' => 'Sportage', 'version' => 'Base', 'reference' => 'REF-SPO']);

        $this->get('/vehicules?q=Toyota')->assertOk()->assertSee('Corolla')->assertDontSee('Sportage');
        $this->get('/vehicules?q=Corolla')->assertOk()->assertSee('Corolla')->assertDontSee('Sportage');
        $this->get('/vehicules?q=Style')->assertOk()->assertSee('Corolla')->assertDontSee('Sportage');
        $this->get('/vehicules?q=REF-SPO')->assertOk()->assertSee('Sportage')->assertDontSee('Corolla');
    }

    public function test_each_catalog_filter(): void
    {
        $toyota = Brand::factory()->create(['name' => 'Toyota', 'slug' => 'toyota']);
        $kia = Brand::factory()->create(['name' => 'Kia', 'slug' => 'kia']);
        $berline = Category::factory()->create(['name' => 'Berline', 'slug' => 'berline']);
        $suv = Category::factory()->create(['name' => 'SUV', 'slug' => 'suv']);

        $this->vehicle([
            'brand_id' => $toyota->id,
            'category_id' => $berline->id,
            'model' => 'Corolla',
            'price_fcfa' => 8000000,
            'year' => 2020,
            'mileage_km' => 40000,
            'fuel' => FuelType::Essence,
            'transmission' => TransmissionType::Automatique,
            'condition' => VehicleCondition::Bon,
            'status' => VehicleStatus::Published,
        ]);
        $this->vehicle([
            'brand_id' => $kia->id,
            'category_id' => $suv->id,
            'model' => 'Sportage',
            'price_fcfa' => 14000000,
            'year' => 2016,
            'mileage_km' => 120000,
            'fuel' => FuelType::Diesel,
            'transmission' => TransmissionType::Manuelle,
            'condition' => VehicleCondition::Moyen,
            'status' => VehicleStatus::Reserved,
            'published_at' => now()->subDays(3),
        ]);

        $this->get('/vehicules?marque=toyota')->assertSee('Corolla')->assertDontSee('Sportage');
        $this->get('/vehicules?marque=toyota&modele=Corolla')->assertSee('Corolla')->assertDontSee('Sportage');
        $this->get('/vehicules?prix_min=10000000')->assertSee('Sportage')->assertDontSee('Corolla');
        $this->get('/vehicules?prix_max=9000000')->assertSee('Corolla')->assertDontSee('Sportage');
        $this->get('/vehicules?annee_min=2019')->assertSee('Corolla')->assertDontSee('Sportage');
        $this->get('/vehicules?annee_max=2017')->assertSee('Sportage')->assertDontSee('Corolla');
        $this->get('/vehicules?km_max=50000')->assertSee('Corolla')->assertDontSee('Sportage');
        $this->get('/vehicules?carburant=diesel')->assertSee('Sportage')->assertDontSee('Corolla');
        $this->get('/vehicules?transmission=manuelle')->assertSee('Sportage')->assertDontSee('Corolla');
        $this->get('/vehicules?carrosserie=suv')->assertSee('Sportage')->assertDontSee('Corolla');
        $this->get('/vehicules?etat=moyen')->assertSee('Sportage')->assertDontSee('Corolla');
        $this->get('/vehicules?disponibilite=reserved')->assertSee('Sportage')->assertDontSee('Corolla');
    }

    public function test_sorting_and_pagination(): void
    {
        $cheap = $this->vehicle(['model' => 'Petite', 'price_fcfa' => 3000000, 'year' => 2014, 'published_at' => now()->subDays(5)]);
        $expensive = $this->vehicle(['model' => 'Grande', 'price_fcfa' => 18000000, 'year' => 2023, 'published_at' => now()->subDay()]);

        $this->get('/vehicules?tri=prix_asc')->assertSeeInOrder(['Petite', 'Grande']);
        $this->get('/vehicules?tri=prix_desc')->assertSeeInOrder(['Grande', 'Petite']);
        $this->get('/vehicules?tri=annee_desc')->assertSeeInOrder(['Grande', 'Petite']);
        $this->get('/vehicules?tri=recent')->assertSeeInOrder(['Grande', 'Petite']);

        for ($i = 0; $i < 12; $i++) {
            $this->vehicle(['model' => 'Page'.$i, 'published_at' => now()->subDays(10 + $i)]);
        }

        $this->get('/vehicules?tri=recent')->assertSee('Grande')->assertDontSee('Page11');
        $this->get('/vehicules?tri=recent&page=2')->assertSee('Page11');

        unset($cheap, $expensive);
    }

    public function test_drafts_are_hidden_and_sold_vehicles_stay_out_of_default_catalog(): void
    {
        $this->vehicle(['model' => 'Visible', 'status' => VehicleStatus::Published]);
        $this->vehicle(['model' => 'Brouillon', 'slug' => 'brouillon', 'status' => VehicleStatus::Draft, 'published_at' => null]);
        $sold = $this->vehicle(['model' => 'Partie', 'slug' => 'partie', 'status' => VehicleStatus::Sold, 'sold_at' => now(), 'published_at' => now()->subDays(8)]);

        $this->get('/vehicules')->assertSee('Visible')->assertDontSee('Brouillon')->assertDontSee('Partie');
        $this->get('/vehicules?inclure_vendus=1')->assertSee('Partie');
        $this->get('/vehicules/brouillon')->assertNotFound();
        $this->get('/vehicules/'.$sold->slug)->assertOk()->assertSee('Vendu');
    }

    public function test_detail_page_returns_ok_for_published_vehicle(): void
    {
        $vehicle = $this->vehicle(['model' => 'Corolla', 'slug' => 'corolla-publique', 'year' => 2020, 'price_fcfa' => 8500000]);

        $this->get('/vehicules/corolla-publique')
            ->assertOk()
            ->assertSee('Corolla')
            ->assertSee('application/ld+json', false)
            ->assertSee('rel="canonical"', false);
    }

    public function test_whatsapp_link_is_encoded_and_click_is_logged(): void
    {
        SiteSetting::setValue('whatsapp_number', '22900000000');
        $brand = Brand::factory()->create(['name' => 'Toyota', 'slug' => 'toyota']);
        $vehicle = $this->vehicle([
            'brand_id' => $brand->id,
            'model' => 'Corolla',
            'slug' => 'toyota-corolla',
            'year' => 2020,
            'reference' => 'VH-100',
            'price_fcfa' => 8500000,
        ]);

        $expected = WhatsAppUrlBuilder::build($vehicle->fresh('brand'));
        $this->assertNotNull($expected);
        $this->assertStringContainsString('wa.me/22900000000?text=', $expected);
        $this->assertStringContainsString(rawurlencode('8 500 000 FCFA'), $expected);
        $this->assertStringContainsString(rawurlencode('VH-100'), $expected);

        $this->get('/vehicules/toyota-corolla/whatsapp', ['referer' => 'http://localhost/vehicules/toyota-corolla'])
            ->assertRedirect($expected);

        $this->assertDatabaseCount('whatsapp_clicks', 1);
        $this->assertDatabaseHas('whatsapp_clicks', [
            'vehicle_id' => $vehicle->id,
            'referer_path' => '/vehicules/toyota-corolla',
        ]);
    }

    public function test_inquiry_form_validates_and_creates_a_lead(): void
    {
        $vehicle = $this->vehicle(['model' => 'Corolla']);

        Livewire::test(VehicleInquiry::class, ['vehicleId' => $vehicle->id])
            ->set('name', '')
            ->set('phone', '')
            ->call('submit')
            ->assertHasErrors(['name', 'phone']);

        Livewire::test(VehicleInquiry::class, ['vehicleId' => $vehicle->id])
            ->set('name', 'Awa')
            ->set('phone', '90000000')
            ->set('email', 'awa@example.test')
            ->set('message', 'Toujours disponible ?')
            ->call('submit')
            ->assertHasNoErrors()
            ->assertSet('sent', true);

        $this->assertDatabaseHas('leads', [
            'vehicle_id' => $vehicle->id,
            'name' => 'Awa',
            'source' => LeadSource::VehicleForm->value,
        ]);
    }

    public function test_similar_vehicles_exclude_the_current_one(): void
    {
        $brand = Brand::factory()->create(['slug' => 'toyota', 'name' => 'Toyota']);
        $category = Category::factory()->create(['slug' => 'berline']);
        $current = $this->vehicle([
            'brand_id' => $brand->id,
            'category_id' => $category->id,
            'model' => 'Corolla',
            'slug' => 'corolla-actuelle',
            'price_fcfa' => 8000000,
        ]);
        $this->vehicle([
            'brand_id' => $brand->id,
            'category_id' => $category->id,
            'model' => 'Yaris',
            'price_fcfa' => 8200000,
        ]);

        $this->get('/vehicules/'.$current->slug)
            ->assertOk()
            ->assertSee('Yaris')
            ->assertSee('Véhicules similaires');
    }

    public function test_catalog_livewire_reset_clears_search(): void
    {
        $this->vehicle(['model' => 'Corolla']);

        Livewire::test(Catalog::class)
            ->set('q', 'Corolla')
            ->call('resetFilters')
            ->assertSet('q', '');
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function vehicle(array $overrides = []): Vehicle
    {
        $vehicle = Vehicle::factory()->create(array_merge([
            'status' => VehicleStatus::Published,
            'published_at' => now()->subDays(2),
        ], $overrides));

        VehicleImage::factory()->main()->create(['vehicle_id' => $vehicle->id]);

        return $vehicle;
    }
}
