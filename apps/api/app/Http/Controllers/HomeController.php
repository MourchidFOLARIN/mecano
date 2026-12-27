<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Support\CatalogCache;
use App\Support\SiteProfile;
use Illuminate\View\View;

final class HomeController extends Controller
{
    public function __invoke(): View
    {
        return view('home', [
            'profile' => SiteProfile::current(),
            'brands' => CatalogCache::activeBrands(),
            'featuredVehicles' => CatalogCache::homeFeaturedVehicles(),
            'recentVehicles' => CatalogCache::homeRecentVehicles(),
        ]);
    }
}
