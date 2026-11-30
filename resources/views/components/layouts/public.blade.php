@props(['title' => null])
@php
    $links = [
        ['news.index', ['news.*'], __('News'), __('News & updates')],
        ['events.index', ['events.index', 'events.show'], __('Events'), __('Events & webinars')],
        ['jobs.index', ['jobs.index', 'jobs.show'], __('Jobs'), __('Job board')],
        ['join', ['join'], __('Join as a school'), __('Join as a school')],
    ];
    if (Route::has('verify.index')) {
        $links[] = ['verify.index', ['verify.*'], __('Verify'), __('Verify a member school')];
    }
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full scroll-smooth">
<head>
    <x-layouts.partials.head :title="$title" />
</head>
<body class="min-h-full bg-canvas font-sans text-ink" x-data="{ navOpen: false }">
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-xl focus:bg-white focus:px-4 focus:py-2 focus:shadow-float">{{ __('Skip to content') }}</a>

    <header class="sticky top-0 z-30 border-b border-line bg-canvas/85 backdrop-blur">
        <div class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 px-4 sm:px-6">
            <a href="{{ route('home') }}" class="shrink-0 rounded-xl"><x-brand /></a>

            <nav class="hidden items-center gap-1 lg:flex" aria-label="{{ __('Main') }}">
                @foreach ($links as [$route, $patterns, $label])
                    <a href="{{ route($route) }}" @class([
                        'rounded-xl px-3 py-2 text-sm font-medium transition-colors',
                        'bg-chip text-ink' => request()->routeIs(...$patterns),
                        'text-muted hover:bg-chip hover:text-ink' => ! request()->routeIs(...$patterns),
                    ]) @if (request()->routeIs(...$patterns)) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
            </nav>

            <div class="flex items-center gap-1 sm:gap-2">
                @auth
                    <x-ui.button :href="route('start')" size="sm" icon-right="arrow-right">{{ __('Open the app') }}</x-ui.button>
                @else
                    <x-ui.button :href="route('login')" variant="ghost" size="sm">{{ __('Sign in') }}</x-ui.button>
                    <x-ui.button :href="route('join')" size="sm" class="hidden sm:inline-flex">{{ __('Join') }}</x-ui.button>
                @endauth
                <button type="button" class="inline-flex size-11 items-center justify-center rounded-xl text-muted hover:bg-chip hover:text-ink lg:hidden" @click="navOpen = ! navOpen" :aria-expanded="navOpen" aria-controls="mobile-nav">
                    <span class="sr-only">{{ __('Menu') }}</span>
                    <x-ui.icon name="menu" x-show="! navOpen" />
                    <x-ui.icon name="x" x-cloak x-show="navOpen" />
                </button>
            </div>
        </div>

        <div id="mobile-nav" x-cloak x-show="navOpen" x-transition class="border-t border-line bg-white lg:hidden">
            <nav class="mx-auto flex max-w-6xl flex-col gap-1 px-4 py-3 sm:px-6" aria-label="{{ __('Mobile') }}">
                @foreach ($links as [$route, $patterns, $label, $longLabel])
                    <a href="{{ route($route) }}" class="flex min-h-11 items-center rounded-xl px-3 text-sm font-medium text-ink hover:bg-chip">{{ $longLabel }}</a>
                @endforeach
            </nav>
        </div>
    </header>

    <main id="main">
        {{ $slot }}
    </main>

    <footer class="border-t border-line bg-white">
        <div class="mx-auto grid max-w-6xl gap-8 px-4 py-10 sm:px-6 md:grid-cols-[1.2fr_1fr]">
            <div>
                <x-brand />
                <p class="mt-3 max-w-md text-sm text-muted">{{ config('napps.full_name') }}. {{ config('napps.motto') }}.</p>
            </div>
            <div class="grid grid-cols-2 gap-6 text-sm">
                <div>
                    <p class="kicker">{{ __('Explore') }}</p>
                    <ul class="mt-3 space-y-2 text-muted">
                        <li><a href="{{ route('news.index') }}" class="hover:text-ink">{{ __('News & updates') }}</a></li>
                        <li><a href="{{ route('events.index') }}" class="hover:text-ink">{{ __('Events & webinars') }}</a></li>
                        <li><a href="{{ route('jobs.index') }}" class="hover:text-ink">{{ __('Job board') }}</a></li>
                    </ul>
                </div>
                <div>
                    <p class="kicker">{{ __('Members') }}</p>
                    <ul class="mt-3 space-y-2 text-muted">
                        <li><a href="{{ route('join') }}" class="hover:text-ink">{{ __('Join as a school') }}</a></li>
                        @if (Route::has('verify.index'))
                            <li><a href="{{ route('verify.index') }}" class="hover:text-ink">{{ __('Verify a school') }}</a></li>
                        @endif
                        <li><a href="{{ route('login') }}" class="hover:text-ink">{{ __('Sign in') }}</a></li>
                    </ul>
                </div>
            </div>
        </div>
        <div class="border-t border-line">
            <div class="mx-auto flex max-w-6xl flex-col gap-2 px-4 py-6 text-sm text-muted sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <p>&copy; {{ now()->year }} {{ config('napps.full_name') }}</p>
                <p>{{ __('Members-only platform. Data handled under the Nigeria Data Protection Act 2023.') }}</p>
            </div>
        </div>
    </footer>

    <x-ui.toaster />
    <x-ui.confirm-dialog />
</body>
</html>
