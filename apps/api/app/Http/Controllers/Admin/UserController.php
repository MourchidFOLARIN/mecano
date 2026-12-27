<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\UserManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

final class UserController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', User::class);

        return view('admin.users.index', [
            'users' => User::query()->orderBy('name')->paginate(20),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', User::class);

        return view('admin.users.form', ['user' => new User(['role' => UserRole::Admin, 'is_active' => true])]);
    }

    public function store(Request $request, UserManager $users): RedirectResponse
    {
        $this->authorize('create', User::class);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::defaults()],
            'role' => ['required', Rule::enum(UserRole::class)],
            'is_active' => ['sometimes', 'boolean'],
        ]);
        $data['is_active'] = $request->boolean('is_active');

        $users->create($request->user(), $data);

        return redirect()->route('admin.users.index')->with('status', 'Utilisateur créé.');
    }

    public function edit(User $user): View
    {
        $this->authorize('update', $user);

        return view('admin.users.form', ['user' => $user]);
    }

    public function update(Request $request, User $user, UserManager $users): RedirectResponse
    {
        $this->authorize('update', $user);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', Rule::enum(UserRole::class)],
            'is_active' => ['sometimes', 'boolean'],
        ]);
        $data['is_active'] = $request->boolean('is_active');

        $users->update($request->user(), $user, $data);

        return redirect()->route('admin.users.index')->with('status', 'Utilisateur mis à jour.');
    }

    public function deactivate(Request $request, User $user, UserManager $users): RedirectResponse
    {
        $this->authorize('update', $user);
        $users->deactivate($request->user(), $user);

        return back()->with('status', 'Utilisateur désactivé.');
    }

    public function sendReset(Request $request, User $user, UserManager $users): RedirectResponse
    {
        $this->authorize('update', $user);
        $users->sendReset($request->user(), $user);

        return back()->with('status', 'Si le compte est actif, un e-mail de réinitialisation a été envoyé.');
    }

    public function temporaryPassword(Request $request, User $user, UserManager $users): RedirectResponse
    {
        $this->authorize('update', $user);
        $password = $users->setTemporaryPassword($request->user(), $user);

        return back()->with('temporary_password', $password);
    }
}
