@props(['vehicle'])

@php
    $image = $vehicle->mainImage?->publicUrl() ?? asset('images/vehicle-placeholder.jpg');
    $price = \App\Support\PriceFormatter::fcfa($vehicle->displayPriceFcfa());
@endphp

<article class="surface overflow-hidden transition hover:-translate-y-0.5 hover:shadow-sm">
    <a href="{{ route('vehicles.show', $vehicle->slug) }}" class="block">
        <div class="relative aspect-[4/3] bg-mist">
            <img src="{{ $image }}" alt="{{ $vehicle->brand?->name }} {{ $vehicle->model }}" class="h-full w-full object-cover" width="640" height="480" loading="lazy">
            <div class="absolute left-3 top-3 flex gap-2">
                @if ($vehicle->is_featured)
                    <x-badge tone="accent">À la une</x-badge>
                @endif
                @if ($vehicle->status === \App\Enums\VehicleStatus::Reserved)
                    <x-badge tone="dark">Réservé</x-badge>
                @endif
                @if ($vehicle->promo_price_fcfa)
                    <x-badge tone="accent">Promotion</x-badge>
                @endif
            </div>
        </div>
        <div class="space-y-3 p-5">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.16em] text-slate/60">{{ $vehicle->brand?->name }}</p>
                <h3 class="mt-1 text-lg font-bold text-ink">{{ $vehicle->model }}</h3>
            </div>
            <p class="text-xl font-extrabold text-ink">{{ $price }}</p>
            <dl class="grid grid-cols-2 gap-2 text-sm text-slate/80">
                <div>{{ $vehicle->year }}</div>
                <div>{{ number_format($vehicle->mileage_km, 0, ',', ' ') }} km</div>
                <div>{{ $vehicle->fuel->label() }}</div>
                <div>{{ $vehicle->transmission->label() }}</div>
            </dl>
            @if ($vehicle->location)
                <p class="text-sm text-slate/70">{{ $vehicle->location }}</p>
            @endif
        </div>
    </a>
</article>
