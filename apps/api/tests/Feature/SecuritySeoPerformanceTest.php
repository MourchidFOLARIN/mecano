<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use App\Enums\UserRole;
use App\Enums\VehicleStatus;
use App\Http\Middleware\SecureHeaders;
use App\Models\Brand;
use App\Models\Lead;
use App\Models\SiteSetting;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleImage;
use App\Services\VehicleMediaService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Tests\TestCase;

class SecuritySeoPerformanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_security_headers_and_csp_nonce_are_present_and_hsts_is_production_only(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=()');
        $response->assertHeader('X-Permitted-Cross-Domain-Policies', 'none');
        $response->assertHeaderMissing('X-Powered-By');
        $response->assertHeaderMissing('Strict-Transport-Security');

        $csp = (string) $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("frame-ancestors 'none'", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertStringContainsString("'nonce-", $csp);

        // Vérifie HSTS uniquement en environnement production
        $this->app->detectEnvironment(static fn (): string => 'production');
        $middleware = new SecureHeaders();
        $prodResponse = $middleware->handle(
            Request::create('/', 'GET'),
            static fn (): Response => new Response('ok'),
        );
        $this->assertSame(
            'max-age=31536000; includeSubDomains',
            $prodResponse->headers->get('Strict-Transport-Security'),
        );
        $this->assertStringContainsString(
            'upgrade-insecure-requests',
            (string) $prodResponse->headers->get('Content-Security-Policy'),
        );
    }

    public function test_robots_txt_excludes_configured_admin_path_and_declares_sitemap(): void
    {
        $response = $this->get('/robots.txt');

        $response->assertOk();
        $this->assertStringContainsString('text/plain', (string) $response->headers->get('Content-Type'));
        $response->assertSee('Disallow: /admin', false);
        $response->assertSee('Disallow: /admin/', false);
        $response->assertSee('Sitemap: '.route('seo.sitemap'), false);

        config(['admin.path' => 'backoffice-prive']);
        $custom = $this->get('/robots.txt');
        $custom->assertOk();
        $custom->assertSee('Disallow: /backoffice-prive', false);
    }

    public function test_sitemap_xml_lists_public_vehicles_excludes_drafts_and_respects_show_sold_setting(): void
    {
        $brand = Brand::factory()->create(['name' => 'Toyota', 'slug' => 'toyota']);
        $published = Vehicle::factory()->published()->create(['brand_id' => $brand->id, 'slug' => 'toyota-corolla-pub']);
        $draft = Vehicle::factory()->create(['brand_id' => $brand->id, 'slug' => 'toyota-draft', 'status' => VehicleStatus::Draft, 'published_at' => null]);
        $sold = Vehicle::factory()->sold()->create(['brand_id' => $brand->id, 'slug' => 'toyota-sold']);

        $response = $this->get('/sitemap.xml');
        $response->assertOk();
        $this->assertStringContainsString('application/xml', (string) $response->headers->get('Content-Type'));
        $response->assertSee(route('vehicles.show', $published->slug), false);
        $response->assertDontSee(route('vehicles.show', $draft->slug), false);
        $response->assertDontSee(route('vehicles.show', $sold->slug), false);

        SiteSetting::setValue('show_sold_vehicles', true);

        $updated = $this->get('/sitemap.xml');
        $updated->assertOk();
        $updated->assertSee(route('vehicles.show', $sold->slug), false);
        $updated->assertDontSee(route('vehicles.show', $draft->slug), false);
    }

    public function test_vehicle_seo_meta_json_ld_is_xss_safe_and_sold_noindex_follows_setting(): void
    {
        $brand = Brand::factory()->create(['name' => 'Peugeot', 'slug' => 'peugeot']);
        $vehicle = Vehicle::factory()->published()->create([
            'brand_id' => $brand->id,
            'model' => '308 <\/script><script>alert(1)<\/script>',
            'slug' => 'peugeot-308-xss-test',
            'price_fcfa' => 7500000,
        ]);

        $response = $this->get(route('vehicles.show', $vehicle->slug));
        $response->assertOk();
        $response->assertSee('<meta name="robots" content="index, follow">', false);
        $response->assertSee('<link rel="canonical" href="'.route('vehicles.show', $vehicle->slug).'">', false);
        $response->assertSee('<meta name="twitter:card" content="summary_large_image">', false);
        $response->assertSee('"priceCurrency":"XOF"', false);
        $response->assertSee('BreadcrumbList', false);
        $response->assertDontSee('<\/script><script>alert(1)<\/script>', false);

        $vehicle->forceFill(['status' => VehicleStatus::Sold, 'sold_at' => now()])->save();

        $soldHidden = $this->get(route('vehicles.show', $vehicle->slug));
        $soldHidden->assertOk();
        $soldHidden->assertSee('<meta name="robots" content="noindex, follow">', false);

        SiteSetting::setValue('show_sold_vehicles', true);

        $soldVisible = $this->get(route('vehicles.show', $vehicle->slug));
        $soldVisible->assertOk();
        $soldVisible->assertSee('<meta name="robots" content="index, follow">', false);
    }

    public function test_home_auto_dealer_json_ld_uses_only_configured_settings_and_sanitizes_social_links(): void
    {
        $withoutName = $this->get(route('home'));
        $withoutName->assertOk();
        $withoutName->assertDontSee('"@type":"AutoDealer"', false);

        SiteSetting::setValue('company_name', 'Mecano Cotonou');
        SiteSetting::setValue('city', 'Cotonou');
        SiteSetting::setValue('social_links', [
            'Facebook' => 'https://facebook.com/mecano',
            'Malicious' => 'javascript:alert(1)',
        ]);

        $withName = $this->get(route('home'));
        $withName->assertOk();
        $withName->assertSee('"@type":"AutoDealer"', false);
        $withName->assertSee('"name":"Mecano Cotonou"', false);
        $withName->assertSee('"addressLocality":"Cotonou"', false);
        $withName->assertSee('https://facebook.com/mecano', false);
        $withName->assertDontSee('javascript:alert(1)', false);
        $withName->assertDontSee('"telephone"', false);
    }

    public function test_idor_and_authorization_protections_on_leads_users_and_vehicle_images(): void
    {
        $lead = Lead::factory()->create([
            'source' => LeadSource::ContactPage,
            'status' => LeadStatus::New,
        ]);

        // Un invité ne peut accéder à aucune route admin de demandes
        $this->get(route('admin.leads.index'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.leads.show', $lead))->assertRedirect(route('admin.login'));
        $this->get(route('admin.leads.export'))->assertRedirect(route('admin.login'));
        $this->put(route('admin.leads.update', $lead), ['status' => 'contacted'])->assertRedirect(route('admin.login'));

        // Un admin standard ne peut pas accéder aux routes super-admin
        $admin = User::factory()->create(['role' => UserRole::Admin, 'is_active' => true]);
        $this->actingAs($admin)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.settings.edit'))->assertForbidden();

        // Un compte désactivé est rejeté
        $inactive = User::factory()->create(['role' => UserRole::Admin, 'is_active' => false]);
        $this->actingAs($inactive)->get(route('admin.leads.show', $lead))->assertRedirect(route('admin.login'));

        // Protection IDOR inter-véhicules dans VehicleMediaService::setMain
        $brand = Brand::factory()->create();
        $vehicleA = Vehicle::factory()->create(['brand_id' => $brand->id]);
        $vehicleB = Vehicle::factory()->create(['brand_id' => $brand->id]);
        $imageOfB = VehicleImage::factory()->create(['vehicle_id' => $vehicleB->id, 'is_main' => false]);

        $this->expectException(AuthorizationException::class);
        app(VehicleMediaService::class)->setMain($vehicleA, $imageOfB);
    }

    public function test_leads_csv_export_neutralizes_formula_injection(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin, 'is_active' => true]);
        Lead::factory()->create([
            'name' => '=cmd|\' /C calc\'!A0',
            'phone' => '+22901020304',
            'email' => '@evil.example',
            'source' => LeadSource::ContactPage,
            'status' => LeadStatus::New,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.leads.export'));
        $response->assertOk();
        $response->assertHeader('X-Content-Type-Options', 'nosniff');

        $csv = $response->streamedContent();
        $this->assertStringContainsString("'=cmd|", $csv);
        $this->assertStringContainsString("'+22901020304", $csv);
        $this->assertStringContainsString("'@evil.example", $csv);
    }

    public function test_password_reset_route_is_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('admin.password.email'), ['email' => 'test@example.com'])
                ->assertStatus(302);
        }

        $this->post(route('admin.password.email'), ['email' => 'test@example.com'])
            ->assertStatus(429);
    }

    public function test_site_settings_cache_invalidates_on_update(): void
    {
        $this->assertNull(SiteSetting::getValue('company_name'));

        SiteSetting::setValue('company_name', 'Atelier Mecano');
        $this->assertSame('Atelier Mecano', SiteSetting::getValue('company_name'));

        SiteSetting::setValue('company_name', 'Atelier Mecano V2');
        $this->assertSame('Atelier Mecano V2', SiteSetting::getValue('company_name'));
    }
}
