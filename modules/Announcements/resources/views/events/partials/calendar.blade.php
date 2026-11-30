{{--
    Month calendar (Monday first). From md up each day lists its events as
    chips; on phones a day shows dots and links to the agenda list below,
    which is also the accessible reading order for the month.
--}}
@php
    $chip = fn ($event) => match ($event->kindTone()) {
        'sky' => 'bg-sky-50 text-sky border-sky',
        'gold' => 'bg-gold-50 text-gold border-accent-500',
        'ink' => 'bg-chip text-ink border-ink-600',
        'forest' => 'bg-naija-50 text-naija-700 border-naija',
        default => 'bg-brand-50 text-brand-800 border-brand-500',
    };
    $dot = fn ($event) => match ($event->kindTone()) {
        'sky' => 'bg-sky',
        'gold' => 'bg-accent-500',
        'ink' => 'bg-ink-600',
        'forest' => 'bg-naija',
        default => 'bg-brand-600',
    };
    $prev = $month->subMonth();
    $next = $month->addMonth();
    $isThisMonth = $month->isSameMonth(\Carbon\CarbonImmutable::now(config('app.timezone')));
@endphp

<div class="overflow-hidden rounded-3xl border border-line bg-white">
    <header class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-4 py-3 sm:px-5">
        <h2 class="text-lg font-bold tracking-tight text-ink sm:text-xl">{{ $month->translatedFormat('F Y') }}</h2>
        <nav class="flex items-center gap-1.5" aria-label="{{ __('Months') }}">
            <a href="{{ $link(['month' => $prev->format('Y-m')]) }}" class="inline-flex size-11 items-center justify-center rounded-xl border border-line text-muted hover:bg-chip hover:text-ink" rel="prev">
                <x-ui.icon name="chevron-left" size="size-4" /><span class="sr-only">{{ __('Previous month: :month', ['month' => $prev->translatedFormat('F Y')]) }}</span>
            </a>
            @unless ($isThisMonth)
                <a href="{{ $link(['month' => null]) }}" class="inline-flex min-h-11 items-center rounded-xl border border-line px-4 text-sm font-semibold text-ink hover:bg-chip">{{ __('Today') }}</a>
            @endunless
            <a href="{{ $link(['month' => $next->format('Y-m')]) }}" class="inline-flex size-11 items-center justify-center rounded-xl border border-line text-muted hover:bg-chip hover:text-ink" rel="next">
                <x-ui.icon name="chevron-right" size="size-4" /><span class="sr-only">{{ __('Next month: :month', ['month' => $next->translatedFormat('F Y')]) }}</span>
            </a>
        </nav>
    </header>

    <div class="grid grid-cols-7 border-b border-line bg-canvas text-center text-[11px] font-semibold uppercase tracking-wider text-muted" aria-hidden="true">
        @foreach (array_slice($days, 0, 7) as $weekday)
            <div class="py-2.5"><span class="md:hidden">{{ mb_substr($weekday->translatedFormat('D'), 0, 1) }}</span><span class="hidden md:inline">{{ $weekday->translatedFormat('D') }}</span></div>
        @endforeach
    </div>

    <div class="grid grid-cols-7">
        @foreach ($days as $i => $day)
            @php
                $key = $day->toDateString();
                $dayEvents = $byDay->get($key, collect());
                $inMonth = $day->isSameMonth($month);
                $isToday = $key === $today;
            @endphp
            <div @class([
                'relative min-h-16 border-line p-1 md:min-h-32 md:p-2',
                'border-r' => ($i + 1) % 7 !== 0,
                'border-b' => $i < count($days) - 7,
                'bg-canvas/70' => ! $inMonth,
            ])>
                <div class="flex justify-center md:justify-end">
                    <span @class([
                        'flex size-7 items-center justify-center rounded-full text-xs font-semibold tabular md:text-sm',
                        'bg-brand-700 text-white' => $isToday,
                        'text-ink' => ! $isToday && $inMonth,
                        'text-placeholder' => ! $isToday && ! $inMonth,
                    ])>{{ $day->day }}</span>
                </div>

                @if ($dayEvents->isNotEmpty())
                    {{-- Phones: dots, the day links to its agenda entry --}}
                    <a href="#day-{{ $key }}" class="absolute inset-0 md:hidden" aria-label="{{ trans_choice(':date: :count event|:date: :count events', $dayEvents->count(), ['date' => $day->translatedFormat('l j F')]) }}">
                        <span class="absolute inset-x-0 bottom-2 flex justify-center gap-1">
                            @foreach ($dayEvents->take(3) as $event)
                                <span class="size-1.5 rounded-full {{ $dot($event) }}"></span>
                            @endforeach
                        </span>
                    </a>

                    {{-- md+: chips --}}
                    <ul class="mt-1 hidden space-y-1 md:block">
                        @foreach ($dayEvents->take(3) as $event)
                            <li>
                                <a href="{{ route('events.show', $event) }}" @class([
                                    'block truncate rounded-md border-l-[3px] px-1.5 py-1 text-xs font-medium transition hover:brightness-95',
                                    $chip($event),
                                    'line-through opacity-60' => $event->isCancelled(),
                                ]) title="{{ $event->title }}">
                                    <span class="font-semibold tabular">{{ $event->localStart()->format('g:ia') }}</span> {{ $event->title }}
                                </a>
                            </li>
                        @endforeach
                        @if ($dayEvents->count() > 3)
                            <li><a href="#day-{{ $key }}" class="block px-1.5 text-xs font-semibold text-brand-700 hover:underline">{{ __('+:count more', ['count' => $dayEvents->count() - 3]) }}</a></li>
                        @endif
                    </ul>
                @endif
            </div>
        @endforeach
    </div>
</div>

{{-- Agenda: the month as a list --}}
<section class="mt-10" aria-labelledby="agenda-heading">
    <div class="flex items-baseline justify-between gap-3">
        <h2 id="agenda-heading" class="text-xl font-bold tracking-tight text-ink">{{ __('In :month', ['month' => $month->translatedFormat('F')]) }}</h2>
        <p class="text-sm text-muted">{{ trans_choice(':count event|:count events', $monthEvents->count()) }}</p>
    </div>

    @if ($monthEvents->isEmpty())
        <div class="mt-4 rounded-3xl border border-dashed border-line bg-white">
            <x-ui.empty-state icon="calendar-days" :title="__('Nothing scheduled this month')" :description="$filtered ? __('Try clearing the filters, or look at another month.') : __('Look at the next month, or check back soon.')" />
        </div>
    @else
        <ol class="mt-4 space-y-6">
            @foreach ($monthEvents->groupBy(fn ($event) => $event->localStart()->toDateString()) as $date => $events)
                @php $day = \Carbon\CarbonImmutable::parse($date, config('app.timezone')); @endphp
                <li id="day-{{ $date }}" class="scroll-mt-24">
                    <h3 class="flex items-center gap-2 text-sm font-semibold text-ink">
                        <span @class(['rounded-lg px-2 py-0.5 tabular', 'bg-brand-700 text-white' => $date === $today, 'bg-chip' => $date !== $today])>{{ $day->translatedFormat('D j M') }}</span>
                        @if ($date === $today) <span class="text-brand-700">{{ __('Today') }}</span> @endif
                    </h3>
                    <ul class="mt-2 divide-y divide-line overflow-hidden rounded-2xl border border-line bg-white">
                        @foreach ($events as $event)
                            <li>
                                <a href="{{ route('events.show', $event) }}" class="flex min-h-16 items-center gap-4 px-4 py-3 hover:bg-chip/60">
                                    <span class="w-16 shrink-0 text-sm font-semibold text-ink tabular">{{ $event->localStart()->format('g:ia') }}</span>
                                    <span class="h-10 w-1 shrink-0 rounded-full {{ $dot($event) }}" aria-hidden="true"></span>
                                    <span class="min-w-0 flex-1">
                                        <span @class(['block truncate font-semibold text-ink', 'line-through' => $event->isCancelled()])>{{ $event->title }}</span>
                                        <span class="block truncate text-sm text-muted">{{ $event->kindLabel() }} · {{ $event->venue ?: ($event->isOnline() ? __('Online') : __('Venue to be announced')) }} · {{ $event->organiserLabel() }}</span>
                                    </span>
                                    @if ($event->isCancelled())
                                        <x-ui.badge tone="danger" class="hidden sm:inline-flex">{{ __('Cancelled') }}</x-ui.badge>
                                    @endif
                                    <x-ui.icon name="chevron-right" size="size-4" class="shrink-0 text-placeholder" />
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </li>
            @endforeach
        </ol>
    @endif
</section>
