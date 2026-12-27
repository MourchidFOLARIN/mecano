@extends('layouts.app')

@section('content')
    <div class="container-page py-12">
        <x-breadcrumb :items="[['label' => 'Accueil', 'href' => route('home')], ['label' => 'Véhicules']]" />
        <x-section-header title="Catalogue" description="Liste provisoire. Les filtres complets et le tri avancé seront ajoutés en phase 4." />

        <form method="GET" action="{{ route('catalog.index') }}" class="surface mb-8 grid gap-4 p-5 md:grid-cols-4 md:items-end">
            <x-input label="Recherche" name="q" :value="$filters['q']" />
            <x-select label="Marque" name="marque">
                <option value="">Toutes les marques</option>
                @foreach ($brands as $brand)
                    <option value="{{ $brand->slug }}" @selected($filters['marque'] === $brand->slug)>{{ $brand->name }}</option>
                @endforeach
            </x-select>
            <x-input label="Prix maximum (FCFA)" name="prix_max" type="number" :value="$filters['prix_max']" />
            <x-button type="submit" class="w-full">Filtrer</x-button>
        </form>

        @if ($vehicles->isEmpty())
            <x-empty-state title="Aucun véhicule ne correspond" description="Modifiez la recherche ou revenez plus tard lorsque de nouvelles annonces seront publiées." />
        @else
            <div class="grid gap-6 md:grid-cols-2 xl:grid-cols-3">
                @foreach ($vehicles as $vehicle)
                    <x-vehicle-card :vehicle="$vehicle" />
                @endforeach
            </div>
            <div class="mt-8">{{ $vehicles->withQueryString()->links() }}</div>
        @endif
    </div>
@endsection
