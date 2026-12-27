<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Support\SiteProfile;
use Illuminate\View\View;

final class PageController extends Controller
{
    public function about(): View
    {
        return view('pages.about', ['profile' => SiteProfile::current()]);
    }

    public function contact(): View
    {
        return view('pages.contact', ['profile' => SiteProfile::current()]);
    }

    public function terms(): View
    {
        return view('pages.terms', ['profile' => SiteProfile::current()]);
    }

    public function privacy(): View
    {
        return view('pages.privacy', ['profile' => SiteProfile::current()]);
    }
}
