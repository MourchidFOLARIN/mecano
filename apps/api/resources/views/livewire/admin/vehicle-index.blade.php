<div>
    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <h1 class="text-2xl font-extrabold text-ink">Véhicules</h1>
        <x-button :href="route('admin.vehicles.create')">Nouveau véhicule</x-button>
    </div>

    <div class="surface mb-6 grid gap-3 p-4 md:grid-cols-5">
        <x-input label="Recherche" name="q" :value="$q" wire:model.live.debounce.400ms="q" />
        <x-select label="Statut" name="status" wire:model.live="status">
            <option value="">Tous</option>
            @foreach ($statuses as $item)
                <option value="{{ $item->value }}">{{ $item->label() }}</option>
            @endforeach
        </x-select>
        <x-select label="Marque" name="brand" wire:model.live="brand">
            <option value="">Toutes</option>
            @foreach ($brands as $item)
                <option value="{{ $item->id }}">{{ $item->name }}</option>
            @endforeach
        </x-select>
        <x-input label="Prix max." name="priceMax" type="number" :value="$priceMax" wire:model.live.debounce.400ms="priceMax" />
        <x-select label="Tri" name="sort" wire:model.live="sort">
            <option value="recent">Plus récents</option>
            <option value="price_asc">Prix croissant</option>
            <option value="price_desc">Prix décroissant</option>
            <option value="year">Année</option>
        </x-select>
    </div>

    <div wire:loading class="mb-4 text-sm">Chargement…</div>

    @if ($vehicles->isEmpty())
        <x-empty-state title="Aucun véhicule" description="Créez une annonce ou modifiez les filtres." />
    @else
        <div class="grid gap-4 md:hidden">
            @foreach ($vehicles as $vehicle)
                <article class="surface p-4" wire:key="admin-vehicle-card-{{ $vehicle->id }}">
                    <p class="font-semibold text-ink">{{ $vehicle->brand?->name }} {{ $vehicle->model }}</p>
                    <p class="mt-1 text-xs text-slate/60">{{ $vehicle->reference }} · {{ $vehicle->year }}</p>
                    <p class="mt-2 text-sm">{{ \App\Support\PriceFormatter::fcfa($vehicle->displayPriceFcfa()) }}</p>
                    <select class="mt-3 w-full rounded-xl border border-line px-2 py-2 text-sm" wire:change="changeStatus({{ $vehicle->id }}, $event.target.value)">
                        <option value="{{ $vehicle->status->value }}">{{ $vehicle->status->label() }}</option>
                        @foreach ($vehicle->status->allowedTransitions() as $next)
                            <option value="{{ $next->value }}">{{ $next->label() }}</option>
                        @endforeach
                    </select>
                    <div class="mt-3 flex flex-wrap gap-3 text-sm">
                        <a href="{{ route('admin.vehicles.edit', $vehicle) }}" class="font-semibold text-ink">Modifier</a>
                        <button type="button" class="font-semibold text-ink" wire:click="duplicate({{ $vehicle->id }})">Dupliquer</button>
                        <button type="button" class="font-semibold text-ink" wire:click="delete({{ $vehicle->id }})" wire:confirm="Archiver ce véhicule ? Il ne sera pas supprimé définitivement.">Archiver</button>
                    </div>
                </article>
            @endforeach
        </div>

        <div class="surface hidden overflow-x-auto md:block">
            <table class="min-w-full text-left text-sm">
                <thead class="border-b border-line text-slate/60">
                    <tr>
                        <th class="px-4 py-3">Véhicule</th>
                        <th class="px-4 py-3">Statut</th>
                        <th class="px-4 py-3">Prix</th>
                        <th class="px-4 py-3">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($vehicles as $vehicle)
                        <tr class="border-b border-line align-top" wire:key="admin-vehicle-{{ $vehicle->id }}">
                            <td class="px-4 py-3">
                                <p class="font-semibold text-ink">{{ $vehicle->brand?->name }} {{ $vehicle->model }}</p>
                                <p class="text-xs text-slate/60">{{ $vehicle->reference }} · {{ $vehicle->year }}</p>
                            </td>
                            <td class="px-4 py-3">
                                <select class="rounded-xl border border-line px-2 py-1" wire:change="changeStatus({{ $vehicle->id }}, $event.target.value)">
                                    <option value="{{ $vehicle->status->value }}">{{ $vehicle->status->label() }}</option>
                                    @foreach ($vehicle->status->allowedTransitions() as $next)
                                        <option value="{{ $next->value }}">{{ $next->label() }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="px-4 py-3">
                                {{ \App\Support\PriceFormatter::fcfa($vehicle->displayPriceFcfa()) }}
                                @if ($vehicle->hasActivePromo())
                                    <span class="block text-xs line-through">{{ \App\Support\PriceFormatter::fcfa($vehicle->price_fcfa) }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap gap-2">
                                    <a href="{{ route('admin.vehicles.edit', $vehicle) }}" class="font-semibold text-ink">Modifier</a>
                                    <button type="button" class="font-semibold text-ink" wire:click="duplicate({{ $vehicle->id }})">Dupliquer</button>
                                    <button type="button" class="font-semibold text-ink" wire:click="delete({{ $vehicle->id }})" wire:confirm="Archiver ce véhicule ? Il ne sera pas supprimé définitivement.">Archiver</button>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $vehicles->links() }}</div>
    @endif
</div>
