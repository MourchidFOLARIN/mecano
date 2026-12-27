<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Enums\VehicleStatus;
use App\Models\Brand;
use App\Models\Vehicle;
use App\Services\VehicleWriter;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

final class VehicleIndex extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $q = '';

    #[Url(except: '')]
    public string $status = '';

    #[Url(except: '')]
    public string $brand = '';

    #[Url(except: '')]
    public string $priceMax = '';

    #[Url(except: 'recent')]
    public string $sort = 'recent';

    public function updated(): void
    {
        $this->resetPage();
    }

    public function changeStatus(int $vehicleId, string $status, VehicleWriter $writer): void
    {
        $vehicle = Vehicle::query()->findOrFail($vehicleId);
        $this->authorize('update', $vehicle);
        $writer->changeStatus(auth()->user(), $vehicle, VehicleStatus::from($status));
        session()->flash('status', 'Statut mis à jour.');
    }

    public function duplicate(int $vehicleId, VehicleWriter $writer): void
    {
        $vehicle = Vehicle::query()->findOrFail($vehicleId);
        $this->authorize('create', Vehicle::class);
        $copy = $writer->duplicate(auth()->user(), $vehicle);
        $this->redirect(route('admin.vehicles.edit', $copy), navigate: false);
    }

    public function delete(int $vehicleId, VehicleWriter $writer): void
    {
        $vehicle = Vehicle::query()->findOrFail($vehicleId);
        $this->authorize('delete', $vehicle);
        $writer->delete(auth()->user(), $vehicle);
        session()->flash('status', 'Véhicule archivé.');
    }

    public function render(): View
    {
        $this->authorize('viewAny', Vehicle::class);

        $query = Vehicle::query()->with(['brand', 'mainImage']);

        if ($this->q !== '') {
            $term = '%'.$this->q.'%';
            $query->where(function ($inner) use ($term): void {
                $inner->where('model', 'like', $term)
                    ->orWhere('reference', 'like', $term)
                    ->orWhere('version', 'like', $term);
            });
        }

        if ($this->status !== '') {
            $query->where('status', $this->status);
        }

        if ($this->brand !== '') {
            $query->where('brand_id', $this->brand);
        }

        if ($this->priceMax !== '' && is_numeric($this->priceMax)) {
            $query->whereRaw(Vehicle::effectivePriceSql().' <= ?', [(int) $this->priceMax]);
        }

        match ($this->sort) {
            'price_asc' => $query->orderByRaw(Vehicle::effectivePriceSql().' asc'),
            'price_desc' => $query->orderByRaw(Vehicle::effectivePriceSql().' desc'),
            'year' => $query->orderByDesc('year'),
            default => $query->latest(),
        };

        return view('livewire.admin.vehicle-index', [
            'vehicles' => $query->paginate(12),
            'brands' => Brand::query()->orderBy('name')->get(),
            'statuses' => VehicleStatus::cases(),
        ]);
    }
}
