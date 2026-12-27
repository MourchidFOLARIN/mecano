<form wire:submit="submit" class="surface space-y-4 p-6">
    <h2 class="text-lg font-bold text-ink">Demander des informations</h2>

    @if ($sent)
        <x-alert tone="success">Votre demande a bien été envoyée. Nous vous recontacterons dès que possible.</x-alert>
    @endif

    @error('form')
        <x-alert tone="warning">{{ $message }}</x-alert>
    @enderror

    <div class="hidden" aria-hidden="true">
        <label>Site web
            <input type="text" wire:model="website" tabindex="-1" autocomplete="off">
        </label>
    </div>

    <x-input label="Nom" name="name" wire:model="name" />
    @error('name') <p class="text-sm text-red-700">{{ $message }}</p> @enderror

    <x-input label="Téléphone" name="phone" wire:model="phone" />
    @error('phone') <p class="text-sm text-red-700">{{ $message }}</p> @enderror

    <x-input label="E-mail" name="email" type="email" wire:model="email" />
    @error('email') <p class="text-sm text-red-700">{{ $message }}</p> @enderror

    <label class="block">
        <span class="mb-1.5 block text-sm font-medium text-ink">Message</span>
        <textarea wire:model="message" rows="4" class="w-full rounded-xl border border-line bg-paper px-3.5 py-2.5 text-sm"></textarea>
    </label>
    @error('message') <p class="text-sm text-red-700">{{ $message }}</p> @enderror

    <x-button type="submit">Envoyer la demande</x-button>
</form>
