@props(['species', 'favoriteIds' => [], 'title' => 'В избранное'])

@php
    $isFavorited = in_array($species->id, $favoriteIds, true);
    $isCompact = isset($compact);
    $isIcon = isset($icon);

    $baseClass = 'inline-flex items-center justify-center gap-2 rounded-lg transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500/60 focus-visible:ring-offset-2 focus-visible:ring-offset-[#09110C]';

    if ($isIcon) {
        // Тихая иконка без рамки: цвет текста — единственный индикатор состояния.
        $baseClass .= ' size-8 -m-1 p-1';
        $stateClass = "favorited ? 'text-rose-300 hover:text-rose-200' : 'text-[#8EA89D] hover:text-[#F5F2EB]'";
    } else {
        $baseClass .= ' border';
        $baseClass .= $isCompact ? ' size-9' : ' px-3 py-2 text-sm font-medium';
        $stateClass = "favorited ? 'border-rose-800/50 bg-rose-950/60 text-rose-300' : 'border-emerald-500/15 bg-[#101A14]/70 text-[#A2B3A8] hover:border-emerald-400/30 hover:text-[#F5F2EB]'";
    }
@endphp

@auth
    <form method="POST"
          action="{{ route('favorites.toggle', $species) }}"
          x-data="{
              favorited: @js($isFavorited),
              busy: false,
              get label() {
                  return this.favorited ? 'В избранном' : '{{ $isIcon ? 'В закладки' : $title }}';
              },
              async toggle() {
                  if (this.busy) {
                      return;
                  }

                  this.busy = true;
                  this.favorited = ! this.favorited;

                  try {
                      const response = await fetch(this.$root.action, {
                          method: 'POST',
                          headers: {
                              'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                              'Accept': 'application/json',
                              'X-Requested-With': 'XMLHttpRequest',
                          },
                          credentials: 'same-origin',
                      });

                      if (response.status === 401 || response.status === 419) {
                          window.location.href = '{{ route('login') }}';

                          return;
                      }

                      if (! response.ok) {
                          throw new Error('Request failed');
                      }

                      const data = await response.json();
                      this.favorited = Boolean(data.attached);

                      window.dispatchEvent(new CustomEvent('favorite-toggled', {
                          detail: {
                              speciesId: @js($species->id),
                              attached: this.favorited,
                              favoritesCount: data.favorites_count,
                          },
                      }));
                  } catch (error) {
                      this.favorited = ! this.favorited;
                  } finally {
                      this.busy = false;
                  }
              },
          }"
          x-on:submit.prevent="toggle()">
        <button type="submit"
                :aria-pressed="favorited.toString()"
                :aria-label="label"
                :title="label"
                :class="{{ $stateClass }}"
                class="{{ $baseClass }}">
            <svg class="size-4 transition-colors"
                 :class="favorited ? 'fill-current' : 'fill-none'"
                 viewBox="0 0 24 24"
                 stroke="currentColor"
                 stroke-width="1.75"
                 stroke-linecap="round"
                 stroke-linejoin="round"
                 aria-hidden="true">
                <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78Z" />
            </svg>
            @if ($isIcon)
                <span x-text="label" aria-hidden="true">В закладки</span>
            @elseif (! $isCompact)
                <span x-text="label">В избранное</span>
            @endif
        </button>
    </form>
@else
    <a href="{{ route('login') }}"
       title="Войдите, чтобы сохранять виды"
       aria-label="Войдите, чтобы сохранять виды"
       class="{{ $baseClass }} {{ $isIcon ? 'text-[#8EA89D] hover:text-[#F5F2EB]' : 'border-emerald-500/15 bg-[#101A14]/70 text-[#A2B3A8] hover:border-emerald-400/30 hover:text-[#F5F2EB]' }}">
        <svg class="size-4 fill-none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78Z" />
        </svg>
        @if ($isIcon)
            <span aria-hidden="true">В закладки</span>
        @elseif (! $isCompact)
            В избранное
        @endif
    </a>
@endauth
