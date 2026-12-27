<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @php
        $profile = $profile ?? \App\Support\SiteProfile::current();
        $siteName = $profile['company_name'] ?? 'Plateforme véhicules';
        $pageTitle = $title ?? $siteName;
        $pageDescription = $metaDescription ?? ($profile['hero_subtitle'] ?? 'Catalogue de véhicules disponibles à la vente.');
        $pageCanonical = $canonical ?? url()->current();
        $pageRobots = $metaRobots ?? 'index, follow';
        $pageOgType = $ogType ?? 'website';
        $pageOgImage = $ogImage ?? asset($profile['hero_image_path'] ?? 'images/hero-placeholder.jpg');
    @endphp
    <title>{{ $pageTitle }}</title>
    <meta name="description" content="{{ $pageDescription }}">
    <meta name="robots" content="{{ $pageRobots }}">
    <link rel="canonical" href="{{ $pageCanonical }}">
    <meta property="og:type" content="{{ $pageOgType }}">
    <meta property="og:locale" content="fr_FR">
    <meta property="og:site_name" content="{{ $siteName }}">
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:description" content="{{ $pageDescription }}">
    <meta property="og:url" content="{{ $pageCanonical }}">
    <meta property="og:image" content="{{ $pageOgImage }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $pageTitle }}">
    <meta name="twitter:description" content="{{ $pageDescription }}">
    <meta name="twitter:image" content="{{ $pageOgImage }}">
    @stack('meta')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-mist text-slate antialiased">
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-full focus:bg-accent focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-ink">
        Aller au contenu principal
    </a>
    <x-header :profile="$profile" />
    <main id="main-content" tabindex="-1">
        @yield('content')
    </main>
    <x-footer :profile="$profile" />
    @stack('scripts')
    @livewireScripts
</body>
</html>
