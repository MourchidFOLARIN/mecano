@extends('layouts.app')

@php
    $heroTitle = $profile['hero_title'];
    $heroSubtitle = $profile['hero_subtitle'];
    $heroCta = $profile['hero_cta_label'];
    $heroImage = asset($profile['hero_image_path']);
    $title = ($profile['company_name'] ?? 'Plateforme véhicules').' — Catalogue de véhicules';
    $metaDescription = $heroSubtitle;
    $canonical = route('home');
    $ogImage = $heroImage;
    $orgJsonLd = \App\Support\JsonLd::organization($profile);
@endphp

@if ($orgJsonLd !== null)
    @push('meta')
        <script type="application/ld+json">{!! \App\Support\JsonLd::encode($orgJsonLd) !!}<\/script>
    @endpush
@endif

@section('content')
    <section class="bg-ink text-paper">
        <div class="container-page grid items-center gap-10 py-12 lg:grid-cols-2 lg:py-16">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-accent">Catalogue véhicules</p>
                <h1 class="mt-4 text-4xl font-extrabold tracking-tight md:text-5xl">{{ $heroTitle }}</h1>
                <p class="mt-5 max-w-xl text-base leading-7 text-white/75">{{ $heroSubtitle }}</p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <x-button :href="route('catalog.index')">{{ $heroCta }}</x-button>
                    @if ($profile['whatsapp_url'])
                        <x-button :href="$profile['whatsapp_url']" variant="ghost">Écrire sur WhatsApp</x-button>
                    @endif
                </div>
            </div>
            <figure class="overflow-hidden rounded-[1.5rem] border border-white/10">
                <img src="{{ $heroImage }}" alt="" class="aspect-[16/10] w-full object-cover" width="1280" height="720" loading="eager" decoding="async" fetchpriority="high">
            </figure>
        </div>
    </section>

    <section class="container-page -mt-8 relative z-10">
        <form method="GET" action="{{ route('catalog.index') }}" class="surface grid gap-4 p-5 md:grid-cols-4 md:items-end">
            <x-input label="Recherche" name="q" placeholder="Marque, modèle, version ou référence" />
            <x-select label="Marque" name="marque">
                <option value="">Toutes les marques</option>
                @foreach ($brands as $brand)
                    <option value="{{ $brand->slug }}">{{ $brand->name }}</option>
                @endforeach
            </x-select>
            <x-input label="Prix maximum (FCFA)" name="prix_max" type="number" min="0" placeholder="Ex. 10000000" />
            <x-button type="submit" class="w-full">Rechercher</x-button>
        </form>
    </section>

    <section class="container-page py-16">
        <x-section-header eyebrow="Sélection" title="Véhicules à la une" description="Annonces mises en avant, uniquement si elles sont publiées." />
        @if ($featuredVehicles->isEmpty())
            <x-empty-state title="Aucun véhicule à la une" description="Les annonces mises en avant apparaîtront ici dès qu'elles seront publiées.">
                <x-button :href="route('catalog.index')" variant="dark">Ouvrir le catalogue</x-button>
            </x-empty-state>
        @else
            <div class="grid gap-6 md:grid-cols-2 xl:grid-cols-3">
                @foreach ($featuredVehicles as $vehicle)
                    <x-vehicle-card :vehicle="$vehicle" />
                @endforeach
            </div>
        @endif
    </section>

    <section class="bg-paper py-16">
        <div class="container-page">
            <x-section-header eyebrow="Nouveautés" title="Véhicules récents" description="Les dernières annonces publiées, de la plus récente à la plus ancienne." />
            @if ($recentVehicles->isEmpty())
                <x-empty-state title="Aucun véhicule publié" description="Le catalogue est vide pour le moment. Revenez lorsque des annonces auront été ajoutées." />
            @else
                <div class="grid gap-6 md:grid-cols-2 xl:grid-cols-3">
                    @foreach ($recentVehicles as $vehicle)
                        <x-vehicle-card :vehicle="$vehicle" />
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    <section class="container-page py-16">
        <x-section-header eyebrow="Pourquoi cette vitrine" title="Une lecture claire avant le contact" />
        <div class="grid gap-5 md:grid-cols-3">
            <article class="surface p-6">
                <h3 class="text-lg font-bold text-ink">Fiches structurées</h3>
                <p class="mt-2 text-sm leading-6">Prix en FCFA, kilométrage, année, carburant et transmission sont affichés sans surcharge.</p>
            </article>
            <article class="surface p-6">
                <h3 class="text-lg font-bold text-ink">Photos en premier</h3>
                <p class="mt-2 text-sm leading-6">Chaque carte met la photo principale au centre. La fiche présente ensuite la galerie complète.</p>
            </article>
            <article class="surface p-6">
                <h3 class="text-lg font-bold text-ink">Contact direct</h3>
                <p class="mt-2 text-sm leading-6">Le bouton WhatsApp n'apparaît que si un numéro est configuré dans les réglages.</p>
            </article>
        </div>
    </section>

    <section class="bg-ink py-16 text-paper">
        <div class="container-page">
            <div class="mb-8 max-w-2xl">
                <p class="mb-2 text-xs font-semibold uppercase tracking-[0.18em] text-accent">Parcours</p>
                <h2 class="text-3xl font-bold tracking-tight text-paper">Comment acheter</h2>
                <p class="mt-3 text-base leading-7 text-white/70">Un déroulé simple, sans engagement automatique.</p>
            </div>
            <ol class="grid gap-5 md:grid-cols-3">
                <li class="rounded-2xl border border-white/10 p-6">
                    <p class="text-accent">01</p>
                    <h3 class="mt-2 text-lg font-bold">Choisir une annonce</h3>
                    <p class="mt-2 text-sm leading-6 text-white/70">Utilisez la recherche ou le catalogue pour repérer un véhicule.</p>
                </li>
                <li class="rounded-2xl border border-white/10 p-6">
                    <p class="text-accent">02</p>
                    <h3 class="mt-2 text-lg font-bold">Vérifier les informations</h3>
                    <p class="mt-2 text-sm leading-6 text-white/70">Consultez la fiche : référence, prix et caractéristiques principales.</p>
                </li>
                <li class="rounded-2xl border border-white/10 p-6">
                    <p class="text-accent">03</p>
                    <h3 class="mt-2 text-lg font-bold">Prendre contact</h3>
                    <p class="mt-2 text-sm leading-6 text-white/70">Écrivez via WhatsApp ou la page contact lorsque les coordonnées sont disponibles.</p>
                </li>
            </ol>
        </div>
    </section>

    <section class="container-page py-16">
        <div class="surface flex flex-col gap-6 p-8 md:flex-row md:items-center md:justify-between">
            <div>
                <h2 class="text-2xl font-bold text-ink">Une question sur un véhicule ?</h2>
                <p class="mt-2 max-w-xl text-sm leading-6">
                    @if ($profile['whatsapp_url'])
                        Le numéro WhatsApp configuré permet d'ouvrir une conversation préremplie.
                    @else
                        Aucun numéro WhatsApp n'est encore configuré. Utilisez la page contact en attendant.
                    @endif
                </p>
            </div>
            @if ($profile['whatsapp_url'])
                <x-button :href="$profile['whatsapp_url']">Contacter sur WhatsApp</x-button>
            @else
                <x-button :href="route('pages.contact')" variant="dark">Voir la page contact</x-button>
            @endif
        </div>
    </section>
@endsection
