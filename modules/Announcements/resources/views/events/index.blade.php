@php
    $current = array_filter([
        'view' => $view === 'calendar' ? 'calendar' : null,
        'when' => $view === 'grid' && $tab !== 'upcoming' ? $tab : null,
        'kind' => $filters['kind'] ?: null,
        'state' => $filters['state'],
        'q' => $filters['q'] ?: null,
        'month' => $view === 'calendar' ? $month->format('Y-m') : null,
    ], fn ($value) => $value !== null && $value !== '');
    $link = fn (array $changes = []) => route('events.index', array_filter([...$current, ...$changes], fn ($value) => $value !== null && $value !== ''));

    $tabs = [
        'upcoming' => ['label' => __('Upcoming'), 'href' => $link(['when' => null, 'view' => null, 'month' => null])],
        'past' => ['label' => __('Past'), 'href' => $link(['when' => 'past', 'view' => null, 'month' => null])],
    ];
    if (auth()->check()) {
        $tabs['mine'] = ['label' => __('My events'), 'href' => $link(['when' => 'mine', 'view' => null, 'month' => null])];
    }

    $countLabel = $view === 'calendar'
        ? __('Calendar')
        : ($events->total() === 0 ? __('No events') : trans_choice(':count event|:count events', $events->total()));
@endphp
<x-layouts.public :title="__('Events & webinars')">
    @if ($view === 'calendar')
        <x-public.page-hero :kicker="__('Gather')" :title="__('Events & webinars')" :description="__('Meetings, trainings, webinars and AGMs from the national body, states and chapters.')">
            <x-slot:aside>
                <x-ui.status-tabs variant="segmented" :label="__('View')" :active="'calendar'" :tabs="[
                    'grid' => ['label' => __('Browse'), 'href' => $link(['view' => null, 'month' => null]), 'icon' => 'layout-grid'],
                    'calendar' => ['label' => __('Calendar'), 'href' => $link(['view' => 'calendar', 'when' => null]), 'icon' => 'calendar-days'],
                ]" />
            </x-slot:aside>
        </x-public.page-hero>
        <section class="mx-auto max-w-7xl px-4 py-8 sm:px-6 sm:py-12">
            @include('announcements::events.partials.calendar')
        </section>
    @else
        <x-public.browse
            :kicker="__('Gather')"
            :title="__('Events & webinars')"
            :description="__('Meetings, trainings, webinars and AGMs from the national body, states and chapters.')"
            :count="$filtered ? $countLabel.' · '.__('Filtered') : $countLabel"
            storage-key="events"
            :empty="$events->isEmpty()"
        >
            <x-slot:sidebar>
                <form method="GET" action="{{ route('events.index') }}" data-auto-submit class="space-y-5" role="search">
                    @isset($current['when']) <input type="hidden" name="when" value="{{ $current['when'] }}"> @endisset

                    <div>
                        <label for="events-q" class="mb-1.5 block text-xs font-semibold tracking-wide text-muted uppercase">{{ __('Search') }}</label>
                        <div class="relative">
                            <x-ui.icon name="search" size="size-4" class="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-placeholder" />
                            <input id="events-q" type="search" name="q" value="{{ $filters['q'] }}" placeholder="{{ __('Title or venue') }}" class="field min-h-11 bg-canvas py-2.5 pl-9 text-sm" autocomplete="off">
                        </div>
                    </div>

                    <div>
                        <label for="events-state" class="mb-1.5 block text-xs font-semibold tracking-wide text-muted uppercase">{{ __('State') }}</label>
                        <select id="events-state" name="state" class="field min-h-11 bg-canvas py-2.5 text-sm">
                            <option value="">{{ __('All of Nigeria') }}</option>
                            @foreach ($states as $stateId => $stateName)
                                <option value="{{ $stateId }}" @selected($filters['state'] === (int) $stateId)>{{ $stateName }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <p class="mb-2 text-xs font-semibold tracking-wide text-muted uppercase">{{ __('When') }}</p>
                        <div class="space-y-1">
                            @foreach ($tabs as $key => $tabLink)
                                <a href="{{ $tabLink['href'] }}" @class(['flex min-h-10 items-center rounded-xl px-3 text-sm font-medium', 'bg-ink text-white' => $tab === $key, 'text-ink hover:bg-chip' => $tab !== $key])>{{ $tabLink['label'] }}</a>
                            @endforeach
                        </div>
                    </div>

                    <div>
                        <p class="mb-2 text-xs font-semibold tracking-wide text-muted uppercase">{{ __('Type') }}</p>
                        <div class="space-y-1">
                            <a href="{{ $link(['kind' => null]) }}" @class(['flex min-h-10 items-center rounded-xl px-3 text-sm font-medium', 'bg-ink text-white' => $filters['kind'] === '', 'text-ink hover:bg-chip' => $filters['kind'] !== ''])>{{ __('All types') }}</a>
                            @foreach (\Modules\Announcements\Models\Event::kindLabels() as $key => $label)
                                <a href="{{ $link(['kind' => $key]) }}" @class(['flex min-h-10 items-center gap-2 rounded-xl px-3 text-sm font-medium', 'bg-ink text-white' => $filters['kind'] === $key, 'text-ink hover:bg-chip' => $filters['kind'] !== $key])>
                                    <x-ui.icon :name="(new \Modules\Announcements\Models\Event(['kind' => $key]))->kindIcon()" size="size-4" class="opacity-70" />
                                    {{ $label }}
                                </a>
                            @endforeach
                        </div>
                        @if ($filters['kind']) <input type="hidden" name="kind" value="{{ $filters['kind'] }}"> @endif
                    </div>

                    <a href="{{ $link(['view' => 'calendar', 'when' => null]) }}" class="inline-flex min-h-10 w-full items-center justify-center gap-2 rounded-xl border border-line px-3 text-sm font-semibold text-ink hover:bg-chip">
                        <x-ui.icon name="calendar-days" size="size-4" />{{ __('Calendar view') }}
                    </a>

                    @if ($filtered)
                        <a href="{{ route('events.index', array_filter(['when' => $current['when'] ?? null])) }}" class="inline-flex min-h-10 items-center text-sm font-semibold text-brand-700 hover:text-ink">{{ __('Clear filters') }}</a>
                    @endif
                </form>
            </x-slot:sidebar>

            <x-slot:grid>
                @if ($events->isEmpty())
                    <div class="rounded-3xl border border-dashed border-line bg-white">
                        @if ($filtered)
                            <x-ui.empty-state icon="search-x" :title="__('No events match')" :description="__('Try another type, state or search word.')" />
                        @elseif ($tab === 'mine')
                            <x-ui.empty-state icon="calendar-heart" :title="__('Nothing on your calendar yet')" :description="__('Events you RSVP to, attend or help run show up here.')" />
                        @elseif ($tab === 'past')
                            <x-ui.empty-state icon="history" :title="__('No past events yet')" :description="__('Finished events, with their minutes, are kept here.')" />
                        @else
                            <x-ui.empty-state icon="calendar-days" :title="__('No upcoming events')" :description="__('When chapters, states and the national body schedule meetings or webinars, they will show here.')" />
                        @endif
                    </div>
                @else
                    <div class="grid gap-x-5 gap-y-6 sm:grid-cols-2 xl:grid-cols-3">
                        @foreach ($events as $event)
                            @include('announcements::events.partials.card', ['event' => $event, 'answer' => $answers[$event->id] ?? null])
                        @endforeach
                    </div>
                @endif
            </x-slot:grid>

            <x-slot:table>
                @if ($events->isEmpty())
                    <div class="rounded-3xl border border-dashed border-line bg-white">
                        <x-ui.empty-state icon="calendar-days" :title="__('No events to list')" :description="__('Nothing matches the current filters.')" />
                    </div>
                @else
                    <x-ui.table>
                        <x-slot:head>
                            <th>{{ __('Event') }}</th>
                            <th>{{ __('When') }}</th>
                            <th class="hidden md:table-cell">{{ __('Where') }}</th>
                            <th class="hidden sm:table-cell">{{ __('Type') }}</th>
                            <th class="hidden lg:table-cell">{{ __('Organiser') }}</th>
                        </x-slot:head>
                        @foreach ($events as $event)
                            <tr class="cursor-pointer" onclick="window.location='{{ route('events.show', $event) }}'">
                                <td>
                                    <a href="{{ route('events.show', $event) }}" class="font-semibold text-ink hover:text-brand-700">{{ $event->title }}</a>
                                </td>
                                <td class="whitespace-nowrap text-muted">
                                    <time datetime="{{ $event->starts_at->toIso8601String() }}">{{ $event->localStart()->format('j M · g:ia') }}</time>
                                </td>
                                <td class="hidden max-w-[12rem] truncate md:table-cell text-muted">{{ $event->venue ?: ($event->isOnline() ? __('Online') : '—') }}</td>
                                <td class="hidden sm:table-cell text-muted">{{ $event->kindLabel() }}</td>
                                <td class="hidden max-w-[12rem] truncate lg:table-cell text-muted">{{ $event->organiserLabel() }}</td>
                            </tr>
                        @endforeach
                    </x-ui.table>
                @endif
            </x-slot:table>

            <x-slot:after>
                @if ($events->hasPages())
                    {{ $events->links() }}
                @endif
            </x-slot:after>
        </x-public.browse>
    @endif
</x-layouts.public>
