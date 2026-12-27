@extends('layouts.admin')

@section('content')
    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <h1 class="text-2xl font-extrabold text-ink">Demandes</h1>
        <x-button :href="route('admin.leads.export', request()->query())" variant="secondary">Exporter en CSV</x-button>
    </div>

    <form method="GET" class="surface mb-6 grid gap-3 p-4 md:grid-cols-4">
        <x-select label="Statut" name="status">
            <option value="">Tous</option>
            @foreach ($statuses as $status)
                <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->label() }}</option>
            @endforeach
        </x-select>
        <x-select label="Véhicule" name="vehicle_id">
            <option value="">Tous</option>
            @foreach ($vehicles as $vehicle)
                <option value="{{ $vehicle->id }}" @selected((string) ($filters['vehicle_id'] ?? '') === (string) $vehicle->id)>{{ $vehicle->reference }} · {{ $vehicle->model }}</option>
            @endforeach
        </x-select>
        <x-input label="Du" name="from" type="date" :value="$filters['from'] ?? ''" />
        <x-input label="Au" name="to" type="date" :value="$filters['to'] ?? ''" />
        <div class="md:col-span-4"><x-button type="submit">Filtrer</x-button></div>
    </form>

    @if ($leads->isEmpty())
        <x-empty-state title="Aucune demande" description="Les demandes envoyées depuis le site apparaîtront ici." />
    @else
        <div class="grid gap-3 md:hidden">
            @foreach ($leads as $lead)
                <article class="surface p-4">
                    <p class="font-semibold text-ink">{{ $lead->name }}</p>
                    <p class="mt-1 text-sm">{{ $lead->vehicle?->model ?? 'Contact général' }} · {{ $lead->status->label() }}</p>
                    <a href="{{ route('admin.leads.show', $lead) }}" class="mt-3 inline-block text-sm font-semibold text-ink">Ouvrir</a>
                </article>
            @endforeach
        </div>
        <div class="surface hidden overflow-x-auto md:block">
            <table class="min-w-full text-left text-sm">
                <thead class="border-b border-line text-slate/60">
                    <tr><th class="px-4 py-3">Date</th><th class="px-4 py-3">Nom</th><th class="px-4 py-3">Véhicule</th><th class="px-4 py-3">Statut</th><th class="px-4 py-3"></th></tr>
                </thead>
                <tbody>
                    @foreach ($leads as $lead)
                        <tr class="border-b border-line">
                            <td class="px-4 py-3">{{ $lead->created_at?->format('d/m/Y H:i') }}</td>
                            <td class="px-4 py-3">{{ $lead->name }}</td>
                            <td class="px-4 py-3">{{ $lead->vehicle?->model ?? 'Contact général' }}</td>
                            <td class="px-4 py-3">{{ $lead->status->label() }}</td>
                            <td class="px-4 py-3"><a href="{{ route('admin.leads.show', $lead) }}" class="font-semibold text-ink">Ouvrir</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $leads->links() }}</div>
    @endif
@endsection
