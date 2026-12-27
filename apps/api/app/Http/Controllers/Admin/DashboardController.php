<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\VehicleStatus;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Lead;
use App\Models\Vehicle;
use App\Models\WhatsappClick;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

final class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $statusCounts = Vehicle::query()
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->get()
            ->mapWithKeys(fn ($row) => [(string) ($row->status instanceof VehicleStatus ? $row->status->value : $row->status) => (int) $row->total]);

        $publications = Vehicle::query()
            ->whereNotNull('published_at')
            ->where('published_at', '>=', now()->subDays(29)->startOfDay())
            ->selectRaw('date(published_at) as day, count(*) as total')
            ->groupBy('day')
            ->orderBy('day')
            ->pluck('total', 'day');

        $sales = Vehicle::query()
            ->whereNotNull('sold_at')
            ->where('sold_at', '>=', now()->subDays(29)->startOfDay())
            ->selectRaw('date(sold_at) as day, count(*) as total')
            ->groupBy('day')
            ->orderBy('day')
            ->pluck('total', 'day');

        $byBrand = Vehicle::query()
            ->join('brands', 'brands.id', '=', 'vehicles.brand_id')
            ->select('brands.name', DB::raw('count(*) as total'))
            ->groupBy('brands.name')
            ->orderByDesc('total')
            ->pluck('total', 'name');

        $topClicks = Vehicle::query()
            ->with('brand')
            ->where('whatsapp_clicks_count', '>', 0)
            ->orderByDesc('whatsapp_clicks_count')
            ->limit(5)
            ->get();

        $topLeads = Vehicle::query()
            ->with('brand')
            ->withCount('leads')
            ->has('leads')
            ->orderByDesc('leads_count')
            ->limit(5)
            ->get();

        return view('admin.dashboard', [
            'kpis' => [
                'total' => Vehicle::query()->count(),
                'published' => (int) ($statusCounts[VehicleStatus::Published->value] ?? 0),
                'sold' => (int) ($statusCounts[VehicleStatus::Sold->value] ?? 0),
                'reserved' => (int) ($statusCounts[VehicleStatus::Reserved->value] ?? 0),
                'draft' => (int) ($statusCounts[VehicleStatus::Draft->value] ?? 0),
                'leads' => Lead::query()->count(),
                'clicks' => WhatsappClick::query()->count(),
            ],
            'recentVehicles' => Vehicle::query()->with('brand')->latest()->limit(6)->get(),
            'recentActivity' => ActivityLog::query()->with('user')->latest('created_at')->limit(8)->get(),
            'charts' => [
                'publications' => $publications,
                'sales' => $sales,
                'brands' => $byBrand,
            ],
            'topClicks' => $topClicks,
            'topLeads' => $topLeads,
        ]);
    }
}
