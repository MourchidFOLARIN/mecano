<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Mot de passe oublié</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="grid min-h-screen place-items-center bg-ink px-4">
    <main class="w-full max-w-md rounded-[1.5rem] bg-paper p-8">
        <h1 class="text-2xl font-extrabold text-ink">Mot de passe oublié</h1>
        @if (session('status'))
            <x-alert tone="success" class="mt-4">{{ session('status') }}</x-alert>
        @endif
        <form method="POST" action="{{ route('admin.password.email') }}" class="mt-6 space-y-4">
            @csrf
            <x-input label="E-mail" name="email" type="email" required />
            @error('email') <p class="text-sm text-red-700">{{ $message }}</p> @enderror
            <x-button type="submit" class="w-full">Envoyer le lien</x-button>
        </form>
        <p class="mt-4 text-sm"><a href="{{ route('admin.login') }}">Retour à la connexion</a></p>
    </main>
</body>
</html>
