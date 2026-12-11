@php
    $figures = config('napps.figures');
    $contact = config('napps.contact');
@endphp
<x-layouts.public :title="__('About NAPPS')" :description="__('NAPPS is the united voice of Nigeria\'s private school owners: our mission, vision, values and leadership.')">
    {{-- Statement header (Webflow "vision"), then the figures on a rule (MasterClass) --}}
    <section class="border-b border-line bg-white">
        <div class="mx-auto max-w-7xl px-4 pt-12 pb-14 sm:px-6 sm:pt-16 sm:pb-16">
            <div data-enter>
                <p class="kicker flex items-center gap-2.5"><span class="h-[3px] w-6 rounded-full bg-accent-500" aria-hidden="true"></span>{{ __('About NAPPS') }}</p>
                <h1 class="mt-5 max-w-5xl text-[clamp(38px,5.6vw,72px)] leading-[1.02] font-bold tracking-[-0.04em] text-ink text-balance">
                    {{ __('The united voice of') }} <span class="text-brand-600">{{ __('private education') }}</span> {{ __('in Nigeria') }}
                </h1>
                <p class="mt-6 max-w-2xl text-lg leading-relaxed text-muted sm:text-xl">{{ __('More than an association: a thriving community where visionary educators connect, share ideas and raise the bar for quality education.') }}</p>
            </div>
            <dl class="mt-14 grid grid-cols-3 gap-x-4 sm:gap-x-10">
                @foreach ([
                    [$figures['members'], __('NAPPS members'), __('Proprietors and schools')],
                    [$figures['chapters'], __('State chapters'), __('36 states and the FCT')],
                    [$figures['years'], __('Years of service'), __('For private schools')],
                ] as [$value, $label, $hint])
                    <div class="flex flex-col border-t-2 border-ink pt-4 sm:pt-5">
                        <dt class="order-2 mt-2">
                            <span class="block text-sm font-semibold text-ink sm:text-base">{{ $label }}</span>
                            <span class="mt-0.5 hidden text-sm text-muted sm:block">{{ $hint }}</span>
                        </dt>
                        <dd class="order-1 text-4xl leading-none font-bold tracking-[-0.045em] text-brand-600 tabular sm:text-7xl">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    </section>

    {{-- Who we are + a fact sheet --}}
    <section class="mx-auto max-w-7xl px-4 py-16 sm:px-6 sm:py-24" aria-labelledby="who-heading">
        <div class="grid gap-12 lg:grid-cols-[minmax(0,1.25fr)_minmax(0,0.75fr)] lg:gap-20">
            <div>
                <p class="kicker">{{ __('Who we are') }}</p>
                <h2 id="who-heading" class="mt-3 text-3xl font-bold tracking-tight text-ink text-balance sm:text-4xl">{{ __('Nigeria\'s largest network of private school owners') }}</h2>
                <div class="mt-6 space-y-5 text-lg leading-relaxed text-muted">
                    <p>{{ __('The National Association of Proprietors of Private Schools (NAPPS) is the united and trusted voice of private education in Nigeria. As the largest network of school owners nationwide, we connect proprietors, foster collaboration and promote innovative solutions that raise educational standards.') }}</p>
                    <p>{{ __('Through training, professional development and advocacy with government and stakeholders, we ensure private schools remain strong partners in national development.') }}</p>
                    <p>{{ __('Our vision goes beyond schools: we are building a future where learners succeed, teachers are empowered and communities thrive through the transformative power of private education.') }}</p>
                </div>
            </div>
            <aside class="self-start rounded-3xl border border-line bg-white p-6 sm:p-8" aria-label="{{ __('At a glance') }}">
                <div class="flex items-center gap-3">
                    <img src="{{ asset('images/napps-seal.png') }}" alt="" class="h-12 w-auto" width="51" height="48" loading="lazy" decoding="async">
                    <p class="text-sm font-semibold leading-snug text-ink">{{ config('napps.full_name') }}</p>
                </div>
                <dl class="mt-6 divide-y divide-line text-sm">
                    @foreach ([
                        [__('Motto'), config('napps.motto')],
                        [__('Structure'), __('National body, :count state chapters and local chapters by LGA', ['count' => $figures['chapters']])],
                        [__('Members'), __(':count proprietors and schools', ['count' => $figures['members']])],
                        [__('National secretariat'), $contact['address']],
                    ] as [$label, $value])
                        <div class="grid gap-1 py-3.5 first:pt-0 last:pb-0">
                            <dt class="text-xs font-semibold tracking-wider text-muted uppercase">{{ $label }}</dt>
                            <dd class="font-medium text-ink">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
            </aside>
        </div>
    </section>

    {{-- Mission and vision: two solid panels (Toggl) --}}
    <section class="mx-auto grid max-w-7xl gap-4 px-4 sm:px-6 md:grid-cols-2" aria-label="{{ __('Mission and vision') }}">
        <article class="flex flex-col rounded-[2rem] bg-brand-700 p-7 text-white sm:p-10" x-reveal>
            <span class="flex size-12 items-center justify-center rounded-2xl bg-white/10 text-accent-400"><x-ui.icon name="target" /></span>
            <h2 class="mt-8 text-sm font-semibold tracking-kicker text-accent-300 uppercase">{{ __('Our mission') }}</h2>
            <p class="mt-3 text-xl leading-snug font-semibold tracking-tight sm:text-2xl">{{ __('To unite and empower private school proprietors across Nigeria, set and uphold quality benchmarks, and deliver services, training and advocacy that help schools operate sustainably and deliver excellent learning outcomes.') }}</p>
        </article>
        <article class="flex flex-col rounded-[2rem] bg-accent-400 p-7 text-ink sm:p-10" x-reveal="40">
            <span class="flex size-12 items-center justify-center rounded-2xl bg-ink text-accent-400"><x-ui.icon name="eye" /></span>
            <h2 class="mt-8 text-sm font-semibold tracking-kicker uppercase">{{ __('Our vision') }}</h2>
            <p class="mt-3 text-xl leading-snug font-semibold tracking-tight sm:text-2xl">{{ __('A future where every private school in Nigeria is well-governed, well-resourced and globally competitive, producing confident, creative and responsible citizens.') }}</p>
        </article>
    </section>

    {{-- Core values: a numbered statement list (Webflow "core behaviors") --}}
    <section class="mx-auto max-w-7xl px-4 py-16 sm:px-6 sm:py-24" aria-labelledby="values-heading">
        <div class="grid gap-10 border-t border-line pt-12 lg:grid-cols-[minmax(0,0.8fr)_minmax(0,1.2fr)] lg:gap-16 lg:pt-16">
            <div>
                <p class="kicker">{{ __('Core values') }}</p>
                <h2 id="values-heading" class="mt-3 text-3xl font-bold tracking-tight text-ink text-balance sm:text-4xl">{{ __('Five values every chapter works by') }}</h2>
                <p class="mt-4 max-w-md text-lg leading-relaxed text-muted">{{ __('From the national secretariat to your local chapter, they guide how we lead, serve and speak for private schools.') }}</p>
            </div>
            <ol class="space-y-5">
                @foreach ([
                    [__('Integrity'), __('in leadership')],
                    [__('Excellence'), __('in service')],
                    [__('Collaboration'), __('across chapters')],
                    [__('Innovation'), __('in teaching and management')],
                    [__('Accountability'), __('to learners, families and our nation')],
                ] as $i => [$value, $where])
                    <li class="flex gap-4 text-2xl leading-tight font-semibold tracking-tight sm:gap-6 sm:text-[2rem]" x-reveal="{{ $i * 40 }}">
                        <span class="w-8 shrink-0 pt-1 text-base font-bold text-brand-600 tabular sm:w-10 sm:text-lg" aria-hidden="true">{{ $i + 1 }}.</span>
                        <span class="text-ink">{{ $value }} <span class="text-muted">{{ $where }}</span></span>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- What we do: the four pillars --}}
    <section class="border-y border-line bg-white" aria-labelledby="pillars-heading">
        <div class="mx-auto grid max-w-7xl gap-10 px-4 py-16 sm:px-6 sm:py-24 lg:grid-cols-[minmax(0,0.8fr)_minmax(0,1.2fr)] lg:gap-16">
            <div class="lg:sticky lg:top-28 lg:self-start">
                <p class="kicker">{{ __('What we do') }}</p>
                <h2 id="pillars-heading" class="mt-3 text-3xl font-bold tracking-tight text-ink text-balance sm:text-4xl">{{ __('Four pillars of the association') }}</h2>
                <p class="mt-4 text-lg leading-relaxed text-muted">{{ __('We provide member support and training, connect schools with vetted vendors, coordinate events and accreditation programmes, and advocate for enabling policies with regulators and stakeholders.') }}</p>
            </div>
            @include('public.partials.pillars')
        </div>
    </section>

    {{-- How NAPPS is organised: national to school --}}
    <section class="mx-auto max-w-7xl px-4 py-16 sm:px-6 sm:py-24" aria-labelledby="structure-heading">
        <div class="max-w-2xl">
            <p class="kicker">{{ __('How we are organised') }}</p>
            <h2 id="structure-heading" class="mt-3 text-3xl font-bold tracking-tight text-ink text-balance sm:text-4xl">{{ __('From your local chapter to the nation') }}</h2>
            <p class="mt-4 text-lg leading-relaxed text-muted">{{ __('Every member school belongs to a local chapter, which belongs to its state chapter, under the national body. Dues are shared along the same chain.') }}</p>
        </div>
        <ol class="mt-12 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ([
                ['landmark', __('National body'), __('The national secretariat in Abuja sets standards and speaks for private schools with the federal government.'), 'bg-ink text-white', 'bg-white/10 text-accent-400', 'text-ink-300'],
                ['map-pinned', __('State chapters'), __('One in each of the 36 states and the FCT. The state approves memberships and speaks for schools in the state.'), 'bg-brand-700 text-white', 'bg-white/10 text-accent-400', 'text-white/80'],
                ['users-round', __('Local chapters'), __('Chapters by LGA, where proprietors meet, vote and check new schools\' documents and premises.'), 'bg-brand-50 text-ink', 'bg-white text-brand-600', 'text-muted'],
                ['school', __('Member schools'), __('Every school gets a membership number, a certificate with a QR code and the platform\'s tools.'), 'border border-line bg-white text-ink', 'bg-brand-50 text-brand-600', 'text-muted'],
            ] as $i => [$icon, $title, $text, $panel, $chip, $body])
                <li class="relative flex flex-col rounded-3xl p-6 {{ $panel }}" x-reveal="{{ $i * 40 }}">
                    <div class="flex items-center justify-between">
                        <span class="flex size-11 items-center justify-center rounded-2xl {{ $chip }}"><x-ui.icon :name="$icon" /></span>
                        <span class="text-sm font-bold tabular opacity-60" aria-hidden="true">{{ sprintf('%02d', $i + 1) }}</span>
                    </div>
                    <h3 class="mt-8 text-lg font-semibold">{{ $title }}</h3>
                    <p class="mt-2 text-sm leading-relaxed {{ $body }}">{{ $text }}</p>
                </li>
            @endforeach
        </ol>
    </section>

    {{-- Membership benefits: a ruled grid (A24 "What is AAA24?") --}}
    <section class="border-y border-line bg-white" aria-labelledby="benefits-heading">
        <div class="mx-auto grid max-w-7xl gap-10 px-4 py-16 sm:px-6 sm:py-24 lg:grid-cols-[minmax(0,0.8fr)_minmax(0,1.2fr)] lg:gap-16">
            <div>
                <p class="kicker">{{ __('Membership benefits') }}</p>
                <h2 id="benefits-heading" class="mt-3 text-3xl font-bold tracking-tight text-ink text-balance sm:text-4xl">{{ __('What your school gets as a member') }}</h2>
                <div class="mt-8 flex flex-wrap gap-3">
                    <x-ui.button :href="route('benefits')" variant="primary" icon-right="arrow-right">{{ __('See member benefits') }}</x-ui.button>
                    <x-ui.button :href="route('chapters')" variant="secondary" icon="map-pinned">{{ __('Find your chapter') }}</x-ui.button>
                </div>
            </div>
            <ul class="grid grid-cols-2 gap-x-6 sm:grid-cols-3">
                @foreach ([
                    ['library', __('Resources and toolkits')],
                    ['graduation-cap', __('Capacity-building workshops')],
                    ['handshake', __('A nationwide peer network')],
                    ['megaphone', __('Policy updates')],
                    ['sparkles', __('Visibility for your school')],
                    ['flag', __('State and national initiatives')],
                ] as [$icon, $label])
                    <li class="flex min-h-32 flex-col justify-between gap-6 border-t border-line pt-4 pb-6">
                        <x-ui.icon :name="$icon" class="text-brand-600" />
                        <span class="text-lg leading-snug font-semibold text-ink">{{ $label }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    @include('public.partials.president')

    @include('public.partials.partner')
</x-layouts.public>
