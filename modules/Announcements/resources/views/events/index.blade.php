@php
    use Modules\Announcements\Models\Event;

    $kinds = Event::kindLabels();
    $current = array_filter([
        'view' => $view === 'calendar' ? 'calendar' : null,
        'when' => $view === 'grid' && $tab !== 'upcoming' ? $tab : null,
        'kind' => $filters['kind'] ?: null,
        'state' => $filters['state'],
        'q' => $filters['q'] ?: null,
        'month' => $view === 'calendar' ? $month->format('Y-m') : null,
    ], fn ($value) => $value !== null && $value !== '');
    $link = fn (array $changes = []) => route('events.index', array_filter([...$current, ...$changes], fn ($value) => $value !== null && $value !== ''));

    $when = [
        'upcoming' => [__('Upcoming'), 'calendar-clock', $link(['when' => null, 'view' => null, 'month' => null])],
        'past' => [__('Past events'), 'history', $link(['when' => 'past', 'view' => null, 'month' => null])],
    ];
    if (auth()->check()) {
        $when['mine'] = [__('My events'), 'calendar-heart', $link(['when' => 'mine', 'view' => null, 'month' => null])];
    }

    $chips = array_values(array_filter([
        $filters['kind'] !== '' ? ['label' => $kinds[$filters['kind']] ?? $filters['kind'], 'href' => $link(['kind' => null])] : null,
        $filters['state'] !== null && isset($states[$filters['state']]) ? ['label' => $states[$filters['state']], 'href' => $link(['state' => null])] : null,
        $filters['q'] !== '' ? ['label' => '“'.$filters['q'].'”', 'href' => $link(['q' => null])] : null,
    ]));
    $clearUrl = route('events.index', array_filter(['when' => $current['when'] ?? null, 'view' => $current['view'] ?? null]));

    $calendar = $view === 'calendar';
    $countLabel = $calendar
        ? $month->translatedFormat('F Y')
        : ($events->total() === 0 ? __('No events') : trans_choice(':count event|:count events', $events->total()));

    // Inputs that carry the other filters when one form is submitted.
    $keep = fn (array $except) => collect($current)->except($except)->all();
@endphp
<x-layouts.public :title="__('Events & webinars')" :description="__('Meetings, trainings, webinars and AGMs from the NAPPS national body, states and chapters.')">
    <x-public.browse
        :kicker="__('Gather')"
        :title="__('Events & webinars')"
        :description="__('Meetings, trainings, webinars and AGMs from the national body, states and chapters. RSVP online and get your pass.')"
        :figures="$figures"
        :count="$countLabel"
        :chips="$chips"
        :clear-url="$clearUrl"
        storage-key="events"
        :views="! $calendar"
        :empty="! $calendar && $events->isEmpty()"
    >
        <x-slot:sidebar>
            <x-public.filter-group :title="__('Search')">
                <form method="GET" action="{{ route('events.index') }}" role="search">
                    @foreach ($keep(['q', 'page']) as $name => $value) <input type="hidden" name="{{ $name }}" value="{{ $value }}"> @endforeach
                    <label for="events-q" class="sr-only">{{ __('Search events') }}</label>
                    <div class="relative">
                        <x-ui.icon name="search" size="size-4" class="pointer-events-none absolute top-1/2 left-3.5 -translate-y-1/2 text-placeholder" />
                        <input id="events-q" type="search" name="q" value="{{ $filters['q'] }}" placeholder="{{ __('Title or venue') }}" autocomplete="off"
                            class="block min-h-11 w-full rounded-xl border border-line bg-white py-2.5 pr-3 pl-10 text-sm text-ink focus:border-brand-600 focus:ring-2 focus:ring-brand-100 focus:outline-none">
                    </div>
                </form>
            </x-public.filter-group>

            @unless ($calendar)
                <x-public.filter-group :title="__('When')">
                    @foreach ($when as $key => [$label, $icon, $href])
                        <x-public.filter-option :href="$href" :active="$tab === $key" :icon="$icon">{{ $label }}</x-public.filter-option>
                    @endforeach
                </x-public.filter-group>
            @endunless

            <x-public.filter-group :title="__('Type')">
                <x-public.filter-option :href="$link(['kind' => null])" :active="$filters['kind'] === ''" icon="layers" :count="$calendar ? null : array_sum($kindCounts)">{{ __('All types') }}</x-public.filter-option>
                @foreach ($kinds as $key => $label)
                    <x-public.filter-option :href="$link(['kind' => $key])" :active="$filters['kind'] === $key" :icon="(new Event(['kind' => $key]))->kindIcon()" :count="$calendar ? null : ($kindCounts[$key] ?? 0)">{{ $label }}</x-public.filter-option>
                @endforeach
            </x-public.filter-group>

            <x-public.filter-group :title="__('State')">
                <form method="GET" action="{{ route('events.index') }}" data-auto-submit>
                    @foreach ($keep(['state', 'page']) as $name => $value) <input type="hidden" name="{{ $name }}" value="{{ $value }}"> @endforeach
                    <label for="events-state" class="sr-only">{{ __('State') }}</label>
                    <select id="events-state" name="state" class="field min-h-11 bg-white py-2.5 text-sm">
                        <option value="">{{ __('All of Nigeria') }}</option>
                        @foreach ($states as $stateId => $stateName)
                            <option value="{{ $stateId }}" @selected($filters['state'] === (int) $stateId)>{{ $stateName }}</option>
                        @endforeach
                    </select>
                    <noscript><button type="submit" class="mt-2 inline-flex min-h-11 items-center text-sm font-semibold text-brand-700">{{ __('Apply') }}</button></noscript>
                </form>
            </x-public.filter-group>

            @auth
                @can('events.manage')
                    <div class="py-5">
                        <div class="rounded-2xl bg-brand-50 p-4">
                            <p class="text-sm font-semibold text-ink">{{ __('Running an event?') }}</p>
                            <p class="mt-1 text-sm leading-relaxed text-muted">{{ __('Publish it here and take RSVPs, check-ins and attendance in one place.') }}</p>
                            <a href="{{ route('events.manage') }}" class="mt-2 inline-flex min-h-11 items-center gap-1 text-sm font-semibold text-brand-700 hover:text-ink">{{ __('Manage events') }}<x-ui.icon name="arrow-right" size="size-4" /></a>
                        </div>
                    </div>
                @endcan
            @endauth
        </x-slot:sidebar>

        <x-slot:toolbar>
            <x-ui.status-tabs variant="segmented" :label="__('Layout')" :active="$calendar ? 'calendar' : 'list'" :tabs="[
                'list' => ['label' => __('List'), 'href' => $link(['view' => null, 'month' => null]), 'icon' => 'list'],
                'calendar' => ['label' => __('Calendar'), 'href' => $link(['view' => 'calendar', 'when' => null]), 'icon' => 'calendar-days'],
            ]" />
        </x-slot:toolbar>

        @if (! $calendar && $featured)
            @php
                $going = (int) ($featured->going_count ?? 0);
                $start = $featured->localStart();
            @endphp
            <x-slot:lead>
                {{-- The next event, large (Meetup / Luma "up next"). --}}
                <article class="group relative mb-10 grid overflow-hidden rounded-3xl border border-line bg-white transition-colors hover:border-brand-200 focus-within:ring-2 focus-within:ring-brand-600 focus-within:ring-offset-2 md:grid-cols-[minmax(0,1.1fr)_minmax(0,1fr)]">
                    @include('announcements::events.partials.art', ['event' => $featured, 'class' => 'aspect-[16/9] md:aspect-auto md:min-h-72', 'eager' => true])
                    <div class="flex flex-col p-5 sm:p-7">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-accent-400 px-3 py-1 text-xs font-bold text-ink">{{ __('Up next') }}</span>
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-chip px-3 py-1 text-xs font-semibold text-ink"><x-ui.icon :name="$featured->kindIcon()" size="size-3.5" class="text-brand-700" />{{ $featured->kindLabel() }}</span>
                            @if ($featured->isLive())
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-danger px-3 py-1 text-xs font-semibold text-white"><span class="size-1.5 rounded-full bg-white motion-safe:animate-pulse" aria-hidden="true"></span>{{ __('Live now') }}</span>
                            @endif
                        </div>
                        <div class="mt-5 flex items-start gap-4">
                            @include('announcements::events.partials.date-tile', ['event' => $featured, 'size' => 'lg'])
                            <h2 class="text-2xl leading-tight font-bold tracking-tight text-ink text-balance sm:text-[1.75rem]">
                                <a href="{{ route('events.show', $featured) }}" class="outline-none group-hover:text-brand-700 after:absolute after:inset-0 after:rounded-3xl">{{ $featured->title }}</a>
                            </h2>
                        </div>
                        <dl class="mt-5 space-y-2 text-sm text-muted">
                            <div class="flex items-center gap-2.5">
                                <dt class="sr-only">{{ __('When') }}</dt>
                                <x-ui.icon name="clock" size="size-4" class="text-brand-700" />
                                <dd><time datetime="{{ $featured->starts_at->toIso8601String() }}">{{ $start->translatedFormat('l j F · g:ia') }}</time></dd>
                            </div>
                            <div class="flex items-center gap-2.5">
                                <dt class="sr-only">{{ __('Where') }}</dt>
                                <x-ui.icon :name="$featured->isOnline() && ! $featured->venue ? 'video' : 'map-pin'" size="size-4" class="text-brand-700" />
                                <dd class="min-w-0 truncate">{{ $featured->venue ?: ($featured->isOnline() ? __('Online') : __('Venue to be announced')) }}@if ($featured->isHybrid()) · {{ __('also online') }}@endif</dd>
                            </div>
                            <div class="flex items-center gap-2.5">
                                <dt class="sr-only">{{ __('Organiser') }}</dt>
                                <x-ui.icon name="landmark" size="size-4" class="text-brand-700" />
                                <dd class="min-w-0 truncate">{{ $featured->organiserLabel() }}</dd>
                            </div>
                        </dl>
                        <div class="mt-auto flex flex-wrap items-center justify-between gap-3 pt-6">
                            <p class="text-sm font-semibold text-ink">{{ $going > 0 ? trans_choice(':count going|:count going', $going) : __('Be the first to RSVP') }}</p>
                            <span class="inline-flex min-h-11 items-center gap-1.5 rounded-xl bg-brand-600 px-5 text-sm font-semibold text-white transition-colors group-hover:bg-brand-700" aria-hidden="true">{{ __('View and RSVP') }}<x-ui.icon name="arrow-right" size="size-4" /></span>
                        </div>
                    </div>
                </article>
                @if ($events->count() > 1)
                    <h2 class="mb-5 text-sm font-semibold tracking-kicker text-muted uppercase">{{ __('Coming up') }}</h2>
                @endif
            </x-slot:lead>
        @endif

        <x-slot:grid>
            @if ($calendar)
                @include('announcements::events.partials.calendar')
            @elseif ($events->isEmpty())
                <div class="rounded-3xl border border-dashed border-line bg-white">
                    @if ($filtered)
                        <x-ui.empty-state icon="search-x" :title="__('No events match')" :description="__('Try another type, state or search word.')" />
                        <div class="-mt-4 pb-8 text-center"><x-ui.button :href="$clearUrl" variant="secondary">{{ __('Clear filters') }}</x-ui.button></div>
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
                        @continue($featured && $event->is($featured))
                        @include('announcements::events.partials.card', ['event' => $event, 'answer' => $answers[$event->id] ?? null])
                    @endforeach
                </div>
            @endif
        </x-slot:grid>

        @unless ($calendar)
            <x-slot:table>
                <x-ui.table>
                    <x-slot:head>
                        <th>{{ __('Event') }}</th>
                        <th>{{ __('When') }}</th>
                        <th class="hidden md:table-cell">{{ __('Where') }}</th>
                        <th class="hidden sm:table-cell">{{ __('Type') }}</th>
                        <th class="hidden lg:table-cell">{{ __('Organiser') }}</th>
                    </x-slot:head>
                    @foreach ($events as $event)
                        <tr>
                            <td><a href="{{ route('events.show', $event) }}" class="font-semibold text-ink hover:text-brand-700">{{ $event->title }}</a></td>
                            <td class="whitespace-nowrap text-muted"><time datetime="{{ $event->starts_at->toIso8601String() }}">{{ $event->localStart()->format('j M · g:ia') }}</time></td>
                            <td class="hidden max-w-[12rem] truncate text-muted md:table-cell">{{ $event->venue ?: ($event->isOnline() ? __('Online') : '—') }}</td>
                            <td class="hidden text-muted sm:table-cell">{{ $event->kindLabel() }}</td>
                            <td class="hidden max-w-[12rem] truncate text-muted lg:table-cell">{{ $event->organiserLabel() }}</td>
                        </tr>
                    @endforeach
                </x-ui.table>
            </x-slot:table>

            <x-slot:after>
                {{ $events->onEachSide(1)->links('public.partials.pager') }}
            </x-slot:after>
        @endunless
    </x-public.browse>
</x-layouts.public>
