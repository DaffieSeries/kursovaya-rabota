{{--
    Знак «глаз геккона»: строгий linear-stroke логотип.
    Наклонный контур глаза (листок) на -35°, волнистый зрачок рептилии и точка-блик.
    Классы передаются снаружи (например, w-8 h-8 text-amber-400).
--}}
<svg {{ $attributes->merge(['class' => 'w-6 h-6 shrink-0 text-amber-400', 'viewBox' => '0 0 24 24', 'aria-hidden' => 'true']) }}
     fill="none" stroke="currentColor" xmlns="http://www.w3.org/2000/svg">
    <!-- Наклонный контур глаза (листок/глаз) + вертикальный зрачок рептилии внутри -->
    <g transform="rotate(-35 12 12)" class="text-amber-400 group-hover:text-amber-300 transition-colors">
        <!-- Внешний гладкий контур глаза рептилии -->
        <path d="M3 12C6.5 6 17.5 6 21 12C17.5 18 6.5 18 3 12Z"
              stroke="currentColor"
              stroke-width="1.75"
              stroke-linecap="round"
              stroke-linejoin="round" />

        <!-- Характерный волнистый зрачок геккона внутри -->
        <path d="M12 7C11.2 9 12.8 11 12 12C11.2 13 12.8 15 12 17"
              stroke="currentColor"
              stroke-width="1.75"
              stroke-linecap="round" />

        <!-- Минималистичная точка-блик -->
        <circle cx="9.5" cy="9.5" r="0.75" fill="currentColor" />
    </g>
</svg>
