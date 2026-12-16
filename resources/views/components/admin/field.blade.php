@props(['name', 'label', 'hint' => null, 'required' => false])

@php
    $id = $attributes->get('id', 'field-'.str_replace(['[', ']', '.'], '-', $name));
@endphp

<div {{ $attributes->only('class')->merge(['class' => 'min-w-0']) }}>
    <label for="{{ $id }}" class="block text-xs font-medium tracking-[0.02em] text-[#8EA89D]">
        {{ $label }}@if ($required)<span class="text-amber-400" aria-hidden="true"> *</span>@endif
    </label>

    {{ $slot }}

    @if ($errors->has($name))
        <p id="{{ $id }}-error" class="mt-1 text-xs text-rose-300">{{ $errors->first($name) }}</p>
    @elseif ($hint)
        <p class="mt-1 text-xs text-[#8EA89D]/80">{{ $hint }}</p>
    @endif
</div>
