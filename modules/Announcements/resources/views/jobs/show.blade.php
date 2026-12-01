@php
    $tz = config('app.timezone');
    $open = $job->isOpen();
    $requirements = $job->requirementList();
    $url = route('jobs.show', $job);
    $mailto = $job->contact_email
        ? 'mailto:'.$job->contact_email.'?subject='.rawurlencode(__('Application: :role', ['role' => $job->title]))
        : null;
@endphp
<x-layouts.public :title="$job->title.' · '.$job->employerName()" :description="$job->summaryText(200)">
    <div class="mx-auto max-w-6xl px-4 pt-6 pb-32 sm:px-6 sm:pt-8 lg:pb-20">
        <a href="{{ route('jobs.index') }}" class="-ml-2 inline-flex min-h-11 items-center gap-1.5 rounded-xl px-2 text-sm font-semibold text-muted hover:bg-chip hover:text-ink">
            <x-ui.icon name="arrow-left" size="size-4" /> {{ __('All jobs') }}
        </a>

        @if ($canManage || $canReview)
            <div class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-sky/20 bg-sky-50 p-4">
                <p class="text-sm font-medium text-sky">
                    @if (! $job->isPublished())
                        {{ __('This is a draft. Only you and other managers can see it.') }}
                    @else
                        {{ __('You manage this role.') }}
                    @endif
                </p>
                <div class="flex flex-wrap gap-2">
                    @if ($canReview)
                        <x-ui.button :href="route('jobs.applicants', $job)" size="sm" icon="users-round" class="min-h-11">{{ __('Applicants') }}</x-ui.button>
                    @endif
                    @if ($canManage)
                        <x-ui.button :href="route('jobs.edit', $job)" size="sm" variant="secondary" icon="pencil" class="min-h-11">{{ __('Edit') }}</x-ui.button>
                    @endif
                </div>
            </div>
        @endif

        @if ($job->isPublished() && ! $open)
            <x-ui.alert tone="warning" class="mt-4" :title="$job->isFilled() ? __('This role has been filled') : __('Applications have closed')">
                {{ __('It is no longer taking applications. Have a look at the open roles below.') }}
            </x-ui.alert>
        @endif
        @error('job') <x-ui.alert tone="danger" class="mt-4">{{ $message }}</x-ui.alert> @enderror

        <div class="mt-6 grid gap-8 lg:grid-cols-[minmax(0,1fr)_22rem] lg:gap-12">
            <article class="min-w-0">
                <header data-enter>
                    <div class="flex items-center gap-3">
                        @include('announcements::jobs.partials.logo', ['job' => $job, 'size' => 'lg'])
                        <div class="min-w-0">
                            <p class="flex items-center gap-1.5 font-semibold text-ink">
                                <span class="truncate">{{ $job->employerName() }}</span>
                                @if ($job->isMemberSchool())
                                    <x-ui.icon name="badge-check" size="size-5" class="text-brand-600" />
                                    <span class="sr-only">{{ __('NAPPS member school') }}</span>
                                @endif
                            </p>
                            <p class="truncate text-sm text-muted">{{ $job->location ?: $job->organiserLabel() }}</p>
                        </div>
                    </div>

                    <h1 class="mt-6 text-[30px] font-bold leading-[1.1] tracking-[-0.03em] text-ink text-balance sm:text-[44px]">{{ $job->title }}</h1>

                    <ul class="mt-4 flex flex-wrap gap-2 text-sm font-medium text-ink" aria-label="{{ __('Job details') }}">
                        <li class="inline-flex items-center gap-1.5 rounded-full border border-line bg-white px-3 py-1.5"><x-ui.icon :name="$job->categoryIcon()" size="size-4" class="text-brand-700" />{{ $job->categoryLabel() }}</li>
                        <li class="inline-flex items-center gap-1.5 rounded-full border border-line bg-white px-3 py-1.5"><x-ui.icon name="clock" size="size-4" class="text-brand-700" />{{ $job->employmentTypeLabel() }}</li>
                        @if ($job->openings > 1)
                            <li class="inline-flex items-center gap-1.5 rounded-full border border-line bg-white px-3 py-1.5"><x-ui.icon name="users-round" size="size-4" class="text-brand-700" />{{ trans_choice(':count opening|:count openings', $job->openings) }}</li>
                        @endif
                        @if ($job->published_at)
                            <li class="inline-flex items-center gap-1.5 px-1 py-1.5 text-muted">{{ __('Posted :when', ['when' => $job->published_at->diffForHumans()]) }}</li>
                        @endif
                    </ul>
                </header>

                @if ($job->summary)
                    <p class="mt-8 text-lg leading-relaxed text-ink-700 text-pretty">{{ $job->summary }}</p>
                @endif

                <section class="mt-10" aria-labelledby="role-heading">
                    <h2 id="role-heading" class="text-xl font-bold tracking-tight text-ink">{{ __('About the role') }}</h2>
                    <div class="prose-napps prose-napps-sm mt-4">{{ $job->bodyHtml() }}</div>
                </section>

                @if ($requirements)
                    <section class="mt-10" aria-labelledby="needs-heading">
                        <h2 id="needs-heading" class="text-xl font-bold tracking-tight text-ink">{{ __('What you need') }}</h2>
                        <ul class="mt-4 space-y-3">
                            @foreach ($requirements as $line)
                                <li class="flex gap-3 text-base leading-relaxed text-ink-700">
                                    <span class="mt-0.5 flex size-6 shrink-0 items-center justify-center rounded-full bg-brand-50 text-brand-700"><x-ui.icon name="check" size="size-4" stroke-width="2.5" /></span>
                                    <span>{{ $line }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                <section class="mt-10 rounded-3xl border border-line bg-white p-5 sm:p-6" aria-labelledby="employer-heading">
                    <h2 id="employer-heading" class="text-xs font-semibold uppercase tracking-wider text-muted">{{ __('About the employer') }}</h2>
                    <div class="mt-4 flex items-start gap-4">
                        @include('announcements::jobs.partials.logo', ['job' => $job])
                        <div class="min-w-0">
                            <p class="font-semibold text-ink">{{ $job->employerName() }}</p>
                            <p class="mt-0.5 text-sm text-muted">{{ collect([$job->chapter?->name, $job->state ? __(':name State', ['name' => $job->state->name]) : null])->filter()->implode(' · ') ?: config('napps.full_name') }}</p>
                            @if ($job->isMemberSchool())
                                <p class="mt-3 inline-flex items-center gap-1.5 rounded-full bg-brand-50 px-3 py-1 text-xs font-semibold text-brand-800"><x-ui.icon name="badge-check" size="size-4" />{{ __('Verified NAPPS member school') }}</p>
                            @else
                                <p class="mt-3 text-sm text-muted">{{ __('Posted by :area.', ['area' => $job->organiserLabel()]) }}</p>
                            @endif
                        </div>
                    </div>
                </section>
            </article>

            {{-- Sticky facts + apply --}}
            <aside class="lg:sticky lg:top-24 lg:self-start" id="apply">
                <div class="rounded-3xl border border-line bg-white p-5 shadow-card sm:p-6">
                    <p class="text-xs font-semibold uppercase tracking-wider text-muted">{{ __('Pay') }}</p>
                    @if ($job->salaryRange())
                        <p class="mt-1 text-[22px] leading-tight font-bold tracking-tight text-ink tabular">{{ $job->salaryRange() }}</p>
                        <p class="text-sm text-muted">{{ __('a month') }}</p>
                    @else
                        <p class="mt-1 text-xl font-bold tracking-tight text-ink">{{ __('Discussed at interview') }}</p>
                    @endif

                    <dl class="mt-5 divide-y divide-line border-y border-line text-sm">
                        <div class="flex justify-between gap-4 py-3"><dt class="text-muted">{{ __('Type') }}</dt><dd class="text-right font-medium text-ink">{{ $job->employmentTypeLabel() }}</dd></div>
                        <div class="flex justify-between gap-4 py-3"><dt class="text-muted">{{ __('Location') }}</dt><dd class="text-right font-medium text-ink">{{ $job->location ?: __('See description') }}</dd></div>
                        @if ($job->published_at)
                            <div class="flex justify-between gap-4 py-3"><dt class="text-muted">{{ __('Posted') }}</dt><dd class="text-right font-medium text-ink">{{ $job->published_at->timezone($tz)->translatedFormat('j M Y') }}</dd></div>
                        @endif
                        <div class="flex items-center justify-between gap-4 py-3">
                            <dt class="text-muted">{{ __('Applications close') }}</dt>
                            <dd class="flex flex-wrap items-center justify-end gap-2 text-right font-medium text-ink">
                                {{ $job->closes_at ? $job->closes_at->timezone($tz)->translatedFormat('j M Y') : __('When filled') }}
                                @if ($open && $job->daysLeft() !== null)
                                    <x-ui.badge :tone="$job->closesSoon() ? 'warning' : 'neutral'">{{ trans_choice(':count day left|:count days left', $job->daysLeft()) }}</x-ui.badge>
                                @endif
                            </dd>
                        </div>
                    </dl>

                    <div class="mt-5 space-y-2">
                        @if (! $open)
                            <p class="rounded-xl bg-chip p-3 text-center text-sm font-medium text-muted">{{ __('Not taking applications') }}</p>
                        @elseif ($applied && $applied->status !== \Modules\Announcements\Models\JobApplication::WITHDRAWN)
                            <div class="rounded-2xl bg-brand-50 p-4 text-sm">
                                <p class="flex items-center gap-2 font-semibold text-brand-800"><x-ui.icon name="circle-check" size="size-5" />{{ __('You applied :when', ['when' => $applied->created_at->diffForHumans()]) }}</p>
                                <p class="mt-1 text-brand-800/80">{{ __('Status: :status', ['status' => $applied->statusLabel()]) }}</p>
                            </div>
                            <x-ui.button :href="$applied->statusUrl()" variant="secondary" class="w-full" icon-right="arrow-right">{{ __('See your application') }}</x-ui.button>
                        @elseif ($job->apply_method === 'platform')
                            <x-ui.button :href="route('jobs.apply', $job)" variant="brand" size="lg" icon-right="arrow-right" class="w-full">{{ __('Apply now') }}</x-ui.button>
                            <p class="text-center text-xs text-muted">{{ __('About 3 minutes. No account needed.') }}</p>
                        @elseif ($job->apply_method === 'link' && $job->apply_url)
                            <x-ui.button :href="$job->apply_url" variant="brand" size="lg" icon-right="external-link" class="w-full" target="_blank" rel="noopener nofollow" data-no-nav>{{ __('Apply on their website') }}</x-ui.button>
                        @elseif ($mailto)
                            <x-ui.button :href="$mailto" variant="brand" size="lg" icon="mail" class="w-full" data-no-nav>{{ __('Apply by email') }}</x-ui.button>
                            <p class="text-center text-xs break-all text-muted">{{ $job->contact_email }}</p>
                        @endif

                        @if ($open && $job->contact_phone)
                            <x-ui.button :href="'tel:'.$job->contact_phone" variant="secondary" icon="phone" class="w-full" data-no-nav>{{ __('Call :number', ['number' => \App\Support\PhoneNumber::format($job->contact_phone)]) }}</x-ui.button>
                        @endif

                        <div x-data="shareLink({ url: @js($url), title: @js($job->title.' – '.$job->employerName()) })">
                            <x-ui.button variant="ghost" icon="share-2" class="w-full" x-on:click="share()">{{ __('Share this job') }}</x-ui.button>
                        </div>
                    </div>
                </div>

                <p class="mt-4 flex gap-2 px-1 text-xs leading-relaxed text-muted">
                    <x-ui.icon name="shield-check" size="size-4" class="mt-0.5 text-brand-700" />
                    {{ __('NAPPS schools never charge a fee to apply or to be interviewed. Report anyone who asks you to pay.') }}
                </p>
            </aside>
        </div>

        @if ($similar->isNotEmpty())
            <section class="mt-16 border-t border-line pt-10" aria-labelledby="similar-heading">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <h2 id="similar-heading" class="text-2xl font-bold tracking-tight text-ink">{{ __('Similar roles') }}</h2>
                    <x-ui.button :href="route('jobs.index', ['category' => $job->category])" variant="secondary" size="sm" icon-right="arrow-right" class="min-h-11">{{ __('More :category roles', ['category' => Str::lower($job->categoryLabel())]) }}</x-ui.button>
                </div>
                <div class="mt-6 grid gap-4 md:grid-cols-2">
                    @foreach ($similar as $item)
                        @include('announcements::jobs.partials.card', ['job' => $item])
                    @endforeach
                </div>
            </section>
        @endif
    </div>

    {{-- Phones: the apply button stays in reach. --}}
    @if ($open && $job->apply_method === 'platform' && ! ($applied && $applied->status !== \Modules\Announcements\Models\JobApplication::WITHDRAWN))
        <div class="fixed inset-x-0 bottom-0 z-20 border-t border-line bg-white/95 px-4 pt-3 pb-safe backdrop-blur lg:hidden">
            <div class="mx-auto flex max-w-6xl items-center justify-between gap-3 pb-3">
                <div class="min-w-0">
                    <p class="truncate text-sm font-semibold text-ink">{{ $job->title }}</p>
                    <p class="truncate text-xs text-muted">{{ $job->salaryLabel(true) ?? $job->employmentTypeLabel() }}</p>
                </div>
                <x-ui.button :href="route('jobs.apply', $job)" variant="brand" icon-right="arrow-right" class="shrink-0">{{ __('Apply now') }}</x-ui.button>
            </div>
        </div>
    @endif
</x-layouts.public>
