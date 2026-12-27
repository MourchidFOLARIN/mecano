@props(['items' => []])

@php
    $breadcrumbJsonLd = \App\Support\JsonLd::breadcrumbs($items);
@endphp

@if ($breadcrumbJsonLd !== null)
    @push('meta')
        <script type="application/ld+json">{!! \App\Support\JsonLd::encode($breadcrumbJsonLd) !!}<\/script>
    @endpush
@endif

<nav aria-label="Fil d'Ariane" class="mb-6 text-sm text-slate/70">
    <ol class="flex flex-wrap items-center gap-2">
        @foreach ($items as $item)
            <li class="flex items-center gap-2">
                @if (! $loop->first)
                    <span aria-hidden="true">/</span>
                @endif
                @if (! empty($item['href']) && ! $loop->last)
                    <a href="{{ $item['href'] }}" class="hover:text-ink">{{ $item['label'] }}</a>
                @else
                    <span class="text-ink" aria-current="page">{{ $item['label'] }}</span>
                @endif
            </li>
        @endforeach
    </ol>
</nav>
