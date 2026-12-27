@props([
    'label',
    'name',
    'type' => 'text',
    'value' => null,
])

<label class="block">
    <span class="mb-1.5 block text-sm font-medium text-ink">{{ $label }}</span>
    <input
        type="{{ $type }}"
        name="{{ $name }}"
        value="{{ old($name, $value) }}"
        {{ $attributes->class('w-full rounded-xl border border-line bg-paper px-3.5 py-2.5 text-sm text-ink placeholder:text-slate/50') }}
    >
</label>
