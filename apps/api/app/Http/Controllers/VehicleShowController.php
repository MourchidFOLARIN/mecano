<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\VehicleStatus;
use App\Models\Vehicle;
use App\Support\SiteProfile;
use App\Support\WhatsAppUrlBuilder;
use Illuminate\View\View;

final class VehicleShowController extends Controller
{
    public function __invoke(string $slug): View
    {
        $vehicle = Vehicle::query()
            ->with(['brand', 'category', 'mainImage', 'images'])
            ->where('slug', $slug)
            ->where('status', '!=', VehicleStatus::Draft)
            ->whereNotNull('published_at')
            ->firstOrFail();

        return view('vehicles.show', [
            'profile' => SiteProfile::current(),
            'vehicle' => $vehicle,
            'whatsappUrl' => WhatsAppUrlBuilder::build($vehicle),
        ]);
    }
}
