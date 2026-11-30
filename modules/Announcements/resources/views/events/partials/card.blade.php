{{--
    Event card for grids: artwork with the date tile, title, time, place,
    organiser, and who is going. The whole card is one link (stretched).
    $event (with going_count), $answer (the viewer's RSVP status or null), $heading (h2|h3).
--}}
@php
    $going = (int) ($event->going_count ?? 0);
    $left = $event->spotsLeft($going);
    $start = $event->localStart();
    $heading ??= 'h3';
    $answer ??= null;
@endphp
<article class="group relative flex flex-col rounded-3xl border border-line bg-white transition duration-200 motion-safe:hover:-translate-y-0.5 hover:border-brand-200 hover:shadow-card focus-within:ring-2 focus-within:ring-brand-600 focus-within:ring-offset-2" x-reveal>
    <div class="relative">
        @include('announcements::events.partials.art', ['event' => $event, 'class' => 'aspect-[16/9] rounded-t-3xl'])

        <div class="absolute inset-x-3 top-3 flex items-start justify-between gap-2">
            <span class="inline-flex items-center gap-1.5 rounded-full bg-white/90 px-2.5 py-1 text-xs font-semibold text-ink shadow-sm backdrop-blur">
                <x-ui.icon :name="$event->kindIcon()" size="size-3.5" class="text-brand-700" />{{ $event->kindLabel() }}
            </span>
            @if ($event->isCancelled())
                <x-ui.badge tone="danger" class="shadow-sm">{{ __('Cancelled') }}</x-ui.badge>
            @elseif ($event->isLive())
                <span class="inline-flex items-center gap-1.5 rounded-full bg-danger px-2.5 py-1 text-xs font-semibold text-white shadow-sm">
                    <span class="size-1.5 rounded-full bg-white motion-safe:animate-pulse" aria-hidden="true"></span>{{ __('Live now') }}
                </span>
            @elseif ($event->isMembersOnly())
                <span class="inline-flex items-center gap-1 rounded-full bg-ink/80 px-2.5 py-1 text-xs font-semibold text-white backdrop-blur"><x-ui.icon name="lock" size="size-3" />{{ __('Members') }}</span>
            @endif
        </div>

        <div class="absolute -bottom-7 left-4">
            @include('announcements::events.partials.date-tile', ['event' => $event, 'size' => 'md'])
        </div>
    </div>

    <div class="flex flex-1 flex-col px-4 pb-4 pt-10">
        <{{ $heading }} class="line-clamp-2 text-base font-semibold leading-snug text-ink text-pretty">
            <a href="{{ route('events.show', $event) }}" class="outline-none after:absolute after:inset-0 after:rounded-3xl">{{ $event->title }}</a>
        </{{ $heading }}>

        <dl class="mt-2.5 space-y-1.5 text-sm text-muted">
            <div class="flex items-center gap-2">
                <dt class="sr-only">{{ __('When') }}</dt>
                <x-ui.icon name="clock" size="size-4" class="text-placeholder" />
                <dd class="min-w-0 truncate">
                    <time datetime="{{ $event->starts_at->toIso8601String() }}">{{ $start->format('D j M · g:ia') }}</time>@if ($event->ends_at && $event->localEnd()->isSameDay($start)) – {{ $event->localEnd()->format('g:ia') }}@endif
                </dd>
            </div>
            <div class="flex items-center gap-2">
                <dt class="sr-only">{{ __('Where') }}</dt>
                <x-ui.icon :name="$event->isOnline() && ! $event->venue ? 'video' : 'map-pin'" size="size-4" class="text-placeholder" />
                <dd class="min-w-0 truncate">{{ $event->venue ?: ($event->isOnline() ? __('Online') : __('Venue to be announced')) }}@if ($event->isHybrid()) <span class="text-placeholder">· {{ __('also online') }}</span>@endif</dd>
            </div>
            <div class="flex items-center gap-2">
                <dt class="sr-only">{{ __('Organiser') }}</dt>
                <x-ui.icon name="landmark" size="size-4" class="text-placeholder" />
                <dd class="min-w-0 truncate">{{ $event->organiserLabel() }}</dd>
            </div>
        </dl>

        <div class="mt-auto flex min-h-8 items-center justify-between gap-2 pt-4">
            <p class="text-xs font-semibold text-muted">
                @if ($event->isCancelled())
                    {{ __('This event will not go ahead') }}
                @elseif ($left === 0)
                    <span class="text-gold">{{ __('Full · waitlist open') }}</span>
                @elseif ($left !== null && $left <= 10)
                    <span class="text-gold">{{ trans_choice(':count place left|:count places left', $left) }}</span>
                @elseif ($going > 0)
                    {{ trans_choice(':count going|:count going', $going) }}
                @else
                    {{ $event->hasEnded() ? __('Ended') : __('Be the first to RSVP') }}
                @endif
            </p>
            @if ($answer === 'going')
                <x-ui.badge tone="success" dot>{{ __("You're going") }}</x-ui.badge>
            @elseif ($answer === 'waitlist')
                <x-ui.badge tone="info" dot>{{ __('Waitlisted') }}</x-ui.badge>
            @elseif ($answer === 'maybe')
                <x-ui.badge tone="warning" dot>{{ __('Maybe') }}</x-ui.badge>
            @endif
        </div>
    </div>
</article>
