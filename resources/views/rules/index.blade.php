@extends('layouts.app')

@section('title', 'Кодекс кипера')
@section('meta_description', 'Базовые правила террариумистики для начинающих киперов: подготовка террариума, температурный градиент, УФ-излучение, минерализация, вентиляция и карантин.')

@php
    $rules = [
        [
            'title' => 'Сначала дом — потом жилец',
            'summary' => 'Подготовка и прогрев террариума',
            'body' => 'Соберите и запустите террариум за 3–5 дней до покупки питомца. Этого времени достаточно, чтобы выйти на рабочий режим и проверить стабильность температур и влажности в течение полных суток, а не по первому замеру.',
            'points' => [
                'Замеряйте параметры утром, днём и ночью.',
                'Проверьте, что точка прогрева не уходит выше нормы.',
                'Убедитесь, что влажность держится без постоянного опрыскивания.',
            ],
            'icon' => 'home',
        ],
        [
            'title' => 'Обязательный температурный градиент',
            'summary' => 'Точка баскинга и холодный угол',
            'body' => 'В террариуме всегда должны быть зона баскинга и прохладный угол: питомец сам выбирает, где ему комфортно. Равномерный нагрев всего объёма лишает его этой возможности и постепенно истощает.',
            'points' => [
                'Градиент — это не роскошь, а способ терморегуляции.',
                'При равномерном перегреве питомец не может остыть.',
                'Холодный угол должен быть заметно прохладнее тёплого.',
            ],
            'icon' => 'temp',
        ],
        [
            'title' => 'УФ-излучение и выгорание спектра',
            'summary' => 'Оконное стекло, рахит и замена ламп',
            'body' => 'Оконное стекло задерживает UVB, поэтому летнее солнце через окно не заменит УФ-лампу. Без UVB организм не синтезирует витамин D3, и у питомца развивается рахит. Даже исправно горящая лампа со временем теряет полезный спектр.',
            'points' => [
                'UVB-лампу меняйте каждые 6–12 месяцев.',
                'Лампа продолжает светить, но UVB уже выгорел.',
                'Не полагайтесь на прямое солнце через стекло.',
            ],
            'icon' => 'light',
        ],
        [
            'title' => 'Минерализация рациона',
            'summary' => 'Кальций с D3 и мультивитамины',
            'body' => 'Кормовые объекты сами по себе бедны кальцием. Опыление корма — обязательная процедура, а не приятное дополнение, иначе дисбаланс кальция и фосфора ударит по костям и суставам.',
            'points' => [
                'Опыляйте корм кальцием с D3.',
                'Добавляйте мультивитамины по схеме для вида.',
                'Чередуйте добавки, а не сыпьте всё сразу.',
            ],
            'icon' => 'mineral',
        ],
        [
            'title' => 'Проточная вентиляция против сырости',
            'summary' => 'Застой воздуха и бактерии',
            'body' => 'Высокая влажность без приточно-вытяжной вентиляции превращает террариум в парник. Застоявшийся воздух — идеальная среда для бактериальных и грибковых инфекций.',
            'points' => [
                'Влажность работает только вместе с воздухообменом.',
                'Застой воздуха опаснее, чем кажется на вид.',
                'Проверяйте, что вентиляционные отверстия не забиты.',
            ],
            'icon' => 'air',
        ],
        [
            'title' => 'Карантин и адаптация',
            'summary' => 'Первые 10–14 дней',
            'body' => 'Новому питомцу нужен покой. Минимум контактов в первые 10–14 дней после заселения снижает стресс и даёт животному привыкнуть к новому дому, температуре и свету.',
            'points' => [
                'Не берите питомца в руки без необходимости.',
                'Кормите и наблюдайте со стороны.',
                'Оценивайте аппетит и активность, а не трогайте.',
            ],
            'icon' => 'quarantine',
        ],
    ];

    $icons = [
        'home' => '<svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="3" width="14" height="18" rx="1.5" /><path d="M5 14h14M5 7h4" /></svg>',
        'temp' => '<svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M14 14.76V5a2 2 0 1 0-4 0v9.76a4 4 0 1 0 4 0Z" /></svg>',
        'light' => '<svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M9 18h6M10 21h4M12 3a6 6 0 0 0-3.5 10.9c.4.3.5.7.5 1.1h6c0-.4.1-.8.5-1.1A6 6 0 0 0 12 3Z" /></svg>',
        'mineral' => '<svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="m7 3 10 0 4 5-9 13L3 8l4-5Z" /><path d="M3 8h18M12 3 8 8l4 13 4-13-4-5Z" /></svg>',
        'air' => '<svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M3 8h10a3 3 0 1 0-3-3M3 16h13a2.5 2.5 0 1 1-2.5 2.5M3 12h18" /></svg>',
        'quarantine' => '<svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 4.5 6v5.5c0 4.3 3.1 8.3 7.5 9.5 4.4-1.2 7.5-5.2 7.5-9.5V6L12 3Z" /><path d="M9 12h6" /></svg>',
    ];

    $glassCard = 'relative overflow-hidden rounded-2xl border border-emerald-500/15 bg-[#111D16]/80 p-6 shadow-xl backdrop-blur-md before:absolute before:inset-x-0 before:top-0 before:h-px before:bg-gradient-to-r before:from-transparent before:via-emerald-400/20 before:to-transparent';
@endphp

@section('content')
    <nav aria-label="Хлебные крошки" class="text-sm text-[#8EA89D]">
        <ol class="flex flex-wrap items-center gap-1.5">
            <li><a href="{{ route('species.index') }}" class="transition-colors hover:text-[#F5F2EB]">Каталог</a></li>
            <li aria-hidden="true" class="text-emerald-900">/</li>
            <li aria-current="page" class="text-[#F3EFEA]">Кодекс кипера</li>
        </ol>
    </nav>

    {{-- Hero --}}
    <header class="relative mt-6 overflow-hidden rounded-2xl border border-emerald-500/15 bg-[#111D16]/80 px-6 py-10 shadow-2xl shadow-emerald-950/40 backdrop-blur-md sm:px-10 sm:py-12">
        <div class="pointer-events-none absolute -right-24 -top-24 size-64 rounded-full bg-amber-600/10 blur-[90px]" aria-hidden="true"></div>
        <div class="relative max-w-3xl">
            <p class="flex items-center gap-3 font-mono text-xs uppercase tracking-[0.2em] text-amber-400/90">
                <span aria-hidden="true" class="h-px w-8 bg-amber-500/50"></span>
                Полевые заметки кипера
            </p>
            <h1 class="mt-4 font-serif text-4xl leading-tight text-[#F5F2EB] sm:text-5xl">Кодекс ответственного кипера</h1>
            <p class="mt-4 max-w-2xl text-lg leading-8 text-[#A2B3A8]">
                Фундаментальные правила террариумистики, которые спасают жизни питомцев.
            </p>
        </div>
    </header>

    {{-- Правила --}}
    <section class="mt-10" aria-labelledby="rules-heading">
        <h2 id="rules-heading" class="sr-only">Шесть ключевых правил</h2>

        <div class="grid md:grid-cols-2 gap-6">
            @foreach ($rules as $index => $rule)
                <article class="{{ $glassCard }}" aria-labelledby="rule-{{ $index + 1 }}">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <p class="font-serif text-sm italic text-[#8EA89D]">Правило №{{ $index + 1 }}</p>
                            <h3 id="rule-{{ $index + 1 }}" class="mt-2 font-serif text-2xl leading-snug text-[#F5F2EB]">
                                {{ $rule['title'] }}
                            </h3>
                        </div>
                        <div class="flex shrink-0 flex-col items-end gap-2">
                            <span class="metric-value text-3xl leading-none text-amber-400" aria-hidden="true">
                                {{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}
                            </span>
                            <span class="text-amber-400/70" aria-hidden="true">{{-- icon --}}{!! $icons[$rule['icon']] !!}</span>
                        </div>
                    </div>

                    <p class="mt-4 text-xs uppercase tracking-[0.14em] text-amber-500/80">{{ $rule['summary'] }}</p>
                    <p class="mt-2 text-[15px] leading-7 text-[#A2B3A8]">{{ $rule['body'] }}</p>

                    <ul class="mt-4 space-y-2 border-t border-emerald-900/30 pt-4">
                        @foreach ($rule['points'] as $point)
                            <li class="flex items-start gap-2.5 text-sm leading-6 text-[#A2B3A8]">
                                <svg class="mt-1.5 size-3.5 shrink-0 text-emerald-400/70" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M20 6 9 17l-5-5" />
                                </svg>
                                {{ $point }}
                            </li>
                        @endforeach
                    </ul>
                </article>
            @endforeach
        </div>
    </section>

    {{-- Призыв --}}
    <aside class="relative mt-10 overflow-hidden rounded-2xl border border-amber-500/20 bg-[#111D16]/80 px-6 py-8 shadow-xl backdrop-blur-md sm:px-10">
        <div class="pointer-events-none absolute -left-16 -bottom-20 size-56 rounded-full bg-emerald-600/10 blur-[80px]" aria-hidden="true"></div>
        <div class="relative flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="font-serif text-2xl text-[#F5F2EB]">Готовы выбрать первого питомца?</h2>
                <p class="mt-1.5 max-w-xl text-sm leading-6 text-[#A2B3A8]">
                    Мастер подбора учтёт место под террариум, ваши предпочтения по корму, оборудованию и времени наблюдения.
                </p>
            </div>
            <a href="{{ route('wizard.index') }}"
               class="inline-flex shrink-0 items-center justify-center gap-2 rounded-lg border border-amber-600/50 bg-amber-600 px-5 py-2.5 text-sm font-medium text-stone-950 transition-colors hover:bg-amber-500 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-400/60 focus-visible:ring-offset-2 focus-visible:ring-offset-[#111D16]">
                Подобрать питомца
                <span aria-hidden="true">→</span>
            </a>
        </div>
    </aside>
@endsection
