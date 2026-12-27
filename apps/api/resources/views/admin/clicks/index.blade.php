@extends('layouts.admin')

@section('content')
    <h1 class="text-2xl font-extrabold text-ink">Clics WhatsApp</h1>
    <p class="mt-2 text-sm">Cette page compte les clics vers WhatsApp. Elle ne récupère pas les conversations.</p>

    <form method="GET" class="surface mt-6 grid gap-3 p-4 md:grid-cols-4">
        <x-select label="Véhicule" name="vehicle_id">
            <option value="">Tous</option>
            @foreach ($vehicles as $vehicle)
                <option value="{{ $vehicle->id }}" @selected((string) ($filters['vehicle_id'] ?? '') === (string) $vehicle->id)>{{ $vehicle->reference }} · {{ $vehicle->model }}</option>
            @endforeach
        </x-select>
        <x-input label="Du" name="from" type="date" :value="$filters['from'] ?? ''" />
        <x-input label="Au" name="to" type="date" :value="$filters['to'] ?? ''" />
        <div class="flex items-end"><x-button type="submit">Filtrer</x-button></div>
    </form>

    @if ($clicks->isEmpty())
        <x-empty-state class="mt-6" title="Aucun clic WhatsApp" description="Les clics suivis depuis les fiches apparaîtront ici." />
    @else
        <div class="surface mt-6 overflow-x-auto">
            <table class="min-w-full text-left text-sm">
                <thead class="border-b border-line text-slate/60">
                    <tr><th class="px-4 py-3">Date</th><th class="px-4 py-3">Véhicule</th><th class="px-4 py-3">Page</th><th class="px-4 py-3">Source</th></tr>
                </thead>
                <tbody>
                    @foreach ($clicks as $click)
                        <tr class="border-b border-line">
                            <td class="px-4 py-3">{{ $click->created_at?->format('d/m/Y H:i') }}</td>
                            <td class="px-4 py-3">{{ $click->vehicle?->brand?->name }} {{ $click->vehicle?->model }}</td>
                            <td class="px-4 py-3">{{ $click->referer_path ?? '—' }}</td>
                            <td class="px-4 py-3">{{ $click->source ?: 'fiche_vehicule' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $clicks->links() }}</div>
    @endif
@endsection
