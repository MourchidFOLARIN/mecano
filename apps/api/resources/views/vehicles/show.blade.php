@php
    $company = $profile['company_name'] ?? 'Plateforme véhicules';
    $title = $vehicle->meta_title ?: trim(($vehicle->brand?->name ?? '').' '.$vehicle->model.' '.$vehicle->year).' | '.$company;
    $metaDescription = $vehicle->meta_description ?: ($vehicle->description
        ? \Illuminate\Support\Str::limit(strip_tags($vehicle->description), 155)
        : trim(($vehicle->brand?->name ?? '').' '.$vehicle->model.' '.$vehicle->year.' proposé à '.\App\Support\PriceFormatter::fcfa($vehicle->displayPriceFcfa()).'.'));
    $canonical = route('vehicles.show', $vehicle->slug);
    $ogType = 'product';
    $metaRobots = ($vehicle->status === \App\Enums\VehicleStatus::Sold && ! ($profile['show_sold_vehicles'] ?? false))
        ? 'noindex, follow'
        : 'index, follow';
    $galleryUrls = $vehicle->images->isNotEmpty()
        ? $vehicle->images->map(fn ($image) => [
            'url' => $image->publicUrl(),
            'thumb' => $image->publicUrl(true),
            'srcset' => $image->srcset(),
            'alt' => $image->alt ?: trim(($vehicle->brand?->name ?? '').' '.$vehicle->model),
        ])->values()
        : collect([[
            'url' => $vehicle->mainImage?->publicUrl() ?? asset('images/vehicle-placeholder.jpg'),
            'thumb' => $vehicle->mainImage?->publicUrl(true) ?? asset('images/vehicle-placeholder.jpg'),
            'srcset' => $vehicle->mainImage?->srcset(),
            'alt' => trim(($vehicle->brand?->name ?? '').' '.$vehicle->model),
        ]]);
    $mainItem = $galleryUrls->first();
    $mainUrl = $mainItem['url'];
    $ogImage = $mainUrl;
    $jsonLd = \App\Support\JsonLd::vehicle($vehicle, $profile, $mainUrl);
@endphp

@extends('layouts.app')

@push('meta')
    <script type="application/ld+json">{!! \App\Support\JsonLd::encode($jsonLd) !!}<\/script>
@endpush

@section('content')
    <div class="container-page py-12">
        <x-breadcrumb :items="[
            ['label' => 'Accueil', 'href' => route('home')],
            ['label' => 'Véhicules', 'href' => route('catalog.index')],
            ['label' => $vehicle->model],
        ]" />

        <div class="grid gap-8 lg:grid-cols-2">
            <div data-gallery>
                <button type="button" class="surface block w-full overflow-hidden" data-gallery-open aria-label="Agrandir la photo">
                    <img src="{{ $mainUrl }}" @if(!empty($mainItem['srcset'])) srcset="{{ $mainItem['srcset'] }}" sizes="(min-width: 1024px) 50vw, 100vw" @endif alt="{{ $mainItem['alt'] }}" class="aspect-[4/3] w-full object-cover" width="960" height="720" loading="eager" decoding="async" fetchpriority="high" data-gallery-main>
                </button>
                @if ($galleryUrls->count() > 1)
                    <div class="mt-3 flex gap-2 overflow-x-auto" data-gallery-thumbs>
                        @foreach ($galleryUrls as $index => $image)
                            <button type="button" class="h-20 w-28 shrink-0 overflow-hidden rounded-xl border border-line" data-gallery-thumb="{{ $index }}" aria-label="Photo {{ $index + 1 }}">
                                <img src="{{ $image['thumb'] ?? $image['url'] }}" alt="" class="h-full w-full object-cover" loading="lazy" decoding="async" width="112" height="80">
                            </button>
                        @endforeach
                    </div>
                @endif
                <script type="application/json" data-gallery-data>@json($galleryUrls)</script>
            </div>

            <div>
                <div class="flex flex-wrap gap-2">
                    <x-badge>{{ $vehicle->status->label() }}</x-badge>
                    @if ($vehicle->is_featured)
                        <x-badge tone="accent">À la une</x-badge>
                    @endif
                    @if ($vehicle->hasActivePromo())
                        <x-badge tone="accent">Promotion</x-badge>
                    @endif
                </div>
                <p class="mt-4 text-xs font-semibold uppercase tracking-[0.16em] text-slate/60">{{ $vehicle->brand?->name }} · Réf. {{ $vehicle->reference }}</p>
                <h1 class="mt-2 text-3xl font-extrabold text-ink">{{ $vehicle->model }}@if($vehicle->version) {{ $vehicle->version }}@endif</h1>
                <p class="mt-4 text-3xl font-extrabold text-ink">{{ \App\Support\PriceFormatter::fcfa($vehicle->displayPriceFcfa()) }}</p>
                @if ($vehicle->hasActivePromo())
                    <p class="mt-1 text-sm text-slate/60 line-through">{{ \App\Support\PriceFormatter::fcfa($vehicle->price_fcfa) }}</p>
                @endif

                <div class="mt-6 flex flex-wrap gap-3">
                    @if ($whatsappUrl)
                        <x-button :href="route('vehicles.whatsapp', $vehicle->slug)" class="px-6 py-3 text-base">Contacter sur WhatsApp</x-button>
                    @elseif ($vehicle->status === \App\Enums\VehicleStatus::Sold)
                        <x-button :href="route('catalog.index')" variant="dark">Voir des véhicules similaires</x-button>
                    @endif
                    <button type="button" class="inline-flex items-center justify-center rounded-full border border-ink/15 bg-paper px-5 py-2.5 text-sm font-semibold text-ink" data-share data-share-title="{{ $title }}" data-share-url="{{ $canonical }}">
                        Partager
                    </button>
                </div>
                <p class="mt-2 hidden text-sm text-slate/70" data-share-status>Lien copié.</p>
            </div>
        </div>

        <section class="mt-10">
            <h2 class="text-2xl font-bold text-ink">Caractéristiques</h2>
            <dl class="mt-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ([
                    'Marque' => $vehicle->brand?->name,
                    'Modèle' => $vehicle->model,
                    'Version' => $vehicle->version,
                    'Année' => $vehicle->year,
                    'Kilométrage' => number_format($vehicle->mileage_km, 0, ',', ' ').' km',
                    'Carburant' => $vehicle->fuel->label(),
                    'Transmission' => $vehicle->transmission->label(),
                    'Cylindrée' => $vehicle->engine_cc ? $vehicle->engine_cc.' cm³' : null,
                    'Puissance' => $vehicle->power_hp ? $vehicle->power_hp.' ch' : null,
                    'Portes' => $vehicle->doors,
                    'Places' => $vehicle->seats,
                    'Couleur' => $vehicle->color,
                    'État' => $vehicle->condition->label(),
                    'Carrosserie' => $vehicle->category?->name,
                    'Localisation' => $vehicle->location,
                    'Disponibilité' => $vehicle->status->label(),
                    'Référence' => $vehicle->reference,
                ] as $label => $value)
                    @if ($value !== null && $value !== '')
                        <div class="surface p-4">
                            <dt class="text-sm text-slate/60">{{ $label }}</dt>
                            <dd class="mt-1 font-semibold text-ink">{{ $value }}</dd>
                        </div>
                    @endif
                @endforeach
            </dl>
        </section>

        @if ($vehicle->description)
            <section class="mt-10">
                <h2 class="text-2xl font-bold text-ink">Description</h2>
                <p class="mt-4 max-w-3xl whitespace-pre-line text-sm leading-7">{{ $vehicle->description }}</p>
            </section>
        @endif

        @if ($vehicle->features->isNotEmpty())
            <section class="mt-10">
                <h2 class="text-2xl font-bold text-ink">Équipements</h2>
                <ul class="mt-4 flex flex-wrap gap-2">
                    @foreach ($vehicle->features as $feature)
                        <li><x-badge>{{ $feature->name }}</x-badge></li>
                    @endforeach
                </ul>
            </section>
        @endif

        <section class="mt-10 grid gap-8 lg:grid-cols-2">
            <livewire:vehicle-inquiry :vehicle-id="$vehicle->id" />
            <div>
                <h2 class="text-2xl font-bold text-ink">Véhicules similaires</h2>
                @if ($similarVehicles->isEmpty())
                    <x-empty-state class="mt-4" title="Aucun véhicule similaire" description="D'autres annonces proches apparaîtront ici lorsqu'elles seront publiées." />
                @else
                    <div class="mt-4 grid gap-4">
                        @foreach ($similarVehicles as $similar)
                            <x-vehicle-card :vehicle="$similar" />
                        @endforeach
                    </div>
                @endif
            </div>
        </section>
    </div>

    <div class="fixed inset-0 z-50 hidden items-center justify-center bg-ink/90 p-4" role="dialog" aria-modal="true" aria-label="Galerie photo du véhicule" data-lightbox hidden>
        <button type="button" class="absolute right-4 top-4 rounded-full bg-paper px-3 py-2 text-sm font-semibold" data-lightbox-close>Fermer</button>
        <button type="button" class="absolute left-4 rounded-full bg-paper px-3 py-2 text-sm font-semibold" data-lightbox-prev>Précédent</button>
        <img src="" alt="" class="max-h-[85vh] max-w-[90vw] object-contain" data-lightbox-image>
        <button type="button" class="absolute right-4 rounded-full bg-paper px-3 py-2 text-sm font-semibold" data-lightbox-next>Suivant</button>
    </div>
@endsection
