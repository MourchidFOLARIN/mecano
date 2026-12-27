<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Enums\FuelType;
use App\Enums\TransmissionType;
use App\Enums\VehicleCondition;
use App\Enums\VehicleStatus;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Vehicle;
use App\Queries\VehicleCatalogQuery;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

final class Catalog extends Component
{
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $q = '';

    #[Url(as: 'marque', except: '')]
    public string $marque = '';

    #[Url(as: 'modele', except: '')]
    public string $modele = '';

    #[Url(as: 'prix_min', except: '')]
    public string $prixMin = '';

    #[Url(as: 'prix_max', except: '')]
    public string $prixMax = '';

    #[Url(as: 'annee_min', except: '')]
    public string $anneeMin = '';

    #[Url(as: 'annee_max', except: '')]
    public string $anneeMax = '';

    #[Url(as: 'km_max', except: '')]
    public string $kmMax = '';

    #[Url(as: 'carburant', except: '')]
    public string $carburant = '';

    #[Url(as: 'transmission', except: '')]
    public string $transmission = '';

    #[Url(as: 'carrosserie', except: '')]
    public string $carrosserie = '';

    #[Url(as: 'etat', except: '')]
    public string $etat = '';

    #[Url(as: 'disponibilite', except: '')]
    public string $disponibilite = '';

    #[Url(as: 'tri', except: 'recent')]
    public string $tri = 'recent';

    #[Url(as: 'inclure_vendus', except: false)]
    public bool $inclureVendus = false;

    public function updated(string $property): void
    {
        if ($property === 'marque') {
            $this->modele = '';
        }

        if ($property !== 'page') {
            $this->resetPage();
        }
    }

    public function resetFilters(): void
    {
        $this->reset([
            'q', 'marque', 'modele', 'prixMin', 'prixMax', 'anneeMin', 'anneeMax',
            'kmMax', 'carburant', 'transmission', 'carrosserie', 'etat', 'disponibilite',
            'tri', 'inclureVendus',
        ]);
        $this->resetPage();
    }

    public function render(VehicleCatalogQuery $catalog): View
    {
        $filters = $this->filters();

        $models = collect();
        if ($this->marque !== '') {
            $models = Vehicle::query()
                ->whereNotNull('published_at')
                ->where('status', '!=', VehicleStatus::Draft)
                ->whereHas('brand', fn ($brand) => $brand->where('slug', $this->marque))
                ->orderBy('model')
                ->distinct()
                ->pluck('model');
        }

        return view('livewire.catalog', [
            'vehicles' => $catalog->paginate($filters),
            'brands' => Brand::query()->where('is_active', true)->orderBy('position')->orderBy('name')->get(),
            'categories' => Category::query()->where('is_active', true)->orderBy('position')->orderBy('name')->get(),
            'models' => $models,
            'fuels' => FuelType::cases(),
            'transmissions' => TransmissionType::cases(),
            'conditions' => VehicleCondition::cases(),
            'soldVisibleByDefault' => $catalog->includesSold(['inclure_vendus' => false]),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function filters(): array
    {
        return [
            'q' => $this->q !== '' ? $this->q : null,
            'marque' => $this->marque !== '' ? $this->marque : null,
            'modele' => $this->modele !== '' ? $this->modele : null,
            'categorie' => $this->carrosserie !== '' ? $this->carrosserie : null,
            'prix_min' => $this->intOrNull($this->prixMin),
            'prix_max' => $this->intOrNull($this->prixMax),
            'annee_min' => $this->intOrNull($this->anneeMin),
            'annee_max' => $this->intOrNull($this->anneeMax),
            'km_max' => $this->intOrNull($this->kmMax),
            'carburant' => $this->carburant !== '' ? $this->carburant : null,
            'transmission' => $this->transmission !== '' ? $this->transmission : null,
            'etat' => $this->etat !== '' ? $this->etat : null,
            'disponibilite' => $this->disponibilite !== '' ? $this->disponibilite : null,
            'inclure_vendus' => $this->inclureVendus,
            'tri' => $this->tri,
            'per_page' => 12,
        ];
    }

    private function intOrNull(string $value): ?int
    {
        if ($value === '' || ! is_numeric($value)) {
            return null;
        }

        return (int) $value;
    }
}
