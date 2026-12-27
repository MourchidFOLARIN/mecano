@extends('layouts.admin')

@section('content')
    <h1 class="text-2xl font-extrabold text-ink">Véhicules</h1>
    <p class="mt-2 text-sm">Liste de consultation. La création et la modification arriveront en phase 6.</p>
    @if ($vehicles->isEmpty())
        <x-empty-state class="mt-6" title="Aucun véhicule" description="Les véhicules enregistrés apparaîtront ici." />
    @else
        <div class="surface mt-6 overflow-x-auto">
            <table class="min-w-full text-left text-sm">
                <thead class="border-b border-line text-slate/60">
                    <tr><th class="px-4 py-3">Référence</th><th class="px-4 py-3">Véhicule</th><th class="px-4 py-3">Statut</th><th class="px-4 py-3">Prix</th></tr>
                </thead>
                <tbody>
                    @foreach ($vehicles as $vehicle)
                        <tr class="border-b border-line">
                            <td class="px-4 py-3">{{ $vehicle->reference }}</td>
                            <td class="px-4 py-3">{{ $vehicle->brand?->name }} {{ $vehicle->model }}</td>
                            <td class="px-4 py-3">{{ $vehicle->status->label() }}</td>
                            <td class="px-4 py-3">{{ \App\Support\PriceFormatter::fcfa($vehicle->displayPriceFcfa()) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $vehicles->links() }}</div>
    @endif
@endsection
