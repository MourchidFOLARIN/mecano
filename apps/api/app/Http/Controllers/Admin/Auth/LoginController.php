<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

final class LoginController extends Controller
{
    public function create(): View
    {
        return view('admin.auth.login');
    }

    public function store(Request $request, ActivityLogger $activity): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $key = Str::lower($credentials['email']).'|'.$request->ip();
        $max = (int) config('admin.login_max_attempts');

        if (RateLimiter::tooManyAttempts($key, $max)) {
            $seconds = RateLimiter::availableIn($key);
            $activity->log('auth.login_locked', properties: ['email' => $credentials['email']]);

            return back()->withErrors([
                'email' => "Trop de tentatives. Réessayez dans {$seconds} secondes.",
            ])->onlyInput('email');
        }

        $user = User::query()->where('email', $credentials['email'])->first();
        $valid = $user !== null
            && $user->is_active
            && Auth::getProvider()->validateCredentials($user, ['password' => $credentials['password']]);

        if (! $valid) {
            RateLimiter::hit($key, (int) config('admin.login_decay_seconds'));
            $activity->log('auth.login_failed', $user, properties: ['email' => $credentials['email']]);

            return back()->withErrors([
                'email' => 'Identifiants incorrects.',
            ])->onlyInput('email');
        }

        RateLimiter::clear($key);
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();
        $request->session()->put('admin_last_activity', time());
        $activity->log('auth.login', $user);

        return redirect()->intended(route('admin.dashboard'));
    }

    public function destroy(Request $request, ActivityLogger $activity): RedirectResponse
    {
        $user = $request->user();
        if ($user !== null) {
            $activity->log('auth.logout', $user);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
