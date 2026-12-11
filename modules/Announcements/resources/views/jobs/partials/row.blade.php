{{--
    A role on the job board, one per row (Contra job feed / Tripadvisor
    results): employer tile, title and facts, closing date on the right.
    The whole row is one link. $job (school, state, chapter loaded).
--}}
@php
    $salary = $job->salaryLabel(true);
    $closes = $job->closes_at?->timezone(config('app.timezone'));
@endphp
<article class="group relative flex gap-4 rounded-3xl border border-line bg-white p-5 transition duration-200 hover:border-brand-200 hover:shadow-card focus-within:ring-2 focus-within:ring-brand-600 focus-within:ring-offset-2 motion-safe:hover:-translate-y-0.5 sm:gap-5 sm:p-6" x-reveal>
    @include('announcements::jobs.partials.logo', ['job' => $job])

    <div class="min-w-0 flex-1 sm:flex sm:items-start sm:gap-6">
        <div class="min-w-0 flex-1">
            <p class="flex min-w-0 items-center gap-1.5 text-sm text-muted">
                <span class="truncate">{{ $job->employerName() }}</span>
                @if ($job->isMemberSchool())
                    <x-ui.icon name="badge-check" size="size-4" class="text-brand-600" />
                    <span class="sr-only">{{ __('NAPPS member school') }}</span>
                @endif
                @if ($job->published_at)
                    <span class="shrink-0 text-placeholder" aria-hidden="true">·</span>
                    <span class="shrink-0">{{ $job->published_at->diffForHumans(short: true) }}</span>
                @endif
            </p>
            <h3 class="mt-1 text-lg leading-snug font-semibold text-ink text-pretty">
                <a href="{{ route('jobs.show', $job) }}" class="outline-none group-hover:text-brand-700 after:absolute after:inset-0 after:rounded-3xl">{{ $job->title }}</a>
            </h3>

            <ul class="mt-3 flex flex-wrap gap-1.5 text-xs font-medium text-ink" aria-label="{{ __('Job details') }}">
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
                <p class="mt-3 line-clamp-2 text-sm leading-relaxed text-muted">{{ $job->summary }}</p>
            @endif
        </div>

        <div class="mt-4 flex items-center justify-between gap-3 sm:mt-0 sm:w-36 sm:shrink-0 sm:flex-col sm:items-end sm:justify-start sm:self-stretch sm:text-right">
            @if ($job->isNew())
                <x-ui.badge tone="success">{{ __('New') }}</x-ui.badge>
            @endif
            @if ($closes)
                <p @class(['text-xs font-medium', 'font-semibold text-gold' => $job->closesSoon(), 'text-muted' => ! $job->closesSoon()])>
                    @if ($job->closesSoon())
                        {{ trans_choice('Closes in :count day|Closes in :count days', $job->daysLeft()) }}
                    @else
                        {{ __('Closes :date', ['date' => $closes->translatedFormat('j M')]) }}
                    @endif
                </p>
            @else
                <p class="text-xs font-medium text-muted">{{ __('Open until filled') }}</p>
            @endif
            <span class="inline-flex items-center gap-1 text-sm font-semibold text-brand-700 sm:mt-auto sm:pt-6" aria-hidden="true">{{ __('View role') }}<x-ui.icon name="arrow-right" size="size-4" class="transition-transform motion-safe:group-hover:translate-x-0.5" /></span>
        </div>
    </div>
</article>
