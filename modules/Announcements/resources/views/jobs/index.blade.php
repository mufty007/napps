<x-layouts.public :title="__('Job board')">
    <section class="border-b border-line bg-white">
        <div class="mx-auto max-w-6xl px-4 py-10 sm:px-6 sm:py-14" data-enter>
            <p class="kicker">{{ __('Careers') }}</p>
            <h1 class="mt-2 text-[34px] font-bold leading-[1.05] tracking-[-0.03em] text-ink text-balance sm:text-5xl">{{ __('Job board') }}</h1>
            <p class="mt-3 max-w-2xl text-base text-muted sm:text-lg">{{ __('Roles at NAPPS member schools: teachers, bursars, administrators and more.') }}</p>
        </div>
    </section>

    <section class="mx-auto max-w-6xl px-4 py-8 sm:px-6 sm:py-12">
        @if ($jobs->isEmpty())
            <div class="rounded-3xl border border-dashed border-line bg-white">
                <x-ui.empty-state icon="briefcase" :title="__('No open roles')" :description="__('When schools and chapters post vacancies, they will appear here.')" />
            </div>
        @else
            <p class="mb-4 text-sm font-medium text-muted">{{ trans_choice(':count open role|:count open roles', $jobs->total()) }}</p>
            <div class="grid gap-4 md:grid-cols-2">
                @foreach ($jobs as $job)
                    <article class="group relative flex gap-4 rounded-3xl border border-line bg-white p-5 transition hover:border-brand-200 hover:shadow-card focus-within:ring-2 focus-within:ring-brand-600 sm:p-6" x-reveal>
                        <span class="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-brand-50 text-sm font-bold text-brand-700" aria-hidden="true">{{ Str::upper(Str::substr($job->employerName(), 0, 2)) }}</span>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <h2 class="text-base font-semibold leading-snug text-ink sm:text-lg">
                                    <a href="{{ route('jobs.show', $job) }}" class="outline-none after:absolute after:inset-0 after:rounded-3xl">{{ $job->title }}</a>
                                </h2>
                                <x-ui.badge tone="brand">{{ $job->employmentTypeLabel() }}</x-ui.badge>
                            </div>
                            <p class="mt-1 text-sm text-muted">{{ $job->employerName() }}</p>
                            @if ($job->summary)
                                <p class="mt-3 line-clamp-2 text-sm leading-relaxed text-muted">{{ $job->summary }}</p>
                            @endif
                            <p class="mt-4 flex flex-wrap gap-x-4 gap-y-1 text-xs font-medium text-muted">
                                @if ($job->location)
                                    <span class="inline-flex items-center gap-1"><x-ui.icon name="map-pin" size="size-3.5" />{{ $job->location }}</span>
                                @endif
                                @if ($job->published_at)
                                    <span class="inline-flex items-center gap-1"><x-ui.icon name="clock" size="size-3.5" />{{ __('Posted :when', ['when' => $job->published_at->diffForHumans()]) }}</span>
                                @endif
                                @if ($job->closes_at)
                                    <span class="inline-flex items-center gap-1 {{ $job->closes_at->diffInDays(now(), true) <= 7 ? 'text-gold' : '' }}"><x-ui.icon name="calendar-clock" size="size-3.5" />{{ __('Closes :date', ['date' => $job->closes_at->format('j M')]) }}</span>
                                @endif
                            </p>
                        </div>
                    </article>
                @endforeach
            </div>
            <div class="mt-10">{{ $jobs->links() }}</div>
        @endif
    </section>
</x-layouts.public>
