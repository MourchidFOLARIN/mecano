@php
    $company = $profile['company_name'] ?? 'Plateforme véhicules';
    $title = 'À propos | '.$company;
    $metaDescription = 'Présentation de l\'activité et des engagements de '.$company.'.';
    $canonical = route('pages.about');
@endphp

@extends('layouts.app')

@section('content')
    <div class="container-page py-12">
        <x-breadcrumb :items="[['label' => 'Accueil', 'href' => route('home')], ['label' => 'À propos']]" />
        <x-section-header title="À propos" description="Cette page présente l'activité. Le texte définitif se configure dans les réglages." />

        @if ($profile['about_content'])
            <div class="surface p-8 text-sm leading-7 whitespace-pre-line">{{ $profile['about_content'] }}</div>
        @else
            <x-alert tone="warning" class="mb-6">Texte provisoire, à remplacer depuis les réglages. Aucune information commerciale réelle n'est publiée ici.</x-alert>
            <div class="surface space-y-4 p-8 text-sm leading-7">
                <p>Cette plateforme sert à présenter des véhicules à la vente. Le nom de l'entreprise, l'historique et les engagements seront ajoutés lorsque le propriétaire les aura fournis.</p>
                <p>Tant que ces informations ne sont pas renseignées, la page reste volontairement générale.</p>
            </div>
        @endif
    </div>
@endsection
