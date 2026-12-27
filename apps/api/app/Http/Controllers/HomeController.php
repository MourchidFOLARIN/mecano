<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\VehicleStatus;
use App\Models\Brand;
use App\Models\Vehicle;
use App\Support\SiteProfile;
use Illuminate\View\View;

final class HomeController extends Controller
{
    public function __invoke(): View
    {
        $public = Vehicle::query()
            ->with(['brand', 'category', 'mainImage'])
            ->whereIn('status', [VehicleStatus::Published, VehicleStatus::Reserved])
            ->whereNotNull('published_at');

        return view('home', [
            'profile' => SiteProfile::current(),
            'brands' => Brand::query()->where('is_active', true)->orderBy('position')->orderBy('name')->get(),
            'featuredVehicles' => (clone $public)->where('is_featured', true)->orderByDesc('published_at')->limit(6)->get(),
            'recentVehicles' => (clone $public)->orderByDesc('published_at')->limit(6)->get(),
        ]);
    }
}
