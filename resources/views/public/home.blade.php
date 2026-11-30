<x-layouts.public>
    {{-- Hero: headline and actions beside a preview built from the real UI kit --}}
    <section class="relative overflow-hidden border-b border-line bg-canvas">
        <div class="pointer-events-none absolute inset-0" aria-hidden="true"
            style="background: radial-gradient(55% 60% at 88% 8%, color-mix(in oklch, var(--color-brand-600) 16%, transparent), transparent 70%), radial-gradient(40% 45% at 0% 100%, color-mix(in oklch, var(--color-accent-400) 12%, transparent), transparent 70%);"></div>
        <div class="pointer-events-none absolute inset-0 bg-[linear-gradient(to_right,rgb(16_24_40/0.04)_1px,transparent_1px),linear-gradient(to_bottom,rgb(16_24_40/0.04)_1px,transparent_1px)] bg-size-[56px_56px] [mask-image:radial-gradient(70%_60%_at_50%_30%,black,transparent)]" aria-hidden="true"></div>

        <div class="relative mx-auto grid max-w-6xl items-center gap-14 px-4 py-14 sm:px-6 sm:py-20 lg:grid-cols-[minmax(0,1.05fr)_minmax(0,0.95fr)] lg:py-24">
            <div data-enter>
                <a href="{{ route('events.index') }}" class="group inline-flex min-h-9 items-center gap-2 rounded-full border border-line bg-white py-1 pr-3 pl-1 text-sm font-medium text-ink shadow-sm hover:border-brand-200">
                    <span class="rounded-full bg-brand-600 px-2 py-0.5 text-xs font-semibold text-white">{{ __('New') }}</span>
                    {{ __('Events with RSVP and QR check-in') }}
                    <x-ui.icon name="arrow-right" size="size-3.5" class="text-muted transition-transform motion-safe:group-hover:translate-x-0.5" />
                </a>
                <h1 class="display-2 mt-6 text-ink">
                    {{ __('Collect your fees. Keep your records.') }}
                    <span class="text-brand-600">{{ __('Stand together.') }}</span>
                </h1>
                <p class="mt-5 max-w-xl text-lg leading-relaxed text-muted">
                    {{ __('One platform for NAPPS schools to bill parents, chase arrears, file claims, track leases and run the association from chapter to national.') }}
                </p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <x-ui.button :href="route('join')" variant="brand" size="lg" icon-right="arrow-right">{{ __('Join as a school') }}</x-ui.button>
                    <x-ui.button :href="route('login')" variant="secondary" size="lg">{{ __('Sign in') }}</x-ui.button>
                </div>
                <ul class="mt-8 flex flex-wrap gap-x-5 gap-y-2 text-sm text-muted">
                    @foreach ([__('Works on any phone'), __('Pay dues online'), __('NDPA 2023 compliant')] as $point)
                        <li class="flex items-center gap-1.5"><x-ui.icon name="circle-check" size="size-4" class="text-brand-600" />{{ $point }}</li>
                    @endforeach
                </ul>
            </div>

            {{-- Product preview (decorative) --}}
            <div class="relative mx-auto w-full max-w-md lg:max-w-none" aria-hidden="true">
                <div class="rounded-3xl border border-line bg-white p-5 shadow-panel">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-muted">{{ __('Al-Ihsan Model Academy') }}</p>
                        <p class="mt-0.5 flex items-center gap-2 font-semibold text-ink">{{ __('First term collections') }} <span class="rounded-full bg-naija-50 px-2 py-0.5 text-xs font-semibold text-naija-700">82% {{ __('paid') }}</span></p>
                    </div>
                    <div class="mt-5 grid grid-cols-2 gap-3">
                        <div class="rounded-2xl bg-canvas p-3">
                            <p class="text-xs text-muted">{{ __('Collected') }}</p>
                            <p class="mt-1 text-xl font-bold tracking-tight text-ink tabular">₦4.21m</p>
                        </div>
                        <div class="rounded-2xl bg-canvas p-3">
                            <p class="text-xs text-muted">{{ __('Outstanding') }}</p>
                            <p class="mt-1 text-xl font-bold tracking-tight text-ink tabular">₦862k</p>
                        </div>
                    </div>
                    <div class="mt-5 flex h-24 items-end gap-2">
                        @foreach ([38, 52, 44, 70, 62, 84, 76, 92] as $i => $h)
                            <div class="flex-1 rounded-t-md {{ $i === 7 ? 'bg-brand-600' : 'bg-brand-100' }}" style="height: {{ $h }}%"></div>
                        @endforeach
                    </div>
                    <ul class="mt-5 divide-y divide-line text-sm">
                        @foreach ([['AB', 'Amina Bello', 'JSS 2', __('Paid'), 'bg-naija-50 text-naija-700'], ['MU', 'Musa Umar', 'Basic 4', __('Part-paid'), 'bg-gold-50 text-gold'], ['ZA', 'Zainab Ali', 'SS 1', __('Overdue'), 'bg-danger-50 text-danger']] as [$ini, $name, $class, $state, $tone])
                            <li class="flex items-center gap-3 py-2.5">
                                <span class="flex size-8 items-center justify-center rounded-full bg-brand-50 text-[11px] font-semibold text-brand-700">{{ $ini }}</span>
                                <span class="min-w-0 flex-1"><span class="block truncate font-medium text-ink">{{ $name }}</span><span class="block text-xs text-muted">{{ $class }}</span></span>
                                <span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $tone }}">{{ $state }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>

                <div class="absolute -bottom-16 -left-4 hidden w-60 rounded-2xl border border-line bg-white p-4 shadow-float sm:block lg:-left-10">
                    <div class="flex items-center gap-3">
                        <span class="flex w-11 flex-col items-center rounded-xl border border-line py-1">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-brand-700">{{ now()->addDays(9)->format('M') }}</span>
                            <span class="text-lg leading-none font-bold text-ink">{{ now()->addDays(9)->format('j') }}</span>
                        </span>
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-ink">{{ __('Chapter AGM') }}</p>
                            <p class="text-xs text-muted">{{ __(':count going', ['count' => 124]) }}</p>
                        </div>
                        <x-ui.icon name="qr-code" size="size-6" class="ml-auto text-ink" />
                    </div>
                </div>

                <div class="absolute -top-5 -right-3 flex items-center gap-2 rounded-full border border-line bg-white py-1.5 pr-3 pl-1.5 text-xs font-semibold text-ink shadow-card lg:-right-6">
                    <img src="{{ asset('images/napps-seal.png') }}" alt="" class="size-7 rounded-full" width="28" height="28" decoding="async">
                    {{ __('Certificate issued') }}
                </div>
            </div>
        </div>
    </section>

    {{-- Live figures --}}
    <section class="border-b border-line bg-white">
        <dl class="mx-auto grid max-w-6xl grid-cols-1 divide-y divide-line px-4 sm:grid-cols-3 sm:divide-x sm:divide-y-0 sm:px-6">
            @foreach ([
                [$stats['schools'], trans_choice('Member school|Member schools', $stats['schools']), __('verified and certified')],
                [$stats['chapters'], trans_choice('Chapter|Chapters', $stats['chapters']), __('running their own dashboards')],
                [$stats['states'], __('States + FCT'), __('one association, every level')],
            ] as [$value, $label, $hint])
                <div class="flex flex-col gap-1 py-8 sm:px-8 sm:first:pl-0">
                    <dt class="order-2 text-base font-semibold text-ink">{{ $label }}</dt>
                    <dd class="order-1 text-5xl font-bold tracking-[-0.04em] text-ink tabular sm:text-6xl" x-count-up="{{ $value }}">{{ number_format($value) }}</dd>
                    <p class="order-3 text-sm text-muted">{{ $hint }}</p>
                </div>
            @endforeach
        </dl>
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
            <div class="relative overflow-hidden rounded-3xl bg-ink p-6 text-white md:col-span-3" x-reveal="40">
                <div class="pointer-events-none absolute -top-16 -right-10 size-56 rounded-full bg-brand-600/30 blur-3xl" aria-hidden="true"></div>
                <ul class="relative grid gap-5 sm:grid-cols-3 md:grid-cols-1 lg:grid-cols-3">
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
                <div class="rounded-3xl border border-line bg-white p-5 shadow-card">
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
                <div class="relative -mt-4 ml-auto w-4/5 rounded-3xl border border-line bg-white p-4 shadow-card sm:-mr-6">
                    <p class="text-xs font-semibold text-muted">{{ __('Kano Chapter · chat') }}</p>
                    <p class="mt-2 inline-block rounded-2xl rounded-bl-md bg-chip px-3 py-2 text-sm text-ink">{{ __('Has anyone used the new claim pack yet?') }}</p>
                    <p class="mt-2 ml-auto w-fit rounded-2xl rounded-br-md bg-brand-600 px-3 py-2 text-sm font-medium text-white">{{ __('Yes, filed ours on Monday.') }}</p>
                </div>
            </div>
        </div>
    </section>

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
        <div class="relative mx-auto max-w-6xl overflow-hidden rounded-[2rem] bg-forest text-white">
            <div class="pointer-events-none absolute -top-24 -right-16 size-80 rounded-full bg-brand-500/40 blur-3xl" aria-hidden="true"></div>
            <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(rgb(255_255_255/0.07)_1px,transparent_1px)] bg-size-[18px_18px]" aria-hidden="true"></div>
            <div class="relative flex flex-col items-start gap-8 px-6 py-12 sm:flex-row sm:items-center sm:justify-between sm:px-12 sm:py-14">
                <div class="flex items-center gap-5">
                    <img src="{{ asset('images/napps-seal.png') }}" alt="" class="hidden h-20 w-auto sm:block" width="86" height="80" loading="lazy" decoding="async">
                    <div class="max-w-xl">
                        <h2 class="text-2xl font-bold tracking-tight text-balance sm:text-3xl">{{ __('Ready to bring your school into NAPPS?') }}</h2>
                        <p class="mt-2 text-white/70">{{ __('Apply through your state and chapter. Verification and approval happen online.') }}</p>
                    </div>
                </div>
                <x-ui.button :href="route('join')" variant="secondary" size="lg" icon-right="arrow-right" class="shrink-0 border-transparent">{{ __('Join as a school') }}</x-ui.button>
            </div>
        </div>
    </section>
</x-layouts.public>
