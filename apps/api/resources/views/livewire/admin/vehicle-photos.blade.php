<section class="surface p-6">
    <h2 class="text-lg font-bold text-ink">Photos</h2>
    <form wire:submit="savePhotos" class="mt-4 flex flex-col gap-3 sm:flex-row sm:items-end">
        <label class="block flex-1">
            <span class="mb-1.5 block text-sm font-medium text-ink">Ajouter des images</span>
            <input type="file" wire:model="photos" multiple accept="image/jpeg,image/png,image/webp" class="block w-full text-sm">
        </label>
        <x-button type="submit">Téléverser</x-button>
    </form>
    <div wire:loading wire:target="photos,savePhotos" class="mt-2 text-sm">Traitement des photos…</div>
    @error('photos') <p class="mt-2 text-sm text-red-700">{{ $message }}</p> @enderror
    @error('photos.*') <p class="mt-2 text-sm text-red-700">{{ $message }}</p> @enderror

    @if ($images->isEmpty())
        <x-empty-state class="mt-4" title="Aucune photo" description="Ajoutez au moins une photo principale avant de publier l'annonce." />
    @else
        <ul class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($images as $image)
                <li class="rounded-2xl border border-line p-3" wire:key="photo-{{ $image->id }}">
                    <img src="{{ $image->publicUrl(true) }}" alt="{{ $image->alt }}" class="aspect-[4/3] w-full rounded-xl object-cover" loading="lazy">
                    <p class="mt-2 text-xs">{{ $image->is_main ? 'Photo principale' : 'Galerie' }}</p>
                    <div class="mt-2 flex flex-wrap gap-2 text-sm">
                        @unless ($image->is_main)
                            <button type="button" class="font-semibold text-ink" wire:click="makeMain({{ $image->id }})">Principale</button>
                        @endunless
                        <button type="button" class="font-semibold text-ink" wire:click="move({{ $image->id }}, 'up')">Monter</button>
                        <button type="button" class="font-semibold text-ink" wire:click="move({{ $image->id }}, 'down')">Descendre</button>
                        <button type="button" class="font-semibold text-ink" wire:click="deletePhoto({{ $image->id }})" wire:confirm="Supprimer cette photo ?">Supprimer</button>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</section>
