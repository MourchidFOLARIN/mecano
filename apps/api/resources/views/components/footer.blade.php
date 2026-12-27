@props(['profile'])

@php
    $name = $profile['company_name'] ?? 'Plateforme véhicules';
@endphp

<footer class="mt-20 bg-ink text-paper">
    <div class="container-page grid gap-10 py-14 md:grid-cols-4">
        <div class="md:col-span-2">
            <p class="text-lg font-bold">{{ $name }}</p>
            <p class="mt-3 max-w-md text-sm leading-6 text-white/70">
                Vitrine de véhicules. Les coordonnées affichées ici proviennent uniquement des réglages du site.
            </p>
        </div>
        <div>
            <p class="text-sm font-semibold">Coordonnées</p>
            <ul class="mt-3 space-y-2 text-sm text-white/75">
                <li>{{ $profile['address'] ?: 'Adresse à renseigner' }}</li>
                <li>{{ $profile['city'] ?: 'Ville à renseigner' }}</li>
                <li>{{ $profile['phone'] ?: 'Téléphone à renseigner' }}</li>
                <li>{{ $profile['email'] ?: 'E-mail à renseigner' }}</li>
                <li>{{ $profile['whatsapp_number'] ?: 'WhatsApp à renseigner' }}</li>
            </ul>
        </div>
        <div>
            <p class="text-sm font-semibold">Horaires</p>
            @if ($profile['opening_hours'])
                <ul class="mt-3 space-y-2 text-sm text-white/75">
                    @foreach ($profile['opening_hours'] as $day => $hours)
                        <li>{{ $day }} : {{ $hours }}</li>
                    @endforeach
                </ul>
            @else
                <p class="mt-3 text-sm text-white/75">Horaires à renseigner.</p>
            @endif

            @if ($profile['social_links'] !== [])
                <p class="mt-5 text-sm font-semibold">Réseaux</p>
                <ul class="mt-3 space-y-2 text-sm">
                    @foreach ($profile['social_links'] as $label => $url)
                        <li><a href="{{ $url }}" class="text-white/75 hover:text-accent" rel="noopener noreferrer">{{ $label }}</a></li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
    <div class="border-t border-white/10">
        <div class="container-page flex flex-col gap-3 py-5 text-sm text-white/60 md:flex-row md:items-center md:justify-between">
            <p>© {{ date('Y') }} {{ $name }}</p>
            <div class="flex gap-4">
                <a href="{{ route('pages.terms') }}" class="hover:text-paper">CGU</a>
                <a href="{{ route('pages.privacy') }}" class="hover:text-paper">Confidentialité</a>
            </div>
        </div>
    </div>
</footer>
