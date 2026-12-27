<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\Response;

final class RobotsController extends Controller
{
    public function __invoke(): Response
    {
        $adminPath = trim((string) config('admin.path', 'admin'), '/');

        $lines = [
            'User-agent: *',
            'Allow: /',
        ];

        if ($adminPath !== '') {
            $lines[] = 'Disallow: /'.$adminPath;
            $lines[] = 'Disallow: /'.$adminPath.'/';
        }

        $lines[] = '';
        $lines[] = 'Sitemap: '.route('seo.sitemap');

        return response(implode("\n", $lines)."\n", 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }
}
