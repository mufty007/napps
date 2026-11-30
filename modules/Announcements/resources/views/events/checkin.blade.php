<x-layouts.app :title="__('Event check-in')">
    @php
        $when = $checkin?->checked_in_at?->timezone(config('app.timezone'))->format('g:ia, j M');
        $staff ??= false;
        $icon = match ($state) {
            'ok' => 'check',
            'already' => 'user-check',
            default => 'clock',
        };
    @endphp
    <div class="mx-auto max-w-md py-6">
        <div class="overflow-hidden rounded-3xl border border-line bg-white text-center">
            <div @class([
                'px-6 pt-10 pb-8',
                'bg-naija-50' => $state === 'ok',
                'bg-sky-50' => $state === 'already',
                'bg-gold-50' => $state === 'closed',
            ])>
                <div @class([
                    'mx-auto flex size-16 items-center justify-center rounded-full text-white shadow-card',
                    'bg-naija' => $state === 'ok',
                    'bg-sky' => $state === 'already',
                    'bg-accent-500' => $state === 'closed',
                ]) x-pop>
                    <x-ui.icon :name="$icon" size="size-8" stroke-width="2.25" />
                </div>
                <h1 class="mt-5 text-2xl font-bold tracking-tight text-ink">
                    @if ($state === 'ok')
                        {{ $staff ? __(':name is checked in', ['name' => $attendee->name]) : __("You're checked in") }}
                    @elseif ($state === 'already')
                        {{ $staff ? __(':name was already checked in', ['name' => $attendee->name]) : __("You're already checked in") }}
                    @else
                        {{ __('Check-in is closed') }}
                    @endif
                </h1>
                <p class="mt-2 text-sm text-muted">
                    @if ($state === 'ok')
                        {{ $event->title }} · {{ $when }}
                    @elseif ($state === 'already')
                        {{ $event->title }} · {{ __('first scan at :time', ['time' => $when]) }}
                    @else
                        {{ __('Check-in for :event runs from :from to :to.', [
                            'event' => $event->title,
                            'from' => $event->checkInOpensAt()->timezone(config('app.timezone'))->format('g:ia, j M'),
                            'to' => $event->checkInClosesAt()->timezone(config('app.timezone'))->format('g:ia, j M'),
                        ]) }}
                    @endif
                </p>
            </div>

            <div class="flex flex-col gap-2 p-5 sm:flex-row sm:justify-center">
                @if ($staff)
                    <x-ui.button :href="route('events.desk', $event)" icon="scan-line">{{ __('Back to the desk') }}</x-ui.button>
                @endif
                <x-ui.button :href="route('events.show', $event)" variant="secondary">{{ __('Event details') }}</x-ui.button>
            </div>
        </div>
    </div>
</x-layouts.app>
