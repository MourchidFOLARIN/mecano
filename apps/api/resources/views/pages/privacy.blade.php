@php
    $company = $profile['company_name'] ?? 'Plateforme véhicules';
    $title = 'Politique de confidentialité | '.$company;
    $metaDescription = 'Politique de confidentialité et gestion des données personnelles de '.$company.'.';
    $canonical = route('pages.privacy');
@endphp

@extends('layouts.app')

@section('content')
    <div class="container-page py-12">
        <x-breadcrumb :items="[['label' => 'Accueil', 'href' => route('home')], ['label' => 'Confidentialité']]" />
        <x-section-header title="Politique de confidentialité" />

        @if ($profile['legal_privacy'])
            <div class="surface p-8 text-sm leading-7 whitespace-pre-line">{{ $profile['legal_privacy'] }}</div>
        @else
            <x-alert tone="warning" class="mb-6">Texte de confidentialité provisoire, à personnaliser depuis les réglages.</x-alert>
            <div class="surface space-y-4 p-8 text-sm leading-7">
                <p>Cette page expliquera quelles données sont collectées lors d'une prise de contact et comment elles sont conservées.</p>
                <p>Aucun formulaire public n'enregistre encore de données personnelles dans cette phase. Les clics WhatsApp, s'ils sont activés plus tard, ne devront pas stocker le contenu des messages.</p>
            </div>
        @endif
    </div>
@endsection
