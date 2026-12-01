@php
    use Modules\Announcements\Models\JobListing;

    $current = array_filter([
        'q' => $filters['q'] ?: null,
        'state' => $filters['state'],
        'category' => $filters['category'] ?: null,
        'type' => $filters['type'] ?: null,
        'sort' => $filters['sort'] === 'closing' ? 'closing' : null,
    ], fn ($value) => $value !== null && $value !== '');
    $link = fn (array $changes = []) => route('jobs.index', array_filter([...$current, ...$changes], fn ($value) => $value !== null && $value !== ''));

    $categories = ['' => ['label' => __('All roles'), 'href' => $link(['category' => null])]];
    foreach (JobListing::categoryLabels() as $key => $label) {
        $categories[$key] = ['label' => $label, 'href' => $link(['category' => $key])];
    }
@endphp
<x-layouts.public :title="__('Job board')" :description="__('Teaching, leadership and support roles at NAPPS member schools across Nigeria. Apply online in minutes.')">
    <section class="relative overflow-hidden border-b border-line bg-white">
        <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(rgb(0_136_64/0.07)_1px,transparent_1px)] bg-size-[18px_18px] [mask-image:linear-gradient(to_bottom,black,transparent)]" aria-hidden="true"></div>
        <div class="relative mx-auto max-w-6xl px-4 pt-10 pb-6 sm:px-6 sm:pt-14">
            <div data-enter class="max-w-2xl">
                <p class="kicker">{{ __('Careers in education') }}</p>
                <h1 class="mt-2 text-[34px] font-bold leading-[1.05] tracking-[-0.03em] text-ink text-balance sm:text-5xl">{{ __('Find your next school') }}</h1>
                <p class="mt-3 text-base text-muted sm:text-lg">{{ __('Teaching, leadership and support roles at NAPPS member schools. Apply online in minutes, no account needed.') }}</p>
            </div>

            <form method="GET" action="{{ route('jobs.index') }}" data-auto-submit role="search"
                class="mt-8 grid gap-2 rounded-3xl border border-line bg-white p-2 shadow-card sm:grid-cols-[minmax(0,1fr)_14rem_auto]">
                @foreach (['category', 'type', 'sort'] as $keep)
                    @isset($current[$keep]) <input type="hidden" name="{{ $keep }}" value="{{ $current[$keep] }}"> @endisset
                @endforeach
                <label class="relative block">
                    <span class="sr-only">{{ __('Role, school or town') }}</span>
                    <x-ui.icon name="search" size="size-5" class="pointer-events-none absolute top-1/2 left-4 -translate-y-1/2 text-placeholder" />
                    <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="{{ __('Role, school or town') }}" autocomplete="off"
                        class="block min-h-12 w-full rounded-2xl border-0 bg-transparent py-3 pr-3 pl-12 text-base text-ink focus:bg-canvas focus:ring-2 focus:ring-brand-100">
                </label>
                <label class="relative block sm:border-l sm:border-line sm:pl-2">
                    <span class="sr-only">{{ __('State') }}</span>
                    <x-ui.icon name="map-pin" size="size-5" class="pointer-events-none absolute top-1/2 left-4 -translate-y-1/2 text-placeholder sm:left-6" />
                    <select name="state" class="block min-h-12 w-full rounded-2xl border-0 bg-transparent py-3 pl-12 text-base text-ink focus:bg-canvas focus:ring-2 focus:ring-brand-100">
                        <option value="">{{ __('All of Nigeria') }}</option>
                        @foreach ($states as $stateId => $stateName)
                            <option value="{{ $stateId }}" @selected($filters['state'] === (int) $stateId)>{{ $stateName }}</option>
                        @endforeach
                    </select>
                </label>
                <x-ui.button type="submit" variant="brand" icon="search" class="min-h-12 rounded-2xl">{{ __('Search') }}</x-ui.button>
            </form>

            <div class="mt-6">
                <x-ui.status-tabs variant="pills" :label="__('Role types')" :active="$filters['category']" :tabs="$categories" />
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-6xl px-4 py-8 sm:px-6 sm:py-10">
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
            <p class="text-sm font-medium text-muted" aria-live="polite">
                {{ trans_choice(':count open role|:count open roles', $jobs->total()) }}
                @if ($filtered)
                    · <a href="{{ route('jobs.index') }}" class="font-semibold text-brand-700 hover:text-ink">{{ __('Clear filters') }}</a>
                @endif
            </p>
            <div class="flex flex-wrap items-center gap-2">
                <form method="GET" action="{{ route('jobs.index') }}" data-auto-submit class="flex flex-wrap gap-2">
                    @foreach (['q', 'state', 'category'] as $keep)
                        @isset($current[$keep]) <input type="hidden" name="{{ $keep }}" value="{{ $current[$keep] }}"> @endisset
                    @endforeach
                    <label class="block">
                        <span class="sr-only">{{ __('Employment type') }}</span>
                        <select name="type" class="field min-h-11 w-auto py-2 pr-9 text-sm">
                            <option value="">{{ __('Any type') }}</option>
                            @foreach (JobListing::typeLabels() as $key => $label)
                                <option value="{{ $key }}" @selected($filters['type'] === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="block">
                        <span class="sr-only">{{ __('Sort') }}</span>
                        <select name="sort" class="field min-h-11 w-auto py-2 pr-9 text-sm">
                            <option value="newest" @selected($filters['sort'] === 'newest')>{{ __('Newest first') }}</option>
                            <option value="closing" @selected($filters['sort'] === 'closing')>{{ __('Closing soon') }}</option>
                        </select>
                    </label>
                    <noscript><x-ui.button type="submit" variant="secondary" size="sm">{{ __('Apply') }}</x-ui.button></noscript>
                </form>
            </div>
        </div>

        @if ($jobs->isEmpty())
            <div class="rounded-3xl border border-dashed border-line bg-white">
                @if ($filtered)
                    <x-ui.empty-state icon="search-x" :title="__('No roles match')" :description="__('Try another state, role type or search word.')" />
                    <div class="-mt-4 pb-8 text-center"><x-ui.button :href="route('jobs.index')" variant="secondary">{{ __('Clear filters') }}</x-ui.button></div>
                @else
                    <x-ui.empty-state icon="briefcase" :title="__('No open roles right now')" :description="__('When member schools and chapters post vacancies, they will appear here.')" />
                @endif
            </div>
        @else
            <div class="grid gap-4 md:grid-cols-2">
                @foreach ($jobs as $job)
                    @include('announcements::jobs.partials.card', ['job' => $job])
                @endforeach
            </div>
            <div class="mt-10">{{ $jobs->links() }}</div>
        @endif

        @if (! auth()->check() || Gate::allows('jobs.manage'))
        <aside class="mt-12 grid gap-6 overflow-hidden rounded-3xl bg-forest p-6 text-white sm:p-8 md:grid-cols-[minmax(0,1fr)_auto] md:items-center">
            <div>
                <h2 class="text-xl font-bold tracking-tight sm:text-2xl">{{ __('Hiring for your school?') }}</h2>
                <p class="mt-2 max-w-xl text-sm text-white/75 sm:text-base">{{ __('Member schools post vacancies free and review applicants, CVs and interviews in one place.') }}</p>
            </div>
            @auth
                <x-ui.button :href="route('jobs.create')" variant="brand" icon="plus" class="min-h-11">{{ __('Post a job') }}</x-ui.button>
            @else
                <x-ui.button :href="route('login')" variant="brand" icon-right="arrow-right" class="min-h-11">{{ __('Sign in to post') }}</x-ui.button>
            @endauth
        </aside>
        @endif
    </section>
</x-layouts.public>
