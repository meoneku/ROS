@props([
    'label' => null,
    'name',
    'required' => false,
])

@php
    $id = $attributes->get('id', $name.'_'.\Illuminate\Support\Str::random(4));
@endphp

<div class="space-y-1.5">
    @if ($label)
        <label for="{{ $id }}" class="block text-xs font-bold uppercase tracking-wider text-[#1C1917]">
            {{ $label }} @if ($required)<span class="text-[#C85A3F]">*</span>@endif
        </label>
    @endif

    <select
        id="{{ $id }}"
        name="{{ $name }}"
        @if ($required) required @endif
        {{ $attributes->merge(['class' => 'nb-input']) }}
    >
        {{ $slot }}
    </select>

    @error($name)
        <p class="text-xs font-bold text-[#C85A3F]">{{ $message }}</p>
    @enderror
</div>
