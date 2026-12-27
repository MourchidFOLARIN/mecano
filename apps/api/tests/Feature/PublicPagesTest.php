<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\VehicleStatus;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Vehicle;
use App\Models\VehicleImage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_return_ok_on_an_empty_database(): void
    {
        foreach (['/', '/vehicules', '/a-propos', '/contact', '/cgu', '/confidentialite'] as $path) {
            $this->get($path)->assertOk();
        }

        $this->get('/a-propos')->assertSee('Texte provisoire', false);
        $this->get('/contact')->assertSee('Adresse à renseigner', false);
        $this->get('/cgu')->assertSee('Texte juridique provisoire', false);
        $this->get('/confidentialite')->assertSee('Texte de confidentialité provisoire', false);
    }

    public function test_unknown_page_returns_custom_not_found(): void
    {
        $this->get('/page-inexistante')
            ->assertNotFound()
            ->assertSee('Page introuvable', false);
    }

    public function test_home_and_vehicle_pages_show_a_published_demo_vehicle(): void
    {
        $brand = Brand::factory()->create(['name' => 'Toyota', 'slug' => 'toyota']);
        $category = Category::factory()->create();
        $vehicle = Vehicle::factory()->create([
            'brand_id' => $brand->id,
            'category_id' => $category->id,
            'model' => 'Corolla démonstration',
            'slug' => 'demo-corolla',
            'status' => VehicleStatus::Published,
            'is_featured' => true,
            'published_at' => now(),
            'price_fcfa' => 8500000,
        ]);
        VehicleImage::factory()->create([
            'vehicle_id' => $vehicle->id,
            'is_main' => true,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Corolla démonstration', false)
            ->assertSee('8 500 000 FCFA', false);

        $this->get('/vehicules?q=Corolla')->assertOk()->assertSee('Corolla démonstration', false);
        $this->get('/vehicules/demo-corolla')->assertOk()->assertSee('Corolla démonstration', false);
    }

    public function test_draft_vehicle_is_not_public(): void
    {
        $vehicle = Vehicle::factory()->create([
            'slug' => 'brouillon-cache',
            'status' => VehicleStatus::Draft,
            'published_at' => null,
        ]);

        $this->get('/vehicules/'.$vehicle->slug)->assertNotFound();
    }
}
