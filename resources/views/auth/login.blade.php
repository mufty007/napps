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

    <div class="mt-8 border-t border-line pt-6">
        <p class="text-sm font-semibold text-ink">{{ __('New to the platform?') }}</p>
        <ul class="mt-3 space-y-2 text-sm">
            <li>
                <a href="{{ route('register') }}" class="group flex min-h-11 items-center justify-between gap-3 rounded-xl border border-line px-4 font-semibold text-ink transition-colors hover:border-brand-200 hover:bg-brand-50">
                    <span class="flex items-center gap-2.5"><x-ui.icon name="school" size="size-4" class="text-brand-700" />{{ __('Create a school account') }}</span>
                    <x-ui.icon name="arrow-right" size="size-4" class="text-muted transition-transform motion-safe:group-hover:translate-x-0.5" />
                </a>
            </li>
            <li>
                <a href="{{ route('join') }}" class="group flex min-h-11 items-center justify-between gap-3 rounded-xl border border-line px-4 font-semibold text-ink transition-colors hover:border-brand-200 hover:bg-brand-50">
                    <span class="flex items-center gap-2.5"><x-ui.icon name="route" size="size-4" class="text-brand-700" />{{ __('How joining NAPPS works') }}</span>
                    <x-ui.icon name="arrow-right" size="size-4" class="text-muted transition-transform motion-safe:group-hover:translate-x-0.5" />
                </a>
            </li>
        </ul>
        <p class="mt-4 text-sm leading-relaxed text-muted">{{ __('Parents: your chapter adds your phone number. Then sign in here with a code.') }}</p>
    </div>
</x-layouts.auth>
