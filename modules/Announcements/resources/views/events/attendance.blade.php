@if ($display && $venueUrl)
    @include('announcements::events.venue-display')
@else
@php
    $going = $counts['going'] ?? 0;
    $arrived = $checkins->count();
    $rate = $going > 0 ? min(100, (int) round($arrived / $going * 100)) : 0;
    $filters = ['all' => [__('All'), $total], 'going' => [__('Going'), $going], 'maybe' => [__('Maybe'), $counts['maybe'] ?? 0], 'waitlist' => [__('Waitlist'), $counts['waitlist'] ?? 0], 'declined' => [__("Can't go"), $counts['declined'] ?? 0], 'arrived' => [__('Arrived'), $checkedIn->count()]];
    $tabs = collect($filters)->map(fn ($f, $key) => ['label' => $f[0], 'count' => $f[1], 'href' => route('events.attendance', array_filter(['event' => $event, 'status' => $key === 'all' ? null : $key]))])->all();
    $canCheckIn = $event->isPublished() && $event->checkInIsOpen();
@endphp
<x-layouts.app :title="__('Attendance · :title', ['title' => $event->title])">
    <x-ui.page-header :eyebrow="__('Attendance')" :title="$event->title" :description="$event->whenLabel().' · '.$event->organiserLabel()">
        <x-slot:actions>
            @if ($event->isPublished() && ! $event->isCancelled())
                <x-ui.button :href="route('events.desk', $event)" icon="scan-line">{{ __('Check-in desk') }}</x-ui.button>
            @endif
            <x-ui.button :href="route('events.attendance.export', $event)" variant="secondary" icon="download">{{ __('Export CSV') }}</x-ui.button>
            <x-ui.button :href="route('events.edit', $event)" variant="ghost" icon="pencil">{{ __('Edit') }}</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    @if ($event->isCancelled())
        <x-ui.alert tone="danger" class="mb-6">{{ __('This event was cancelled. Attendees were notified.') }}</x-ui.alert>
    @elseif (! $event->isPublished())
        <x-ui.alert tone="warning" class="mb-6">{{ __('This event is a draft. Publish it to take RSVPs.') }}</x-ui.alert>
    @endif

    <div class="mb-6 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <x-ui.stat :label="__('Going')" :value="$going" icon="calendar-check" :hint="$event->capacity ? __('of :n places', ['n' => number_format($event->capacity)]) : null" />
        <x-ui.stat :label="__('Arrived')" :value="$arrived" icon="user-check" tone="naija" :hint="$going ? __(':rate% of going', ['rate' => $rate]) : null" />
        <x-ui.stat :label="__('Maybe')" :value="$counts['maybe'] ?? 0" icon="circle-help" tone="gold" />
        <x-ui.stat :label="__('Waitlist')" :value="$counts['waitlist'] ?? 0" icon="list-ordered" tone="sky" />
    </div>

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
        <div class="min-w-0">
            <x-ui.status-tabs :tabs="$tabs" :active="$status" :label="__('Filter people')" />

            @error('checkin') <x-ui.alert tone="warning" class="mt-4">{{ $message }}</x-ui.alert> @enderror

            <ul class="mt-4 divide-y divide-line overflow-hidden rounded-2xl border border-line bg-white">
                @forelse ($rows as $rsvp)
                    @php $checkin = $checkedIn->get($rsvp->user_id); @endphp
                    <li class="flex flex-wrap items-center gap-3 px-4 py-3">
                        <x-ui.avatar :user="$rsvp->user" />
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-semibold text-ink">{{ $rsvp->user->name }}</p>
                            <p class="truncate text-xs text-muted">{{ \App\Support\PhoneNumber::format($rsvp->user->phone) }} · {{ __('answered :when', ['when' => $rsvp->updated_at->diffForHumans()]) }}</p>
                        </div>
                        <x-ui.badge :tone="$rsvp->statusTone()">{{ $rsvp->statusLabel() }}</x-ui.badge>
                        <div class="flex w-full justify-end sm:w-36">
                            @if ($checkin)
                                <span class="inline-flex min-h-11 items-center gap-1.5 text-sm font-semibold text-naija-700" title="{{ $checkin->methodLabel() }}">
                                    <x-ui.icon name="circle-check" size="size-4" />{{ __('Arrived :time', ['time' => $checkin->checked_in_at->timezone(config('app.timezone'))->format('g:ia')]) }}
                                </span>
                            @elseif ($rsvp->status !== 'declined' && $canCheckIn)
                                <form method="POST" action="{{ route('events.attendance.checkin', [$event, $rsvp->user_id]) }}">
                                    @csrf
                                    <x-ui.button type="submit" variant="secondary" size="sm" icon="user-check" class="min-h-11">{{ __('Check in') }}</x-ui.button>
                                </form>
                            @else
                                <span class="text-sm text-placeholder">—</span>
                            @endif
                        </div>
                    </li>
                @empty
                    <li><x-ui.empty-state icon="users-round" :title="$total === 0 ? __('No RSVPs yet') : __('Nobody in this list')" :description="$total === 0 ? __('Share the event page so members can answer.') : null" /></li>
                @endforelse
            </ul>
        </div>

        <div class="space-y-6">
            <x-ui.card :title="__('Venue QR code')">
                @if ($venueUrl)
                    <div class="mx-auto w-fit rounded-2xl bg-white p-3 ring-1 ring-line [&_svg]:size-48" role="img" aria-label="{{ __('Venue check-in QR code') }}">{!! \App\Support\QrCode::svg($venueUrl, 192) !!}</div>
                    <p class="mt-3 text-sm text-muted">{{ __('Members scan it at the door with their phone camera, signed in. Works from :from to :to.', [
                        'from' => $event->checkInOpensAt()->timezone(config('app.timezone'))->format('g:ia, j M'),
                        'to' => $event->checkInClosesAt()->timezone(config('app.timezone'))->format('g:ia, j M'),
                    ]) }}</p>
                    <x-ui.button :href="route('events.attendance', ['event' => $event, 'display' => 1])" variant="secondary" icon="maximize" class="mt-4 w-full" target="_blank" rel="noopener">{{ __('Show full screen') }}</x-ui.button>
                @else
                    <p class="text-sm text-muted">{{ $event->isPublished() && ! $event->isCancelled() ? __('Check-in for this event has ended.') : __('Available once the event is published.') }}</p>
                @endif
            </x-ui.card>

            <x-ui.card :title="__('Check-in helpers')" :description="__('Ushers or volunteers who can run the desk for this event only.')">
                @if ($event->staff->isNotEmpty())
                    <ul class="-mx-1 mb-4 space-y-1">
                        @foreach ($event->staff as $helper)
                            <li class="flex items-center gap-3 rounded-xl px-1 py-1">
                                <x-ui.avatar :user="$helper" size="size-8" />
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-semibold text-ink">{{ $helper->name }}</p>
                                    <p class="truncate text-xs text-muted">{{ \App\Support\PhoneNumber::format($helper->phone) }}</p>
                                </div>
                                <form method="POST" action="{{ route('events.helpers.destroy', [$event, $helper]) }}" data-confirm="{{ __('Remove :name from check-in?', ['name' => $helper->name]) }}" data-confirm-action="{{ __('Remove') }}">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="flex size-11 items-center justify-center rounded-xl text-muted hover:bg-chip hover:text-danger">
                                        <x-ui.icon name="x" size="size-4" /><span class="sr-only">{{ __('Remove :name', ['name' => $helper->name]) }}</span>
                                    </button>
                                </form>
                            </li>
                        @endforeach
                    </ul>
                @endif
                <form method="POST" action="{{ route('events.helpers.store', $event) }}" class="space-y-2">
                    @csrf
                    <x-ui.input name="phone" type="tel" inputmode="tel" autocomplete="off" :label="__('Add by phone number')" placeholder="0803 000 0000" required />
                    <x-ui.button type="submit" variant="secondary" icon="user-plus" class="w-full">{{ __('Add helper') }}</x-ui.button>
                </form>
            </x-ui.card>

            @if ($checkins->isNotEmpty())
                <x-ui.card :title="__('Latest arrivals')">
                    <ul class="space-y-3">
                        @foreach ($checkins->take(8) as $checkin)
                            <li class="flex items-start gap-3 text-sm">
                                <span class="mt-1.5 size-2 shrink-0 rounded-full bg-naija" aria-hidden="true"></span>
                                <div class="min-w-0">
                                    <p class="truncate font-semibold text-ink">{{ $checkin->user?->name }}</p>
                                    <p class="text-xs text-muted">{{ $checkin->checked_in_at->timezone(config('app.timezone'))->format('g:ia') }} · {{ $checkin->methodLabel() }}@if ($checkin->checkedInBy) · {{ __('by :name', ['name' => $checkin->checkedInBy->name]) }}@endif</p>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </x-ui.card>
            @endif
        </div>
    </div>
</x-layouts.app>
@endif
