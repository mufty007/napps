@php
    $zones = [
        'all' => __('All zones'),
        'north' => __('North'),
        'south' => __('South'),
        'east' => __('East'),
        'west' => __('West'),
    ];
    $zoneCodes = [
        'north' => ['KN', 'KD', 'KT', 'SO', 'ZA', 'JI', 'KB', 'KE', 'KW', 'NG', 'FC', 'PL', 'BA', 'GO', 'YO', 'AD', 'TA', 'BO'],
        'south' => ['LA', 'OG', 'OY', 'OS', 'ON', 'EK', 'ED', 'DE', 'RI', 'BY', 'CR', 'AK', 'AB', 'IM', 'AN', 'EN'],
        'east' => ['AB', 'AN', 'EB', 'EN', 'IM'],
        'west' => ['LA', 'OG', 'OY', 'OS', 'ON', 'EK'],
    ];
@endphp
<x-layouts.public :title="__('State chapters')" :description="__('NAPPS has a chapter in every state of Nigeria and the FCT. Find yours, with its events and job openings.')">
    @php
        $chaptersAlpine = 'chaptersBrowse('.Illuminate\Support\Js::from(['states' => $states, 'zones' => $zoneCodes]).')';
    @endphp
    <x-public.browse
        :kicker="__('State chapters')"
        :title="__('Explore NAPPS state chapters')"
        :description="__('Building quality education together. Schools join NAPPS through the chapter that covers their LGA, in all 36 states and the FCT.')"
        storage-key="chapters"
        :alpine="$chaptersAlpine"
        :empty="false"
        x-effect="if (page > pages) page = pages"
    >
        <x-slot:toolbar>
            <p class="text-sm font-medium text-muted" aria-live="polite">
                <span x-text="filtered.length === 0 ? @js(__('No states')) : (filtered.length + ' ' + @js(__('states')))"></span>
                <template x-if="q.trim() !== '' || zone !== 'all'">
                    <span> · <button type="button" class="font-semibold text-brand-700 hover:text-ink" x-on:click="clear()">{{ __('Clear filters') }}</button></span>
                </template>
            </p>
        </x-slot:toolbar>

        <x-slot:sidebar>
            <div class="space-y-5">
                <div>
                    <label for="chapters-q" class="mb-1.5 block text-xs font-semibold tracking-wide text-muted uppercase">{{ __('Search') }}</label>
                    <div class="relative">
                        <x-ui.icon name="search" size="size-4" class="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-placeholder" />
                        <input id="chapters-q" type="search" x-model="q" placeholder="{{ __('Find a state') }}" class="field min-h-11 bg-canvas py-2.5 pl-9 text-sm" autocomplete="off">
                    </div>
                </div>

                <div>
                    <p class="mb-2 text-xs font-semibold tracking-wide text-muted uppercase">{{ __('Zone') }}</p>
                    <div class="space-y-1">
                        @foreach ($zones as $key => $label)
                            <button
                                type="button"
                                class="flex min-h-10 w-full items-center rounded-xl px-3 text-left text-sm font-medium transition-colors"
                                x-on:click="setZone(@js($key))"
                                x-bind:class="zone === @js($key) ? 'bg-ink text-white' : 'text-ink hover:bg-chip'"
                            >{{ $label }}</button>
                        @endforeach
                    </div>
                </div>
            </div>
        </x-slot:sidebar>

        <x-slot:grid>
            @if ($states === [])
                <div class="rounded-3xl border border-dashed border-line bg-white">
                    <x-ui.empty-state icon="map-pinned" :title="__('No chapters yet')" :description="__('State chapters will be listed here once the secretariat sets them up.')" />
                </div>
            @else
                <ul class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    <template x-for="state in pageItems" :key="state.code">
                        <li class="flex scroll-mt-28 flex-col rounded-3xl border border-line bg-white p-5 sm:p-6" x-bind:id="'state-' + state.code.toLowerCase()">
                            <div class="flex items-center gap-3">
                                <span class="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-brand-50 text-sm font-bold text-brand-700" x-text="state.code"></span>
                                <div class="min-w-0">
                                    <h2 class="truncate text-lg font-semibold text-ink" x-text="state.name"></h2>
                                    <p class="text-sm text-muted" x-text="state.code === 'FC' ? @js(__('FCT chapter')) : @js(__('State chapter'))"></p>
                                </div>
                            </div>
                            <dl class="mt-5 grid grid-cols-2 gap-2 text-sm">
                                <div class="rounded-2xl bg-canvas px-3 py-2.5">
                                    <dt class="text-xs text-muted">{{ __('Chapters') }}</dt>
                                    <dd class="font-semibold text-ink tabular" x-text="state.chapters.length"></dd>
                                </div>
                                <div class="rounded-2xl bg-canvas px-3 py-2.5">
                                    <dt class="text-xs text-muted">{{ __('Member schools') }}</dt>
                                    <dd class="font-semibold text-ink tabular" x-text="state.schools.toLocaleString()"></dd>
                                </div>
                            </dl>
                            <p class="mt-4 line-clamp-2 text-sm leading-relaxed text-muted" x-show="state.chapters.length" x-text="state.chapters.slice(0, 3).join(', ') + (state.chapters.length > 3 ? '…' : '')"></p>
                            <div class="mt-auto flex flex-wrap gap-2 pt-5">
                                <a x-bind:href="'{{ url('/events') }}?state=' + state.id" class="inline-flex min-h-11 items-center gap-1.5 rounded-xl border border-line px-3.5 text-sm font-semibold text-ink hover:bg-chip">
                                    <x-ui.icon name="calendar-days" size="size-4" class="text-brand-600" />{{ __('Events') }}
                                </a>
                                <a x-bind:href="'{{ url('/jobs') }}?state=' + state.id" class="inline-flex min-h-11 items-center gap-1.5 rounded-xl border border-line px-3.5 text-sm font-semibold text-ink hover:bg-chip">
                                    <x-ui.icon name="briefcase" size="size-4" class="text-brand-600" />{{ __('Jobs') }}
                                </a>
                            </div>
                        </li>
                    </template>
                </ul>
                <p class="mt-8 rounded-3xl border border-dashed border-line bg-white p-8 text-center text-muted" x-show="filtered.length === 0" x-cloak role="status">
                    {{ __('No state matches that search.') }}
                </p>
            @endif
        </x-slot:grid>

        <x-slot:table>
            @if ($states === [])
                <div class="rounded-3xl border border-dashed border-line bg-white">
                    <x-ui.empty-state icon="map-pinned" :title="__('No chapters yet')" :description="__('State chapters will be listed here once the secretariat sets them up.')" />
                </div>
            @else
                <div class="overflow-hidden rounded-2xl border border-line bg-white">
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-left text-sm">
                            <thead class="border-b border-line bg-canvas text-[0.7rem] font-semibold tracking-wider text-muted uppercase">
                                <tr>
                                    <th class="px-4 py-2.5 sm:px-5">{{ __('State') }}</th>
                                    <th class="px-4 py-2.5 sm:px-5">{{ __('Code') }}</th>
                                    <th class="px-4 py-2.5 sm:px-5">{{ __('Chapters') }}</th>
                                    <th class="px-4 py-2.5 sm:px-5">{{ __('Schools') }}</th>
                                    <th class="px-4 py-2.5 sm:px-5"><span class="sr-only">{{ __('Actions') }}</span></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                <template x-for="state in pageItems" :key="'row-' + state.code">
                                    <tr class="hover:bg-canvas">
                                        <td class="px-4 py-3 font-semibold text-ink sm:px-5" x-text="state.name"></td>
                                        <td class="px-4 py-3 text-muted sm:px-5" x-text="state.code"></td>
                                        <td class="px-4 py-3 tabular text-muted sm:px-5" x-text="state.chapters.length"></td>
                                        <td class="px-4 py-3 tabular text-muted sm:px-5" x-text="state.schools.toLocaleString()"></td>
                                        <td class="px-4 py-3 sm:px-5">
                                            <div class="flex flex-wrap gap-2">
                                                <a x-bind:href="'{{ url('/events') }}?state=' + state.id" class="text-sm font-semibold text-brand-700 hover:text-ink">{{ __('Events') }}</a>
                                                <a x-bind:href="'{{ url('/jobs') }}?state=' + state.id" class="text-sm font-semibold text-brand-700 hover:text-ink">{{ __('Jobs') }}</a>
                                            </div>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>
                <p class="mt-8 rounded-3xl border border-dashed border-line bg-white p-8 text-center text-muted" x-show="filtered.length === 0" x-cloak role="status">
                    {{ __('No state matches that search.') }}
                </p>
            @endif
        </x-slot:table>

        <x-slot:after>
            <div class="mb-10 flex flex-wrap items-center justify-center gap-2" x-show="pages > 1" x-cloak>
                <button type="button" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-line bg-white px-4 text-sm font-semibold text-ink hover:bg-chip disabled:opacity-40" x-on:click="page = Math.max(1, page - 1)" x-bind:disabled="page <= 1">{{ __('Prev') }}</button>
                <p class="px-3 text-sm font-medium text-muted"><span x-text="page"></span> / <span x-text="pages"></span></p>
                <button type="button" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-line bg-white px-4 text-sm font-semibold text-ink hover:bg-chip disabled:opacity-40" x-on:click="page = Math.min(pages, page + 1)" x-bind:disabled="page >= pages">{{ __('Next') }}</button>
            </div>

            <div class="grid gap-4 rounded-3xl border border-line bg-white p-6 sm:p-8 md:grid-cols-[minmax(0,1fr)_auto] md:items-center">
                <div>
                    <h2 class="text-xl font-semibold text-ink">{{ __('Ready to join through your chapter?') }}</h2>
                    <p class="mt-1 text-muted">{{ __('Create your account, pick your state and chapter, and your chapter executive verifies your school online.') }}</p>
                </div>
                <div class="flex flex-wrap gap-3">
                    <x-ui.button :href="route('join')" variant="brand" icon-right="arrow-right">{{ __('Join NAPPS') }}</x-ui.button>
                    <x-ui.button :href="route('contact')" variant="secondary">{{ __('Contact the secretariat') }}</x-ui.button>
                </div>
            </div>
        </x-slot:after>
    </x-public.browse>
</x-layouts.public>
