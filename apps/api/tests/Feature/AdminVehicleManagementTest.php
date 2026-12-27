<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\VehicleStatus;
use App\Livewire\Admin\VehicleForm;
use App\Livewire\Admin\VehicleIndex;
use App\Livewire\Admin\VehiclePhotos;
use App\Models\Brand;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleImage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class AdminVehicleManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_update_and_soft_delete_a_vehicle(): void
    {
        $admin = User::factory()->create();
        $brand = Brand::factory()->create(['name' => 'Toyota']);

        Livewire::actingAs($admin)
            ->test(VehicleForm::class)
            ->set('brand_id', (string) $brand->id)
            ->set('model', 'Corolla')
            ->set('year', '2020')
            ->set('mileage_km', '50000')
            ->set('price_fcfa', '8500000')
            ->set('fuel', 'essence')
            ->set('transmission', 'automatique')
            ->set('condition', 'bon')
            ->call('save')
            ->assertHasNoErrors();

        $vehicle = Vehicle::query()->where('model', 'Corolla')->first();
        $this->assertNotNull($vehicle);
        $this->assertSame(VehicleStatus::Draft, $vehicle->status);
        $this->assertDatabaseHas('activity_logs', ['action' => 'vehicle.created']);

        Livewire::actingAs($admin)
            ->test(VehicleForm::class, ['vehicle' => $vehicle])
            ->set('model', 'Corolla Cross')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('Corolla Cross', $vehicle->fresh()->model);

        Livewire::actingAs($admin)
            ->test(VehicleIndex::class)
            ->call('delete', $vehicle->id);

        $this->assertSoftDeleted($vehicle);
        $this->assertDatabaseHas('activity_logs', ['action' => 'vehicle.deleted']);
    }

    public function test_status_change_requires_a_main_image_and_is_logged(): void
    {
        $admin = User::factory()->create();
        $vehicle = Vehicle::factory()->draft()->create();

        Livewire::actingAs($admin)
            ->test(VehicleIndex::class)
            ->call('changeStatus', $vehicle->id, 'published')
            ->assertHasErrors('status');

        VehicleImage::factory()->main()->create(['vehicle_id' => $vehicle->id]);

        Livewire::actingAs($admin)
            ->test(VehicleIndex::class)
            ->call('changeStatus', $vehicle->id, 'published')
            ->assertHasNoErrors();

        $this->assertSame(VehicleStatus::Published, $vehicle->fresh()->status);
        $this->assertDatabaseHas('activity_logs', ['action' => 'vehicle.status_changed']);
    }

    public function test_active_promo_is_shown_publicly_and_expired_promo_is_not(): void
    {
        $vehicle = Vehicle::factory()->create([
            'slug' => 'promo-active',
            'price_fcfa' => 10000000,
            'promo_price_fcfa' => 9000000,
            'promo_starts_at' => now()->subDay(),
            'promo_ends_at' => now()->addDay(),
            'status' => VehicleStatus::Published,
            'published_at' => now(),
        ]);
        VehicleImage::factory()->main()->create(['vehicle_id' => $vehicle->id]);

        $this->get('/vehicules/promo-active')
            ->assertOk()
            ->assertSee('9 000 000 FCFA')
            ->assertSee('10 000 000 FCFA');

        $vehicle->forceFill(['promo_ends_at' => now()->subHour()])->save();

        $this->get('/vehicules/promo-active')
            ->assertOk()
            ->assertSee('10 000 000 FCFA')
            ->assertDontSee('9 000 000 FCFA');
    }

    public function test_duplicate_creates_a_draft_without_copying_engagement(): void
    {
        $admin = User::factory()->create();
        $vehicle = Vehicle::factory()->create([
            'status' => VehicleStatus::Published,
            'published_at' => now(),
            'whatsapp_clicks_count' => 4,
            'views_count' => 9,
        ]);

        Livewire::actingAs($admin)
            ->test(VehicleIndex::class)
            ->call('duplicate', $vehicle->id);

        $copy = Vehicle::query()->whereKeyNot($vehicle->id)->latest('id')->first();
        $this->assertNotNull($copy);
        $this->assertSame(VehicleStatus::Draft, $copy->status);
        $this->assertNotSame($vehicle->slug, $copy->slug);
        $this->assertSame(0, $copy->whatsapp_clicks_count);
        $this->assertSame(0, $copy->leads()->count());
    }

    public function test_invalid_upload_is_rejected_and_valid_image_is_stored(): void
    {
        Storage::fake('public');
        config(['media.disk' => 'public']);
        $admin = User::factory()->create();
        $vehicle = Vehicle::factory()->draft()->create();

        Livewire::actingAs($admin)
            ->test(VehiclePhotos::class, ['vehicleId' => $vehicle->id])
            ->set('photos', [UploadedFile::fake()->create('notes.pdf', 20, 'application/pdf')])
            ->call('savePhotos')
            ->assertHasErrors('photos');

        $image = UploadedFile::fake()->image('car.jpg', 800, 600);

        Livewire::actingAs($admin)
            ->test(VehiclePhotos::class, ['vehicleId' => $vehicle->id])
            ->set('photos', [$image])
            ->call('savePhotos')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('vehicle_images', [
            'vehicle_id' => $vehicle->id,
            'is_main' => true,
        ]);
    }

    public function test_guest_and_inactive_users_cannot_manage_vehicles(): void
    {
        $this->get('/admin/vehicules')->assertRedirect('/admin/login');

        $inactive = User::factory()->inactive()->create();
        $this->actingAs($inactive)->get('/admin/vehicules/creer')->assertRedirect('/admin/login');

        $admin = User::factory()->create();
        $this->actingAs($admin)->get('/admin/vehicules')->assertOk();
        $this->actingAs($admin)->get('/admin/vehicules/creer')->assertOk();
    }
}
