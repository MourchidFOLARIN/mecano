<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use App\Support\ActivityLogger;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class UserManager
{
    public function __construct(private readonly ActivityLogger $activity) {}

    /**
     * @param  array{name: string, email: string, password: string, role: string, is_active?: bool}  $data
     */
    public function create(User $actor, array $data): User
    {
        $user = User::query()->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'role' => $data['role'],
            'is_active' => $data['is_active'] ?? true,
            'email_verified_at' => now(),
        ]);

        $this->activity->log('user.created', $actor, $user, ['role' => $user->role->value]);

        return $user;
    }

    /**
     * @param  array{name: string, email: string, role: string, is_active: bool}  $data
     */
    public function update(User $actor, User $user, array $data): User
    {
        $nextRole = UserRole::from($data['role']);
        $this->guardLastSuperAdmin($user, $nextRole, (bool) $data['is_active']);

        $user->fill([
            'name' => $data['name'],
            'email' => $data['email'],
            'role' => $nextRole,
            'is_active' => $data['is_active'],
        ])->save();

        $this->activity->log('user.updated', $actor, $user, [
            'role' => $user->role->value,
            'is_active' => $user->is_active,
        ]);

        return $user;
    }

    public function deactivate(User $actor, User $user): void
    {
        $this->guardLastSuperAdmin($user, $user->role, false);
        $user->forceFill(['is_active' => false])->save();
        $this->activity->log('user.deactivated', $actor, $user);
    }

    public function sendReset(User $actor, User $user): void
    {
        Password::sendResetLink(['email' => $user->email]);
        $this->activity->log('user.reset_requested', $actor, $user);
    }

    public function setTemporaryPassword(User $actor, User $user): string
    {
        $password = 'Tmp'.Str::password(10, symbols: false).'9a';
        $user->forceFill(['password' => $password])->save();
        $this->activity->log('user.temporary_password', $actor, $user);

        return $password;
    }

    private function guardLastSuperAdmin(User $user, UserRole $nextRole, bool $nextActive): void
    {
        if (! $user->isSuperAdmin() || ! $user->is_active) {
            return;
        }

        $stillSuper = $nextRole === UserRole::SuperAdmin && $nextActive;
        if ($stillSuper) {
            return;
        }

        $others = User::query()
            ->where('role', UserRole::SuperAdmin)
            ->where('is_active', true)
            ->whereKeyNot($user->id)
            ->exists();

        if (! $others) {
            throw ValidationException::withMessages([
                'role' => 'Le dernier super administrateur actif ne peut pas être rétrogradé ni désactivé.',
            ]);
        }
    }
}
