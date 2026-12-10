@php
    $contact = config('napps.contact');
    $tel = 'tel:'.preg_replace('/[^0-9+]/', '', (string) $contact['phone']);
@endphp
{{-- "Partner with NAPPS" + "Get in touch", as on napps.com.ng. --}}
<section class="px-4 pt-16 sm:px-6 sm:pt-24" aria-labelledby="partner-heading">
    <div class="mx-auto grid max-w-6xl overflow-hidden rounded-[2rem] bg-brand-700 text-white lg:grid-cols-[minmax(0,1.15fr)_minmax(0,1fr)]">
        <div class="flex flex-col p-6 sm:p-10 lg:p-14">
            <span class="w-fit rounded-2xl bg-white p-2">
                <img src="{{ asset('images/napps-seal.png') }}" alt="" class="h-14 w-auto" width="60" height="56" loading="lazy" decoding="async">
            </span>
            <h2 id="partner-heading" class="mt-7 text-3xl font-bold tracking-tight text-balance sm:text-4xl">{{ __('Partner with NAPPS to grow stronger schools') }}</h2>
            <p class="mt-4 max-w-lg text-lg leading-relaxed text-white/85">{{ __('Join Nigeria\'s largest private-school community for training, tools and trusted networks that move education forward.') }}</p>
            <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                @guest
                    <x-ui.button :href="route('join')" variant="inverse" size="lg" icon-right="arrow-right">{{ __('Join NAPPS') }}</x-ui.button>
                @else
                    <x-ui.button :href="route('start')" variant="inverse" size="lg" icon-right="arrow-right">{{ __('Open the app') }}</x-ui.button>
                @endguest
                <x-ui.button :href="route('contact')" variant="inverse-outline" size="lg">{{ __('Contact the secretariat') }}</x-ui.button>
            </div>
        </div>

        <div class="border-t border-white/10 bg-brand-800 p-6 sm:p-10 lg:border-t-0 lg:border-l lg:p-14">
            <p class="text-xs font-semibold tracking-kicker text-accent-300 uppercase">{{ __('Get in touch') }}</p>
            <h3 class="mt-3 text-2xl font-bold tracking-tight text-balance">{{ __('Let\'s build better schools together') }}</h3>
            <p class="mt-3 text-white/85">{{ __('Questions about membership, training or partnerships? Our team is ready to help.') }}</p>
            <ul class="mt-8 space-y-3">
                <li>
                    <a href="{{ $tel }}" class="group flex min-h-16 items-center gap-4 rounded-2xl bg-white/[0.07] px-4 py-3 hover:bg-white/[0.12]">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-accent-400 text-ink"><x-ui.icon name="phone" size="size-5" /></span>
                        <span class="min-w-0"><span class="block text-xs text-white/70">{{ __('Call for enquiries') }}</span><span class="block font-semibold">{{ $contact['phone'] }}</span></span>
                    </a>
                </li>
                <li>
                    <a href="mailto:{{ $contact['email'] }}" class="group flex min-h-16 items-center gap-4 rounded-2xl bg-white/[0.07] px-4 py-3 hover:bg-white/[0.12]">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-accent-400 text-ink"><x-ui.icon name="mail" size="size-5" /></span>
                        <span class="min-w-0"><span class="block text-xs text-white/70">{{ __('Send us an email') }}</span><span class="block font-semibold break-all">{{ $contact['email'] }}</span></span>
                    </a>
                </li>
            </ul>
        </div>
    </div>
</section>
