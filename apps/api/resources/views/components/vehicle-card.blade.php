@props(['vehicle'])

@php
    $mainImage = $vehicle->mainImage;
    $image = $mainImage?->publicUrl(true) ?? asset('images/vehicle-placeholder.jpg');
    $srcset = $mainImage?->srcset();
    $alt = $mainImage?->alt ?: trim(($vehicle->brand?->name ?? '').' '.$vehicle->model.' '.$vehicle->year);
    $isNew = $vehicle->published_at !== null && $vehicle->published_at->greaterThan(now()->subDays(14));
@endphp

<article {{ $attributes->class('surface overflow-hidden transition hover:-translate-y-0.5 hover:shadow-sm') }}>
    <a href="{{ route('vehicles.show', $vehicle->slug) }}" class="block">
        <div class="relative aspect-[4/3] bg-mist">
            <img
                src="{{ $image }}"
                @if ($srcset) srcset="{{ $srcset }}" sizes="(min-width: 1024px) 33vw, (min-width: 640px) 50vw, 100vw" @endif
                alt="{{ $alt }}"
                class="h-full w-full object-cover"
                width="640"
                height="480"
                loading="lazy"
                decoding="async"
            >
            <div class="absolute left-3 top-3 flex flex-wrap gap-2">
                @if ($isNew)
                    <x-badge tone="dark">Nouveau</x-badge>
                @endif
                @if ($vehicle->hasActivePromo())
                    <x-badge tone="accent">Promotion</x-badge>
                @endif
                @if ($vehicle->is_featured)
                    <x-badge tone="accent">À la une</x-badge>
                @endif
                @if ($vehicle->status === \App\Enums\VehicleStatus::Reserved)
                    <x-badge tone="dark">Réservé</x-badge>
                @endif
                @if ($vehicle->status === \App\Enums\VehicleStatus::Sold)
                    <x-badge>Vendu</x-badge>
                @endif
            </div>
        </div>
        <div class="space-y-3 p-5">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.16em] text-slate/60">{{ $vehicle->brand?->name }} · {{ $vehicle->year }}</p>
                <h3 class="mt-1 text-lg font-bold text-ink">{{ $vehicle->model }}@if($vehicle->version) <span class="font-medium text-slate/70">{{ $vehicle->version }}</span>@endif</h3>
            </div>
            <div>
                <p class="text-xl font-extrabold text-ink">{{ \App\Support\PriceFormatter::fcfa($vehicle->displayPriceFcfa()) }}</p>
                @if ($vehicle->hasActivePromo())
                    <p class="text-sm text-slate/55 line-through">{{ \App\Support\PriceFormatter::fcfa($vehicle->price_fcfa) }}</p>
                @endif
            </div>
            <dl class="grid grid-cols-2 gap-2 text-sm text-slate/80">
                <div>{{ number_format($vehicle->mileage_km, 0, ',', ' ') }} km</div>
                <div>{{ $vehicle->fuel->label() }}</div>
                <div>{{ $vehicle->transmission->label() }}</div>
                <div>{{ $vehicle->status->label() }}</div>
            </dl>
            @if ($vehicle->location)
                <p class="text-sm text-slate/70">{{ $vehicle->location }}</p>
            @endif
        </div>
    </a>
</article>
