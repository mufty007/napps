<x-layouts.app :title="__('Manage events')">
    <x-ui.page-header :eyebrow="__('Gather')" :title="__('Events & webinars')" :description="__('Schedule meetings, trainings, webinars and AGMs for your area, and run check-in on the day.')">
        <x-slot:actions>
            <x-ui.button :href="route('events.index')" variant="secondary" icon="external-link">{{ __('Public page') }}</x-ui.button>
            <x-ui.button :href="route('events.create')" icon="plus">{{ __('New event') }}</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    @php
        $tabs = [];
        foreach (['upcoming' => __('Upcoming'), 'drafts' => __('Drafts'), 'past' => __('Past'), 'cancelled' => __('Cancelled')] as $key => $label) {
            $tabs[$key] = ['label' => $label, 'count' => $counts[$key], 'href' => route('events.manage', array_filter(['tab' => $key === 'upcoming' ? null : $key, 'q' => $q ?: null]))];
        }
    @endphp

    <div class="flex flex-wrap items-end justify-between gap-4">
        <x-ui.status-tabs :tabs="$tabs" :active="$tab" :label="__('Event status')" class="min-w-0 flex-1" />
        <form method="GET" action="{{ route('events.manage') }}" class="w-full sm:w-72" role="search">
            @if ($tab !== 'upcoming') <input type="hidden" name="tab" value="{{ $tab }}"> @endif
            <label class="relative block">
                <span class="sr-only">{{ __('Search events') }}</span>
                <x-ui.icon name="search" size="size-4" class="pointer-events-none absolute top-1/2 left-3.5 -translate-y-1/2 text-placeholder" />
                <input type="search" name="q" value="{{ $q }}" placeholder="{{ __('Search events') }}" class="field min-h-11 py-2.5 pl-10">
            </label>
        </form>
    </div>

    @if ($events->isEmpty())
        <x-ui.card class="mt-6">
            @if ($q !== '')
                <x-ui.empty-state icon="search-x" :title="__('No events match “:q”', ['q' => $q])" />
            @elseif ($tab === 'upcoming')
                <x-ui.empty-state icon="calendar-days" :title="__('Nothing scheduled')" :description="__('Add a meeting, training or webinar. You can save it as a draft first.')" />
                <div class="-mt-4 pb-8 text-center"><x-ui.button :href="route('events.create')" icon="plus">{{ __('New event') }}</x-ui.button></div>
            @else
                <x-ui.empty-state icon="calendar-days" :title="__('Nothing here')" />
            @endif
        </x-ui.card>
    @else
        <ul class="mt-6 space-y-3">
            @foreach ($events as $event)
                @php
                    [$statusLabel, $statusTone] = $event->status();
                    $going = (int) $event->going_count;
                @endphp
                <li class="rounded-2xl border border-line bg-white p-4 transition hover:border-brand-200 sm:p-5">
                    <div class="flex gap-4">
                        @include('announcements::events.partials.date-tile', ['event' => $event, 'size' => 'md'])
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <x-ui.badge :tone="$statusTone" dot>{{ $statusLabel }}</x-ui.badge>
                                <x-ui.badge tone="brand">{{ $event->kindLabel() }}</x-ui.badge>
                                @if ($event->isMembersOnly()) <x-ui.badge tone="ink">{{ __('Members only') }}</x-ui.badge> @endif
                            </div>
                            <h2 class="mt-2 truncate text-base font-semibold text-ink sm:text-lg">
                                <a href="{{ route('events.attendance', $event) }}" class="hover:text-brand-700">{{ $event->title }}</a>
                            </h2>
                            <p class="mt-0.5 flex flex-wrap gap-x-3 gap-y-1 text-sm text-muted">
                                <span class="inline-flex items-center gap-1.5"><x-ui.icon name="clock" size="size-3.5" />{{ $event->whenLabel() }}</span>
                                <span class="inline-flex min-w-0 items-center gap-1.5"><x-ui.icon name="map-pin" size="size-3.5" /><span class="truncate">{{ $event->venue ?: ($event->isOnline() ? __('Online') : __('Venue TBA')) }}</span></span>
                                <span class="inline-flex items-center gap-1.5"><x-ui.icon name="landmark" size="size-3.5" />{{ $event->organiserLabel() }}</span>
                            </p>
                        </div>
                        <dl class="hidden shrink-0 grid-cols-2 gap-6 text-right md:grid">
                            <div>
                                <dt class="text-xs font-medium text-muted">{{ __('Going') }}</dt>
                                <dd class="text-xl font-bold text-ink tabular">{{ number_format($going) }}@if ($event->capacity)<span class="text-sm font-medium text-muted">/{{ number_format($event->capacity) }}</span>@endif</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-medium text-muted">{{ __('Arrived') }}</dt>
                                <dd class="text-xl font-bold text-ink tabular">{{ number_format($event->checkins_count) }}</dd>
                            </div>
                        </dl>
                    </div>

                    <div class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-line pt-3">
                        <p class="text-sm text-muted md:hidden">{{ trans_choice(':count going|:count going', $going) }} · {{ trans_choice(':count arrived|:count arrived', $event->checkins_count) }}</p>
                        <div class="ml-auto flex flex-wrap gap-1">
                            @if ($event->isPublished() && ! $event->isCancelled() && ! $event->checkInClosesAt()->isPast())
                                <x-ui.button :href="route('events.desk', $event)" size="sm" variant="soft" icon="scan-line" class="min-h-11">{{ __('Check-in desk') }}</x-ui.button>
                            @endif
                            <x-ui.button :href="route('events.attendance', $event)" size="sm" variant="ghost" icon="users-round" class="min-h-11">{{ __('Attendance') }}</x-ui.button>
                            <x-ui.button :href="route('events.edit', $event)" size="sm" variant="ghost" icon="pencil" class="min-h-11">{{ __('Edit') }}</x-ui.button>
                            <x-ui.button :href="route('events.show', $event)" size="sm" variant="ghost" icon="eye" class="min-h-11">{{ __('View') }}</x-ui.button>
                        </div>
                    </div>
                </li>
            @endforeach
        </ul>
        <div class="mt-6">{{ $events->links() }}</div>
    @endif
</x-layouts.app>
