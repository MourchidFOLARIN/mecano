@props([
    'label',
    'name',
])

<label class="block">
    <span class="mb-1.5 block text-sm font-medium text-ink">{{ $label }}</span>
    <select name="{{ $name }}" {{ $attributes->class('w-full rounded-xl border border-line bg-paper px-3.5 py-2.5 text-sm text-ink disabled:bg-mist') }}>
        {{ $slot }}
    </select>
</label>
