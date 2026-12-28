<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = trim((string) env('ADMIN_EMAIL', ''));
        $password = (string) env('ADMIN_PASSWORD', '');
        $name = trim((string) env('ADMIN_NAME', 'Super administrateur'));

        if ($email === '' || $password === '') {
            throw new RuntimeException(
                'ADMIN_EMAIL et ADMIN_PASSWORD doivent être définis pour créer le super administrateur. Aucun mot de passe par défaut n\'est fourni.'
            );
        }

        DB::transaction(function () use ($email, $password, $name): void {
            // Sérialiser les démarrages simultanés (déploiement sans interruption).
            if (DB::connection()->getDriverName() === 'pgsql') {
                DB::select('select pg_advisory_xact_lock(20261228)');
            }

            $existing = User::query()->where('email', $email)->first();

            if ($existing !== null) {
                if (! $existing->isSuperAdmin()) {
                    $this->command?->warn('Un compte non super administrateur utilise déjà ADMIN_EMAIL. Ce compte reste inchangé.');
                }

                return;
            }

            // Ne pas recréer le compte initial si son adresse e-mail a été modifiée.
            if (User::query()->where('role', UserRole::SuperAdmin->value)->exists()) {
                $this->command?->info('Un super administrateur existe déjà. Aucun compte créé ni modifié.');

                return;
            }

            $user = new User;
            $user->forceFill([
                'email' => $email,
                'name' => $name !== '' ? $name : 'Super administrateur',
                'password' => $password,
                'role' => UserRole::SuperAdmin,
                'is_active' => true,
                'email_verified_at' => now(),
            ])->save();
        });
    }
}
