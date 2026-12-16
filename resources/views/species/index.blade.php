@extends('layouts.app')

@section('title', 'Каталог видов')
@section('meta_description', 'Каталог рептилий и амфибий с фильтрами по сложности, активности и потребности в УФ-освещении.')

@php
    $difficultyOptions = __('species.difficulty');
    $activityOptions = __('species.activity');
    $uvbOptions = __('species.uvb');
    $enclosureTypes = __('species.enclosure');

    $activeFilters = array_filter($filters, fn ($value) => filled($value));
    $selectedCategory = $categories->firstWhere('slug', $filters['category']);

    // Все категории для кастомного дропдауна: первая — «сброс», дальше из БД.
    $categoryChoices = collect([['slug' => '', 'name' => 'Все категории']])
        ->concat($categories->map(fn ($category) => ['slug' => $category->slug, 'name' => $category->name]))
        ->values();

    // Состояние чипсов = валидированные фильтры контроллера, а не сырой запрос:
    // невалидное значение не должно «подсвечиваться» в UI.
    $filterState = [
        'difficulty' => in_array($filters['difficulty'], array_keys($difficultyOptions), true) ? $filters['difficulty'] : '',
        'activity' => in_array($filters['activity'], array_keys($activityOptions), true) ? $filters['activity'] : '',
        'uvb' => in_array($filters['uvb'], array_keys($uvbOptions), true) ? $filters['uvb'] : '',
    ];

    $legendClass = 'block text-xs font-medium tracking-wide text-[#D3E2D7]';
    $inputClass = 'mt-2 block w-full rounded-lg border border-emerald-900/50 bg-[#0B130E] px-3 py-2 text-sm text-[#F3EFEA] placeholder:text-[#8EA89D]/50 transition-colors focus:border-amber-500/50 focus:outline-none focus:ring-2 focus:ring-amber-500/20';

    // Чипс: подсветка переключается Alpine.js мгновенно, без ожидания отправки формы.
    $pillBase = 'flex w-full items-center justify-center rounded-lg border px-2 py-1.5 text-center text-xs leading-tight transition-colors duration-150 cursor-pointer select-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-500/40';
@endphp

@push('preloads')
    @foreach ($species as $item)
        @if ($item->image_path)
            <link rel="preload" as="image" href="{{ asset('storage/'.$item->image_path) }}" fetchpriority="{{ $loop->index < 3 ? 'high' : 'auto' }}">
        @endif
    @endforeach
@endpush

@section('content')
    <div class="flex flex-col gap-8 lg:flex-row lg:items-start">

        {{-- Полевой журнал исследователя --}}
        <aside class="catalog-filters w-full shrink-0 lg:sticky lg:top-24 lg:w-72"
               x-data="{
                   expanded: false,
                   difficulty: @js($filterState['difficulty']),
                   activity: @js($filterState['activity']),
                   uvb: @js($filterState['uvb']),
                   category: @js((string) $filters['category']),
                   categories: @js($categoryChoices),
                   get categoryName() {
                       return this.categories.find(c => c.slug === this.category)?.name ?? 'Все категории';
                   },
                   get activeCount() {
                       return [this.difficulty, this.activity, this.uvb, this.category].filter(Boolean).length;
                   },
                   // Сравнение категорий через метод: выражения в x-for не зависят от переменных прокси.
                   is(slug) {
                       return this.category === slug;
                   },
                   selectCategory(slug) {
                       this.category = slug;
                       this.closeMenu();
                   },
                   closeMenu() {
                       const dropdown = this.$refs.categoryDropdown;
                       if (dropdown) {
                           Alpine.$data(dropdown).open = false;
                       }
                   },
                   reset() {
                       this.difficulty = '';
                       this.activity = '';
                       this.uvb = '';
                       this.category = '';
                       this.closeMenu();
                   },
               }"
               aria-labelledby="filters-heading">
            <div class="relative overflow-hidden rounded-2xl border border-emerald-500/15 bg-[#101A14]/70 p-6 backdrop-blur-md shadow-2xl shadow-emerald-950/40 before:absolute before:inset-x-0 before:top-0 before:h-[1px] before:bg-gradient-to-r before:from-transparent before:via-emerald-400/20 before:to-transparent">
                <button type="button"
                        class="flex w-full items-center justify-between gap-3 text-left lg:pointer-events-none"
                        @click="expanded = ! expanded"
                        :aria-expanded="expanded.toString()"
                        aria-controls="filters-panel">
                    <span class="flex items-center gap-2">
                        <svg class="size-4 text-emerald-400/70" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M4 5.5A1.5 1.5 0 0 1 5.5 4H19v16H5.5A1.5 1.5 0 0 1 4 18.5v-13Z" />
                            <path d="M8 8h7M8 12h7M8 16h4" />
                        </svg>
                        <h2 id="filters-heading" class="font-serif text-lg leading-none text-[#F5F2EB]">Полевой журнал</h2>
                        <span x-show="activeCount > 0" x-cloak class="rounded-lg border border-emerald-500/30 bg-emerald-900/50 px-1.5 py-0.5 font-mono text-[11px] tabular-nums text-emerald-200" x-text="activeCount"></span>
                    </span>
                    <svg class="size-4 text-[#8EA89D] transition-transform lg:hidden" :class="{ 'rotate-180': expanded }" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 0 1 1.06.02L10 11.168l3.71-3.938a.75.75 0 1 1 1.08 1.04l-4.25 4.5a.75.75 0 0 1-1.08 0l-4.25-4.5a.75.75 0 0 1 .02-1.06Z" clip-rule="evenodd" />
                    </svg>
                </button>

                <form id="filters-panel"
                      method="GET"
                      action="{{ route('species.index') }}"
                      role="search"
                      x-show="expanded"
                      class="app-filters-panel"
                      x-cloak>
                    <fieldset class="mt-5 space-y-5 border-t border-emerald-900/30 pt-5">
                        <legend class="sr-only">Фильтры каталога</legend>

                        <div>
                            <label for="filter-search" class="{{ $legendClass }}">Поиск</label>
                            <input type="search"
                                   id="filter-search"
                                   name="search"
                                   value="{{ $filters['search'] }}"
                                   placeholder="Название вида"
                                   class="{{ $inputClass }}">
                        </div>

                        {{-- Категория: кастомный дропдаун на стекле террариума. --}}
                        <div x-data="{ open: false }" x-ref="categoryDropdown" @keydown.escape.stop="open = false">
                            <span id="filter-category" class="{{ $legendClass }}">Категория</span>

                            {{-- Пустой slug не отправляем вовсе, иначе валидатор Rule::exists отвергнет запрос. --}}
                            <input type="hidden" name="category" :value="category" :disabled="category === ''">

                            <button type="button"
                                    class="mt-2 flex w-full items-center justify-between gap-3 rounded-xl border border-emerald-900/50 bg-[#0B130E] px-4 py-2.5 text-left text-sm text-[#F3EFEA] transition-colors hover:border-emerald-800 focus-visible:border-amber-500/50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-500/20"
                                    @click="open = ! open"
                                    :aria-expanded="open.toString()"
                                    aria-controls="category-menu"
                                    aria-haspopup="listbox"
                                    aria-labelledby="filter-category">
                                <span class="truncate" x-text="categoryName" :class="category === '' ? 'text-[#8EA89D]' : ''">{{ $selectedCategory?->name ?? 'Все категории' }}</span>
                                <svg class="size-4 shrink-0 text-[#8EA89D] transition-transform duration-200" :class="open ? 'rotate-180' : ''" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                    <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 0 1 1.06.02L10 11.168l3.71-3.938a.75.75 0 1 1 1.08 1.04l-4.25 4.5a.75.75 0 0 1-1.08 0l-4.25-4.5a.75.75 0 0 1 .02-1.06Z" clip-rule="evenodd" />
                                </svg>
                            </button>

                            <div id="category-menu"
                                 role="listbox"
                                 aria-labelledby="filter-category"
                                 x-show="open"
                                 x-cloak
                                 x-transition:enter="transition duration-150 ease-out"
                                 x-transition:enter-start="opacity-0 -translate-y-1"
                                 x-transition:enter-end="opacity-100 translate-y-0"
                                 x-transition:leave="transition duration-100 ease-in"
                                 x-transition:leave-end="opacity-0"
                                 @click.outside="open = false"
                                 class="absolute inset-x-6 z-30 mt-1.5 rounded-xl border border-emerald-500/20 bg-[#111D16]/95 py-1.5 shadow-2xl shadow-emerald-950/60 backdrop-blur-xl">
                                <template x-for="choice in categories" :key="choice.slug">
                                    <button type="button"
                                            role="option"
                                            :aria-selected="is(choice.slug) ? 'true' : 'false'"
                                            @click="selectCategory(choice.slug)"
                                            class="flex w-full cursor-pointer items-center justify-between gap-2 px-4 py-2 text-left text-sm transition"
                                            :class="is(choice.slug) ? 'bg-emerald-900/40 text-[#F3EFEA]' : 'text-[#A2B3A8] hover:bg-emerald-900/30 hover:text-[#F3EFEA]'">
                                        <span class="truncate" x-text="choice.name"></span>
                                        <svg class="size-3.5 shrink-0 text-emerald-400"
                                             :class="is(choice.slug) ? '' : 'invisible'"
                                             viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M20 6 9 17l-5-5" />
                                        </svg>
                                    </button>
                                </template>
                            </div>
                        </div>

                        @foreach ([
                            ['name' => 'difficulty', 'label' => 'Сложность', 'options' => $difficultyOptions],
                            ['name' => 'activity', 'label' => 'Активность', 'options' => $activityOptions],
                            ['name' => 'uvb', 'label' => 'УФ-освещение', 'options' => $uvbOptions],
                        ] as $group)
                            <div role="radiogroup" aria-labelledby="filter-{{ $group['name'] }}">
                                <span id="filter-{{ $group['name'] }}" class="{{ $legendClass }}">{{ $group['label'] }}</span>

                                {{-- Пустое значение отключаем, чтобы не отправлять «Любая» как невалидный фильтр. --}}
                                <input type="hidden" name="{{ $group['name'] }}" :value="{{ $group['name'] }}" :disabled="{{ $group['name'] }} === ''">

                                <div class="filter-options mt-2 grid grid-cols-2 items-stretch gap-1.5">
                                    <button type="button"
                                            role="radio"
                                            aria-checked="{{ $filterState[$group['name']] === '' ? 'true' : 'false' }}"
                                            :aria-checked="({{ $group['name'] }} === '').toString()"
                                            @click="{{ $group['name'] }} = ''"
                                            class="{{ $pillBase }}">
                                        Любая
                                    </button>
                                    @foreach ($group['options'] as $value => $label)
                                        <button type="button"
                                                role="radio"
                                                aria-checked="{{ $filterState[$group['name']] === $value ? 'true' : 'false' }}"
                                                :aria-checked="({{ $group['name'] }} === @js($value)).toString()"
                                                @click="{{ $group['name'] }} = @js($value)"
                                                class="{{ $pillBase }}">
                                            {{ $label }}
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </fieldset>

                    <div class="mt-6 flex flex-col gap-2 border-t border-emerald-900/30 pt-4">
                        <button type="submit" class="inline-flex items-center justify-center rounded-lg border border-amber-500/40 bg-amber-600 px-4 py-2 text-sm font-medium text-stone-950 transition-colors hover:bg-amber-500 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-400 focus-visible:ring-offset-2 focus-visible:ring-offset-[#101A14]">
                            Применить
                        </button>
                        <a href="{{ route('species.index') }}"
                           x-on:click.prevent="reset(); window.location.assign($el.href)"
                           class="inline-flex items-center justify-center rounded-lg px-4 py-2 text-sm text-[#8EA89D] transition-colors hover:bg-emerald-900/30 hover:text-[#F5F2EB]">
                            Сбросить
                        </a>
                    </div>
                </form>
            </div>
        </aside>

        {{-- Результаты --}}
        <section class="min-w-0 flex-1" aria-labelledby="catalog-heading">
            <div class="flex flex-col gap-2 border-b border-emerald-900/30 pb-6 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="font-serif text-sm italic text-[#8EA89D]">{{ $selectedCategory?->name ?? 'Все виды' }}</p>
                    <h1 id="catalog-heading" class="mt-1 font-serif text-4xl leading-tight text-[#F5F2EB]">
                        Каталог
                    </h1>
                    <p class="mt-2 max-w-xl text-sm text-[#A2B3A8]">
                        Параметры микроклимата, рацион и стартовый комплект — для каждого вида.
                    </p>
                </div>
                @if ($species->total() > 0)
                    <p class="w-fit shrink-0 rounded-lg bg-emerald-900/35 px-3 py-1 text-sm text-emerald-200"><span class="font-mono tabular-nums text-[#F3EFEA]">{{ $species->total() }}</span>
                        @plural($species->total(), 'вид', 'вида', 'видов')
                    </p>
                @endif
            </div>

            @if (count($activeFilters) > 0)
                <div class="mt-4 flex flex-wrap items-center gap-2" aria-label="Активные фильтры">
                    @if ($filters['search'])
                        <span class="rounded-lg border border-emerald-500/20 bg-[#0D1610] px-2 py-0.5 text-xs text-[#A2B3A8]">«{{ $filters['search'] }}»</span>
                    @endif
                    @if ($selectedCategory)
                        <span class="rounded-lg border border-emerald-500/20 bg-[#0D1610] px-2 py-0.5 text-xs text-[#A2B3A8]">{{ $selectedCategory->name }}</span>
                    @endif
                    @if ($filters['difficulty'])
                        <span class="rounded-lg border border-emerald-500/20 bg-[#0D1610] px-2 py-0.5 text-xs text-[#A2B3A8]">{{ $difficultyOptions[$filters['difficulty']] }}</span>
                    @endif
                    @if ($filters['activity'])
                        <span class="rounded-lg border border-emerald-500/20 bg-[#0D1610] px-2 py-0.5 text-xs text-[#A2B3A8]">{{ $activityOptions[$filters['activity']] }}</span>
                    @endif
                    @if ($filters['uvb'])
                        <span class="rounded-lg border border-emerald-500/20 bg-[#0D1610] px-2 py-0.5 text-xs text-[#A2B3A8]">УФ: {{ mb_strtolower($uvbOptions[$filters['uvb']]) }}</span>
                    @endif
                    <a href="{{ route('species.index') }}" class="text-xs text-amber-300/90 underline decoration-amber-500/30 underline-offset-4 transition-colors hover:text-amber-200 hover:decoration-amber-400/60">
                        Очистить
                    </a>
                </div>
            @endif

            @if ($species->isEmpty())
                <div class="mt-8 rounded-2xl border border-dashed border-emerald-900/50 bg-[#101A14]/50 px-6 py-16 text-center backdrop-blur-sm">
                    <span class="mx-auto flex size-12 items-center justify-center rounded-lg border border-emerald-500/15 bg-[#0A120D]/70 text-[#8EA89D]" aria-hidden="true">
                        <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round">
                            <circle cx="11" cy="11" r="7" />
                            <path d="m20 20-3.5-3.5" />
                        </svg>
                    </span>
                    <h2 class="mt-4 font-serif text-xl text-[#F5F2EB]">Ничего не найдено</h2>
                    <p class="mx-auto mt-1 max-w-sm text-sm text-[#A2B3A8]">
                        По выбранным параметрам видов нет. Сбросьте часть фильтров или спросите мастера подбора.
                    </p>
                    <div class="mt-5 flex flex-wrap justify-center gap-2">
                        <a href="{{ route('species.index') }}" class="inline-flex items-center justify-center rounded-lg border border-amber-500/40 bg-amber-600 px-4 py-2 text-sm font-medium text-stone-950 transition-colors hover:bg-amber-500">
                            Сбросить фильтры
                        </a>
                        <a href="{{ route('wizard.index') }}" class="inline-flex items-center justify-center rounded-lg border border-emerald-500/20 bg-[#0D1610] px-4 py-2 text-sm text-[#A2B3A8] transition-colors hover:border-emerald-400/30 hover:text-[#F5F2EB]">
                            Подобрать питомца
                        </a>
                    </div>
                </div>
            @else
                <div class="app-species-grid catalog-grid mt-6">

                    @foreach ($species as $item)
                        <article class="group relative flex flex-col overflow-hidden rounded-2xl border border-emerald-500/15 bg-[#111D16]/80 shadow-2xl shadow-emerald-950/50 backdrop-blur-md transition-all duration-300 before:absolute before:inset-x-0 before:top-0 before:z-10 before:h-[1px] before:bg-gradient-to-r before:from-transparent before:via-emerald-400/20 before:to-transparent hover:border-emerald-400/30 hover:shadow-emerald-950/70">
                            <div class="relative overflow-hidden">
                                <a href="{{ route('species.show', $item) }}" class="block aspect-[3/2] overflow-hidden bg-[#0A120D]" tabindex="-1" aria-hidden="true">
                                    @if ($item->image_path)
                                        <img src="{{ asset('storage/'.$item->image_path) }}"
                                             alt=""
                                             loading="eager"
                                             decoding="sync"
                                             class="size-full object-cover transition-transform duration-500 ease-out group-hover:scale-105">
                                    @else
                                        <span class="flex size-full flex-col items-center justify-center gap-2 text-[#8EA89D]/60">
                                            <svg class="size-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round">
                                                <rect x="3" y="4" width="18" height="16" rx="2" />
                                                <circle cx="9" cy="10" r="1.5" />
                                                <path d="m4 17 5-4 4 3 3-2 4 3" />
                                            </svg>
                                            <span class="text-xs">Фото вида</span>
                                        </span>
                                    @endif
                                </a>
                                {{-- Фото перетекает в стекло карточки, а не обрывается линией. --}}
                                <div class="pointer-events-none absolute inset-x-0 bottom-0 h-12 bg-gradient-to-b from-transparent to-[#13251b]/60" aria-hidden="true"></div>
                            </div>

                            <div class="flex flex-1 flex-col gap-3 px-4 py-4">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-xs text-[#8EA89D]">{{ $item->category?->name ?? 'Без категории' }}</span>
                                    <x-difficulty-badge :species="$item" />
                                </div>

                                <div>
                                    <h2 class="font-serif text-xl leading-snug text-[#F5F2EB]">
                                        <a href="{{ route('species.show', $item) }}" class="transition-colors hover:text-emerald-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500/60 focus-visible:ring-offset-2 focus-visible:ring-offset-[#111D16]">
                                            {{ $item->common_name }}
                                        </a>
                                    </h2>
                                    <p class="latin-name mt-0.5 text-sm">{{ $item->scientific_name }}</p>
                                </div>

                                @if ($item->careGuide)
                                    @php $guide = $item->careGuide; @endphp
                                    <dl class="mt-auto grid grid-cols-3 gap-1.5">
                                        <div class="flex flex-col items-center justify-center rounded-xl border border-emerald-950/80 bg-[#0A120D]/70 p-2 text-center">
                                            <dt class="flex items-center justify-center gap-1 text-[10px] leading-tight text-[#8EA89D]">
                                                <svg class="size-3 shrink-0 text-emerald-400/60" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" aria-hidden="true">
                                                    <rect x="5" y="3" width="14" height="18" rx="1.5" />
                                                    <path d="M5 14h14M5 7h4" />
                                                </svg>
                                                Террариум
                                            </dt>
                                            <dd class="mt-1 font-mono text-[11px] tabular-nums text-[#F3EFEA] text-center">{{ $guide->min_length_cm }}×{{ $guide->min_width_cm }}×{{ $guide->min_height_cm }}</dd>
                                        </div>
                                        <div class="flex flex-col items-center justify-center rounded-xl border border-emerald-950/80 bg-[#0A120D]/70 p-2 text-center">
                                            <dt class="flex items-center justify-center gap-1 text-[10px] leading-tight text-[#8EA89D]">
                                                <svg class="size-3 shrink-0 text-amber-400/70" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" aria-hidden="true">
                                                    <path d="M14 14.76V5a2 2 0 1 0-4 0v9.76a4 4 0 1 0 4 0Z" />
                                                </svg>
                                                Прогрев
                                            </dt>
                                            <dd class="mt-1 font-mono text-[11px] tabular-nums text-[#F3EFEA] text-center">{{ $guide->temp_warm_min }}–{{ $guide->temp_warm_max }} °C</dd>
                                        </div>
                                        <div class="flex flex-col items-center justify-center rounded-xl border border-emerald-950/80 bg-[#0A120D]/70 p-2 text-center">
                                            <dt class="flex items-center justify-center gap-1 text-[10px] leading-tight text-[#8EA89D]">
                                                <svg class="size-3 shrink-0 text-teal-300/70" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" aria-hidden="true">
                                                    <path d="M12 3c3 4.5 6 7.6 6 11a6 6 0 0 1-12 0c0-3.4 3-6.5 6-11Z" />
                                                </svg>
                                                Влажность
                                            </dt>
                                            <dd class="mt-1 font-mono text-[11px] tabular-nums text-[#F3EFEA] text-center">{{ $guide->humidity_min }}–{{ $guide->humidity_max }} %</dd>
                                        </div>
                                    </dl>
                                @endif

                                <a href="{{ route('species.show', $item) }}"
                                   class="inline-flex items-center justify-between gap-2 rounded-lg border border-emerald-700/40 bg-emerald-900/40 px-3.5 py-2 text-sm text-emerald-100 transition-colors group-hover:border-emerald-600 hover:bg-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500/60 focus-visible:ring-offset-2 focus-visible:ring-offset-[#111D16]">
                                    Руководство по уходу
                                    <span class="transition-transform duration-300 group-hover:translate-x-0.5" aria-hidden="true">→</span>
                                </a>
                            </div>
                        </article>
                    @endforeach
                </div>

                <div class="mt-8">
                    {{ $species->links() }}
                </div>
            @endif
        </section>
    </div>
@endsection
