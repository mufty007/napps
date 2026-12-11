@php
    $contact = config('napps.contact');
    $tel = 'tel:'.preg_replace('/[^0-9+]/', '', (string) $contact['phone']);
    $whatsapp = config('napps.support_whatsapp');
    $faqs = [
        [__('How does my school join NAPPS?'), __('Through the chapter that covers your LGA. Create an account with your phone number, apply for your school and upload your approval documents. Your chapter verifies the school, your state approves it, and you pay your first dues online to get your membership number and certificate.')],
        [__('How do I pay my dues?'), __('Sign in and open Dues to pay online. The receipt is issued at once and your certificate updates the same day.')],
        [__('How do I check that a school is a member?'), __('Search the school\'s name or membership number on the verify page, or scan the QR code on its certificate. A school that is not listed there is not a NAPPS member.')],
        [__('I am a parent. Can I create an account?'), __('No. Your child\'s school or chapter adds you with your phone number, so you can pay fees and see receipts. Then you sign in with a code sent by SMS.')],
    ];
@endphp
<x-layouts.public :title="__('Contact')" :description="__('Contact the NAPPS National Secretariat in Abuja by phone or email.')">
    <x-public.page-hero
        :kicker="__('Contact')"
        :title="__('Let\'s build better schools together')"
        :description="__('Questions about membership, training or partnerships? The national secretariat is ready to help, with fast, friendly support.')"
    />

    <section class="mx-auto max-w-7xl px-4 py-12 sm:px-6 sm:py-16" aria-label="{{ __('Ways to reach us') }}">
        <ul @class(['grid gap-4 sm:grid-cols-2', 'lg:grid-cols-4' => $whatsapp, 'lg:grid-cols-3' => ! $whatsapp])>
            <li>
                <a href="{{ $tel }}" class="group flex h-full flex-col rounded-3xl border border-line bg-white p-6 transition hover:border-brand-200 hover:shadow-card">
                    <span class="flex size-11 items-center justify-center rounded-2xl bg-brand-50 text-brand-600"><x-ui.icon name="phone" /></span>
                    <span class="mt-5 text-sm text-muted">{{ __('Call for enquiries') }}</span>
                    <span class="mt-1 text-lg font-semibold text-ink">{{ $contact['phone'] }}</span>
                    <span class="mt-auto inline-flex items-center gap-1 pt-5 text-sm font-semibold text-brand-700">{{ __('Call now') }}<x-ui.icon name="arrow-right" size="size-4" class="transition-transform motion-safe:group-hover:translate-x-0.5" /></span>
                </a>
            </li>
            @if ($whatsapp)
                <li>
                    <a href="https://wa.me/{{ preg_replace('/\D/', '', (string) $whatsapp) }}" rel="noopener" target="_blank" class="group flex h-full flex-col rounded-3xl border border-line bg-white p-6 transition hover:border-brand-200 hover:shadow-card">
                        <span class="flex size-11 items-center justify-center rounded-2xl bg-brand-50 text-brand-600"><x-ui.icon name="message-circle" /></span>
                        <span class="mt-5 text-sm text-muted">{{ __('Chat on WhatsApp') }}</span>
                        <span class="mt-1 text-lg font-semibold text-ink">{{ $whatsapp }}</span>
                        <span class="mt-auto inline-flex items-center gap-1 pt-5 text-sm font-semibold text-brand-700">{{ __('Open WhatsApp') }}<x-ui.icon name="arrow-up-right" size="size-4" /></span>
                    </a>
                </li>
            @endif
            <li>
                <a href="mailto:{{ $contact['email'] }}" class="group flex h-full flex-col rounded-3xl border border-line bg-white p-6 transition hover:border-brand-200 hover:shadow-card">
                    <span class="flex size-11 items-center justify-center rounded-2xl bg-brand-50 text-brand-600"><x-ui.icon name="mail" /></span>
                    <span class="mt-5 text-sm text-muted">{{ __('Send us an email') }}</span>
                    <span class="mt-1 text-lg font-semibold break-all text-ink">{{ $contact['email'] }}</span>
                    <span class="mt-auto inline-flex items-center gap-1 pt-5 text-sm font-semibold text-brand-700">{{ __('Write to us') }}<x-ui.icon name="arrow-right" size="size-4" class="transition-transform motion-safe:group-hover:translate-x-0.5" /></span>
                </a>
            </li>
            <li @class(['sm:col-span-2 lg:col-span-1' => ! $whatsapp])>
                <div class="flex h-full flex-col rounded-3xl bg-forest p-6 text-white">
                    <span class="flex size-11 items-center justify-center rounded-2xl bg-white/10 text-accent-400"><x-ui.icon name="landmark" /></span>
                    <span class="mt-5 text-sm text-white/75">{{ __('National secretariat') }}</span>
                    <address class="mt-1 text-lg font-semibold not-italic">{{ $contact['address'] }}</address>
                </div>
            </li>
        </ul>

        <div class="mt-4 grid gap-4 md:grid-cols-2">
            <a href="{{ route('chapters') }}" class="group flex items-center gap-4 rounded-3xl border border-line bg-white p-5 transition hover:border-brand-200 sm:p-6">
                <span class="flex size-11 shrink-0 items-center justify-center rounded-2xl bg-accent-100 text-accent-600"><x-ui.icon name="map-pinned" /></span>
                <span class="min-w-0 flex-1">
                    <span class="block font-semibold text-ink">{{ __('Membership questions?') }}</span>
                    <span class="block text-sm text-muted">{{ __('Your state chapter is the fastest route. Find it here.') }}</span>
                </span>
                <x-ui.icon name="arrow-right" size="size-5" class="text-muted transition-transform motion-safe:group-hover:translate-x-0.5" />
            </a>
            @if (Route::has('verify.index'))
                <a href="{{ route('verify.index') }}" class="group flex items-center gap-4 rounded-3xl border border-line bg-white p-5 transition hover:border-brand-200 sm:p-6">
                    <span class="flex size-11 shrink-0 items-center justify-center rounded-2xl bg-accent-100 text-accent-600"><x-ui.icon name="shield-check" /></span>
                    <span class="min-w-0 flex-1">
                        <span class="block font-semibold text-ink">{{ __('Checking a school?') }}</span>
                        <span class="block text-sm text-muted">{{ __('Verify any member school on the live register.') }}</span>
                    </span>
                    <x-ui.icon name="arrow-right" size="size-5" class="text-muted transition-transform motion-safe:group-hover:translate-x-0.5" />
                </a>
            @endif
        </div>
    </section>

    {{-- Questions --}}
    <section class="border-t border-line bg-white" aria-labelledby="faq-heading">
        <div class="mx-auto grid max-w-7xl gap-10 px-4 py-16 sm:px-6 sm:py-20 lg:grid-cols-[minmax(0,0.7fr)_minmax(0,1.3fr)] lg:gap-16">
            <div>
                <p class="kicker">{{ __('Questions') }}</p>
                <h2 id="faq-heading" class="mt-3 text-3xl font-bold tracking-tight text-ink text-balance sm:text-4xl">{{ __('Before you call') }}</h2>
                <p class="mt-4 text-muted">{{ __('The answers we give most often.') }}</p>
            </div>
            <div class="divide-y divide-line border-y border-line">
                @foreach ($faqs as [$question, $answer])
                    <details class="group">
                        <summary class="flex min-h-16 cursor-pointer list-none items-center justify-between gap-4 py-4 text-left font-semibold text-ink [&::-webkit-details-marker]:hidden">
                            {{ $question }}
                            <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-chip text-ink transition-transform duration-200 group-open:rotate-45"><x-ui.icon name="plus" size="size-4" /></span>
                        </summary>
                        <p class="pb-5 leading-relaxed text-muted">{{ $answer }}</p>
                    </details>
                @endforeach
            </div>
        </div>
    </section>
</x-layouts.public>
