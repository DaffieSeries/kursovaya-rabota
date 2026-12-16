@php
    /*
     * Небольшая шапка навигации, которой пользуется стандартная пагинация Laravel
     * (vendor/laravel/framework/.../pagination/tailwind.blade.php).
     * Наследует текущий компонент, поэтому тема (Tailwind v4, единый радиус) остаётся прежней.
     */
@endphp

<nav role="navigation" aria-label="Пагинация" class="flex justify-end border-t border-emerald-900/30 pt-6">
    @if ($paginator->hasPages())
        <div class="flex items-center gap-2">
            @if ($paginator->onFirstPage())
                <span aria-disabled="true" class="inline-flex size-9 items-center justify-center rounded-lg border border-emerald-900/40 text-[#8EA89D]/40">
                    <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M12.79 5.23a.75.75 0 0 1-.02 1.06L8.832 10l3.938 3.71a.75.75 0 1 1-1.04 1.08l-4.5-4.25a.75.75 0 0 1 0-1.08l4.5-4.25a.75.75 0 0 1 1.06.02Z" clip-rule="evenodd" /></svg>
                    <span class="sr-only">Назад</span>
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="inline-flex size-9 items-center justify-center rounded-lg border border-emerald-500/15 bg-[#101A14]/70 text-[#A2B3A8] transition-colors hover:border-emerald-400/30 hover:text-[#F5F2EB]">
                    <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M12.79 5.23a.75.75 0 0 1-.02 1.06L8.832 10l3.938 3.71a.75.75 0 1 1-1.04 1.08l-4.5-4.25a.75.75 0 0 1 0-1.08l4.5-4.25a.75.75 0 0 1 1.06.02Z" clip-rule="evenodd" /></svg>
                    <span class="sr-only">Назад</span>
                </a>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="inline-flex size-9 items-center justify-center text-sm text-[#8EA89D]/60" aria-disabled="true">{{ $element }}</span>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span aria-current="page" class="inline-flex size-9 items-center justify-center rounded-lg border border-emerald-500/60 bg-emerald-800/80 text-sm font-medium text-white shadow-inner shadow-emerald-950/60">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" class="inline-flex size-9 items-center justify-center rounded-lg border border-emerald-500/15 bg-[#101A14]/70 text-sm text-[#A2B3A8] transition-colors hover:border-emerald-400/30 hover:text-[#F5F2EB]" aria-label="Страница {{ $page }}">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->onLastPage())
                <span aria-disabled="true" class="inline-flex size-9 items-center justify-center rounded-lg border border-emerald-900/40 text-[#8EA89D]/40">
                    <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M7.21 14.77a.75.75 0 0 1 .02-1.06L11.168 10 7.23 6.29a.75.75 0 1 1 1.04-1.08l4.5 4.25a.75.75 0 0 1 0 1.08l-4.5 4.25a.75.75 0 0 1-1.06-.02Z" clip-rule="evenodd" /></svg>
                    <span class="sr-only">Вперёд</span>
                </span>
            @else
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="inline-flex size-9 items-center justify-center rounded-lg border border-emerald-500/15 bg-[#101A14]/70 text-[#A2B3A8] transition-colors hover:border-emerald-400/30 hover:text-[#F5F2EB]">
                    <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M7.21 14.77a.75.75 0 0 1 .02-1.06L11.168 10 7.23 6.29a.75.75 0 1 1 1.04-1.08l4.5 4.25a.75.75 0 0 1 0 1.08l-4.5 4.25a.75.75 0 0 1-1.06-.02Z" clip-rule="evenodd" /></svg>
                    <span class="sr-only">Вперёд</span>
                </a>
            @endif
        </div>
    @endif
</nav>
