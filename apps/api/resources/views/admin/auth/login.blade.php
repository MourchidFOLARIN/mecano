<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Connexion administration</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="grid min-h-screen place-items-center bg-ink px-4 text-paper">
    <main class="w-full max-w-md rounded-[1.5rem] bg-paper p-8 text-slate">
        <p class="text-xs font-semibold uppercase tracking-[0.18em] text-accent">Administration</p>
        <h1 class="mt-2 text-2xl font-extrabold text-ink">Connexion</h1>
        <p class="mt-2 text-sm">Accès réservé à l'équipe.</p>

        @if (session('status'))
            <x-alert tone="success" class="mt-4">{{ session('status') }}</x-alert>
        @endif

        <form method="POST" action="{{ route('admin.login.store') }}" class="mt-6 space-y-4" data-loading-form>
            @csrf
            <x-input label="E-mail" name="email" type="email" :value="old('email')" required autocomplete="username" />
            <x-input label="Mot de passe" name="password" type="password" required autocomplete="current-password" />
            @error('email') <p class="text-sm text-red-700">{{ $message }}</p> @enderror
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="remember" value="1" class="rounded border-line">
                Se souvenir de moi
            </label>
            <x-button type="submit" class="w-full" data-loading-label="Connexion…">Se connecter</x-button>
        </form>
        <p class="mt-4 text-sm"><a href="{{ route('admin.password.request') }}" class="font-semibold text-ink">Mot de passe oublié</a></p>
    </main>
</body>
</html>
