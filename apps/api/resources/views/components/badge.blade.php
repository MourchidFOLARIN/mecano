@props(['tone' => 'neutral'])

@php
    $classes = match ($tone) {
        'accent' => 'bg-accent/15 text-ink',
        'dark' => 'bg-ink text-paper',
        'success' => 'bg-emerald-50 text-emerald-800',
        default => 'bg-mist text-slate',
    };
@endphp

<span {{ $attributes->class("inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold {$classes}") }}>
    {{ $slot }}
</span>
