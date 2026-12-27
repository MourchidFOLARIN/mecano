@php
    $title = 'Page introuvable (404)';
    $metaDescription = 'Cette adresse ne correspond à aucune page du site.';
    $metaRobots = 'noindex, nofollow';
@endphp

@extends('layouts.app')

@section('content')
    <div class="container-page py-20">
        <x-empty-state title="Page introuvable" description="Cette adresse ne correspond à aucune page du site ou l'annonce n'est plus disponible.">
            <div class="flex flex-wrap justify-center gap-3">
                <x-button :href="route('home')">Retour à l'accueil</x-button>
                <x-button :href="route('catalog.index')" variant="secondary">Voir les véhicules</x-button>
            </div>
        </x-empty-state>
    </div>
@endsection
