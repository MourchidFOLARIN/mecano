@extends('layouts.admin')

@section('content')
    <h1 class="text-2xl font-extrabold text-ink">Paramètres</h1>
    <form method="POST" action="{{ route('admin.settings.update') }}" class="surface mt-6 grid max-w-3xl gap-4 p-6 md:grid-cols-2" data-loading-form>
        @csrf
        @method('PUT')
        <x-input label="Nom de l'entreprise" name="company_name" :value="old('company_name', $settings['company_name'])" />
        <x-input label="WhatsApp" name="whatsapp_number" :value="old('whatsapp_number', $settings['whatsapp_number'])" />
        <x-input label="E-mail de notification des demandes" name="lead_notify_email" type="email" :value="old('lead_notify_email', $settings['lead_notify_email'])" />
        <label class="block md:col-span-2">
            <span class="mb-1.5 block text-sm font-medium text-ink">Message WhatsApp prérempli</span>
            <textarea name="whatsapp_message" rows="4" class="w-full rounded-xl border border-line px-3.5 py-2.5 text-sm">{{ old('whatsapp_message', $settings['whatsapp_message']) }}</textarea>
            <span class="mt-1 block text-xs text-slate/60">Variables : {marque}, {modèle}, {année}, {prix}, {reference}. Le prix utilise la promotion active.</span>
        </label>
        @if (! filled($settings['whatsapp_number']))
            <div class="md:col-span-2"><x-alert tone="warning">Aucun numéro WhatsApp n'est configuré. Les boutons WhatsApp restent masqués sur le site public.</x-alert></div>
        @endif
        <x-input label="Téléphone" name="phone" :value="old('phone', $settings['phone'])" />
        <x-input label="E-mail" name="email" type="email" :value="old('email', $settings['email'])" />
        <x-input label="Adresse" name="address" :value="old('address', $settings['address'])" />
        <x-input label="Ville" name="city" :value="old('city', $settings['city'])" />
        <x-input label="Titre du hero" name="hero_title" :value="old('hero_title', $settings['hero_title'])" />
        <x-input label="Sous-titre du hero" name="hero_subtitle" :value="old('hero_subtitle', $settings['hero_subtitle'])" />
        <x-input label="Texte du bouton" name="hero_cta_label" :value="old('hero_cta_label', $settings['hero_cta_label'])" />
        <label class="flex items-center gap-2 text-sm md:col-span-2">
            <input type="hidden" name="show_sold_vehicles" value="0">
            <input type="checkbox" name="show_sold_vehicles" value="1" @checked(old('show_sold_vehicles', $settings['show_sold_vehicles']))>
            Afficher les véhicules vendus dans le catalogue par défaut
        </label>
        <div class="md:col-span-2">
            <x-button type="submit" data-loading-label="Enregistrement…">Enregistrer</x-button>
        </div>
    </form>
@endsection
