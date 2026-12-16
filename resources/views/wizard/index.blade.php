@extends('layouts.app')

@section('title', 'Подбор питомца')
@section('meta_description', 'Мастер подбора рептилии или амфибии для новичка: по месту, кормлению, оборудованию и режиму активности.')

@php
    $dimensions = ['length' => null, 'width' => null, 'height' => null];
    $emptyAnswers = ['dimensions' => $dimensions, 'food' => null, 'gear' => null, 'time' => null];
    $answers = array_replace_recursive(
        $emptyAnswers,
        array_intersect_key(old('wizard_answers', session('wizard_answers')) ?? [], $emptyAnswers),
    );
    $dimensionLabels = ['length' => 'Длина', 'width' => 'Ширина', 'height' => 'Высота'];
    $favoriteIds = auth()->check()
        ? auth()->user()->favorites()->pluck('species.id')->all()
        : [];
@endphp

@section('content')
    <div class="mx-auto max-w-5xl"
         x-data="{
             step: 1,
             total: {{ count($steps) }},
             answers: @js($answers),
             loading: false,
             error: null,
             results: null,
             favoriteIds: @js($favoriteIds),
             plural(n, one, few, many) {
                 const abs = Math.abs(n) % 100;
                 const last = abs % 10;

                 if (abs >= 11 && abs <= 14) {
                     return many;
                 }

                 if (last === 1) {
                     return one;
                 }

                 if (last >= 2 && last <= 4) {
                     return few;
                 }

                 return many;
             },
             get progress() {
                 return Math.round(((this.step - 1) / this.total) * 100);
             },
             get currentKey() {
                 return ['dimensions', 'food', 'gear', 'time'][this.step - 1];
             },
             get isLastStep() {
                 return this.step === this.total;
             },
             get canContinue() {
                 if (this.currentKey === 'dimensions') {
                     return Object.values(this.answers.dimensions).every(value => Number.isInteger(Number(value)) && Number(value) >= 1 && Number(value) <= 500);
                 }

                 return Boolean(this.answers[this.currentKey]);
             },
             choose(key, value) {
                 // Карточка только фиксирует ответ; переход на следующий шаг — по кнопке «Далее».
                 this.answers[key] = value;
                 this.error = null;
             },
             next() {
                 if (! this.canContinue || this.loading) {
                     return;
                 }

                 if (this.step < this.total) {
                     this.step++;
                 } else {
                     this.submit();
                 }
             },
             back() {
                 if (this.step > 1) {
                     this.step--;
                 }
             },
             restart() {
                 this.step = 1;
                 this.results = null;
                 this.answers = @js($emptyAnswers);
             },
             async toggleFavorite(event, row) {
                 @guest
                     window.location.href = '{{ route('login') }}';
                 @else
                     const response = await fetch(row.toggle_url, {
                         method: 'POST',
                         headers: {
                             'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                             'Accept': 'application/json',
                         },
                         credentials: 'same-origin',
                     }).catch(() => null);

                     if (! response || response.status === 401 || response.status === 419) {
                         window.location.href = '{{ route('login') }}';

                         return;
                     }

                     if (! response.ok) {
                         return;
                     }

                     const data = await response.json();

                     this.favoriteIds = data.attached
                         ? [...new Set([...this.favoriteIds, row.id])]
                         : this.favoriteIds.filter(id => id !== row.id);
                 @endguest
             },
             async submit() {
                 this.loading = true;
                 this.error = null;

                 try {
                     const response = await fetch('{{ route('wizard.calculate') }}', {
                         method: 'POST',
                         headers: {
                             'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                             'Accept': 'application/json',
                             'Content-Type': 'application/json',
                         },
                         credentials: 'same-origin',
                         body: JSON.stringify(this.answers),
                     });

                     if (! response.ok) {
                         const body = await response.json().catch(() => ({}));
                         this.error = body.message || 'Не удалось подобрать вид. Попробуйте ещё раз.';

                         return;
                     }

                     const data = await response.json();
                     this.results = data.results;
                     this.step = this.total + 1;
                 } catch (e) {
                     this.error = 'Нет связи с сервером. Проверьте подключение.';
                 } finally {
                     this.loading = false;
                 }
             },
         }">

        {{-- Заголовок и прогресс --}}
        <div class="border-b border-emerald-900/30 pb-6">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="font-serif text-sm italic text-[#8EA89D]">Мастер подбора</p>
                    <h1 class="mt-1 font-serif text-4xl leading-tight text-[#F5F2EB] sm:text-5xl">
                        Подберите питомца под свои условия
                    </h1>
                    <p class="mt-2 max-w-2xl text-sm text-[#A2B3A8]">
                        Четыре вопроса о месте, корме, оборудовании и распорядке — и вы увидите виды с оценкой совместимости и списком «за» и «против».
                    </p>
                </div>

                <a href="{{ route('species.index') }}" class="shrink-0 text-sm text-[#8EA89D] transition-colors hover:text-[#F5F2EB]">
                    Сразу в каталог →
                </a>
            </div>

            <div x-show="step <= total" x-cloak class="mt-6">
                <ol class="grid grid-cols-4 gap-2" aria-label="Шаги подбора">
                    @foreach ($steps as $index => $step)
                        <li>
                            <details class="group">
                                <summary class="flex w-full cursor-pointer list-none flex-col rounded-lg border px-2.5 py-2 text-left transition-colors [&::-webkit-details-marker]:hidden"
                                         x-bind:class="step === {{ $index + 1 }} ? 'border-emerald-500/60 bg-emerald-800/80 text-white shadow-inner shadow-emerald-950/60' : (step > {{ $index + 1 }} ? 'border-emerald-700/40 bg-emerald-950/50 text-emerald-200' : 'border-emerald-900/50 bg-[#0D1610] text-[#8EA89D]')">
                                    <span class="block font-mono text-[11px] tabular-nums opacity-70">0{{ $index + 1 }}</span>
                                    <span class="mt-0.5 block truncate text-xs font-medium">Вопрос {{ $index + 1 }}</span>
                                </summary>
                                <ul class="mt-1.5 space-y-1 text-xs text-[#A2B3A8]">
                                    @if ($step['key'] === 'dimensions')
                                        <li>
                                            <button type="button" x-on:click="step = 1; error = null" class="text-left hover:text-[#F5F2EB]">
                                                Указать размеры
                                            </button>
                                        </li>
                                    @else
                                        @foreach ($step['options'] as $option)
                                            <li>
                                                <button type="button"
                                                        x-on:click="choose('{{ $step['key'] }}', '{{ $option['value'] }}')"
                                                        :class="answers['{{ $step['key'] }}'] === '{{ $option['value'] }}' ? 'text-amber-300 font-medium' : 'hover:text-[#F5F2EB]'"
                                                        class="w-full truncate text-left transition-colors">
                                                    {{ $option['label'] }}
                                                </button>
                                            </li>
                                        @endforeach
                                    @endif
                                </ul>
                            </details>
                        </li>
                    @endforeach
                </ol>

                <div class="mt-3 h-1 w-full overflow-hidden rounded-lg bg-emerald-950/80" role="progressbar"
                     :aria-valuenow="progress" aria-valuemin="0" aria-valuemax="100" aria-label="Прогресс">
                    <div class="h-full bg-gradient-to-r from-emerald-600 to-amber-500 transition-[width] duration-300" :style="`width: ${progress}%`"></div>
                </div>
                <p class="mt-1.5 text-xs text-[#8EA89D]">
                    Шаг <span class="font-mono tabular-nums" x-text="step"></span> из <span class="font-mono tabular-nums" x-text="total"></span>
                </p>
            </div>
        </div>

        @error('space')
            <p class="mt-4 rounded-lg border border-rose-800/40 bg-rose-950/60 px-4 py-2 text-sm text-rose-300">{{ $message }}</p>
        @enderror

        {{-- Вопросы --}}
        @foreach ($steps as $index => $step)
            <section x-show="step === {{ $index + 1 }}" x-cloak
                     class="wizard-question mt-6" aria-labelledby="wizard-q-{{ $index + 1 }}">
                <h2 id="wizard-q-{{ $index + 1 }}" class="font-serif text-2xl text-[#F5F2EB]">
                    {{ $step['question'] }}
                </h2>
                <p class="mt-1 text-sm text-[#A2B3A8]">{{ $step['hint'] }}</p>

                @if ($step['key'] === 'dimensions')
                    <div class="mt-4 grid grid-cols-3 gap-3">
                        @foreach ($dimensionLabels as $dimension => $label)
                            <label class="block text-sm font-medium text-[#F5F2EB]">
                                {{ $label }}
                                <input type="number" inputmode="numeric" min="1" max="500" step="1" required
                                       x-model.number="answers.dimensions.{{ $dimension }}" x-on:input="error = null"
                                       class="mt-1.5 block w-full rounded-lg border border-emerald-900/50 bg-[#0B130E] px-3 py-2 text-[#F3EFEA] focus:border-amber-500/50 focus:outline-none focus:ring-2 focus:ring-amber-500/20">
                            </label>
                        @endforeach
                    </div>
                @else
                <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2 {{ count($step['options']) === 3 ? 'lg:grid-cols-3' : '' }}">
                    @foreach ($step['options'] as $option)
                        <button type="button"
                                x-on:click="choose('{{ $step['key'] }}', '{{ $option['value'] }}')"
                                :aria-pressed="answers['{{ $step['key'] }}'] === '{{ $option['value'] }}'"
                                :class="answers['{{ $step['key'] }}'] === '{{ $option['value'] }}'
                                    ? 'ring-2 ring-emerald-500/60 bg-emerald-900/50 border-emerald-600/60 shadow-inner shadow-emerald-950/50'
                                    : 'border-emerald-900/40 bg-[#101A14]/70 hover:border-emerald-600/50 hover:bg-emerald-900/30'"
                                class="rounded-xl border p-4 text-left backdrop-blur-sm transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-500/50 focus-visible:ring-offset-2 focus-visible:ring-offset-[#09110C]">
                            <span class="flex items-start justify-between gap-3">
                                <span class="font-serif text-base leading-snug text-[#F5F2EB]">{{ $option['label'] }}</span>
                                <span class="mt-0.5 flex size-4 shrink-0 items-center justify-center rounded-lg border border-emerald-700/50"
                                      :class="answers['{{ $step['key'] }}'] === '{{ $option['value'] }}' ? 'border-emerald-500/60 bg-emerald-600 text-stone-950' : 'text-transparent'">
                                    <svg class="size-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M20 6 9 17l-5-5" />
                                    </svg>
                                </span>
                            </span>
                            <span class="mt-1 block text-sm leading-6 text-[#A2B3A8]">{{ $option['description'] }}</span>
                        </button>
                    @endforeach
                </div>
                @endif

                <div class="mt-6 flex items-center justify-between gap-3 border-t border-emerald-900/30 pt-4">
                    <button type="button" x-on:click="back()" x-show="step > 1"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-500/20 bg-[#0D1610] px-3.5 py-2 text-sm text-[#A2B3A8] transition-colors hover:border-emerald-400/30 hover:text-[#F5F2EB]">
                        <span aria-hidden="true">←</span> Назад
                    </button>
                    <span x-show="step === 1" class="text-xs text-[#8EA89D]">Допустимые размеры: от 1 до 500 см</span>

                    <button type="button"
                            x-on:click="next()"
                            :disabled="! canContinue || loading"
                            :aria-disabled="(! canContinue || loading) ? 'true' : 'false'"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-amber-500/40 bg-amber-600 px-4 py-2 text-sm font-medium text-stone-950 transition-colors hover:bg-amber-500 disabled:cursor-not-allowed disabled:opacity-40">
                        <span x-text="loading ? 'Подбираем…' : (isLastStep ? 'К результатам' : 'Далее')"></span>
                        <span x-show="! loading" aria-hidden="true">→</span>
                    </button>
                </div>
            </section>
        @endforeach

        <p x-show="error" x-cloak class="mt-6 rounded-lg border border-rose-800/40 bg-rose-950/60 px-4 py-3 text-sm text-rose-300" x-text="error"></p>

        {{-- Результаты --}}
        <section x-show="step > total && results" x-cloak class="mt-8" aria-labelledby="wizard-results">
            <div class="flex flex-col gap-2 border-b border-emerald-900/30 pb-4 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h2 id="wizard-results" class="font-serif text-2xl text-[#F5F2EB]">Ваша подборка</h2>
                    <p class="text-sm text-[#A2B3A8]">Сверху — виды с наибольшим баллом соответствия.</p>
                </div>
                <button type="button" x-on:click="restart()" class="text-sm text-[#8EA89D] transition-colors hover:text-[#F5F2EB]">
                    Пройти заново
                </button>
            </div>

            <p x-show="results && results.length > 0 && ! results.some(row => row.score > 0)" class="mt-6 rounded-xl border border-amber-500/20 bg-amber-950/20 px-4 py-3 text-sm text-[#F5F2EB]">
                Подходящие виды не найдены. Причины указаны в карточках ниже.
            </p>

            <div class="app-species-grid matches mt-6">
                <template x-for="row in (results || [])" :key="row.id">
                    <article class="flex flex-col overflow-hidden rounded-2xl border bg-[#111D16]/80 shadow-2xl shadow-emerald-950/50 backdrop-blur-md transition-colors"
                             :class="row.score >= 85 ? 'border-emerald-500/40' : 'border-emerald-500/15'">
                        <div class="flex items-start justify-between gap-3 border-b border-emerald-900/30 px-5 py-4">
                            <div class="min-w-0">
                                <p class="text-xs text-[#8EA89D]" x-text="row.category"></p>
                                <h3 class="mt-0.5 font-serif text-lg leading-snug text-[#F5F2EB]">
                                    <a :href="row.url" class="transition-colors hover:text-emerald-200" x-text="row.common_name"></a>
                                </h3>
                                <p class="latin-name text-sm" x-text="row.scientific_name"></p>
                            </div>

                            <span class="shrink-0 rounded-lg px-2 py-0.5 font-mono text-sm tabular-nums"
                                  :class="row.score >= 85 ? 'border border-emerald-500/60 bg-emerald-800/80 text-white shadow-inner shadow-emerald-950/60'
                                      : row.score >= 65 ? 'border border-emerald-700/40 bg-emerald-950/70 text-emerald-300'
                                      : row.score >= 45 ? 'border border-amber-800/40 bg-amber-950/70 text-amber-300'
                                      : 'border border-emerald-950 bg-[#0A120D]/80 text-[#8EA89D]'"
                                  x-text="row.score + ' / 100'"></span>
                        </div>

                        <div class="flex-1 space-y-4 px-5 py-4 text-sm">
                            <p class="font-medium text-[#F3EFEA]" x-text="row.verdict"></p>

                            <ul class="space-y-1.5">
                                <template x-for="(pro, i) in row.pros" :key="'p' + i">
                                    <li class="flex gap-2 leading-6 text-[#C9D5CD]">
                                        <span class="w-3 shrink-0 text-center font-mono text-emerald-400" aria-hidden="true">+</span>
                                        <span x-text="pro"></span>
                                    </li>
                                </template>
                                <template x-for="(con, i) in row.cons" :key="'c' + i">
                                    <li class="flex gap-2 leading-6 text-[#A2B3A8]">
                                        <span class="w-3 shrink-0 text-center font-mono text-rose-400/80" aria-hidden="true">−</span>
                                        <span x-text="con"></span>
                                    </li>
                                </template>
                            </ul>

                            <dl class="grid grid-cols-3 gap-1.5 text-xs">
                                <div class="rounded-xl border border-emerald-950/80 bg-[#0A120D]/70 p-2.5">
                                    <dt class="text-[#8EA89D]">Сложность</dt>
                                    <dd class="mt-0.5 font-medium text-[#F3EFEA]" x-text="row.difficulty_label"></dd>
                                </div>
                                <div class="rounded-xl border border-emerald-950/80 bg-[#0A120D]/70 p-2.5">
                                    <dt class="text-[#8EA89D]">Размер</dt>
                                    <dd class="mt-0.5 font-mono tabular-nums text-[#F3EFEA]" x-text="row.adult_size_cm + ' см'"></dd>
                                </div>
                                <div class="rounded-xl border border-emerald-950/80 bg-[#0A120D]/70 p-2.5">
                                    <dt class="text-[#8EA89D]">Живёт</dt>
                                    <dd class="mt-0.5 font-mono tabular-nums text-[#F3EFEA]" x-text="row.lifespan_years + ' ' + plural(row.lifespan_years, 'год', 'года', 'лет')"></dd>
                                </div>
                            </dl>
                        </div>

                        <div class="space-y-2 px-5 pb-5">
                            <template x-if="favoriteIds.includes(row.id)">
                                <p class="rounded-lg border border-rose-800/40 bg-rose-950/60 px-3 py-2 text-center text-sm text-rose-300">
                                    Уже в избранном
                                </p>
                            </template>
                            <template x-if="! favoriteIds.includes(row.id)">
                                <form method="POST" :action="row.toggle_url" x-on:submit.prevent="toggleFavorite($event, row)">
                                    <button type="submit"
                                            class="inline-flex w-full items-center justify-center gap-2 rounded-lg border border-emerald-500/20 bg-[#0D1610] px-3.5 py-2 text-sm text-[#A2B3A8] transition-colors hover:border-emerald-400/30 hover:text-[#F5F2EB]">
                                        <svg class="size-4 fill-none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78Z" />
                                        </svg>
                                        В избранное
                                    </button>
                                </form>
                            </template>
                            <a :href="row.url"
                               class="inline-flex w-full items-center justify-between gap-2 rounded-lg border border-emerald-700/40 bg-emerald-900/40 px-3.5 py-2 text-sm text-emerald-100 transition-colors hover:border-emerald-600 hover:bg-emerald-800">
                                Руководство по уходу
                                <span aria-hidden="true">→</span>
                            </a>
                        </div>
                    </article>
                </template>
            </div>

            <p x-show="results && results.length === 0" class="mt-6 rounded-2xl border border-dashed border-emerald-900/50 bg-[#101A14]/50 px-6 py-12 text-center text-sm text-[#A2B3A8]">
                Не нашли ни одного подходящего вида. Попробуйте ослабить требования.
            </p>
        </section>

        {{-- Фолбэк без JS --}}
        @if ($results && $results->isNotEmpty())
            <noscript class="mt-8 block">
                <div class="rounded-2xl border border-emerald-500/15 bg-[#111D16]/80 p-5 backdrop-blur-md">
                    <h2 class="font-serif text-base text-[#F5F2EB]">Результаты</h2>
                    <ul class="mt-3 divide-y divide-emerald-900/25">
                        @foreach ($results as $row)
                            <li class="flex items-center justify-between gap-3 py-3">
                                <a href="{{ route('species.show', $row['species']) }}" class="text-sm font-medium text-[#F3EFEA] hover:text-emerald-200">
                                    {{ $row['species']->common_name }}
                                </a>
                                <span class="font-mono text-sm tabular-nums text-[#A2B3A8]">{{ $row['score'] }} / 100 · {{ $row['verdict'] }}</span>
                            </li>
                            @if ($row['score'] === 0 && $row['cons'] !== [])
                                <li class="pb-3 text-sm text-[#A2B3A8]">{{ implode(' ', $row['cons']) }}</li>
                            @endif
                        @endforeach
                    </ul>
                </div>
            </noscript>
        @endif
    </div>
@endsection
