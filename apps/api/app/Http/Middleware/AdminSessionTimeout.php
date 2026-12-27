<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

final class AdminSessionTimeout
{
    public function handle(Request $request, Closure $next): Response
    {
        $timeout = max(1, (int) config('admin.session_timeout')) * 60;
        $last = (int) $request->session()->get('admin_last_activity', 0);

        if ($request->user() !== null && $last > 0 && (time() - $last) > $timeout) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('admin.login')
                ->withErrors(['email' => 'Votre session a expiré. Reconnectez-vous.']);
        }

        $request->session()->put('admin_last_activity', time());

        return $next($request);
    }
}
