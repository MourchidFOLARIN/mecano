@php
    $company = $profile['company_name'] ?? 'Plateforme véhicules';
    $title = 'Conditions générales d\'utilisation | '.$company;
    $metaDescription = 'Conditions générales d\'utilisation de la plateforme '.$company.'.';
    $canonical = route('pages.terms');
@endphp

@extends('layouts.app')

@section('content')
    <div class="container-page py-12">
        <x-breadcrumb :items="[['label' => 'Accueil', 'href' => route('home')], ['label' => 'Conditions générales']]" />
        <x-section-header title="Conditions générales d'utilisation" />

        @if ($profile['legal_cgu'])
            <div class="surface p-8 text-sm leading-7 whitespace-pre-line">{{ $profile['legal_cgu'] }}</div>
        @else
            <x-alert tone="warning" class="mb-6">Texte juridique provisoire. Il doit être remplacé par le contenu validé par le propriétaire.</x-alert>
            <div class="surface space-y-4 p-8 text-sm leading-7">
                <p>Ces conditions décriront l'usage du site, la consultation des annonces et les modalités de contact. Elles ne constituent pas encore un texte contractuel définitif.</p>
                <p>Les prix, disponibilités et caractéristiques affichés sur les fiches devront être confirmés lors de l'échange avec l'équipe.</p>
            </div>
        @endif
    </div>
@endsection
