@props([
    'eyebrow' => null,
    'title',
    'description' => null,
])

<div {{ $attributes->class('mb-8 max-w-2xl') }}>
    @if ($eyebrow)
        <p class="mb-2 text-xs font-semibold uppercase tracking-[0.18em] text-accent">{{ $eyebrow }}</p>
    @endif
    <h2 class="text-3xl font-bold tracking-tight text-ink">{{ $title }}</h2>
    @if ($description)
        <p class="mt-3 text-base leading-7 text-slate/80">{{ $description }}</p>
    @endif
</div>
