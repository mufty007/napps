@php
    $open = $event->checkInIsOpen();
    $config = [
        'people' => $people,
        'open' => $open,
        'checkUrl' => route('events.desk.check', [$event, '__USER__']),
        'undoUrl' => route('events.desk.undo', [$event, '__USER__']),
        'walkInUrl' => route('events.desk.walk-in', $event),
    ];
@endphp
<x-layouts.app :title="__('Check-in · :title', ['title' => $event->title])">
    <div class="mx-auto max-w-2xl" x-data="eventDesk(@js($config))">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
                <p class="kicker">{{ __('Check-in desk') }}</p>
                <h1 class="mt-1 truncate text-2xl font-bold tracking-tight text-ink">{{ $event->title }}</h1>
                <p class="mt-0.5 text-sm text-muted">{{ $event->whenLabel() }}</p>
            </div>
            @if ($canManage)
                <x-ui.button :href="route('events.attendance', $event)" variant="ghost" size="sm" icon="users-round" class="min-h-11">{{ __('Attendance') }}</x-ui.button>
            @endif
        </div>

        @unless ($open)
            <x-ui.alert tone="warning" class="mt-4" :title="__('Check-in is not open')">
                {{ __('You can check people in from :from to :to.', [
                    'from' => $event->checkInOpensAt()->timezone(config('app.timezone'))->format('g:ia, j M'),
                    'to' => $event->checkInClosesAt()->timezone(config('app.timezone'))->format('g:ia, j M'),
                ]) }}
            </x-ui.alert>
        @endunless

        {{-- Progress --}}
        <div class="mt-5 rounded-3xl bg-forest p-5 text-white">
            <div class="flex items-end justify-between gap-3">
                <p>
                    <span class="text-4xl font-bold tracking-tight tabular" x-text="arrived">{{ $people->whereNotNull('checkedIn')->count() }}</span>
                    <span class="text-white/70">/ <span x-text="expected">{{ $people->filter(fn ($p) => $p['status'] === 'going' || $p['checkedIn'])->count() }}</span> {{ __('arrived') }}</span>
                </p>
                <p class="text-sm font-semibold text-accent-300"><span x-text="percent">0</span>%</p>
            </div>
            <div class="mt-3 h-2 overflow-hidden rounded-full bg-white/15" role="progressbar" aria-valuemin="0" aria-valuemax="100" x-bind:aria-valuenow="percent" aria-label="{{ __('Arrivals') }}">
                <div class="h-full rounded-full bg-accent-400 transition-[width] duration-300" x-bind:style="`width: ${percent}%`"></div>
            </div>
            <div class="mt-5 grid grid-cols-2 gap-2">
                <button type="button" x-on:click="startScan()" x-bind:disabled="! open"
                    class="flex min-h-12 items-center justify-center gap-2 rounded-2xl bg-white px-4 text-sm font-semibold text-forest hover:bg-white/90 disabled:opacity-50">
                    <x-ui.icon name="scan-line" size="size-5" />{{ __('Scan pass') }}
                </button>
                <button type="button" x-on:click="walkIn = true; $nextTick(() => $refs.phone.focus())" x-bind:disabled="! open"
                    class="flex min-h-12 items-center justify-center gap-2 rounded-2xl bg-white/10 px-4 text-sm font-semibold text-white ring-1 ring-white/20 hover:bg-white/15 disabled:opacity-50">
                    <x-ui.icon name="user-plus" size="size-5" />{{ __('Walk-in') }}
                </button>
            </div>
            <p x-show="! scanSupported" x-cloak class="mt-3 text-xs text-white/70">{{ __('This browser cannot scan here. Scan the attendee’s pass with your phone’s camera app instead: it checks them in.') }}</p>
        </div>

        {{-- Last result --}}
        <div x-show="last" x-cloak x-transition.opacity class="mt-4 flex items-center gap-3 rounded-2xl border p-4"
            x-bind:class="last?.state === 'ok' ? 'border-naija/30 bg-naija-50' : 'border-sky/20 bg-sky-50'" role="status" aria-live="polite">
            <span class="flex size-10 shrink-0 items-center justify-center rounded-full text-white" x-bind:class="last?.state === 'ok' ? 'bg-naija' : 'bg-sky'">
                <x-ui.icon name="check" size="size-5" stroke-width="2.5" />
            </span>
            <p class="min-w-0 flex-1 text-sm font-semibold text-ink" x-text="last?.message"></p>
            <button type="button" class="flex size-11 items-center justify-center rounded-xl text-muted hover:bg-white" x-on:click="last = null"><x-ui.icon name="x" size="size-4" /><span class="sr-only">{{ __('Dismiss') }}</span></button>
        </div>

        {{-- Search + filter --}}
        <div class="sticky top-16 z-10 -mx-4 mt-5 bg-canvas/95 px-4 py-3 backdrop-blur sm:mx-0 sm:px-0">
            <label class="relative block">
                <span class="sr-only">{{ __('Search by name or phone') }}</span>
                <x-ui.icon name="search" size="size-4" class="pointer-events-none absolute top-1/2 left-3.5 -translate-y-1/2 text-placeholder" />
                <input type="search" x-model.debounce.150ms="query" placeholder="{{ __('Search by name or last 4 digits') }}" class="field min-h-12 bg-white pl-10" autocomplete="off" enterkeyhint="search">
            </label>
            <div class="mt-3 flex gap-1 rounded-2xl bg-chip p-1" role="group" aria-label="{{ __('Show') }}">
                @foreach (['all' => __('Everyone'), 'waiting' => __('Not arrived'), 'arrived' => __('Arrived')] as $key => $label)
                    <button type="button" x-on:click="show = '{{ $key }}'" x-bind:aria-pressed="(show === '{{ $key }}').toString()"
                        class="flex min-h-10 flex-1 items-center justify-center rounded-xl text-sm font-semibold transition-colors"
                        x-bind:class="show === '{{ $key }}' ? 'bg-white text-ink shadow-sm' : 'text-muted hover:text-ink'">{{ $label }}</button>
                @endforeach
            </div>
        </div>

        {{-- People --}}
        <ul class="mt-2 divide-y divide-line overflow-hidden rounded-2xl border border-line bg-white">
            <template x-for="person in filtered" x-bind:key="person.id">
                <li class="flex items-center gap-3 px-4 py-3">
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-full text-xs font-semibold"
                        x-bind:class="person.checkedIn ? 'bg-naija text-white' : 'bg-brand-50 text-brand-700'" x-text="person.initials" aria-hidden="true"></span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-semibold text-ink" x-text="person.name"></p>
                        <p class="truncate text-xs text-muted">
                            <span x-text="person.phone"></span>
                            <template x-if="person.status === 'maybe'"><span> · {{ __('Maybe') }}</span></template>
                            <template x-if="person.status === 'waitlist'"><span> · {{ __('Waitlist') }}</span></template>
                        </p>
                    </div>
                    <template x-if="person.checkedIn">
                        <div class="flex items-center gap-1">
                            <span class="text-sm font-semibold text-naija-700" x-text="'✓ ' + person.checkedIn"></span>
                            <button type="button" x-on:click="undo(person)" x-bind:disabled="busy[person.id]" class="flex min-h-11 items-center rounded-xl px-2 text-xs font-semibold text-muted hover:bg-chip hover:text-danger">{{ __('Undo') }}</button>
                        </div>
                    </template>
                    <template x-if="! person.checkedIn">
                        <button type="button" x-on:click="check(person)" x-bind:disabled="! open || busy[person.id]"
                            class="inline-flex min-h-11 items-center gap-1.5 rounded-xl bg-ink px-4 text-sm font-semibold text-white hover:bg-brand-600 disabled:opacity-50">
                            <x-ui.icon name="user-check" size="size-4" />{{ __('Check in') }}
                        </button>
                    </template>
                </li>
            </template>
            <li x-show="filtered.length === 0" class="px-4 py-10 text-center text-sm text-muted">
                <span x-show="people.length === 0">{{ __('No RSVPs yet. Add walk-ins by phone number.') }}</span>
                <span x-show="people.length > 0">{{ __('Nobody matches.') }}</span>
            </li>
        </ul>

        <noscript>
            <p class="mt-4 text-sm text-muted">{{ __('The desk needs JavaScript. Use the attendance page to check people in.') }}</p>
        </noscript>

        {{-- Scanner sheet --}}
        <div x-show="scanning || scanError" x-cloak class="fixed inset-0 z-50 flex flex-col bg-ink" role="dialog" aria-modal="true" aria-label="{{ __('Scan a pass') }}" x-on:keydown.escape.window="stopScan(); scanError = ''">
            <div class="flex items-center justify-between px-4 py-3 text-white">
                <p class="font-semibold">{{ __('Scan an attendee pass') }}</p>
                <button type="button" x-on:click="stopScan(); scanError = ''" class="flex size-11 items-center justify-center rounded-xl hover:bg-white/10"><x-ui.icon name="x" /><span class="sr-only">{{ __('Close') }}</span></button>
            </div>
            <div class="relative flex-1 overflow-hidden">
                <video x-ref="video" playsinline muted class="absolute inset-0 size-full object-cover"></video>
                <div class="pointer-events-none absolute inset-0 flex items-center justify-center" aria-hidden="true">
                    <div class="size-64 rounded-3xl border-4 border-white/80 shadow-[0_0_0_9999px_rgb(0_0_0/0.45)]"></div>
                </div>
            </div>
            <div class="space-y-3 px-4 pt-4 pb-[max(1rem,env(safe-area-inset-bottom))]">
                <p x-show="scanError" class="rounded-2xl bg-danger px-4 py-3 text-sm font-semibold text-white" x-text="scanError" role="alert"></p>
                <p x-show="last && scanning" class="rounded-2xl bg-naija px-4 py-3 text-sm font-semibold text-white" x-text="last?.message" role="status"></p>
                <p class="text-center text-sm text-white/70">{{ __('Hold the pass inside the frame. Keep scanning; each person is checked in once.') }}</p>
            </div>
        </div>

        {{-- Walk-in sheet --}}
        <div x-show="walkIn" x-cloak class="fixed inset-0 z-50 flex items-end justify-center sm:items-center" role="dialog" aria-modal="true" aria-labelledby="walkin-title" x-on:keydown.escape.window="walkIn = false">
            <div class="absolute inset-0 bg-ink/40" x-on:click="walkIn = false" x-show="walkIn" x-transition.opacity></div>
            <form x-on:submit.prevent="addWalkIn()" x-trap.noscroll="walkIn" class="relative w-full max-w-md rounded-t-3xl bg-white p-5 pb-[max(1.25rem,env(safe-area-inset-bottom))] shadow-panel sm:rounded-3xl"
                x-show="walkIn" x-transition:enter="transition duration-200 ease-snappy" x-transition:enter-start="translate-y-6 opacity-0" x-transition:enter-end="translate-y-0 opacity-100">
                <h2 id="walkin-title" class="text-lg font-bold text-ink">{{ __('Check in a walk-in') }}</h2>
                <p class="mt-1 text-sm text-muted">{{ __('Ask for the phone number they use to sign in to NAPPS.') }}</p>
                <label for="walkin-phone" class="mt-4 block text-sm font-medium text-ink">{{ __('Phone number') }}</label>
                <input id="walkin-phone" x-ref="phone" type="tel" inputmode="tel" autocomplete="off" x-model="walkInPhone" placeholder="0803 000 0000" class="field mt-1.5 min-h-12" x-bind:aria-invalid="walkInError ? 'true' : 'false'" aria-describedby="walkin-error">
                <p id="walkin-error" x-show="walkInError" x-text="walkInError" class="mt-1.5 text-sm font-medium text-danger"></p>
                <div class="mt-5 flex gap-2">
                    <x-ui.button type="button" variant="secondary" class="flex-1" x-on:click="walkIn = false">{{ __('Cancel') }}</x-ui.button>
                    <x-ui.button type="submit" class="flex-1" icon="user-check" x-bind:disabled="walkInBusy">{{ __('Check in') }}</x-ui.button>
                </div>
            </form>
        </div>
    </div>
</x-layouts.app>
