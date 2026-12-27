<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\VehicleStatus;
use App\Models\Vehicle;
use App\Models\WhatsappClick;
use App\Support\WhatsAppUrlBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

final class WhatsAppRedirectController extends Controller
{
    public function __invoke(Request $request, string $slug): RedirectResponse
    {
        $vehicle = Vehicle::query()
            ->with('brand')
            ->where('slug', $slug)
            ->where('status', '!=', VehicleStatus::Draft)
            ->whereNotNull('published_at')
            ->firstOrFail();

        abort_unless($vehicle->status->allowsContact(), 404);

        $url = WhatsAppUrlBuilder::build($vehicle);
        abort_if($url === null, 404);

        $key = 'whatsapp-click:'.$request->ip();
        abort_if(RateLimiter::tooManyAttempts($key, 8), 429);
        RateLimiter::hit($key, 60);

        $userAgent = (string) $request->userAgent();
        $isBot = (bool) preg_match('/bot|crawl|spider|curl|wget|python-requests/i', $userAgent);
        $sessionHash = hash_hmac('sha256', (string) $request->session()->getId(), (string) config('app.key'));
        $ipHash = hash_hmac('sha256', (string) $request->ip(), (string) config('app.key'));

        $recent = WhatsappClick::query()
            ->where('vehicle_id', $vehicle->id)
            ->where('created_at', '>=', now()->subMinutes(30))
            ->where(function ($query) use ($sessionHash, $ipHash): void {
                $query->where('session_hash', $sessionHash)->orWhere('ip_hash', $ipHash);
            })
            ->exists();

        if (! $isBot && ! $recent) {
            $referer = (string) $request->headers->get('referer', '');
            $refererHost = $referer !== '' ? parse_url($referer, PHP_URL_HOST) : null;
            $refererPath = $referer !== '' ? parse_url($referer, PHP_URL_PATH) : null;

            WhatsappClick::query()->create([
                'vehicle_id' => $vehicle->id,
                'ip_hash' => $ipHash,
                'session_hash' => $sessionHash,
                'user_agent_hash' => hash_hmac('sha256', $userAgent, (string) config('app.key')),
                'referer_host' => is_string($refererHost) ? Str::limit($refererHost, 255, '') : null,
                'referer_path' => is_string($refererPath) ? Str::limit($refererPath, 255, '') : $request->getPathInfo(),
                'source' => 'fiche_vehicule',
                'created_at' => now(),
            ]);

            $vehicle->increment('whatsapp_clicks_count');
        }

        return redirect()->away($url);
    }
}
