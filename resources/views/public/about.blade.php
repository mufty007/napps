@php
    $figures = config('napps.figures');
@endphp
<x-layouts.public :title="__('About NAPPS')" :description="__('NAPPS is the united voice of Nigeria\'s private school owners: our mission, vision, values and leadership.')">
    <x-public.page-hero
        :kicker="__('About NAPPS')"
        :title="__('The united voice of private education in Nigeria')"
        :description="__('More than an association: a thriving community where visionary educators connect, share ideas and raise the bar for quality education.')"
    />

    {{-- Who we are + headline figures --}}
    <section class="mx-auto max-w-6xl px-4 py-16 sm:px-6 sm:py-20" aria-labelledby="who-heading">
        <div class="grid gap-12 lg:grid-cols-[minmax(0,1.3fr)_minmax(0,0.7fr)] lg:gap-16">
            <div>
                <h2 id="who-heading" class="text-2xl font-bold tracking-tight text-ink sm:text-3xl">{{ __('Who we are') }}</h2>
                <div class="mt-5 space-y-4 text-lg leading-relaxed text-muted">
                    <p>{{ __('The National Association of Proprietors of Private Schools (NAPPS) is the united and trusted voice of private education in Nigeria. As the largest network of school owners nationwide, we connect proprietors, foster collaboration and promote innovative solutions that raise educational standards.') }}</p>
                    <p>{{ __('Through training, professional development and advocacy with government and stakeholders, we ensure private schools remain strong partners in national development.') }}</p>
                    <p>{{ __('Our vision goes beyond schools: we are building a future where learners succeed, teachers are empowered and communities thrive through the transformative power of private education.') }}</p>
                </div>
            </div>
            <dl class="grid grid-cols-3 gap-px self-start overflow-hidden rounded-3xl border border-line bg-line lg:grid-cols-1">
                @foreach ([
                    [$figures['members'], __('NAPPS members')],
                    [$figures['chapters'], __('State chapters')],
                    [$figures['years'], __('Years of service')],
                ] as [$value, $label])
                    <div class="flex flex-col gap-1 bg-white p-4 sm:p-6">
                        <dt class="order-2 text-xs font-semibold text-muted sm:text-sm">{{ $label }}</dt>
                        <dd class="order-1 text-3xl leading-none font-bold tracking-[-0.04em] text-brand-600 tabular sm:text-5xl">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    </section>

    {{-- Pillars --}}
    <section class="border-y border-line bg-white" aria-labelledby="pillars-heading">
        <div class="mx-auto grid max-w-6xl gap-10 px-4 py-16 sm:px-6 sm:py-20 lg:grid-cols-[minmax(0,0.8fr)_minmax(0,1.2fr)] lg:gap-16">
            <div>
                <p class="kicker">{{ __('What we stand for') }}</p>
                <h2 id="pillars-heading" class="mt-3 text-3xl font-bold tracking-tight text-ink text-balance sm:text-4xl">{{ __('Four pillars of the association') }}</h2>
                <p class="mt-4 text-lg leading-relaxed text-muted">{{ __('Everything NAPPS does, from the national secretariat to your chapter, serves one of these.') }}</p>
            </div>
            @include('public.partials.pillars')
        </div>
    </section>

    {{-- Mission, vision and values: numbered rows, as on napps.com.ng/about --}}
    <section class="mx-auto max-w-6xl px-4 py-16 sm:px-6 sm:py-24" aria-labelledby="mission-heading">
        <p class="kicker">{{ __('Our mission, vision & values') }}</p>
        <h2 id="mission-heading" class="mt-3 max-w-2xl text-3xl font-bold tracking-tight text-ink text-balance sm:text-4xl">{{ __('Why we exist and how we work') }}</h2>
        <ol class="mt-10 border-b border-line">
            @foreach ([
                [__('Our mission'), __('To unite and empower private school proprietors across Nigeria, set and uphold quality benchmarks, and deliver services, training and advocacy that help schools operate sustainably and deliver excellent learning outcomes.')],
                [__('Our vision'), __('A future where every private school in Nigeria is well-governed, well-resourced and globally competitive, producing confident, creative and responsible citizens.')],
                [__('Core values'), __('Integrity in leadership, excellence in service, collaboration across chapters, innovation in teaching and management, and accountability to learners, families and our nation.')],
                [__('What we do'), __('We provide member support and training, connect schools with vetted vendors, coordinate events and accreditation programmes, and advocate for enabling policies with regulators and stakeholders.')],
                [__('Membership benefits'), __('Access to resources and toolkits, capacity-building workshops, a nationwide peer network, policy updates, visibility for your school, and opportunities to take part in state and national initiatives.')],
            ] as $i => [$title, $text])
                <li class="grid gap-3 border-t border-line py-7 sm:grid-cols-[5rem_minmax(0,0.7fr)_minmax(0,1.3fr)] sm:gap-6 sm:py-9" x-reveal>
                    <span class="text-sm font-bold text-brand-600 tabular sm:text-base" aria-hidden="true">{{ sprintf('%02d', $i + 1) }}</span>
                    <h3 class="text-xl font-semibold text-ink sm:text-2xl">{{ $title }}</h3>
                    <p class="leading-relaxed text-muted sm:text-lg">{{ $text }}</p>
                </li>
            @endforeach
        </ol>
        <div class="mt-10 flex flex-wrap gap-3">
            <x-ui.button :href="route('benefits')" variant="secondary" icon-right="arrow-right">{{ __('See member benefits') }}</x-ui.button>
            <x-ui.button :href="route('chapters')" variant="ghost" icon="map-pinned">{{ __('Find your chapter') }}</x-ui.button>
        </div>
    </section>

    @include('public.partials.president')

    @include('public.partials.partner')
</x-layouts.public>
