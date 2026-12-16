@extends('layouts.app')

@section('title', 'Избранное')
@section('meta_description', 'Сохранённые виды, смета запуска и быстрый доступ к руководствам по уходу.')
@section('robots', 'noindex')

@section('content')
    <div id="favorites-page"
         x-data="{
             favoriteIds: @js($favorites->pluck('id')),
             budgetById: @js($favorites->mapWithKeys(fn ($species) => [
                 $species->id => (int) $species->equipment->where('pivot.is_mandatory', true)->sum('approx_price_rub'),
             ])),
             itemsById: @js($favorites->mapWithKeys(fn ($species) => [
                 $species->id => $species->equipment->where('pivot.is_mandatory', true)->count(),
             ])),
             removedIds: [],
             get visibleIds() {
                 return this.favoriteIds.filter(id => ! this.removedIds.includes(id));
             },
             get total() {
                 return this.visibleIds.reduce((sum, id) => sum + (this.budgetById[id] ?? 0), 0);
             },
             get equipmentItems() {
                 return this.visibleIds.reduce((sum, id) => sum + (this.itemsById[id] ?? 0), 0);
             },
             remove(id) {
                 if (this.removedIds.includes(id)) {
                     return;
                 }

                 const previous = this.removedIds;
                 this.removedIds = [...this.removedIds, id];

                 const form = this.$refs['remove-' + id];

                 fetch(form.action, {
                     method: 'POST',
                     headers: {
                         'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                         'Accept': 'application/json',
                     },
                     credentials: 'same-origin',
                 })
                     .then(response => {
                         if (! response.ok) {
                             throw new Error('Request failed');
                         }

                         return response.json();
                     })
                     .then(data => {
                         // Запись уже снята с закладки в БД — повторный клик по ней не должен вернуть её обратно.
                         if (data.attached) {
                             this.removedIds = previous;
                         }
                     })
                     .catch(() => {
                         this.removedIds = previous;
                     });
             },
             format(value) {
                 return new Intl.NumberFormat('ru-RU').format(value) + ' ₽';
             },
         }">

        <div class="flex flex-col gap-3 border-b border-emerald-900/30 pb-6 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="font-serif text-sm italic text-[#8EA89D]">Мой список</p>
                <h1 class="mt-1 font-serif text-4xl leading-tight text-[#F5F2EB]">Избранное</h1>
                <p class="mt-2 text-sm text-[#A2B3A8]">
                    Сохранённые виды и ориентировочная стоимость их запуска.
                </p>
            </div>

            <a href="{{ route('species.index') }}"
               class="inline-flex shrink-0 items-center justify-between gap-2 rounded-lg border border-emerald-500/20 bg-[#0D1610] px-3.5 py-2 text-sm text-[#A2B3A8] transition-colors hover:border-emerald-400/30 hover:text-[#F5F2EB]">
                Перейти в каталог
                <span aria-hidden="true">→</span>
            </a>
        </div>

        @if ($favorites->isEmpty())
            <div class="mt-8 rounded-2xl border border-dashed border-emerald-900/50 bg-[#101A14]/50 px-6 py-16 text-center backdrop-blur-sm">
                <span class="mx-auto flex size-12 items-center justify-center rounded-lg border border-emerald-500/15 bg-[#0A120D]/70 text-[#8EA89D]" aria-hidden="true">
                    <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78Z" />
                    </svg>
                </span>
                <h2 class="mt-4 font-serif text-xl text-[#F5F2EB]">Вы пока не добавили ни одного питомца в закладки</h2>
                <p class="mx-auto mt-1 max-w-sm text-sm text-[#A2B3A8]">
                    Откройте каталог или мастер подбора и отметьте виды сердечком.
                </p>
                <a href="{{ route('species.index') }}"
                   class="mt-5 inline-flex items-center justify-center rounded-lg border border-amber-500/40 bg-amber-600 px-4 py-2 text-sm font-medium text-stone-950 transition-colors hover:bg-amber-500">
                    Перейти в каталог
                </a>
            </div>
        @else
            {{-- Смета --}}
            <section class="relative mt-6 overflow-hidden rounded-2xl border border-emerald-500/15 bg-[#111D16]/80 shadow-2xl shadow-emerald-950/50 backdrop-blur-md before:absolute before:inset-x-0 before:top-0 before:h-[1px] before:bg-gradient-to-r before:from-transparent before:via-amber-400/30 before:to-transparent" aria-labelledby="budget-heading">
                <div class="flex flex-col gap-6 p-6 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <h2 id="budget-heading" class="text-sm text-[#A2B3A8]">
                            Ориентировочная стоимость запуска всех выбранных террариумов
                        </h2>
                        <p class="metric-value mt-1 text-4xl" x-text="format(total)">
                            {{ number_format($startBudget, 0, ',', ' ') }} ₽
                        </p>
                        <p class="mt-2 text-sm text-[#A2B3A8]">
                            Только обязательное оборудование:
                            <span class="font-mono tabular-nums text-[#F3EFEA]" x-text="equipmentItems">{{ $equipmentCount }}</span>
                            @plural($equipmentCount, 'позиция', 'позиции', 'позиций')
                            на <span class="font-mono tabular-nums text-[#F3EFEA]" x-text="visibleIds.length">{{ $favorites->count() }}</span>
                            @plural($favorites->count(), 'вид', 'вида', 'видов')
                        </p>
                    </div>

                    <p class="max-w-xs text-xs leading-5 text-[#8EA89D]">
                        Цены ориентировочные и не являются офертой. Полный список оборудования — в карточке каждого вида.
                    </p>
                </div>
                <div class="h-1 bg-emerald-950/60">
                    <div class="h-full bg-gradient-to-r from-emerald-600 to-amber-500 transition-[width] duration-300"
                         :style="`width: ${favoriteIds.length ? (visibleIds.length / favoriteIds.length) * 100 : 0}%`"></div>
                </div>
            </section>

            {{-- Карточки --}}
            <div class="app-species-grid mt-8">
                @foreach ($favorites as $item)
                    <article x-show="! removedIds.includes({{ $item->id }})"
                             class="group relative flex flex-col overflow-hidden rounded-2xl border border-emerald-500/15 bg-[#111D16]/80 shadow-2xl shadow-emerald-950/50 backdrop-blur-md transition-all duration-300 before:absolute before:inset-x-0 before:top-0 before:h-[1px] before:bg-gradient-to-r before:from-transparent before:via-emerald-400/20 before:to-transparent hover:border-emerald-400/30">
                        @if ($item->image_path)
                            <img src="{{ asset('storage/'.$item->image_path) }}" alt="" loading="lazy" class="aspect-[2/1] w-full object-cover">
                        @endif
                        <div class="flex items-start justify-between gap-3 border-b border-emerald-900/30 px-5 py-4">
                            <div class="min-w-0">
                                <p class="text-xs text-[#8EA89D]">{{ $item->category?->name ?? 'Без категории' }}</p>
                                <h3 class="mt-0.5 font-serif text-lg leading-snug text-[#F5F2EB]">
                                    <a href="{{ route('species.show', $item) }}" class="transition-colors hover:text-emerald-200">{{ $item->common_name }}</a>
                                </h3>
                                <p class="latin-name text-sm">{{ $item->scientific_name }}</p>
                            </div>

                            <form method="POST"
                                  action="{{ route('favorites.toggle', $item) }}"
                                  x-ref="remove-{{ $item->id }}"
                                  x-on:submit.prevent="remove({{ $item->id }})"
                                  class="shrink-0">
                                @csrf
                                <button type="submit"
                                        title="Убрать из избранного"
                                        aria-label="Убрать «{{ $item->common_name }}» из избранного"
                                        class="inline-flex size-9 items-center justify-center rounded-lg border border-rose-800/40 bg-rose-950/60 text-rose-300 transition-colors hover:border-rose-600/60 hover:bg-rose-900/60 hover:text-rose-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-rose-500/50 focus-visible:ring-offset-2 focus-visible:ring-offset-[#111D16]">
                                    <svg class="size-4 fill-current" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78Z" />
                                    </svg>
                                </button>
                            </form>
                        </div>

                        <dl class="flex-1 space-y-2.5 px-5 py-4 text-sm">
                            <div class="flex items-baseline justify-between gap-3">
                                <dt class="text-[#A2B3A8]">Сложность</dt>
                                <dd><x-difficulty-badge :species="$item" /></dd>
                            </div>
                            <div class="flex items-baseline justify-between gap-3">
                                <dt class="text-[#A2B3A8]">Активность</dt>
                                <dd class="text-right text-[#F3EFEA]">{{ __('species.activity.'.$item->activity_type) }}</dd>
                            </div>
                            <div class="flex items-baseline justify-between gap-3 border-t border-emerald-900/30 pt-2.5">
                                <dt class="text-[#A2B3A8]">Запуск</dt>
                                <dd class="font-mono tabular-nums text-[#F3EFEA]">{{ number_format($item->equipment->where('pivot.is_mandatory', true)->sum('approx_price_rub'), 0, ',', ' ') }} ₽</dd>
                            </div>
                        </dl>

                        <div class="px-5 pb-5">
                            <a href="{{ route('species.show', $item) }}"
                               class="inline-flex w-full items-center justify-between gap-2 rounded-lg border border-emerald-700/40 bg-emerald-900/40 px-3.5 py-2 text-sm text-emerald-100 transition-colors group-hover:border-emerald-600 hover:bg-emerald-800">
                                Руководство по уходу
                                <span aria-hidden="true">→</span>
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>

            {{-- Пустое состояние после удаления всех карточек без перезагрузки --}}
            <div x-show="visibleIds.length === 0" x-cloak
                 class="mt-8 rounded-2xl border border-dashed border-emerald-900/50 bg-[#101A14]/50 px-6 py-16 text-center backdrop-blur-sm">
                <h2 class="font-serif text-xl text-[#F5F2EB]">Список избранного пуст</h2>
                <p class="mx-auto mt-1 max-w-sm text-sm text-[#A2B3A8]">Вы убрали все виды. Можно вернуться в каталог и выбрать других.</p>
                <a href="{{ route('species.index') }}"
                   class="mt-5 inline-flex items-center justify-center rounded-lg border border-amber-500/40 bg-amber-600 px-4 py-2 text-sm font-medium text-stone-950 transition-colors hover:bg-amber-500">
                    Перейти в каталог
                </a>
            </div>
        @endif
    </div>
@endsection
