<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\VehicleStatus;
use App\Models\Vehicle;
use App\Queries\SimilarVehicleQuery;
use App\Support\SiteProfile;
use App\Support\WhatsAppUrlBuilder;
use Illuminate\View\View;

final class VehicleShowController extends Controller
{
    public function __invoke(string $slug, SimilarVehicleQuery $similar): View
    {
        $vehicle = Vehicle::query()
            ->with(['brand', 'category', 'mainImage', 'images', 'features'])
            ->where('slug', $slug)
            ->where('status', '!=', VehicleStatus::Draft)
            ->whereNotNull('published_at')
            ->firstOrFail();

        $userAgent = (string) request()->userAgent();
        $isBot = (bool) preg_match('/bot|crawl|spider|curl|wget|python-requests/i', $userAgent);
        $viewKey = 'vehicle-view:'.$vehicle->id;
        if (! $isBot && ! request()->session()->has($viewKey)) {
            $vehicle->increment('views_count');
            request()->session()->put($viewKey, true);
        }

        return view('vehicles.show', [
            'profile' => SiteProfile::current(),
            'vehicle' => $vehicle,
            'whatsappUrl' => $vehicle->status->allowsContact() ? WhatsAppUrlBuilder::build($vehicle) : null,
            'similarVehicles' => $similar->for($vehicle),
        ]);
    }
}
