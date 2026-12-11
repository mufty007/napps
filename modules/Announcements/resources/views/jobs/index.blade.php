@php
    use Modules\Announcements\Models\JobListing;

    $categories = JobListing::categoryLabels();
    $types = JobListing::typeLabels();
    $current = array_filter([
        'q' => $filters['q'] ?: null,
        'state' => $filters['state'],
        'category' => $filters['category'] ?: null,
        'type' => $filters['type'] ?: null,
        'sort' => $filters['sort'] === 'closing' ? 'closing' : null,
    ], fn ($value) => $value !== null && $value !== '');
    $link = fn (array $changes = []) => route('jobs.index', array_filter([...$current, ...$changes], fn ($value) => $value !== null && $value !== ''));
    $keep = fn (array $except) => collect($current)->except($except)->all();

    $chips = array_values(array_filter([
        $filters['category'] !== '' ? ['label' => $categories[$filters['category']] ?? $filters['category'], 'href' => $link(['category' => null])] : null,
        $filters['type'] !== '' ? ['label' => $types[$filters['type']] ?? $filters['type'], 'href' => $link(['type' => null])] : null,
        $filters['state'] !== null && isset($states[$filters['state']]) ? ['label' => $states[$filters['state']], 'href' => $link(['state' => null])] : null,
        $filters['q'] !== '' ? ['label' => '“'.$filters['q'].'”', 'href' => $link(['q' => null])] : null,
    ]));

    $countLabel = trans_choice(':count open role|:count open roles', $jobs->total());
    $canPost = ! auth()->check() || Gate::allows('jobs.manage');
@endphp
<x-layouts.public :title="__('Job board')" :description="__('Teaching, leadership and support roles at NAPPS member schools across Nigeria. Apply online in minutes.')">
    <x-public.browse
        :kicker="__('Job board')"
        :title="__('Find your next school')"
        :description="__('Teaching, leadership and support roles at NAPPS member schools across Nigeria. Apply online in minutes, no account needed.')"
        :figures="$figures"
        :count="$countLabel"
        :chips="$chips"
        :clear-url="route('jobs.index', array_filter(['sort' => $current['sort'] ?? null]))"
        storage-key="jobs"
        :empty="$jobs->isEmpty()"
    >
        <x-slot:sidebar>
            <x-public.filter-group :title="__('Search')">
                <form method="GET" action="{{ route('jobs.index') }}" role="search">
                    @foreach ($keep(['q']) as $name => $value) <input type="hidden" name="{{ $name }}" value="{{ $value }}"> @endforeach
                    <label for="jobs-q" class="sr-only">{{ __('Search roles') }}</label>
                    <div class="relative">
                        <x-ui.icon name="search" size="size-4" class="pointer-events-none absolute top-1/2 left-3.5 -translate-y-1/2 text-placeholder" />
                        <input id="jobs-q" type="search" name="q" value="{{ $filters['q'] }}" placeholder="{{ __('Role, school or town') }}" autocomplete="off"
                            class="block min-h-11 w-full rounded-xl border border-line bg-white py-2.5 pr-3 pl-10 text-sm text-ink focus:border-brand-600 focus:ring-2 focus:ring-brand-100 focus:outline-none">
                    </div>
                </form>
            </x-public.filter-group>

            <x-public.filter-group :title="__('State')">
                <form method="GET" action="{{ route('jobs.index') }}" data-auto-submit>
                    @foreach ($keep(['state']) as $name => $value) <input type="hidden" name="{{ $name }}" value="{{ $value }}"> @endforeach
                    <label for="jobs-state" class="sr-only">{{ __('State') }}</label>
                    <select id="jobs-state" name="state" class="field min-h-11 bg-white py-2.5 text-sm">
                        <option value="">{{ __('All of Nigeria') }}</option>
                        @foreach ($states as $stateId => $stateName)
                            <option value="{{ $stateId }}" @selected($filters['state'] === (int) $stateId)>{{ $stateName }}</option>
                        @endforeach
                    </select>
                    <noscript><button type="submit" class="mt-2 inline-flex min-h-11 items-center text-sm font-semibold text-brand-700">{{ __('Apply') }}</button></noscript>
                </form>
            </x-public.filter-group>

            <x-public.filter-group :title="__('Role type')">
                <x-public.filter-option :href="$link(['category' => null])" :active="$filters['category'] === ''" :count="array_sum($categoryCounts)">{{ __('All roles') }}</x-public.filter-option>
                @foreach ($categories as $key => $label)
                    <x-public.filter-option :href="$link(['category' => $key])" :active="$filters['category'] === $key" :count="$categoryCounts[$key] ?? 0">{{ $label }}</x-public.filter-option>
                @endforeach
            </x-public.filter-group>

            <x-public.filter-group :title="__('Employment')">
                <x-public.filter-option :href="$link(['type' => null])" :active="$filters['type'] === ''" :count="array_sum($typeCounts)">{{ __('Any type') }}</x-public.filter-option>
                @foreach ($types as $key => $label)
                    <x-public.filter-option :href="$link(['type' => $key])" :active="$filters['type'] === $key" :count="$typeCounts[$key] ?? 0">{{ $label }}</x-public.filter-option>
                @endforeach
            </x-public.filter-group>

            @if ($canPost)
                <div class="py-5">
                    <div class="rounded-2xl bg-forest p-4 text-white">
                        <p class="text-sm font-semibold">{{ __('Hiring for your school?') }}</p>
                        <p class="mt-1 text-sm leading-relaxed text-white/80">{{ __('Member schools post vacancies free and review applicants in one place.') }}</p>
                        <a href="{{ auth()->check() ? route('jobs.create') : route('login') }}" class="mt-2 inline-flex min-h-11 items-center gap-1 text-sm font-semibold text-accent-300 hover:text-white">{{ auth()->check() ? __('Post a job') : __('Sign in to post') }}<x-ui.icon name="arrow-right" size="size-4" /></a>
                    </div>
                </div>
            @endif
        </x-slot:sidebar>

        <x-slot:toolbar>
            <form method="GET" action="{{ route('jobs.index') }}" data-auto-submit class="flex items-center gap-2">
                @foreach ($keep(['sort']) as $name => $value) <input type="hidden" name="{{ $name }}" value="{{ $value }}"> @endforeach
                <label for="jobs-sort" class="text-sm text-muted max-sm:sr-only">{{ __('Sort') }}</label>
                <select id="jobs-sort" name="sort" class="field min-h-11 w-auto bg-white py-2 pr-9 text-sm font-semibold">
                    <option value="newest" @selected($filters['sort'] === 'newest')>{{ __('Newest first') }}</option>
                    <option value="closing" @selected($filters['sort'] === 'closing')>{{ __('Closing soon') }}</option>
                </select>
                <noscript><button type="submit" class="inline-flex min-h-11 items-center text-sm font-semibold text-brand-700">{{ __('Apply') }}</button></noscript>
            </form>
        </x-slot:toolbar>

        <x-slot:grid>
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
                <div class="grid gap-4">
                    @foreach ($jobs as $job)
                        @include('announcements::jobs.partials.row', ['job' => $job])
                    @endforeach
                </div>
            @endif
        </x-slot:grid>

        <x-slot:table>
            <x-ui.table>
                <x-slot:head>
                    <th>{{ __('Role') }}</th>
                    <th class="hidden sm:table-cell">{{ __('School') }}</th>
                    <th class="hidden md:table-cell">{{ __('Location') }}</th>
                    <th>{{ __('Type') }}</th>
                    <th class="hidden lg:table-cell">{{ __('Closes') }}</th>
                </x-slot:head>
                @foreach ($jobs as $job)
                    <tr>
                        <td>
                            <a href="{{ route('jobs.show', $job) }}" class="font-semibold text-ink hover:text-brand-700">{{ $job->title }}</a>
                            @if ($job->isNew())
                                <x-ui.badge tone="success" class="ml-2">{{ __('New') }}</x-ui.badge>
                            @endif
                        </td>
                        <td class="hidden max-w-[12rem] truncate text-muted sm:table-cell">{{ $job->employerName() }}</td>
                        <td class="hidden max-w-[10rem] truncate text-muted md:table-cell">{{ $job->location ?: '—' }}</td>
                        <td class="whitespace-nowrap text-muted">{{ $job->employmentTypeLabel() }}</td>
                        <td class="hidden whitespace-nowrap text-muted lg:table-cell">{{ $job->closes_at?->timezone(config('app.timezone'))->translatedFormat('j M Y') ?: '—' }}</td>
                    </tr>
                @endforeach
            </x-ui.table>
        </x-slot:table>

        <x-slot:after>
            {{ $jobs->onEachSide(1)->links('public.partials.pager') }}
        </x-slot:after>
    </x-public.browse>
</x-layouts.public>
