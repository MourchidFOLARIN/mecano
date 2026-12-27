<div>
    <h1 class="text-2xl font-extrabold text-ink">{{ $vehicle ? 'Modifier le véhicule' : 'Nouveau véhicule' }}</h1>
    @if ($vehicle)
        <p class="mt-2 text-sm">Slug : {{ $vehicle->slug }} · Statut : {{ $vehicle->status->label() }}</p>
    @endif

    <form wire:submit="save" class="surface mt-6 grid gap-4 p-6 md:grid-cols-2">
        <x-input label="Référence" name="reference" wire:model="reference" />
        <x-select label="Marque" name="brand_id" wire:model="brand_id">
            <option value="">Choisir</option>
            @foreach ($brands as $brand)
                <option value="{{ $brand->id }}">{{ $brand->name }}</option>
            @endforeach
        </x-select>
        <x-select label="Carrosserie" name="category_id" wire:model="category_id">
            <option value="">Non renseignée</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}">{{ $category->name }}</option>
            @endforeach
        </x-select>
        <x-input label="Modèle" name="model" wire:model="model" />
        <x-input label="Version" name="version" wire:model="version" />
        <x-input label="Année" name="year" type="number" wire:model="year" />
        <x-input label="Kilométrage" name="mileage_km" type="number" wire:model="mileage_km" />
        <x-input label="Prix (FCFA)" name="price_fcfa" type="number" wire:model="price_fcfa" />
        <x-input label="Prix promo (FCFA)" name="promo_price_fcfa" type="number" wire:model="promo_price_fcfa" />
        <x-input label="Début promo" name="promo_starts_at" type="datetime-local" wire:model="promo_starts_at" />
        <x-input label="Fin promo" name="promo_ends_at" type="datetime-local" wire:model="promo_ends_at" />
        <x-select label="Carburant" name="fuel" wire:model="fuel">
            @foreach ($fuels as $fuel)
                <option value="{{ $fuel->value }}">{{ $fuel->label() }}</option>
            @endforeach
        </x-select>
        <x-select label="Transmission" name="transmission" wire:model="transmission">
            @foreach ($transmissions as $transmission)
                <option value="{{ $transmission->value }}">{{ $transmission->label() }}</option>
            @endforeach
        </x-select>
        <x-select label="État" name="condition" wire:model="condition">
            @foreach ($conditions as $condition)
                <option value="{{ $condition->value }}">{{ $condition->label() }}</option>
            @endforeach
        </x-select>
        <x-input label="Couleur" name="color" wire:model="color" />
        <x-input label="Cylindrée" name="engine_cc" type="number" wire:model="engine_cc" />
        <x-input label="Puissance" name="power_hp" type="number" wire:model="power_hp" />
        <x-input label="Portes" name="doors" type="number" wire:model="doors" />
        <x-input label="Places" name="seats" type="number" wire:model="seats" />
        <x-input label="Localisation" name="location" wire:model="location" />
        <x-input label="Meta title" name="meta_title" wire:model="meta_title" />
        <label class="block md:col-span-2">
            <span class="mb-1.5 block text-sm font-medium text-ink">Meta description</span>
            <textarea wire:model="meta_description" rows="2" class="w-full rounded-xl border border-line px-3.5 py-2.5 text-sm"></textarea>
        </label>
        <label class="block md:col-span-2">
            <span class="mb-1.5 block text-sm font-medium text-ink">Description</span>
            <textarea wire:model="description" rows="4" class="w-full rounded-xl border border-line px-3.5 py-2.5 text-sm"></textarea>
        </label>
        <label class="flex items-center gap-2 text-sm md:col-span-2">
            <input type="checkbox" wire:model="is_featured">
            Mettre à la une
        </label>
        @if ($errors->any())
            <div class="md:col-span-2"><x-alert tone="warning">{{ $errors->first() }}</x-alert></div>
        @endif
        <div class="md:col-span-2">
            <x-button type="submit">Enregistrer</x-button>
        </div>
    </form>

    @if ($vehicle)
        <div class="mt-8">
            <livewire:admin.vehicle-photos :vehicle-id="$vehicle->id" />
        </div>
    @endif
</div>
