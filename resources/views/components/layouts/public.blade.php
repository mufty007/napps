@props(['title' => null, 'description' => null, 'image' => null])
@php
    $links = [
        ['events.index', ['events.index', 'events.show'], __('Events'), __('Events & webinars'), 'calendar-days'],
        ['news.index', ['news.index', 'news.show'], __('News'), __('News & updates'), 'newspaper'],
        ['jobs.index', ['jobs.index', 'jobs.show', 'jobs.apply', 'jobs.application'], __('Jobs'), __('Job board'), 'briefcase'],
        ['benefits', ['benefits'], __('Benefits'), __('Member benefits'), 'gift'],
    ];
    if (Route::has('verify.index')) {
        $links[] = ['verify.index', ['verify.*'], __('Verify'), __('Verify a member school'), 'badge-check'];
    }
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full scroll-smooth">
<head>
    <x-layouts.partials.head :title="$title" :description="$description" :image="$image" />
    {{-- resources/js/navigate.js swaps [data-nav-region] blocks between public pages: no full reloads. --}}
    <meta name="napps-shell" content="public">
</head>
<body class="min-h-full bg-canvas font-sans text-ink" x-data="{ menu: false }">
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-xl focus:bg-white focus:px-4 focus:py-2 focus:shadow-float">{{ __('Skip to content') }}</a>

    <header id="public-header" data-nav-region class="sticky top-0 z-30 border-b border-line/80 bg-white/80 backdrop-blur-md">
        <div class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 px-4 sm:px-6">
            <a href="{{ route('home') }}" class="shrink-0 rounded-xl" aria-label="{{ __('Home') }}"><x-brand /></a>

            <nav class="hidden items-center gap-0.5 rounded-full border border-line bg-canvas/70 p-1 lg:flex" aria-label="{{ __('Main') }}">
                @foreach ($links as [$route, $patterns, $label])
                    @php $active = request()->routeIs(...$patterns); @endphp
                    <a href="{{ route($route) }}" @class([
                        'rounded-full px-4 py-2 text-sm font-medium transition-colors',
                        'bg-white text-ink shadow-sm' => $active,
                        'text-muted hover:text-ink' => ! $active,
                    ]) @if ($active) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
            </nav>

            <div class="flex items-center gap-1 sm:gap-2">
                @auth
                    <x-ui.button :href="route('start')" size="sm" icon-right="arrow-right">{{ __('Open the app') }}</x-ui.button>
                @else
                    <x-ui.button :href="route('login')" variant="ghost" size="sm" class="min-h-11 whitespace-nowrap">{{ __('Sign in') }}</x-ui.button>
                    {{-- max-sm:hidden, not hidden + sm:inline-flex: the button's own inline-flex would win. --}}
                    <x-ui.button :href="route('join')" variant="brand" size="sm" class="min-h-11 whitespace-nowrap max-sm:hidden">{{ __('Join NAPPS') }}</x-ui.button>
                @endauth
                <button type="button" class="inline-flex size-11 items-center justify-center rounded-xl text-muted hover:bg-chip hover:text-ink lg:hidden" x-on:click="menu = ! menu" x-bind:aria-expanded="menu.toString()" aria-controls="mobile-nav">
                    <span class="sr-only">{{ __('Menu') }}</span>
                    <x-ui.icon name="menu" x-show="! menu" />
                    <x-ui.icon name="x" x-cloak x-show="menu" />
                </button>
            </div>
        </div>

        <div id="mobile-nav" x-cloak x-show="menu" x-transition.opacity.duration.150ms class="border-t border-line bg-white lg:hidden" x-on:keydown.escape.window="menu = false">
            <nav class="mx-auto grid max-w-6xl grid-cols-2 gap-2 px-4 py-4 sm:px-6" aria-label="{{ __('Mobile') }}">
                @foreach ($links as [$route, $patterns, $label, $longLabel, $icon])
                    <a href="{{ route($route) }}" @class([
                        'flex min-h-14 items-center gap-3 rounded-2xl border px-3 text-sm font-semibold',
                        'border-brand-200 bg-brand-50 text-brand-800' => request()->routeIs(...$patterns),
                        'border-line text-ink hover:bg-chip' => ! request()->routeIs(...$patterns),
                    ])>
                        <x-ui.icon :name="$icon" size="size-5" class="text-brand-700" />{{ $longLabel }}
                    </a>
                @endforeach
                @guest
                    <a href="{{ route('join') }}" class="col-span-2 flex min-h-12 items-center justify-center gap-2 rounded-2xl bg-brand-600 px-4 text-sm font-semibold text-white">{{ __('Join as a school') }}<x-ui.icon name="arrow-right" size="size-4" /></a>
                @endguest
            </nav>
        </div>
    </header>

    <main id="main" data-nav-region tabindex="-1" class="outline-none">
        {{ $slot }}
    </main>

    <footer class="mt-16 border-t border-line bg-white">
        <div class="mx-auto grid max-w-6xl gap-10 px-4 py-12 sm:px-6 md:grid-cols-[1.4fr_1fr_1fr_1fr]">
            <div>
                <x-brand />
                <p class="mt-4 max-w-sm text-sm leading-relaxed text-muted">{{ config('napps.full_name') }}. {{ config('napps.motto') }}.</p>
                <x-ui.button :href="route('join')" variant="soft" size="sm" class="mt-5 min-h-11" icon-right="arrow-right">{{ __('Join as a school') }}</x-ui.button>
            </div>
            <div>
                <p class="text-sm font-semibold text-ink">{{ __('Explore') }}</p>
                <ul class="mt-3 space-y-1 text-sm text-muted">
                    <li><a href="{{ route('events.index') }}" class="inline-flex min-h-9 items-center hover:text-ink">{{ __('Events & webinars') }}</a></li>
                    <li><a href="{{ route('news.index') }}" class="inline-flex min-h-9 items-center hover:text-ink">{{ __('News & updates') }}</a></li>
                    <li><a href="{{ route('jobs.index') }}" class="inline-flex min-h-9 items-center hover:text-ink">{{ __('Job board') }}</a></li>
                </ul>
            </div>
            <div>
                <p class="text-sm font-semibold text-ink">{{ __('Members') }}</p>
                <ul class="mt-3 space-y-1 text-sm text-muted">
                    <li><a href="{{ route('benefits') }}" class="inline-flex min-h-9 items-center hover:text-ink">{{ __('Member benefits') }}</a></li>
                    @if (Route::has('verify.index'))
                        <li><a href="{{ route('verify.index') }}" class="inline-flex min-h-9 items-center hover:text-ink">{{ __('Verify a school') }}</a></li>
                    @endif
                    <li><a href="{{ route('login') }}" class="inline-flex min-h-9 items-center hover:text-ink">{{ __('Sign in') }}</a></li>
                </ul>
            </div>
            <div>
                <p class="text-sm font-semibold text-ink">{{ __('Parents') }}</p>
                <p class="mt-3 text-sm leading-relaxed text-muted">{{ __('Your school or chapter adds you, so you can pay fees and see receipts. You cannot self-register.') }}</p>
            </div>
        </div>
        <div class="border-t border-line">
            <div class="mx-auto flex max-w-6xl flex-col gap-2 px-4 py-6 text-xs text-muted sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <p>&copy; {{ now()->year }} {{ config('napps.full_name') }}</p>
                <p>{{ __('Members-only platform. Data handled under the Nigeria Data Protection Act 2023.') }}</p>
            </div>
        </div>
    </footer>

    <x-ui.toaster />
    <x-ui.confirm-dialog />
</body>
</html>
