<x-layouts.public :title="__('Join NAPPS')">
    <section class="relative overflow-hidden bg-canvas">
        <div
            class="pointer-events-none absolute inset-0"
            style="background: radial-gradient(55% 60% at 90% 0%, color-mix(in oklch, var(--color-brand-600) 12%, transparent), transparent 70%);"
            aria-hidden="true"
        ></div>
        <div class="relative mx-auto max-w-6xl px-4 py-14 sm:px-6 sm:py-20">
            <div class="flex flex-col gap-8 lg:flex-row lg:items-center lg:justify-between">
                <div class="max-w-2xl" data-enter>
                    <p class="kicker">{{ __('School membership') }}</p>
                    <h1 class="display-2 mt-4 text-ink">{{ __('Join your state hub and chapter') }}</h1>
                    <p class="mt-5 text-lg leading-relaxed text-muted">
                        {{ __('Private schools join NAPPS through the chapter that covers their state and LGA. Your chapter verifies the school, your state approves it, and you receive a digital membership certificate.') }}
                    </p>
                </div>
                <img src="{{ asset('images/napps-seal.png') }}" alt="{{ config('napps.full_name') }}" class="mx-auto h-40 w-auto lg:mx-0 lg:h-48" width="238" height="222" decoding="async">
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-6xl px-4 pb-16 pt-4 sm:px-6 sm:pb-20">
        <h2 class="text-2xl font-bold tracking-tight text-ink">{{ __('How registration works') }}</h2>
        <ol class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ([
                ['1', __('Create your account'), __('Proprietors and school staff sign up with a phone number. Parents are added by their chapter — they do not self-register.')],
                ['2', __('Pick state & chapter'), __('Choose your state hub, then the chapter that covers your school\'s LGA.')],
                ['3', __('Chapter verifies'), __('Your chapter executive checks documents and premises, then verifies the application.')],
                ['4', __('State approves'), __('Your state executive approves membership. You get a certificate with a QR code parents can scan.')],
            ] as $i => [$step, $title, $text])
                <li class="rounded-2xl border border-line bg-white p-5" x-reveal="{{ $i * 40 }}">
                    <span class="flex size-9 items-center justify-center rounded-full bg-ink text-sm font-bold text-white tabular">{{ $step }}</span>
                    <h3 class="mt-4 font-semibold text-ink">{{ $title }}</h3>
                    <p class="mt-2 text-sm leading-relaxed text-muted">{{ $text }}</p>
                </li>
            @endforeach
        </ol>

        <div class="mt-12 flex flex-wrap gap-3">
            @auth
                @if (Route::has('membership.apply'))
                    <x-ui.button :href="route('membership.apply')" size="lg" icon-right="arrow-right">{{ __('Apply for your school') }}</x-ui.button>
                @endif
                <x-ui.button :href="route('dashboard')" variant="secondary" size="lg">{{ __('Open dashboard') }}</x-ui.button>
            @else
                <x-ui.button :href="route('register')" size="lg" icon-right="arrow-right">{{ __('Create a school account') }}</x-ui.button>
                <x-ui.button :href="route('login')" variant="secondary" size="lg">{{ __('Sign in') }}</x-ui.button>
            @endauth
            @if (Route::has('verify.index'))
                <x-ui.button :href="route('verify.index')" variant="ghost" size="lg" icon="shield-check">{{ __('Verify a member school') }}</x-ui.button>
            @endif
        </div>

        <x-ui.alert class="mt-10" tone="info" :title="__('Parents')">
            {{ __('Parents do not sign up here. Ask your chapter executive to add you with your phone number, then sign in.') }}
        </x-ui.alert>
    </section>
</x-layouts.public>
