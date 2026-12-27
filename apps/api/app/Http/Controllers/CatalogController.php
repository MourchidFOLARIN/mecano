<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Queries\VehicleCatalogQuery;
use App\Support\SiteProfile;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class CatalogController extends Controller
{
    public function index(Request $request, VehicleCatalogQuery $catalog): View
    {
        $filters = [
            'q' => $request->string('q')->toString() ?: null,
            'marque' => $request->string('marque')->toString() ?: null,
            'prix_max' => $request->filled('prix_max') ? $request->integer('prix_max') : null,
            'per_page' => 12,
        ];

        return view('catalog.index', [
            'profile' => SiteProfile::current(),
            'vehicles' => $catalog->paginate($filters),
            'brands' => Brand::query()->where('is_active', true)->orderBy('position')->get(),
            'filters' => $filters,
        ]);
    }
}
