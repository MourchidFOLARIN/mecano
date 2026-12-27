<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Réinitialiser le mot de passe</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="grid min-h-screen place-items-center bg-ink px-4">
    <main class="w-full max-w-md rounded-[1.5rem] bg-paper p-8">
        <h1 class="text-2xl font-extrabold text-ink">Nouveau mot de passe</h1>
        <form method="POST" action="{{ route('admin.password.update') }}" class="mt-6 space-y-4">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <x-input label="E-mail" name="email" type="email" :value="old('email', $email)" required />
            <x-input label="Mot de passe" name="password" type="password" required />
            <x-input label="Confirmation" name="password_confirmation" type="password" required />
            @error('email') <p class="text-sm text-red-700">{{ $message }}</p> @enderror
            @error('password') <p class="text-sm text-red-700">{{ $message }}</p> @enderror
            <x-button type="submit" class="w-full">Enregistrer</x-button>
        </form>
    </main>
</body>
</html>
