<x-layouts.auth
    :title="__('Sign in')"
    :heading="__('Sign in')"
    :subheading="__('We will text a 6-digit code to your phone. No password needed.')"
>
    <x-ui.tabs full :label="__('How to sign in')" :active="$errors->has('login') || $errors->has('password') ? 'password' : 'phone'"
        :tabs="['phone' => ['label' => __('Phone code'), 'icon' => 'smartphone'], 'password' => ['label' => __('Password'), 'icon' => 'key-round']]">
        <x-ui.tab-panel name="phone">
        <form method="POST" action="{{ route('login.otp.send') }}" class="space-y-5">
            @csrf
            <x-ui.input name="phone" type="tel" :label="__('Phone number')" inputmode="tel" autocomplete="tel" placeholder="0803 123 4567" required autofocus />
            <x-ui.checkbox name="remember" :label="__('Keep me signed in on this device')" />
            <x-ui.button type="submit" class="w-full" size="lg" icon-right="arrow-right">{{ __('Text me a code') }}</x-ui.button>
        </form>
        </x-ui.tab-panel>

        <x-ui.tab-panel name="password">
        <form method="POST" action="{{ route('login.store') }}" class="space-y-5">
            @csrf
            <x-ui.input name="login" :label="__('Phone number or email')" autocomplete="username" required />
            <x-ui.input name="password" type="password" :label="__('Password')" autocomplete="current-password" required />
            <div class="flex items-center justify-between gap-4">
                <x-ui.checkbox name="remember" id="remember-password" :label="__('Keep me signed in')" />
                <a href="{{ route('password.request') }}" class="text-sm font-semibold text-brand-700 hover:text-ink">{{ __('Forgot password?') }}</a>
            </div>
            <x-ui.button type="submit" class="w-full" size="lg">{{ __('Sign in') }}</x-ui.button>
        </form>
        </x-ui.tab-panel>
    </x-ui.tabs>

    <p class="mt-8 text-center text-sm text-muted">
        {{ __('New to the platform?') }}
        <a href="{{ route('register') }}" class="font-semibold text-brand-700 hover:text-ink">{{ __('Create an account') }}</a>
    </p>
</x-layouts.auth>
