<div>
    <div class="grid gap-8 lg:grid-cols-[280px_1fr]">
        <form class="surface h-fit space-y-4 p-5" wire:submit.prevent>
            <x-input label="Recherche" name="q" :value="$q" wire:model.live.debounce.400ms="q" placeholder="Marque, modèle, version ou référence" />

            <x-select label="Marque" name="marque" wire:model.live="marque">
                <option value="">Toutes les marques</option>
                @foreach ($brands as $brand)
                    <option value="{{ $brand->slug }}">{{ $brand->name }}</option>
                @endforeach
            </x-select>

            <x-select label="Modèle" name="modele" wire:model.live="modele" :disabled="$marque === ''">
                <option value="">{{ $marque === '' ? 'Choisissez d\'abord une marque' : 'Tous les modèles' }}</option>
                @foreach ($models as $model)
                    <option value="{{ $model }}">{{ $model }}</option>
                @endforeach
            </x-select>

            <div class="grid grid-cols-2 gap-3">
                <x-input label="Prix min." name="prix_min" type="number" min="0" :value="$prixMin" wire:model.live.debounce.400ms="prixMin" />
                <x-input label="Prix max." name="prix_max" type="number" min="0" :value="$prixMax" wire:model.live.debounce.400ms="prixMax" />
            </div>

            <div class="grid grid-cols-2 gap-3">
                <x-input label="Année min." name="annee_min" type="number" :value="$anneeMin" wire:model.live.debounce.400ms="anneeMin" />
                <x-input label="Année max." name="annee_max" type="number" :value="$anneeMax" wire:model.live.debounce.400ms="anneeMax" />
            </div>

            <x-input label="Kilométrage max." name="km_max" type="number" min="0" :value="$kmMax" wire:model.live.debounce.400ms="kmMax" />

            <x-select label="Carburant" name="carburant" wire:model.live="carburant">
                <option value="">Tous</option>
                @foreach ($fuels as $fuel)
                    <option value="{{ $fuel->value }}">{{ $fuel->label() }}</option>
                @endforeach
            </x-select>

            <x-select label="Transmission" name="transmission" wire:model.live="transmission">
                <option value="">Toutes</option>
                @foreach ($transmissions as $transmission)
                    <option value="{{ $transmission->value }}">{{ $transmission->label() }}</option>
                @endforeach
            </x-select>

            <x-select label="Carrosserie" name="carrosserie" wire:model.live="carrosserie">
                <option value="">Toutes</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->slug }}">{{ $category->name }}</option>
                @endforeach
            </x-select>

            <x-select label="État" name="etat" wire:model.live="etat">
                <option value="">Tous</option>
                @foreach ($conditions as $condition)
                    <option value="{{ $condition->value }}">{{ $condition->label() }}</option>
                @endforeach
            </x-select>

            <x-select label="Disponibilité" name="disponibilite" wire:model.live="disponibilite">
                <option value="">Disponibles et réservés</option>
                <option value="published">Disponible</option>
                <option value="reserved">Réservé</option>
                <option value="sold">Vendu</option>
            </x-select>

            @unless ($soldVisibleByDefault)
                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" wire:model.live="inclureVendus" class="rounded border-line">
                    Inclure les véhicules vendus
                </label>
            @endunless

            <button type="button" wire:click="resetFilters" class="w-full rounded-full border border-ink/15 px-4 py-2.5 text-sm font-semibold text-ink">
                Réinitialiser les filtres
            </button>
        </form>

        <div>
            <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-sm text-slate/70">{{ $vehicles->total() }} véhicule{{ $vehicles->total() > 1 ? 's' : '' }}</p>
                <label class="flex items-center gap-2 text-sm">
                    <span>Trier</span>
                    <select wire:model.live="tri" class="rounded-xl border border-line bg-paper px-3 py-2">
                        <option value="recent">Date de publication</option>
                        <option value="prix_asc">Prix croissant</option>
                        <option value="prix_desc">Prix décroissant</option>
                        <option value="annee_desc">Année</option>
                    </select>
                </label>
            </div>

            <div wire:loading.delay class="mb-4 rounded-2xl border border-line bg-paper px-4 py-3 text-sm">Chargement des véhicules…</div>

            <div wire:loading.class="opacity-50">
                @if ($vehicles->isEmpty())
                    <x-empty-state title="Aucun véhicule ne correspond" description="Modifiez la recherche ou réinitialisez les filtres pour élargir les résultats." />
                @else
                    <div class="grid gap-6 md:grid-cols-2">
                        @foreach ($vehicles as $vehicle)
                            <x-vehicle-card :vehicle="$vehicle" wire:key="vehicle-{{ $vehicle->id }}" />
                        @endforeach
                    </div>
                    <div class="mt-8">{{ $vehicles->links() }}</div>
                @endif
            </div>
        </div>
    </div>
</div>
