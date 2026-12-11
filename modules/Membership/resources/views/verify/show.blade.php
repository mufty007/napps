@php
    use App\Enums\MembershipStatus;

    $suspended = $school?->membership_status === MembershipStatus::Suspended;
    $checked = now()->format('j M Y, g:ia');
@endphp
<x-layouts.public :title="$school?->name ?? __('Not found')" :description="$school ? __(':school is a registered :org member school.', ['school' => $school->name, 'org' => config('napps.name')]) : null">
    <section class="mx-auto max-w-5xl px-4 py-8 sm:px-6 sm:py-12">
        <a href="{{ route('verify.index') }}" class="inline-flex min-h-11 items-center gap-1.5 text-sm font-semibold text-muted hover:text-ink no-print">
            <x-ui.icon name="arrow-left" size="size-4" /> {{ __('Verify another school') }}
        </a>

        @if (! $school)
            <div class="mx-auto mt-3 max-w-3xl overflow-hidden rounded-[2rem] border border-line bg-white shadow-card">
                <div class="flex items-center gap-4 bg-danger px-6 py-5 text-white sm:px-8">
                    <span class="flex size-12 shrink-0 items-center justify-center rounded-full bg-white text-danger"><x-ui.icon name="shield-x" size="size-6" /></span>
                    <div>
                        <p class="text-lg leading-tight font-semibold">{{ __('Not on the register') }}</p>
                        <p class="mt-0.5 text-sm text-white/90">{{ __('Checked :date', ['date' => $checked]) }}</p>
                    </div>
                </div>
                <div class="p-6 sm:p-8">
                    <h1 class="text-2xl font-bold tracking-tight text-ink sm:text-3xl">{{ __('No member school with this number') }}</h1>
                    <p class="mt-2 text-muted">{{ __(':number is not the number of a :org member school. Check the certificate, or search by the school\'s name.', ['number' => $number, 'org' => config('napps.name')]) }}</p>

                    <form method="GET" action="{{ route('verify.index') }}" role="search" class="mt-6 flex flex-col gap-2 rounded-2xl border border-line bg-white p-2 sm:flex-row">
                        <label for="verify-again" class="sr-only">{{ __('School name or membership number') }}</label>
                        <div class="relative flex-1">
                            <x-ui.icon name="search" size="size-5" class="pointer-events-none absolute top-1/2 left-3.5 -translate-y-1/2 text-placeholder" />
                            <input id="verify-again" name="q" type="search" minlength="3" required autocomplete="off" placeholder="{{ __('School name or NAPPS-KN-00012') }}"
                                class="block min-h-12 w-full rounded-xl border-0 bg-transparent py-3 pr-3 pl-11 text-base text-ink focus:bg-canvas focus:ring-2 focus:ring-brand-100">
                        </div>
                        <x-ui.button type="submit" variant="primary" size="lg">{{ __('Search') }}</x-ui.button>
                    </form>

                    <p class="mt-6 flex gap-3 rounded-2xl bg-gold-50 p-4 text-sm leading-relaxed text-ink">
                        <x-ui.icon name="triangle-alert" size="size-5" class="shrink-0 text-gold" />
                        <span>{{ __('If a school showed you a certificate with this number, ask the school to explain, and let your local NAPPS chapter know.') }}</span>
                    </p>
                </div>
            </div>
        @else
            {{-- The result as a credential (Uxcel / Canva certificates): details left, number and seal right. --}}
            <article class="mt-3 overflow-hidden rounded-[2rem] border border-line bg-white shadow-card"
                x-data="{ copyLink() { navigator.clipboard?.writeText(@js(route('verify.show', $school->membership_number))).then(() => $store.toasts?.push(@js(__('Link copied.')), 'success')) } }">
                <div @class(['flex flex-wrap items-center justify-between gap-x-6 gap-y-3 px-6 py-5 text-white sm:px-8', 'bg-brand-700' => ! $suspended, 'bg-danger' => $suspended])>
                    <div class="flex min-w-0 items-center gap-4">
                        <span @class(['flex size-12 shrink-0 items-center justify-center rounded-full bg-white', 'text-brand-700' => ! $suspended, 'text-danger' => $suspended])>
                            <x-ui.icon :name="$suspended ? 'shield-alert' : 'shield-check'" size="size-6" />
                        </span>
                        <div class="min-w-0">
                            <p class="text-lg leading-tight font-semibold">{{ $suspended ? __('Membership suspended') : __('Verified :org member school', ['org' => config('napps.name')]) }}</p>
                            <p class="mt-0.5 text-sm text-white/90">{{ __('Live from the :org register · checked :date', ['org' => config('napps.name'), 'date' => $checked]) }}</p>
                        </div>
                    </div>
                    @unless ($suspended)
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-accent-400 px-3 py-1 text-xs font-bold text-ink"><x-ui.icon name="badge-check" size="size-4" />{{ __('On the register') }}</span>
                    @endunless
                </div>

                <div class="grid md:grid-cols-[minmax(0,1.4fr)_minmax(0,0.6fr)]">
                    <div class="p-6 sm:p-8">
                        <p class="kicker">{{ __('Member school') }}</p>
                        <h1 class="mt-2 text-3xl leading-tight font-bold tracking-tight text-ink text-balance sm:text-4xl">{{ $school->name }}</h1>
                        <p class="mt-2 flex items-center gap-1.5 text-muted">
                            <x-ui.icon name="map-pin" size="size-4" />
                            {{ collect([$school->lga, $school->state?->name])->filter()->implode(', ') }}
                        </p>

                        <dl class="mt-8 grid gap-x-6 border-t border-line text-sm sm:grid-cols-2">
                            @foreach (array_filter([
                                ['calendar-check', __('Member since'), $memberSince->translatedFormat('F Y')],
                                ['users', __('Chapter'), $school->chapter?->name],
                                ['map', __('State'), $school->state?->name],
                                ['graduation-cap', __('Levels'), collect($school->levels)->map(fn ($level) => __(ucfirst($level)))->implode(', ') ?: null],
                                ['building-2', __('Address'), $school->address ? $school->address.($school->lga ? ', '.$school->lga : '') : null],
                            ], fn ($row) => filled($row[2])) as [$icon, $label, $value])
                                <div @class(['flex gap-3 border-b border-line py-4', 'sm:col-span-2' => $icon === 'building-2'])>
                                    <x-ui.icon :name="$icon" size="size-5" class="mt-0.5 shrink-0 text-brand-600" />
                                    <div class="min-w-0">
                                        <dt class="text-muted">{{ $label }}</dt>
                                        <dd class="mt-0.5 font-semibold text-ink">{{ $value }}</dd>
                                    </div>
                                </div>
                            @endforeach
                        </dl>

                        @if ($suspended)
                            <p class="mt-6 flex gap-3 rounded-2xl bg-danger-50 p-4 text-sm leading-relaxed text-danger">
                                <x-ui.icon name="circle-alert" size="size-5" class="shrink-0" />
                                <span>{{ __('This school is registered with NAPPS but its membership is currently suspended. Ask the school or the chapter for details.') }}</span>
                            </p>
                        @endif
                    </div>

                    {{-- The number to compare with the certificate --}}
                    <aside class="flex flex-col items-center border-t border-line bg-brand-50 p-6 text-center sm:p-8 md:border-t-0 md:border-l md:border-brand-100">
                        <img src="{{ asset('images/napps-seal.png') }}" alt="" class="h-20 w-auto" width="86" height="80" decoding="async">
                        <p class="mt-6 text-xs font-semibold tracking-kicker text-muted uppercase">{{ __('Membership number') }}</p>
                        <p class="mt-1.5 text-2xl font-bold tracking-wide whitespace-nowrap text-ink tabular">{{ $school->membership_number }}</p>
                        <p class="mt-3 text-sm leading-relaxed text-muted">{{ __('This should match the number on the school\'s certificate exactly.') }}</p>
                        <div class="mt-6">
                            <x-ui.badge :tone="$suspended ? 'danger' : 'success'" dot>{{ $suspended ? __('Suspended') : __('Member') }}</x-ui.badge>
                        </div>
                    </aside>
                </div>

                <div class="flex flex-col gap-4 border-t border-line bg-canvas px-6 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-8">
                    <p class="text-xs leading-snug text-muted"><span class="block font-semibold text-ink">{{ config('napps.full_name') }}</span>{{ config('napps.motto') }}</p>
                    <div class="flex gap-2 no-print">
                        <x-ui.button variant="secondary" size="sm" icon="link-2" class="min-h-11 flex-1 sm:flex-none" x-on:click="copyLink()">{{ __('Copy link') }}</x-ui.button>
                        <x-ui.button variant="secondary" size="sm" icon="printer" class="min-h-11 flex-1 sm:flex-none" x-on:click="window.print()">{{ __('Print') }}</x-ui.button>
                    </div>
                </div>
            </article>

            {{-- Before you enrol: ruled columns --}}
            <div class="mt-12 border-t border-line pt-10 no-print">
                <h2 class="text-xl font-semibold tracking-tight text-ink">{{ __('Before you enrol') }}</h2>
                <ol class="mt-6 grid gap-6 sm:grid-cols-3">
                    @foreach ([
                        __('Compare the school\'s name and membership number with its certificate.'),
                        __('Ask for the school\'s state Ministry of Education approval. NAPPS membership is not a government licence.'),
                        __('Bookmark this page or scan the certificate again later: the status shown here is always current.'),
                    ] as $i => $point)
                        <li class="flex gap-3 text-sm leading-relaxed text-ink sm:flex-col">
                            <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-brand-50 text-sm font-bold text-brand-700 tabular" aria-hidden="true">{{ $i + 1 }}</span>
                            <span>{{ $point }}</span>
                        </li>
                    @endforeach
                </ol>
            </div>
        @endif
    </section>
</x-layouts.public>
