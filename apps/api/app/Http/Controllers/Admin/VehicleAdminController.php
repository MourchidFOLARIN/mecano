<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Vehicle;
use Illuminate\View\View;

final class VehicleAdminController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Vehicle::class);

        return view('admin.vehicles.index');
    }

    public function create(): View
    {
        $this->authorize('create', Vehicle::class);

        return view('admin.vehicles.form', ['vehicle' => null]);
    }

    public function edit(Vehicle $vehicle): View
    {
        $this->authorize('update', $vehicle);

        return view('admin.vehicles.form', ['vehicle' => $vehicle]);
    }
}
