{{--
    Slack-style conversation list: Channels, Groups, Direct messages.
    Needs: $conversations, $unread, $channels. Optional: $activeId, $search, $people.
--}}
@php
    $me = auth()->user();
    $activeId = $activeId ?? null;
    $search = $search ?? '';
    $groups = [
        'channel' => [__('Channels'), $conversations->where('type', 'channel')],
        'group' => [__('Groups'), $conversations->where('type', 'group')],
        'direct' => [__('Direct messages'), $conversations->where('type', 'direct')],
    ];
@endphp
<nav class="flex min-h-0 flex-1 flex-col" aria-label="{{ __('Conversations') }}">
    <div class="border-b border-line p-3">
        <form method="GET" action="{{ route('community.chat.index') }}" role="search" class="relative">
            <label for="chat-find" class="sr-only">{{ __('Find a member to message') }}</label>
            <x-ui.icon name="search" size="size-4" class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-placeholder" />
            <input id="chat-find" name="find" type="search" value="{{ $search }}" placeholder="{{ __('Find a member to message') }}"
                class="field min-h-11 !py-2 pl-10 text-sm">
        </form>
    </div>

    <div class="min-h-0 flex-1 overflow-y-auto px-2 py-3">
        @if (mb_strlen($search) >= 2)
            <p class="px-2 pb-1.5 text-[11px] font-semibold uppercase tracking-[0.12em] text-muted">{{ __('Start a chat') }}</p>
            <ul class="mb-4 space-y-0.5">
                @forelse ($people ?? [] as $person)
                    <li>
                        <form method="POST" action="{{ route('community.chat.direct') }}">
                            @csrf
                            <input type="hidden" name="user_id" value="{{ $person->id }}">
                            <button type="submit" class="flex min-h-11 w-full items-center gap-2.5 rounded-xl px-2 text-left text-sm hover:bg-chip">
                                <x-ui.avatar :user="$person" size="size-7" />
                                <span class="min-w-0 flex-1 truncate font-medium text-ink">{{ $person->name }}</span>
                                <x-ui.icon name="send" size="size-4" class="text-placeholder" />
                            </button>
                        </form>
                    </li>
                @empty
                    <li class="px-2 py-1 text-sm text-muted">{{ __('No members match.') }}</li>
                @endforelse
            </ul>
        @endif

        @foreach ($groups as $type => [$label, $items])
            @continue($items->isEmpty() && ! ($type === 'channel' && $channels->isNotEmpty()))
            <div x-data="{ open: true }" class="mb-3">
                <button type="button" x-on:click="open = ! open" x-bind:aria-expanded="open.toString()"
                    class="flex min-h-9 w-full items-center gap-1 rounded-lg px-2 text-[11px] font-semibold uppercase tracking-[0.12em] text-muted hover:text-ink">
                    <x-ui.icon name="chevron-down" size="size-3.5" class="transition-transform" x-bind:class="open ? '' : '-rotate-90'" />
                    {{ $label }}
                </button>
                <ul x-show="open" class="space-y-0.5">
                    @foreach ($items as $conversation)
                        @php
                            $count = $unread[$conversation->id] ?? 0;
                            $active = $conversation->id === $activeId;
                            $other = $type === 'direct' ? $conversation->members->first(fn ($u) => ! $u->is($me)) : null;
                        @endphp
                        <li>
                            <a href="{{ route('community.chat.show', $conversation) }}" @if ($active) aria-current="page" @endif
                                @class([
                                    'flex min-h-10 items-center gap-2.5 rounded-xl px-2 text-[15px] transition-colors',
                                    'bg-brand-50 text-brand-700' => $active,
                                    'text-ink hover:bg-chip' => ! $active,
                                ])>
                                @if ($other)
                                    <x-ui.avatar :user="$other" size="size-6" class="!ring-0" />
                                @else
                                    <span @class(['flex size-6 shrink-0 items-center justify-center', 'text-brand-600' => $active, 'text-placeholder' => ! $active])>
                                        <x-ui.icon :name="$type === 'channel' ? 'hash' : 'users'" size="size-4" />
                                    </span>
                                @endif
                                <span @class(['min-w-0 flex-1 truncate', 'font-semibold' => $count > 0 || $active, 'text-muted' => $count === 0 && ! $active])>{{ $conversation->displayTitle($me) }}</span>
                                @if ($count > 0 && ! $active)
                                    <span class="flex min-w-5 shrink-0 items-center justify-center rounded-full bg-brand-600 px-1.5 text-[0.7rem] font-bold leading-5 text-white tabular">{{ $count > 99 ? '99+' : $count }}<span class="sr-only"> {{ __('unread') }}</span></span>
                                @endif
                            </a>
                        </li>
                    @endforeach
                    @if ($type === 'channel')
                        @foreach ($channels as $space)
                            <li>
                                <a href="{{ route('community.chat.channel', $space) }}" class="flex min-h-10 items-center gap-2.5 rounded-xl px-2 text-[15px] text-muted hover:bg-chip hover:text-ink">
                                    <span class="flex size-6 shrink-0 items-center justify-center text-placeholder"><x-ui.icon name="hash" size="size-4" /></span>
                                    <span class="min-w-0 flex-1 truncate">{{ $space->name }}</span>
                                    <span class="shrink-0 text-xs font-semibold text-brand-600">{{ __('Join') }}</span>
                                </a>
                            </li>
                        @endforeach
                    @endif
                </ul>
            </div>
        @endforeach

        @if ($conversations->isEmpty() && $channels->isEmpty() && mb_strlen($search) < 2)
            <p class="px-2 py-6 text-center text-sm text-muted">{{ __('No chats yet. Find a member above to start one.') }}</p>
        @endif
    </div>
</nav>
