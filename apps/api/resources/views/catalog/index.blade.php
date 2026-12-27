@php
    $company = $profile['company_name'] ?? 'Plateforme véhicules';
    $title = 'Catalogue de véhicules | '.$company;
    $metaDescription = 'Consultez les véhicules disponibles, filtrez par marque, prix, année ou carburant et contactez l\'équipe.';
    $canonical = route('catalog.index');
@endphp

@extends('layouts.app')

@section('content')
    <div class="container-page py-12">
        <x-breadcrumb :items="[['label' => 'Accueil', 'href' => route('home')], ['label' => 'Véhicules']]" />
        <x-section-header title="Catalogue" description="Recherchez un véhicule et affinez les résultats. Les liens conservent les filtres." />
        <livewire:catalog />
    </div>
@endsection
