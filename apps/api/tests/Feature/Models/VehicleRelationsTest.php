<?php

declare(strict_types=1);

namespace Tests\Feature\Models;

use App\Enums\LeadStatus;
use App\Enums\UserRole;
use App\Enums\VehicleStatus;
use App\Models\ActivityLog;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Feature;
use App\Models\Lead;
use App\Models\SiteSetting;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleImage;
use App\Models\WhatsappClick;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VehicleRelationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_vehicle_belongs_to_brand_and_category(): void
    {
        $brand = Brand::factory()->create();
        $category = Category::factory()->create();
        $vehicle = Vehicle::factory()->for($brand)->for($category)->create();
        $vehicle->load(['brand', 'category']);
        $brand->load('vehicles');
        $category->load('vehicles');

        $this->assertTrue($vehicle->brand->is($brand));
        $this->assertTrue($vehicle->category->is($category));
        $this->assertTrue($brand->vehicles->contains($vehicle));
        $this->assertTrue($category->vehicles->contains($vehicle));
    }

    public function test_vehicle_images_and_main_image_relation(): void
    {
        $vehicle = Vehicle::factory()->create();
        $main = VehicleImage::factory()->for($vehicle)->main()->create();
        VehicleImage::factory()->for($vehicle)->create(['position' => 1, 'is_main' => false]);

        $vehicle->load(['images', 'mainImage']);

        $this->assertCount(2, $vehicle->images);
        $this->assertTrue($vehicle->mainImage->is($main));
        $this->assertTrue($vehicle->isPublishable());
    }

    public function test_vehicle_without_main_image_is_not_publishable(): void
    {
        $vehicle = Vehicle::factory()->draft()->create();
        VehicleImage::factory()->for($vehicle)->create(['is_main' => false]);

        $this->assertFalse($vehicle->fresh()->isPublishable());
    }

    public function test_vehicle_features_many_to_many(): void
    {
        $vehicle = Vehicle::factory()->create();
        $feature = Feature::factory()->create();

        $vehicle->features()->attach($feature);

        $this->assertTrue($vehicle->features()->whereKey($feature->id)->exists());
        $this->assertTrue($feature->vehicles()->whereKey($vehicle->id)->exists());
    }

    public function test_lead_whatsapp_click_and_activity_relations(): void
    {
        $user = User::factory()->superAdmin()->create();
        $vehicle = Vehicle::factory()->create();
        $lead = Lead::factory()->for($vehicle)->create([
            'assigned_to' => $user->id,
            'status' => LeadStatus::New,
        ]);
        $click = WhatsappClick::factory()->for($vehicle)->create();
        $log = ActivityLog::factory()->create([
            'user_id' => $user->id,
            'subject_type' => Vehicle::class,
            'subject_id' => $vehicle->id,
        ]);

        $lead->load(['vehicle', 'assignee']);
        $click->load('vehicle');
        $log->load('user');

        $this->assertTrue($lead->vehicle->is($vehicle));
        $this->assertTrue($lead->assignee->is($user));
        $this->assertTrue($click->vehicle->is($vehicle));
        $this->assertTrue($log->user->is($user));
        $this->assertSame(UserRole::SuperAdmin, $user->role);
        $this->assertSame(VehicleStatus::Published, $vehicle->status);
    }

    public function test_site_setting_round_trip(): void
    {
        SiteSetting::setValue('currency_code', 'XOF');

        $this->assertSame('XOF', SiteSetting::getValue('currency_code'));
    }

    public function test_vehicle_soft_deletes(): void
    {
        $vehicle = Vehicle::factory()->create();
        $vehicle->delete();

        $this->assertSoftDeleted($vehicle);
        $this->assertNull(Vehicle::query()->find($vehicle->id));
        $this->assertNotNull(Vehicle::withTrashed()->find($vehicle->id));
    }
}
