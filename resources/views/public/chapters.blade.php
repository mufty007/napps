@php
    $chapterTotal = collect($all)->sum(fn (array $state) => count($state['chapters']));
    $schoolTotal = (int) collect($all)->sum('schools');

    $current = array_filter($filters, fn ($value) => $value !== '');
    $link = fn (array $changes = []) => route('chapters', array_filter([...$current, ...$changes], fn ($value) => $value !== null && $value !== ''));

    $chips = array_values(array_filter([
        $filters['zone'] !== '' ? ['label' => $zones[$filters['zone']], 'href' => $link(['zone' => null])] : null,
        $filters['q'] !== '' ? ['label' => '“'.$filters['q'].'”', 'href' => $link(['q' => null])] : null,
    ]));

    $countLabel = $states->total() === 0 ? __('No states') : trans_choice(':count state|:count states', $states->total());
@endphp
<x-layouts.public :title="__('State chapters')" :description="__('NAPPS has a chapter in every state of Nigeria and the FCT. Find yours, with its events and job openings.')">
    <x-public.browse
        :kicker="__('State chapters')"
        :title="__('Explore NAPPS state chapters')"
        :description="__('Schools join NAPPS through the chapter that covers their LGA, in all 36 states and the FCT. Find yours, then see its events and job openings.')"
        :figures="[
            [count($all) ?: (int) config('napps.figures.chapters'), __('States and the FCT')],
            [$chapterTotal, __('Local chapters')],
            [$schoolTotal, __('Member schools')],
        ]"
        :count="$countLabel"
        :chips="$chips"
        :clear-url="route('chapters')"
        storage-key="chapters"
        alpine="chaptersBrowse()"
        :empty="$states->isEmpty()"
    >
        <x-slot:sidebar>
            <x-public.filter-group :title="__('Search')">
                <form method="GET" action="{{ route('chapters') }}" role="search">
                    @if ($filters['zone'] !== '') <input type="hidden" name="zone" value="{{ $filters['zone'] }}"> @endif
                    <label for="chapters-q" class="sr-only">{{ __('Find a state or chapter') }}</label>
                    <div class="relative">
                        <x-ui.icon name="search" size="size-4" class="pointer-events-none absolute top-1/2 left-3.5 -translate-y-1/2 text-placeholder" />
                        <input id="chapters-q" type="search" name="q" value="{{ $filters['q'] }}" placeholder="{{ __('State, code or chapter') }}" autocomplete="off"
                            class="block min-h-11 w-full rounded-xl border border-line bg-white py-2.5 pr-3 pl-10 text-sm text-ink focus:border-brand-600 focus:ring-2 focus:ring-brand-100 focus:outline-none">
                    </div>
                </form>
            </x-public.filter-group>

            <x-public.filter-group :title="__('Geopolitical zone')">
                <x-public.filter-option :href="$link(['zone' => null, 'page' => null])" :active="$filters['zone'] === ''" :count="$searchedCount">{{ __('All zones') }}</x-public.filter-option>
                @foreach ($zones as $key => $label)
                    <x-public.filter-option :href="$link(['zone' => $key, 'page' => null])" :active="$filters['zone'] === $key" :count="$zoneCounts[$key] ?? 0">{{ $label }}</x-public.filter-option>
                @endforeach
            </x-public.filter-group>

            <div class="py-5">
                <div class="rounded-2xl bg-brand-50 p-4">
                    <p class="text-sm font-semibold text-ink">{{ __('Not sure which chapter covers you?') }}</p>
                    <p class="mt-1 text-sm leading-relaxed text-muted">{{ __('The national secretariat can point you to the right chapter for your LGA.') }}</p>
                    <a href="{{ route('contact') }}" class="mt-2 inline-flex min-h-11 items-center gap-1 text-sm font-semibold text-brand-700 hover:text-ink">{{ __('Contact the secretariat') }}<x-ui.icon name="arrow-right" size="size-4" /></a>
                </div>
            </div>
        </x-slot:sidebar>

        <x-slot:grid>
            @if ($states->isEmpty())
                <div class="rounded-3xl border border-dashed border-line bg-white">
                    @if ($filtered)
                        <x-ui.empty-state icon="search-x" :title="__('No state matches')" :description="__('Try the state name, its two-letter code or a chapter name.')" />
                        <div class="-mt-4 pb-8 text-center"><x-ui.button :href="route('chapters')" variant="secondary">{{ __('Clear filters') }}</x-ui.button></div>
                    @else
                        <x-ui.empty-state icon="map-pinned" :title="__('No chapters yet')" :description="__('State chapters will be listed here once the secretariat sets them up.')" />
                    @endif
                </div>
            @else
                {{-- Hairline rows (Cloudflare "Where we work"); #state-kn links land here. --}}
                <ul class="grid gap-x-10 md:grid-cols-2">
                    @foreach ($states as $state)
                        @php
                            $count = count($state['chapters']);
                            $shownChapters = array_slice($state['chapters'], 0, 3);
                        @endphp
                        <li id="state-{{ strtolower($state['code']) }}" class="group scroll-mt-28 border-t border-line py-6" x-reveal="{{ ($loop->index % 2) * 40 }}">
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
                                    <div class="mt-2 flex flex-wrap gap-x-5">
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
            @endif
        </x-slot:grid>

        <x-slot:table>
            <x-ui.table>
                <x-slot:head>
                    <th>{{ __('State') }}</th>
                    <th class="hidden sm:table-cell">{{ __('Zone') }}</th>
                    <th>{{ __('Local chapters') }}</th>
                    <th class="hidden md:table-cell">{{ __('Member schools') }}</th>
                    <th><span class="sr-only">{{ __('Links') }}</span></th>
                </x-slot:head>
                @foreach ($states as $state)
                    <tr>
                        <td>
                            <span class="flex items-center gap-3">
                                <span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-[11px] font-bold text-brand-700">{{ $state['code'] }}</span>
                                <span class="font-semibold whitespace-nowrap text-ink">{{ $state['name'] }}</span>
                            </span>
                        </td>
                        <td class="hidden whitespace-nowrap text-muted sm:table-cell">{{ $state['zone'] ? $zones[$state['zone']] : '' }}</td>
                        <td class="text-muted tabular">{{ count($state['chapters']) }}</td>
                        <td class="hidden text-muted tabular md:table-cell">{{ number_format($state['schools']) }}</td>
                        <td>
                            <span class="flex gap-4 whitespace-nowrap">
                                <a href="{{ route('events.index', ['state' => $state['id']]) }}" class="inline-flex min-h-11 items-center font-semibold text-brand-700 hover:text-ink">{{ __('Events') }}</a>
                                <a href="{{ route('jobs.index', ['state' => $state['id']]) }}" class="inline-flex min-h-11 items-center font-semibold text-brand-700 hover:text-ink">{{ __('Jobs') }}</a>
                            </span>
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
        </x-slot:table>

        <x-slot:after>
            {{ $states->onEachSide(1)->links('public.partials.pager') }}
        </x-slot:after>
    </x-public.browse>

    {{-- Join through your chapter --}}
    <section class="mx-auto max-w-7xl px-4 pb-4 sm:px-6">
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
