@props(['label', 'value', 'sub' => null, 'icon' => null])

{{-- Информационная плитка: иконка в фиксированной колонке, засечное значение, необязательная сноска. --}}
<div class="min-w-0">
    <dt class="flex items-center gap-2 text-xs text-[#8EA89D]">
        @if ($icon)
            <span class="flex size-4 shrink-0 items-center justify-center text-emerald-400/70" aria-hidden="true">
                {!! $icon !!}
            </span>
        @endif
        {{ $label }}
    </dt>
    <dd class="mt-1.5">
        <span class="metric-value block text-[22px] leading-tight">{{ $value }}</span>
        @if ($sub)
            <span class="mt-0.5 block text-xs leading-5 text-[#A2B3A8]">{{ $sub }}</span>
        @endif
    </dd>
</div>
