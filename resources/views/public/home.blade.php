<x-layouts.public>
    {{-- Hero: canvas with a soft green wash, the seal as the visual --}}
    <section class="relative overflow-hidden bg-canvas">
        <div
            class="pointer-events-none absolute inset-0"
            style="background: radial-gradient(60% 55% at 85% 0%, color-mix(in oklch, var(--color-brand-600) 14%, transparent), transparent 70%), radial-gradient(40% 40% at 0% 100%, color-mix(in oklch, var(--color-brand-600) 6%, transparent), transparent 70%);"
            aria-hidden="true"
        ></div>

        <div class="relative mx-auto grid max-w-6xl gap-12 px-4 py-14 sm:px-6 sm:py-20 lg:grid-cols-[minmax(0,1.15fr)_minmax(0,0.85fr)] lg:items-center lg:py-24">
            <div data-enter>
                <p class="kicker">{{ config('napps.full_name') }}</p>
                <h1 class="display-2 mt-4 text-ink">{{ __('Collect your fees. Keep your records. Stand together.') }}</h1>
                <p class="mt-5 max-w-xl text-lg leading-relaxed text-muted">
                    {{ __('One platform for NAPPS schools to bill parents, chase arrears, file claims, track leases and run the association from chapter to national.') }}
                </p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <x-ui.button :href="route('join')" variant="primary" size="lg" icon-right="arrow-right">{{ __('Join as a school') }}</x-ui.button>
                    <x-ui.button :href="route('login')" variant="secondary" size="lg">{{ __('Sign in') }}</x-ui.button>
                </div>
            </div>

            {{-- Seal visual (decorative) --}}
            <div class="hidden justify-center lg:flex lg:justify-end" aria-hidden="true">
                <div class="relative flex size-80 items-center justify-center">
                    <div class="absolute inset-0 rounded-full border border-line bg-white shadow-card"></div>
                    <div class="absolute inset-6 rounded-full border border-dashed border-brand-200"></div>
                    <div class="absolute inset-0 rounded-full bg-brand-50/60 blur-2xl"></div>
                    <img
                        src="{{ asset('images/napps-seal.png') }}"
                        alt=""
                        class="relative h-52 w-auto"
                        width="238"
                        height="222"
                        decoding="async"
                    >
                    <span class="absolute -left-4 top-10 flex items-center gap-2 rounded-full border border-line bg-white px-3 py-1.5 text-xs font-semibold text-ink shadow-card">
                        <span class="size-2 rounded-full bg-brand-600"></span>{{ __('Dues paid') }}
                    </span>
                    <span class="absolute -right-2 bottom-14 flex items-center gap-2 rounded-full border border-line bg-white px-3 py-1.5 text-xs font-semibold text-ink shadow-card">
                        <span class="size-2 rounded-full bg-accent-400"></span>{{ __('Certificate issued') }}
                    </span>
                </div>
            </div>
        </div>
    </section>

    {{-- Live figures, below the fold --}}
    <section class="mx-auto max-w-6xl px-4 sm:px-6">
        <dl class="flex flex-wrap items-center gap-3 border-b border-line py-8">
            @foreach ([
                [$stats['schools'], trans_choice('member school|member schools', $stats['schools'])],
                [$stats['chapters'], trans_choice('chapter|chapters', $stats['chapters'])],
                [$stats['states'], __('states + FCT')],
            ] as [$value, $label])
                <div class="flex items-baseline gap-2 rounded-full border border-line bg-white px-5 py-2.5">
                    <dt class="sr-only">{{ $label }}</dt>
                    <dd class="text-xl font-bold tabular text-ink">{{ number_format($value) }}</dd>
                    <span class="text-sm text-muted" aria-hidden="true">{{ $label }}</span>
                </div>
            @endforeach
        </dl>
        <p class="pb-8 text-sm text-muted">{{ __('Parents: ask your chapter to add you — you cannot self-register.') }}</p>
    </section>

    {{-- Public hubs --}}
    <section class="mx-auto max-w-6xl px-4 pt-8 sm:px-6">
        <div class="grid gap-3 sm:grid-cols-3">
            @foreach ([
                ['newspaper', __('News & updates'), __('Circulars and association news.'), 'news.index'],
                ['calendar-days', __('Events & webinars'), __('Meetings, training and AGMs.'), 'events.index'],
                ['briefcase', __('Job board'), __('Roles at member schools.'), 'jobs.index'],
            ] as [$icon, $title, $text, $route])
                <a href="{{ route($route) }}" class="group flex items-center gap-4 rounded-2xl border border-line bg-white p-4 transition-colors hover:border-brand-300">
                    <span class="flex size-11 shrink-0 items-center justify-center rounded-2xl bg-brand-50 text-brand-700"><x-ui.icon :name="$icon" /></span>
                    <span class="min-w-0 flex-1">
                        <span class="block font-semibold text-ink">{{ $title }}</span>
                        <span class="block text-sm text-muted">{{ $text }}</span>
                    </span>
                    <x-ui.icon name="arrow-right" size="size-4" class="shrink-0 text-placeholder transition-transform group-hover:translate-x-0.5 group-hover:text-brand-700" />
                </a>
            @endforeach
        </div>
    </section>

    {{-- Modules --}}
    <section class="mx-auto max-w-6xl px-4 py-16 sm:px-6 sm:py-24">
        <div class="max-w-2xl">
            <p class="kicker">{{ __('What members get') }}</p>
            <h2 class="mt-3 text-3xl font-bold tracking-tight text-ink text-balance sm:text-4xl">{{ __('Built around the problems proprietors raised') }}</h2>
        </div>

        <div class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ([
                ['receipt', __('Fees & collections'), __('Bulk term invoices, a virtual account for every family, instalment plans and an arrears report you can act on.')],
                ['gavel', __('Debt claims'), __('Turn a 90-day debt into a complete claim pack, then track it from demand letter to judgment.')],
                ['folder', __('Records & retention'), __('Student and staff files that move with the pupil, with transfer clearance between member schools.')],
                ['building-2', __('Facilities & leases'), __('Lease register, renewal reminders and a document vault, so no school loses its premises by surprise.')],
                ['megaphone', __('Announcements & events'), __('Circulars that reach every school by app and SMS, with read receipts, RSVPs and AGM voting.')],
                ['clipboard-list', __('Surveys & templates'), __('Needs surveys with results by chapter and state, and a library of legally reviewed documents.')],
            ] as $i => [$icon, $title, $text])
                <div x-reveal="{{ $i * 40 }}" class="rounded-2xl border border-line bg-white p-6">
                    <span class="flex size-11 items-center justify-center rounded-2xl bg-brand-50 text-brand-700"><x-ui.icon :name="$icon" /></span>
                    <h3 class="mt-5 font-semibold text-ink">{{ $title }}</h3>
                    <p class="mt-2 text-sm leading-relaxed text-muted">{{ $text }}</p>
                </div>
            @endforeach
        </div>
    </section>

    {{-- Community: show the product, not just describe it --}}
    <section class="border-y border-line bg-surface">
        <div class="mx-auto grid max-w-6xl gap-12 px-4 py-16 sm:px-6 sm:py-24 lg:grid-cols-2 lg:items-center">
            <div>
                <p class="kicker">{{ __('Members-only community') }}</p>
                <h2 class="mt-3 text-3xl font-bold tracking-tight text-ink text-balance sm:text-4xl">{{ __('Your chapter, in your pocket') }}</h2>
                <p class="mt-4 max-w-lg text-lg leading-relaxed text-muted">{{ __('A private feed, forums, groups and chat for proprietors — only verified member schools can join.') }}</p>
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
                <div class="rounded-2xl border border-line bg-white p-5 shadow-card">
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
                <div class="relative -mt-4 ml-auto w-4/5 rounded-2xl border border-line bg-white p-4 shadow-card sm:-mr-6">
                    <p class="text-xs font-semibold text-muted">{{ __('Kano Chapter · chat') }}</p>
                    <p class="mt-2 inline-block rounded-2xl rounded-bl-md bg-chip px-3 py-2 text-sm text-ink">{{ __('Has anyone used the new claim pack yet?') }}</p>
                    <p class="mt-2 ml-auto w-fit rounded-2xl rounded-br-md bg-brand-600 px-3 py-2 text-sm font-medium text-white">{{ __('Yes — filed ours on Monday.') }}</p>
                </div>
            </div>
        </div>
    </section>

    {{-- How joining works --}}
    <section class="mx-auto max-w-6xl px-4 py-16 sm:px-6 sm:py-24">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div class="max-w-2xl">
                <p class="kicker">{{ __('Joining') }}</p>
                <h2 class="mt-3 text-3xl font-bold tracking-tight text-ink text-balance sm:text-4xl">{{ __('Three steps to membership') }}</h2>
            </div>
            <x-ui.button :href="route('join')" variant="secondary" icon-right="arrow-right">{{ __('How to join') }}</x-ui.button>
        </div>
        <ol class="mt-10 grid gap-4 md:grid-cols-3">
            @foreach ([
                [__('Apply online'), __('Register with your phone number, add your school details and upload your approval documents.')],
                [__('Your chapter verifies'), __('Chapter executives check your documents and may visit. You follow every step on your phone.')],
                [__('Pay dues, get certified'), __('Pay your first dues online. Your membership number and certificate are issued at once.')],
            ] as $i => [$title, $text])
                <li class="rounded-2xl border border-line bg-white p-6" x-reveal="{{ $i * 40 }}">
                    <span class="flex size-9 items-center justify-center rounded-full bg-ink text-sm font-bold text-white tabular">{{ $i + 1 }}</span>
                    <h3 class="mt-4 font-semibold text-ink">{{ $title }}</h3>
                    <p class="mt-2 text-sm leading-relaxed text-muted">{{ $text }}</p>
                </li>
            @endforeach
        </ol>
    </section>

    {{-- Join CTA --}}
    <section class="px-4 sm:px-6">
        <div class="relative mx-auto max-w-6xl overflow-hidden rounded-3xl bg-ink text-white">
            <div class="pointer-events-none absolute -right-16 -top-20 size-72 rounded-full bg-brand-600/30 blur-3xl" aria-hidden="true"></div>
            <div class="relative flex flex-col items-start gap-6 px-6 py-12 sm:flex-row sm:items-center sm:justify-between sm:px-12">
                <div class="max-w-xl">
                    <h2 class="text-2xl font-bold tracking-tight text-balance sm:text-3xl">{{ __('Ready to bring your school into NAPPS?') }}</h2>
                    <p class="mt-2 text-ink-300">{{ __('Apply through your state hub and chapter. Verification and approval happen online.') }}</p>
                </div>
                <x-ui.button :href="route('join')" variant="brand" size="lg" icon-right="arrow-right" class="shrink-0">{{ __('Join as a school') }}</x-ui.button>
            </div>
        </div>
    </section>

    {{-- Low bandwidth --}}
    <section>
        <div class="mx-auto grid max-w-6xl gap-8 px-4 py-16 sm:px-6 md:grid-cols-3">
            @foreach ([
                ['smartphone', __('Made for phones'), __('Light pages that load on 3G and work on cheap Android phones.')],
                ['lock', __('Private by design'), __('Each level sees only its own data. Built to the NDPA 2023.')],
                ['network', __('Your chapter, your data'), __('Chapters and states keep their own dashboards, with dues split automatically.')],
            ] as [$icon, $title, $text])
                <div class="flex gap-4">
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-chip text-brand-700"><x-ui.icon :name="$icon" size="size-5" /></span>
                    <div>
                        <p class="font-semibold text-ink">{{ $title }}</p>
                        <p class="mt-1 text-sm text-muted">{{ $text }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </section>
</x-layouts.public>
