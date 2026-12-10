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

    $countLabel = trans_choice(':count open role|:count open roles', $jobs->total());
@endphp
<x-layouts.public :title="__('Job board')" :description="__('Teaching, leadership and support roles at NAPPS member schools across Nigeria. Apply online in minutes.')">
    <x-public.browse
        :kicker="__('Careers in education')"
        :title="__('Find your next school')"
        :description="__('Teaching, leadership and support roles at NAPPS member schools. Apply online in minutes.')"
        :count="$filtered ? $countLabel.' · '.__('Filtered') : $countLabel"
        storage-key="jobs"
        :empty="$jobs->isEmpty()"
    >
        <x-slot:sidebar>
            <form method="GET" action="{{ route('jobs.index') }}" data-auto-submit class="space-y-5" role="search">
                @isset($current['sort']) <input type="hidden" name="sort" value="{{ $current['sort'] }}"> @endisset

                <div>
                    <label for="jobs-q" class="mb-1.5 block text-xs font-semibold tracking-wide text-muted uppercase">{{ __('Search') }}</label>
                    <div class="relative">
                        <x-ui.icon name="search" size="size-4" class="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-placeholder" />
                        <input id="jobs-q" type="search" name="q" value="{{ $filters['q'] }}" placeholder="{{ __('Role, school or town') }}" class="field min-h-11 bg-canvas py-2.5 pl-9 text-sm" autocomplete="off">
                    </div>
                </div>

                <div>
                    <label for="jobs-state" class="mb-1.5 block text-xs font-semibold tracking-wide text-muted uppercase">{{ __('State') }}</label>
                    <select id="jobs-state" name="state" class="field min-h-11 bg-canvas py-2.5 text-sm">
                        <option value="">{{ __('All of Nigeria') }}</option>
                        @foreach ($states as $stateId => $stateName)
                            <option value="{{ $stateId }}" @selected($filters['state'] === (int) $stateId)>{{ $stateName }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <p class="mb-2 text-xs font-semibold tracking-wide text-muted uppercase">{{ __('Role type') }}</p>
                    <div class="space-y-1">
                        <a href="{{ $link(['category' => null]) }}" @class(['flex min-h-10 items-center rounded-xl px-3 text-sm font-medium', 'bg-ink text-white' => $filters['category'] === '', 'text-ink hover:bg-chip' => $filters['category'] !== ''])>{{ __('All roles') }}</a>
                        @foreach (JobListing::categoryLabels() as $key => $label)
                            <a href="{{ $link(['category' => $key]) }}" @class(['flex min-h-10 items-center rounded-xl px-3 text-sm font-medium', 'bg-ink text-white' => $filters['category'] === $key, 'text-ink hover:bg-chip' => $filters['category'] !== $key])>{{ $label }}</a>
                        @endforeach
                    </div>
                    @if ($filters['category']) <input type="hidden" name="category" value="{{ $filters['category'] }}"> @endif
                </div>

                <div>
                    <label for="jobs-type" class="mb-1.5 block text-xs font-semibold tracking-wide text-muted uppercase">{{ __('Employment') }}</label>
                    <select id="jobs-type" name="type" class="field min-h-11 bg-canvas py-2.5 text-sm">
                        <option value="">{{ __('Any type') }}</option>
                        @foreach (JobListing::typeLabels() as $key => $label)
                            <option value="{{ $key }}" @selected($filters['type'] === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="jobs-sort" class="mb-1.5 block text-xs font-semibold tracking-wide text-muted uppercase">{{ __('Sort') }}</label>
                    <select id="jobs-sort" name="sort" class="field min-h-11 bg-canvas py-2.5 text-sm">
                        <option value="newest" @selected($filters['sort'] === 'newest')>{{ __('Newest first') }}</option>
                        <option value="closing" @selected($filters['sort'] === 'closing')>{{ __('Closing soon') }}</option>
                    </select>
                </div>

                @if ($filtered)
                    <a href="{{ route('jobs.index') }}" class="inline-flex min-h-10 items-center text-sm font-semibold text-brand-700 hover:text-ink">{{ __('Clear filters') }}</a>
                @endif
            </form>
        </x-slot:sidebar>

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
                <div class="grid gap-4 md:grid-cols-2">
                    @foreach ($jobs as $job)
                        @include('announcements::jobs.partials.card', ['job' => $job])
                    @endforeach
                </div>
            @endif
        </x-slot:grid>

        <x-slot:table>
            @if ($jobs->isEmpty())
                <div class="rounded-3xl border border-dashed border-line bg-white">
                    <x-ui.empty-state icon="briefcase" :title="__('No roles to list')" :description="__('Nothing matches the current filters.')" />
                </div>
            @else
                <x-ui.table>
                    <x-slot:head>
                        <th>{{ __('Role') }}</th>
                        <th class="hidden sm:table-cell">{{ __('School') }}</th>
                        <th class="hidden md:table-cell">{{ __('Location') }}</th>
                        <th>{{ __('Type') }}</th>
                        <th class="hidden lg:table-cell">{{ __('Closes') }}</th>
                    </x-slot:head>
                    @foreach ($jobs as $job)
                        <tr class="cursor-pointer" onclick="window.location='{{ route('jobs.show', $job) }}'">
                            <td>
                                <a href="{{ route('jobs.show', $job) }}" class="font-semibold text-ink hover:text-brand-700">{{ $job->title }}</a>
                                @if ($job->isNew())
                                    <x-ui.badge tone="success" class="ml-2">{{ __('New') }}</x-ui.badge>
                                @endif
                            </td>
                            <td class="hidden max-w-[12rem] truncate sm:table-cell text-muted">{{ $job->employerName() }}</td>
                            <td class="hidden max-w-[10rem] truncate md:table-cell text-muted">{{ $job->location ?: '—' }}</td>
                            <td class="whitespace-nowrap text-muted">{{ $job->employmentTypeLabel() }}</td>
                            <td class="hidden whitespace-nowrap lg:table-cell text-muted">
                                {{ $job->closes_at?->timezone(config('app.timezone'))->translatedFormat('j M Y') ?: '—' }}
                            </td>
                        </tr>
                    @endforeach
                </x-ui.table>
            @endif
        </x-slot:table>

        <x-slot:after>
            @if ($jobs->hasPages())
                <div class="mb-10">{{ $jobs->links() }}</div>
            @endif

            @if (! auth()->check() || Gate::allows('jobs.manage'))
                <aside class="grid gap-6 overflow-hidden rounded-3xl bg-forest p-6 text-white sm:p-8 md:grid-cols-[minmax(0,1fr)_auto] md:items-center">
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
        </x-slot:after>
    </x-public.browse>
</x-layouts.public>
