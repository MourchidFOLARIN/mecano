@extends('layouts.admin')

@section('content')
    <div class="mb-6 flex flex-wrap gap-2">
        @foreach ([7, 30, 90] as $days)
            <a href="{{ route('admin.dashboard', ['periode' => $days]) }}" class="rounded-full px-4 py-2 text-sm font-semibold {{ $period === $days ? 'bg-ink text-paper' : 'border border-line bg-paper text-ink' }}">{{ $days }} jours</a>
        @endforeach
    </div>

    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <article class="surface p-5"><p class="text-sm text-slate/60">Vues des fiches</p><p class="mt-2 text-3xl font-extrabold text-ink">{{ $stats['views'] }}</p></article>
        <article class="surface p-5"><p class="text-sm text-slate/60">Clics WhatsApp ({{ $period }} j)</p><p class="mt-2 text-3xl font-extrabold text-ink">{{ $stats['clicks'] }}</p></article>
        <article class="surface p-5"><p class="text-sm text-slate/60">Demandes ({{ $period }} j)</p><p class="mt-2 text-3xl font-extrabold text-ink">{{ $stats['leads'] }}</p></article>
        <article class="surface p-5"><p class="text-sm text-slate/60">Conversion vues → clics</p><p class="mt-2 text-3xl font-extrabold text-ink">{{ $stats['conversion'] }} %</p></article>
    </div>

    <section class="surface mb-6 min-w-0 overflow-hidden p-5">
        <h2 class="font-bold text-ink">Clics WhatsApp sur {{ $period }} jours</h2>
        @if ($stats['chart']->isEmpty())
            <x-empty-state class="mt-4" title="Aucun clic WhatsApp" description="Les clics suivis apparaîtront ici. Cette statistique ne lit pas les conversations." />
        @else
            <div class="relative mt-4 h-56 w-full"><canvas data-chart="line" data-labels='@json($stats['chart']->keys())' data-values='@json($stats['chart']->values())'></canvas></div>
        @endif
    </section>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            'Véhicules' => $kpis['total'],
            'Disponibles' => $kpis['published'],
            'Réservés' => $kpis['reserved'],
            'Vendus' => $kpis['sold'],
            'Brouillons' => $kpis['draft'],
            'Demandes' => $kpis['leads'],
            'Clics WhatsApp' => $kpis['clicks'],
        ] as $label => $value)
            <article class="surface p-5">
                <p class="text-sm text-slate/60">{{ $label }}</p>
                <p class="mt-2 text-3xl font-extrabold text-ink">{{ $value }}</p>
            </article>
        @endforeach
    </div>

    <div class="mt-8 grid gap-6 xl:grid-cols-2">
        <section class="surface min-w-0 overflow-hidden p-5">
            <h2 class="font-bold text-ink">Publications sur 30 jours</h2>
            @if ($charts['publications']->isEmpty())
                <x-empty-state class="mt-4" title="Aucune publication" description="Les publications apparaîtront ici dès qu'une annonce sera mise en ligne." />
            @else
                <div class="relative mt-4 h-56 w-full"><canvas data-chart="line" data-labels='@json($charts['publications']->keys())' data-values='@json($charts['publications']->values())'></canvas></div>
            @endif
        </section>
        <section class="surface min-w-0 overflow-hidden p-5">
            <h2 class="font-bold text-ink">Ventes sur 30 jours</h2>
            @if ($charts['sales']->isEmpty())
                <x-empty-state class="mt-4" title="Aucune vente" description="Les ventes seront comptées à partir de la date de vente." />
            @else
                <div class="relative mt-4 h-56 w-full"><canvas data-chart="line" data-labels='@json($charts['sales']->keys())' data-values='@json($charts['sales']->values())'></canvas></div>
            @endif
        </section>
        <section class="surface min-w-0 overflow-hidden p-5">
            <h2 class="font-bold text-ink">Véhicules par marque</h2>
            @if ($charts['brands']->isEmpty())
                <x-empty-state class="mt-4" title="Aucune marque" description="La répartition apparaîtra dès qu'un véhicule sera enregistré." />
            @else
                <div class="relative mt-4 h-56 w-full"><canvas data-chart="bar" data-labels='@json($charts['brands']->keys())' data-values='@json($charts['brands']->values())'></canvas></div>
            @endif
        </section>
        <section class="surface min-w-0 overflow-hidden p-5">
            <h2 class="font-bold text-ink">Performance des annonces</h2>
            @if ($topClicks->isEmpty() && $topLeads->isEmpty())
                <x-empty-state class="mt-4" title="Pas encore de performance" description="Les clics WhatsApp et les demandes alimenteront ce classement." />
            @else
                <div class="mt-4 grid gap-4 md:grid-cols-2">
                    <div>
                        <p class="text-sm font-semibold text-ink">Clics WhatsApp</p>
                        <ul class="mt-2 space-y-2 text-sm">
                            @forelse ($topClicks as $vehicle)
                                <li>{{ $vehicle->brand?->name }} {{ $vehicle->model }} · {{ $vehicle->whatsapp_clicks_count }}</li>
                            @empty
                                <li>Aucun clic.</li>
                            @endforelse
                        </ul>
                    </div>
                    <div>
                        <p class="text-sm font-semibold text-ink">Demandes</p>
                        <ul class="mt-2 space-y-2 text-sm">
                            @forelse ($topLeads as $vehicle)
                                <li>{{ $vehicle->brand?->name }} {{ $vehicle->model }} · {{ $vehicle->leads_count }}</li>
                            @empty
                                <li>Aucune demande.</li>
                            @endforelse
                        </ul>
                    </div>
                </div>
            @endif
        </section>
    </div>

    <div class="mt-8 grid gap-6 xl:grid-cols-2">
        <section class="surface min-w-0 overflow-hidden p-5">
            <h2 class="font-bold text-ink">Véhicules récents</h2>
            @if ($recentVehicles->isEmpty())
                <x-empty-state class="mt-4" title="Aucun véhicule" description="Les derniers véhicules ajoutés apparaîtront ici." />
            @else
                <ul class="mt-4 divide-y divide-line text-sm">
                    @foreach ($recentVehicles as $vehicle)
                        <li class="flex justify-between gap-3 py-3">
                            <span>{{ $vehicle->brand?->name }} {{ $vehicle->model }}</span>
                            <span>{{ $vehicle->status->label() }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
        <section class="surface min-w-0 overflow-hidden p-5">
            <h2 class="font-bold text-ink">Activité récente</h2>
            @if ($recentActivity->isEmpty())
                <x-empty-state class="mt-4" title="Aucune activité" description="Les connexions et actions d'administration seront journalisées ici." />
            @else
                <ul class="mt-4 divide-y divide-line text-sm">
                    @foreach ($recentActivity as $log)
                        <li class="py-3">
                            <span class="font-semibold text-ink">{{ $log->action }}</span>
                            <span class="text-slate/60"> · {{ $log->user?->name ?? 'Système' }} · {{ $log->created_at?->format('d/m/Y H:i') }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>

    <script type="application/json" id="admin-chart-colors">{"accent":"#F28C28","ink":"#101114"}</script>
@endsection
