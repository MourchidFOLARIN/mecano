@php
    $company = $profile['company_name'] ?? 'Plateforme véhicules';
    $title = 'Contact | '.$company;
    $metaDescription = 'Coordonnées, horaires et formulaire de demande pour contacter '.$company.'.';
    $canonical = route('pages.contact');
@endphp

@extends('layouts.app')

@section('content')
    <div class="container-page py-12">
        <x-breadcrumb :items="[['label' => 'Accueil', 'href' => route('home')], ['label' => 'Contact']]" />
        <x-section-header title="Contact" description="Les coordonnées ci-dessous viennent uniquement des réglages du site." />

        <div class="grid gap-6 lg:grid-cols-2">
            <div class="surface p-8">
                <h2 class="text-lg font-bold text-ink">Coordonnées</h2>
                <dl class="mt-5 space-y-4 text-sm">
                    <div>
                        <dt class="font-semibold text-ink">Adresse</dt>
                        <dd class="mt-1">{{ $profile['address'] ?: 'Adresse à renseigner' }}@if($profile['city']), {{ $profile['city'] }}@endif</dd>
                    </div>
                    <div>
                        <dt class="font-semibold text-ink">Téléphone</dt>
                        <dd class="mt-1">{{ $profile['phone'] ?: 'Téléphone à renseigner' }}</dd>
                    </div>
                    <div>
                        <dt class="font-semibold text-ink">E-mail</dt>
                        <dd class="mt-1">{{ $profile['email'] ?: 'E-mail à renseigner' }}</dd>
                    </div>
                    <div>
                        <dt class="font-semibold text-ink">WhatsApp</dt>
                        <dd class="mt-1">{{ $profile['whatsapp_number'] ?: 'Numéro WhatsApp à renseigner' }}</dd>
                    </div>
                </dl>
                <div class="mt-6">
                    @if ($profile['whatsapp_url'])
                        <x-button :href="$profile['whatsapp_url']">Écrire sur WhatsApp</x-button>
                    @else
                        <x-alert>Le bouton WhatsApp apparaîtra dès qu'un numéro sera enregistré dans les réglages.</x-alert>
                    @endif
                </div>
            </div>
            <div class="surface p-8">
                <h2 class="text-lg font-bold text-ink">Horaires</h2>
                @if ($profile['opening_hours'])
                    <ul class="mt-5 space-y-2 text-sm">
                        @foreach ($profile['opening_hours'] as $day => $hours)
                            <li class="flex flex-col gap-1 border-b border-line py-2 sm:flex-row sm:justify-between sm:gap-4">
                                <span>{{ $day }}</span>
                                <span class="font-medium text-ink">{{ $hours }}</span>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <x-empty-state class="mt-5" title="Horaires non renseignés" description="Les horaires d'ouverture seront affichés ici après configuration." />
                @endif
            </div>
        </div>

        <div class="mt-8">
            <livewire:contact-inquiry />
        </div>
    </div>
@endsection
