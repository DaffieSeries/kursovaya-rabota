@php
    $level = $species->difficulty_level;
    $label = __("species.difficulty.{$level}");
@endphp

<span {{ $attributes->merge([
    'class' => 'inline-flex items-center gap-1.5 rounded-lg border px-2 py-0.5 text-xs font-medium ' . match ($level) {
        'easy' => 'border-emerald-800/40 bg-emerald-950/70 text-emerald-300',
        'medium' => 'border-amber-800/40 bg-amber-950/70 text-amber-300',
        'hard' => 'border-rose-800/40 bg-rose-950/70 text-rose-300',
        default => 'border-emerald-900/60 bg-[#0A120D]/80 text-[#A2B3A8]',
    },
]) }}>
    <span class="size-1.5 rounded-lg bg-current opacity-80 shadow-[0_0_6px_currentColor]" aria-hidden="true"></span>
    {{ $label }}
</span>
