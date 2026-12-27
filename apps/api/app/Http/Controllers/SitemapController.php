<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\VehicleStatus;
use App\Models\SiteSetting;
use App\Models\Vehicle;
use App\Support\CatalogCache;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

final class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $xml = Cache::remember(CatalogCache::KEY_SITEMAP, 900, function (): string {
            $urls = [
                ['loc' => route('home'), 'changefreq' => 'daily', 'priority' => '1.0', 'lastmod' => null],
                ['loc' => route('catalog.index'), 'changefreq' => 'daily', 'priority' => '0.9', 'lastmod' => null],
                ['loc' => route('pages.about'), 'changefreq' => 'monthly', 'priority' => '0.5', 'lastmod' => null],
                ['loc' => route('pages.contact'), 'changefreq' => 'monthly', 'priority' => '0.6', 'lastmod' => null],
                ['loc' => route('pages.terms'), 'changefreq' => 'yearly', 'priority' => '0.2', 'lastmod' => null],
                ['loc' => route('pages.privacy'), 'changefreq' => 'yearly', 'priority' => '0.2', 'lastmod' => null],
            ];

            $statuses = [VehicleStatus::Published->value, VehicleStatus::Reserved->value];
            if (SiteSetting::getValue('show_sold_vehicles') === true) {
                $statuses[] = VehicleStatus::Sold->value;
            }

            $vehicles = Vehicle::query()
                ->whereIn('status', $statuses)
                ->whereNotNull('published_at')
                ->orderByDesc('updated_at')
                ->get(['slug', 'updated_at', 'published_at']);

            foreach ($vehicles as $vehicle) {
                $lastmod = ($vehicle->updated_at ?? $vehicle->published_at)?->toAtomString();
                $urls[] = [
                    'loc' => route('vehicles.show', $vehicle->slug),
                    'changefreq' => 'weekly',
                    'priority' => '0.8',
                    'lastmod' => $lastmod,
                ];
            }

            $lines = [
                '<?xml version="1.0" encoding="UTF-8"?>',
                '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">',
            ];

            foreach ($urls as $entry) {
                $loc = htmlspecialchars($entry['loc'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
                $lines[] = '  <url>';
                $lines[] = "    <loc>{$loc}</loc>";
                if ($entry['lastmod'] !== null) {
                    $lines[] = "    <lastmod>{$entry['lastmod']}</lastmod>";
                }
                $lines[] = "    <changefreq>{$entry['changefreq']}</changefreq>";
                $lines[] = "    <priority>{$entry['priority']}</priority>";
                $lines[] = '  </url>';
            }

            $lines[] = '</urlset>';

            return implode("\n", $lines)."\n";
        });

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=900',
        ]);
    }
}
