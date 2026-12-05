<x-layouts.public>
    {{--
        Hero: a solid NAPPS green field (no gradients, no patterns). The
        product preview below the headline overlaps the field's bottom edge
        onto white, so the page has depth without decoration.
    --}}
    <section class="relative overflow-x-clip bg-white">
        <div class="absolute inset-x-0 top-0 bottom-20 bg-brand-700 sm:bottom-36 lg:bottom-44" aria-hidden="true"></div>

        <div class="relative mx-auto max-w-6xl px-4 pt-12 sm:px-6 sm:pt-20">
            <div class="mx-auto flex max-w-3xl flex-col items-center text-center text-white" data-enter>
                <a href="{{ route('events.index') }}" class="group inline-flex min-h-11 items-center gap-2 rounded-full bg-brand-800 py-1 pr-4 pl-1.5 text-sm font-medium text-white hover:bg-brand-900">
                    <span class="rounded-full bg-accent-300 px-2 py-0.5 text-xs font-bold text-ink">{{ __('New') }}</span>
                    {{ __('Events with RSVP and QR check-in') }}
                    <x-ui.icon name="arrow-right" size="size-3.5" class="text-white/75 transition-transform motion-safe:group-hover:translate-x-0.5" />
                </a>
                <h1 class="mt-7 text-[clamp(38px,6.4vw,74px)] leading-[1.03] font-bold tracking-[-0.035em] text-balance">
                    {{ __('Collect your fees. Keep your records.') }}
                    <span class="text-accent-300">{{ __('Stand together.') }}</span>
                </h1>
                <p class="mt-6 max-w-2xl text-lg leading-relaxed text-white/85 sm:text-xl">
                    {{ __('One platform for NAPPS schools to bill parents, chase arrears, file claims, track leases and run the association from chapter to national.') }}
                </p>
                <div class="mt-9 flex w-full flex-col justify-center gap-3 sm:w-auto sm:flex-row">
                    <x-ui.button :href="route('join')" variant="inverse" size="lg" icon-right="arrow-right">{{ __('Join as a school') }}</x-ui.button>
                    <x-ui.button :href="route('login')" variant="inverse-outline" size="lg">{{ __('Sign in') }}</x-ui.button>
                </div>
                <ul class="mt-7 flex flex-wrap justify-center gap-x-6 gap-y-2 text-sm text-white/85">
                    @foreach ([__('Works on any phone'), __('Pay dues online'), __('NDPA 2023 compliant')] as $point)
                        <li class="flex items-center gap-1.5"><x-ui.icon name="circle-check" size="size-4" class="text-accent-300" />{{ $point }}</li>
                    @endforeach
                </ul>
            </div>

            {{-- Product preview, built from the real UI kit (decorative) --}}
            <div class="relative mx-auto mt-12 max-w-5xl sm:mt-16" aria-hidden="true">
                <div class="rounded-[1.75rem] bg-white p-1.5 ring-1 ring-ink/10 sm:p-2">
                    <div class="overflow-hidden rounded-[1.375rem] border border-line bg-canvas text-left">
                        {{-- App bar --}}
                        <div class="flex items-center gap-3 border-b border-line bg-white px-4 py-3">
                            <span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-brand-700 text-[11px] font-bold text-white">AI</span>
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-ink">{{ __('Al-Ihsan Model Academy') }}</p>
                                <p class="truncate text-xs text-muted">{{ __('Bursar · Kano Municipal Chapter') }}</p>
                            </div>
                            <span class="ml-auto hidden min-w-52 items-center gap-2 rounded-full border border-line bg-canvas px-3 py-1.5 text-xs text-placeholder md:flex">
                                <x-ui.icon name="search" size="size-3.5" />{{ __('Search pupils, invoices…') }}
                            </span>
                            <span class="relative ml-auto flex size-8 items-center justify-center rounded-full text-muted md:ml-0">
                                <x-ui.icon name="bell" size="size-4" />
                                <span class="absolute top-1.5 right-1.5 size-1.5 rounded-full bg-danger"></span>
                            </span>
                        </div>

                        <div class="grid gap-3 p-3 sm:p-4 md:grid-cols-12">
                            {{-- Collections --}}
                            <div class="rounded-2xl border border-line bg-white p-4 sm:p-5 md:col-span-7">
                                <div class="flex items-start justify-between gap-3">
                                    <div>
                                        <p class="text-xs font-medium text-muted">{{ __('First term collections') }}</p>
                                        <p class="mt-1 text-2xl font-bold tracking-tight text-ink tabular sm:text-3xl">₦4,210,500</p>
                                        <p class="mt-0.5 text-xs text-muted">{{ __('of :amount billed', ['amount' => '₦5,072,000']) }}</p>
                                    </div>
                                    <span class="rounded-full bg-naija-50 px-2 py-0.5 text-xs font-semibold text-naija-700">82% {{ __('paid') }}</span>
                                </div>
                                <div class="mt-4 h-2 overflow-hidden rounded-full bg-chip"><div class="h-full w-[82%] rounded-full bg-brand-600"></div></div>
                                <div class="mt-5 flex h-24 items-end gap-1.5 sm:h-28">
                                    @foreach ([34, 48, 42, 66, 58, 80, 72, 90, 64, 86, 78, 95] as $i => $h)
                                        <div class="flex-1 rounded-t-md {{ $i === 11 ? 'bg-brand-600' : 'bg-brand-100' }}" style="height: {{ $h }}%"></div>
                                    @endforeach
                                </div>
                                <div class="mt-2 flex justify-between text-[11px] font-medium text-placeholder"><span>{{ __('Week 1') }}</span><span>{{ __('Week 12') }}</span></div>
                            </div>

                            {{-- Recent payments --}}
                            <div class="hidden rounded-2xl border border-line bg-white p-4 sm:block sm:p-5 md:col-span-5">
                                <p class="flex items-center justify-between text-xs font-medium text-muted">{{ __('Recent payments') }} <span class="font-semibold text-brand-700">{{ __('Today') }}</span></p>
                                <ul class="mt-2 divide-y divide-line text-sm">
                                    @foreach ([['AB', 'Amina Bello', 'JSS 2', '₦45,000', __('Paid'), 'bg-naija-50 text-naija-700'], ['MU', 'Musa Umar', 'Basic 4', '₦20,000', __('Part-paid'), 'bg-gold-50 text-gold'], ['IO', 'Ifeoma Okafor', 'Nursery 2', '₦35,000', __('Paid'), 'bg-naija-50 text-naija-700'], ['ZA', 'Zainab Ali', 'SS 1', '₦62,500', __('Paid'), 'bg-naija-50 text-naija-700']] as [$ini, $name, $class, $amount, $state, $tone])
                                        <li class="flex items-center gap-3 py-2.5">
                                            <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-brand-50 text-[11px] font-semibold text-brand-700">{{ $ini }}</span>
                                            <span class="min-w-0 flex-1"><span class="block truncate font-medium text-ink">{{ $name }}</span><span class="block text-xs text-muted">{{ $class }} · {{ __('Transfer') }}</span></span>
                                            <span class="text-right"><span class="block font-semibold text-ink tabular">{{ $amount }}</span><span class="mt-0.5 inline-block rounded-full px-1.5 text-[11px] font-semibold {{ $tone }}">{{ $state }}</span></span>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>

                            {{-- Membership --}}
                            <div class="hidden items-center gap-4 rounded-2xl border border-line bg-white p-4 md:col-span-4 md:flex">
                                <img src="{{ asset('images/napps-seal.png') }}" alt="" class="h-12 w-auto shrink-0" width="52" height="48" decoding="async">
                                <div class="min-w-0">
                                    <p class="text-xs font-medium text-muted">{{ __('NAPPS membership') }}</p>
                                    <p class="mt-0.5 font-semibold text-ink">{{ __('2026 dues paid') }}</p>
                                    <p class="text-xs font-semibold tracking-wide text-brand-700 tabular">NAPPS-KN-00012</p>
                                </div>
                            </div>

                            {{-- Arrears --}}
                            <div class="hidden rounded-2xl border border-line bg-white p-4 md:col-span-4 md:block">
                                <p class="text-xs font-medium text-muted">{{ __('Arrears over 90 days') }}</p>
                                <p class="mt-1 flex items-baseline justify-between gap-2"><span class="font-semibold text-ink">{{ __(':count families', ['count' => 14]) }}</span><span class="text-sm font-semibold text-ink tabular">₦862,000</span></p>
                                <div class="mt-3 flex items-center gap-1">
                                    @foreach ([1, 1, 1, 0, 0] as $done)
                                        <span class="h-1.5 flex-1 rounded-full {{ $done ? 'bg-accent-500' : 'bg-chip' }}"></span>
                                    @endforeach
                                </div>
                                <p class="mt-2 text-xs text-muted">{{ __('Claim pack: demand letter sent') }}</p>
                            </div>

                            {{-- Event --}}
                            <div class="hidden items-center gap-3 rounded-2xl border border-line bg-white p-4 md:col-span-4 md:flex">
                                <span class="flex w-12 shrink-0 flex-col items-center rounded-xl border border-line py-1.5">
                                    <span class="text-[10px] font-bold uppercase tracking-wider text-brand-700">{{ now()->addDays(9)->translatedFormat('M') }}</span>
                                    <span class="text-lg leading-none font-bold text-ink">{{ now()->addDays(9)->format('j') }}</span>
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate font-semibold text-ink">{{ __('Chapter AGM') }}</p>
                                    <p class="text-xs text-muted">{{ __(':count going', ['count' => 124]) }}</p>
                                </div>
                                <x-ui.icon name="qr-code" size="size-7" class="text-ink" />
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Live figures --}}
    <section class="border-b border-line bg-white" aria-labelledby="figures-heading">
        <div class="mx-auto max-w-6xl px-4 pt-14 sm:px-6 sm:pt-20">
            <h2 id="figures-heading" class="text-center text-sm font-semibold text-muted">{{ __('The association today, live from the register') }}</h2>
            <dl class="mt-6 grid grid-cols-3 divide-x divide-line border-t border-line">
                @foreach ([
                    [$stats['schools'], trans_choice('Member school|Member schools', $stats['schools']), __('verified and certified')],
                    [$stats['chapters'], trans_choice('Chapter|Chapters', $stats['chapters']), __('running their own dashboards')],
                    [$stats['states'], __('States + FCT'), __('one association, every level')],
                ] as [$value, $label, $hint])
                    <div class="flex flex-col items-center gap-1 px-1 py-7 text-center sm:px-6 sm:py-8">
                        <dt class="order-2 text-sm font-semibold text-ink sm:text-base">{{ $label }}</dt>
                        <dd class="order-1 text-4xl font-bold tracking-[-0.04em] text-brand-700 tabular sm:text-6xl" x-count-up="{{ $value }}">{{ number_format($value) }}</dd>
                        <p class="order-3 hidden text-sm text-muted sm:block">{{ $hint }}</p>
                    </div>
                @endforeach
            </dl>
        </div>
    </section>

    {{-- What members get: bento --}}
    <section class="mx-auto max-w-6xl px-4 py-16 sm:px-6 sm:py-24" aria-labelledby="features-heading">
        <div class="max-w-2xl">
            <p class="kicker">{{ __('What members get') }}</p>
            <h2 id="features-heading" class="mt-3 text-3xl font-bold tracking-tight text-ink text-balance sm:text-4xl">{{ __('Built around the problems proprietors raised') }}</h2>
        </div>

        <div class="mt-10 grid gap-4 md:grid-cols-6">
            <div class="relative overflow-hidden rounded-3xl border border-line bg-white p-6 md:col-span-4 sm:p-8" x-reveal>
                <span class="flex size-11 items-center justify-center rounded-2xl bg-brand-50 text-brand-700"><x-ui.icon name="receipt" /></span>
                <h3 class="mt-5 text-xl font-semibold text-ink">{{ __('Fees & collections') }}</h3>
                <p class="mt-2 max-w-md text-sm leading-relaxed text-muted">{{ __('Bulk term invoices, a virtual account for every family, instalment plans and an arrears report you can act on.') }}</p>
                <div class="mt-6 flex flex-wrap gap-2" aria-hidden="true">
                    @foreach ([__('Term invoices'), __('Virtual accounts'), __('Instalments'), __('SMS reminders'), __('Receipts')] as $chip)
                        <span class="rounded-full border border-line bg-canvas px-3 py-1 text-xs font-medium text-ink">{{ $chip }}</span>
                    @endforeach
                </div>
            </div>
            <div class="rounded-3xl border border-line bg-white p-6 md:col-span-2" x-reveal="40">
                <span class="flex size-11 items-center justify-center rounded-2xl bg-gold-50 text-gold"><x-ui.icon name="gavel" /></span>
                <h3 class="mt-5 text-lg font-semibold text-ink">{{ __('Debt claims') }}</h3>
                <p class="mt-2 text-sm leading-relaxed text-muted">{{ __('Turn a 90-day debt into a claim pack, then track it from demand letter to judgment.') }}</p>
                <div class="mt-5 flex items-center gap-1.5" aria-hidden="true">
                    @foreach ([1, 1, 1, 0, 0] as $done)
                        <span class="h-1.5 flex-1 rounded-full {{ $done ? 'bg-accent-500' : 'bg-chip' }}"></span>
                    @endforeach
                </div>
            </div>
            @foreach ([
                ['folder', __('Records & retention'), __('Student and staff files that move with the pupil, with transfer clearance between member schools.'), 'bg-sky-50 text-sky'],
                ['building-2', __('Facilities & leases'), __('Lease register, renewal reminders and a vault, so no school loses its premises by surprise.'), 'bg-brand-50 text-brand-700'],
                ['calendar-days', __('Events & elections'), __('RSVPs, QR check-in at the door, minutes, and one-school-one-vote elections.'), 'bg-naija-50 text-naija-700'],
            ] as $i => [$icon, $title, $text, $tone])
                <div class="rounded-3xl border border-line bg-white p-6 md:col-span-2" x-reveal="{{ $i * 40 }}">
                    <span class="flex size-11 items-center justify-center rounded-2xl {{ $tone }}"><x-ui.icon :name="$icon" /></span>
                    <h3 class="mt-5 text-lg font-semibold text-ink">{{ $title }}</h3>
                    <p class="mt-2 text-sm leading-relaxed text-muted">{{ $text }}</p>
                </div>
            @endforeach
            <div class="rounded-3xl border border-line bg-white p-6 md:col-span-3" x-reveal>
                <span class="flex size-11 items-center justify-center rounded-2xl bg-brand-50 text-brand-700"><x-ui.icon name="clipboard-list" /></span>
                <h3 class="mt-5 text-lg font-semibold text-ink">{{ __('Surveys & templates') }}</h3>
                <p class="mt-2 text-sm leading-relaxed text-muted">{{ __('Needs surveys with results by chapter and state, and a library of legally reviewed documents.') }}</p>
            </div>
            <div class="rounded-3xl bg-ink p-6 text-white md:col-span-3" x-reveal="40">
                <ul class="grid gap-5 sm:grid-cols-3 md:grid-cols-1 lg:grid-cols-3">
                    @foreach ([
                        ['smartphone', __('Made for phones'), __('Light pages that load on 3G.')],
                        ['lock', __('Private by design'), __('Each level sees only its own data.')],
                        ['network', __('Dues split for you'), __('Chapter, state and national shares.')],
                    ] as [$icon, $title, $text])
                        <li>
                            <x-ui.icon :name="$icon" class="text-accent-300" />
                            <p class="mt-3 font-semibold">{{ $title }}</p>
                            <p class="mt-1 text-sm text-ink-300">{{ $text }}</p>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </section>

    {{-- Upcoming events and news, from the Announcements module --}}
    @if (View::exists('announcements::home.highlights'))
        @include('announcements::home.highlights')
    @endif

    {{-- Community: show the product, not just describe it --}}
    <section class="border-y border-line bg-surface">
        <div class="mx-auto grid max-w-6xl gap-12 px-4 py-16 sm:px-6 sm:py-24 lg:grid-cols-2 lg:items-center">
            <div>
                <p class="kicker">{{ __('Members-only community') }}</p>
                <h2 class="mt-3 text-3xl font-bold tracking-tight text-ink text-balance sm:text-4xl">{{ __('Your chapter, in your pocket') }}</h2>
                <p class="mt-4 max-w-lg text-lg leading-relaxed text-muted">{{ __('A private feed, forums, groups and chat for proprietors. Only verified member schools can join.') }}</p>
                <ul class="mt-8 space-y-4">
                    @foreach ([
                        ['house', __('A home feed for your chapter, state and the national body, with official posts pinned to the top.')],
                        ['messages-square', __('Forums where questions get answered and the best answer is marked.')],
                        ['message-circle', __('Chat with a colleague or your whole chapter, even on a weak connection.')],
                    ] as [$icon, $text])
                        <li class="flex gap-3">
                            <span class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-700"><x-ui.icon :name="$icon" size="size-4" /></span>
                            <span class="pt-1.5 text-ink">{{ $text }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>

            {{-- Illustration built from the real UI kit (decorative) --}}
            <div class="relative mx-auto w-full max-w-md" aria-hidden="true">
                <div class="rounded-3xl border border-line bg-white p-5">
                    <div class="flex items-center gap-3">
                        <span class="flex size-10 items-center justify-center rounded-full bg-brand-50 text-sm font-semibold text-brand-700">HI</span>
                        <div class="min-w-0">
                            <p class="flex items-center gap-2 font-semibold text-ink">{{ __('Chapter secretariat') }} <x-ui.badge tone="brand"><x-ui.icon name="pin" size="size-3" /> {{ __('Pinned') }}</x-ui.badge></p>
                            <p class="text-xs text-muted">{{ __('Chapter executive · 2h') }}</p>
                        </div>
                    </div>
                    <p class="mt-4 text-[0.95rem] leading-relaxed text-ink">{{ __('Reminder: 2026 dues close on 31 March. Pay online from your dashboard and your certificate updates the same day.') }}</p>
                    <div class="mt-4 flex items-center gap-5 border-t border-line pt-3 text-sm font-semibold text-muted">
                        <span class="flex items-center gap-1.5 text-danger"><x-ui.icon name="heart" size="size-4" fill="currentColor" /> 24</span>
                        <span class="flex items-center gap-1.5"><x-ui.icon name="message-circle" size="size-4" /> 9</span>
                    </div>
                </div>
                <div class="relative -mt-4 ml-auto w-4/5 rounded-3xl border border-line bg-white p-4 sm:-mr-6">
                    <p class="text-xs font-semibold text-muted">{{ __('Kano Chapter · chat') }}</p>
                    <p class="mt-2 inline-block rounded-2xl rounded-bl-md bg-chip px-3 py-2 text-sm text-ink">{{ __('Has anyone used the new claim pack yet?') }}</p>
                    <p class="mt-2 ml-auto w-fit rounded-2xl rounded-br-md bg-brand-600 px-3 py-2 text-sm font-medium text-white">{{ __('Yes, filed ours on Monday.') }}</p>
                </div>
            </div>
        </div>
    </section>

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
                        <span class="flex size-9 items-center justify-center rounded-full bg-white text-brand-700"><x-ui.icon name="shield-check" size="size-5" /></span>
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

    {{-- How joining works --}}
    <section class="mx-auto max-w-6xl px-4 py-16 sm:px-6 sm:py-24" aria-labelledby="join-steps-heading">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div class="max-w-2xl">
                <p class="kicker">{{ __('Joining') }}</p>
                <h2 id="join-steps-heading" class="mt-3 text-3xl font-bold tracking-tight text-ink text-balance sm:text-4xl">{{ __('Three steps to membership') }}</h2>
            </div>
            <x-ui.button :href="route('join')" variant="secondary" icon-right="arrow-right">{{ __('How to join') }}</x-ui.button>
        </div>
        <ol class="relative mt-12 grid gap-8 md:grid-cols-3 md:gap-6 md:before:absolute md:before:top-5 md:before:right-[16%] md:before:left-[16%] md:before:h-px md:before:bg-line">
            @foreach ([
                [__('Apply online'), __('Register with your phone number, add your school details and upload your approval documents.')],
                [__('Your chapter verifies'), __('Chapter executives check your documents and may visit. You follow every step on your phone.')],
                [__('Pay dues, get certified'), __('Pay your first dues online. Your membership number and certificate are issued at once.')],
            ] as $i => [$title, $text])
                <li class="relative flex gap-4 md:flex-col md:items-center md:text-center" x-reveal="{{ $i * 40 }}">
                    <span class="relative z-10 flex size-10 shrink-0 items-center justify-center rounded-full bg-ink text-sm font-bold text-white ring-8 ring-canvas tabular">{{ $i + 1 }}</span>
                    <div>
                        <h3 class="font-semibold text-ink md:mt-4">{{ $title }}</h3>
                        <p class="mt-1.5 text-sm leading-relaxed text-muted md:mx-auto md:max-w-xs">{{ $text }}</p>
                    </div>
                </li>
            @endforeach
        </ol>
        <p class="mt-10 text-center text-sm text-muted">{{ __('Parents: ask your school or chapter to add you. You cannot self-register.') }}</p>
    </section>

    {{-- Join CTA --}}
    <section class="px-4 sm:px-6">
        <div class="mx-auto max-w-6xl rounded-[2rem] bg-brand-700 text-white">
            <div class="flex flex-col items-start gap-8 px-6 py-12 sm:flex-row sm:items-center sm:justify-between sm:px-12 sm:py-14">
                <div class="flex items-center gap-5">
                    <span class="hidden shrink-0 rounded-2xl bg-white p-2 sm:block">
                        <img src="{{ asset('images/napps-seal.png') }}" alt="" class="h-16 w-auto" width="69" height="64" loading="lazy" decoding="async">
                    </span>
                    <div class="max-w-xl">
                        <h2 class="text-2xl font-bold tracking-tight text-balance sm:text-3xl">{{ __('Ready to bring your school into NAPPS?') }}</h2>
                        <p class="mt-2 text-white/85">{{ __('Apply through your state and chapter. Verification and approval happen online.') }}</p>
                    </div>
                </div>
                <x-ui.button :href="route('join')" variant="inverse" size="lg" icon-right="arrow-right" class="shrink-0">{{ __('Join as a school') }}</x-ui.button>
            </div>
        </div>
    </section>
</x-layouts.public>
