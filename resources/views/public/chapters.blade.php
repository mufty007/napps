@php
    use App\Support\ChapterDirectory;

    $zones = ChapterDirectory::zoneLabels();
    $zoneCounts = collect($states)->countBy(fn (array $state) => $state['zone'] ?? '');
    $chapterTotal = collect($states)->sum(fn (array $state) => count($state['chapters']));
    $schoolTotal = (int) collect($states)->sum('schools');

    // Headline figures; member schools only once the register has some.
    $figures = array_values(array_filter([
        [count($states) ?: (int) config('napps.figures.chapters'), __('States and the FCT')],
        $chapterTotal > 0 ? [$chapterTotal, __('Local chapters')] : null,
        $schoolTotal > 0 ? [$schoolTotal, __('Member schools')] : null,
    ]));

    // What the filters need, in the same order as the list below.
    $filterData = collect($states)->map(fn (array $state) => [
        'zone' => $state['zone'],
        'search' => mb_strtolower($state['name'].' '.$state['code'].' '.implode(' ', $state['chapters'])),
    ])->values()->all();
@endphp
<x-layouts.public :title="__('State chapters')" :description="__('NAPPS has a chapter in every state of Nigeria and the FCT. Find yours, with its events and job openings.')">
    {{-- Header: title left, live figures right (MasterClass-style numerals on a rule). --}}
    <section class="border-b border-line bg-white">
        <div class="mx-auto grid max-w-7xl gap-10 px-4 pt-10 pb-10 sm:px-6 sm:pt-14 sm:pb-12 lg:grid-cols-[minmax(0,1.15fr)_minmax(0,0.85fr)] lg:items-end lg:gap-16">
            <div data-enter>
                <p class="kicker flex items-center gap-2.5"><span class="h-[3px] w-6 rounded-full bg-accent-500" aria-hidden="true"></span>{{ __('State chapters') }}</p>
                <h1 class="mt-3 text-[clamp(2.25rem,5vw,3.75rem)] leading-[1.02] font-bold tracking-[-0.035em] text-ink text-balance">{{ __('Explore NAPPS state chapters') }}</h1>
                <p class="mt-4 max-w-xl text-lg leading-relaxed text-muted">{{ __('Schools join NAPPS through the chapter that covers their LGA, in all 36 states and the FCT. Find yours, then see its events and job openings.') }}</p>
            </div>
            <dl @class(['grid border-t-2 border-ink', 'grid-cols-3' => count($figures) === 3, 'grid-cols-2' => count($figures) === 2, 'grid-cols-1' => count($figures) === 1])>
                @foreach ($figures as [$value, $label])
                    <div @class(['flex flex-col pt-4', 'border-l border-line pl-4 sm:pl-6' => ! $loop->first])>
                        <dt class="order-2 mt-1.5 text-xs font-medium text-muted sm:text-sm">{{ $label }}</dt>
                        <dd class="order-1 text-3xl leading-none font-bold tracking-[-0.04em] text-ink tabular sm:text-5xl" x-count-up="{{ $value }}">{{ number_format($value) }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    </section>

    @if ($states === [])
        <section class="mx-auto max-w-7xl px-4 py-12 sm:px-6">
            <div class="rounded-3xl border border-dashed border-line bg-white">
                <x-ui.empty-state icon="map-pinned" :title="__('No chapters yet')" :description="__('State chapters will be listed here once the secretariat sets them up.')" />
            </div>
        </section>
    @else
        <div x-data="chaptersBrowse(@js(['states' => $filterData]))">
            {{-- Filters: geopolitical zones as tabs (Slack "Explore by region"), search and the view switch. --}}
            <div class="border-b border-line bg-canvas lg:sticky lg:top-[4.25rem] lg:z-20">
                <div class="mx-auto flex max-w-7xl flex-col gap-3 px-4 py-3 sm:px-6">
                    <div class="-mx-4 flex gap-1.5 overflow-x-auto px-4 scrollbar-none sm:mx-0 sm:flex-wrap sm:px-0" role="group" aria-label="{{ __('Geopolitical zone') }}">
                        @foreach (['all' => __('All zones')] + $zones as $key => $label)
                            <button type="button"
                                class="inline-flex min-h-11 shrink-0 items-center gap-2 rounded-full border px-4 text-sm font-semibold whitespace-nowrap transition-colors"
                                x-on:click="setZone(@js($key))"
                                x-bind:class="zone === @js($key) ? 'border-ink bg-ink text-white' : 'border-line bg-white text-ink hover:border-ink-300'"
                                x-bind:aria-pressed="(zone === @js($key)).toString()">
                                {{ $label }}
                                <span class="text-xs tabular opacity-70">{{ $key === 'all' ? count($states) : ($zoneCounts[$key] ?? 0) }}</span>
                            </button>
                        @endforeach
                    </div>
                    <div class="flex items-center gap-2">
                        <p class="sr-only text-sm font-medium text-muted sm:not-sr-only" aria-live="polite">
                            <span x-text="shown === 0 ? @js(__('No states')) : (shown === 1 ? @js(__('1 state')) : shown + ' ' + @js(__('states')))">{{ trans_choice(':count state|:count states', count($states)) }}</span>
                            <template x-if="filtering">
                                <span> · <button type="button" class="min-h-11 font-semibold text-brand-700 hover:text-ink" x-on:click="clear()">{{ __('Clear filters') }}</button></span>
                            </template>
                        </p>
                        <div class="relative flex-1 sm:ml-auto sm:w-72 sm:flex-none">
                            <label for="chapters-q" class="sr-only">{{ __('Find a state or chapter') }}</label>
                            <x-ui.icon name="search" size="size-4" class="pointer-events-none absolute top-1/2 left-3.5 -translate-y-1/2 text-placeholder" />
                            <input id="chapters-q" type="search" x-model="q" placeholder="{{ __('Find a state or chapter') }}" autocomplete="off"
                                class="block min-h-11 w-full rounded-xl border border-line bg-white py-2.5 pr-3 pl-10 text-sm text-ink focus:border-brand-600 focus:ring-2 focus:ring-brand-100 focus:outline-none">
                        </div>
                        <x-public.view-toggle />
                    </div>
                </div>
            </div>

            <section class="mx-auto max-w-7xl px-4 pt-4 pb-12 sm:px-6 sm:pt-6" aria-label="{{ __('State chapters') }}">
                {{-- List view: hairline rows (Cloudflare "Where we work"). Rendered here so #state-kn links work. --}}
                <ul class="grid gap-x-10 sm:grid-cols-2 xl:grid-cols-3" x-show="view === 'grid'">
                    @foreach ($states as $i => $state)
                        @php
                            $count = count($state['chapters']);
                            $shownChapters = array_slice($state['chapters'], 0, 3);
                        @endphp
                        <li id="state-{{ strtolower($state['code']) }}" class="group scroll-mt-40 border-t border-line py-6" x-show="match({{ $i }})">
                            <div class="flex items-start gap-4">
                                <span class="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-brand-50 text-sm font-bold text-brand-700 transition-colors group-target:bg-accent-400 group-target:text-ink">{{ $state['code'] }}</span>
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-baseline justify-between gap-x-3 gap-y-0.5">
                                        <h2 class="text-lg font-semibold text-ink">{{ $state['name'] }}</h2>
                                        @if ($state['zone'])
                                            <p class="text-xs font-semibold tracking-wider text-muted uppercase">{{ $zones[$state['zone']] }}</p>
                                        @endif
                                    </div>
                                    <p class="mt-1 text-sm text-muted">
                                        {{ $state['code'] === 'FC' ? __('FCT chapter') : __('State chapter') }}
                                        · {{ trans_choice(':count local chapter|:count local chapters', $count) }}
                                        @if ($state['schools'] > 0)
                                            · {{ trans_choice(':count member school|:count member schools', $state['schools']) }}
                                        @endif
                                    </p>
                                    @if ($count > 0)
                                        <p class="mt-3 text-sm leading-relaxed text-ink">
                                            {{ implode(', ', $shownChapters) }}@if ($count > 3)<span class="text-muted"> {{ __('and :count more', ['count' => $count - 3]) }}</span>@endif
                                        </p>
                                    @endif
                                    <div class="mt-3 flex flex-wrap gap-x-5">
                                        <a href="{{ route('events.index', ['state' => $state['id']]) }}" class="inline-flex min-h-11 items-center gap-1.5 text-sm font-semibold text-brand-700 hover:text-ink">
                                            <x-ui.icon name="calendar-days" size="size-4" />{{ __('Events') }}
                                        </a>
                                        <a href="{{ route('jobs.index', ['state' => $state['id']]) }}" class="inline-flex min-h-11 items-center gap-1.5 text-sm font-semibold text-brand-700 hover:text-ink">
                                            <x-ui.icon name="briefcase" size="size-4" />{{ __('Jobs') }}
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>

                {{-- Table view --}}
                <div class="overflow-hidden rounded-2xl border border-line bg-white" x-show="view === 'table'" x-cloak>
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-left text-sm">
                            <thead class="border-b border-line bg-canvas text-[0.7rem] font-semibold tracking-wider text-muted uppercase">
                                <tr>
                                    <th scope="col" class="px-4 py-3 sm:px-5">{{ __('State') }}</th>
                                    <th scope="col" class="px-4 py-3 sm:px-5">{{ __('Zone') }}</th>
                                    <th scope="col" class="px-4 py-3 sm:px-5">{{ __('Local chapters') }}</th>
                                    <th scope="col" class="px-4 py-3 sm:px-5">{{ __('Member schools') }}</th>
                                    <th scope="col" class="px-4 py-3 sm:px-5"><span class="sr-only">{{ __('Links') }}</span></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                @foreach ($states as $i => $state)
                                    <tr class="hover:bg-canvas" x-show="match({{ $i }})">
                                        <td class="px-4 py-3 sm:px-5">
                                            <span class="flex items-center gap-3">
                                                <span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-[11px] font-bold text-brand-700">{{ $state['code'] }}</span>
                                                <span class="font-semibold whitespace-nowrap text-ink">{{ $state['name'] }}</span>
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap text-muted sm:px-5">{{ $state['zone'] ? $zones[$state['zone']] : '' }}</td>
                                        <td class="px-4 py-3 text-muted tabular sm:px-5">{{ count($state['chapters']) }}</td>
                                        <td class="px-4 py-3 text-muted tabular sm:px-5">{{ number_format($state['schools']) }}</td>
                                        <td class="px-4 py-3 sm:px-5">
                                            <span class="flex gap-4 whitespace-nowrap">
                                                <a href="{{ route('events.index', ['state' => $state['id']]) }}" class="inline-flex min-h-11 items-center font-semibold text-brand-700 hover:text-ink">{{ __('Events') }}</a>
                                                <a href="{{ route('jobs.index', ['state' => $state['id']]) }}" class="inline-flex min-h-11 items-center font-semibold text-brand-700 hover:text-ink">{{ __('Jobs') }}</a>
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="mt-6 rounded-3xl border border-dashed border-line bg-white p-8 text-center" x-show="shown === 0" x-cloak role="status">
                    <p class="font-semibold text-ink">{{ __('No state matches that search.') }}</p>
                    <p class="mt-1 text-sm text-muted">{{ __('Try the state name, its two-letter code or a chapter name.') }}</p>
                    <button type="button" class="mt-3 inline-flex min-h-11 items-center text-sm font-semibold text-brand-700 hover:text-ink" x-on:click="clear()">{{ __('Clear filters') }}</button>
                </div>
            </section>
        </div>
    @endif

    {{-- Join through your chapter --}}
    <section class="mx-auto max-w-7xl px-4 sm:px-6">
        <div class="grid gap-8 rounded-[2rem] bg-brand-700 p-6 text-white sm:p-10 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-center lg:p-12">
            <div>
                <h2 class="text-2xl font-bold tracking-tight text-balance sm:text-3xl">{{ __('Ready to join through your chapter?') }}</h2>
                <p class="mt-2 max-w-2xl text-white/85 sm:text-lg">{{ __('Create your account, pick your state and chapter, and your chapter executive verifies your school online.') }}</p>
            </div>
            <div class="flex flex-col gap-3 sm:flex-row">
                <x-ui.button :href="route('join')" variant="inverse" size="lg" icon-right="arrow-right">{{ __('Join NAPPS') }}</x-ui.button>
                <x-ui.button :href="route('contact')" variant="inverse-outline" size="lg">{{ __('Contact the secretariat') }}</x-ui.button>
            </div>
        </div>
    </section>
</x-layouts.public>
