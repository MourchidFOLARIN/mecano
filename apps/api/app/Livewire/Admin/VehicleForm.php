<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Enums\FuelType;
use App\Enums\TransmissionType;
use App\Enums\VehicleCondition;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Vehicle;
use App\Services\VehicleWriter;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

final class VehicleForm extends Component
{
    #[Locked]
    public ?int $vehicleId = null;

    public string $reference = '';

    public string $brand_id = '';

    public string $category_id = '';

    public string $model = '';

    public string $version = '';

    public string $year = '';

    public string $mileage_km = '';

    public string $price_fcfa = '';

    public string $promo_price_fcfa = '';

    public string $promo_starts_at = '';

    public string $promo_ends_at = '';

    public string $fuel = 'essence';

    public string $transmission = 'manuelle';

    public string $condition = 'bon';

    public string $color = '';

    public string $engine_cc = '';

    public string $power_hp = '';

    public string $doors = '';

    public string $seats = '';

    public string $description = '';

    public string $meta_title = '';

    public string $meta_description = '';

    public string $location = '';

    public bool $is_featured = false;

    public function mount(?Vehicle $vehicle = null): void
    {
        if ($vehicle?->exists) {
            $this->authorize('update', $vehicle);
            $this->vehicleId = $vehicle->id;
            $this->fillFrom($vehicle);
        } else {
            $this->authorize('create', Vehicle::class);
        }
    }

    public function save(VehicleWriter $writer): void
    {
        foreach (['promo_price_fcfa', 'promo_starts_at', 'promo_ends_at', 'category_id', 'engine_cc', 'power_hp', 'doors', 'seats'] as $field) {
            if ($this->{$field} === '') {
                $this->{$field} = '';
            }
        }

        $data = $this->validate($this->rules());
        $data['promo_price_fcfa'] = $data['promo_price_fcfa'] === '' || $data['promo_price_fcfa'] === null ? null : $data['promo_price_fcfa'];

        if ($this->vehicleId !== null) {
            $vehicle = Vehicle::query()->findOrFail($this->vehicleId);
            $this->authorize('update', $vehicle);
            $writer->update(auth()->user(), $vehicle, $data);
            session()->flash('status', 'Véhicule mis à jour.');
            $this->redirect(route('admin.vehicles.edit', $vehicle), navigate: false);

            return;
        }

        $this->authorize('create', Vehicle::class);
        $vehicle = $writer->create(auth()->user(), $data);
        session()->flash('status', 'Brouillon créé. Ajoutez une photo principale avant publication.');
        $this->redirect(route('admin.vehicles.edit', $vehicle), navigate: false);
    }

    public function render(): View
    {
        return view('livewire.admin.vehicle-form', [
            'brands' => Brand::query()->orderBy('name')->get(),
            'categories' => Category::query()->orderBy('name')->get(),
            'fuels' => FuelType::cases(),
            'transmissions' => TransmissionType::cases(),
            'conditions' => VehicleCondition::cases(),
            'vehicle' => $this->vehicleId ? Vehicle::query()->with('images')->find($this->vehicleId) : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(): array
    {
        return [
            'reference' => ['nullable', 'string', 'max:32'],
            'brand_id' => ['required', 'exists:brands,id'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'model' => ['required', 'string', 'max:120'],
            'version' => ['nullable', 'string', 'max:120'],
            'year' => ['required', 'integer', 'min:1950', 'max:'.((int) date('Y') + 1)],
            'mileage_km' => ['required', 'integer', 'min:0', 'max:2000000'],
            'price_fcfa' => ['required', 'integer', 'min:1'],
            'promo_price_fcfa' => ['nullable', 'integer', 'min:1', 'lt:price_fcfa'],
            'promo_starts_at' => ['nullable', 'date'],
            'promo_ends_at' => ['nullable', 'date', 'after_or_equal:promo_starts_at'],
            'fuel' => ['required', 'in:essence,diesel,hybride,electrique,gpl'],
            'transmission' => ['required', 'in:manuelle,automatique'],
            'condition' => ['required', 'in:neuf,excellent,bon,moyen'],
            'color' => ['nullable', 'string', 'max:40'],
            'engine_cc' => ['nullable', 'integer', 'min:1'],
            'power_hp' => ['nullable', 'integer', 'min:1'],
            'doors' => ['nullable', 'integer', 'min:1', 'max:8'],
            'seats' => ['nullable', 'integer', 'min:1', 'max:20'],
            'description' => ['nullable', 'string', 'max:5000'],
            'meta_title' => ['nullable', 'string', 'max:180'],
            'meta_description' => ['nullable', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:120'],
            'is_featured' => ['boolean'],
        ];
    }

    private function fillFrom(Vehicle $vehicle): void
    {
        $this->reference = $vehicle->reference;
        $this->brand_id = (string) $vehicle->brand_id;
        $this->category_id = (string) ($vehicle->category_id ?? '');
        $this->model = $vehicle->model;
        $this->version = (string) ($vehicle->version ?? '');
        $this->year = (string) $vehicle->year;
        $this->mileage_km = (string) $vehicle->mileage_km;
        $this->price_fcfa = (string) $vehicle->price_fcfa;
        $this->promo_price_fcfa = (string) ($vehicle->promo_price_fcfa ?? '');
        $this->promo_starts_at = $vehicle->promo_starts_at?->format('Y-m-d\TH:i') ?? '';
        $this->promo_ends_at = $vehicle->promo_ends_at?->format('Y-m-d\TH:i') ?? '';
        $this->fuel = $vehicle->fuel->value;
        $this->transmission = $vehicle->transmission->value;
        $this->condition = $vehicle->condition->value;
        $this->color = (string) ($vehicle->color ?? '');
        $this->engine_cc = (string) ($vehicle->engine_cc ?? '');
        $this->power_hp = (string) ($vehicle->power_hp ?? '');
        $this->doors = (string) ($vehicle->doors ?? '');
        $this->seats = (string) ($vehicle->seats ?? '');
        $this->description = (string) ($vehicle->description ?? '');
        $this->meta_title = (string) ($vehicle->meta_title ?? '');
        $this->meta_description = (string) ($vehicle->meta_description ?? '');
        $this->location = (string) ($vehicle->location ?? '');
        $this->is_featured = $vehicle->is_featured;
    }
}
