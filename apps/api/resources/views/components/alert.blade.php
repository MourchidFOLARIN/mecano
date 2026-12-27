@props(['tone' => 'info'])

@php
    $classes = match ($tone) {
        'success' => 'border-emerald-200 bg-emerald-50 text-emerald-900',
        'warning' => 'border-amber-200 bg-amber-50 text-amber-950',
        default => 'border-line bg-paper text-slate',
    };
@endphp

<div {{ $attributes->class("rounded-2xl border px-4 py-3 text-sm leading-6 {$classes}") }} role="status">
    {{ $slot }}
</div>
