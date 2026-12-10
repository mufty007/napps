<x-layouts.public :title="__('State chapters')" :description="__('NAPPS has a chapter in every state of Nigeria and the FCT. Find yours, with its events and job openings.')">
    <div x-data="{ q: '', match(name) { return name.toLowerCase().includes(this.q.trim().toLowerCase()) } }">
        <x-public.page-hero
            :kicker="__('State chapters')"
            :title="__('Explore NAPPS state chapters')"
            :description="__('Building quality education together. Schools join NAPPS through the chapter that covers their LGA, in all 36 states and the FCT.')"
        >
            <x-slot:aside>
                <label class="relative block w-full sm:w-80">
                    <span class="sr-only">{{ __('Find a state') }}</span>
                    <x-ui.icon name="search" size="size-4" class="pointer-events-none absolute top-1/2 left-3.5 -translate-y-1/2 text-placeholder" />
                    <input type="search" x-model="q" placeholder="{{ __('Find a state') }}" class="field min-h-11 bg-white py-2.5 pl-10" autocomplete="off">
                </label>
            </x-slot:aside>
        </x-public.page-hero>

        <section class="mx-auto max-w-6xl px-4 py-10 sm:px-6 sm:py-14" aria-label="{{ __('Chapters by state') }}">
            @if ($states === [])
                <div class="rounded-3xl border border-dashed border-line bg-white">
                    <x-ui.empty-state icon="map-pinned" :title="__('No chapters yet')" :description="__('State chapters will be listed here once the secretariat sets them up.')" />
                </div>
            @else
                <ul class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($states as $state)
                        @php
                            $isFct = $state['code'] === 'FC';
                            $more = max(0, count($state['chapters']) - 3);
                        @endphp
                        <li id="state-{{ strtolower($state['code']) }}" x-show="match(@js($state['name']))" class="flex scroll-mt-28 flex-col rounded-3xl border border-line bg-white p-5 target:border-brand-300 target:ring-2 target:ring-brand-100 sm:p-6">
                            <div class="flex items-center gap-3">
                                <span class="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-brand-50 text-sm font-bold text-brand-700">{{ $state['code'] }}</span>
                                <div class="min-w-0">
                                    <h2 class="truncate text-lg font-semibold text-ink">{{ $state['name'] }}</h2>
                                    <p class="text-sm text-muted">{{ $isFct ? __('FCT chapter') : __('State chapter') }}</p>
                                </div>
                            </div>

                            <dl class="mt-5 grid grid-cols-2 gap-2 text-sm">
                                <div class="rounded-2xl bg-canvas px-3 py-2.5">
                                    <dt class="text-xs text-muted">{{ __('Chapters') }}</dt>
                                    <dd class="font-semibold text-ink tabular">{{ count($state['chapters']) }}</dd>
                                </div>
                                <div class="rounded-2xl bg-canvas px-3 py-2.5">
                                    <dt class="text-xs text-muted">{{ __('Member schools here') }}</dt>
                                    <dd class="font-semibold text-ink tabular">{{ number_format($state['schools']) }}</dd>
                                </div>
                            </dl>

                            @if ($state['chapters'] !== [])
                                <p class="mt-4 text-sm leading-relaxed text-muted">
                                    {{ implode(', ', array_slice($state['chapters'], 0, 3)) }}@if ($more > 0) {{ trans_choice('and :count more|and :count more', $more) }}@endif
                                </p>
                            @endif

                            <div class="mt-auto flex flex-wrap gap-2 pt-5">
                                <a href="{{ route('events.index', ['state' => $state['id']]) }}" class="inline-flex min-h-11 items-center gap-1.5 rounded-xl border border-line px-3.5 text-sm font-semibold text-ink hover:bg-chip">
                                    <x-ui.icon name="calendar-days" size="size-4" class="text-brand-600" />{{ __('Events') }}
                                </a>
                                <a href="{{ route('jobs.index', ['state' => $state['id']]) }}" class="inline-flex min-h-11 items-center gap-1.5 rounded-xl border border-line px-3.5 text-sm font-semibold text-ink hover:bg-chip">
                                    <x-ui.icon name="briefcase" size="size-4" class="text-brand-600" />{{ __('Jobs') }}
                                </a>
                            </div>
                        </li>
                    @endforeach
                </ul>
                <p class="mt-8 rounded-3xl border border-dashed border-line bg-white p-8 text-center text-muted" x-show="q.trim() !== '' && ! @js(array_column($states, 'name')).some((name) => match(name))" x-cloak role="status">
                    {{ __('No state matches that name.') }}
                </p>
            @endif

            <div class="mt-12 grid gap-4 rounded-3xl border border-line bg-white p-6 sm:p-8 md:grid-cols-[minmax(0,1fr)_auto] md:items-center">
                <div>
                    <h2 class="text-xl font-semibold text-ink">{{ __('Ready to join through your chapter?') }}</h2>
                    <p class="mt-1 text-muted">{{ __('Create your account, pick your state and chapter, and your chapter executive verifies your school online.') }}</p>
                </div>
                <div class="flex flex-wrap gap-3">
                    <x-ui.button :href="route('join')" variant="brand" icon-right="arrow-right">{{ __('Join NAPPS') }}</x-ui.button>
                    <x-ui.button :href="route('contact')" variant="secondary">{{ __('Contact the secretariat') }}</x-ui.button>
                </div>
            </div>
        </section>
    </div>
</x-layouts.public>
