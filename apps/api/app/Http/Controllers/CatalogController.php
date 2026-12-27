<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Support\SiteProfile;
use Illuminate\View\View;

final class CatalogController extends Controller
{
    public function index(): View
    {
        return view('catalog.index', [
            'profile' => SiteProfile::current(),
        ]);
    }
}
