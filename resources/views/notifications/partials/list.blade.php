<div data-ajax-results>
    <x-ui.status-tabs variant="segmented" class="mb-4" :label="__('Show')" :active="$filter" :tabs="[
        'all' => ['label' => __('All'), 'href' => route('notifications.index'), 'ajax' => true],
        'unread' => ['label' => __('Unread'), 'count' => $unreadCount ?: null, 'href' => route('notifications.index', ['filter' => 'unread']), 'ajax' => true],
    ]" />

    <x-ui.card :padding="$notifications->isEmpty()">
        @if ($notifications->isEmpty())
            <x-ui.empty-state icon="bell" :title="$filter === 'unread' ? __('Nothing unread') : __('No notifications yet')" :description="__('When someone replies to you, messages you or answers your question, it shows here.')" />
        @else
            <ul class="divide-y divide-line">
                @foreach ($notifications as $notification)
                    @php $data = $notification->data; @endphp
                    <li>
                        <a href="{{ route('notifications.open', $notification->id) }}" @class(['flex min-h-16 gap-3 px-5 py-3.5 hover:bg-chip', 'bg-brand-50/50' => ! $notification->read_at])>
                            <span class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-white text-brand-700 border border-line">
                                <x-ui.icon :name="$data['icon'] ?? 'bell'" size="size-[18px]" />
                            </span>
                            <span class="min-w-0 flex-1 text-sm">
                                <span class="block font-semibold text-ink">{{ $data['title'] ?? __('Notification') }}</span>
                                @if (! empty($data['body']))
                                    <span class="line-clamp-2 block text-muted">{{ $data['body'] }}</span>
                                @endif
                                <span class="mt-0.5 block text-xs text-muted">{{ $notification->created_at->diffForHumans() }}</span>
                            </span>
                            @unless ($notification->read_at)
                                <span class="mt-2 size-2.5 shrink-0 rounded-full bg-brand-600"><span class="sr-only">{{ __('Unread') }}</span></span>
                            @endunless
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-ui.card>

    <div class="mt-6">{{ $notifications->links() }}</div>
</div>
