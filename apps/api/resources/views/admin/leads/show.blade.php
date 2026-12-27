@extends('layouts.admin')

@section('content')
    <h1 class="text-2xl font-extrabold text-ink">Demande de {{ $lead->name }}</h1>
    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <section class="surface space-y-3 p-6 text-sm">
            <p><span class="font-semibold text-ink">Téléphone :</span> {{ $lead->phone }}</p>
            <p><span class="font-semibold text-ink">E-mail :</span> {{ $lead->email ?: 'Non renseigné' }}</p>
            <p><span class="font-semibold text-ink">Source :</span> {{ $lead->source->label() }}</p>
            <p><span class="font-semibold text-ink">Véhicule :</span> {{ $lead->vehicle?->reference ?? 'Contact général' }}</p>
            <p class="whitespace-pre-line">{{ $lead->message ?: 'Aucun message.' }}</p>
        </section>
        <form method="POST" action="{{ route('admin.leads.update', $lead) }}" class="surface space-y-4 p-6">
            @csrf
            @method('PUT')
            <x-select label="Statut" name="status">
                @foreach ($statuses as $status)
                    <option value="{{ $status->value }}" @selected($lead->status === $status)>{{ $status->label() }}</option>
                @endforeach
            </x-select>
            <label class="block">
                <span class="mb-1.5 block text-sm font-medium text-ink">Notes internes</span>
                <textarea name="internal_notes" rows="5" class="w-full rounded-xl border border-line px-3.5 py-2.5 text-sm">{{ old('internal_notes', $lead->internal_notes) }}</textarea>
            </label>
            <x-button type="submit">Enregistrer</x-button>
        </form>
    </div>
@endsection
