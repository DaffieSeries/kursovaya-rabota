<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#09110C">

    <title>@hasSection('title')@yield('title') — ТерраГайд@else ТерраГайд — справочник кипера@endif</title>

    <meta name="description" content="@yield('meta_description', 'ТерраГайд — справочник по содержанию рептилий и амфибий: параметры микроклимата, рацион и стартовый комплект оборудования.')">

    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicon-16x16.png') }}">
    <link rel="apple-touch-icon" sizes="192x192" href="{{ asset('apple-touch-icon.png') }}">

    @stack('preloads')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="relative flex min-h-screen flex-col bg-[#09110C] text-[#F3EFEA] antialiased">

    {{-- Свет сквозь кроны: тёплое янтарное пятно сверху и зелень снизу справа. --}}
    <div class="pointer-events-none absolute inset-0 -z-10 overflow-hidden" aria-hidden="true">
        <div class="absolute -top-40 left-1/2 h-[520px] w-[820px] -translate-x-1/2 rounded-full bg-amber-600/10 blur-[130px]"></div>
        <div class="absolute -right-40 bottom-[-220px] h-[560px] w-[640px] rounded-full bg-emerald-600/10 blur-[150px]"></div>
        <div class="absolute left-[-160px] top-1/3 h-[380px] w-[380px] rounded-full bg-teal-800/10 blur-[140px]"></div>
    </div>

    <header class="app-header sticky top-0 z-30 shrink-0 border-b border-emerald-900/20 bg-[#09110C]/80 backdrop-blur-md">
        <div x-data="{ menu: false }">
        <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
            <a href="{{ route('home') }}" class="group flex shrink-0 items-center gap-2.5" aria-label="ТерраГайд — на главную">
                <img src="{{ asset('images/logo-mark.png') }}"
                     alt="ТерраГайд"
                     width="40"
                     height="40"
                     class="w-10 h-10 shrink-0 object-contain drop-shadow-[0_0_12px_rgba(16,185,129,0.3)]">
                <span class="flex flex-col justify-center leading-none">
                    <span class="font-serif text-[18px] leading-none text-[#F5F2EB]">ТерраГайд</span>
                    <span class="mt-1 font-serif text-[12px] italic leading-none text-[#8EA89D]">справочник кипера</span>
                </span>
            </a>

            <nav aria-label="Основная навигация" class="hidden items-center gap-1 lg:flex">
                <a href="{{ route('species.index') }}"
                   @class([
                       'rounded-lg px-3 py-2 text-sm transition-colors',
                       'bg-emerald-900/50 font-medium text-emerald-100 ring-1 ring-inset ring-emerald-500/20' => request()->routeIs('species.*'),
                       'text-[#A2B3A8] hover:bg-emerald-900/30 hover:text-[#F5F2EB]' => ! request()->routeIs('species.*'),
                   ])
                   @if (request()->routeIs('species.*')) aria-current="page" @endif>
                    Каталог
                </a>
                <a href="{{ route('wizard.index') }}"
                   @class([
                       'inline-flex items-center gap-1.5 rounded-lg px-3 py-2 text-sm transition-colors',
                       'bg-emerald-800/80 font-medium text-white shadow-inner shadow-emerald-950/50 ring-1 ring-inset ring-emerald-500/40' => request()->routeIs('wizard.*'),
                       'text-[#A2B3A8] hover:bg-emerald-900/30 hover:text-[#F5F2EB]' => ! request()->routeIs('wizard.*'),
                   ])
                   @if (request()->routeIs('wizard.*')) aria-current="page" @endif>
                    Подобрать питомца
                </a>
                <a href="{{ route('rules.index') }}"
                   @class([
                       'rounded-lg px-3 py-2 text-sm transition-colors',
                       'bg-emerald-900/50 font-medium text-emerald-100 ring-1 ring-inset ring-emerald-500/20' => request()->routeIs('rules.*'),
                       'text-[#A2B3A8] hover:bg-emerald-900/30 hover:text-[#F5F2EB]' => ! request()->routeIs('rules.*'),
                   ])
                   @if (request()->routeIs('rules.*')) aria-current="page" @endif>
                    Кодекс кипера
                </a>
                <a href="{{ route('favorites.index') }}"
                   @class([
                       'rounded-lg px-3 py-2 text-sm transition-colors',
                       'bg-emerald-900/50 font-medium text-emerald-100 ring-1 ring-inset ring-emerald-500/20' => request()->routeIs('favorites.*'),
                       'text-[#A2B3A8] hover:bg-emerald-900/30 hover:text-[#F5F2EB]' => ! request()->routeIs('favorites.*'),
                   ])
                   @if (request()->routeIs('favorites.*')) aria-current="page" @endif>
                    Избранное
                </a>
            </nav>

            <div class="flex items-center gap-2">
                @if (auth()->check() && auth()->user()->is_admin)
                    <a href="{{ route('admin.species.index') }}"
                       class="hidden items-center gap-1.5 rounded-lg border border-amber-700/40 bg-amber-950/60 px-2.5 py-1.5 text-xs font-medium text-amber-300 transition-colors hover:bg-amber-900/50 hover:text-amber-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-500/40 sm:inline-flex"
                       title="Панель управления каталогом">
                        <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 3 4.5 6v5.5c0 4.3 3.1 8.3 7.5 9.5 4.4-1.2 7.5-5.2 7.5-9.5V6L12 3Z" />
                            <path d="m9 12 2 2 4-4" />
                        </svg>
                        Админка
                    </a>
                @endif

                <a href="{{ route('wizard.index') }}"
                   class="inline-flex size-9 items-center justify-center rounded-lg border border-emerald-500/15 bg-emerald-950/40 text-[#A2B3A8] transition-colors hover:border-emerald-400/30 hover:text-emerald-200 lg:hidden"
                   aria-label="Подобрать питомца">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 3v2M12 19v2M5 12H3M21 12h-2M6.3 6.3 4.9 4.9M19.1 19.1l-1.4-1.4M6.3 17.7l-1.4 1.4M19.1 4.9l-1.4 1.4" />
                        <circle cx="12" cy="12" r="4" />
                    </svg>
                </a>

                <a href="{{ route('favorites.index') }}"
                   class="inline-flex size-9 items-center justify-center rounded-lg border border-emerald-500/15 bg-emerald-950/40 text-[#A2B3A8] transition-colors hover:border-emerald-400/30 hover:text-emerald-200 lg:hidden"
                   aria-label="Избранное">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78Z" />
                    </svg>
                </a>

                @auth
                    {{-- Имя без обрезки: служебное «Обычный пользователь» заменяем на нейтральное «Пользователь». --}}
                    @php
                        $displayName = in_array(mb_strtolower(trim(auth()->user()->name)), ['обычный пользователь', 'обычный'], true)
                            ? 'Пользователь'
                            : auth()->user()->name;
                    @endphp
                    <form method="POST" action="{{ route('logout') }}" class="hidden lg:block">
                        @csrf
                        <button type="submit"
                                class="flex items-center gap-2 rounded-lg border border-transparent px-2 py-1.5 text-sm text-[#A2B3A8] transition-colors hover:border-emerald-500/15 hover:bg-emerald-900/30 hover:text-[#F5F2EB]">
                            <span class="hidden whitespace-nowrap lg:inline">{{ $displayName }}</span>
                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9" />
                            </svg>
                            <span class="sr-only">Выйти</span>
                        </button>
                    </form>
                @else
                    <a href="{{ route('login') }}"
                       class="hidden rounded-lg border border-amber-600/50 bg-amber-600 px-3.5 py-2 text-sm font-medium text-stone-950 transition-colors hover:bg-amber-500 lg:inline-flex">
                        Войти
                    </a>
                @endauth

                <button type="button"
                        x-on:click="menu = ! menu"
                        :aria-expanded="menu.toString()"
                        aria-controls="mobile-nav"
                        class="inline-flex size-9 items-center justify-center rounded-lg border border-emerald-500/15 bg-emerald-950/40 text-[#A2B3A8] transition-colors hover:text-[#F5F2EB] lg:hidden"
                        aria-label="Меню">
                    <svg class="size-4" x-show="! menu" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" aria-hidden="true">
                        <path d="M4 7h16M4 12h16M4 17h16" />
                    </svg>
                    <svg class="size-4" x-show="menu" x-cloak viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" aria-hidden="true">
                        <path d="m6 6 12 12M18 6 6 18" />
                    </svg>
                </button>
            </div>
        </div>

        {{-- Мобильное меню --}}
        <div id="mobile-nav" x-cloak
             x-show="menu"
             x-transition:enter="transition duration-150 ease-out"
             x-transition:enter-start="opacity-0 -translate-y-1"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition duration-100 ease-in"
             x-transition:leave-end="opacity-0"
             class="border-t border-emerald-900/30 bg-[#09110C]/95 backdrop-blur-md lg:hidden">
            <nav aria-label="Мобильная навигация" class="mx-auto flex max-w-7xl flex-col gap-1 px-4 py-3 sm:px-6">
                <a href="{{ route('species.index') }}" class="rounded-lg px-3 py-2 text-sm text-[#A2B3A8] hover:bg-emerald-900/30 hover:text-[#F5F2EB]">Каталог</a>
                <a href="{{ route('wizard.index') }}" class="rounded-lg px-3 py-2 text-sm text-[#A2B3A8] hover:bg-emerald-900/30 hover:text-[#F5F2EB]">Подобрать питомца</a>
                <a href="{{ route('rules.index') }}" class="rounded-lg px-3 py-2 text-sm text-[#A2B3A8] hover:bg-emerald-900/30 hover:text-[#F5F2EB]">Кодекс кипера</a>
                <a href="{{ route('favorites.index') }}" class="rounded-lg px-3 py-2 text-sm text-[#A2B3A8] hover:bg-emerald-900/30 hover:text-[#F5F2EB]">Избранное</a>

                @if (auth()->check() && auth()->user()->is_admin)
                    <a href="{{ route('admin.species.index') }}"
                       class="mt-1 inline-flex items-center gap-1.5 rounded-lg border border-amber-700/40 bg-amber-950/60 px-3 py-2 text-sm font-medium text-amber-300">
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 3 4.5 6v5.5c0 4.3 3.1 8.3 7.5 9.5 4.4-1.2 7.5-5.2 7.5-9.5V6L12 3Z" />
                            <path d="m9 12 2 2 4-4" />
                        </svg>
                        Панель управления
                    </a>
                @endif

                <div class="mt-2 border-t border-emerald-900/30 pt-2">
                    @auth
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="w-full rounded-lg px-3 py-2 text-left text-sm text-[#A2B3A8] hover:bg-emerald-900/30 hover:text-[#F5F2EB]">
                                Выйти · {{ $displayName }}
                            </button>
                        </form>
                    @else
                        <a href="{{ route('login') }}" class="block rounded-lg border border-amber-600/50 bg-amber-600 px-3 py-2 text-center text-sm font-medium text-stone-950 transition-colors hover:bg-amber-500">Войти</a>
                    @endauth
                </div>
            </nav>
        </div>
        </div>
    </header>

    <main class="relative mx-auto w-full max-w-7xl flex-1 px-4 py-8 sm:px-6 sm:py-10 lg:px-8">
        @if (session('status'))
            <div role="status" class="mb-6 flex items-start gap-2 rounded-lg border border-emerald-500/25 bg-emerald-900/30 px-4 py-3 text-sm text-emerald-100 shadow-lg shadow-emerald-950/30 backdrop-blur-sm">
                <svg class="mt-0.5 size-4 shrink-0 text-emerald-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M20 6 9 17l-5-5" />
                </svg>
                {{ session('status') }}
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="app-footer mt-6 shrink-0 border-t border-emerald-900/20 bg-[#080F0A]/60">
        <div class="mx-auto flex max-w-7xl flex-col gap-4 px-4 py-8 sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8">
            <div class="flex items-center gap-2.5">
                <span class="font-serif text-[15px] italic text-[#8EA89D]" aria-hidden="true">Terra</span>
                <span class="text-sm text-[#A2B3A8]">&copy; {{ now()->year }} ТерраГайд. Справочник по содержанию рептилий и амфибий.</span>
            </div>
            <p class="flex items-center gap-4 text-sm text-[#A2B3A8]/80">
                <a href="{{ route('wizard.index') }}" class="transition-colors hover:text-[#F5F2EB]">Мастер подбора</a>
                <span aria-hidden="true" class="text-emerald-900">·</span>
                <a href="https://github.com/DaffieSeries/kursovaya-rabota" class="transition-colors hover:text-[#F5F2EB]" rel="noopener" target="_blank">Исходный код</a>
            </p>
        </div>
    </footer>

</body>
</html>
