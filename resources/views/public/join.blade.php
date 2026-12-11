@php
    $canApply = auth()->check() && Route::has('membership.apply');
    $canVerify = Route::has('verify.index');

    // The four steps, with who acts at each (Escape Cafe ruled columns).
    $steps = [
        [__('You'), __('Create your account'), __('Proprietors and school staff sign up with a phone number and confirm it with a code. Parents are added by their chapter.')],
        [__('You'), __('Apply for your school'), __('Pick your state hub and the chapter that covers your LGA, then send the school\'s details and documents.')],
        [__('Chapter executive'), __('Chapter verifies'), __('Your chapter checks your documents and premises, then verifies the application online.')],
        [__('State executive'), __('State approves'), __('Your state approves the membership. Your school gets a certificate with a QR code parents can scan.')],
    ];

    // What the application form asks for (modules/Membership apply form).
    $needs = [
        ['school', __('School name, levels and number of pupils'), null],
        ['file-badge', __('CAC registration number and certificate'), __('Required. A clear phone photo or PDF is fine.')],
        ['stamp', __('State ministry approval'), __('Number and letter, if your school has one.')],
        ['map-pin', __('State, chapter, LGA and street address'), __('You can add the school\'s location pin too.')],
        ['phone', __('School phone number'), __('Email is optional.')],
        ['camera', __('Photo of the school premises'), __('The front of the school with its signboard, if you have one.')],
    ];

    $benefits = [
        ['badge-check', __('On the live register'), __('Parents verify your school by name, membership number or the QR code on your certificate.')],
        ['hand-coins', __('Dues paid online'), __('Pay from your phone and get your receipt at once.')],
        ['wallet', __('Fees and records'), __('Invoice school fees, track payments and keep pupil records in one place.')],
        ['scale', __('Help with unpaid fees'), __('Raise debt claims with the association behind you.')],
        ['calendar-days', __('Events and training'), __('RSVP to chapter meetings, webinars and AGMs, with your pass on your phone.')],
        ['briefcase', __('Hire teachers'), __('Post vacancies free on the NAPPS job board and review applicants.')],
    ];

    $faqs = [
        [__('Who should create the account?'), __('The proprietor, or someone acting for them. Once the school is approved, that account becomes the school\'s proprietor account.')],
        [__('Which chapter do I choose?'), __('The chapter that covers your school\'s local government area. If you are not sure, find your state on the chapters page or ask the national secretariat.')],
        [__('Can parents register?'), __('No. Your school\'s chapter adds parents with their phone number, and they sign in with a code. To check that a school is a member, anyone can use the verify page.')],
        [__('How do I pay dues?'), __('Once your school is approved, sign in and pay your dues online from your dashboard. Your receipt is issued straight away.')],
    ];
@endphp
<x-layouts.public :title="__('Join NAPPS')" :description="__('Private schools join NAPPS through the chapter that covers their LGA. Create an account, apply online, and get a membership certificate parents can verify.')">
    {{-- Hero: the pitch on white, the application tracker on a solid green panel (home hero pattern). --}}
    <section class="overflow-x-clip border-b border-line bg-white">
        <div class="mx-auto grid max-w-7xl items-center gap-12 px-4 pt-10 pb-14 sm:px-6 sm:pt-14 lg:grid-cols-[minmax(0,1.05fr)_minmax(0,0.95fr)] lg:gap-14 lg:pt-16 lg:pb-16">
            <div data-enter>
                <p class="kicker flex items-center gap-2.5"><span class="h-[3px] w-6 rounded-full bg-accent-500" aria-hidden="true"></span>{{ __('School membership') }}</p>
                <h1 class="mt-4 text-[clamp(2.5rem,5.6vw,4.5rem)] leading-[1] font-bold tracking-[-0.04em] text-ink text-balance">
                    {{ __('Join your state hub') }}
                    <span class="text-brand-600 underline decoration-accent-400 decoration-[0.12em] underline-offset-[0.14em] [text-decoration-skip-ink:none]">{{ __('and chapter') }}</span>
                </h1>
                <p class="mt-6 max-w-xl text-lg leading-relaxed text-muted sm:text-xl">{{ __('Private schools join NAPPS through the chapter that covers their LGA. Apply online, your chapter verifies, your state approves, and parents can check your school on the live register.') }}</p>
                <div class="mt-9 flex flex-col gap-3 sm:flex-row">
                    @auth
                        @if ($canApply)
                            <x-ui.button :href="route('membership.apply')" variant="brand" size="lg" icon-right="arrow-right">{{ __('Apply for your school') }}</x-ui.button>
                        @endif
                        <x-ui.button :href="route('dashboard')" variant="secondary" size="lg">{{ __('Open dashboard') }}</x-ui.button>
                    @else
                        <x-ui.button :href="route('register')" variant="brand" size="lg" icon-right="arrow-right">{{ __('Create a school account') }}</x-ui.button>
                        <x-ui.button :href="route('login')" variant="secondary" size="lg">{{ __('Sign in') }}</x-ui.button>
                    @endauth
                </div>
                @if ($canVerify)
                    <p class="mt-5 text-sm text-muted">
                        {{ __('A parent?') }}
                        <a href="{{ route('verify.index') }}" class="inline-flex min-h-11 items-center gap-1 font-semibold text-brand-700 underline decoration-brand-200 underline-offset-4 hover:text-ink hover:decoration-ink">{{ __('Verify a member school') }}<x-ui.icon name="arrow-up-right" size="size-4" /></a>
                    </p>
                @endif
            </div>

            {{-- Application tracker (decorative; the steps are listed below) --}}
            <div aria-hidden="true">
                <div class="rounded-[2rem] bg-brand-700 px-3 py-14 sm:px-12 sm:py-20">
                    <div class="relative mx-auto max-w-[24rem]">
                        <div class="rotate-1 rounded-[1.75rem] bg-white p-5 text-ink shadow-panel sm:p-7">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-[11px] font-semibold tracking-kicker text-brand-600 uppercase">{{ __('Membership application') }}</p>
                                    <p class="mt-1 truncate text-lg font-bold">{{ __('Bright Future Academy') }}</p>
                                    <p class="text-sm text-muted">{{ __('Gwale Chapter · Kano') }}</p>
                                </div>
                                <span class="shrink-0 rounded-full bg-accent-400 px-2.5 py-1 text-xs font-bold">{{ __('Step 3 of 4') }}</span>
                            </div>
                            <div class="mt-5 grid grid-cols-4 gap-1.5">
                                <span class="h-1.5 rounded-full bg-brand-600"></span>
                                <span class="h-1.5 rounded-full bg-brand-600"></span>
                                <span class="h-1.5 rounded-full bg-accent-500"></span>
                                <span class="h-1.5 rounded-full bg-line"></span>
                            </div>
                            <ol class="mt-5 space-y-3.5 text-sm">
                                @foreach ([
                                    ['done', __('Account created'), __('Phone confirmed')],
                                    ['done', __('Application sent'), __('CAC certificate attached')],
                                    ['now', __('Chapter verification'), __('Documents and premises')],
                                    ['next', __('State approval'), __('Certificate and QR code')],
                                ] as [$state, $label, $note])
                                    <li class="flex items-center gap-3">
                                        <span @class([
                                            'flex size-8 shrink-0 items-center justify-center rounded-full',
                                            'bg-brand-600 text-white' => $state === 'done',
                                            'bg-accent-400 text-ink' => $state === 'now',
                                            'border border-line text-muted' => $state === 'next',
                                        ])>
                                            <x-ui.icon :name="match ($state) { 'done' => 'check', 'now' => 'hourglass', default => 'award' }" size="size-4" />
                                        </span>
                                        <span class="min-w-0">
                                            <span @class(['block font-semibold', 'text-muted' => $state === 'next'])>{{ $label }}</span>
                                            <span class="block text-xs text-muted">{{ $note }}</span>
                                        </span>
                                    </li>
                                @endforeach
                            </ol>
                        </div>
                        <div class="absolute -bottom-9 -left-1 flex items-center gap-3 rounded-2xl bg-white px-4 py-3 text-ink shadow-float sm:-left-8">
                            <span class="flex size-9 items-center justify-center rounded-xl bg-brand-50 text-brand-600"><x-ui.icon name="message-square-text" size="size-5" /></span>
                            <span>
                                <span class="block text-sm font-semibold">{{ __('Updates by SMS') }}</span>
                                <span class="block text-xs text-muted">{{ __('As your application moves') }}</span>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- How registration works: ruled columns --}}
    <section class="mx-auto max-w-7xl px-4 py-16 sm:px-6 sm:py-24" aria-labelledby="steps-heading">
        <div class="max-w-2xl">
            <p class="kicker">{{ __('How it works') }}</p>
            <h2 id="steps-heading" class="mt-3 text-3xl font-bold tracking-tight text-ink text-balance sm:text-4xl">{{ __('Four steps from sign-up to certificate') }}</h2>
        </div>
        <ol class="mt-12 grid gap-x-8 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($steps as $i => [$who, $title, $text])
                <li class="border-t-2 border-ink pt-5 pb-10" x-reveal="{{ $i * 40 }}">
                    <div class="flex items-baseline justify-between gap-3">
                        <span class="text-5xl leading-none font-bold tracking-[-0.05em] text-brand-600 tabular">{{ $i + 1 }}</span>
                        <span class="rounded-full bg-chip px-2.5 py-1 text-xs font-semibold text-ink">{{ $who }}</span>
                    </div>
                    <h3 class="mt-5 text-lg font-semibold text-ink">{{ $title }}</h3>
                    <p class="mt-2 text-sm leading-relaxed text-muted">{{ $text }}</p>
                </li>
            @endforeach
        </ol>
    </section>

    {{-- What you need --}}
    <section class="border-y border-line bg-white" aria-labelledby="needs-heading">
        <div class="mx-auto grid max-w-7xl gap-12 px-4 py-16 sm:px-6 sm:py-24 lg:grid-cols-[minmax(0,0.8fr)_minmax(0,1.2fr)] lg:gap-16">
            <div class="lg:sticky lg:top-28 lg:self-start">
                <p class="kicker">{{ __('Before you apply') }}</p>
                <h2 id="needs-heading" class="mt-3 text-3xl font-bold tracking-tight text-ink text-balance sm:text-4xl">{{ __('What you need to hand') }}</h2>
                <p class="mt-4 max-w-md text-lg leading-relaxed text-muted">{{ __('The application works on a phone. Have these ready before you start, so your chapter can verify your school without going back and forth.') }}</p>
                <a href="{{ route('chapters') }}" class="mt-6 inline-flex min-h-11 items-center gap-1.5 text-sm font-semibold text-brand-700 hover:text-ink"><x-ui.icon name="map-pinned" size="size-4" />{{ __('Find your chapter first') }}</a>
            </div>
            <ul class="divide-y divide-line border-y border-line">
                @foreach ($needs as [$icon, $title, $note])
                    <li class="flex items-start gap-4 py-5" x-reveal="{{ $loop->index * 30 }}">
                        <span class="flex size-11 shrink-0 items-center justify-center rounded-2xl bg-brand-50 text-brand-700"><x-ui.icon :name="$icon" /></span>
                        <div class="min-w-0 pt-0.5">
                            <p class="font-semibold text-ink">{{ $title }}</p>
                            @if ($note)
                                <p class="mt-0.5 text-sm text-muted">{{ $note }}</p>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    {{-- What membership gives you --}}
    <section class="mx-auto max-w-7xl px-4 py-16 sm:px-6 sm:py-24" aria-labelledby="benefits-heading">
        <div class="flex flex-wrap items-end justify-between gap-6">
            <div class="max-w-2xl">
                <p class="kicker">{{ __('Membership') }}</p>
                <h2 id="benefits-heading" class="mt-3 text-3xl font-bold tracking-tight text-ink text-balance sm:text-4xl">{{ __('What your school gets') }}</h2>
            </div>
            <x-ui.button :href="route('about')" variant="secondary" icon-right="arrow-right">{{ __('About NAPPS') }}</x-ui.button>
        </div>
        <ul class="mt-12 grid gap-x-10 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($benefits as [$icon, $title, $text])
                <li class="border-t border-line pt-6 pb-10" x-reveal="{{ ($loop->index % 3) * 40 }}">
                    <x-ui.icon :name="$icon" size="size-6" class="text-brand-600" />
                    <h3 class="mt-4 text-lg font-semibold text-ink">{{ $title }}</h3>
                    <p class="mt-1.5 text-sm leading-relaxed text-muted">{{ $text }}</p>
                </li>
            @endforeach
        </ul>
    </section>

    {{-- Questions --}}
    <section class="mx-auto max-w-7xl px-4 pb-16 sm:px-6 sm:pb-24" aria-labelledby="faq-heading">
        <div class="grid gap-10 lg:grid-cols-[minmax(0,0.8fr)_minmax(0,1.2fr)] lg:gap-16">
            <div>
                <p class="kicker">{{ __('Questions') }}</p>
                <h2 id="faq-heading" class="mt-3 text-3xl font-bold tracking-tight text-ink text-balance sm:text-4xl">{{ __('Before you start') }}</h2>
                <p class="mt-4 max-w-md text-lg leading-relaxed text-muted">{{ __('Something else? The national secretariat can help.') }}</p>
                <a href="{{ route('contact') }}" class="mt-4 inline-flex min-h-11 items-center gap-1.5 text-sm font-semibold text-brand-700 hover:text-ink">{{ __('Contact the secretariat') }}<x-ui.icon name="arrow-right" size="size-4" /></a>
            </div>
            <div class="divide-y divide-line border-y border-line">
                @foreach ($faqs as [$question, $answer])
                    <details class="group" @if ($loop->first) open @endif>
                        <summary class="flex min-h-16 cursor-pointer list-none items-center justify-between gap-4 py-4 text-lg font-semibold text-ink marker:hidden [&::-webkit-details-marker]:hidden">
                            {{ $question }}
                            <span class="flex size-9 shrink-0 items-center justify-center rounded-full border border-line text-muted transition-transform duration-200 group-open:rotate-45 motion-reduce:transition-none"><x-ui.icon name="plus" size="size-4" /></span>
                        </summary>
                        <p class="max-w-2xl pb-6 leading-relaxed text-muted">{{ $answer }}</p>
                    </details>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Start --}}
    <section class="mx-auto max-w-7xl px-4 pb-4 sm:px-6">
        <div class="grid gap-8 rounded-[2rem] bg-brand-700 p-6 text-white sm:p-10 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-center lg:p-12">
            <div>
                <h2 class="text-2xl font-bold tracking-tight text-balance sm:text-3xl">{{ __('Ready to bring your school in?') }}</h2>
                <p class="mt-2 max-w-2xl text-white/85 sm:text-lg">{{ __('Create your account with your phone number, then apply for your school online.') }}</p>
            </div>
            <div class="flex flex-col gap-3 sm:flex-row">
                @auth
                    @if ($canApply)
                        <x-ui.button :href="route('membership.apply')" variant="inverse" size="lg" icon-right="arrow-right">{{ __('Apply for your school') }}</x-ui.button>
                    @else
                        <x-ui.button :href="route('dashboard')" variant="inverse" size="lg" icon-right="arrow-right">{{ __('Open dashboard') }}</x-ui.button>
                    @endif
                @else
                    <x-ui.button :href="route('register')" variant="inverse" size="lg" icon-right="arrow-right">{{ __('Create a school account') }}</x-ui.button>
                    <x-ui.button :href="route('chapters')" variant="inverse-outline" size="lg">{{ __('Find your chapter') }}</x-ui.button>
                @endauth
            </div>
        </div>
    </section>
</x-layouts.public>
