@extends('layouts.admin')

@section('content')
    <h1 class="text-2xl font-extrabold text-ink">{{ $user->exists ? 'Modifier l\'utilisateur' : 'Créer un utilisateur' }}</h1>

    <form method="POST" action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}" class="surface mt-6 max-w-xl space-y-4 p-6" data-loading-form>
        @csrf
        @if ($user->exists)
            @method('PUT')
        @endif
        <x-input label="Nom" name="name" :value="old('name', $user->name)" required />
        <x-input label="E-mail" name="email" type="email" :value="old('email', $user->email)" required />
        @unless ($user->exists)
            <x-input label="Mot de passe" name="password" type="password" required />
            <x-input label="Confirmation" name="password_confirmation" type="password" required />
        @endunless
        <x-select label="Rôle" name="role">
            @foreach (\App\Enums\UserRole::cases() as $role)
                <option value="{{ $role->value }}" @selected(old('role', $user->role?->value) === $role->value)>{{ $role->label() }}</option>
            @endforeach
        </x-select>
        <label class="flex items-center gap-2 text-sm">
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active))>
            Compte actif
        </label>
        @if ($errors->any())
            <x-alert tone="warning">{{ $errors->first() }}</x-alert>
        @endif
        <x-button type="submit" data-loading-label="Enregistrement…">Enregistrer</x-button>
    </form>

    @if ($user->exists)
        <div class="mt-6 flex flex-wrap gap-3">
            <form method="POST" action="{{ route('admin.users.reset', $user) }}">
                @csrf
                <x-button type="submit" variant="secondary">Envoyer un lien de réinitialisation</x-button>
            </form>
            <form method="POST" action="{{ route('admin.users.temporary-password', $user) }}" data-confirm="Générer un mot de passe temporaire ?">
                @csrf
                <x-button type="submit" variant="dark">Définir un mot de passe temporaire</x-button>
            </form>
        </div>
    @endif
@endsection
