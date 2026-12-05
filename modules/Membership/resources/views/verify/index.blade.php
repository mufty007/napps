@php
    use App\Enums\MembershipStatus;

    $searched = mb_strlen($query) >= 3;
@endphp
<x-layouts.public :title="__('Verify a member school')" :description="__('Check that a private school is a registered member of the :org, by name or membership number.', ['org' => config('napps.full_name')])">
    {{-- Search header: solid NAPPS green, like the landing hero --}}
    <section class="bg-brand-700 text-white">
        {{-- After a search the header shrinks, so the results start above the fold. --}}
        <div @class(['mx-auto max-w-3xl px-4 text-center sm:px-6', 'pt-12 pb-14 sm:pt-16 sm:pb-20' => $query === '', 'pt-8 pb-10 sm:pt-10 sm:pb-12' => $query !== ''])>
            <div class="flex flex-col items-center" data-enter>
                @if ($query === '')
                    <span class="mb-6 flex size-14 items-center justify-center rounded-2xl bg-white text-brand-700"><x-ui.icon name="shield-check" size="size-7" /></span>
                @endif
                <h1 @class(['leading-[1.05] font-bold tracking-[-0.03em] text-balance', 'text-[34px] sm:text-5xl' => $query === '', 'text-[28px] sm:text-4xl' => $query !== ''])>{{ __('Verify a member school') }}</h1>
                @if ($query === '')
                    <p class="mt-4 max-w-xl text-base leading-relaxed text-white/85 sm:text-lg">
                        {{ __('Check that a private school is a registered member of the :org. Search by the school\'s name or the membership number on its certificate.', ['org' => config('napps.full_name')]) }}
                    </p>
                @endif
            </div>

            <form method="GET" action="{{ route('verify.index') }}" role="search" @class(['mx-auto flex max-w-2xl flex-col gap-2 rounded-3xl bg-white p-2 sm:flex-row', 'mt-9' => $query === '', 'mt-6' => $query !== ''])>
                <label for="verify-q" class="sr-only">{{ __('School name or membership number') }}</label>
                <div class="relative flex-1">
                    <x-ui.icon name="search" size="size-5" class="pointer-events-none absolute top-1/2 left-4 -translate-y-1/2 text-placeholder" />
                    <input id="verify-q" name="q" type="search" value="{{ $query }}" minlength="3" required autocomplete="off" aria-describedby="verify-q-hint"
                        placeholder="{{ __('School name or NAPPS-KN-00012') }}"
                        class="block min-h-12 w-full rounded-2xl border-0 bg-transparent py-3 pr-3 pl-12 text-base text-ink focus:bg-canvas focus:ring-2 focus:ring-brand-100">
                </div>
                <x-ui.button type="submit" variant="brand" size="lg" class="rounded-2xl">{{ __('Verify') }}</x-ui.button>
            </form>
            <p id="verify-q-hint" class="mt-4 text-sm text-white/85">{{ __('Type at least 3 letters of the name, or the full membership number.') }}</p>
        </div>
    </section>

    <section class="mx-auto max-w-3xl px-4 py-10 sm:px-6 sm:py-14">
        @if ($searched)
            <div aria-live="polite">
                @if ($results->isEmpty())
                    <div class="rounded-3xl border border-line bg-white p-6 text-center sm:p-10">
                        <span class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-gold-50 text-gold"><x-ui.icon name="search-x" size="size-7" /></span>
                        <h2 class="mt-5 text-xl font-semibold text-ink text-balance">{{ __('No member school found for “:query”', ['query' => $query]) }}</h2>
                        <p class="mx-auto mt-2 max-w-md text-muted">{{ __('Check the spelling or the number on the certificate. A school that is not listed here is not a NAPPS member.') }}</p>
                        <ul class="mx-auto mt-6 max-w-md space-y-3 rounded-2xl bg-canvas p-5 text-left text-sm text-ink">
                            @foreach ([
                                __('Search part of the name, such as “Model” instead of the full name.'),
                                __('Membership numbers look like NAPPS-KN-00012: the state code, then five digits.'),
                                __('Ask the school for its certificate and scan the QR code on it.'),
                            ] as $tip)
                                <li class="flex gap-2.5"><x-ui.icon name="circle-check" size="size-4" class="mt-0.5 text-brand-600" />{{ $tip }}</li>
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
                    <ul class="mt-4 space-y-2.5">
                        @foreach ($results as $school)
                            @php $suspended = $school->membership_status === MembershipStatus::Suspended; @endphp
                            <li>
                                <a href="{{ route('verify.show', $school->membership_number) }}" class="group flex min-h-16 items-center gap-4 rounded-2xl border border-line bg-white p-4 transition-colors hover:border-brand-200 hover:bg-brand-50/40">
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
                                    <x-ui.icon name="chevron-right" class="text-muted transition-transform motion-safe:group-hover:translate-x-0.5" />
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        @else
            @if ($query !== '')
                <x-ui.alert tone="info" class="mb-8">{{ __('Type at least 3 letters to search.') }}</x-ui.alert>
            @endif

            {{-- Ways to verify --}}
            <h2 class="text-xl font-semibold tracking-tight text-ink">{{ __('Three ways to check a school') }}</h2>
            <ol class="mt-5 grid gap-3 sm:grid-cols-3">
                @foreach ([
                    ['scan-line', __('Scan the QR code'), __('Every NAPPS certificate carries a QR code. Point your phone camera at it to open the school\'s record here.')],
                    ['hash', __('Enter the number'), __('The membership number is printed on the certificate, for example NAPPS-KN-00012.')],
                    ['search', __('Search by name'), __('Type part of the school\'s name. Only approved member schools are listed.')],
                ] as $i => [$icon, $title, $text])
                    <li class="rounded-2xl border border-line bg-white p-5" x-reveal="{{ $i * 40 }}">
                        <span class="flex size-10 items-center justify-center rounded-xl bg-brand-50 text-brand-700"><x-ui.icon :name="$icon" /></span>
                        <h3 class="mt-4 font-semibold text-ink">{{ $title }}</h3>
                        <p class="mt-1.5 text-sm leading-relaxed text-muted">{{ $text }}</p>
                    </li>
                @endforeach
            </ol>
        @endif

        {{-- What membership means --}}
        <div class="mt-10 rounded-3xl border border-line bg-white p-6 sm:p-8">
            <h2 class="text-lg font-semibold text-ink">{{ __('What a verified membership means') }}</h2>
            <ul class="mt-4 space-y-3 text-sm leading-relaxed text-ink">
                @foreach ([
                    __('The school applied through its NAPPS chapter, which checks its documents and premises.'),
                    __('Its state approved the membership and NAPPS issued a certificate with a membership number.'),
                    __('The status is live: if a membership is suspended, this register shows it at once.'),
                ] as $point)
                    <li class="flex gap-3"><x-ui.icon name="circle-check" size="size-5" class="text-brand-600" /><span>{{ $point }}</span></li>
                @endforeach
            </ul>
            <p class="mt-5 flex gap-3 rounded-2xl bg-gold-50 p-4 text-sm leading-relaxed text-ink">
                <x-ui.icon name="info" size="size-5" class="text-gold" />
                <span>{{ __('NAPPS membership is not a government licence. Ask the school for its state Ministry of Education approval as well.') }}</span>
            </p>
        </div>
    </section>
</x-layouts.public>
