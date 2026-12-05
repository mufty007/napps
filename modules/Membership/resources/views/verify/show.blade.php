@php
    use App\Enums\MembershipStatus;

    $suspended = $school?->membership_status === MembershipStatus::Suspended;
@endphp
<x-layouts.public :title="$school?->name ?? __('Not found')" :description="$school ? __(':school is a registered :org member school.', ['school' => $school->name, 'org' => config('napps.name')]) : null">
    <section class="mx-auto max-w-3xl px-4 py-8 sm:px-6 sm:py-12">
        <a href="{{ route('verify.index') }}" class="inline-flex min-h-11 items-center gap-1.5 text-sm font-semibold text-muted hover:text-ink no-print">
            <x-ui.icon name="arrow-left" size="size-4" /> {{ __('Verify another school') }}
        </a>

        @if (! $school)
            <div class="mt-3 overflow-hidden rounded-3xl border border-line bg-white">
                <div class="flex items-center gap-4 bg-danger px-6 py-6 text-white sm:px-8">
                    <span class="flex size-12 shrink-0 items-center justify-center rounded-full bg-white text-danger"><x-ui.icon name="shield-x" size="size-6" /></span>
                    <div>
                        <p class="text-lg leading-tight font-semibold">{{ __('Not on the register') }}</p>
                        <p class="mt-0.5 text-sm text-white/90">{{ __('Checked :date', ['date' => now()->format('j M Y, g:ia')]) }}</p>
                    </div>
                </div>
                <div class="p-6 sm:p-8">
                    <h1 class="text-2xl font-bold tracking-tight text-ink">{{ __('No member school with this number') }}</h1>
                    <p class="mt-2 text-muted">{{ __(':number is not the number of a :org member school. Check the certificate, or search by the school\'s name.', ['number' => $number, 'org' => config('napps.name')]) }}</p>

                    <form method="GET" action="{{ route('verify.index') }}" role="search" class="mt-6 flex flex-col gap-2 sm:flex-row">
                        <label for="verify-again" class="sr-only">{{ __('School name or membership number') }}</label>
                        <div class="relative flex-1">
                            <x-ui.icon name="search" size="size-5" class="pointer-events-none absolute top-1/2 left-3.5 -translate-y-1/2 text-placeholder" />
                            <input id="verify-again" name="q" type="search" minlength="3" required autocomplete="off" placeholder="{{ __('School name or NAPPS-KN-00012') }}" class="field min-h-12 pl-11">
                        </div>
                        <x-ui.button type="submit" variant="brand" size="lg">{{ __('Search') }}</x-ui.button>
                    </form>

                    <p class="mt-6 flex gap-3 rounded-2xl bg-gold-50 p-4 text-sm leading-relaxed text-ink">
                        <x-ui.icon name="triangle-alert" size="size-5" class="text-gold" />
                        <span>{{ __('If a school showed you a certificate with this number, ask the school to explain, and let your local NAPPS chapter know.') }}</span>
                    </p>
                </div>
            </div>
        @else
            <article class="mt-3 overflow-hidden rounded-3xl border border-line bg-white"
                x-data="{ copyLink() { navigator.clipboard?.writeText(@js(route('verify.show', $school->membership_number))).then(() => $store.toasts?.push(@js(__('Link copied.')), 'success')) } }">
                {{-- Status band --}}
                <div @class(['flex items-center gap-4 px-6 py-6 text-white sm:px-8', 'bg-brand-700' => ! $suspended, 'bg-danger' => $suspended])>
                    <span @class(['flex size-12 shrink-0 items-center justify-center rounded-full bg-white', 'text-brand-700' => ! $suspended, 'text-danger' => $suspended])>
                        <x-ui.icon :name="$suspended ? 'shield-alert' : 'shield-check'" size="size-6" />
                    </span>
                    <div class="min-w-0">
                        <p class="text-lg leading-tight font-semibold">{{ $suspended ? __('Membership suspended') : __('Verified :org member school', ['org' => config('napps.name')]) }}</p>
                        <p class="mt-0.5 text-sm text-white/90">{{ __('Live from the :org register · checked :date', ['org' => config('napps.name'), 'date' => now()->format('j M Y, g:ia')]) }}</p>
                    </div>
                </div>

                <div class="p-6 sm:p-8">
                    <h1 class="text-2xl font-bold tracking-tight text-ink text-balance sm:text-3xl">{{ $school->name }}</h1>
                    <p class="mt-1.5 flex items-center gap-1.5 text-muted">
                        <x-ui.icon name="map-pin" size="size-4" />
                        {{ collect([$school->lga, $school->state?->name])->filter()->implode(', ') }}
                    </p>

                    {{-- The number to compare with the certificate --}}
                    <div class="mt-6 rounded-2xl border border-line bg-canvas px-5 py-4">
                        <p class="text-xs font-semibold tracking-wider text-muted uppercase">{{ __('Membership number') }}</p>
                        <p class="mt-1 text-xl font-bold tracking-wide text-ink tabular sm:text-2xl">{{ $school->membership_number }}</p>
                        <p class="mt-1 text-sm text-muted">{{ __('This should match the number on the school\'s certificate exactly.') }}</p>
                    </div>

                    <dl class="mt-6 grid gap-x-6 gap-y-5 text-sm sm:grid-cols-2">
                        @foreach (array_filter([
                            ['calendar-check', __('Member since'), $memberSince->translatedFormat('F Y')],
                            ['users', __('Chapter'), $school->chapter?->name],
                            ['map', __('State'), $school->state?->name],
                            ['graduation-cap', __('Levels'), collect($school->levels)->map(fn ($level) => __(ucfirst($level)))->implode(', ') ?: null],
                            ['building-2', __('Address'), $school->address ? $school->address.($school->lga ? ', '.$school->lga : '') : null],
                        ], fn ($row) => filled($row[2])) as [$icon, $label, $value])
                            <div @class(['flex gap-3', 'sm:col-span-2' => $icon === 'building-2'])>
                                <span class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-chip text-muted"><x-ui.icon :name="$icon" size="size-4" /></span>
                                <div class="min-w-0">
                                    <dt class="text-muted">{{ $label }}</dt>
                                    <dd class="mt-0.5 font-semibold text-ink">{{ $value }}</dd>
                                </div>
                            </div>
                        @endforeach
                    </dl>

                    @if ($suspended)
                        <p class="mt-6 flex gap-3 rounded-2xl bg-danger-50 p-4 text-sm leading-relaxed text-danger">
                            <x-ui.icon name="circle-alert" size="size-5" />
                            <span>{{ __('This school is registered with NAPPS but its membership is currently suspended. Ask the school or the chapter for details.') }}</span>
                        </p>
                    @endif
                </div>

                <div class="flex flex-col gap-4 border-t border-line bg-canvas px-6 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-8">
                    <div class="flex items-center gap-3">
                        <img src="{{ asset('images/napps-seal.png') }}" alt="" class="h-11 w-auto shrink-0 rounded-lg bg-white" width="47" height="44" decoding="async">
                        <p class="text-xs leading-snug text-muted"><span class="block font-semibold text-ink">{{ config('napps.full_name') }}</span>{{ config('napps.motto') }}</p>
                    </div>
                    <div class="flex gap-2 no-print">
                        <x-ui.button variant="secondary" size="sm" icon="link-2" class="min-h-11 flex-1 sm:flex-none" x-on:click="copyLink()">{{ __('Copy link') }}</x-ui.button>
                        <x-ui.button variant="secondary" size="sm" icon="printer" class="min-h-11 flex-1 sm:flex-none" x-on:click="window.print()">{{ __('Print') }}</x-ui.button>
                    </div>
                </div>
            </article>

            {{-- Before you enrol --}}
            <div class="mt-6 rounded-3xl border border-line bg-white p-6 sm:p-8 no-print">
                <h2 class="text-lg font-semibold text-ink">{{ __('Before you enrol') }}</h2>
                <ul class="mt-4 space-y-3 text-sm leading-relaxed text-ink">
                    @foreach ([
                        __('Compare the school\'s name and membership number with its certificate.'),
                        __('Ask for the school\'s state Ministry of Education approval. NAPPS membership is not a government licence.'),
                        __('Bookmark this page or scan the certificate again later: the status shown here is always current.'),
                    ] as $point)
                        <li class="flex gap-3"><x-ui.icon name="circle-check" size="size-5" class="text-brand-600" /><span>{{ $point }}</span></li>
                    @endforeach
                </ul>
            </div>
        @endif
    </section>
</x-layouts.public>
