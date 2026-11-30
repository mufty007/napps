@php
    $me = auth()->user();
    $title = $conversation->displayTitle($me);
    $other = $conversation->type === 'direct' ? $conversation->members->first(fn ($u) => ! $u->is($me)) : null;
    $placeholder = match ($conversation->type) {
        'channel' => __('Message #:name', ['name' => $title]),
        'direct' => __('Message :name', ['name' => $title]),
        default => __('Message the group'),
    };
    $day = null;
@endphp
<x-layouts.app :title="$title">
    <div class="-mx-4 -mt-6 flex h-[calc(100dvh-4rem-5.5rem)] min-h-[26rem] overflow-hidden border-line bg-white sm:mx-0 sm:mt-0 sm:h-[calc(100dvh-4rem-8rem)] sm:rounded-2xl sm:border lg:h-[calc(100dvh-4rem-4.5rem)]">
        <aside class="hidden w-80 shrink-0 flex-col border-r border-line lg:flex">
            <div class="flex items-center justify-between gap-2 border-b border-line px-4 py-3">
                <a href="{{ route('community.chat.index') }}" class="text-lg font-bold tracking-[-0.02em] text-ink hover:text-brand-700">{{ __('Chat') }}</a>
                <button type="button" x-data x-on:click="document.getElementById('chat-find')?.focus()" class="flex size-11 items-center justify-center rounded-xl text-muted hover:bg-chip hover:text-ink">
                    <x-ui.icon name="square-pen" /><span class="sr-only">{{ __('New message') }}</span>
                </button>
            </div>
            @include('community::chat.partials.sidebar', ['activeId' => $conversation->id])
        </aside>

        <section class="flex min-w-0 flex-1 flex-col"
            x-data="chatRoom({
                id: {{ $conversation->id }},
                pollUrl: @js(route('community.chat.poll', $conversation)),
                sendUrl: @js(route('community.chat.messages', $conversation)),
                photoMaxKb: {{ \Modules\Community\Models\Message::PHOTO_MAX_KB }},
                messages: { tooBig: @js(__('That photo is over 5 MB. Choose a smaller one.')), notImage: @js(__('Choose a JPG, PNG or WebP photo.')), failed: @js(__('The photo did not send. Check your connection and try again.')) },
                labels: { today: @js(__('Today')) },
                lastId: {{ $lastId }},
                seenUpTo: @js($seenUpTo),
                realtime: @js($realtime),
                typing: @js($showTyping),
                me: {{ $me->id }},
            })">
            {{-- Conversation header --}}
            <header class="flex min-h-16 items-center gap-2 border-b border-line px-2 sm:px-4">
                <a href="{{ route('community.chat.index') }}" class="flex size-11 shrink-0 items-center justify-center rounded-xl text-muted hover:bg-chip lg:hidden">
                    <x-ui.icon name="arrow-left" /><span class="sr-only">{{ __('All chats') }}</span>
                </a>
                @if ($other)
                    <x-ui.avatar :user="$other" size="size-9" />
                @else
                    <span class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-600">
                        <x-ui.icon :name="$conversation->type === 'channel' ? 'hash' : 'users'" size="size-[18px]" />
                    </span>
                @endif
                <div class="min-w-0 flex-1">
                    <h1 class="truncate text-base font-bold tracking-[-0.01em] text-ink">{{ $title }}</h1>
                    <p class="truncate text-xs text-muted">
                        <span x-show="! whoIsTyping">
                            @if ($conversation->type === 'channel')
                                {{ trans_choice('Channel · :count member · kept on record|Channel · :count members · kept on record', $conversation->members->count()) }}
                            @elseif ($conversation->type === 'direct')
                                {{ __('Private chat') }}
                            @else
                                {{ trans_choice(':count member|:count members', $conversation->members->count()) }}
                            @endif
                        </span>
                        <span x-show="whoIsTyping" x-cloak class="font-medium text-brand-700" x-text="whoIsTyping + ' ' + @js(__('is typing…'))"></span>
                    </p>
                </div>
                @if ($conversation->type !== 'direct')
                    <div class="hidden shrink-0 items-center -space-x-2 sm:flex" aria-hidden="true">
                        @foreach ($conversation->members->take(3) as $member)
                            <x-ui.avatar :user="$member" size="size-7" />
                        @endforeach
                    </div>
                @endif
            </header>

            {{-- Messages --}}
            <div x-ref="scroller" class="min-h-0 flex-1 overflow-y-auto px-2 py-4 sm:px-4">
                @if ($hasEarlier)
                    <div class="mb-3 text-center">
                        <a href="{{ route('community.chat.show', [$conversation, 'before' => $messages->first()->id]) }}" class="inline-flex min-h-9 items-center rounded-full border border-line bg-white px-3 text-xs font-semibold text-muted hover:text-ink">{{ __('Earlier messages') }}</a>
                    </div>
                @endif
                <ul x-ref="list" aria-live="polite">
                    @forelse ($messages as $message)
                        @php $at = $message->created_at->timezone(config('app.timezone')); @endphp
                        @if ($at->toDateString() !== $day)
                            @php $day = $at->toDateString(); @endphp
                            @include('community::chat.partials.day', ['date' => $at])
                        @endif
                        @include('community::chat.partials.message')
                    @empty
                        <li class="flex flex-col items-center gap-3 px-6 py-12 text-center" data-empty>
                            <span class="grid size-12 place-items-center rounded-2xl bg-brand-50 text-brand-600"><x-ui.icon :name="$conversation->type === 'channel' ? 'hash' : 'message-circle'" size="size-6" /></span>
                            <span class="text-lg font-semibold text-ink">{{ __('This is the start of :name', ['name' => $title]) }}</span>
                            <span class="max-w-sm text-[15px] text-muted">{{ __('Say hello. Messages appear here instantly.') }}</span>
                        </li>
                    @endforelse
                </ul>
                <p x-show="seenLabel" x-cloak x-text="seenLabel" class="mt-1 pr-2 text-right text-[0.7rem] font-medium text-muted"></p>
            </div>

            {{-- Composer --}}
            <form method="POST" action="{{ route('community.chat.messages', $conversation) }}" enctype="multipart/form-data" x-on:submit.prevent="send()" class="px-2 pb-2 sm:px-4 sm:pb-4">
                @csrf
                <p x-show="queued > 0" x-cloak class="mb-2 px-1 text-sm font-medium text-gold" role="status" x-text="queued + ' ' + @js(__('message(s) will send when you are back online.'))"></p>
                <p x-show="error" x-cloak x-text="error" class="mb-2 px-1 text-sm font-medium text-danger" role="alert"></p>
                <div class="rounded-2xl border border-line bg-white transition focus-within:border-brand-600 focus-within:ring-2 focus-within:ring-brand-100">
                    <div x-show="photoUrl" x-cloak class="flex items-center gap-3 border-b border-line p-2">
                        <img x-bind:src="photoUrl" alt="" class="size-14 rounded-lg object-cover">
                        <div class="min-w-0 flex-1 text-sm">
                            <p class="truncate font-semibold text-ink" x-text="photoName"></p>
                            <p class="text-xs text-muted">{{ __('Add a caption, or send the photo on its own.') }}</p>
                        </div>
                        <button type="button" x-on:click="clearPhoto()" class="flex size-11 shrink-0 items-center justify-center rounded-xl text-muted hover:bg-chip hover:text-ink">
                            <x-ui.icon name="x" size="size-4" /><span class="sr-only">{{ __('Remove photo') }}</span>
                        </button>
                    </div>
                    <label for="chat-body" class="sr-only">{{ __('Message') }}</label>
                    <textarea id="chat-body" name="body" rows="1" maxlength="4000" x-ref="input" x-model="draft"
                        x-on:keydown.enter="if (! $event.shiftKey) { $event.preventDefault(); send() }" x-on:input="typed()"
                        class="block max-h-40 min-h-11 w-full resize-none border-0 bg-transparent px-3.5 pb-1 pt-3 text-base text-ink placeholder:text-placeholder focus:ring-0 sm:text-[15px]"
                        placeholder="{{ $placeholder }}"></textarea>
                    <div class="flex items-center gap-1 px-1.5 pb-1.5">
                        <label class="flex size-11 shrink-0 cursor-pointer items-center justify-center rounded-xl text-muted hover:bg-chip hover:text-brand-700 focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-brand-600">
                            <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" class="sr-only" x-ref="photo" x-on:change="pickPhoto($event)">
                            <x-ui.icon name="image-plus" />
                            <span class="sr-only">{{ __('Attach a photo') }}</span>
                        </label>
                        <span class="ml-1 hidden min-w-0 flex-1 truncate text-xs text-placeholder sm:block">{{ __('Enter to send · Shift + Enter for a new line') }}</span>
                        <button type="submit" x-bind:disabled="sending || (! draft.trim() && ! photo)"
                            class="ml-auto flex size-11 shrink-0 items-center justify-center rounded-xl bg-brand-600 text-white transition-colors hover:bg-ink disabled:bg-chip disabled:text-placeholder">
                            <x-ui.icon name="send-horizontal" size="size-[18px]" /><span class="sr-only">{{ __('Send') }}</span>
                        </button>
                    </div>
                </div>
            </form>
        </section>
    </div>

    @include('community::partials.report-modal')
</x-layouts.app>
