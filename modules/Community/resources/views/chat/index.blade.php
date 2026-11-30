<x-layouts.app :title="__('Chat')">
    {{-- Slack-style: conversation list beside the open chat; on phones the list is the page. --}}
    <div class="-mx-4 -mt-6 flex h-[calc(100dvh-4rem-5.5rem)] min-h-[26rem] overflow-hidden border-line bg-white sm:mx-0 sm:mt-0 sm:h-[calc(100dvh-4rem-8rem)] sm:rounded-2xl sm:border lg:h-[calc(100dvh-4rem-4.5rem)]">
        <aside class="flex w-full min-w-0 flex-col lg:w-80 lg:shrink-0 lg:border-r lg:border-line">
            <div class="flex items-center justify-between gap-2 border-b border-line px-4 py-3">
                <div class="min-w-0">
                    <h1 class="text-lg font-bold tracking-[-0.02em] text-ink">{{ __('Chat') }}</h1>
                    <p class="truncate text-xs text-muted">{{ __('Executives cannot read private chats.') }}</p>
                </div>
                <button type="button" x-data x-on:click="document.getElementById('chat-find')?.focus()"
                    class="flex size-11 shrink-0 items-center justify-center rounded-xl text-muted hover:bg-chip hover:text-ink">
                    <x-ui.icon name="square-pen" /><span class="sr-only">{{ __('New message') }}</span>
                </button>
            </div>
            @include('community::chat.partials.sidebar')
        </aside>

        <section class="hidden min-w-0 flex-1 flex-col items-center justify-center gap-3 bg-canvas px-8 text-center lg:flex">
            <span class="grid size-14 place-items-center rounded-2xl bg-brand-50 text-brand-600"><x-ui.icon name="messages-square" size="size-7" /></span>
            <h2 class="text-xl font-bold tracking-[-0.02em] text-ink">{{ __('Pick a conversation') }}</h2>
            <p class="max-w-sm text-[15px] text-muted">{{ __('Channels are kept on record for your chapter or committee. Direct messages are private between you and the other person.') }}</p>
        </section>
    </div>
</x-layouts.app>
