<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @php
        $profile = $profile ?? \App\Support\SiteProfile::current();
    @endphp
    <title>{{ $title ?? ($profile['company_name'] ?? 'Plateforme véhicules') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-mist text-slate antialiased">
    <x-header :profile="$profile" />
    <main>
        @yield('content')
    </main>
    <x-footer :profile="$profile" />
    @livewireScripts
</body>
</html>
