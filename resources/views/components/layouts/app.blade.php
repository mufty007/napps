@props(['title' => null])
{{--
    Signed-in shell. Navigation comes from App\Support\Navigation\Navigation
    (filtered to the active role and grouped into sections), so the executive,
    school, parent and legal shells share one frame: a collapsible sidebar on
    desktop, a bottom bar plus "More" sheet on phones.

    Collapsed state lives in the napps_sidebar cookie and is rendered by the
    server as data-sidebar on <body>; every width/label switch is a CSS variant
    on that attribute, so the page never flashes the wrong layout.
--}}
@php
    $user = auth()->user();
    $assignment = $context->assignment();
    $role = $context->role();
    $collapsed = request()->cookie('napps_sidebar') === '1';
    $sections = app(\App\Support\Navigation\Navigation::class)->sections($navItems);

    // Phone bottom bar: social screens first (like Facebook / LinkedIn), then the rest.
    $mobile = $navItems->where('mobile', true);
    $preferred = collect(['home', 'community.chat', 'community.groups', 'dashboard'])->map(fn ($key) => $mobile->firstWhere('key', $key))->filter();
    $bottom = $preferred->merge($mobile->reject(fn ($item) => $preferred->contains('key', $item->key)))->take(4)->values();
    $hasOverflow = $navItems->count() > $bottom->count();
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <x-layouts.partials.head :title="$title" />
    {{-- resources/js/navigate.js swaps [data-nav-region] blocks between pages that share this shell. --}}
    <meta name="napps-shell" content="app">
</head>
<body
    class="group/shell min-h-full bg-canvas font-sans text-ink"
    data-user-name="{{ Str::before($user->name, ' ') }}"
    data-sidebar="{{ $collapsed ? 'collapsed' : 'expanded' }}"
    x-data="{
        menu: false,
        collapsed: @js($collapsed),
        toggleSidebar() {
            this.collapsed = ! this.collapsed
            document.cookie = 'napps_sidebar=' + (this.collapsed ? '1' : '0') + '; path=/; max-age=31536000; samesite=lax'
        },
    }"
    x-bind:data-sidebar="collapsed ? 'collapsed' : 'expanded'"
>
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-xl focus:bg-white focus:px-4 focus:py-2 focus:shadow-float">{{ __('Skip to content') }}</a>

    {{-- Desktop sidebar --}}
    <aside class="fixed inset-y-0 left-0 z-30 hidden w-[272px] flex-col bg-forest text-white transition-[width] duration-200 ease-snappy lg:flex group-data-[sidebar=collapsed]/shell:w-[76px]">
        <div class="flex h-16 shrink-0 items-center px-5 group-data-[sidebar=collapsed]/shell:justify-center group-data-[sidebar=collapsed]/shell:px-0">
            <a href="{{ route('start') }}" class="min-w-0 rounded-xl" aria-label="{{ __('Home') }}">
                <span class="block group-data-[sidebar=collapsed]/shell:hidden"><x-brand inverse /></span>
                <span class="hidden group-data-[sidebar=collapsed]/shell:block"><x-brand mark inverse /></span>
            </a>
        </div>

        <nav id="app-sidebar-nav" data-nav-region data-nav-scroll class="scrollbar-dark flex-1 overflow-y-auto overscroll-contain px-3 pb-4 group-data-[sidebar=collapsed]/shell:px-2" aria-label="{{ __('Main') }}">
            @foreach ($sections as $section)
                @php
                    $groupKey = 'napps.nav.'.Str::slug($section['label'] ?? 'home');
                    $groupActive = collect($section['items'])->contains(fn ($item) => request()->routeIs(...$item->patterns()));
                @endphp
                {{-- Kit pattern: sections fold, remembered per browser; the one holding this page stays open. --}}
                <div x-data="{
                        open: true,
                        init() { if (! @js($groupActive)) { try { this.open = localStorage.getItem(@js($groupKey)) !== '0' } catch (e) {} } },
                        toggle() { this.open = ! this.open; try { localStorage.setItem(@js($groupKey), this.open ? '1' : '0') } catch (e) {} },
                    }">
                @if ($section['label'])
                    <button type="button" x-on:click="toggle()" x-bind:aria-expanded="open.toString()"
                        class="mt-4 flex min-h-9 w-full items-center justify-between rounded-lg px-3 text-[0.7rem] font-semibold uppercase tracking-[0.12em] text-white/55 hover:text-white group-data-[sidebar=collapsed]/shell:hidden">
                        {{ __($section['label']) }}
                        <x-ui.icon name="chevron-down" size="size-3.5" class="transition-transform" x-bind:class="open ? '' : '-rotate-90'" />
                    </button>
                    <div class="mx-3 my-3 hidden h-px bg-white/10 group-data-[sidebar=collapsed]/shell:block" aria-hidden="true"></div>
                @endif
                <ul class="space-y-0.5" x-show="open || collapsed">
                    @foreach ($section['items'] as $item)
                        @php $active = request()->routeIs(...$item->patterns()); @endphp
                        <li>
                            <a
                                href="{{ route($item->route) }}"
                                @class([
                                    'relative flex min-h-11 items-center gap-3 rounded-xl px-3 text-sm font-medium transition-colors',
                                    'group-data-[sidebar=collapsed]/shell:justify-center group-data-[sidebar=collapsed]/shell:px-0',
                                    'bg-white/[0.14] text-white' => $active,
                                    'text-white/75 hover:bg-white/[0.08] hover:text-white' => ! $active,
                                ])
                                @if ($active) aria-current="page" @endif
                                x-bind:title="collapsed ? @js(__($item->label)) : null"
                            >
                                @if ($active)
                                    <span class="absolute inset-y-2 left-0 w-1 rounded-full bg-accent-400 group-data-[sidebar=collapsed]/shell:hidden" aria-hidden="true"></span>
                                @endif
                                <x-ui.icon :name="$item->icon" :class="$active ? 'text-accent-300' : 'text-white/60'" />
                                <span class="truncate group-data-[sidebar=collapsed]/shell:sr-only">{{ __($item->label) }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
                </div>
            @endforeach
        </nav>

        <div class="shrink-0 space-y-1 border-t border-white/10 p-2">
            <a
                href="{{ route('account.show') }}"
                class="flex items-center gap-3 rounded-xl p-2 hover:bg-white/[0.08] group-data-[sidebar=collapsed]/shell:justify-center"
                x-bind:title="collapsed ? @js($user->name) : null"
            >
                <x-ui.avatar :user="$user" class="!bg-white/15 !text-white !ring-white/20" />
                <span class="min-w-0 group-data-[sidebar=collapsed]/shell:sr-only">
                    <span class="block truncate text-sm font-semibold text-white">{{ $user->name }}</span>
                    <span class="block truncate text-xs text-white/60">{{ __('Account & security') }}</span>
                </span>
            </a>
            <button
                type="button"
                class="flex min-h-11 w-full items-center gap-3 rounded-xl px-3 text-sm font-medium text-white/70 hover:bg-white/[0.08] hover:text-white group-data-[sidebar=collapsed]/shell:justify-center group-data-[sidebar=collapsed]/shell:px-0"
                x-on:click="toggleSidebar()"
                x-bind:aria-expanded="(! collapsed).toString()"
                aria-label="{{ __('Collapse sidebar') }}"
                x-bind:aria-label="collapsed ? @js(__('Expand sidebar')) : @js(__('Collapse sidebar'))"
            >
                <x-ui.icon name="panel-left-close" class="group-data-[sidebar=collapsed]/shell:hidden" />
                <x-ui.icon name="panel-left-open" class="hidden group-data-[sidebar=collapsed]/shell:block" />
                <span class="group-data-[sidebar=collapsed]/shell:sr-only">{{ __('Collapse sidebar') }}</span>
            </button>
        </div>
    </aside>

    <div class="flex min-h-screen flex-col transition-[padding] duration-200 ease-snappy lg:pl-[272px] lg:group-data-[sidebar=collapsed]/shell:pl-[76px]">
        {{-- Top bar --}}
        <header id="app-header" data-nav-region class="sticky top-0 z-20 border-b border-line bg-white/90 backdrop-blur">
            <div class="mx-auto flex h-16 max-w-[1280px] items-center gap-2 px-4 sm:gap-3 sm:px-6 lg:px-8">
                <a href="{{ route('dashboard') }}" class="shrink-0 lg:hidden" aria-label="{{ __('Home') }}"><x-brand mark /></a>

                {{-- Role switcher --}}
                <div class="min-w-0 flex-1">
                    @if ($context->assignments()->count() > 1)
                        <x-ui.dropdown align="left" width="w-72 max-w-[calc(100vw-2rem)]">
                            <x-slot:trigger>
                                <button type="button" class="-ml-1 flex min-h-11 max-w-full items-center gap-2 rounded-xl px-2 text-left hover:bg-chip sm:px-3">
                                    <span class="min-w-0">
                                        <span class="block text-[0.65rem] font-semibold uppercase tracking-kicker text-muted">{{ __('Working as') }}</span>
                                        <span class="block truncate text-sm font-semibold text-ink">{{ $assignment->label() }}</span>
                                    </span>
                                    <x-ui.icon name="chevrons-up-down" size="size-4" class="text-placeholder" />
                                </button>
                            </x-slot:trigger>

                            <p class="px-3 pb-1 pt-2 text-xs font-semibold text-muted">{{ __('Switch role') }}</p>
                            @foreach ($context->assignments() as $option)
                                <form method="POST" action="{{ route('context.update') }}" x-data="ajaxForm()" @submit.prevent="submit($el)">
                                    @csrf
                                    <input type="hidden" name="assignment" value="{{ $option->id }}">
                                    <input type="hidden" name="redirect" value="{{ url()->current() }}">
                                    <x-ui.dropdown-item :active="$option->is($assignment)" :disabled="$option->is($assignment)">{{ $option->label() }}</x-ui.dropdown-item>
                                </form>
                            @endforeach
                        </x-ui.dropdown>
                    @elseif ($assignment)
                        <div class="min-w-0 px-1 sm:px-2">
                            <span class="block text-[0.65rem] font-semibold uppercase tracking-kicker text-muted">{{ __('Working as') }}</span>
                            <span class="block truncate text-sm font-semibold text-ink">{{ $assignment->label() }}</span>
                        </div>
                    @endif
                </div>

                {{-- Bell: the latest notices in a dropdown (kit pattern); the full list is one click away. --}}
                <div x-data="{ open: false }" class="relative" x-on:click.outside="open = false" x-on:keydown.escape="open = false">
                    <a
                        href="{{ route('notifications.index') }}"
                        x-on:click.prevent="open = ! open"
                        x-bind:aria-expanded="open.toString()"
                        aria-haspopup="true"
                        @class([
                            'relative flex size-11 shrink-0 items-center justify-center rounded-full hover:bg-chip',
                            'bg-brand-50 text-brand-700' => request()->routeIs('notifications.*'),
                            'text-muted hover:text-ink' => ! request()->routeIs('notifications.*'),
                        ])
                    >
                        <x-ui.icon name="bell" />
                        <span data-unread-badge @class(['absolute right-1 top-1 flex min-w-5 items-center justify-center rounded-full bg-danger px-1 text-[0.65rem] font-bold leading-5 text-white ring-2 ring-canvas tabular', 'hidden' => $unreadNotifications < 1]) aria-hidden="true">{{ $unreadNotifications > 99 ? '99+' : $unreadNotifications }}</span>
                        <span class="sr-only">{{ trans_choice('Notifications (:count unread)|Notifications (:count unread)', $unreadNotifications) }}</span>
                    </a>
                    <div x-show="open" x-cloak x-transition.origin.top.right
                        class="absolute right-0 z-30 mt-1.5 w-[min(22rem,calc(100vw-2rem))] rounded-2xl border border-line bg-white shadow-card">
                        <div class="flex items-center justify-between gap-3 border-b border-line px-4 py-3">
                            <span class="text-sm font-semibold text-ink">{{ __('Notifications') }}</span>
                            @if ($unreadNotifications > 0)
                                <form method="POST" action="{{ route('notifications.read-all') }}">
                                    @csrf
                                    <button type="submit" class="min-h-9 text-xs font-semibold text-brand-600 hover:text-ink">{{ __('Mark all as read') }}</button>
                                </form>
                            @endif
                        </div>
                        <ul class="max-h-96 overflow-y-auto p-1.5">
                            @forelse ($latestNotifications as $notification)
                                @php $unread = $notification->read_at === null; @endphp
                                <li>
                                    <a href="{{ route('notifications.open', $notification->id) }}" class="flex gap-3 rounded-xl px-2.5 py-2.5 hover:bg-chip">
                                        <span @class(['mt-1.5 size-2 shrink-0 rounded-full', 'bg-brand-600' => $unread, 'bg-transparent' => ! $unread]) aria-hidden="true"></span>
                                        <span class="min-w-0 flex-1">
                                            <span @class(['block truncate text-sm text-ink', 'font-semibold' => $unread])>{{ $notification->data['title'] ?? __('Notification') }}</span>
                                            @if (filled($notification->data['body'] ?? null))
                                                <span class="block truncate text-xs text-muted">{{ Str::limit($notification->data['body'], 90) }}</span>
                                            @endif
                                            <span class="block text-[11px] text-placeholder">{{ $notification->created_at->diffForHumans() }}</span>
                                        </span>
                                        @if ($unread)<span class="sr-only">{{ __('Unread') }}</span>@endif
                                    </a>
                                </li>
                            @empty
                                <li class="flex flex-col items-center gap-2 px-4 py-8 text-center">
                                    <span class="grid size-10 place-items-center rounded-2xl bg-brand-50 text-brand-600"><x-ui.icon name="bell" size="size-5" /></span>
                                    <span class="text-sm text-muted">{{ __('You’re all caught up.') }}</span>
                                </li>
                            @endforelse
                        </ul>
                        <a href="{{ route('notifications.index') }}" class="block border-t border-line px-4 py-3 text-center text-sm font-semibold text-brand-600 hover:bg-chip">{{ __('See all notifications') }}</a>
                    </div>
                </div>

                <x-ui.dropdown>
                    <x-slot:trigger>
                        <button type="button" class="flex size-11 shrink-0 items-center justify-center rounded-full hover:bg-chip">
                            <x-ui.avatar :user="$user" />
                            <span class="sr-only">{{ __('Open account menu') }}</span>
                        </button>
                    </x-slot:trigger>

                    <div class="px-3 py-2">
                        <p class="truncate text-sm font-semibold text-ink">{{ $user->name }}</p>
                        <p class="truncate text-xs text-muted">{{ \App\Support\PhoneNumber::format($user->phone) }}</p>
                    </div>
                    <x-ui.dropdown-item :href="route('account.show')" icon="shield-check">{{ __('Account & security') }}</x-ui.dropdown-item>
                    <x-ui.dropdown-item :href="route('notifications.index')" icon="bell">{{ __('Notification settings') }}</x-ui.dropdown-item>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <x-ui.dropdown-item icon="log-out">{{ __('Sign out') }}</x-ui.dropdown-item>
                    </form>
                </x-ui.dropdown>
            </div>
        </header>

        <main id="main" data-nav-region tabindex="-1" class="mx-auto w-full min-w-0 max-w-[1280px] flex-1 px-4 pb-28 pt-6 outline-none sm:px-6 lg:px-8 lg:pb-12">
            {{ $slot }}
        </main>
    </div>

    {{-- Phone bottom bar --}}
    <div id="app-phone-nav" data-nav-region>
    @if ($navItems->count() > 1)
        <nav class="fixed inset-x-0 bottom-0 z-30 border-t border-line bg-white/95 pb-safe backdrop-blur lg:hidden" aria-label="{{ __('Main') }}">
            <ul class="mx-auto flex max-w-md items-stretch justify-around px-1 pt-1">
                @foreach ($bottom as $item)
                    @php $active = request()->routeIs(...$item->patterns()); @endphp
                    <li class="flex min-w-0 flex-1">
                        <a
                            href="{{ route($item->route) }}"
                            @class([
                                'flex min-h-14 w-full min-w-0 flex-col items-center justify-center gap-1 rounded-xl px-1 text-[0.7rem] font-semibold',
                                'text-brand-700' => $active,
                                'text-muted' => ! $active,
                            ])
                            @if ($active) aria-current="page" @endif
                        >
                            <span @class(['flex h-7 w-12 items-center justify-center rounded-full', 'bg-brand-50' => $active])>
                                <x-ui.icon :name="$item->icon" size="size-[22px]" />
                            </span>
                            <span class="line-clamp-2 max-w-full text-center text-[0.65rem] leading-[1.15]">{{ __($item->label) }}</span>
                        </a>
                    </li>
                @endforeach

                @if ($hasOverflow)
                    <li class="flex min-w-0 flex-1">
                        <button type="button" x-on:click="menu = true" class="flex min-h-14 w-full flex-col items-center justify-center gap-1 rounded-xl px-1 text-[0.7rem] font-semibold text-muted" x-bind:aria-expanded="menu.toString()">
                            <span class="flex h-7 w-12 items-center justify-center rounded-full"><x-ui.icon name="layout-grid" size="size-[22px]" /></span>
                            {{ __('More') }}
                        </button>
                    </li>
                @endif
            </ul>
        </nav>

        @if ($hasOverflow)
            <div x-show="menu" x-cloak class="fixed inset-0 z-40 lg:hidden" role="dialog" aria-modal="true" aria-label="{{ __('All screens') }}" x-on:keydown.escape.window="menu = false">
                <div x-show="menu" x-transition.opacity.duration.200ms class="absolute inset-0 bg-ink/40" x-on:click="menu = false"></div>
                <div
                    x-show="menu"
                    x-trap.noscroll="menu"
                    x-transition:enter="transition duration-200 ease-snappy"
                    x-transition:enter-start="translate-y-full"
                    x-transition:enter-end="translate-y-0"
                    x-transition:leave="transition duration-150 ease-in"
                    x-transition:leave-start="translate-y-0"
                    x-transition:leave-end="translate-y-full"
                    class="absolute inset-x-0 bottom-0 max-h-[85vh] overflow-y-auto rounded-t-3xl border-t border-line bg-white px-4 pb-safe pt-3 shadow-panel"
                >
                    <div class="mx-auto mb-2 h-1 w-10 rounded-full bg-line" aria-hidden="true"></div>
                    <div class="flex items-center justify-between">
                        <p class="text-base font-semibold text-ink">{{ __('All screens') }}</p>
                        <button type="button" class="-mr-2 flex size-11 items-center justify-center rounded-xl text-muted hover:bg-chip hover:text-ink" x-on:click="menu = false">
                            <x-ui.icon name="x" />
                            <span class="sr-only">{{ __('Close') }}</span>
                        </button>
                    </div>
                    @foreach ($sections as $section)
                        @if ($section['label'])
                            <p class="kicker pb-2 pt-4 !text-[0.7rem] !text-muted">{{ __($section['label']) }}</p>
                        @endif
                        <div class="grid grid-cols-3 gap-2 {{ $section['label'] ? '' : 'pt-3' }}">
                            @foreach ($section['items'] as $item)
                                @php $active = request()->routeIs(...$item->patterns()); @endphp
                                <a href="{{ route($item->route) }}" @class([
                                    'flex min-h-20 flex-col items-center justify-center gap-1.5 rounded-2xl border p-2 text-center text-xs font-semibold',
                                    'border-brand-200 bg-brand-50 text-brand-700' => $active,
                                    'border-line bg-white text-ink hover:bg-chip' => ! $active,
                                ])>
                                    <x-ui.icon :name="$item->icon" class="text-brand-600" />
                                    {{ __($item->label) }}
                                </a>
                            @endforeach
                        </div>
                    @endforeach
                    <div class="h-4"></div>
                </div>
            </div>
        @endif
    @endif
    </div>

    <x-ui.toaster />
    <x-ui.confirm-dialog />
</body>
</html>
