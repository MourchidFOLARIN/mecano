@props([
    'title',
    'description' => null,
])

<div {{ $attributes->class('surface px-6 py-12 text-center') }}>
    <p class="text-lg font-semibold text-ink">{{ $title }}</p>
    @if ($description)
        <p class="mx-auto mt-2 max-w-xl text-sm leading-6 text-slate/75">{{ $description }}</p>
    @endif
    @if (trim($slot) !== '')
        <div class="mt-5">{{ $slot }}</div>
    @endif
</div>
