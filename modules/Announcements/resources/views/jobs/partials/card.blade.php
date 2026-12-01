{{-- A job on the board: $job (school, state, chapter loaded). --}}
@php $salary = $job->salaryLabel(true); @endphp
<article class="group relative flex flex-col rounded-3xl border border-line bg-white p-5 transition hover:border-brand-200 hover:shadow-card focus-within:ring-2 focus-within:ring-brand-600 focus-within:ring-offset-2 sm:p-6" x-reveal>
    <div class="flex items-start gap-4">
        @include('announcements::jobs.partials.logo', ['job' => $job])
        <div class="min-w-0 flex-1">
            <p class="flex min-w-0 items-center gap-1.5 text-sm text-muted">
                <span class="truncate">{{ $job->employerName() }}</span>
                @if ($job->isMemberSchool())
                    <x-ui.icon name="badge-check" size="size-4" class="text-brand-600" />
                    <span class="sr-only">{{ __('NAPPS member school') }}</span>
                @endif
            </p>
            <h3 class="mt-0.5 text-base font-semibold leading-snug text-ink text-pretty sm:text-lg">
                <a href="{{ route('jobs.show', $job) }}" class="outline-none after:absolute after:inset-0 after:rounded-3xl">{{ $job->title }}</a>
            </h3>
        </div>
        @if ($job->isNew())
            <x-ui.badge tone="success" class="shrink-0">{{ __('New') }}</x-ui.badge>
        @endif
    </div>

    <ul class="mt-4 flex flex-wrap gap-1.5 text-xs font-medium text-ink" aria-label="{{ __('Job details') }}">
        <li class="inline-flex items-center gap-1 rounded-full bg-chip px-2.5 py-1"><x-ui.icon name="clock" size="size-3.5" class="text-muted" />{{ $job->employmentTypeLabel() }}</li>
        @if ($job->location)
            <li class="inline-flex max-w-full items-center gap-1 rounded-full bg-chip px-2.5 py-1"><x-ui.icon name="map-pin" size="size-3.5" class="text-muted" /><span class="truncate">{{ $job->location }}</span></li>
        @endif
        @if ($salary)
            <li class="inline-flex items-center gap-1 rounded-full bg-brand-50 px-2.5 py-1 text-brand-800"><x-ui.icon name="banknote" size="size-3.5" />{{ $salary }}</li>
        @endif
        @if ($job->openings > 1)
            <li class="inline-flex items-center gap-1 rounded-full bg-chip px-2.5 py-1"><x-ui.icon name="users-round" size="size-3.5" class="text-muted" />{{ trans_choice(':count opening|:count openings', $job->openings) }}</li>
        @endif
    </ul>

    @if ($job->summary)
        <p class="mt-4 line-clamp-2 text-sm leading-relaxed text-muted">{{ $job->summary }}</p>
    @endif

    <div class="mt-auto flex flex-wrap items-center justify-between gap-2 pt-5 text-xs font-medium text-muted">
        <span>{{ $job->published_at ? __('Posted :when', ['when' => $job->published_at->diffForHumans()]) : __('Draft') }}</span>
        @if ($job->closes_at)
            <span @class(['inline-flex items-center gap-1', 'font-semibold text-gold' => $job->closesSoon()])>
                <x-ui.icon name="calendar-clock" size="size-3.5" />
                @if ($job->closesSoon())
                    {{ trans_choice('Closes in :count day|Closes in :count days', $job->daysLeft()) }}
                @else
                    {{ __('Closes :date', ['date' => $job->closes_at->timezone(config('app.timezone'))->translatedFormat('j M')]) }}
                @endif
            </span>
        @endif
    </div>
</article>
