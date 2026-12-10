@props(['title' => null, 'description' => null, 'image' => null])
@php
    // [route, active patterns, short label, long label, icon]
    $links = [
        ['about', ['about'], __('About'), __('About NAPPS'), 'landmark'],
        ['chapters', ['chapters'], __('Chapters'), __('State chapters'), 'map-pinned'],
        ['news.index', ['news.index', 'news.show'], __('News'), __('News & updates'), 'newspaper'],
        ['events.index', ['events.index', 'events.show'], __('Events'), __('Events & webinars'), 'calendar-days'],
        ['jobs.index', ['jobs.index', 'jobs.show', 'jobs.apply', 'jobs.application'], __('Jobs'), __('Job board'), 'briefcase'],
    ];
    if (Route::has('verify.index')) {
        $links[] = ['verify.index', ['verify.*'], __('Verify'), __('Verify a member school'), 'badge-check'];
    }
    // Phone-only extras: the desktop header has no room for them.
    $moreLinks = [
        ['benefits', ['benefits'], __('Member benefits'), 'gift'],
        ['contact', ['contact'], __('Contact us'), 'phone'],
    ];

    $contact = config('napps.contact');
    $tel = 'tel:'.preg_replace('/[^0-9+]/', '', (string) $contact['phone']);
    $socials = array_filter([
        'facebook' => [config('napps.social.facebook'), 'Facebook'],
        'instagram' => [config('napps.social.instagram'), 'Instagram'],
        'twitter' => [config('napps.social.x'), 'X'],
        'youtube' => [config('napps.social.youtube'), 'YouTube'],
    ], fn (array $social) => filled($social[0]));
    $duesUrl = auth()->check() && Route::has('membership.dues.index') ? route('membership.dues.index') : route('login');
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

    {{-- Contact bar, as on napps.com.ng: scrolls away, the header below stays. --}}
    <div class="hidden bg-forest text-sm text-white sm:block">
        <div class="mx-auto flex h-10 max-w-7xl items-center justify-between gap-6 px-4 sm:px-6">
            <div class="flex min-w-0 items-center gap-5">
                <a href="{{ $tel }}" class="inline-flex min-h-11 items-center gap-2 text-white/85 hover:text-white"><x-ui.icon name="phone" size="size-4" class="text-accent-300" />{{ $contact['phone'] }}</a>
                <a href="mailto:{{ $contact['email'] }}" class="hidden min-h-11 items-center gap-2 truncate text-white/85 hover:text-white md:inline-flex"><x-ui.icon name="mail" size="size-4" class="text-accent-300" />{{ $contact['email'] }}</a>
            </div>
            <div class="flex shrink-0 items-center gap-1">
                <p class="mr-3 hidden text-white/70 lg:block">{{ config('napps.motto') }}</p>
                @foreach ($socials as $icon => [$url, $label])
                    <a href="{{ $url }}" class="inline-flex size-11 items-center justify-center rounded-lg text-white/85 hover:bg-white/10 hover:text-white" rel="noopener" target="_blank">
                        <span class="sr-only">{{ $label }}</span><x-ui.icon :name="$icon" size="size-4" />
                    </a>
                @endforeach
                <a href="{{ $duesUrl }}" class="inline-flex min-h-11 items-center gap-1.5 font-semibold text-accent-300 hover:text-white">{{ __('Pay dues') }}<x-ui.icon name="arrow-up-right" size="size-4" /></a>
            </div>
        </div>
    </div>

    <header id="public-header" data-nav-region class="sticky top-0 z-30 border-b border-line/80 bg-white/90 shadow-[0_1px_0_rgb(16_24_40_/_0.03)] backdrop-blur-xl">
        <div class="mx-auto flex h-[4.25rem] max-w-7xl items-center justify-between gap-4 px-4 sm:px-6">
            <a href="{{ route('home') }}" class="shrink-0 rounded-xl" aria-label="{{ __('Home') }}"><x-brand tagline /></a>

            <nav class="hidden h-full items-stretch gap-0.5 lg:flex" aria-label="{{ __('Main') }}">
                @foreach ($links as [$route, $patterns, $label])
                    @php $active = request()->routeIs(...$patterns); @endphp
                    <a href="{{ route($route) }}" @class([
                        'relative flex items-center px-3 text-sm font-semibold tracking-tight transition-colors after:absolute after:inset-x-3 after:bottom-0 after:h-[2.5px] after:rounded-full after:transition-colors xl:px-3.5',
                        'text-ink after:bg-accent-400' => $active,
                        'text-muted after:bg-transparent hover:text-ink hover:after:bg-line' => ! $active,
                    ]) @if ($active) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
            </nav>

            <div class="flex items-center gap-1 sm:gap-2">
                @auth
                    <x-ui.button :href="route('start')" size="sm" icon-right="arrow-right" class="min-h-11">{{ __('Open the app') }}</x-ui.button>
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

        <div id="mobile-nav" x-cloak x-show="menu" x-transition.opacity.duration.150ms class="max-h-[calc(100dvh-4rem)] overflow-y-auto border-t border-line bg-white lg:hidden" x-on:keydown.escape.window="menu = false">
            <nav class="mx-auto grid max-w-7xl grid-cols-2 gap-2 px-4 py-4 sm:px-6" aria-label="{{ __('Mobile') }}">
                @foreach ([...array_map(fn ($l) => [$l[0], $l[1], $l[3], $l[4]], $links), ...$moreLinks] as [$route, $patterns, $longLabel, $icon])
                    <a href="{{ route($route) }}" @class([
                        'flex min-h-14 items-center gap-3 rounded-2xl border px-3 text-sm font-semibold',
                        'border-brand-200 bg-brand-50 text-brand-800' => request()->routeIs(...$patterns),
                        'border-line text-ink hover:bg-chip' => ! request()->routeIs(...$patterns),
                    ])>
                        <x-ui.icon :name="$icon" size="size-5" class="text-brand-600" />{{ $longLabel }}
                    </a>
                @endforeach
                <a href="{{ $tel }}" class="col-span-2 flex min-h-12 items-center gap-3 rounded-2xl bg-chip px-3 text-sm font-semibold text-ink sm:hidden">
                    <x-ui.icon name="phone" size="size-5" class="text-brand-600" />{{ $contact['phone'] }}
                </a>
                @guest
                    <a href="{{ route('join') }}" class="col-span-2 flex min-h-12 items-center justify-center gap-2 rounded-2xl bg-brand-600 px-4 text-sm font-semibold text-white">{{ __('Join NAPPS') }}<x-ui.icon name="arrow-right" size="size-4" /></a>
                @endguest
            </nav>
        </div>
    </header>

    <main id="main" data-nav-region tabindex="-1" class="outline-none">
        {{ $slot }}
    </main>

    <footer class="mt-16 bg-forest text-white">
        <div class="mx-auto grid max-w-7xl gap-12 px-4 py-14 sm:px-6 sm:py-16 lg:grid-cols-[minmax(0,1.1fr)_minmax(0,2fr)]">
            <div>
                <x-brand inverse tagline />
                <p class="mt-5 max-w-sm text-sm leading-relaxed text-white/75">
                    {{ __('Membership and support, made simple. NAPPS unites private school owners and educators across Nigeria, with advocacy, capacity building, jobs and digital tools that help schools thrive.') }}
                </p>
                <div class="mt-6 flex flex-wrap items-center gap-2">
                    @guest
                        <x-ui.button :href="route('join')" variant="inverse" size="sm" class="min-h-11" icon-right="arrow-right">{{ __('Join NAPPS') }}</x-ui.button>
                    @endguest
                    @foreach ($socials as $icon => [$url, $label])
                        <a href="{{ $url }}" class="inline-flex size-11 items-center justify-center rounded-xl border border-white/15 text-white/85 hover:bg-white/10 hover:text-white" rel="noopener" target="_blank">
                            <span class="sr-only">{{ $label }}</span><x-ui.icon :name="$icon" size="size-4" />
                        </a>
                    @endforeach
                </div>
            </div>

            <div class="grid grid-cols-2 gap-x-6 gap-y-10 sm:grid-cols-3">
                <div>
                    <p class="text-xs font-semibold tracking-kicker text-accent-300 uppercase">{{ __('NAPPS') }}</p>
                    <ul class="mt-4 space-y-1 text-sm">
                        @foreach ([['about', __('About us')], ['chapters', __('State chapters')], ['benefits', __('Member benefits')], ['contact', __('Contact')]] as [$route, $label])
                            <li><a href="{{ route($route) }}" class="inline-flex min-h-11 items-center text-white/80 hover:text-white sm:min-h-9">{{ $label }}</a></li>
                        @endforeach
                    </ul>
                </div>
                <div>
                    <p class="text-xs font-semibold tracking-kicker text-accent-300 uppercase">{{ __('Explore') }}</p>
                    <ul class="mt-4 space-y-1 text-sm">
                        <li><a href="{{ route('news.index') }}" class="inline-flex min-h-11 items-center text-white/80 hover:text-white sm:min-h-9">{{ __('News & updates') }}</a></li>
                        <li><a href="{{ route('events.index') }}" class="inline-flex min-h-11 items-center text-white/80 hover:text-white sm:min-h-9">{{ __('Events & webinars') }}</a></li>
                        <li><a href="{{ route('jobs.index') }}" class="inline-flex min-h-11 items-center text-white/80 hover:text-white sm:min-h-9">{{ __('Job board') }}</a></li>
                        @if (Route::has('verify.index'))
                            <li><a href="{{ route('verify.index') }}" class="inline-flex min-h-11 items-center text-white/80 hover:text-white sm:min-h-9">{{ __('Verify a school') }}</a></li>
                        @endif
                        <li><a href="{{ route('login') }}" class="inline-flex min-h-11 items-center text-white/80 hover:text-white sm:min-h-9">{{ __('Member sign in') }}</a></li>
                    </ul>
                </div>
                <div class="col-span-2 sm:col-span-1">
                    <p class="text-xs font-semibold tracking-kicker text-accent-300 uppercase">{{ __('National secretariat') }}</p>
                    <ul class="mt-4 space-y-3 text-sm text-white/80">
                        <li class="flex gap-2.5"><x-ui.icon name="map-pin" size="size-4" class="mt-0.5 text-accent-300" /><span>{{ $contact['address'] }}</span></li>
                        <li><a href="{{ $tel }}" class="inline-flex min-h-11 items-center gap-2.5 hover:text-white sm:min-h-9"><x-ui.icon name="phone" size="size-4" class="text-accent-300" />{{ $contact['phone'] }}</a></li>
                        <li><a href="mailto:{{ $contact['email'] }}" class="inline-flex min-h-11 items-center gap-2.5 break-all hover:text-white sm:min-h-9"><x-ui.icon name="mail" size="size-4" class="text-accent-300" />{{ $contact['email'] }}</a></li>
                    </ul>
                </div>
            </div>
        </div>
        <div class="border-t border-white/10">
            <div class="mx-auto flex max-w-6xl flex-col gap-2 px-4 py-6 text-xs text-white/70 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <p>&copy; {{ now()->year }} {{ config('napps.full_name') }}</p>
                <p>{{ __('Parents are added by their school or chapter. Data handled under the Nigeria Data Protection Act 2023.') }}</p>
            </div>
        </div>
    </footer>

    <x-ui.toaster />
    <x-ui.confirm-dialog />
</body>
</html>
