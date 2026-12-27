@extends('layouts.app')

@section('content')
    <div class="container-page py-12">
        <x-breadcrumb :items="[
            ['label' => 'Accueil', 'href' => route('home')],
            ['label' => 'Véhicules', 'href' => route('catalog.index')],
            ['label' => $vehicle->model],
        ]" />

        <div class="grid gap-8 lg:grid-cols-2">
            <div class="surface overflow-hidden">
                <img
                    src="{{ $vehicle->mainImage?->publicUrl() ?? asset('images/vehicle-placeholder.jpg') }}"
                    alt="{{ $vehicle->brand?->name }} {{ $vehicle->model }}"
                    class="aspect-[4/3] w-full object-cover"
                    width="960"
                    height="720"
                >
                <p class="px-4 py-3 text-xs text-slate/60">Galerie complète prévue en phase 4.</p>
            </div>
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.16em] text-slate/60">{{ $vehicle->brand?->name }} · {{ $vehicle->reference }}</p>
                <h1 class="mt-2 text-3xl font-extrabold text-ink">{{ $vehicle->model }}</h1>
                <p class="mt-4 text-3xl font-extrabold text-ink">{{ \App\Support\PriceFormatter::fcfa($vehicle->displayPriceFcfa()) }}</p>
                @if ($vehicle->promo_price_fcfa)
                    <p class="mt-1 text-sm text-slate/60 line-through">{{ \App\Support\PriceFormatter::fcfa($vehicle->price_fcfa) }}</p>
                @endif
                <dl class="mt-6 grid grid-cols-2 gap-3 text-sm">
                    <div class="surface p-4"><dt class="text-slate/60">Année</dt><dd class="font-semibold text-ink">{{ $vehicle->year }}</dd></div>
                    <div class="surface p-4"><dt class="text-slate/60">Kilométrage</dt><dd class="font-semibold text-ink">{{ number_format($vehicle->mileage_km, 0, ',', ' ') }} km</dd></div>
                    <div class="surface p-4"><dt class="text-slate/60">Carburant</dt><dd class="font-semibold text-ink">{{ $vehicle->fuel->label() }}</dd></div>
                    <div class="surface p-4"><dt class="text-slate/60">Transmission</dt><dd class="font-semibold text-ink">{{ $vehicle->transmission->label() }}</dd></div>
                </dl>
                <div class="mt-6 flex flex-wrap gap-3">
                    @if ($whatsappUrl)
                        <x-button :href="$whatsappUrl">Demander ce véhicule</x-button>
                    @endif
                    <x-button :href="route('catalog.index')" variant="secondary">Retour au catalogue</x-button>
                </div>
            </div>
        </div>
    </div>
@endsection
