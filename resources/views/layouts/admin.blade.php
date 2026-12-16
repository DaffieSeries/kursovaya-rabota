<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#09110C">

    <title>@hasSection('title')@yield('title') — Админка ТерраГайд@else Админка — ТерраГайд@endif</title>

    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
    <link rel="apple-touch-icon" sizes="192x192" href="{{ asset('apple-touch-icon.png') }}">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="relative flex min-h-screen flex-col bg-[#09110C] text-[#F3EFEA] antialiased">

    {{-- Фоновые свечения: то же стекло террариума, что и на публичной части. --}}
    <div class="pointer-events-none absolute inset-0 -z-10 overflow-hidden" aria-hidden="true">
        <div class="absolute -top-40 left-1/2 h-[440px] w-[720px] -translate-x-1/2 rounded-full bg-amber-600/10 blur-[130px]"></div>
        <div class="absolute -right-40 bottom-[-200px] h-[480px] w-[560px] rounded-full bg-emerald-600/10 blur-[150px]"></div>
    </div>

    <header class="admin-header shrink-0 border-b border-emerald-900/20 bg-[#09110C]/80 backdrop-blur-md">
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-2 px-4 py-3 sm:px-6 lg:px-8">
            <div class="flex items-center gap-6">
                <a href="{{ route('admin.species.index') }}" class="flex items-center gap-2.5" aria-label="ТерраГайд — админка">
                    <img src="{{ asset('images/logo-mark.png') }}"
                         alt="ТерраГайд"
                         width="40"
                         height="40"
                         class="w-10 h-10 shrink-0 object-contain drop-shadow-[0_0_12px_rgba(16,185,129,0.3)]">
                    <span class="flex items-center gap-2 leading-none">
                        <span class="font-serif text-base leading-none text-[#F5F2EB]">ТерраГайд</span>
                        <span class="hidden sm:inline rounded-lg border border-emerald-500/20 bg-emerald-950/60 px-1.5 py-0.5 text-[11px] font-medium leading-none text-emerald-300">Админка</span>
                    </span>
                </a>

                <nav aria-label="Разделы админки" class="hidden items-center gap-1 md:flex">
                    <a href="{{ route('admin.species.index') }}"
                       @class([
                           'rounded-lg px-3 py-1.5 text-sm font-medium transition-colors',
                           'bg-emerald-900/50 text-emerald-100 ring-1 ring-inset ring-emerald-500/20' => request()->routeIs('admin.species.*'),
                           'text-[#A2B3A8] hover:bg-emerald-900/30 hover:text-[#F5F2EB]' => ! request()->routeIs('admin.species.*'),
                       ])
                       @if (request()->routeIs('admin.species.*')) aria-current="page" @endif>
                        Виды
                    </a>
                </nav>
            </div>

            <div class="flex items-center gap-2">
                <a href="{{ route('species.index') }}"
                   class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-500/20 bg-[#0D1610] px-3 py-1.5 text-sm font-medium text-[#A2B3A8] transition-colors hover:border-emerald-400/30 hover:text-[#F5F2EB]">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M15 18l-6-6 6-6" />
                    </svg>
                    На сайт
                </a>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="rounded-lg border border-emerald-500/15 px-3 py-1.5 text-sm font-medium text-[#A2B3A8] transition-colors hover:border-emerald-400/30 hover:text-[#F5F2EB]">
                        <span class="hidden sm:inline">{{ auth()->user()->name }} · </span>Выйти
                    </button>
                </form>
            </div>
        </div>
    </header>

    <main class="relative mx-auto w-full max-w-7xl flex-1 px-4 py-8 sm:px-6 lg:px-8">
        @if (session('status'))
            <div role="status" class="mb-6 flex items-start gap-2 rounded-lg border border-emerald-500/25 bg-emerald-900/30 px-4 py-3 text-sm text-emerald-100">
                <svg class="mt-0.5 size-4 shrink-0 text-emerald-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M20 6 9 17l-5-5" />
                </svg>
                {{ session('status') }}
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="mt-12 shrink-0 border-t border-emerald-900/20 bg-[#080F0A]/60">
        <div class="mx-auto flex max-w-7xl flex-col gap-2 px-4 py-5 text-xs text-[#8EA89D] sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8">
            <p>&copy; {{ now()->year }} ТерраГайд · панель управления</p>
            <p>Laravel {{ app()->version() }}</p>
        </div>
    </footer>

</body>
</html>
