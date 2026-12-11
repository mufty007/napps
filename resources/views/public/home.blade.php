@php
    use App\Support\ChapterDirectory;

    $figures = config('napps.figures');
    $duesUrl = auth()->check() && Route::has('membership.dues.index') ? route('membership.dues.index') : route('login');
    $canVerify = Route::has('verify.index');
    $zones = ChapterDirectory::zoneLabels();

    // Association figures (napps.com.ng), then the live register when it has schools.
    $impact = [
        [$figures['members'], null, __('NAPPS members'), __('Proprietors and schools nationwide')],
        [$figures['chapters'], null, __('State chapters'), __('All 36 states and the FCT')],
        [$figures['years'], null, __('Years of service'), __('Speaking for private schools')],
    ];
    if ($schools > 0) {
        $impact[] = [number_format($schools), $schools, trans_choice('School verified here|Schools verified here', $schools), __('Live from the member register')];
    }

    // Who the site is for: one door each (Beside / ClassPass "how it works" rows).
    $paths = array_values(array_filter([
        ['school', __('For school owners'), __('Join your chapter, pay dues online and run fees, records and staff from one app.'), route('join'), __('Join NAPPS')],
        $canVerify ? ['shield-check', __('For parents'), __('Check that a school is a registered NAPPS member before you enrol your child.'), route('verify.index'), __('Verify a school')] : null,
        ['briefcase', __('For teachers'), __('Find teaching and support roles at member schools in every state.'), route('jobs.index'), __('Browse jobs')],
    ]));
@endphp
<x-layouts.public :description="config('napps.full_name').'. '.config('napps.tagline')">
    {{--
        Hero: light page, the product on a solid NAPPS-green panel (Shopify
        Learn / Patreon Pro). No gradients or patterns. The card is the
        digital membership ID every member school receives (decorative).
    --}}
    <section class="overflow-x-clip border-b border-line bg-white">
        <div class="mx-auto max-w-7xl px-4 sm:px-6">
            <div class="grid items-center gap-12 pt-10 pb-14 sm:pt-14 lg:grid-cols-[minmax(0,1.05fr)_minmax(0,0.95fr)] lg:gap-12 lg:pt-16 lg:pb-16">
                <div data-enter>
                    <a href="{{ route('chapters') }}" class="inline-flex min-h-11 max-w-full items-center gap-2.5 rounded-full border border-line bg-canvas py-1 pr-4 pl-1 text-sm font-medium text-ink transition-colors hover:border-brand-200 hover:bg-brand-50">
                        <span class="shrink-0 rounded-full bg-brand-600 px-2.5 py-1 text-xs font-bold text-white tabular">{{ $figures['chapters'] }}</span>
                        <span class="truncate">{{ __('State chapters, one national voice') }}</span>
                        <x-ui.icon name="arrow-right" size="size-4" class="shrink-0 text-muted" />
                    </a>
                    <h1 class="mt-7 text-[clamp(44px,6.6vw,84px)] leading-[0.98] font-bold tracking-[-0.045em] text-ink text-balance">
                        {{ __('Nurturing for') }}
                        <span class="text-brand-600 underline decoration-accent-400 decoration-[0.12em] underline-offset-[0.14em] [text-decoration-skip-ink:none]">{{ __('National Development') }}</span>
                    </h1>
                    <p class="mt-7 max-w-xl text-lg leading-relaxed text-muted sm:text-xl">
                        {{ config('napps.tagline') }}
                        {{ __('Join your chapter, pay dues and run your school from one platform, on any phone.') }}
                    </p>
                    <div class="mt-9 flex flex-col gap-3 sm:flex-row">
                        @guest
                            <x-ui.button :href="route('join')" variant="brand" size="lg" icon-right="arrow-right">{{ __('Join NAPPS') }}</x-ui.button>
                        @else
                            <x-ui.button :href="route('start')" variant="brand" size="lg" icon-right="arrow-right">{{ __('Open the app') }}</x-ui.button>
                        @endguest
                        @if ($canVerify)
                            <x-ui.button :href="route('verify.index')" variant="secondary" size="lg" icon="shield-check">{{ __('Verify a school') }}</x-ui.button>
                        @endif
                    </div>
                    <p class="mt-5 text-sm text-muted">
                        {{ __('Already a member?') }}
                        <a href="{{ $duesUrl }}" class="inline-flex min-h-11 items-center gap-1 font-semibold text-brand-700 underline decoration-brand-200 underline-offset-4 hover:text-ink hover:decoration-ink">{{ __('Pay your dues online') }}<x-ui.icon name="arrow-up-right" size="size-4" /></a>
                    </p>
                </div>

                {{-- Digital membership ID on a solid green panel (decorative) --}}
                <div class="relative" aria-hidden="true">
                    <div class="rounded-[2rem] bg-brand-700 px-3 pt-16 pb-20 sm:px-12 sm:pt-20 sm:pb-24">
                        <div class="relative mx-auto max-w-[24rem]">
                            <div class="-rotate-2 rounded-[1.75rem] bg-white p-4 text-ink shadow-panel sm:p-7">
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
                                    <p class="mt-0.5 text-lg leading-snug font-bold">{{ __('Al-Ihsan Model Academy') }}</p>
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

                            <div class="absolute -top-11 right-2 rounded-2xl bg-accent-400 px-4 py-3 text-ink shadow-float sm:-right-6">
                                <p class="text-2xl leading-none font-bold tracking-tight">{{ $figures['members'] }}</p>
                                <p class="mt-1 text-xs font-semibold">{{ __('members') }}</p>
                            </div>
                            <div class="absolute -bottom-12 left-1 flex items-center gap-3 rounded-2xl bg-white px-4 py-3 text-ink shadow-float sm:-left-8">
                                <span class="flex size-9 items-center justify-center rounded-xl bg-brand-50 text-brand-600"><x-ui.icon name="hand-coins" size="size-5" /></span>
                                <span>
                                    <span class="block text-sm font-semibold">{{ __('Dues paid online') }}</span>
                                    <span class="block text-xs text-muted">{{ __('Receipt and certificate at once') }}</span>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- One door for each visitor --}}
            <ul @class(['grid gap-x-10 border-t border-line pb-12 sm:pb-14', 'md:grid-cols-3' => count($paths) === 3, 'md:grid-cols-2' => count($paths) === 2])>
                @foreach ($paths as [$icon, $title, $text, $href, $cta])
                    <li class="border-b border-line py-6 last:border-b-0 md:border-b-0 md:pt-8 md:pb-0">
                        <a href="{{ $href }}" class="group flex h-full gap-4 rounded-xl outline-none focus-visible:ring-2 focus-visible:ring-brand-600">
                            <span class="flex size-11 shrink-0 items-center justify-center rounded-2xl bg-brand-50 text-brand-600 transition-colors group-hover:bg-brand-600 group-hover:text-white"><x-ui.icon :name="$icon" /></span>
                            <span class="flex min-w-0 flex-col">
                                <span class="font-semibold text-ink">{{ $title }}</span>
                                <span class="mt-1 text-sm leading-relaxed text-muted">{{ $text }}</span>
                                <span class="mt-3 inline-flex items-center gap-1 text-sm font-semibold text-brand-700">{{ $cta }}<x-ui.icon name="arrow-right" size="size-4" class="transition-transform motion-safe:group-hover:translate-x-0.5" /></span>
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    {{-- Our impact: big numerals on rules (MasterClass / Legora) --}}
    <section class="mx-auto max-w-7xl px-4 py-16 sm:px-6 sm:py-24" aria-labelledby="impact-heading">
        <div class="grid gap-x-16 gap-y-10 lg:grid-cols-[minmax(0,0.8fr)_minmax(0,1.2fr)]">
            <div>
                <p class="kicker">{{ __('Our impact') }}</p>
                <h2 id="impact-heading" class="mt-3 text-3xl font-bold tracking-tight text-ink text-balance sm:text-4xl">{{ __('A nationwide presence, supporting school owners and learners') }}</h2>
                <p class="mt-4 max-w-md text-lg leading-relaxed text-muted">{{ __('From the ward and LGA to the state and the nation, NAPPS speaks for the private schools that teach millions of Nigerian children.') }}</p>
            </div>
            <dl class="grid grid-cols-2 gap-x-6 gap-y-10 sm:gap-x-10">
                @foreach ($impact as [$value, $count, $label, $hint])
                    <div class="flex flex-col border-t-2 border-ink pt-5" x-reveal="{{ $loop->index * 40 }}">
                        <dt class="order-2 mt-3">
                            <span class="block font-semibold text-ink">{{ $label }}</span>
                            <span class="mt-0.5 block text-sm text-muted">{{ $hint }}</span>
                        </dt>
                        <dd class="order-1 text-5xl leading-none font-bold tracking-[-0.045em] text-brand-600 tabular sm:text-7xl" @if ($count) x-count-up="{{ $count }}" @endif>{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    </section>

    {{-- About + the four pillars: sticky heading, numbered rows (Mews) --}}
    <section class="border-y border-line bg-white" aria-labelledby="about-heading">
        <div class="mx-auto grid max-w-7xl gap-12 px-4 py-16 sm:px-6 sm:py-24 lg:grid-cols-[minmax(0,0.85fr)_minmax(0,1.15fr)] lg:gap-20">
            <div class="lg:sticky lg:top-28 lg:self-start">
                <p class="kicker">{{ __('About NAPPS') }}</p>
                <h2 id="about-heading" class="mt-3 text-3xl font-bold tracking-tight text-ink text-balance sm:text-4xl">{{ __('The united voice of Nigeria\'s private school owners') }}</h2>
                <p class="mt-5 text-lg leading-relaxed text-muted">
                    {{ __('More than an association, NAPPS is a thriving community where visionary educators connect, share ideas and raise the bar for quality education.') }}
                </p>
                <p class="mt-4 leading-relaxed text-muted">
                    {{ __('Through collaboration, innovation and advocacy, NAPPS helps schools grow, empowers proprietors and drives excellence across the sector.') }}
                </p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <x-ui.button :href="route('about')" variant="primary" icon-right="arrow-right">{{ __('About NAPPS') }}</x-ui.button>
                    <x-ui.button :href="route('chapters')" variant="secondary" icon="map-pinned">{{ __('Find your chapter') }}</x-ui.button>
                </div>
            </div>
            <div>
                @include('public.partials.pillars')
                <div class="mt-8 flex items-center gap-4 rounded-3xl bg-forest p-5 text-white sm:p-6">
                    <span class="shrink-0 rounded-2xl bg-white p-2"><img src="{{ asset('images/napps-seal.png') }}" alt="" class="h-10 w-auto" width="43" height="40" loading="lazy" decoding="async"></span>
                    <p class="text-sm leading-relaxed text-white/85"><span class="block text-xs font-semibold tracking-kicker text-accent-300 uppercase">{{ __('Our motto') }}</span><span class="mt-0.5 block text-lg font-semibold text-white">{{ config('napps.motto') }}</span></p>
                </div>
            </div>
        </div>
    </section>

    {{-- What we offer: two feature panels, then a quiet list (Fluz / Fibery) --}}
    <section class="mx-auto max-w-7xl px-4 py-16 sm:px-6 sm:py-24" aria-labelledby="offer-heading">
        <div class="grid gap-6 lg:grid-cols-2 lg:items-end">
            <div>
                <p class="kicker">{{ __('What we offer') }}</p>
                <h2 id="offer-heading" class="mt-3 text-3xl font-bold tracking-tight text-ink text-balance sm:text-4xl">{{ __('Opening doors of growth for private schools') }}</h2>
            </div>
            <p class="text-lg leading-relaxed text-muted">{{ __('We make school ownership easier, smarter and more rewarding. Every member school gets the tools below, built around the problems proprietors raised.') }}</p>
        </div>

        <div class="mt-12 grid gap-4 lg:grid-cols-12">
            {{-- Fees & collections, with a small invoice list (decorative) --}}
            <div class="grid gap-8 overflow-hidden rounded-[2rem] bg-brand-700 p-6 text-white sm:p-9 lg:col-span-7 lg:grid-cols-[minmax(0,0.9fr)_minmax(0,1.1fr)] lg:items-center" x-reveal>
                <div>
                    <span class="flex size-11 items-center justify-center rounded-2xl bg-accent-400 text-ink"><x-ui.icon name="receipt" /></span>
                    <h3 class="mt-5 text-2xl font-semibold tracking-tight">{{ __('Fees & collections') }}</h3>
                    <p class="mt-2 leading-relaxed text-white/80">{{ __('Bulk term invoices, a virtual account for every family, instalment plans and an arrears report you can act on.') }}</p>
                </div>
                <div class="rounded-2xl bg-white p-4 text-ink shadow-panel" aria-hidden="true">
                    <div class="flex items-center justify-between border-b border-line pb-3">
                        <p class="text-sm font-semibold">{{ __('First term invoices') }}</p>
                        <p class="text-xs text-muted">{{ __('JSS 2A') }}</p>
                    </div>
                    <ul class="divide-y divide-line text-sm">
                        @foreach ([
                            [__('Amina Bello'), '₦185,000', __('Paid'), 'bg-naija-50 text-naija-700'],
                            [__('Chidi Okafor'), '₦92,500', __('Part-paid'), 'bg-gold-50 text-gold'],
                            [__('Tunde Adeyemi'), '₦185,000', __('Due'), 'bg-chip text-muted'],
                        ] as [$pupil, $amount, $status, $tone])
                            <li class="flex items-center justify-between gap-3 py-2.5">
                                <span class="min-w-0 truncate font-medium">{{ $pupil }}</span>
                                <span class="flex shrink-0 items-center gap-2"><span class="text-muted tabular">{{ $amount }}</span><span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $tone }}">{{ $status }}</span></span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>

            {{-- Debt claims, with its stages --}}
            <div class="flex flex-col rounded-[2rem] bg-accent-400 p-6 text-ink sm:p-9 lg:col-span-5" x-reveal="40">
                <span class="flex size-11 items-center justify-center rounded-2xl bg-ink text-accent-400"><x-ui.icon name="gavel" /></span>
                <h3 class="mt-5 text-2xl font-semibold tracking-tight">{{ __('Debt claims') }}</h3>
                <p class="mt-2 leading-relaxed">{{ __('Turn a 90-day debt into a claim pack, then track it from demand letter to judgment.') }}</p>
                <ol class="mt-auto grid grid-cols-4 gap-2 pt-7 text-xs font-semibold" aria-hidden="true">
                    @foreach ([[__('Demand'), true], [__('Mediation'), true], [__('Filed'), true], [__('Judgment'), false]] as [$stage, $done])
                        <li>
                            <span @class(['block h-1.5 rounded-full', 'bg-ink' => $done, 'bg-ink/20' => ! $done])></span>
                            <span @class(['mt-2 block truncate', 'text-ink/60' => ! $done])>{{ $stage }}</span>
                        </li>
                    @endforeach
                </ol>
            </div>
        </div>

        <ul class="mt-14 grid gap-x-10 gap-y-10 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ([
                ['folder', __('Records & retention'), __('Student and staff files that move with the pupil, with transfer clearance between member schools.')],
                ['building-2', __('Facilities & leases'), __('Lease register, renewal reminders and a vault, so no school loses its premises by surprise.')],
                ['calendar-days', __('Events & elections'), __('RSVPs, QR check-in at the door, minutes, and one-school-one-vote elections.')],
                ['messages-square', __('Members-only community'), __('A feed, forums, groups and chat for proprietors. Only verified member schools can join.')],
                ['briefcase', __('Job board'), __('Advertise teaching and support roles to the whole network. Applicants need no account.')],
                ['clipboard-list', __('Surveys & templates'), __('Needs surveys with results by chapter and state, and legally reviewed documents.')],
            ] as $i => [$icon, $title, $text])
                <li class="flex gap-4" x-reveal="{{ ($i % 3) * 40 }}">
                    <span class="flex size-11 shrink-0 items-center justify-center rounded-2xl border border-line bg-white text-brand-600"><x-ui.icon :name="$icon" /></span>
                    <span>
                        <span class="block text-lg font-semibold text-ink">{{ $title }}</span>
                        <span class="mt-1 block text-sm leading-relaxed text-muted">{{ $text }}</span>
                    </span>
                </li>
            @endforeach
        </ul>

        <div class="mt-14 grid gap-6 rounded-[2rem] bg-forest p-6 text-white sm:grid-cols-3 sm:p-8" x-reveal>
            @foreach ([
                ['smartphone', __('Made for phones'), __('Light pages that load on 3G.')],
                ['lock', __('Private by design'), __('Each level sees only its own data.')],
                ['network', __('Dues split for you'), __('Chapter, state and national shares.')],
            ] as [$icon, $title, $text])
                <div class="flex gap-4">
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-white/10 text-accent-400"><x-ui.icon :name="$icon" size="size-5" /></span>
                    <span>
                        <span class="block font-semibold">{{ $title }}</span>
                        <span class="mt-0.5 block text-sm text-white/75">{{ $text }}</span>
                    </span>
                </div>
            @endforeach
        </div>
    </section>

    @include('public.partials.president')

    {{-- Upcoming events and news, from the Announcements module --}}
    @if (View::exists('announcements::home.highlights'))
        @include('announcements::home.highlights')
    @endif

    {{-- State chapters by geopolitical zone (Slack "Explore by region") --}}
    @if ($states !== [])
        <section class="bg-forest text-white" aria-labelledby="chapters-heading" x-data="{ zone: 'all' }">
            <div class="mx-auto grid max-w-7xl gap-12 px-4 py-16 sm:px-6 sm:py-24 lg:grid-cols-[minmax(0,0.8fr)_minmax(0,1.2fr)] lg:gap-16">
                <div>
                    <p class="text-[13px] font-semibold tracking-kicker text-accent-300 uppercase">{{ __('State chapters') }}</p>
                    <h2 id="chapters-heading" class="mt-3 text-3xl font-bold tracking-tight text-balance sm:text-4xl">{{ __('Building quality education together, in every state') }}</h2>
                    <p class="mt-4 text-lg leading-relaxed text-white/80">{{ __('Schools join through the chapter that covers their LGA. Pick your state to see its chapters, events and jobs.') }}</p>
                    <p class="mt-10 flex items-end gap-3">
                        <span class="text-7xl leading-none font-bold tracking-[-0.05em] text-accent-400 tabular sm:text-8xl">{{ count($states) }}</span>
                        <span class="pb-2 text-sm leading-snug text-white/80">{{ __('chapters across the') }}<br>{{ __('36 states and the FCT') }}</span>
                    </p>
                    <div class="mt-10">
                        <x-ui.button :href="route('chapters')" variant="inverse" icon-right="arrow-right">{{ __('Explore all chapters') }}</x-ui.button>
                    </div>
                </div>

                <div>
                    <div class="-mx-4 flex gap-1.5 overflow-x-auto px-4 scrollbar-none sm:mx-0 sm:flex-wrap sm:px-0" role="group" aria-label="{{ __('Geopolitical zone') }}">
                        @foreach (['all' => __('All')] + $zones as $key => $label)
                            <button type="button" class="inline-flex min-h-11 shrink-0 items-center rounded-full border px-4 text-sm font-semibold whitespace-nowrap transition-colors"
                                x-on:click="zone = @js($key)"
                                x-bind:class="zone === @js($key) ? 'border-accent-400 bg-accent-400 text-ink' : 'border-white/20 text-white/85 hover:border-white/50 hover:text-white'"
                                x-bind:aria-pressed="(zone === @js($key)).toString()">{{ $label }}</button>
                        @endforeach
                    </div>
                    <ul class="mt-6 grid grid-cols-2 gap-x-4 border-t border-white/15 pt-4 sm:grid-cols-3">
                        @foreach ($states as $state)
                            <li x-show="zone === 'all' || zone === @js($state['zone'])">
                                <a href="{{ route('chapters') }}#state-{{ strtolower($state['code']) }}" class="group flex min-h-11 items-center gap-3 rounded-xl py-1.5 pr-2 text-sm font-medium text-white/90 hover:text-white">
                                    <span class="flex h-7 min-w-9 items-center justify-center rounded-lg bg-white/10 px-1.5 text-[11px] font-bold text-accent-300 transition-colors group-hover:bg-accent-400 group-hover:text-ink">{{ $state['code'] }}</span>
                                    <span class="truncate">{{ $state['name'] }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </section>
    @endif

    {{-- Parents: check a school against the public register (ClickUp centred search) --}}
    @if ($canVerify)
        <section class="mx-auto max-w-3xl px-4 pt-16 text-center sm:px-6 sm:pt-24" aria-labelledby="verify-heading">
            <span class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-brand-600 text-white"><x-ui.icon name="shield-check" size="size-7" /></span>
            <p class="kicker mt-6">{{ __('For parents') }}</p>
            <h2 id="verify-heading" class="mt-3 text-3xl font-bold tracking-tight text-ink text-balance sm:text-5xl">{{ __('Is your child\'s school a NAPPS member?') }}</h2>
            <p class="mx-auto mt-4 max-w-xl text-lg leading-relaxed text-muted">{{ __('Every member school has a membership number and a certificate with a QR code. Check it against the live register before you enrol.') }}</p>
            <form method="GET" action="{{ route('verify.index') }}" role="search" class="mx-auto mt-9 flex max-w-2xl flex-col gap-2 rounded-2xl border border-line bg-white p-2 text-left shadow-card sm:flex-row">
                <label for="home-verify-q" class="sr-only">{{ __('School name or membership number') }}</label>
                <div class="relative flex-1">
                    <x-ui.icon name="search" size="size-5" class="pointer-events-none absolute top-1/2 left-3.5 -translate-y-1/2 text-placeholder" />
                    <input id="home-verify-q" name="q" type="search" minlength="3" required autocomplete="off" placeholder="{{ __('School name or NAPPS-KN-00012') }}"
                        class="block min-h-12 w-full rounded-xl border-0 bg-transparent py-3 pr-3 pl-11 text-base text-ink focus:bg-canvas focus:ring-2 focus:ring-brand-100">
                </div>
                <x-ui.button type="submit" variant="primary" size="lg">{{ __('Verify') }}</x-ui.button>
            </form>
            <p class="mt-4 flex items-center justify-center gap-2 text-sm text-muted"><x-ui.icon name="scan-line" size="size-4" class="text-brand-600" />{{ __('Or scan the QR code on the certificate with your phone camera.') }}</p>
        </section>
    @endif

    {{-- Join NAPPS in 3 simple steps (napps.com.ng), ruled columns --}}
    <section class="mx-auto max-w-7xl px-4 pt-16 sm:px-6 sm:pt-24" aria-labelledby="join-steps-heading">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div class="max-w-2xl">
                <p class="kicker">{{ __('Membership') }}</p>
                <h2 id="join-steps-heading" class="mt-3 text-3xl font-bold tracking-tight text-ink text-balance sm:text-4xl">{{ __('Join NAPPS in 3 simple steps') }}</h2>
            </div>
            <x-ui.button :href="route('join')" variant="secondary" icon-right="arrow-right">{{ __('How to join') }}</x-ui.button>
        </div>
        <ol class="mt-10 grid gap-x-10 gap-y-8 md:grid-cols-3">
            @foreach ([
                ['map-pinned', __('Connect locally'), __('Identify with your ward, LGA and state chapter. Attend a meeting or confirm your local branch.')],
                ['smartphone', __('Register online'), __('Create your account with your phone number and apply for your school. Your chapter checks your documents.')],
                ['badge-check', __('Activate membership'), __('Pay your national dues online. Your digital membership ID and certificate are issued once confirmed.')],
            ] as $i => [$icon, $title, $text])
                <li class="border-t-2 border-ink pt-5" x-reveal="{{ $i * 40 }}">
                    <div class="flex items-center justify-between gap-4">
                        <span class="text-sm font-bold text-brand-600 tabular" aria-hidden="true">{{ sprintf('%02d', $i + 1) }}</span>
                        <x-ui.icon :name="$icon" class="text-muted" />
                    </div>
                    <h3 class="mt-6 text-xl font-semibold text-ink"><span class="sr-only">{{ __('Step :n:', ['n' => $i + 1]) }} </span>{{ $title }}</h3>
                    <p class="mt-2 leading-relaxed text-muted">{{ $text }}</p>
                </li>
            @endforeach
        </ol>
        <p class="mt-10 rounded-2xl bg-chip px-5 py-4 text-sm text-ink">
            <x-ui.icon name="info" size="size-4" class="mr-1.5 inline-block align-[-3px] text-brand-600" />{{ __('Parents: ask your school or chapter to add you. You cannot self-register.') }}
        </p>
    </section>

    @include('public.partials.partner')
</x-layouts.public>
