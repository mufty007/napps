@php
    use Modules\Announcements\Models\JobApplication;

    [$statusLabel, $statusTone] = $job->status();
    $tabs = ['all' => ['label' => __('All'), 'count' => $total, 'href' => route('jobs.applicants', array_filter(['job' => $job, 'q' => $q ?: null]))]];
    foreach (JobApplication::statusLabels() as $key => $label) {
        if ($key === JobApplication::WITHDRAWN && empty($counts[$key])) {
            continue;
        }
        $tabs[$key] = ['label' => $label, 'count' => $counts[$key] ?? 0, 'href' => route('jobs.applicants', array_filter(['job' => $job, 'status' => $key, 'q' => $q ?: null]))];
    }
    $active = ($counts[JobApplication::NEW] ?? 0) + ($counts[JobApplication::SHORTLISTED] ?? 0) + ($counts[JobApplication::INTERVIEW] ?? 0) + ($counts[JobApplication::OFFERED] ?? 0);
@endphp
<x-layouts.app :title="__('Applicants: :role', ['role' => $job->title])">
    <a href="{{ route('jobs.manage') }}" class="-ml-2 mb-2 inline-flex min-h-11 items-center gap-1.5 rounded-xl px-2 text-sm font-semibold text-muted hover:bg-chip hover:text-ink">
        <x-ui.icon name="arrow-left" size="size-4" /> {{ __('All jobs') }}
    </a>

    <x-ui.page-header :eyebrow="__('Applicants')" :title="$job->title">
        <x-slot:actions>
            @if ($total > 0)
                <x-ui.button :href="route('jobs.applicants.export', $job)" variant="secondary" icon="download" data-no-nav>{{ __('Export CSV') }}</x-ui.button>
            @endif
            <x-ui.button :href="route('jobs.edit', $job)" variant="secondary" icon="pencil">{{ __('Edit job') }}</x-ui.button>
            <x-ui.button :href="route('jobs.show', $job)" variant="ghost" icon="eye">{{ __('View') }}</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="-mt-3 mb-6 flex flex-wrap items-center gap-2 text-sm text-muted">
        <x-ui.badge :tone="$statusTone" dot>{{ $statusLabel }}</x-ui.badge>
        <span>{{ $job->employerName() }}</span>
        @if ($job->closes_at && ! $job->isFilled())
            <span aria-hidden="true">·</span><span>{{ __('Closes :date', ['date' => $job->closes_at->timezone(config('app.timezone'))->translatedFormat('j M Y')]) }}</span>
        @endif
    </div>

    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
        <x-ui.stat :label="__('Applicants')" :value="$total" icon="users-round" />
        <x-ui.stat :label="__('Waiting for you')" :value="$counts[JobApplication::NEW] ?? 0" icon="inbox" />
        <x-ui.stat :label="__('In the running')" :value="$active" icon="list-checks" />
        <x-ui.stat :label="__('Hired')" :value="$counts[JobApplication::HIRED] ?? 0" :hint="trans_choice('of :count opening|of :count openings', $job->openings)" icon="user-round-check" />
    </div>

    <div class="mt-8 flex flex-wrap items-end justify-between gap-4">
        <x-ui.status-tabs :tabs="$tabs" :active="$status" :label="__('Application stage')" class="min-w-0 flex-1" />
        <form method="GET" action="{{ route('jobs.applicants', $job) }}" class="w-full sm:w-72" role="search">
            @if ($status !== 'all') <input type="hidden" name="status" value="{{ $status }}"> @endif
            <label class="relative block">
                <span class="sr-only">{{ __('Search applicants') }}</span>
                <x-ui.icon name="search" size="size-4" class="pointer-events-none absolute top-1/2 left-3.5 -translate-y-1/2 text-placeholder" />
                <input type="search" name="q" value="{{ $q }}" placeholder="{{ __('Name, phone or reference') }}" class="field min-h-11 py-2.5 pl-10">
            </label>
        </form>
    </div>

    @if ($applications->isEmpty())
        <x-ui.card class="mt-6">
            @if ($total === 0)
                <x-ui.empty-state icon="inbox" :title="__('No applicants yet')" :description="$job->isOpen() ? __('Share the job link on WhatsApp and with your chapter to reach more teachers.') : __('This role is not open, so nobody can apply.')" />
                @if ($job->isOpen())
                    <div class="-mt-4 pb-8 text-center" x-data="shareLink({ url: @js(route('jobs.show', $job)), title: @js($job->title) })">
                        <x-ui.button variant="secondary" icon="share-2" x-on:click="share()">{{ __('Share the job') }}</x-ui.button>
                    </div>
                @endif
            @elseif ($q !== '')
                <x-ui.empty-state icon="search-x" :title="__('Nobody matches “:q”', ['q' => $q])" />
            @else
                <x-ui.empty-state icon="users-round" :title="__('Nobody at this stage')" />
            @endif
        </x-ui.card>
    @else
        <ul class="mt-6 divide-y divide-line overflow-hidden rounded-2xl border border-line bg-white">
            @foreach ($applications as $application)
                <li>
                    <a href="{{ route('jobs.applicants.show', [$job, $application]) }}" class="flex min-h-16 items-center gap-3 px-4 py-3 transition-colors hover:bg-canvas sm:gap-4 sm:px-5">
                        <span class="relative shrink-0">
                            <span class="flex size-10 items-center justify-center rounded-full bg-brand-50 text-xs font-semibold text-brand-700" aria-hidden="true">{{ $application->initials() }}</span>
                            @if ($application->viewed_at === null)
                                <span class="absolute -top-0.5 -right-0.5 size-3 rounded-full bg-brand-600 ring-2 ring-white" aria-hidden="true"></span>
                            @endif
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="flex items-center gap-2">
                                <span @class(['truncate text-sm text-ink', 'font-bold' => $application->viewed_at === null, 'font-semibold' => $application->viewed_at !== null])>{{ $application->name }}</span>
                                @if ($application->viewed_at === null) <span class="sr-only">{{ __('(not opened yet)') }}</span> @endif
                                @if ($application->hasCv())
                                    <x-ui.icon name="paperclip" size="size-3.5" class="shrink-0 text-muted" />
                                    <span class="sr-only">{{ __('CV attached') }}</span>
                                @endif
                            </span>
                            <span class="mt-0.5 block truncate text-xs text-muted">
                                {{ collect([$application->qualificationLabel(), $application->experienceLabel(), $application->location])->filter()->implode(' · ') ?: \App\Support\PhoneNumber::format($application->phone) }}
                            </span>
                        </span>
                        <span class="hidden shrink-0 text-xs text-muted sm:block">{{ $application->created_at->diffForHumans() }}</span>
                        <x-ui.badge :tone="$application->statusTone()" class="shrink-0">{{ $application->statusLabel() }}</x-ui.badge>
                        <x-ui.icon name="chevron-right" size="size-4" class="shrink-0 text-placeholder" />
                    </a>
                </li>
            @endforeach
        </ul>
        <div class="mt-6">{{ $applications->links() }}</div>
    @endif
</x-layouts.app>
