<x-layouts.auth
    :title="__('Create account')"
    :heading="__('Create your school account')"
    :subheading="__('For proprietors, school staff and NAPPS executives. After you confirm your phone, apply to join your state hub and chapter.')"
>
    {{-- Where this sits in joining (steps 1-3 of the join page) --}}
    <ol class="mb-8 grid grid-cols-3 gap-2 text-xs font-semibold" aria-label="{{ __('Steps') }}">
        @foreach ([__('Your details'), __('Confirm your phone'), __('Apply for your school')] as $i => $step)
            <li @if ($i === 0) aria-current="step" @endif>
                <span @class(['block h-1 rounded-full', 'bg-brand-600' => $i === 0, 'bg-line' => $i > 0])></span>
                <span @class(['mt-2 block', 'text-ink' => $i === 0, 'text-muted' => $i > 0])><span class="tabular">{{ $i + 1 }}.</span> {{ $step }}</span>
            </li>
        @endforeach
    </ol>

    <form method="POST" action="{{ route('register.store') }}" class="space-y-5">
        @csrf
        <x-ui.input name="name" :label="__('Full name')" autocomplete="name" required autofocus />
        <x-ui.input name="phone" type="tel" :label="__('Phone number')" inputmode="tel" autocomplete="tel" placeholder="0803 123 4567" required />
        @error('phone_e164')
            <p class="-mt-3 text-sm font-medium text-danger">{{ $message }}</p>
        @enderror
        <x-ui.input name="email" type="email" :label="__('Email (optional)')" autocomplete="email" :hint="__('Used for receipts and password reset if you add one later.')" />
        <x-ui.checkbox name="terms" :label="__('I agree to the community guidelines and to NAPPS processing my data under the NDPA 2023.')" required />
        <x-ui.button type="submit" class="w-full" size="lg" icon-right="arrow-right">{{ __('Text me a code') }}</x-ui.button>
    </form>

    <div class="mt-8 space-y-4 border-t border-line pt-6 text-sm">
        <p class="text-muted">
            {{ __('Already registered?') }}
            <a href="{{ route('login') }}" class="inline-flex min-h-11 items-center font-semibold text-brand-700 hover:text-ink">{{ __('Sign in') }}</a>
        </p>
        <div class="flex gap-3 rounded-2xl bg-canvas p-4">
            <x-ui.icon name="info" size="size-5" class="mt-0.5 text-brand-700" />
            <div class="leading-relaxed text-muted">
                <p class="font-semibold text-ink">{{ __('Parents') }}</p>
                <p class="mt-0.5">{{ __('Parents cannot self-register. Ask your chapter executive to add your phone number, then sign in.') }}</p>
                <a href="{{ route('join') }}" class="inline-flex min-h-11 items-center font-semibold text-brand-700 hover:text-ink">{{ __('How school registration works') }}</a>
            </div>
        </div>
    </div>
</x-layouts.auth>
