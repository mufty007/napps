@php
    use App\Support\Money;
    use Modules\Announcements\Models\JobListing;

    $tz = config('app.timezone');
    [$statusLabel, $statusTone] = $job->exists ? $job->status() : [__('New'), 'neutral'];
    $method = old('apply_method', $job->apply_method ?? 'platform');
    $textarea = 'field min-h-11 py-2.5';
    $canReview = $job->exists && Gate::allows('reviewApplications', $job);
@endphp
<x-layouts.app :title="$job->exists ? __('Edit job') : __('Post a job')">
    <x-ui.page-header
        :eyebrow="$job->exists ? __('Edit job') : __('Post a job')"
        :title="$job->exists ? $job->title : __('Post a vacancy')"
        :description="__('Published roles appear on the public job board. Clear pay and requirements bring better applicants.')"
    >
        @if ($job->exists)
            <x-slot:actions>
                @if ($canReview)
                    <x-ui.button :href="route('jobs.applicants', $job)" variant="secondary" icon="users-round">{{ __('Applicants') }} ({{ $job->applications_count }})</x-ui.button>
                @endif
                <x-ui.button :href="route('jobs.show', $job)" variant="secondary" icon="eye">{{ $job->isPublished() ? __('View') : __('Preview') }}</x-ui.button>
            </x-slot:actions>
        @endif
    </x-ui.page-header>

    <form method="POST" action="{{ $job->exists ? route('jobs.update', $job) : route('jobs.store') }}" class="mx-auto grid max-w-5xl gap-6 lg:grid-cols-[minmax(0,1fr)_18rem]">
        @csrf
        @if ($job->exists) @method('PUT') @endif

        <div class="min-w-0 space-y-6">
            <x-ui.card :title="__('The role')">
                <div class="space-y-5">
                    <x-ui.input name="title" :label="__('Job title')" :value="$job->title" required autofocus maxlength="180" :placeholder="__('e.g. Mathematics teacher (JSS)')" />
                    <div class="grid gap-5 sm:grid-cols-3">
                        <x-ui.select name="category" :label="__('Role type')" :value="$job->category" :options="JobListing::categoryLabels()" required />
                        <x-ui.select name="employment_type" :label="__('Hours')" :value="$job->employment_type" :options="JobListing::typeLabels()" required />
                        <x-ui.input name="openings" type="number" min="1" max="500" inputmode="numeric" :label="__('Openings')" :value="$job->openings ?? 1" />
                    </div>

                    @if (count($areas) > 1)
                        <x-ui.select name="area" :label="__('Posted for')" :value="$area" :options="$areas" required :hint="__('Decides which executives can manage it and who sees the applicants.')" />
                    @else
                        <input type="hidden" name="area" value="{{ $area }}">
                        <div class="flex items-center gap-3 rounded-2xl bg-canvas p-3 text-sm">
                            <span class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-white text-brand-700"><x-ui.icon :name="$school ? 'school' : 'landmark'" size="size-4" /></span>
                            <p class="min-w-0"><span class="text-muted">{{ __('Posted for') }}</span> <span class="font-semibold text-ink">{{ $areas[$area] ?? '' }}</span></p>
                        </div>
                    @endif

                    <div class="grid gap-5 sm:grid-cols-2">
                        <x-ui.input name="school_name" :label="__('Employer name shown')" :value="$job->school_name" maxlength="180" :hint="$school ? __('Your school’s name, as applicants should see it.') : __('The school hiring, if you post for one.')" />
                        <x-ui.input name="location" :label="__('Location')" :value="$job->location" maxlength="180" :placeholder="__('e.g. Tarauni, Kano')" />
                    </div>
                </div>
            </x-ui.card>

            <x-ui.card :title="__('Pay')" :description="__('Monthly, in naira. Roles that show pay get more and better applicants. Leave empty to show “Discussed at interview”.')">
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-ui.input name="salary_min" :label="__('From')" :value="Money::toNaira($job->salary_min)" prefix="₦" inputmode="decimal" :placeholder="__('e.g. 80,000')" maxlength="20" />
                    <x-ui.input name="salary_max" :label="__('Up to')" :value="Money::toNaira($job->salary_max)" prefix="₦" inputmode="decimal" :placeholder="__('e.g. 120,000')" maxlength="20" />
                </div>
            </x-ui.card>

            <x-ui.card :title="__('Description')">
                <div class="space-y-5">
                    <x-ui.input name="summary" :label="__('One-line pitch')" :value="$job->summary" maxlength="300" :hint="__('Shown on the job card. What makes this role worth applying for?')" />
                    <x-ui.markdown name="body" :label="__('About the role')" :value="$job->body" rows="10" required maxlength="20000"
                        :hint="__('Classes and subjects, duties, hours, start date, and what the school offers.')" />
                    <div class="space-y-1.5">
                        <label for="requirements" class="block text-sm font-medium text-ink">{{ __('What applicants need') }}</label>
                        <textarea id="requirements" name="requirements" rows="5" maxlength="3000" aria-describedby="requirements-hint" class="{{ $textarea }}"
                            placeholder="{{ __("NCE or B.Ed in Mathematics\nTwo years of classroom experience\nLives within reach of Tarauni") }}">{{ old('requirements', $job->requirements) }}</textarea>
                        <p id="requirements-hint" class="text-sm text-muted">{{ __('One per line. Shown as a checklist.') }}</p>
                        @error('requirements') <p class="text-sm font-medium text-danger">{{ $message }}</p> @enderror
                    </div>
                </div>
            </x-ui.card>

            <x-ui.card :title="__('How people apply')">
                <div class="space-y-5" x-data="{ method: @js($method) }">
                    <fieldset>
                        <legend class="sr-only">{{ __('How people apply') }}</legend>
                        <div class="grid gap-2 sm:grid-cols-3">
                            @foreach ([
                                'platform' => [__('On NAPPS'), __('A short form with CV upload. You review applicants here and can text them updates.'), 'inbox', true],
                                'email' => [__('By email'), __('Applicants send their CV to your email address.'), 'mail', false],
                                'link' => [__('On a website'), __('Send applicants to your own careers page.'), 'external-link', false],
                            ] as $value => [$label, $help, $icon, $recommended])
                                <label class="relative flex cursor-pointer flex-col gap-1 rounded-2xl border border-line p-4 has-checked:border-brand-600 has-checked:bg-brand-50/60 has-focus-visible:ring-2 has-focus-visible:ring-brand-600">
                                    <input type="radio" name="apply_method" value="{{ $value }}" x-model="method" class="absolute top-4 right-4 size-5 border-line text-brand-600 focus:ring-0" @checked($method === $value)>
                                    <span class="flex items-center gap-1.5 pr-7 text-sm font-semibold text-ink"><x-ui.icon :name="$icon" size="size-4" class="text-brand-700" />{{ $label }}</span>
                                    <span class="text-xs leading-relaxed text-muted">{{ $help }}</span>
                                    @if ($recommended) <span class="mt-1 w-fit rounded-full bg-brand-600 px-2 py-0.5 text-[11px] font-bold text-white">{{ __('Recommended') }}</span> @endif
                                </label>
                            @endforeach
                        </div>
                        @error('apply_method') <p class="mt-1 text-sm font-medium text-danger">{{ $message }}</p> @enderror
                    </fieldset>

                    <div x-show="method === 'email'" x-cloak>
                        <x-ui.input name="contact_email" type="email" :label="__('Applications go to')" :value="$job->contact_email" maxlength="255" placeholder="hr@school.ng" />
                    </div>
                    <div x-show="method === 'link'" x-cloak>
                        <x-ui.input name="apply_url" type="url" :label="__('Application link')" :value="$job->apply_url" maxlength="500" placeholder="https://" />
                    </div>

                    <div class="grid gap-5 sm:grid-cols-2">
                        <x-ui.input name="contact_phone" type="tel" :label="__('Phone for questions (optional)')" :value="$job->contact_phone ? \App\Support\PhoneNumber::format($job->contact_phone) : null" inputmode="tel" maxlength="40" />
                        <x-ui.input name="closes_at" type="date" :label="__('Closing date (optional)')" :value="$job->closes_at?->timezone($tz)->format('Y-m-d')" :hint="__('Empty: open until you mark it filled.')" />
                    </div>
                </div>
            </x-ui.card>
        </div>

        <div class="space-y-6 lg:sticky lg:top-24 lg:self-start">
            <x-ui.card>
                <div class="space-y-4">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-sm font-semibold text-ink">{{ __('Status') }}</p>
                        <x-ui.badge :tone="$statusTone" dot>{{ $statusLabel }}</x-ui.badge>
                    </div>
                    @if ($job->exists && $job->published_at)
                        <p class="text-sm text-muted">{{ __('Published :date.', ['date' => $job->published_at->timezone($tz)->translatedFormat('j M Y')]) }}</p>
                    @else
                        <p class="text-sm text-muted">{{ __('Publish to put it on the job board. Drafts are only visible to you and other managers.') }}</p>
                    @endif

                    <div class="space-y-2 border-t border-line pt-4">
                        @if (! $job->published_at)
                            <x-ui.button type="submit" name="action" value="publish" variant="brand" icon-right="send" class="w-full">{{ __('Publish') }}</x-ui.button>
                            <x-ui.button type="submit" name="action" value="draft" variant="secondary" class="w-full">{{ __('Save draft') }}</x-ui.button>
                        @else
                            <x-ui.button type="submit" name="action" value="save" icon="check" class="w-full">{{ __('Save changes') }}</x-ui.button>
                            <x-ui.button type="submit" name="action" value="unpublish" variant="secondary" class="w-full">{{ __('Unpublish (back to draft)') }}</x-ui.button>
                        @endif
                        <x-ui.button :href="route('jobs.manage')" variant="ghost" class="w-full">{{ __('Cancel') }}</x-ui.button>
                    </div>
                </div>
            </x-ui.card>

            <div class="rounded-2xl bg-canvas p-4 text-sm text-muted">
                <p class="flex items-center gap-2 font-semibold text-ink"><x-ui.icon name="lightbulb" size="size-4" class="text-accent-600" />{{ __('Tips') }}</p>
                <ul class="mt-2 list-disc space-y-1 pl-5">
                    <li>{{ __('Name the subjects and classes.') }}</li>
                    <li>{{ __('Show the pay range.') }}</li>
                    <li>{{ __('Set a closing date a few weeks out.') }}</li>
                </ul>
            </div>
        </div>
    </form>

    @if ($job->exists)
        <div class="mx-auto mt-10 grid max-w-5xl gap-4 md:grid-cols-2">
            @if ($job->published_at && ! $job->isFilled())
                <section class="rounded-2xl border border-line bg-white p-5" aria-labelledby="fill-heading">
                    <h2 id="fill-heading" class="font-semibold text-ink">{{ __('Role filled?') }}</h2>
                    <p class="mt-1 text-sm text-muted">{{ __('Takes it off the job board. Applicants keep their status pages.') }}</p>
                    <form method="POST" action="{{ route('jobs.close', $job) }}" class="mt-4 space-y-3" data-confirm="{{ __('Mark this role as filled?') }}" data-confirm-action="{{ __('Mark as filled') }}">
                        @csrf
                        @if ($canReview && $job->apply_method === 'platform')
                            <x-ui.checkbox name="notify_others" :label="__('Tell applicants still waiting that the role is filled (by SMS)')" />
                        @endif
                        <x-ui.button type="submit" variant="secondary" icon="circle-check">{{ __('Mark as filled') }}</x-ui.button>
                    </form>
                </section>
            @elseif ($job->isFilled() || $job->isPastDeadline())
                <section class="rounded-2xl border border-line bg-white p-5" aria-labelledby="reopen-heading">
                    <h2 id="reopen-heading" class="font-semibold text-ink">{{ __('Open it again') }}</h2>
                    <p class="mt-1 text-sm text-muted">{{ __('Puts the role back on the job board.') }}</p>
                    <form method="POST" action="{{ route('jobs.reopen', $job) }}" class="mt-4 flex flex-wrap items-end gap-3">
                        @csrf
                        <x-ui.input name="closes_at" id="reopen-closes-at" type="date" :label="__('New closing date (optional)')" class="min-w-0 flex-1 basis-44" />
                        <x-ui.button type="submit" variant="secondary" icon="rotate-ccw">{{ __('Reopen') }}</x-ui.button>
                    </form>
                </section>
            @endif

            <section class="rounded-2xl border border-danger/20 bg-danger-50/40 p-5" aria-labelledby="danger-heading">
                <h2 id="danger-heading" class="font-semibold text-ink">{{ __('Delete') }}</h2>
                @if ($job->applications_count > 0)
                    <p class="mt-1 text-sm text-muted">{{ __('People have applied, so this role cannot be deleted. Mark it as filled instead.') }}</p>
                @else
                    <p class="mt-1 text-sm text-muted">{{ __('Nobody has applied yet. Deleting removes it for good.') }}</p>
                    <form method="POST" action="{{ route('jobs.destroy', $job) }}" class="mt-4" data-confirm="{{ __('Delete this job for good?') }}" data-confirm-action="{{ __('Delete job') }}" data-confirm-tone="danger">
                        @csrf
                        @method('DELETE')
                        <x-ui.button type="submit" variant="danger" icon="trash-2">{{ __('Delete job') }}</x-ui.button>
                    </form>
                @endif
            </section>
        </div>
    @endif
</x-layouts.app>
