@php
    $start = $event->localStart();
    $end = $event->localEnd();
    $sameDay = $start->isSameDay($end);
    $cancelled = $event->isCancelled();
    $ended = $event->hasEnded();
    $status = $rsvp?->status;
@endphp
<x-layouts.public :title="$event->title">
    <article class="mx-auto max-w-6xl px-4 pt-6 pb-32 sm:px-6 sm:pt-8 lg:pb-20">
        <a href="{{ route('events.index') }}" class="-ml-2 inline-flex min-h-11 items-center gap-1.5 rounded-xl px-2 text-sm font-semibold text-muted hover:bg-chip hover:text-ink">
            <x-ui.icon name="arrow-left" size="size-4" /> {{ __('All events') }}
        </a>

        @if (! $event->isPublished())
            <x-ui.alert tone="warning" class="mt-4">{{ __('This is a draft. Only organisers can see it until it is published.') }}</x-ui.alert>
        @endif
        @if ($cancelled)
            <x-ui.alert tone="danger" class="mt-4" :title="__('This event has been cancelled')">{{ $event->cancellation_reason ?: __('The organisers have called it off.') }}</x-ui.alert>
        @endif

        <div class="mt-6 grid gap-8 lg:grid-cols-[minmax(0,5fr)_minmax(0,7fr)] lg:gap-12">
            {{-- Left: artwork, host, who is going --}}
            <aside class="space-y-5 lg:sticky lg:top-24 lg:self-start">
                @include('announcements::events.partials.art', ['event' => $event, 'class' => 'aspect-[4/3] rounded-3xl border border-line', 'eager' => true])

                @if ($canManage)
                    <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-sky/20 bg-sky-50 p-4">
                        <p class="text-sm font-medium text-sky">{{ __('You manage this event.') }}</p>
                        <div class="flex flex-wrap gap-2">
                            <x-ui.button :href="route('events.attendance', $event)" size="sm" icon="users-round">{{ __('Attendance') }}</x-ui.button>
                            <x-ui.button :href="route('events.edit', $event)" size="sm" variant="secondary" icon="pencil">{{ __('Edit') }}</x-ui.button>
                        </div>
                    </div>
                @elseif ($canDesk)
                    <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-sky/20 bg-sky-50 p-4">
                        <p class="text-sm font-medium text-sky">{{ __('You are helping with check-in.') }}</p>
                        <x-ui.button :href="route('events.desk', $event)" size="sm" icon="scan-line">{{ __('Open check-in desk') }}</x-ui.button>
                    </div>
                @endif

                <div class="rounded-2xl border border-line bg-white p-4">
                    <p class="text-xs font-semibold uppercase tracking-wider text-muted">{{ __('Hosted by') }}</p>
                    <div class="mt-3 flex items-center gap-3">
                        <span class="flex size-11 shrink-0 items-center justify-center rounded-2xl bg-brand-50 text-brand-700"><x-ui.icon name="landmark" /></span>
                        <div class="min-w-0">
                            <p class="truncate font-semibold text-ink">{{ $event->organiserLabel() }}</p>
                            <p class="truncate text-sm text-muted">{{ config('napps.name') }}</p>
                        </div>
                    </div>
                </div>

                @if ($goingCount > 0)
                    <div class="rounded-2xl border border-line bg-white p-4">
                        <p class="text-sm font-semibold text-ink">{{ trans_choice(':count person going|:count people going', $goingCount) }}</p>
                        @if ($attendees->isNotEmpty())
                            <div class="mt-3 flex -space-x-2" aria-hidden="true">
                                @foreach ($attendees as $person)
                                    <x-ui.avatar :user="$person" />
                                @endforeach
                                @if ($goingCount > $attendees->count())
                                    <span class="inline-flex size-9 items-center justify-center rounded-full bg-chip text-xs font-semibold text-muted ring-2 ring-white tabular">+{{ $goingCount - $attendees->count() }}</span>
                                @endif
                            </div>
                        @endif
                    </div>
                @endif

                <div class="flex gap-2" x-data="shareLink({ url: @js(route('events.show', $event)), title: @js($event->title) })">
                    @if (! $cancelled && ! $ended)
                        <x-ui.button :href="route('events.ics', $event)" variant="secondary" size="sm" icon="calendar-plus" class="min-h-11 flex-1 whitespace-nowrap" data-no-nav>{{ __('Add to calendar') }}</x-ui.button>
                    @endif
                    <x-ui.button variant="secondary" size="sm" icon="share-2" class="min-h-11 flex-1 whitespace-nowrap" x-on:click="share()">{{ __('Share') }}</x-ui.button>
                </div>
            </aside>

            {{-- Right: details and registration --}}
            <div class="min-w-0">
                <div class="flex flex-wrap gap-2">
                    <x-ui.badge tone="brand"><x-ui.icon :name="$event->kindIcon()" size="size-3.5" />{{ $event->kindLabel() }}</x-ui.badge>
                    @if ($event->isHybrid())
                        <x-ui.badge tone="info"><x-ui.icon name="video" size="size-3.5" />{{ __('In person & online') }}</x-ui.badge>
                    @elseif ($event->isOnline())
                        <x-ui.badge tone="info"><x-ui.icon name="video" size="size-3.5" />{{ __('Online') }}</x-ui.badge>
                    @endif
                    @if ($event->isMembersOnly())
                        <x-ui.badge tone="ink"><x-ui.icon name="lock" size="size-3.5" />{{ __('Members only') }}</x-ui.badge>
                    @endif
                    @if ($event->isLive())
                        <x-ui.badge tone="danger" dot>{{ __('Live now') }}</x-ui.badge>
                    @elseif ($ended && ! $cancelled)
                        <x-ui.badge>{{ __('Ended') }}</x-ui.badge>
                    @endif
                </div>

                <h1 @class(['display-2 mt-4 text-ink', 'line-through decoration-danger/50' => $cancelled])>{{ $event->title }}</h1>

                <dl class="mt-7 space-y-4">
                    <div class="flex items-center gap-4">
                        <dt class="sr-only">{{ __('When') }}</dt>
                        @include('announcements::events.partials.date-tile', ['event' => $event, 'size' => 'sm'])
                        <dd>
                            <p class="font-semibold text-ink">{{ $sameDay ? $start->translatedFormat('l, j F Y') : $start->translatedFormat('j F').' – '.$end->translatedFormat('j F Y') }}</p>
                            <p class="text-sm text-muted">
                                <time datetime="{{ $event->starts_at->toIso8601String() }}">{{ $sameDay ? $start->format('g:ia') : $start->translatedFormat('D g:ia') }}</time>
                                @if ($event->ends_at) – <time datetime="{{ $event->ends_at->toIso8601String() }}">{{ $sameDay ? $end->format('g:ia') : $end->translatedFormat('D g:ia') }}</time>@endif
                            </p>
                        </dd>
                    </div>
                    <div class="flex items-center gap-4">
                        <dt class="sr-only">{{ __('Where') }}</dt>
                        <span class="flex w-12 shrink-0 justify-center"><span class="flex size-12 items-center justify-center rounded-2xl border border-line bg-white text-muted"><x-ui.icon :name="$event->venue ? 'map-pin' : 'video'" /></span></span>
                        <dd class="min-w-0">
                            <p class="font-semibold text-ink">{{ $event->venue ?: ($event->isOnline() ? __('Online') : __('Venue to be announced')) }}</p>
                            @if ($event->isOnline())
                                <p class="text-sm text-muted">
                                    @if (! $memberDetails)
                                        {{ __('The joining link is for signed-in members.') }}
                                    @elseif ($cancelled || $ended)
                                        {{ __('Online link closed') }}
                                    @else
                                        <a href="{{ $event->online_url }}" target="_blank" rel="noopener" class="inline-flex min-h-11 items-center gap-1 font-semibold text-brand-700 hover:underline sm:min-h-0">{{ __('Join online') }}<x-ui.icon name="external-link" size="size-3.5" /></a>
                                    @endif
                                </p>
                            @elseif ($event->venue)
                                <p class="text-sm"><a href="https://www.google.com/maps/search/?api=1&query={{ urlencode($event->venue) }}" target="_blank" rel="noopener" class="inline-flex min-h-11 items-center gap-1 font-semibold text-brand-700 hover:underline sm:min-h-0">{{ __('Open in Maps') }}<x-ui.icon name="external-link" size="size-3.5" /></a></p>
                            @endif
                        </dd>
                    </div>
                </dl>

                {{-- Registration --}}
                <section id="rsvp" class="mt-8 scroll-mt-24 overflow-hidden rounded-3xl border border-line bg-white" aria-labelledby="rsvp-heading">
                    <header class="flex flex-wrap items-center justify-between gap-3 border-b border-line bg-canvas px-5 py-3">
                        <h2 id="rsvp-heading" class="text-sm font-semibold uppercase tracking-wider text-muted">{{ __('Registration') }}</h2>
                        @if ($event->hasCapacity() && ! $cancelled)
                            <span class="text-xs font-semibold {{ $spotsLeft === 0 ? 'text-gold' : 'text-muted' }}">
                                {{ $spotsLeft === 0 ? __('Full · waitlist open') : trans_choice(':count of :total place left|:count of :total places left', $spotsLeft, ['total' => $event->capacity]) }}
                            </span>
                        @endif
                    </header>

                    <div class="p-5">
                        @if ($event->hasCapacity() && ! $cancelled)
                            <div class="mb-5 h-1.5 overflow-hidden rounded-full bg-chip" role="presentation">
                                <div class="h-full rounded-full {{ $spotsLeft === 0 ? 'bg-accent-500' : 'bg-brand-600' }}" style="width: {{ min(100, round($goingCount / max(1, $event->capacity) * 100)) }}%"></div>
                            </div>
                        @endif

                        @if ($checkedIn)
                            <div class="flex items-center gap-3">
                                <span class="flex size-11 shrink-0 items-center justify-center rounded-2xl bg-naija-50 text-naija-700"><x-ui.icon name="circle-check" /></span>
                                <div>
                                    <p class="font-semibold text-ink">{{ __("You're checked in") }}</p>
                                    <p class="text-sm text-muted">{{ __('Arrived at :time. Enjoy the event.', ['time' => $checkedIn->checked_in_at->timezone(config('app.timezone'))->format('g:ia')]) }}</p>
                                </div>
                            </div>
                        @elseif ($cancelled)
                            <p class="text-sm text-muted">{{ __('Registration is closed because the event was cancelled.') }}</p>
                        @elseif (! $user)
                            <p class="font-semibold text-ink">{{ __('Will you be there?') }}</p>
                            <p class="mt-1 text-sm text-muted">{{ $goingCount > 0 ? trans_choice(':count person is going|:count people are going', $goingCount).' · ' : '' }}{{ __('Sign in to RSVP and get your check-in pass.') }}</p>
                            <x-ui.button :href="route('login')" class="mt-4 w-full sm:w-auto" size="lg" icon-right="arrow-right">{{ __('Sign in to RSVP') }}</x-ui.button>
                        @elseif ($canRsvp)
                            <p class="font-semibold text-ink">
                                @if ($status === 'going') {{ __("You're going") }}
                                @elseif ($status === 'waitlist') {{ __("You're on the waitlist") }}
                                @elseif ($status === 'maybe') {{ __('You might go') }}
                                @elseif ($status === 'declined') {{ __("You can't make it") }}
                                @else {{ __('Will you be there?') }}
                                @endif
                            </p>
                            <p class="mt-1 text-sm text-muted">
                                @if ($status === 'waitlist')
                                    {{ __('You are number :position in line. We will tell you by SMS if a place opens up.', ['position' => $waitlistPosition]) }}
                                @elseif ($event->rsvp_closes_at)
                                    {{ __('RSVPs close :when.', ['when' => $event->rsvp_closes_at->timezone(config('app.timezone'))->format('D j M, g:ia')]) }}
                                @else
                                    {{ __('Let the organisers know, so they can plan seats and refreshments.') }}
                                @endif
                            </p>
                            <form method="POST" action="{{ route('events.rsvp', $event) }}" class="mt-4 grid grid-cols-3 gap-2">
                                @csrf
                                @foreach ([['going', 'circle-check', __('Going')], ['maybe', 'circle-help', __('Maybe')], ['declined', 'circle-x', __("Can't go")]] as [$value, $icon, $label])
                                    @php $on = $status === $value || ($value === 'going' && $status === 'waitlist'); @endphp
                                    <button type="submit" name="status" value="{{ $value }}" aria-pressed="{{ $on ? 'true' : 'false' }}"
                                        @class([
                                            'flex min-h-16 flex-col items-center justify-center gap-1 rounded-2xl border px-2 text-sm font-semibold transition-colors',
                                            'border-brand-700 bg-brand-700 text-white' => $on && $value === 'going',
                                            'border-ink bg-ink text-white' => $on && $value !== 'going',
                                            'border-line bg-white text-ink hover:border-brand-300 hover:bg-brand-50' => ! $on,
                                        ])>
                                        <x-ui.icon :name="$icon" size="size-5" />
                                        <span>{{ $value === 'going' && $status === 'waitlist' ? __('Waitlisted') : $label }}</span>
                                    </button>
                                @endforeach
                            </form>
                            @if ($spotsLeft === 0 && ! in_array($status, ['going', 'waitlist'], true))
                                <p class="mt-3 text-xs text-muted">{{ __('The event is full. Choosing "Going" puts you on the waitlist.') }}</p>
                            @endif
                        @else
                            <p class="text-sm text-muted">
                                {{ $ended ? __('This event has finished.') : ($event->rsvpIsOpen() ? __('RSVP for this event is for members only.') : __('RSVPs for this event are closed.')) }}
                            </p>
                            @if ($rsvp)
                                <p class="mt-2 text-sm font-medium text-ink">{{ __('Your answer') }}: <x-ui.badge :tone="$rsvp->statusTone()" dot>{{ $rsvp->statusLabel() }}</x-ui.badge></p>
                            @endif
                        @endif

                        @if ($passUrl)
                            <div x-data="{ open: {{ $event->checkInIsOpen() ? 'true' : 'false' }} }" class="mt-5 border-t border-line pt-5">
                                <button type="button" x-on:click="open = ! open" x-bind:aria-expanded="open.toString()" aria-controls="event-pass" class="flex min-h-11 w-full items-center justify-between gap-3 text-left">
                                    <span class="flex items-center gap-3">
                                        <span class="flex size-10 items-center justify-center rounded-xl bg-brand-50 text-brand-700"><x-ui.icon name="qr-code" size="size-5" /></span>
                                        <span>
                                            <span class="block font-semibold text-ink">{{ __('Your check-in pass') }}</span>
                                            <span class="block text-xs text-muted">{{ __('Show it at the door, or scan the venue code on the day.') }}</span>
                                        </span>
                                    </span>
                                    <x-ui.icon name="chevron-down" size="size-4" class="text-muted transition-transform" x-bind:class="open && 'rotate-180'" />
                                </button>
                                <div id="event-pass" x-show="open" x-cloak class="mt-4 flex flex-col items-center gap-3 rounded-2xl bg-canvas p-5 text-center">
                                    <div class="rounded-2xl bg-white p-3 shadow-sm ring-1 ring-line [&_svg]:size-52" role="img" aria-label="{{ __('Your check-in QR code') }}">{!! \App\Support\QrCode::svg($passUrl, 208) !!}</div>
                                    <p class="font-semibold text-ink">{{ $user->name }}</p>
                                    <p class="text-xs text-muted">{{ __('Turn up your screen brightness so it scans quickly.') }}</p>
                                </div>
                            </div>
                        @endif
                    </div>
                </section>

                @if ($event->summary || $event->body)
                    <section class="mt-10" aria-labelledby="about-heading">
                        <h2 id="about-heading" class="text-lg font-bold tracking-tight text-ink">{{ __('About this event') }}</h2>
                        @if ($event->summary)
                            <p class="mt-3 text-lg leading-relaxed text-ink">{{ $event->summary }}</p>
                        @endif
                        @if ($event->body)
                            <div class="prose-napps prose-napps-sm mt-4">{{ \Modules\Announcements\Support\Markdown::render($event->body) }}</div>
                        @endif
                    </section>
                @endif

                @if ($agenda = $event->agendaItems())
                    <section class="mt-10" aria-labelledby="agenda-heading">
                        <h2 id="agenda-heading" class="text-lg font-bold tracking-tight text-ink">{{ __('Agenda') }}</h2>
                        <ol class="relative mt-4 space-y-0 border-l-2 border-brand-100 pl-6">
                            @foreach ($agenda as $item)
                                <li class="relative pb-5 last:pb-0">
                                    <span class="absolute top-1.5 -left-[31px] size-3 rounded-full border-2 border-white bg-brand-600 ring-2 ring-brand-100" aria-hidden="true"></span>
                                    @if ($item['time'] !== '')
                                        <p class="text-xs font-bold uppercase tracking-wider text-brand-700 tabular">{{ $item['time'] }}</p>
                                    @endif
                                    <p class="mt-0.5 font-medium text-ink">{{ $item['title'] }}</p>
                                </li>
                            @endforeach
                        </ol>
                    </section>
                @endif

                {{-- Minutes are for signed-in members only. --}}
                @if ($user && $memberDetails && filled($event->minutes))
                    <section class="mt-10 rounded-3xl border border-line bg-white p-5 sm:p-6" aria-labelledby="minutes-heading">
                        <h2 id="minutes-heading" class="flex items-center gap-2 text-lg font-bold tracking-tight text-ink"><x-ui.icon name="file-text" class="text-brand-700" />{{ __('Minutes') }}</h2>
                        <div class="mt-3 whitespace-pre-wrap text-base leading-relaxed text-ink">{{ $event->minutes }}</div>
                    </section>
                @endif
            </div>
        </div>

        @if ($more->isNotEmpty())
            <section class="mt-16 border-t border-line pt-10" aria-labelledby="more-heading">
                <div class="flex items-end justify-between gap-4">
                    <h2 id="more-heading" class="text-2xl font-bold tracking-tight text-ink">{{ __('More events') }}</h2>
                    <a href="{{ route('events.index') }}" class="inline-flex min-h-11 items-center gap-1 text-sm font-semibold text-brand-700 hover:text-ink">{{ __('See all') }}<x-ui.icon name="arrow-right" size="size-4" /></a>
                </div>
                <div class="mt-6 grid gap-x-5 gap-y-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($more as $other)
                        @include('announcements::events.partials.card', ['event' => $other])
                    @endforeach
                </div>
            </section>
        @endif
    </article>

    {{-- Phones: the date and the RSVP action stay in reach --}}
    @if (! $cancelled && ! $ended && ! $checkedIn && (! $user || $canRsvp))
        <div class="fixed inset-x-0 bottom-0 z-20 border-t border-line bg-white/95 px-4 pt-3 pb-[max(0.75rem,env(safe-area-inset-bottom))] backdrop-blur lg:hidden">
            <div class="mx-auto flex max-w-xl items-center justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-xs font-semibold text-muted">{{ $start->format('D j M · g:ia') }}</p>
                    <p class="truncate text-sm font-semibold text-ink">{{ $event->title }}</p>
                </div>
                @if (! $user)
                    <x-ui.button :href="route('login')" class="shrink-0">{{ __('RSVP') }}</x-ui.button>
                @elseif ($status === 'going')
                    <x-ui.button href="#rsvp" variant="soft" class="shrink-0" icon="circle-check">{{ __('Going') }}</x-ui.button>
                @else
                    <x-ui.button href="#rsvp" class="shrink-0">{{ $status === 'waitlist' ? __('Waitlisted') : __('RSVP') }}</x-ui.button>
                @endif
            </div>
        </div>
    @endif
</x-layouts.public>
