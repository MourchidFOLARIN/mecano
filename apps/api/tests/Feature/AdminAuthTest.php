<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Enums\VehicleStatus;
use App\Models\Lead;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\WhatsappClick;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AdminAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_success_and_failure(): void
    {
        $user = User::factory()->create([
            'email' => 'admin@example.test',
            'password' => 'Password1234',
        ]);

        $this->post('/admin/login', [
            'email' => 'admin@example.test',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertDatabaseHas('activity_logs', ['action' => 'auth.login_failed']);

        $this->post('/admin/login', [
            'email' => 'admin@example.test',
            'password' => 'Password1234',
        ])->assertRedirect('/admin');

        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('activity_logs', ['action' => 'auth.login', 'user_id' => $user->id]);
    }

    public function test_login_is_rate_limited(): void
    {
        User::factory()->create([
            'email' => 'admin@example.test',
            'password' => 'Password1234',
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/admin/login', [
                'email' => 'admin@example.test',
                'password' => 'bad',
            ]);
        }

        $this->post('/admin/login', [
            'email' => 'admin@example.test',
            'password' => 'bad',
        ])->assertSessionHasErrors('email');

        $this->assertStringContainsString('Trop de tentatives', session('errors')->first('email'));
    }

    public function test_logout(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/admin/logout')
            ->assertRedirect('/admin/login');

        $this->assertGuest();
        $this->assertDatabaseHas('activity_logs', ['action' => 'auth.logout']);
    }

    public function test_password_reset_flow(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'reset@example.test']);

        $this->post('/admin/mot-de-passe-oublie', ['email' => 'reset@example.test'])
            ->assertSessionHas('status');

        Notification::assertSentTo($user, ResetPassword::class);

        $token = Password::createToken($user);

        $this->post('/admin/reinitialiser', [
            'token' => $token,
            'email' => 'reset@example.test',
            'password' => 'NouveauPass12',
            'password_confirmation' => 'NouveauPass12',
        ])->assertRedirect('/admin/login');

        $this->assertTrue(Hash::check('NouveauPass12', $user->fresh()->password));
    }

    public function test_guests_are_redirected_from_admin_routes(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/utilisateurs')->assertRedirect('/admin/login');
    }

    public function test_inactive_user_is_blocked(): void
    {
        $user = User::factory()->inactive()->create([
            'email' => 'off@example.test',
            'password' => 'Password1234',
        ]);

        $this->post('/admin/login', [
            'email' => 'off@example.test',
            'password' => 'Password1234',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->actingAs($user)->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_admin_cannot_manage_users_but_can_see_dashboard_numbers(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        Vehicle::factory()->create(['status' => VehicleStatus::Published, 'published_at' => now()]);
        Vehicle::factory()->sold()->create();
        Lead::factory()->create();
        WhatsappClick::factory()->create();

        $this->actingAs($admin)->get('/admin/utilisateurs')->assertForbidden();
        $this->actingAs($admin)->get('/admin/parametres')->assertForbidden();

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Disponibles')
            ->assertSee('Demandes')
            ->assertSee('Clics WhatsApp');
    }

    public function test_super_admin_can_open_user_management(): void
    {
        $super = User::factory()->superAdmin()->create();
        User::factory()->create(['name' => 'Awa Admin']);

        $this->actingAs($super)
            ->get('/admin/utilisateurs')
            ->assertOk()
            ->assertSee('Awa Admin');
    }
}
