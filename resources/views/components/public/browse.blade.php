@props([
    'title',
    'kicker' => null,
    'description' => null,
    'figures' => [],
    'count' => null,
    'chips' => [],
    'clearUrl' => null,
    'storageKey' => 'browse',
    'empty' => false,
    'views' => true,
    'alpine' => null,
])
{{--
    Public directory page (news, events, jobs, chapters).

    Header: kicker, title and lead, with headline figures on a rule (the
    chapters / about pattern). Body: a filter column that stays put while the
    results scroll (Tripadvisor / Dovetail), a toolbar with the result count,
    active-filter chips (Dollar Shave Club) and the grid/table switch, then
    the results and the pager. On phones the same filter column slides in as
    a drawer, so every field is rendered once.

    Props: figures = [[int $value, string $label], ...] (zeros are dropped);
    chips = [['label' => ..., 'href' => url without that filter], ...].
    Slots: sidebar, toolbar (extra controls), lead (above the results, grid
    view only), grid, table, after (pager and calls to action).
--}}
@php
    $figures = array_values(array_filter($figures, fn (array $figure) => (int) $figure[0] > 0));
    $alpineExpr = $alpine ?: 'browseLayout('.Illuminate\Support\Js::from($storageKey).')';
    $filterCount = count($chips);
@endphp

<section class="border-b border-line bg-white">
    <div @class([
        'mx-auto grid max-w-7xl gap-8 px-4 pt-10 pb-9 sm:px-6 sm:pt-14 sm:pb-12',
        'lg:grid-cols-[minmax(0,1.15fr)_minmax(0,0.85fr)] lg:items-end lg:gap-16' => $figures !== [],
    ])>
        <div data-enter class="max-w-3xl">
            @if ($kicker)
                <p class="kicker flex items-center gap-2.5"><span class="h-[3px] w-6 rounded-full bg-accent-500" aria-hidden="true"></span>{{ $kicker }}</p>
            @endif
            <h1 class="mt-3 text-[clamp(2.25rem,5vw,3.75rem)] leading-[1.02] font-bold tracking-[-0.035em] text-ink text-balance">{{ $title }}</h1>
            @if ($description)
                <p class="mt-4 max-w-xl text-lg leading-relaxed text-muted">{{ $description }}</p>
            @endif
        </div>
        @if ($figures !== [])
            <dl @class(['grid border-t-2 border-ink', 'grid-cols-3' => count($figures) === 3, 'grid-cols-2' => count($figures) === 2, 'grid-cols-1' => count($figures) === 1])>
                @foreach ($figures as [$value, $label])
                    <div @class(['flex flex-col pt-4', 'border-l border-line pl-4 sm:pl-6' => ! $loop->first])>
                        <dt class="order-2 mt-1.5 text-xs font-medium text-muted sm:text-sm">{{ $label }}</dt>
                        <dd class="order-1 text-3xl leading-none font-bold tracking-[-0.04em] text-ink tabular sm:text-5xl" x-count-up="{{ (int) $value }}">{{ number_format((int) $value) }}</dd>
                    </div>
                @endforeach
            </dl>
        @endif
    </div>
</section>

<section
    {{ $attributes->class('mx-auto max-w-7xl px-4 pt-6 pb-16 sm:px-6 sm:pt-8 sm:pb-20') }}
    x-data="{!! $alpineExpr !!}"
    x-on:keydown.escape.window="filtersOpen = false"
>
    <div class="lg:grid lg:grid-cols-[15.5rem_minmax(0,1fr)] lg:gap-10 xl:grid-cols-[16.5rem_minmax(0,1fr)] xl:gap-14">
        {{-- Phone backdrop for the filter drawer --}}
        <div class="fixed inset-0 z-40 bg-ink/40 lg:hidden" x-show="filtersOpen" x-cloak x-transition.opacity.duration.200ms x-on:click="filtersOpen = false" aria-hidden="true"></div>

        {{-- Filters: a sticky column from lg up, a drawer below it. --}}
        <aside
            id="{{ $storageKey }}-filters"
            aria-label="{{ __('Filters') }}"
            class="max-lg:invisible max-lg:-translate-x-full max-lg:fixed max-lg:inset-y-0 max-lg:left-0 max-lg:z-50 max-lg:flex max-lg:w-[min(100%,21rem)] max-lg:flex-col max-lg:bg-white max-lg:shadow-panel max-lg:transition-[translate,visibility] max-lg:duration-200 motion-reduce:transition-none lg:sticky lg:top-[5.75rem] lg:max-h-[calc(100dvh-7.25rem)] lg:self-start lg:overflow-y-auto lg:overscroll-contain lg:pr-1 lg:scrollbar-none"
            x-bind:class="{ 'max-lg:invisible max-lg:-translate-x-full': ! filtersOpen }"
            x-trap.noscroll="filtersOpen && window.innerWidth < 1024"
        >
            <div class="flex h-16 shrink-0 items-center justify-between border-b border-line px-4 lg:hidden">
                <p class="text-base font-semibold text-ink">{{ __('Filters') }}</p>
                <button type="button" class="inline-flex size-11 items-center justify-center rounded-xl text-muted hover:bg-chip hover:text-ink" x-on:click="filtersOpen = false">
                    <span class="sr-only">{{ __('Close filters') }}</span>
                    <x-ui.icon name="x" size="size-5" />
                </button>
            </div>

            <div class="min-h-0 flex-1 max-lg:overflow-y-auto max-lg:px-4 max-lg:py-5">
                <div class="mb-1 hidden items-center justify-between gap-3 lg:flex">
                    <p class="text-sm font-semibold text-ink">{{ __('Filters') }}</p>
                    @if ($clearUrl && $filterCount > 0)
                        <a href="{{ $clearUrl }}" class="inline-flex min-h-11 items-center text-sm font-semibold text-brand-700 hover:text-ink">{{ __('Clear all') }}</a>
                    @endif
                </div>
                <div class="divide-y divide-line">
                    {{ $sidebar }}
                </div>
            </div>

            <div class="flex shrink-0 gap-3 border-t border-line p-4 lg:hidden">
                @if ($clearUrl && $filterCount > 0)
                    <x-ui.button :href="$clearUrl" variant="secondary" class="flex-1">{{ __('Clear all') }}</x-ui.button>
                @endif
                <x-ui.button type="button" class="flex-1" x-on:click="filtersOpen = false">{{ __('Show results') }}</x-ui.button>
            </div>
        </aside>

        <div class="min-w-0">
            {{-- Toolbar: count, extra controls, view switch; filters button on phones --}}
            <div class="flex flex-wrap items-center gap-x-3 gap-y-3 border-b border-line pb-4">
                <button
                    type="button"
                    class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-line bg-white px-4 text-sm font-semibold text-ink hover:bg-chip lg:hidden"
                    x-on:click="filtersOpen = true"
                    aria-controls="{{ $storageKey }}-filters"
                    x-bind:aria-expanded="filtersOpen.toString()"
                >
                    <x-ui.icon name="sliders-horizontal" size="size-4" />{{ __('Filters') }}
                    @if ($filterCount > 0)
                        <span class="inline-flex size-5 items-center justify-center rounded-full bg-brand-700 text-[11px] font-bold text-white tabular">{{ $filterCount }}</span>
                    @endif
                </button>

                @if ($count !== null)
                    <p class="text-sm font-semibold text-ink max-sm:order-last max-sm:w-full" aria-live="polite">{{ $count }}</p>
                @endif

                <div class="ml-auto flex flex-wrap items-center gap-2">
                    {{ $toolbar ?? '' }}
                    @if ($views && ! $empty)
                        <x-public.view-toggle />
                    @endif
                </div>
            </div>

            @if ($chips !== [])
                <ul class="mt-4 flex flex-wrap items-center gap-2" aria-label="{{ __('Active filters') }}">
                    @foreach ($chips as $chip)
                        <li>
                            <a href="{{ $chip['href'] }}" class="inline-flex min-h-9 items-center gap-1.5 rounded-full border border-brand-200 bg-brand-50 py-1 pr-2.5 pl-3.5 text-sm font-medium text-brand-800 transition-colors hover:border-brand-600">
                                {{ $chip['label'] }}
                                <x-ui.icon name="x" size="size-3.5" />
                                <span class="sr-only">{{ __('Remove filter') }}</span>
                            </a>
                        </li>
                    @endforeach
                    @if ($clearUrl && count($chips) > 1)
                        <li><a href="{{ $clearUrl }}" class="inline-flex min-h-9 items-center px-2 text-sm font-semibold text-muted underline underline-offset-4 hover:text-ink">{{ __('Clear all') }}</a></li>
                    @endif
                </ul>
            @endif

            <div class="mt-6">
                @isset($lead)
                    <div @if ($views) x-show="view === 'grid'" @endif>{{ $lead }}</div>
                @endisset

                {{-- Grid shows before Alpine boots; the table stays cloaked until chosen. --}}
                <div @if ($views) x-show="view === 'grid'" @endif>
                    {{ $grid }}
                </div>
                @if ($views && isset($table))
                    <div x-show="view === 'table'" x-cloak>
                        {{ $table }}
                    </div>
                @endif
            </div>

            @isset($after)
                <div class="mt-10">{{ $after }}</div>
            @endisset
        </div>
    </div>
</section>
