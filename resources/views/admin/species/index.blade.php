@extends('layouts.admin')

@section('title', 'Виды')

@section('content')
    <div x-data="{
        search: '',
        matchesTerm(text) {
            const term = this.search.toLowerCase().trim();

            return ! term || text.includes(term);
        },
        noMatches() {
            // Реактивно от search: сравниваем данные строк напрямую, без чтения DOM-состояния.
            const term = this.search.toLowerCase().trim();

            if (! term) {
                return false;
            }

            return [...this.$root.querySelectorAll('tbody tr[data-search]')]
                .every(row => ! row.dataset.search.includes(term));
        },
    }">
        <div class="flex flex-col gap-3 border-b border-emerald-900/30 pb-6 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="font-serif text-3xl leading-tight text-[#F5F2EB]">Виды</h1>
                <p class="mt-1 text-sm text-[#A2B3A8]">Каталог и все сопутствующие параметры содержания.</p>
            </div>

            <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                {{-- Живой поиск по текущей странице таблицы, без перезагрузки. --}}
                <div class="relative w-full sm:w-72">
                    <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-[#8EA89D]" aria-hidden="true">
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round">
                            <circle cx="11" cy="11" r="7" />
                            <path d="m20 20-3.5-3.5" />
                        </svg>
                    </span>

                    <input type="search"
                           id="admin-species-search"
                           x-ref="searchInput"
                           x-model="search"
                           placeholder="Быстрый поиск по названию или латыни..."
                           aria-label="Быстрый поиск видов по названию или латыни"
                           autocomplete="off"
                           class="w-full rounded-xl border border-emerald-900/50 bg-[#0B130E] py-2 pl-9 pr-9 text-sm text-[#F3EFEA] placeholder-stone-500 transition-colors focus:border-amber-500/50 focus:outline-none focus:ring-0 [&::-webkit-search-cancel-button]:appearance-none">

                    <button type="button"
                            x-show="search.length > 0"
                            x-cloak
                            @click="search = ''; $refs.searchInput.focus()"
                            x-ref="searchInput"
                            aria-label="Очистить поиск"
                            class="absolute inset-y-0 right-2 my-auto flex size-6 items-center justify-center rounded-lg text-[#8EA89D] transition-colors hover:bg-emerald-900/40 hover:text-[#F5F2EB] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-500/40">
                        <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                            <path d="m6 6 12 12M18 6 6 18" />
                        </svg>
                    </button>
                </div>

                <a href="{{ route('admin.species.create') }}"
                   class="inline-flex shrink-0 items-center justify-center gap-1.5 rounded-lg border border-amber-500/40 bg-amber-600 px-4 py-2.5 text-sm font-medium text-stone-950 transition-colors hover:bg-amber-500 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-400 focus-visible:ring-offset-2 focus-visible:ring-offset-[#09110C]">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                        <path d="M12 5v14M5 12h14" />
                    </svg>
                    Добавить вид
                </a>
            </div>
        </div>

    @if ($species->isEmpty())
        <div class="mt-8 rounded-2xl border border-dashed border-emerald-900/50 bg-[#101A14]/50 px-6 py-16 text-center backdrop-blur-sm">
            <h2 class="font-serif text-xl text-[#F5F2EB]">В каталоге пока нет видов</h2>
            <p class="mx-auto mt-1 max-w-sm text-sm text-[#A2B3A8]">Добавьте первый вид — вместе с параметрами микроклимата и чек-листом оборудования.</p>
            <a href="{{ route('admin.species.create') }}" class="mt-5 inline-flex items-center justify-center rounded-lg border border-amber-500/40 bg-amber-600 px-4 py-2.5 text-sm font-medium text-stone-950 transition-colors hover:bg-amber-500">
                Добавить вид
            </a>
        </div>
    @else
        <div class="relative mt-6 overflow-hidden rounded-2xl border border-emerald-500/15 bg-[#111D16]/80 shadow-2xl shadow-emerald-950/50 backdrop-blur-md before:absolute before:inset-x-0 before:top-0 before:h-[1px] before:bg-gradient-to-r before:from-transparent before:via-emerald-400/20 before:to-transparent">
            <div class="overflow-x-auto">
                <table class="species-table min-w-full divide-y divide-emerald-900/30 text-sm">
                    <thead class="bg-[#0A120D]/70">
                        <tr>
                            <th scope="col" class="px-4 py-3 text-left text-xs font-medium text-[#8EA89D]">Вид</th>
                            <th scope="col" class="px-4 py-3 text-left text-xs font-medium text-[#8EA89D]">Категория</th>
                            <th scope="col" class="px-4 py-3 text-left text-xs font-medium text-[#8EA89D]">Сложность</th>
                            <th scope="col" class="px-4 py-3 text-right text-xs font-medium text-[#8EA89D]">Оборудование</th>
                            <th scope="col" class="px-4 py-3 text-right text-xs font-medium text-[#8EA89D]">Избранное</th>
                            <th scope="col" class="relative px-4 py-3"><span class="sr-only">Действия</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-emerald-900/25">
                        @forelse ($species as $item)
                            <tr data-search="{{ mb_strtolower($item->common_name.' '.$item->scientific_name) }}"
                                x-show="!search || $el.dataset.search.includes(search.toLowerCase().trim())"
                                x-transition:enter="transition duration-150 ease-out"
                                x-transition:enter-start="opacity-0"
                                x-transition:enter-end="opacity-100"
                                x-transition:leave="transition duration-100 ease-in"
                                x-transition:leave-start="opacity-100"
                                x-transition:leave-end="opacity-0"
                                class="transition-colors hover:bg-emerald-900/15">
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        <span class="flex size-12 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-emerald-900/60 bg-[#0A120D] text-[#8EA89D]/60">
                                            @if ($item->image_path)
                                                <img src="{{ asset('storage/'.$item->image_path) }}"
                                                     alt=""
                                                     loading="lazy"
                                                     class="size-full object-cover">
                                            @else
                                                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" aria-hidden="true">
                                                    <rect x="3" y="4" width="18" height="16" rx="2" />
                                                    <circle cx="9" cy="10" r="1.5" />
                                                    <path d="m4 17 5-4 4 3 3-2 4 3" />
                                                </svg>
                                            @endif
                                        </span>
                                        <span class="min-w-0">
                                            <a href="{{ route('species.show', $item) }}" target="_blank" rel="noopener"
                                               class="block truncate font-medium text-[#F3EFEA] hover:text-emerald-200">{{ $item->common_name }}</a>
                                            <span class="latin-name block truncate text-xs">{{ $item->scientific_name }}</span>
                                            <span class="block truncate font-mono text-[11px] text-[#8EA89D]/60">{{ $item->slug }}</span>
                                        </span>
                                    </div>
                                </td>
                                <td data-label="Категория" class="whitespace-nowrap px-4 py-3 text-[#A2B3A8]">{{ $item->category?->name ?? '—' }}</td>
                                <td data-label="Сложность" class="whitespace-nowrap px-4 py-3">
                                    <x-difficulty-badge :species="$item" />
                                </td>
                                <td data-label="Оборудование" class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-[#A2B3A8]">{{ $item->equipment_count }}</td>
                                <td data-label="Избранное" class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-[#A2B3A8]">{{ $item->favorited_by_count }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-right">
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="{{ route('admin.species.edit', $item) }}"
                                           class="rounded-lg border border-emerald-500/20 bg-[#0D1610] px-3 py-1.5 text-xs font-medium text-[#A2B3A8] transition-colors hover:border-emerald-400/30 hover:text-[#F5F2EB]">
                                            Изменить
                                        </a>

                                        <x-admin.delete-species :species="$item" />
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-14 text-center text-sm text-[#A2B3A8]">
                                    В каталоге пока нет видов.
                                </td>
                            </tr>
                        @endforelse

                        {{-- Пустое состояние живого поиска: видно, когда ни одна строка не подошла. --}}
                        <tr x-show="noMatches()" x-cloak>
                            <td colspan="6" class="px-4 py-14 text-center">
                                <span class="mx-auto flex size-10 items-center justify-center rounded-lg border border-emerald-500/15 bg-[#0A120D]/70 text-[#8EA89D]" aria-hidden="true">
                                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round">
                                        <circle cx="11" cy="11" r="7" />
                                        <path d="m20 20-3.5-3.5" />
                                    </svg>
                                </span>
                                <span class="mt-3 block text-sm text-[#A2B3A8]">
                                    По запросу «<span class="text-[#F3EFEA]" x-text="search"></span>» ничего не найдено
                                </span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-6">
            {{ $species->links() }}
        </div>
    </div>
@endif
@endsection
