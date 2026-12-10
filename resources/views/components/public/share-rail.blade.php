@props(['url', 'title'])
{{--
    Floating share actions for article pages (Mobbin / Quartz / NYT inspired).
    Icons sit on the right, grow on hover, and open a floating panel on click.
--}}
<div
    class="relative"
    x-data="shareLink({ url: @js($url), title: @js($title) })"
    @keydown.escape.window="panel = false"
>
    <div class="flex flex-col items-center gap-2">
        <p class="mb-1 text-[10px] font-semibold tracking-kicker text-muted uppercase">{{ __('Share') }}</p>

        <button
            type="button"
            class="group inline-flex size-11 items-center justify-center rounded-full border border-line bg-white text-ink shadow-sm transition duration-200 hover:-translate-y-0.5 hover:border-brand-200 hover:bg-brand-50 hover:text-brand-700 hover:shadow-card focus-visible:outline-none"
            x-on:click="panel = ! panel"
            x-bind:aria-expanded="panel.toString()"
            aria-controls="share-panel"
        >
            <x-ui.icon name="share-2" size="size-4" class="transition-transform duration-200 group-hover:scale-110" />
            <span class="sr-only">{{ __('Share options') }}</span>
        </button>

        <a
            href="https://wa.me/?text={{ rawurlencode($title.' '.$url) }}"
            class="group inline-flex size-11 items-center justify-center rounded-full border border-line bg-white text-ink shadow-sm transition duration-200 hover:-translate-y-0.5 hover:border-brand-200 hover:bg-brand-50 hover:text-brand-700 hover:shadow-card"
            target="_blank"
            rel="noopener"
            data-no-nav
        >
            <x-ui.icon name="message-circle" size="size-4" class="transition-transform duration-200 group-hover:scale-110" />
            <span class="sr-only">WhatsApp</span>
        </a>

        <button
            type="button"
            class="group inline-flex size-11 items-center justify-center rounded-full border border-line bg-white text-ink shadow-sm transition duration-200 hover:-translate-y-0.5 hover:border-brand-200 hover:bg-brand-50 hover:text-brand-700 hover:shadow-card"
            x-on:click="copy()"
        >
            <x-ui.icon name="link-2" size="size-4" class="transition-transform duration-200 group-hover:scale-110" x-show="! copied" />
            <x-ui.icon name="check" size="size-4" class="text-brand-700" x-cloak x-show="copied" />
            <span class="sr-only" x-text="copied ? @js(__('Copied')) : @js(__('Copy link'))"></span>
        </button>

        <a
            href="mailto:?subject={{ rawurlencode($title) }}&body={{ rawurlencode($url) }}"
            class="group inline-flex size-11 items-center justify-center rounded-full border border-line bg-white text-ink shadow-sm transition duration-200 hover:-translate-y-0.5 hover:border-brand-200 hover:bg-brand-50 hover:text-brand-700 hover:shadow-card"
            data-no-nav
        >
            <x-ui.icon name="mail" size="size-4" class="transition-transform duration-200 group-hover:scale-110" />
            <span class="sr-only">{{ __('Email') }}</span>
        </a>
    </div>

    <div
        id="share-panel"
        class="absolute top-8 right-full z-20 mr-3 w-56 origin-top-right rounded-2xl border border-line bg-white p-2 shadow-float"
        x-cloak
        x-show="panel"
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0 translate-x-1 scale-95"
        x-transition:enter-end="opacity-100 translate-x-0 scale-100"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100 scale-100"
        x-transition:leave-end="opacity-0 scale-95"
        x-on:click.outside="panel = false"
        role="menu"
    >
        <button type="button" class="flex w-full min-h-11 items-center gap-3 rounded-xl px-3 text-sm font-medium text-ink hover:bg-chip" role="menuitem" x-on:click="share(); panel = false">
            <x-ui.icon name="share-2" size="size-4" class="text-muted" />{{ __('Share via device') }}
        </button>
        <button type="button" class="flex w-full min-h-11 items-center gap-3 rounded-xl px-3 text-sm font-medium text-ink hover:bg-chip" role="menuitem" x-on:click="copy(); panel = false">
            <x-ui.icon name="link-2" size="size-4" class="text-muted" />{{ __('Copy link') }}
        </button>
        <a href="https://wa.me/?text={{ rawurlencode($title.' '.$url) }}" class="flex w-full min-h-11 items-center gap-3 rounded-xl px-3 text-sm font-medium text-ink hover:bg-chip" role="menuitem" target="_blank" rel="noopener" data-no-nav x-on:click="panel = false">
            <x-ui.icon name="message-circle" size="size-4" class="text-muted" />WhatsApp
        </a>
        <a href="https://twitter.com/intent/tweet?url={{ rawurlencode($url) }}&text={{ rawurlencode($title) }}" class="flex w-full min-h-11 items-center gap-3 rounded-xl px-3 text-sm font-medium text-ink hover:bg-chip" role="menuitem" target="_blank" rel="noopener" data-no-nav x-on:click="panel = false">
            <x-ui.icon name="twitter" size="size-4" class="text-muted" />{{ __('Post on X') }}
        </a>
    </div>
</div>
