@extends('layouts.admin')

@section('content')
    <h1 class="text-2xl font-extrabold text-ink">Journal d'activité</h1>
    @if ($logs->isEmpty())
        <x-empty-state class="mt-6" title="Aucune entrée" description="Les connexions et actions d'administration seront listées ici." />
    @else
        <div class="surface mt-6 overflow-x-auto">
            <table class="min-w-full text-left text-sm">
                <thead class="border-b border-line text-slate/60">
                    <tr><th class="px-4 py-3">Action</th><th class="px-4 py-3">Utilisateur</th><th class="px-4 py-3">Date</th></tr>
                </thead>
                <tbody>
                    @foreach ($logs as $log)
                        <tr class="border-b border-line">
                            <td class="px-4 py-3">{{ $log->action }}</td>
                            <td class="px-4 py-3">{{ $log->user?->name ?? 'Système' }}</td>
                            <td class="px-4 py-3">{{ $log->created_at?->format('d/m/Y H:i') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $logs->links() }}</div>
    @endif
@endsection
