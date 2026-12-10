{{-- Grid / table switch for public browse pages. Needs parent `browseLayout` Alpine scope. --}}
<div class="inline-flex items-center rounded-xl border border-line bg-white p-1" role="group" aria-label="{{ __('View') }}">
    <button
        type="button"
        class="inline-flex min-h-9 min-w-11 items-center justify-center gap-1.5 rounded-lg px-3 text-sm font-semibold transition-colors"
        x-bind:class="view === 'grid' ? 'bg-ink text-white' : 'text-muted hover:bg-chip hover:text-ink'"
        x-on:click="setView('grid')"
        x-bind:aria-pressed="(view === 'grid').toString()"
    >
        <x-ui.icon name="layout-grid" size="size-4" />
        <span class="hidden sm:inline">{{ __('Grid') }}</span>
    </button>
    <button
        type="button"
        class="inline-flex min-h-9 min-w-11 items-center justify-center gap-1.5 rounded-lg px-3 text-sm font-semibold transition-colors"
        x-bind:class="view === 'table' ? 'bg-ink text-white' : 'text-muted hover:bg-chip hover:text-ink'"
        x-on:click="setView('table')"
        x-bind:aria-pressed="(view === 'table').toString()"
    >
        <x-ui.icon name="rows-3" size="size-4" />
        <span class="hidden sm:inline">{{ __('Table') }}</span>
    </button>
</div>
