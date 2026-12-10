@php
    $figures = config('napps.figures');
    $duesUrl = auth()->check() && Route::has('membership.dues.index') ? route('membership.dues.index') : route('login');

    // Association figures (napps.com.ng), then the live register when it has schools.
    $impact = [
        [$figures['members'], null, __('NAPPS members'), __('Proprietors and schools nationwide')],
        [$figures['chapters'], null, __('State chapters'), __('All 36 states and the FCT')],
        [$figures['years'], null, __('Years of service'), __('Speaking for private schools')],
    ];
    if ($schools > 0) {
        $impact[] = [number_format($schools), $schools, trans_choice('School verified here|Schools verified here', $schools), __('Live from the member register')];
    }
@endphp
<x-layouts.public :description="config('napps.full_name').'. '.config('napps.tagline')">
    {{--
        Hero: solid NAPPS deep green with the seal's yellow, no gradients or
        patterns. The card on the right is the digital membership ID every
        member school receives (decorative, built from the UI kit).
    --}}
    <section class="relative overflow-x-clip bg-brand-700 text-white">
        <div class="mx-auto grid max-w-6xl items-center gap-14 px-4 pt-12 pb-20 sm:px-6 sm:pt-16 sm:pb-24 lg:grid-cols-[minmax(0,1.1fr)_minmax(0,0.9fr)] lg:gap-12 lg:pt-20 lg:pb-28">
            <div data-enter>
                <p class="inline-flex items-center gap-2.5 text-sm font-semibold text-accent-300">
                    <span class="h-[3px] w-6 rounded-full bg-accent-400" aria-hidden="true"></span>{{ config('napps.full_name') }}
                </p>
                <h1 class="mt-6 text-[clamp(40px,6.4vw,76px)] leading-[1.02] font-bold tracking-[-0.035em] text-balance">
                    {{ __('Nurturing for') }} <span class="text-accent-400">{{ __('National Development') }}</span>
                </h1>
                <p class="mt-6 max-w-xl text-lg leading-relaxed text-white/85 sm:text-xl">
                    {{ config('napps.tagline') }}
                    {{ __('Join your chapter, pay dues and run your school from one platform, on any phone.') }}
                </p>
                <div class="mt-9 flex flex-col gap-3 sm:flex-row">
                    @guest
                        <x-ui.button :href="route('join')" variant="inverse" size="lg" icon-right="arrow-right">{{ __('Join NAPPS') }}</x-ui.button>
                    @else
                        <x-ui.button :href="route('start')" variant="inverse" size="lg" icon-right="arrow-right">{{ __('Open the app') }}</x-ui.button>
                    @endguest
                    <x-ui.button :href="$duesUrl" variant="inverse-outline" size="lg" icon="hand-coins">{{ __('Pay dues') }}</x-ui.button>
                </div>
                <ul class="mt-8 flex flex-wrap gap-x-6 gap-y-2 text-sm text-white/85">
                    @foreach ([__('Works on any phone'), __('Pay dues online'), __('NDPA 2023 compliant')] as $point)
                        <li class="flex items-center gap-1.5"><x-ui.icon name="circle-check" size="size-4" class="text-accent-400" />{{ $point }}</li>
                    @endforeach
                </ul>
            </div>

            {{-- Digital membership ID (decorative) --}}
            <div class="relative mx-auto mt-6 w-full max-w-[25rem] lg:mt-0 lg:mr-0" aria-hidden="true">
                <div class="relative -rotate-2 rounded-[1.75rem] bg-white p-5 text-ink shadow-panel sm:p-7">
                    <div class="flex items-center gap-3">
                        <img src="{{ asset('images/napps-icon.png') }}" alt="" class="size-12 shrink-0 rounded-full ring-1 ring-line" width="48" height="48" decoding="async">
                        <div class="min-w-0">
                            <p class="text-[11px] font-semibold tracking-kicker text-brand-600 uppercase">{{ __('Membership ID') }}</p>
                            <p class="truncate font-bold">{{ __('NAPPS Nigeria') }}</p>
                        </div>
                        <span class="ml-auto inline-flex items-center gap-1 rounded-full bg-naija-50 px-2.5 py-1 text-xs font-semibold text-naija-700"><x-ui.icon name="badge-check" size="size-3.5" />{{ __('Active') }}</span>
                    </div>
                    <div class="mt-6 rounded-2xl bg-brand-50 p-4">
                        <p class="text-xs text-muted">{{ __('Member school') }}</p>
                        <p class="mt-0.5 text-lg font-bold leading-snug">{{ __('Al-Ihsan Model Academy') }}</p>
                        <p class="text-sm text-muted">{{ __('Kano Municipal Chapter · Kano') }}</p>
                    </div>
                    <dl class="mt-4 grid grid-cols-[minmax(0,1.45fr)_minmax(0,1fr)] gap-3 text-sm">
                        <div class="rounded-2xl border border-line p-3">
                            <dt class="text-xs text-muted">{{ __('Membership no.') }}</dt>
                            <dd class="mt-0.5 font-semibold whitespace-nowrap text-brand-700 tabular">NAPPS-KN-00012</dd>
                        </div>
                        <div class="rounded-2xl border border-line p-3">
                            <dt class="text-xs text-muted">{{ __('Dues') }}</dt>
                            <dd class="mt-0.5 font-semibold">{{ __(':year paid', ['year' => now()->year]) }}</dd>
                        </div>
                    </dl>
                    <div class="mt-5 flex items-center justify-between gap-4 border-t border-dashed border-line pt-4">
                        <p class="text-xs leading-relaxed text-muted">{{ __('Parents scan the code to check the school on the live register.') }}</p>
                        <x-ui.icon name="qr-code" size="size-14" class="text-ink" stroke-width="1.5" />
                    </div>
                </div>

                <div class="absolute -top-12 right-4 rounded-2xl bg-accent-400 px-4 py-3 text-ink shadow-float sm:-right-5">
                    <p class="text-2xl leading-none font-bold tracking-tight">{{ $figures['members'] }}</p>
                    <p class="mt-1 text-xs font-semibold">{{ __('members') }}</p>
                </div>
                <div class="absolute -bottom-10 left-2 flex items-center gap-3 rounded-2xl bg-white px-4 py-3 text-ink shadow-float sm:-left-8">
                    <span class="flex size-9 items-center justify-center rounded-xl bg-brand-50 text-brand-600"><x-ui.icon name="hand-coins" size="size-5" /></span>
                    <span>
                        <span class="block text-sm font-semibold">{{ __('Dues paid online') }}</span>
                        <span class="block text-xs text-muted">{{ __('Receipt and certificate at once') }}</span>
                    </span>
                </div>
            </div>
        </div>
    </section>

    {{-- Our impact --}}
    <section class="border-b border-line bg-white" aria-labelledby="impact-heading">
        <div class="mx-auto max-w-6xl px-4 py-16 sm:px-6 sm:py-20">
            <div class="max-w-2xl">
                <p class="kicker">{{ __('Our impact') }}</p>
                <h2 id="impact-heading" class="mt-3 text-3xl font-bold tracking-tight text-ink text-balance sm:text-4xl">{{ __('A nationwide presence, supporting school owners and learners') }}</h2>
            </div>
            <dl @class([
                'mt-10 grid grid-cols-2 gap-px overflow-hidden rounded-3xl border border-line bg-line',
                'lg:grid-cols-4' => count($impact) === 4,
                'lg:grid-cols-3' => count($impact) === 3,
            ])>
                @foreach ($impact as $i => [$value, $count, $label, $hint])
                    <div @class([
                        'flex min-h-40 flex-col justify-between gap-8 bg-white p-5 sm:min-h-52 sm:p-7',
                        'col-span-2 lg:col-span-1' => count($impact) % 2 === 1 && $loop->last,
                    ])>
                        <dt>
                            <span class="block text-sm font-semibold text-ink sm:text-base">{{ $label }}</span>
                            <span class="mt-0.5 block text-sm text-muted">{{ $hint }}</span>
                        </dt>
                        <dd class="text-5xl leading-none font-bold tracking-[-0.04em] text-brand-600 tabular sm:text-6xl" @if ($count) x-count-up="{{ $count }}" @endif>{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    </section>

    {{-- About + the four pillars --}}
    <section class="mx-auto max-w-6xl px-4 py-16 sm:px-6 sm:py-24" aria-labelledby="about-heading">
        <div class="grid gap-12 lg:grid-cols-[minmax(0,0.9fr)_minmax(0,1.1fr)] lg:gap-16">
            <div class="lg:pt-2">
                <p class="kicker">{{ __('About NAPPS') }}</p>
                <h2 id="about-heading" class="mt-3 text-3xl font-bold tracking-tight text-ink text-balance sm:text-4xl">{{ __('The united voice of Nigeria\'s private school owners') }}</h2>
                <p class="mt-5 text-lg leading-relaxed text-muted">
                    {{ __('More than an association, NAPPS is a thriving community where visionary educators connect, share ideas and raise the bar for quality education.') }}
                </p>
                <p class="mt-4 leading-relaxed text-muted">
                    {{ __('Through strong collaboration, innovation and advocacy, NAPPS helps schools grow, empowers proprietors and drives excellence across the sector. Together, we are shaping schools that inspire success, nurture future leaders and strengthen the nation\'s development.') }}
                </p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <x-ui.button :href="route('about')" variant="secondary" icon-right="arrow-right">{{ __('Learn more') }}</x-ui.button>
                    <x-ui.button :href="route('chapters')" variant="ghost" icon="map-pinned">{{ __('Find your chapter') }}</x-ui.button>
                </div>
            </div>
            @include('public.partials.pillars')
        </div>
    </section>

    {{-- What we offer: the platform, bento --}}
    <section class="border-y border-line bg-white" aria-labelledby="offer-heading">
        <div class="mx-auto max-w-6xl px-4 py-16 sm:px-6 sm:py-24">
            <div class="grid gap-6 lg:grid-cols-2 lg:items-end">
                <div>
                    <p class="kicker">{{ __('What we offer') }}</p>
                    <h2 id="offer-heading" class="mt-3 text-3xl font-bold tracking-tight text-ink text-balance sm:text-4xl">{{ __('Opening doors of growth for private schools') }}</h2>
                </div>
                <p class="text-lg leading-relaxed text-muted">{{ __('We make school ownership easier, smarter and more rewarding. Every member school gets the tools below, built around the problems proprietors raised.') }}</p>
            </div>

            <div class="mt-12 grid gap-4 md:grid-cols-6">
                <div class="rounded-3xl border border-line bg-canvas p-6 sm:p-8 md:col-span-4" x-reveal>
                    <span class="flex size-11 items-center justify-center rounded-2xl bg-brand-600 text-white"><x-ui.icon name="receipt" /></span>
                    <h3 class="mt-5 text-xl font-semibold text-ink">{{ __('Fees & collections') }}</h3>
                    <p class="mt-2 max-w-md text-sm leading-relaxed text-muted">{{ __('Bulk term invoices, a virtual account for every family, instalment plans and an arrears report you can act on.') }}</p>
                    <div class="mt-6 flex flex-wrap gap-2" aria-hidden="true">
                        @foreach ([__('Term invoices'), __('Virtual accounts'), __('Instalments'), __('SMS reminders'), __('Receipts')] as $chip)
                            <span class="rounded-full border border-line bg-white px-3 py-1 text-xs font-medium text-ink">{{ $chip }}</span>
                        @endforeach
                    </div>
                </div>
                <div class="rounded-3xl bg-accent-400 p-6 text-ink md:col-span-2" x-reveal="40">
                    <span class="flex size-11 items-center justify-center rounded-2xl bg-ink text-accent-400"><x-ui.icon name="gavel" /></span>
                    <h3 class="mt-5 text-lg font-semibold">{{ __('Debt claims') }}</h3>
                    <p class="mt-2 text-sm leading-relaxed">{{ __('Turn a 90-day debt into a claim pack, then track it from demand letter to judgment.') }}</p>
                    <div class="mt-5 flex items-center gap-1.5" aria-hidden="true">
                        @foreach ([1, 1, 1, 0, 0] as $done)
                            <span class="h-1.5 flex-1 rounded-full {{ $done ? 'bg-ink' : 'bg-ink/15' }}"></span>
                        @endforeach
                    </div>
                </div>
                @foreach ([
                    ['folder', __('Records & retention'), __('Student and staff files that move with the pupil, with transfer clearance between member schools.')],
                    ['building-2', __('Facilities & leases'), __('Lease register, renewal reminders and a vault, so no school loses its premises by surprise.')],
                    ['calendar-days', __('Events & elections'), __('RSVPs, QR check-in at the door, minutes, and one-school-one-vote elections.')],
                    ['messages-square', __('Members-only community'), __('A feed, forums, groups and chat for proprietors. Only verified member schools can join.')],
                    ['briefcase', __('Job board'), __('Advertise teaching and support roles to the whole network. Applicants need no account.')],
                    ['clipboard-list', __('Surveys & templates'), __('Needs surveys with results by chapter and state, and legally reviewed documents.')],
                ] as $i => [$icon, $title, $text])
                    <div class="rounded-3xl border border-line bg-white p-6 md:col-span-2" x-reveal="{{ ($i % 3) * 40 }}">
                        <span class="flex size-11 items-center justify-center rounded-2xl bg-brand-50 text-brand-600"><x-ui.icon :name="$icon" /></span>
                        <h3 class="mt-5 text-lg font-semibold text-ink">{{ $title }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-muted">{{ $text }}</p>
                    </div>
                @endforeach
                <div class="rounded-3xl bg-forest p-6 text-white sm:p-8 md:col-span-6" x-reveal>
                    <ul class="grid gap-6 sm:grid-cols-3">
                        @foreach ([
                            ['smartphone', __('Made for phones'), __('Light pages that load on 3G.')],
                            ['lock', __('Private by design'), __('Each level sees only its own data.')],
                            ['network', __('Dues split for you'), __('Chapter, state and national shares.')],
                        ] as [$icon, $title, $text])
                            <li class="flex gap-4">
                                <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-white/10 text-accent-400"><x-ui.icon :name="$icon" size="size-5" /></span>
                                <span>
                                    <span class="block font-semibold">{{ $title }}</span>
                                    <span class="mt-0.5 block text-sm text-white/75">{{ $text }}</span>
                                </span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    </section>

    @include('public.partials.president')

    {{-- Upcoming events and news, from the Announcements module --}}
    @if (View::exists('announcements::home.highlights'))
        @include('announcements::home.highlights')
    @endif

    {{-- State chapters --}}
    @if ($states !== [])
        <section class="border-y border-line bg-white" aria-labelledby="chapters-heading">
            <div class="mx-auto max-w-6xl px-4 py-16 sm:px-6 sm:py-20">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div class="max-w-2xl">
                        <p class="kicker">{{ __('State chapters') }}</p>
                        <h2 id="chapters-heading" class="mt-3 text-3xl font-bold tracking-tight text-ink text-balance sm:text-4xl">{{ __('Building quality education together, in every state') }}</h2>
                    </div>
                    <x-ui.button :href="route('chapters')" variant="secondary" icon-right="arrow-right">{{ __('All chapters') }}</x-ui.button>
                </div>
                <ul class="mt-10 flex flex-wrap gap-2">
                    @foreach ($states as $state)
                        <li>
                            <a href="{{ route('chapters') }}#state-{{ strtolower($state['code']) }}" class="inline-flex min-h-11 items-center gap-2 rounded-full border border-line bg-canvas py-1 pr-4 pl-1.5 text-sm font-medium text-ink transition-colors hover:border-brand-200 hover:bg-brand-50">
                                <span class="flex h-8 min-w-8 items-center justify-center rounded-full bg-white px-1.5 text-[11px] font-bold text-brand-700 ring-1 ring-line">{{ $state['code'] }}</span>{{ $state['name'] }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    {{-- Parents: check a school against the public register --}}
    @if (Route::has('verify.index'))
        <section class="mx-auto max-w-6xl px-4 pt-16 sm:px-6 sm:pt-24" aria-labelledby="verify-heading">
            <div class="grid items-center gap-10 rounded-[2rem] bg-ink p-6 text-white sm:p-10 lg:grid-cols-[minmax(0,1.1fr)_minmax(0,0.9fr)] lg:gap-14 lg:p-14">
                <div>
                    <p class="kicker !text-accent-300">{{ __('For parents') }}</p>
                    <h2 id="verify-heading" class="mt-3 text-3xl font-bold tracking-tight text-balance sm:text-4xl">{{ __('Is your child\'s school a NAPPS member?') }}</h2>
                    <p class="mt-4 max-w-lg text-lg leading-relaxed text-ink-300">{{ __('Every member school has a membership number and a certificate with a QR code. Check it against the live register before you enrol.') }}</p>
                    <form method="GET" action="{{ route('verify.index') }}" role="search" class="mt-8 flex flex-col gap-2 rounded-2xl bg-white p-2 sm:flex-row">
                        <label for="home-verify-q" class="sr-only">{{ __('School name or membership number') }}</label>
                        <div class="relative flex-1">
                            <x-ui.icon name="search" size="size-5" class="pointer-events-none absolute top-1/2 left-3.5 -translate-y-1/2 text-placeholder" />
                            <input id="home-verify-q" name="q" type="search" minlength="3" required autocomplete="off" placeholder="{{ __('School name or NAPPS-KN-00012') }}"
                                class="block min-h-12 w-full rounded-xl border-0 bg-transparent py-3 pr-3 pl-11 text-base text-ink focus:bg-canvas focus:ring-2 focus:ring-brand-100">
                        </div>
                        <x-ui.button type="submit" variant="brand" size="lg">{{ __('Verify') }}</x-ui.button>
                    </form>
                    <p class="mt-4 flex items-center gap-2 text-sm text-ink-300"><x-ui.icon name="scan-line" size="size-4" class="text-accent-300" />{{ __('Or scan the QR code on the certificate with your phone camera.') }}</p>
                </div>

                {{-- What a result looks like (decorative) --}}
                <div class="mx-auto w-full max-w-sm overflow-hidden rounded-3xl bg-white text-ink" aria-hidden="true">
                    <div class="flex items-center gap-3 bg-brand-700 px-5 py-4 text-white">
                        <span class="flex size-9 items-center justify-center rounded-full bg-accent-400 text-ink"><x-ui.icon name="shield-check" size="size-5" /></span>
                        <p class="text-sm font-semibold">{{ __('Verified :org member school', ['org' => config('napps.name')]) }}</p>
                    </div>
                    <div class="p-5">
                        <p class="flex items-center justify-between gap-2 text-lg font-semibold">{{ __('Al-Ihsan Model Academy') }} <span class="rounded-full bg-chip px-2 py-0.5 text-[11px] font-semibold text-muted">{{ __('Example') }}</span></p>
                        <dl class="mt-4 grid grid-cols-2 gap-x-4 gap-y-3 text-sm">
                            <div><dt class="text-xs text-muted">{{ __('Membership number') }}</dt><dd class="font-semibold tabular">NAPPS-KN-00012</dd></div>
                            <div><dt class="text-xs text-muted">{{ __('Member since') }}</dt><dd class="font-semibold">{{ __('March 2019') }}</dd></div>
                            <div class="col-span-2"><dt class="text-xs text-muted">{{ __('Chapter') }}</dt><dd class="font-semibold">{{ __('Kano Municipal Chapter, Kano') }}</dd></div>
                        </dl>
                    </div>
                </div>
            </div>
        </section>
    @endif

    {{-- Join NAPPS in 3 simple steps (napps.com.ng) --}}
    <section class="mx-auto max-w-6xl px-4 pt-16 sm:px-6 sm:pt-24" aria-labelledby="join-steps-heading">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div class="max-w-2xl">
                <p class="kicker">{{ __('Membership') }}</p>
                <h2 id="join-steps-heading" class="mt-3 text-3xl font-bold tracking-tight text-ink text-balance sm:text-4xl">{{ __('Join NAPPS in 3 simple steps') }}</h2>
            </div>
            <x-ui.button :href="route('join')" variant="secondary" icon-right="arrow-right">{{ __('How to join') }}</x-ui.button>
        </div>
        <ol class="mt-10 grid gap-4 md:grid-cols-3">
            @foreach ([
                [__('Connect locally'), __('Identify with your ward, LGA and state chapter. Attend a meeting or confirm your local branch.')],
                [__('Register online'), __('Create your account with your phone number and apply for your school. Your chapter checks your documents.')],
                [__('Activate membership'), __('Pay your national dues online. Your digital membership ID and certificate are issued once confirmed.')],
            ] as $i => [$title, $text])
                <li class="flex flex-col rounded-3xl border border-line bg-white p-6 sm:p-7" x-reveal="{{ $i * 40 }}">
                    <span class="text-5xl leading-none font-bold tracking-[-0.04em] text-brand-600 tabular" aria-hidden="true">{{ sprintf('%02d', $i + 1) }}</span>
                    <h3 class="mt-8 text-lg font-semibold text-ink"><span class="sr-only">{{ __('Step :n:', ['n' => $i + 1]) }} </span>{{ $title }}</h3>
                    <p class="mt-2 text-sm leading-relaxed text-muted">{{ $text }}</p>
                </li>
            @endforeach
        </ol>
        <p class="mt-8 text-center text-sm text-muted">{{ __('Parents: ask your school or chapter to add you. You cannot self-register.') }}</p>
    </section>

    @include('public.partials.partner')
</x-layouts.public>
