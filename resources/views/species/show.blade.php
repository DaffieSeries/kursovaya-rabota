@extends('layouts.app')

@section('title', $species->common_name)
@section('meta_description', str(strip_tags($species->description))->limit(155))

@php
    $guide = $species->careGuide;
    $activityOptions = __('species.activity');
    $enclosureTypes = __('species.enclosure');
    $equipmentCategories = __('species.equipment');

    $mandatoryItems = $species->equipment->filter(fn ($item) => (bool) $item->pivot->is_mandatory)->values();
    $optionalItems = $species->equipment->reject(fn ($item) => (bool) $item->pivot->is_mandatory)->values();
    $allItems = $mandatoryItems->concat($optionalItems);
    $allPrices = $allItems->sum('approx_price_rub');

    $glassCard = 'relative overflow-hidden rounded-2xl border border-emerald-500/15 bg-[#111D16]/80 shadow-2xl shadow-emerald-950/40 backdrop-blur-md before:absolute before:inset-x-0 before:top-0 before:h-[1px] before:bg-gradient-to-r before:from-transparent before:via-emerald-400/20 before:to-transparent';

    $icons = [
        'enclosure' => '<svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"><rect x="5" y="3" width="14" height="18" rx="1.5" /><path d="M5 14h14M5 7h4" /></svg>',
        'temp' => '<svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"><path d="M14 14.76V5a2 2 0 1 0-4 0v9.76a4 4 0 1 0 4 0Z" /></svg>',
        'humidity' => '<svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"><path d="M12 3c3 4.5 6 7.6 6 11a6 6 0 0 1-12 0c0-3.4 3-6.5 6-11Z" /></svg>',
        'light' => '<svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"><path d="M9 18h6M10 21h4M12 3a6 6 0 0 0-3.5 10.9c.4.3.5.7.5 1.1h6c0-.4.1-.8.5-1.1A6 6 0 0 0 12 3Z" /></svg>',
    ];
@endphp

@section('content')
    <nav aria-label="Хлебные крошки" class="text-sm text-[#8EA89D]">
        <ol class="flex flex-wrap items-center gap-1.5">
            <li><a href="{{ route('species.index') }}" class="transition-colors hover:text-[#F5F2EB]">Каталог</a></li>
            <li aria-hidden="true" class="text-emerald-900">/</li>
            <li>
                <a href="{{ route('species.index', ['category' => $species->category?->slug]) }}" class="transition-colors hover:text-[#F5F2EB]">
                    {{ $species->category?->name ?? 'Без категории' }}
                </a>
            </li>
            <li aria-hidden="true" class="text-emerald-900">/</li>
            <li aria-current="page" class="text-[#F3EFEA]">{{ $species->common_name }}</li>
        </ol>
    </nav>

    {{-- Hero --}}
    <header class="mt-6 grid grid-cols-1 gap-8 lg:grid-cols-5 lg:items-stretch">
        <div class="flex flex-col justify-center lg:col-span-3">
            <p class="font-serif text-sm italic text-[#8EA89D]">{{ $species->category?->name }}</p>
            <h1 class="mt-2 font-serif text-4xl leading-tight text-[#F5F2EB] sm:text-5xl">{{ $species->common_name }}</h1>
            <p class="latin-name mt-2 text-xl">{{ $species->scientific_name }}</p>

            <dl class="mt-6 grid grid-cols-2 gap-x-6 gap-y-4 border-y border-emerald-900/30 py-4 sm:grid-cols-4">
                <div>
                    <dt class="text-xs text-[#8EA89D]">Сложность</dt>
                    <dd class="mt-1.5"><x-difficulty-badge :species="$species" /></dd>
                </div>
                <div>
                    <dt class="text-xs text-[#8EA89D]">Активность</dt>
                    <dd class="metric-value mt-0.5 text-lg">{{ $activityOptions[$species->activity_type] ?? $species->activity_type }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-[#8EA89D]">Взрослый размер</dt>
                    <dd class="metric-value mt-0.5 text-lg">{{ $species->adult_size_cm }} см</dd>
                </div>
                <div>
                    <dt class="text-xs text-[#8EA89D]">Живёт</dt>
                    <dd class="metric-value mt-0.5 text-lg">{{ $species->lifespan_years }} @plural($species->lifespan_years, 'год', 'года', 'лет')</dd>
                </div>
            </dl>

            <p class="mt-6 max-w-2xl text-[15px] leading-7 text-[#A2B3A8]">{{ $species->description }}</p>

            <div class="mt-6 flex flex-wrap items-center gap-3">
                <x-favorite-button :species="$species" :favorite-ids="$favoriteIds" title="В закладки" />
                <a href="{{ route('wizard.index') }}" class="text-sm text-[#8EA89D] transition-colors hover:text-[#F5F2EB]">
                    Не уверены? Подберите питомца по условиям →
                </a>
            </div>
        </div>

        <figure class="guide-photo self-start overflow-hidden rounded-2xl border border-emerald-500/15 bg-[#111D16]/80 shadow-2xl shadow-emerald-950/50 backdrop-blur-md lg:col-span-2">
            @if ($species->image_path)
                <img src="{{ asset('storage/'.$species->image_path) }}"
                     alt="{{ $species->common_name }}"
                     class="block w-full object-cover">
            @else
                <div class="flex min-h-72 flex-col items-center justify-center gap-3 bg-[#0A120D] text-[#8EA89D]/60">
                    <svg class="size-9" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.25" stroke-linecap="round">
                        <rect x="3" y="4" width="18" height="16" rx="2" />
                        <circle cx="9" cy="10" r="1.5" />
                        <path d="m4 17 5-4 4 3 3-2 4 3" />
                    </svg>
                    <span class="text-xs">Фото вида пока не загружено</span>
                </div>
            @endif

            <div class="flex items-baseline justify-between gap-3 border-t border-emerald-900/40 px-4 py-2.5">
                <span class="text-xs text-[#8EA89D]">{{ $species->category?->name }}</span>
                <span class="latin-name text-sm">{{ $species->scientific_name }}</span>
            </div>
        </figure>
    </header>

    @if ($guide)
        {{-- Условия содержания --}}
        <section class="mt-12" aria-labelledby="conditions-heading">
            <div class="flex items-baseline justify-between gap-4">
                <h2 id="conditions-heading" class="font-serif text-2xl text-[#F5F2EB]">Условия содержания</h2>
                <p class="hidden text-xs text-[#8EA89D] sm:block">минимальные значения</p>
            </div>

            <dl class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
                <div class="rounded-xl border border-emerald-950/80 bg-[#0A120D]/70 p-5">
                    <x-metric label="Террариум" :icon="$icons['enclosure']"
                              :value="$enclosureTypes[$guide->enclosure_type] ?? $guide->enclosure_type"
                              :sub="$guide->min_length_cm.' × '.$guide->min_width_cm.' × '.$guide->min_height_cm.' см (Д × Ш × В)'" />
                </div>
                <div class="rounded-xl border border-emerald-950/80 bg-[#0A120D]/70 p-5">
                    <x-metric label="Точка прогрева" :icon="$icons['temp']"
                              :value="$guide->temp_warm_min.'–'.$guide->temp_warm_max.' °C'"
                              :sub="'Фон и ночь '.$guide->temp_cool_min.'–'.$guide->temp_cool_max.' °C'" />
                </div>
                <div class="rounded-xl border border-emerald-950/80 bg-[#0A120D]/70 p-5">
                    <x-metric label="Влажность" :icon="$icons['humidity']"
                              :value="$guide->humidity_min.'–'.$guide->humidity_max.' %'"
                              :sub="$guide->humidity_min >= 60 ? 'Опрыскивание '.($guide->humidity_min >= 75 ? '2 раза в день' : '1–2 раза в день') : 'Опрыскивание '.($guide->humidity_min >= 40 ? 'по мере высыхания' : 'редко, локально')" />
                </div>
                <div class="rounded-xl border border-emerald-950/80 bg-[#0A120D]/70 p-5">
                    <x-metric label="Освещение и УФ" :icon="$icons['light']"
                              :value="$guide->uvb_required ? 'УФ обязателен' : 'УФ не нужен'"
                              :sub="($guide->uvb_rating ?: ($guide->uvb_required ? 'Спектр не указан' : 'Достаточно LED')).' · свет 10–12 ч'" />
                </div>
            </dl>
        </section>

        {{-- Рацион и субстрат --}}
        <section class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-2" aria-label="Рацион и субстрат">
            <article class="{{ $glassCard }} p-6">
                <h2 class="font-serif text-lg text-[#F5F2EB]">Рацион</h2>
                <p class="mt-2 text-[15px] leading-7 text-[#A2B3A8]">{{ $guide->diet_summary }}</p>
            </article>

            @if ($guide->substrate_notes)
                <article class="{{ $glassCard }} p-6">
                    <h2 class="font-serif text-lg text-[#F5F2EB]">Субстрат</h2>
                    <p class="mt-2 text-[15px] leading-7 text-[#A2B3A8]">{{ $guide->substrate_notes }}</p>
                </article>
            @endif
        </section>
    @endif

    {{-- Напоминание о кодексе --}}
    <a href="{{ route('rules.index') }}"
       class="mt-12 flex items-start gap-3 rounded-xl border border-amber-500/20 bg-amber-950/20 px-4 py-3.5 transition-colors hover:border-amber-400/35 hover:bg-amber-950/30">
        <svg class="mt-0.5 size-4 shrink-0 text-amber-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v16H6.5A2.5 2.5 0 0 0 4 21.5V5.5Z" />
            <path d="M4 18.5A2.5 2.5 0 0 1 6.5 16H20M8 7h8" />
        </svg>
        <span class="min-w-0 text-sm leading-6 text-[#A2B3A8]">
            Перед покупкой питомца проверьте <span class="font-medium text-[#F3EFEA]">Кодекс кипера</span>:
            подготовка террариума, температурный градиент и УФ-освещение.
            <span class="mt-0.5 block text-xs text-amber-400/90">Открыть базовые правила →</span>
        </span>
    </a>

    {{-- Стартовый комплект --}}
    <section class="equipment mt-12" aria-labelledby="equipment-heading"
             x-data="{
                 selected: @js($allItems->mapWithKeys(fn ($item) => [$item->id => (bool) $item->pivot->is_mandatory])),
                 prices: @js($allItems->mapWithKeys(fn ($item) => [$item->id => (int) ($item->approx_price_rub ?? 0)])),
                 get total() {
                     return Object.entries(this.prices)
                         .filter(([id]) => this.selected[id])
                         .reduce((sum, [, price]) => sum + price, 0);
                 },
                 get itemsCount() {
                     return Object.values(this.selected).filter(Boolean).length;
                 },
                 format(value) {
                     return new Intl.NumberFormat('ru-RU').format(value) + ' ₽';
                 }
             }">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h2 id="equipment-heading" class="font-serif text-2xl text-[#F5F2EB]">Стартовый комплект</h2>
                <p class="mt-1 text-sm text-[#A2B3A8]">
                    Отметьте, что уже есть. Смета пересчитается автоматически.
                </p>
            </div>
            <button type="button"
                    onclick="window.print()"
                    class="inline-flex shrink-0 items-center justify-center gap-2 rounded-lg border border-emerald-500/20 bg-[#0D1610] px-3.5 py-2 text-sm text-[#A2B3A8] transition-colors hover:border-emerald-400/30 hover:text-[#F5F2EB]">
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M6 9V3h12v6M6 18H4a1 1 0 0 1-1-1v-6a1 1 0 0 1 1-1h16a1 1 0 0 1 1 1v6a1 1 0 0 1-1 1h-2" />
                    <rect x="6" y="14" width="12" height="7" rx="1" />
                </svg>
                Распечатать
            </button>
        </div>

        <div class="mt-4 grid grid-cols-1 gap-6 lg:grid-cols-3 lg:items-start">
            <div class="space-y-6 lg:col-span-2">
                @foreach ([
                    ['title' => 'Обязательное оборудование', 'hint' => 'Без этих пунктов содержать вид нельзя.', 'items' => $mandatoryItems],
                    ['title' => 'Рекомендованное и дополнительное', 'hint' => 'Упрощает уход, но не критично.', 'items' => $optionalItems],
                ] as $section)
                    @continue($section['items']->isEmpty())
                    <article class="{{ $glassCard }}">
                        <header class="relative flex items-baseline justify-between gap-3 border-b border-emerald-900/30 px-5 py-3">
                            <div>
                                <h3 class="font-serif text-base text-[#F5F2EB]">{{ $section['title'] }}</h3>
                                <p class="text-xs text-[#8EA89D]">{{ $section['hint'] }}</p>
                            </div>
                            <span class="shrink-0 font-mono text-xs tabular-nums text-[#8EA89D]">{{ $section['items']->count() }}</span>
                        </header>
                        <ul class="relative divide-y divide-emerald-900/25">
                            @foreach ($section['items'] as $item)
                                <li class="flex items-start gap-3 px-5 py-3.5 transition-colors hover:bg-emerald-900/15">
                                    <input type="checkbox"
                                           id="equipment-{{ $item->id }}"
                                           class="mt-0.5 size-5 shrink-0 cursor-pointer rounded-lg border border-emerald-700/50 bg-[#0B130E] accent-emerald-600 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-500/50 focus-visible:ring-offset-2 focus-visible:ring-offset-[#111D16]"
                                           x-model="selected[{{ $item->id }}]">
                                    <label for="equipment-{{ $item->id }}" class="min-w-0 flex-1 cursor-pointer">
                                        <span class="flex flex-wrap items-baseline justify-between gap-x-3 gap-y-1">
                                            <span class="text-sm font-medium text-[#F3EFEA]" :class="selected[{{ $item->id }}] ? '' : 'text-[#A2B3A8]'">{{ $item->name }}</span>
                                            <span class="font-mono text-sm tabular-nums text-[#F3EFEA]">
                                                @if ($item->approx_price_rub !== null)
                                                    {{ number_format($item->approx_price_rub, 0, ',', ' ') }} ₽
                                                @else
                                                    <span class="font-sans text-xs text-[#8EA89D]/70">цена не указана</span>
                                                @endif
                                            </span>
                                        </span>
                                        <span class="mt-0.5 block text-xs text-[#8EA89D]">{{ $equipmentCategories[$item->category] ?? $item->category }}</span>
                                        @if (filled($item->pivot->comment))
                                            <span class="mt-1 block text-sm text-[#A2B3A8]">{{ $item->pivot->comment }}</span>
                                        @elseif (filled($item->description))
                                            <span class="mt-1 block text-sm text-[#A2B3A8]">{{ $item->description }}</span>
                                        @endif
                                    </label>
                                </li>
                            @endforeach
                        </ul>
                    </article>
                @endforeach
            </div>

            {{-- Смета --}}
            <aside class="overflow-hidden rounded-2xl border border-emerald-500/20 bg-[#111D16]/80 shadow-2xl shadow-emerald-950/50 backdrop-blur-md lg:sticky lg:top-24" aria-live="polite">
                <div class="relative bg-gradient-to-br from-emerald-800 to-emerald-900 px-5 py-4 text-[#F3EFEA]">
                    <div class="pointer-events-none absolute inset-x-0 top-0 h-px bg-gradient-to-r from-transparent via-emerald-300/40 to-transparent" aria-hidden="true"></div>
                    <p class="text-xs text-emerald-100/90">К покупке сейчас</p>
                    <p class="metric-value-invert mt-1 text-3xl" x-text="format(total)">
                        {{ number_format($startBudget, 0, ',', ' ') }} ₽
                    </p>
                    <p class="mt-1 text-xs text-emerald-100/80">
                        Отмечено <span class="font-mono tabular-nums" x-text="itemsCount">{{ $mandatoryItems->count() }}</span>
                        из {{ $allItems->count() }} @plural($allItems->count(), 'позиции', 'позиций', 'позиций')
                    </p>
                </div>

                <dl class="space-y-2.5 px-5 py-4 text-sm">
                    <div class="flex items-baseline justify-between gap-3">
                        <dt class="text-[#A2B3A8]">Обязательное</dt>
                        <dd class="font-mono tabular-nums text-[#F3EFEA]">{{ number_format($startBudget, 0, ',', ' ') }} ₽</dd>
                    </div>
                    <div class="flex items-baseline justify-between gap-3">
                        <dt class="text-[#A2B3A8]">Всё вместе</dt>
                        <dd class="font-mono tabular-nums text-[#8EA89D]">{{ number_format($allPrices, 0, ',', ' ') }} ₽</dd>
                    </div>
                </dl>

                <p class="border-t border-emerald-900/30 px-5 py-3 text-xs leading-5 text-[#8EA89D]">
                    Ориентировочно, не оферта. Проверяйте комплектацию у продавца.
                </p>
            </aside>
        </div>
    </section>

    <div class="mt-12 flex flex-wrap items-center gap-4 border-t border-emerald-900/30 pt-6">
        <a href="{{ route('species.index', ['category' => $species->category?->slug]) }}"
           class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-500/20 bg-[#0D1610] px-3.5 py-2 text-sm text-[#A2B3A8] transition-colors hover:border-emerald-400/30 hover:text-[#F5F2EB]">
            <span aria-hidden="true">←</span>
            Ещё: {{ mb_strtolower($species->category?->name ?? 'виды') }}
        </a>
        <a href="{{ route('species.index') }}" class="text-sm text-[#8EA89D] transition-colors hover:text-[#F5F2EB]">
            Весь каталог
        </a>
    </div>
@endsection
