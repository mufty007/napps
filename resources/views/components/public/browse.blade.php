@props([
    'title',
    'kicker' => null,
    'description' => null,
    'count' => null,
    'storageKey' => 'browse',
    'empty' => false,
    'alpine' => null,
])
{{--
    Mobbin-style public directory: compact header, sticky filter sidebar,
    toolbar with result count + grid/table toggle, then the listing.
    Slots: sidebar, toolbar (optional extras), grid, table, after (pagination/CTAs).
    Pass `alpine` to replace the default browseLayout() expression (e.g. chaptersBrowse).
--}}
@php
    $countText = is_string($count) ? $count : null;
    $alpineExpr = $alpine ?: 'browseLayout('.Illuminate\Support\Js::from($storageKey).')';
@endphp

<section class="border-b border-line bg-white">
    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 sm:py-10">
        <div data-enter class="max-w-3xl">
            @if ($kicker)
                <p class="kicker flex items-center gap-2.5"><span class="h-[3px] w-6 rounded-full bg-accent-500" aria-hidden="true"></span>{{ $kicker }}</p>
            @endif
            <h1 class="mt-2 text-[clamp(1.875rem,4vw,2.75rem)] font-bold leading-[1.08] tracking-[-0.03em] text-ink text-balance">{{ $title }}</h1>
            @if ($description)
                <p class="mt-3 max-w-2xl text-base leading-relaxed text-muted sm:text-lg">{{ $description }}</p>
            @endif
        </div>
    </div>
</section>

<section
    {{ $attributes->class('mx-auto max-w-7xl px-4 py-6 sm:px-6 sm:py-8') }}
    x-data="{!! $alpineExpr !!}"
    @keydown.escape.window="filtersOpen = false"
>
    <div class="mb-4 flex items-center justify-between gap-3 lg:hidden">
        <button
            type="button"
            class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-line bg-white px-4 text-sm font-semibold text-ink hover:bg-chip"
            x-on:click="filtersOpen = true"
        >
            <x-ui.icon name="sliders-horizontal" size="size-4" />{{ __('Filters') }}
        </button>
        @unless ($empty)
            <x-public.view-toggle />
        @endunless
    </div>

    <div class="lg:grid lg:grid-cols-[17.5rem_minmax(0,1fr)] lg:items-start lg:gap-8 xl:grid-cols-[18.5rem_minmax(0,1fr)] xl:gap-10">
        {{-- Mobile filter drawer --}}
        <div
            class="fixed inset-0 z-40 lg:hidden"
            x-show="filtersOpen"
            x-cloak
            x-transition.opacity.duration.150ms
        >
            <div class="absolute inset-0 bg-ink/40" x-on:click="filtersOpen = false" aria-hidden="true"></div>
            <aside
                class="absolute inset-y-0 left-0 flex w-[min(100%,20rem)] flex-col bg-white shadow-panel"
                role="dialog"
                aria-modal="true"
                aria-label="{{ __('Filters') }}"
                x-on:click.outside="filtersOpen = false"
                x-show="filtersOpen"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="-translate-x-full"
                x-transition:enter-end="translate-x-0"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="translate-x-0"
                x-transition:leave-end="-translate-x-full"
            >
                <div class="flex h-14 shrink-0 items-center justify-between border-b border-line px-4">
                    <p class="text-sm font-semibold text-ink">{{ __('Filters') }}</p>
                    <button type="button" class="inline-flex size-11 items-center justify-center rounded-xl text-muted hover:bg-chip hover:text-ink" x-on:click="filtersOpen = false">
                        <span class="sr-only">{{ __('Close') }}</span>
                        <x-ui.icon name="x" size="size-5" />
                    </button>
                </div>
                <div class="min-h-0 flex-1 overflow-y-auto p-4">
                    {{ $sidebar }}
                </div>
            </aside>
        </div>

        {{-- Desktop sticky sidebar --}}
        <aside class="hidden lg:block">
            <div class="sticky top-24 max-h-[calc(100vh-7rem)] space-y-6 overflow-y-auto overscroll-contain pr-1">
                <div class="rounded-2xl border border-line bg-white p-5">
                    <p class="text-xs font-semibold tracking-kicker text-muted uppercase">{{ __('Refine') }}</p>
                    <div class="mt-4 space-y-5">
                        {{ $sidebar }}
                    </div>
                </div>
            </div>
        </aside>

        <div class="min-w-0">
            @unless ($empty)
                <div class="mb-5 flex flex-wrap items-center justify-between gap-3 border-b border-line pb-4">
                    <div class="min-w-0">
                        @if ($countText)
                            <p class="text-sm font-medium text-muted" aria-live="polite">{{ $countText }}</p>
                        @elseif ($count !== null)
                            <p class="text-sm font-medium text-muted" aria-live="polite">{{ $count }}</p>
                        @endif
                        @isset($toolbar)
                            <div class="mt-2">{{ $toolbar }}</div>
                        @endisset
                    </div>
                    <div class="hidden lg:block">
                        <x-public.view-toggle />
                    </div>
                </div>
            @endunless

            {{-- Grid visible before Alpine boots; table stays cloaked until selected. --}}
            <div x-show="view === 'grid'">
                {{ $grid }}
            </div>
            <div x-show="view === 'table'" x-cloak>
                {{ $table }}
            </div>

            @isset($after)
                <div class="mt-8">{{ $after }}</div>
            @endisset
        </div>
    </div>
</section>
