<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\SiteSetting;
use Illuminate\View\View;

final class HomeController extends Controller
{
    public function __invoke(): View
    {
        return view('home', [
            'companyName' => SiteSetting::getValue('company_name'),
        ]);
    }
}
