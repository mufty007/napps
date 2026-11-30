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

    $kinds = ['' => ['label' => __('All types'), 'href' => $link(['kind' => null])]];
    foreach (\Modules\Announcements\Models\Event::kindLabels() as $key => $label) {
        $kinds[$key] = ['label' => $label, 'href' => $link(['kind' => $key]), 'icon' => (new \Modules\Announcements\Models\Event(['kind' => $key]))->kindIcon()];
    }

    $tabs = [
        'upcoming' => ['label' => __('Upcoming'), 'href' => $link(['when' => null])],
        'past' => ['label' => __('Past'), 'href' => $link(['when' => 'past'])],
    ];
    if (auth()->check()) {
        $tabs['mine'] = ['label' => __('My events'), 'href' => $link(['when' => 'mine']), 'icon' => 'calendar-heart'];
    }
@endphp
<x-layouts.public :title="__('Events & webinars')">
    <section class="border-b border-line bg-white">
        <div class="mx-auto max-w-6xl px-4 pt-10 sm:px-6 sm:pt-14">
            <div class="flex flex-wrap items-end justify-between gap-6">
                <div data-enter class="max-w-2xl">
                    <p class="kicker">{{ __('Gather') }}</p>
                    <h1 class="mt-2 text-[34px] font-bold leading-[1.05] tracking-[-0.03em] text-ink text-balance sm:text-5xl">{{ __('Events & webinars') }}</h1>
                    <p class="mt-3 text-base text-muted sm:text-lg">{{ __('Meetings, trainings, webinars and AGMs from the national body, states and chapters.') }}</p>
                </div>

                <x-ui.status-tabs variant="segmented" :label="__('View')" :active="$view" :tabs="[
                    'grid' => ['label' => __('Cards'), 'href' => $link(['view' => null, 'month' => null]), 'icon' => 'layout-grid'],
                    'calendar' => ['label' => __('Calendar'), 'href' => $link(['view' => 'calendar', 'when' => null]), 'icon' => 'calendar-days'],
                ]" />
            </div>

            <form method="GET" action="{{ route('events.index') }}" data-auto-submit class="mt-8 flex flex-wrap gap-3" role="search">
                @foreach (['view', 'when', 'kind', 'month'] as $keep)
                    @isset($current[$keep]) <input type="hidden" name="{{ $keep }}" value="{{ $current[$keep] }}"> @endisset
                @endforeach
                <label class="relative block min-w-0 flex-1 basis-60">
                    <span class="sr-only">{{ __('Search events') }}</span>
                    <x-ui.icon name="search" size="size-4" class="pointer-events-none absolute top-1/2 left-3.5 -translate-y-1/2 text-placeholder" />
                    <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="{{ __('Search by title or venue') }}" class="field min-h-11 py-2.5 pl-10" autocomplete="off">
                </label>
                <label class="block min-w-0 flex-1 basis-44 sm:flex-none">
                    <span class="sr-only">{{ __('State') }}</span>
                    <select name="state" class="field min-h-11 py-2.5 sm:w-56">
                        <option value="">{{ __('All of Nigeria') }}</option>
                        @foreach ($states as $stateId => $stateName)
                            <option value="{{ $stateId }}" @selected($filters['state'] === (int) $stateId)>{{ $stateName }}</option>
                        @endforeach
                    </select>
                </label>
                <x-ui.button type="submit" variant="secondary" icon="search" class="sm:hidden">{{ __('Search') }}</x-ui.button>
            </form>

            <div class="mt-4">
                <x-ui.status-tabs variant="pills" :label="__('Event types')" :active="$filters['kind']" :tabs="$kinds" />
            </div>

            @if ($view === 'grid')
                <div class="mt-6">
                    <x-ui.status-tabs :label="__('When')" :active="$tab" :tabs="$tabs" />
                </div>
            @else
                <div class="h-6"></div>
            @endif
        </div>
    </section>

    <section class="mx-auto max-w-6xl px-4 py-8 sm:px-6 sm:py-12">
        @if ($view === 'calendar')
            @include('announcements::events.partials.calendar')
        @elseif ($events->isEmpty())
            <div class="rounded-3xl border border-dashed border-line bg-white">
                @if ($filtered)
                    <x-ui.empty-state icon="search-x" :title="__('No events match')" :description="__('Try another type, state or search word.')" />
                    <div class="-mt-4 pb-8 text-center"><x-ui.button :href="route('events.index', array_filter(['when' => $current['when'] ?? null]))" variant="secondary">{{ __('Clear filters') }}</x-ui.button></div>
                @elseif ($tab === 'mine')
                    <x-ui.empty-state icon="calendar-heart" :title="__('Nothing on your calendar yet')" :description="__('Events you RSVP to, attend or help run show up here.')" />
                    <div class="-mt-4 pb-8 text-center"><x-ui.button :href="route('events.index')" icon-right="arrow-right">{{ __('Browse upcoming events') }}</x-ui.button></div>
                @elseif ($tab === 'past')
                    <x-ui.empty-state icon="history" :title="__('No past events yet')" :description="__('Finished events, with their minutes, are kept here.')" />
                @else
                    <x-ui.empty-state icon="calendar-days" :title="__('No upcoming events')" :description="__('When chapters, states and the national body schedule meetings or webinars, they will show here.')" />
                    <div class="-mt-4 pb-8 text-center"><x-ui.button :href="$link(['when' => 'past'])" variant="secondary">{{ __('See past events') }}</x-ui.button></div>
                @endif
            </div>
        @else
            @if ($featured)
                @php
                    $fGoing = (int) ($featured->going_count ?? 0);
                    $fLeft = $featured->spotsLeft($fGoing);
                @endphp
                <article class="group relative mb-10 grid overflow-hidden rounded-3xl border border-line bg-white transition hover:border-brand-200 hover:shadow-card focus-within:ring-2 focus-within:ring-brand-600 focus-within:ring-offset-2 lg:grid-cols-[minmax(0,1.1fr)_minmax(0,1fr)]">
                    @include('announcements::events.partials.art', ['event' => $featured, 'class' => 'aspect-[16/9] lg:aspect-auto lg:min-h-80', 'eager' => true])
                    <div class="flex flex-col p-6 sm:p-8">
                        <p class="kicker flex items-center gap-2">
                            @if ($featured->isLive())
                                <span class="size-2 rounded-full bg-danger motion-safe:animate-pulse" aria-hidden="true"></span>{{ __('Happening now') }}
                            @else
                                {{ __('Up next') }}
                            @endif
                        </p>
                        <div class="mt-4 flex items-start gap-4">
                            @include('announcements::events.partials.date-tile', ['event' => $featured, 'size' => 'lg'])
                            <div class="min-w-0">
                                <h2 class="text-2xl font-bold leading-tight tracking-tight text-ink text-balance sm:text-3xl">
                                    <a href="{{ route('events.show', $featured) }}" class="outline-none after:absolute after:inset-0">{{ $featured->title }}</a>
                                </h2>
                                <p class="mt-1.5 text-sm font-medium text-muted">{{ $featured->whenLabel() }}</p>
                            </div>
                        </div>
                        @if ($featured->summary)
                            <p class="mt-5 line-clamp-3 text-base leading-relaxed text-muted">{{ $featured->summary }}</p>
                        @endif
                        <div class="mt-5 flex flex-wrap gap-2">
                            <x-ui.badge tone="brand"><x-ui.icon :name="$featured->kindIcon()" size="size-3.5" />{{ $featured->kindLabel() }}</x-ui.badge>
                            <x-ui.badge><x-ui.icon :name="$featured->venue ? 'map-pin' : 'video'" size="size-3.5" />{{ Str::limit($featured->venue ?: __('Online'), 40) }}</x-ui.badge>
                            <x-ui.badge><x-ui.icon name="landmark" size="size-3.5" />{{ $featured->organiserLabel() }}</x-ui.badge>
                            @if ($featured->isMembersOnly())
                                <x-ui.badge tone="ink"><x-ui.icon name="lock" size="size-3.5" />{{ __('Members only') }}</x-ui.badge>
                            @endif
                        </div>
                        <div class="mt-auto flex flex-wrap items-center justify-between gap-3 pt-6">
                            <p class="text-sm font-semibold text-muted">
                                @if ($fLeft === 0)
                                    <span class="text-gold">{{ __('Full · waitlist open') }}</span>
                                @elseif ($fGoing > 0)
                                    {{ trans_choice(':count member going|:count members going', $fGoing) }}@if ($fLeft !== null) · {{ trans_choice(':count place left|:count places left', $fLeft) }}@endif
                                @else
                                    {{ __('RSVPs are open') }}
                                @endif
                            </p>
                            <span class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-ink px-5 text-sm font-semibold text-white transition-colors group-hover:bg-brand-600" aria-hidden="true">
                                {{ __('View event') }} <x-ui.icon name="arrow-right" size="size-4" class="transition-transform motion-safe:group-hover:translate-x-0.5" />
                            </span>
                        </div>
                    </div>
                </article>
            @endif

            <h2 class="sr-only">{{ $tabs[$tab]['label'] }}</h2>
            <div class="grid gap-x-5 gap-y-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($events as $event)
                    @continue($featured && $event->is($featured))
                    @include('announcements::events.partials.card', ['event' => $event, 'answer' => $answers[$event->id] ?? null])
                @endforeach
            </div>

            <div class="mt-10">{{ $events->links() }}</div>
        @endif
    </section>
</x-layouts.public>
