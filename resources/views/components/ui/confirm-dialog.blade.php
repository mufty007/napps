{{--
    One confirm dialog for the whole app (Ta'aleem kit). Forms opt in with
    data-confirm="…" (optional data-confirm-title, data-confirm-action,
    data-confirm-tone="danger|brand"). A bottom sheet on phones.
--}}
<div
    x-data="confirmDialog({ title: @js(__('Are you sure?')), action: @js(__('Continue')) })"
    x-show="open"
    x-cloak
    x-on:keydown.escape.window="cancel()"
    class="fixed inset-0 z-[70] flex items-end justify-center p-0 sm:items-center sm:p-4"
    role="alertdialog"
    aria-modal="true"
    aria-labelledby="confirm-dialog-title"
    aria-describedby="confirm-dialog-message"
>
    <div x-show="open" x-transition.opacity class="absolute inset-0 bg-ink/40" x-on:click="cancel()" aria-hidden="true"></div>

    <div
        x-show="open"
        x-transition:enter="transition duration-200 ease-snappy"
        x-transition:enter-start="translate-y-4 opacity-0"
        x-transition:enter-end="translate-y-0 opacity-100"
        x-trap.noscroll="open"
        class="relative w-full max-w-md rounded-t-3xl border border-line bg-white p-6 pb-safe shadow-panel sm:rounded-3xl sm:pb-6"
    >
        <span class="mb-4 grid size-11 place-items-center rounded-2xl" :class="tone === 'brand' ? 'bg-brand-50 text-brand-600' : 'bg-danger-50 text-danger'" aria-hidden="true">
            <x-ui.icon name="triangle-alert" x-show="tone !== 'brand'" />
            <x-ui.icon name="circle-help" x-show="tone === 'brand'" x-cloak />
        </span>
        <h2 id="confirm-dialog-title" class="text-xl font-bold tracking-[-0.02em] text-ink" x-text="title"></h2>
        <p id="confirm-dialog-message" class="mt-2 text-[15px] text-muted" x-show="message" x-text="message"></p>
        <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <x-ui.button variant="ghost" x-on:click="cancel()">{{ __('Cancel') }}</x-ui.button>
            <button
                type="button"
                class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl px-5 text-sm font-semibold text-white transition-colors"
                :class="tone === 'brand' ? 'bg-brand-600 hover:bg-ink' : 'bg-danger hover:bg-danger/90'"
                x-on:click="proceed()"
                x-text="action"
            ></button>
        </div>
    </div>
</div>
