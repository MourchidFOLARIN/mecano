<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Vehicle;
use App\Models\WhatsappClick;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class WhatsappClickAdminController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()?->is_active === true && $request->user()->isAdmin(), 403);

        $clicks = WhatsappClick::query()
            ->with('vehicle.brand')
            ->when($request->filled('vehicle_id'), fn ($query) => $query->where('vehicle_id', $request->integer('vehicle_id')))
            ->when($request->filled('from'), fn ($query) => $query->whereDate('created_at', '>=', $request->date('from')))
            ->when($request->filled('to'), fn ($query) => $query->whereDate('created_at', '<=', $request->date('to')))
            ->latest('created_at')
            ->paginate(30)
            ->withQueryString();

        return view('admin.clicks.index', [
            'clicks' => $clicks,
            'vehicles' => Vehicle::query()->orderBy('model')->get(['id', 'model', 'reference']),
            'filters' => $request->only(['vehicle_id', 'from', 'to']),
        ]);
    }
}
