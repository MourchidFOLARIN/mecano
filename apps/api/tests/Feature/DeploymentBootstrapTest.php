<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\SuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class DeploymentBootstrapTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        foreach (['ADMIN_EMAIL', 'ADMIN_PASSWORD', 'ADMIN_NAME'] as $key) {
            putenv($key);
            unset($_ENV[$key], $_SERVER[$key]);
        }

        parent::tearDown();
    }

    private function setAdminEnvironment(?string $email, ?string $password, string $name = 'Super administrateur'): void
    {
        foreach (['ADMIN_EMAIL' => $email, 'ADMIN_PASSWORD' => $password, 'ADMIN_NAME' => $name] as $key => $value) {
            if ($value === null) {
                putenv($key);
                unset($_ENV[$key], $_SERVER[$key]);
            } else {
                putenv($key.'='.$value);
                $_ENV[$key] = $value;
                $_SERVER[$key] = $value;
            }
        }
    }

    public function test_super_admin_seeder_creates_only_one_account_and_preserves_changes(): void
    {
        $this->setAdminEnvironment('owner@example.test', 'InitialPassword123');
        $this->seed(SuperAdminSeeder::class);

        $user = User::query()->where('email', 'owner@example.test')->firstOrFail();
        $this->assertTrue($user->isSuperAdmin());
        $this->assertTrue($user->is_active);
        $this->assertNotNull($user->email_verified_at);
        $this->assertTrue(Hash::check('InitialPassword123', $user->password));

        $user->forceFill([
            'name' => 'Nom modifié',
            'password' => 'ChangedPassword456',
            'is_active' => false,
        ])->save();
        $before = $user->fresh()?->getAttributes();

        $this->setAdminEnvironment('owner@example.test', 'AnotherPassword789', 'Autre nom');
        $this->seed(SuperAdminSeeder::class);
        $this->seed(SuperAdminSeeder::class);

        $this->assertSame(1, User::query()->count());
        $this->assertSame($before, $user->fresh()?->getAttributes());
        $this->assertTrue(Hash::check('ChangedPassword456', $user->fresh()?->password ?? ''));
    }

    public function test_super_admin_seeder_does_not_recreate_account_after_email_change(): void
    {
        $this->setAdminEnvironment('owner@example.test', 'InitialPassword123');
        $this->seed(SuperAdminSeeder::class);

        User::query()->firstOrFail()->update(['email' => 'nouveau@example.test']);
        $this->seed(SuperAdminSeeder::class);

        $this->assertSame(1, User::query()->count());
        $this->assertDatabaseHas('users', ['email' => 'nouveau@example.test', 'role' => UserRole::SuperAdmin->value]);
    }

    public function test_super_admin_seeder_does_not_promote_an_existing_admin(): void
    {
        $user = User::factory()->create(['email' => 'owner@example.test']);
        $this->setAdminEnvironment('owner@example.test', 'InitialPassword123');

        $this->seed(SuperAdminSeeder::class);

        $this->assertSame(1, User::query()->count());
        $this->assertSame(UserRole::Admin, $user->fresh()?->role);
    }

    public function test_super_admin_seeder_requires_explicit_credentials(): void
    {
        foreach ([[null, null], ['owner@example.test', null], [null, 'InitialPassword123']] as [$email, $password]) {
            $this->setAdminEnvironment($email, $password);

            try {
                (new SuperAdminSeeder)->run();
                $this->fail('Le seeder doit exiger des identifiants explicites.');
            } catch (RuntimeException $e) {
                $this->assertStringContainsString('ADMIN_EMAIL', $e->getMessage());
            }
        }

        $this->assertSame(0, User::query()->count());
    }

    public function test_forwarded_https_generates_secure_urls(): void
    {
        $response = $this->withHeaders([
            'X-Forwarded-Proto' => 'https',
            'X-Forwarded-Host' => 'mecano.example.test',
            'X-Forwarded-Port' => '443',
        ])->get('http://mecano.example.test/admin');

        $response->assertRedirect('https://mecano.example.test/admin/login');
    }
}
