@extends('layouts.admin')

@section('content')
    <h1 class="text-2xl font-extrabold text-ink">Demandes</h1>
    @if ($leads->isEmpty())
        <x-empty-state class="mt-6" title="Aucune demande" description="Les demandes envoyées depuis les fiches apparaîtront ici." />
    @else
        <div class="surface mt-6 overflow-x-auto">
            <table class="min-w-full text-left text-sm">
                <thead class="border-b border-line text-slate/60">
                    <tr><th class="px-4 py-3">Nom</th><th class="px-4 py-3">Téléphone</th><th class="px-4 py-3">Véhicule</th><th class="px-4 py-3">Statut</th></tr>
                </thead>
                <tbody>
                    @foreach ($leads as $lead)
                        <tr class="border-b border-line">
                            <td class="px-4 py-3">{{ $lead->name }}</td>
                            <td class="px-4 py-3">{{ $lead->phone }}</td>
                            <td class="px-4 py-3">{{ $lead->vehicle?->model ?? '—' }}</td>
                            <td class="px-4 py-3">{{ $lead->status->value }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $leads->links() }}</div>
    @endif
@endsection
