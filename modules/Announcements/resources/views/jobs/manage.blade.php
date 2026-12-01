<x-layouts.app :title="__('Manage jobs')">
    <x-ui.page-header :eyebrow="__('Hire')" :title="__('Job board')" :description="__('Post vacancies, collect applications and CVs, and move applicants from shortlist to hire.')">
        <x-slot:actions>
            <x-ui.button :href="route('jobs.index')" variant="secondary" icon="external-link">{{ __('Public board') }}</x-ui.button>
            <x-ui.button :href="route('jobs.create')" icon="plus">{{ __('Post a job') }}</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    @php
        $tz = config('app.timezone');
        $tabs = [];
        foreach (['open' => __('Open'), 'drafts' => __('Drafts'), 'closed' => __('Closed')] as $key => $label) {
            $tabs[$key] = ['label' => $label, 'count' => $counts[$key], 'href' => route('jobs.manage', array_filter(['tab' => $key === 'open' ? null : $key, 'q' => $q ?: null]))];
        }
    @endphp

    @error('job') <x-ui.alert tone="danger" class="mb-6">{{ $message }}</x-ui.alert> @enderror

    <div class="flex flex-wrap items-end justify-between gap-4">
        <x-ui.status-tabs :tabs="$tabs" :active="$tab" :label="__('Job status')" class="min-w-0 flex-1" />
        <form method="GET" action="{{ route('jobs.manage') }}" class="w-full sm:w-72" role="search">
            @if ($tab !== 'open') <input type="hidden" name="tab" value="{{ $tab }}"> @endif
            <label class="relative block">
                <span class="sr-only">{{ __('Search jobs') }}</span>
                <x-ui.icon name="search" size="size-4" class="pointer-events-none absolute top-1/2 left-3.5 -translate-y-1/2 text-placeholder" />
                <input type="search" name="q" value="{{ $q }}" placeholder="{{ __('Search jobs') }}" class="field min-h-11 py-2.5 pl-10">
            </label>
        </form>
    </div>

    @if ($jobs->isEmpty())
        <x-ui.card class="mt-6">
            @if ($q !== '')
                <x-ui.empty-state icon="search-x" :title="__('No jobs match “:q”', ['q' => $q])" />
            @elseif ($tab === 'open')
                <x-ui.empty-state icon="briefcase" :title="__('No open roles')" :description="__('Post a vacancy. Applicants apply on the job board and land here, with their CVs.')" />
                <div class="-mt-4 pb-8 text-center"><x-ui.button :href="route('jobs.create')" icon="plus">{{ __('Post a job') }}</x-ui.button></div>
            @else
                <x-ui.empty-state icon="briefcase" :title="__('Nothing here')" />
            @endif
        </x-ui.card>
    @else
        <ul class="mt-6 space-y-3">
            @foreach ($jobs as $job)
                @php
                    [$statusLabel, $statusTone] = $job->status();
                    $canReview = Gate::allows('reviewApplications', $job);
                @endphp
                <li class="rounded-2xl border border-line bg-white p-4 transition hover:border-brand-200 sm:p-5">
                    <div class="flex gap-4">
                        @include('announcements::jobs.partials.logo', ['job' => $job])
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <x-ui.badge :tone="$statusTone" dot>{{ $statusLabel }}</x-ui.badge>
                                <x-ui.badge tone="brand">{{ $job->employmentTypeLabel() }}</x-ui.badge>
                                @if ($job->apply_method !== 'platform')
                                    <x-ui.badge>{{ $job->apply_method === 'email' ? __('Applies by email') : __('Applies on a link') }}</x-ui.badge>
                                @endif
                            </div>
                            <h2 class="mt-2 truncate text-base font-semibold text-ink sm:text-lg">
                                <a href="{{ $canReview && $job->apply_method === 'platform' ? route('jobs.applicants', $job) : route('jobs.edit', $job) }}" class="hover:text-brand-700">{{ $job->title }}</a>
                            </h2>
                            <p class="mt-0.5 flex flex-wrap gap-x-3 gap-y-1 text-sm text-muted">
                                <span class="inline-flex min-w-0 items-center gap-1.5"><x-ui.icon name="building-2" size="size-3.5" /><span class="truncate">{{ $job->employerName() }}</span></span>
                                @if ($job->location)
                                    <span class="inline-flex min-w-0 items-center gap-1.5"><x-ui.icon name="map-pin" size="size-3.5" /><span class="truncate">{{ $job->location }}</span></span>
                                @endif
                                <span class="inline-flex items-center gap-1.5">
                                    <x-ui.icon name="calendar-clock" size="size-3.5" />
                                    @if ($job->isFilled())
                                        {{ __('Filled :date', ['date' => $job->filled_at->timezone($tz)->translatedFormat('j M Y')]) }}
                                    @elseif ($job->closes_at)
                                        {{ __('Closes :date', ['date' => $job->closes_at->timezone($tz)->translatedFormat('j M Y')]) }}
                                    @else
                                        {{ __('Open until filled') }}
                                    @endif
                                </span>
                            </p>
                        </div>
                        @if ($canReview)
                            <a href="{{ route('jobs.applicants', $job) }}" class="hidden shrink-0 flex-col items-end justify-center rounded-xl px-3 text-right hover:bg-chip md:flex" aria-label="{{ trans_choice(':count applicant|:count applicants', (int) $job->applications_count) }}">
                                <span class="text-2xl font-bold text-ink tabular">{{ number_format((int) $job->applications_count) }}</span>
                                <span class="text-xs font-medium text-muted">{{ __('Applicants') }}</span>
                                @if ($job->new_applications_count)
                                    <span class="mt-1 rounded-full bg-brand-600 px-2 py-0.5 text-[11px] font-bold text-white">{{ __(':count new', ['count' => $job->new_applications_count]) }}</span>
                                @endif
                            </a>
                        @endif
                    </div>

                    <div class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-line pt-3">
                        @if ($canReview)
                            <p class="text-sm text-muted md:hidden">
                                {{ trans_choice(':count applicant|:count applicants', (int) $job->applications_count) }}@if ($job->new_applications_count) · <span class="font-semibold text-brand-700">{{ __(':count new', ['count' => $job->new_applications_count]) }}</span>@endif
                            </p>
                        @endif
                        <div class="ml-auto flex flex-wrap gap-1">
                            @if ($canReview)
                                <x-ui.button :href="route('jobs.applicants', $job)" size="sm" variant="soft" icon="users-round" class="min-h-11">{{ __('Applicants') }}</x-ui.button>
                            @endif
                            <x-ui.button :href="route('jobs.edit', $job)" size="sm" variant="ghost" icon="pencil" class="min-h-11">{{ __('Edit') }}</x-ui.button>
                            <x-ui.button :href="route('jobs.show', $job)" size="sm" variant="ghost" icon="eye" class="min-h-11">{{ $job->isPublished() ? __('View') : __('Preview') }}</x-ui.button>
                        </div>
                    </div>
                </li>
            @endforeach
        </ul>
        <div class="mt-6">{{ $jobs->links() }}</div>
    @endif
</x-layouts.app>
