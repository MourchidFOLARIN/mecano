@extends('layouts.admin')

@section('content')
    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <h1 class="text-2xl font-extrabold text-ink">Utilisateurs</h1>
        <x-button :href="route('admin.users.create')">Créer un utilisateur</x-button>
    </div>

    @if ($users->isEmpty())
        <x-empty-state title="Aucun utilisateur" description="Créez un compte administrateur pour donner accès au back-office." />
    @else
        <div class="grid gap-4 md:hidden">
            @foreach ($users as $user)
                <article class="surface p-4">
                    <p class="font-semibold text-ink">{{ $user->name }}</p>
                    <p class="mt-1 text-sm">{{ $user->email }}</p>
                    <p class="mt-2 text-sm">{{ $user->role->label() }} · {{ $user->is_active ? 'Actif' : 'Désactivé' }}</p>
                    <div class="mt-3 flex gap-3 text-sm">
                        <a href="{{ route('admin.users.edit', $user) }}" class="font-semibold text-ink">Modifier</a>
                        @if ($user->is_active)
                            <form method="POST" action="{{ route('admin.users.deactivate', $user) }}" data-confirm="Désactiver cet utilisateur ?">
                                @csrf
                                <button type="submit" class="font-semibold text-ink">Désactiver</button>
                            </form>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>

        <div class="surface hidden overflow-x-auto md:block">
            <table class="min-w-full text-left text-sm">
                <thead class="border-b border-line text-slate/60">
                    <tr>
                        <th class="px-4 py-3">Nom</th>
                        <th class="px-4 py-3">E-mail</th>
                        <th class="px-4 py-3">Rôle</th>
                        <th class="px-4 py-3">Statut</th>
                        <th class="px-4 py-3">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($users as $user)
                        <tr class="border-b border-line">
                            <td class="px-4 py-3 font-semibold text-ink">{{ $user->name }}</td>
                            <td class="px-4 py-3">{{ $user->email }}</td>
                            <td class="px-4 py-3">{{ $user->role->label() }}</td>
                            <td class="px-4 py-3">{{ $user->is_active ? 'Actif' : 'Désactivé' }}</td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap gap-2">
                                    <a href="{{ route('admin.users.edit', $user) }}" class="font-semibold text-ink">Modifier</a>
                                    @if ($user->is_active)
                                        <form method="POST" action="{{ route('admin.users.deactivate', $user) }}" data-confirm="Désactiver cet utilisateur ?">
                                            @csrf
                                            <button type="submit" class="font-semibold text-ink">Désactiver</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $users->links() }}</div>
    @endif
@endsection
