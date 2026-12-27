<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use App\Livewire\ContactInquiry;
use App\Livewire\VehicleInquiry;
use App\Models\Lead;
use App\Models\SiteSetting;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleImage;
use App\Support\WhatsAppUrlBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use Tests\TestCase;

class LeadsWhatsappStatsTest extends TestCase
{
    use RefreshDatabase;

    public function test_contact_form_creates_a_lead_and_honeypot_does_not(): void
    {
        Livewire::test(ContactInquiry::class)
            ->set('name', 'Awa')
            ->set('phone', '90000000')
            ->set('message', 'Bonjour')
            ->call('submit')
            ->assertHasNoErrors()
            ->assertSet('sent', true);

        $this->assertDatabaseHas('leads', [
            'name' => 'Awa',
            'source' => LeadSource::ContactPage->value,
            'vehicle_id' => null,
        ]);

        Livewire::test(ContactInquiry::class)
            ->set('name', 'Bot')
            ->set('phone', '90000001')
            ->set('message', 'Spam')
            ->set('website', 'https://spam.test')
            ->call('submit')
            ->assertSet('sent', true);

        $this->assertDatabaseMissing('leads', ['name' => 'Bot']);
    }

    public function test_inquiry_rate_limit(): void
    {
        $vehicle = Vehicle::factory()->create(['published_at' => now()]);
        RateLimiter::clear('vehicle-inquiry:127.0.0.1');

        for ($i = 0; $i < 5; $i++) {
            Livewire::test(VehicleInquiry::class, ['vehicleId' => $vehicle->id])
                ->set('name', 'Awa')
                ->set('phone', '90000000')
                ->call('submit');
        }

        Livewire::test(VehicleInquiry::class, ['vehicleId' => $vehicle->id])
            ->set('name', 'Awa')
            ->set('phone', '90000000')
            ->call('submit')
            ->assertHasErrors('form');
    }

    public function test_whatsapp_message_uses_promo_price_and_click_is_deduplicated(): void
    {
        SiteSetting::setValue('whatsapp_number', '22900000000');
        $vehicle = Vehicle::factory()->withPromo()->create([
            'slug' => 'promo-whatsapp',
            'price_fcfa' => 10000000,
            'promo_price_fcfa' => 9000000,
            'published_at' => now(),
        ]);
        VehicleImage::factory()->main()->create(['vehicle_id' => $vehicle->id]);

        $message = WhatsAppUrlBuilder::message($vehicle->fresh('brand'));
        $this->assertStringContainsString('9 000 000', $message);
        $this->assertStringNotContainsString('10 000 000', $message);

        $this->get('/vehicules/promo-whatsapp/whatsapp')->assertRedirect();
        $this->get('/vehicules/promo-whatsapp/whatsapp')->assertRedirect();
        $this->assertDatabaseCount('whatsapp_clicks', 1);
    }

    public function test_admin_can_filter_update_and_export_leads(): void
    {
        $admin = User::factory()->create();
        $lead = Lead::factory()->create(['name' => 'Awa', 'status' => LeadStatus::New]);

        $this->actingAs($admin)->get('/admin/demandes?status=new')->assertOk()->assertSee('Awa');
        $this->actingAs($admin)->get('/admin/demandes/'.$lead->id)->assertOk()->assertSee('Awa');

        $this->actingAs($admin)->put('/admin/demandes/'.$lead->id, [
            'status' => 'in_progress',
            'internal_notes' => 'Rappeler demain',
        ])->assertRedirect();

        $this->assertSame(LeadStatus::InProgress, $lead->fresh()->status);
        $this->assertDatabaseHas('activity_logs', ['action' => 'lead.status_changed']);

        $this->actingAs($admin)
            ->get('/admin/demandes/export')
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }

    public function test_guest_cannot_export_leads_and_dashboard_shows_stats(): void
    {
        $this->get('/admin/demandes/export')->assertRedirect('/admin/login');

        $admin = User::factory()->create();
        $this->actingAs($admin)
            ->get('/admin?periode=7')
            ->assertOk()
            ->assertSee('Clics WhatsApp')
            ->assertSee('Conversion vues');
    }
}
