@props(['profile'])

@php
    $name = $profile['company_name'] ?? 'Plateforme véhicules';
@endphp

<header class="sticky top-0 z-40 border-b border-white/10 bg-ink text-paper">
    <div class="container-page flex items-center justify-between gap-4 py-4">
        <a href="{{ route('home') }}" class="flex items-center gap-3">
            @if ($profile['logo_path'])
                <img src="{{ asset($profile['logo_path']) }}" alt="{{ $name }}" class="h-9 w-auto" width="120" height="36">
            @else
                <span class="grid h-9 w-9 place-items-center rounded-full bg-accent text-sm font-extrabold text-ink">{{ mb_substr($name, 0, 1) }}</span>
            @endif
            <span class="text-sm font-bold tracking-wide">{{ $name }}</span>
        </a>

        <nav class="hidden items-center gap-6 text-sm font-medium md:flex" aria-label="Navigation principale">
            <a href="{{ route('home') }}" class="hover:text-accent {{ request()->routeIs('home') ? 'text-accent' : '' }}" @if(request()->routeIs('home')) aria-current="page" @endif>Accueil</a>
            <a href="{{ route('catalog.index') }}" class="hover:text-accent {{ request()->routeIs('catalog.*', 'vehicles.*') ? 'text-accent' : '' }}" @if(request()->routeIs('catalog.*')) aria-current="page" @endif>Véhicules</a>
            <a href="{{ route('pages.about') }}" class="hover:text-accent {{ request()->routeIs('pages.about') ? 'text-accent' : '' }}" @if(request()->routeIs('pages.about')) aria-current="page" @endif>À propos</a>
            <a href="{{ route('pages.contact') }}" class="hover:text-accent {{ request()->routeIs('pages.contact') ? 'text-accent' : '' }}" @if(request()->routeIs('pages.contact')) aria-current="page" @endif>Contact</a>
        </nav>

        <div class="hidden md:block">
            @if ($profile['whatsapp_url'])
                <x-button :href="$profile['whatsapp_url']">WhatsApp</x-button>
            @else
                <x-button :href="route('pages.contact')" variant="secondary">Contact</x-button>
            @endif
        </div>

        <button type="button" class="rounded-full border border-white/20 px-3 py-2 text-sm md:hidden" data-menu-toggle aria-expanded="false" aria-controls="mobile-menu">
            Menu
        </button>
    </div>

    <div id="mobile-menu" class="hidden border-t border-white/10 md:hidden" data-menu-panel>
        <nav class="container-page flex flex-col gap-3 py-4 text-sm" aria-label="Navigation mobile">
            <a href="{{ route('home') }}">Accueil</a>
            <a href="{{ route('catalog.index') }}">Véhicules</a>
            <a href="{{ route('pages.about') }}">À propos</a>
            <a href="{{ route('pages.contact') }}">Contact</a>
            @if ($profile['whatsapp_url'])
                <x-button :href="$profile['whatsapp_url']" class="w-fit">WhatsApp</x-button>
            @endif
        </nav>
    </div>
</header>
