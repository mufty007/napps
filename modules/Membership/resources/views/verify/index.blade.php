@php
    use App\Enums\MembershipStatus;

    $searched = mb_strlen($query) >= 3;
@endphp
<x-layouts.public :title="__('Verify a member school')" :description="__('Check that a private school is a registered member of the :org, by name or membership number.', ['org' => config('napps.full_name')])">
    {{-- Centred search (ClickUp / Vercel). After a search the header shrinks so results start above the fold. --}}
    <section class="border-b border-line bg-white">
        <div @class(['mx-auto max-w-3xl px-4 text-center sm:px-6', 'pt-12 pb-14 sm:pt-16 sm:pb-16' => $query === '', 'pt-8 pb-10 sm:pt-10 sm:pb-12' => $query !== ''])>
            <div class="flex flex-col items-center" data-enter>
                @if ($query === '')
                    <p class="mb-6 inline-flex items-center gap-2.5 rounded-full border border-line bg-canvas py-1 pr-4 pl-1 text-sm font-medium text-ink">
                        <span class="flex size-8 items-center justify-center rounded-full bg-brand-600 text-white"><x-ui.icon name="shield-check" size="size-4" /></span>
                        {{ __('The live register of member schools') }}
                    </p>
                @endif
                <h1 @class(['leading-[1.02] font-bold tracking-[-0.035em] text-ink text-balance', 'text-[clamp(36px,6vw,60px)]' => $query === '', 'text-[28px] sm:text-4xl' => $query !== ''])>{{ __('Verify a member school') }}</h1>
                @if ($query === '')
                    <p class="mt-5 max-w-xl text-lg leading-relaxed text-muted">
                        {{ __('Check that a private school is a registered member of the :org. Search by the school\'s name or the membership number on its certificate.', ['org' => config('napps.full_name')]) }}
                    </p>
                @endif
            </div>

            <form method="GET" action="{{ route('verify.index') }}" role="search" @class(['mx-auto flex max-w-2xl flex-col gap-2 rounded-2xl border border-line bg-white p-2 text-left shadow-card sm:flex-row', 'mt-9' => $query === '', 'mt-6' => $query !== ''])>
                <label for="verify-q" class="sr-only">{{ __('School name or membership number') }}</label>
                <div class="relative flex-1">
                    <x-ui.icon name="search" size="size-5" class="pointer-events-none absolute top-1/2 left-4 -translate-y-1/2 text-placeholder" />
                    <input id="verify-q" name="q" type="search" value="{{ $query }}" minlength="3" required autocomplete="off" aria-describedby="verify-q-hint"
                        placeholder="{{ __('School name or NAPPS-KN-00012') }}"
                        class="block min-h-12 w-full rounded-xl border-0 bg-transparent py-3 pr-3 pl-12 text-base text-ink focus:bg-canvas focus:ring-2 focus:ring-brand-100">
                </div>
                <x-ui.button type="submit" variant="primary" size="lg">{{ __('Verify') }}</x-ui.button>
            </form>
            <p id="verify-q-hint" class="mt-4 text-sm text-muted">{{ __('Type at least 3 letters of the name, or the full membership number.') }}</p>
        </div>
    </section>

    <section class="mx-auto max-w-5xl px-4 py-10 sm:px-6 sm:py-14">
        @if ($searched)
            <div class="mx-auto max-w-3xl" aria-live="polite">
                @if ($results->isEmpty())
                    <div class="rounded-3xl border border-line bg-white p-6 text-center sm:p-10">
                        <span class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-gold-50 text-gold"><x-ui.icon name="search-x" size="size-7" /></span>
                        <h2 class="mt-5 text-xl font-semibold text-ink text-balance">{{ __('No member school found for “:query”', ['query' => $query]) }}</h2>
                        <p class="mx-auto mt-2 max-w-md text-muted">{{ __('Check the spelling or the number on the certificate. A school that is not listed here is not a NAPPS member.') }}</p>
                        <ul class="mx-auto mt-6 max-w-md divide-y divide-line rounded-2xl bg-canvas px-5 text-left text-sm text-ink">
                            @foreach ([
                                __('Search part of the name, such as “Model” instead of the full name.'),
                                __('Membership numbers look like NAPPS-KN-00012: the state code, then five digits.'),
                                __('Ask the school for its certificate and scan the QR code on it.'),
                            ] as $tip)
                                <li class="flex gap-2.5 py-3.5"><x-ui.icon name="circle-check" size="size-4" class="mt-0.5 shrink-0 text-brand-600" />{{ $tip }}</li>
                            @endforeach
                        </ul>
                    </div>
                @else
                    <div class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
                        <h2 class="text-sm font-semibold text-ink">{{ trans_choice(':count member school found|:count member schools found', $results->count()) }}</h2>
                        @if ($results->count() >= 10)
                            <p class="text-sm text-muted">{{ __('Showing the first 10. Type more of the name to narrow it down.') }}</p>
                        @endif
                    </div>
                    <ul class="mt-4 divide-y divide-line overflow-hidden rounded-3xl border border-line bg-white">
                        @foreach ($results as $school)
                            @php $suspended = $school->membership_status === MembershipStatus::Suspended; @endphp
                            <li>
                                <a href="{{ route('verify.show', $school->membership_number) }}" class="group flex min-h-16 items-center gap-4 p-4 transition-colors hover:bg-brand-50/50 sm:px-6 sm:py-5">
                                    <span @class([
                                        'flex size-11 shrink-0 items-center justify-center rounded-xl',
                                        'bg-brand-50 text-brand-700' => ! $suspended,
                                        'bg-danger-50 text-danger' => $suspended,
                                    ])><x-ui.icon :name="$suspended ? 'shield-alert' : 'shield-check'" /></span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block font-semibold text-ink">{{ $school->name }}</span>
                                        <span class="mt-0.5 block text-sm text-muted">{{ $school->lga ? $school->lga.' · ' : '' }}{{ $school->chapter?->name }}, {{ $school->state?->name }}</span>
                                        <span class="mt-2 flex flex-wrap items-center gap-2">
                                            <x-ui.badge :tone="$suspended ? 'danger' : 'success'" dot>{{ $suspended ? __('Suspended') : __('Member') }}</x-ui.badge>
                                            <span class="text-xs font-semibold tracking-wide text-ink-700 tabular">{{ $school->membership_number }}</span>
                                        </span>
                                    </span>
                                    <x-ui.icon name="chevron-right" class="shrink-0 text-muted transition-transform motion-safe:group-hover:translate-x-0.5" />
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        @else
            @if ($query !== '')
                <x-ui.alert tone="info" class="mx-auto mb-8 max-w-3xl">{{ __('Type at least 3 letters to search.') }}</x-ui.alert>
            @endif

            {{-- Ways to verify, beside a sample certificate that shows where to look --}}
            <div class="grid gap-12 lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)] lg:items-center lg:gap-16">
                <div>
                    <p class="kicker">{{ __('How it works') }}</p>
                    <h2 class="mt-3 text-3xl font-bold tracking-tight text-ink text-balance">{{ __('Three ways to check a school') }}</h2>
                    <ol class="mt-8 border-b border-line">
                        @foreach ([
                            ['scan-line', __('Scan the QR code'), __('Every NAPPS certificate carries a QR code. Point your phone camera at it to open the school\'s record here.')],
                            ['hash', __('Enter the number'), __('The membership number is printed on the certificate, for example NAPPS-KN-00012.')],
                            ['search', __('Search by name'), __('Type part of the school\'s name. Only approved member schools are listed.')],
                        ] as $i => [$icon, $title, $text])
                            <li class="flex gap-4 border-t border-line py-5" x-reveal="{{ $i * 40 }}">
                                <span class="flex size-11 shrink-0 items-center justify-center rounded-2xl bg-brand-50 text-brand-700"><x-ui.icon :name="$icon" /></span>
                                <span>
                                    <span class="block font-semibold text-ink">{{ $title }}</span>
                                    <span class="mt-1 block text-sm leading-relaxed text-muted">{{ $text }}</span>
                                </span>
                            </li>
                        @endforeach
                    </ol>
                </div>

                <figure>
                    <div class="rounded-[2rem] bg-brand-700 p-4 sm:p-8" aria-hidden="true">
                        <div class="rounded-2xl bg-white p-5 text-ink shadow-panel sm:p-7">
                            <div class="flex items-start justify-between gap-3">
                                <div class="flex items-center gap-3">
                                    <img src="{{ asset('images/napps-seal.png') }}" alt="" class="h-11 w-auto" width="47" height="44" loading="lazy" decoding="async">
                                    <div>
                                        <p class="text-[11px] font-semibold tracking-kicker text-brand-600 uppercase">{{ __('Certificate of membership') }}</p>
                                        <p class="text-sm font-bold">{{ config('napps.name') }}</p>
                                    </div>
                                </div>
                                <span class="rounded-full bg-chip px-2 py-0.5 text-[11px] font-semibold text-muted">{{ __('Example') }}</span>
                            </div>
                            <p class="mt-6 text-xs text-muted">{{ __('This is to certify that') }}</p>
                            <p class="mt-1 text-xl leading-snug font-bold sm:text-2xl">{{ __('Al-Ihsan Model Academy') }}</p>
                            <p class="mt-1 text-xs leading-relaxed text-muted">{{ __('is a registered member school of the association.') }}</p>
                            <div class="mt-6 flex items-end justify-between gap-4 border-t border-dashed border-line pt-5">
                                <div class="relative rounded-xl px-3 py-2 ring-2 ring-accent-400">
                                    <span class="absolute -top-3 -left-3 flex size-6 items-center justify-center rounded-full bg-accent-400 text-xs font-bold">1</span>
                                    <p class="text-[11px] text-muted">{{ __('Membership no.') }}</p>
                                    <p class="text-sm font-bold whitespace-nowrap text-brand-700 tabular sm:text-base">NAPPS-KN-00012</p>
                                </div>
                                <div class="relative rounded-xl p-1 ring-2 ring-accent-400">
                                    <span class="absolute -top-3 -left-3 flex size-6 items-center justify-center rounded-full bg-accent-400 text-xs font-bold">2</span>
                                    <x-ui.icon name="qr-code" size="size-14" stroke-width="1.5" />
                                </div>
                            </div>
                        </div>
                    </div>
                    <figcaption class="mt-4 grid gap-2 text-sm text-muted sm:grid-cols-2">
                        <span class="flex gap-2.5"><span class="flex size-5 shrink-0 items-center justify-center rounded-full bg-accent-400 text-[11px] font-bold text-ink" aria-hidden="true">1</span>{{ __('The membership number: type it in the search above.') }}</span>
                        <span class="flex gap-2.5"><span class="flex size-5 shrink-0 items-center justify-center rounded-full bg-accent-400 text-[11px] font-bold text-ink" aria-hidden="true">2</span>{{ __('The QR code: scan it with your phone camera.') }}</span>
                    </figcaption>
                </figure>
            </div>
        @endif

        {{-- What membership means: ruled columns --}}
        <div class="mt-16 border-t border-line pt-10">
            <h2 class="text-xl font-semibold tracking-tight text-ink">{{ __('What a verified membership means') }}</h2>
            <ul class="mt-6 grid gap-6 sm:grid-cols-3">
                @foreach ([
                    ['users-round', __('The school applied through its NAPPS chapter, which checks its documents and premises.')],
                    ['badge-check', __('Its state approved the membership and NAPPS issued a certificate with a membership number.')],
                    ['shield-check', __('The status is live: if a membership is suspended, this register shows it at once.')],
                ] as [$icon, $point])
                    <li class="flex gap-3 text-sm leading-relaxed text-ink sm:flex-col">
                        <x-ui.icon :name="$icon" class="shrink-0 text-brand-600" />
                        <span>{{ $point }}</span>
                    </li>
                @endforeach
            </ul>
            <p class="mt-8 flex gap-3 rounded-2xl bg-gold-50 p-4 text-sm leading-relaxed text-ink">
                <x-ui.icon name="info" size="size-5" class="shrink-0 text-gold" />
                <span>{{ __('NAPPS membership is not a government licence. Ask the school for its state Ministry of Education approval as well.') }}</span>
            </p>
        </div>
    </section>
</x-layouts.public>
