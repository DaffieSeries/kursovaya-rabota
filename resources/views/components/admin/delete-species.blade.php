@props(['species'])

<div x-data="{ confirming: false }" class="inline-flex">
    <button type="button"
            x-show="! confirming"
            x-on:click="confirming = true"
            class="rounded-lg border border-rose-900/50 bg-rose-950/40 px-3 py-1.5 text-xs font-medium text-rose-300/90 transition-colors hover:border-rose-700/60 hover:bg-rose-900/50 hover:text-rose-200">
        Удалить
    </button>

    <form method="POST"
          action="{{ route('admin.species.destroy', $species) }}"
          x-show="confirming"
          x-cloak
          x-on:submit="confirming = false"
          class="flex items-center gap-2"
          aria-label="Подтверждение удаления">
        @csrf
        @method('DELETE')

        <span class="text-xs text-[#A2B3A8]">Точно?</span>

        <button type="submit"
                class="rounded-lg bg-rose-700 px-3 py-1.5 text-xs font-medium text-white transition-colors hover:bg-rose-600">
            Да
        </button>

        <button type="button"
                x-on:click="confirming = false"
                class="rounded-lg px-2 py-1.5 text-xs font-medium text-[#A2B3A8] hover:text-[#F5F2EB]">
            Отмена
        </button>
    </form>
</div>
