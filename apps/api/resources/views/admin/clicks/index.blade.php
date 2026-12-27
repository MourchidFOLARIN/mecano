@extends('layouts.admin')

@section('content')
    <h1 class="text-2xl font-extrabold text-ink">Clics WhatsApp</h1>
    @if ($clicks->isEmpty())
        <x-empty-state class="mt-6" title="Aucun clic" description="Les clics suivis depuis les fiches apparaîtront ici." />
    @else
        <div class="surface mt-6 overflow-x-auto">
            <table class="min-w-full text-left text-sm">
                <thead class="border-b border-line text-slate/60">
                    <tr><th class="px-4 py-3">Véhicule</th><th class="px-4 py-3">Page</th><th class="px-4 py-3">Date</th></tr>
                </thead>
                <tbody>
                    @foreach ($clicks as $click)
                        <tr class="border-b border-line">
                            <td class="px-4 py-3">{{ $click->vehicle?->reference ?? '—' }}</td>
                            <td class="px-4 py-3">{{ $click->referer_path ?? '—' }}</td>
                            <td class="px-4 py-3">{{ $click->created_at?->format('d/m/Y H:i') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $clicks->links() }}</div>
    @endif
@endsection
