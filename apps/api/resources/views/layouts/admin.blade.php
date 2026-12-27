<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Administration' }}</title>
    <meta name="robots" content="noindex, nofollow">
    @vite(['resources/css/app.css', 'resources/js/app.js', 'resources/js/admin.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-mist text-slate antialiased">
    <div class="flex min-h-screen">
        <aside data-admin-sidebar class="fixed inset-y-0 left-0 z-40 w-64 -translate-x-full bg-ink text-paper transition md:static md:translate-x-0">
            <div class="flex items-center justify-between px-5 py-5">
                <a href="{{ route('admin.dashboard') }}" class="text-sm font-bold">Back-office</a>
                <button type="button" class="md:hidden" data-admin-close aria-label="Fermer le menu">Fermer</button>
            </div>
            <nav class="space-y-1 px-3 text-sm" aria-label="Administration">
                @php
                    $links = [
                        ['admin.dashboard', 'Tableau de bord'],
                        ['admin.vehicles.index', 'Véhicules'],
                        ['admin.leads.index', 'Demandes'],
                        ['admin.clicks.index', 'Clics WhatsApp'],
                        ['admin.activity.index', 'Journal d\'activité'],
                    ];
                    if (auth()->user()?->isSuperAdmin()) {
                        $links[] = ['admin.users.index', 'Utilisateurs'];
                        $links[] = ['admin.settings.edit', 'Paramètres'];
                    }
                @endphp
                @foreach ($links as [$route, $label])
                    <a href="{{ route($route) }}" class="block rounded-xl px-3 py-2 {{ request()->routeIs($route) ? 'bg-white/10 text-accent' : 'hover:bg-white/5' }}">{{ $label }}</a>
                @endforeach
            </nav>
        </aside>

        <div class="flex min-w-0 flex-1 flex-col">
            <header class="flex items-center justify-between border-b border-line bg-paper px-4 py-3">
                <button type="button" class="rounded-full border border-line px-3 py-1.5 text-sm md:hidden" data-admin-open>Menu</button>
                <p class="hidden text-sm font-semibold text-ink md:block">{{ $title ?? 'Administration' }}</p>
                <details class="relative">
                    <summary class="cursor-pointer list-none rounded-full border border-line px-3 py-1.5 text-sm font-semibold text-ink">{{ auth()->user()->name }}</summary>
                    <div class="absolute right-0 mt-2 w-48 rounded-2xl border border-line bg-paper p-2 shadow-sm">
                        <p class="px-3 py-2 text-xs text-slate/60">{{ auth()->user()->role->label() }}</p>
                        <form method="POST" action="{{ route('admin.logout') }}">
                            @csrf
                            <button type="submit" class="w-full rounded-xl px-3 py-2 text-left text-sm hover:bg-mist">Se déconnecter</button>
                        </form>
                    </div>
                </details>
            </header>

            <main id="admin-main-content" tabindex="-1" class="flex-1 p-4 md:p-8">
                @if (session('status'))
                    <x-alert tone="success" class="mb-4">{{ session('status') }}</x-alert>
                @endif
                @if (session('temporary_password'))
                    <x-alert tone="warning" class="mb-4">Mot de passe temporaire : {{ session('temporary_password') }}</x-alert>
                @endif
                @yield('content')
            </main>
        </div>
    </div>

    <dialog data-confirm-dialog class="rounded-2xl p-0 backdrop:bg-ink/50">
        <form method="dialog" class="w-[min(92vw,28rem)] p-6">
            <p class="text-base font-semibold text-ink" data-confirm-text>Confirmer cette action ?</p>
            <div class="mt-5 flex justify-end gap-3">
                <button value="cancel" class="rounded-full border border-line px-4 py-2 text-sm">Annuler</button>
                <button value="confirm" class="rounded-full bg-accent px-4 py-2 text-sm font-semibold text-ink">Confirmer</button>
            </div>
        </form>
    </dialog>
    @livewireScripts
</body>
</html>
