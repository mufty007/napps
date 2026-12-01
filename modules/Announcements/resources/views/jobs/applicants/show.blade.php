@php
    use App\Support\PhoneNumber;
    use Modules\Announcements\Models\JobApplication;

    $tz = config('app.timezone');
    $cv = $application->getFirstMedia('cv');
    $whatsapp = 'https://wa.me/'.ltrim($application->phone, '+');
    $withdrawn = $application->status === JobApplication::WITHDRAWN;

    $events = $history->map(function ($entry) use ($tz) {
        $status = $entry->properties['attributes']['status'] ?? null;
        $title = match ($entry->description) {
            'created' => __('Applied'),
            'applicant notified' => __('Applicant told by SMS'),
            default => $status ? __('Moved to :status', ['status' => JobApplication::statusLabels()[$status] ?? $status]) : __('Updated'),
        };
        $who = $entry->causer?->name ?? ($entry->description === 'created' ? null : __('the applicant'));

        return [
            'title' => $title,
            'meta' => trim(($who ? $who.' · ' : '').$entry->created_at->timezone($tz)->translatedFormat('j M, g:i a')),
            'state' => 'done',
        ];
    })->all();
@endphp
<x-layouts.app :title="$application->name.' · '.$job->title">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('jobs.applicants', $job) }}" class="-ml-2 inline-flex min-h-11 items-center gap-1.5 rounded-xl px-2 text-sm font-semibold text-muted hover:bg-chip hover:text-ink">
            <x-ui.icon name="arrow-left" size="size-4" /> {{ __('All applicants') }}
        </a>
        @if ($position)
            <nav class="flex items-center gap-1" aria-label="{{ __('Other applicants') }}">
                <span class="px-2 text-sm text-muted tabular">{{ __(':n of :total', ['n' => $position, 'total' => $total]) }}</span>
                @if ($previous)
                    <a href="{{ route('jobs.applicants.show', [$job, $previous]) }}" class="inline-flex size-11 items-center justify-center rounded-xl border border-line bg-white text-ink hover:bg-chip" aria-label="{{ __('Previous applicant') }}"><x-ui.icon name="chevron-left" size="size-5" /></a>
                @endif
                @if ($next)
                    <a href="{{ route('jobs.applicants.show', [$job, $next]) }}" class="inline-flex size-11 items-center justify-center rounded-xl border border-line bg-white text-ink hover:bg-chip" aria-label="{{ __('Next applicant') }}"><x-ui.icon name="chevron-right" size="size-5" /></a>
                @endif
            </nav>
        @endif
    </div>

    <header class="rounded-3xl border border-line bg-white p-5 sm:p-6" data-enter>
        <div class="flex flex-wrap items-start gap-4">
            <span class="flex size-14 shrink-0 items-center justify-center rounded-2xl bg-brand-50 text-lg font-bold text-brand-700" aria-hidden="true">{{ $application->initials() }}</span>
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="text-2xl font-bold tracking-tight text-ink">{{ $application->name }}</h1>
                    <x-ui.badge :tone="$application->statusTone()" dot>{{ $application->statusLabel() }}</x-ui.badge>
                </div>
                <p class="mt-1 text-sm text-muted">
                    {{ __('Applied :when for :role', ['when' => $application->created_at->diffForHumans(), 'role' => $job->title]) }}
                    · <span class="font-mono">{{ $application->reference }}</span>
                </p>
            </div>
        </div>
        <div class="mt-5 flex flex-wrap gap-2">
            <x-ui.button :href="'tel:'.$application->phone" icon="phone" data-no-nav>{{ __('Call') }}</x-ui.button>
            <x-ui.button :href="$whatsapp" variant="secondary" icon="message-circle" target="_blank" rel="noopener" data-no-nav>WhatsApp</x-ui.button>
            @if ($application->email)
                <x-ui.button :href="'mailto:'.$application->email" variant="secondary" icon="mail" data-no-nav>{{ __('Email') }}</x-ui.button>
            @endif
            @if ($cv)
                <x-ui.button :href="route('jobs.applicants.cv', [$job, $application])" variant="secondary" icon="download" data-no-nav>{{ __('Download CV') }}</x-ui.button>
            @endif
        </div>
    </header>

    <div class="mt-6 grid gap-6 lg:grid-cols-[minmax(0,1fr)_21rem]">
        <div class="min-w-0 space-y-6">
            <x-ui.card :title="__('Details')">
                <dl class="grid gap-x-6 gap-y-4 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-muted">{{ __('Phone') }}</dt>
                        <dd class="mt-0.5 font-medium text-ink"><a href="tel:{{ $application->phone }}" class="hover:text-brand-700" data-no-nav>{{ PhoneNumber::format($application->phone) }}</a></dd>
                    </div>
                    <div>
                        <dt class="text-muted">{{ __('Email') }}</dt>
                        <dd class="mt-0.5 break-all font-medium text-ink">{{ $application->email ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted">{{ __('Lives in') }}</dt>
                        <dd class="mt-0.5 font-medium text-ink">{{ $application->location ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted">{{ __('Highest qualification') }}</dt>
                        <dd class="mt-0.5 font-medium text-ink">{{ $application->qualificationLabel() ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted">{{ __('Experience') }}</dt>
                        <dd class="mt-0.5 font-medium text-ink">{{ $application->experienceLabel() ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted">{{ __('Applied') }}</dt>
                        <dd class="mt-0.5 font-medium text-ink">{{ $application->created_at->timezone($tz)->translatedFormat('j M Y, g:i a') }}</dd>
                    </div>
                </dl>
            </x-ui.card>

            <x-ui.card :title="__('Their note')">
                <p class="text-base leading-relaxed whitespace-pre-line text-ink-700">{{ $application->cover_note }}</p>
            </x-ui.card>

            <x-ui.card :title="__('CV')">
                @if ($cv)
                    <a href="{{ route('jobs.applicants.cv', [$job, $application]) }}" data-no-nav class="group flex items-center gap-3 rounded-2xl border border-line p-3 pr-4 transition hover:border-brand-200 hover:bg-canvas">
                        <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-700"><x-ui.icon name="file-text" /></span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-sm font-semibold text-ink">{{ $cv->name }}</span>
                            <span class="block text-xs text-muted uppercase">{{ pathinfo($cv->file_name, PATHINFO_EXTENSION) }} · {{ $cv->human_readable_size }}</span>
                        </span>
                        <x-ui.icon name="download" size="size-5" class="text-muted group-hover:text-brand-700" />
                        <span class="sr-only">{{ __('Download CV') }}</span>
                    </a>
                @else
                    <p class="text-sm text-muted">{{ __('No CV attached. Call or WhatsApp them to ask for one.') }}</p>
                @endif
            </x-ui.card>

            @if ($events)
                <x-ui.card :title="__('History')">
                    <x-ui.timeline :items="$events" />
                </x-ui.card>
            @endif
        </div>

        <div class="space-y-6 lg:sticky lg:top-24 lg:self-start">
            <x-ui.card :title="__('Stage')">
                @if ($withdrawn)
                    <p class="text-sm text-muted">{{ __('The applicant withdrew :when. They can apply again while the role is open.', ['when' => $application->status_changed_at?->diffForHumans()]) }}</p>
                @else
                    <form method="POST" action="{{ route('jobs.applicants.update', [$job, $application]) }}" class="space-y-4"
                        x-data="{ status: @js(old('status', $application->status)), notifiable: @js(JobApplication::NOTIFIABLE) }">
                        @csrf
                        @method('PUT')
                        <fieldset>
                            <legend class="sr-only">{{ __('Move to') }}</legend>
                            <div class="space-y-1.5">
                                @foreach (JobApplication::statusLabels() as $key => $label)
                                    @continue($key === JobApplication::WITHDRAWN)
                                    <label class="flex min-h-11 cursor-pointer items-center gap-3 rounded-xl border border-line px-3 has-checked:border-brand-600 has-checked:bg-brand-50/60 has-focus-visible:ring-2 has-focus-visible:ring-brand-600">
                                        <input type="radio" name="status" value="{{ $key }}" x-model="status" class="size-5 border-line text-brand-600 focus:ring-0">
                                        <span class="flex-1 text-sm font-medium text-ink">{{ $label }}</span>
                                        @if ($key === $application->status) <span class="text-xs text-muted">{{ __('Now') }}</span> @endif
                                    </label>
                                @endforeach
                            </div>
                            @error('status') <p class="mt-1 text-sm font-medium text-danger">{{ $message }}</p> @enderror
                        </fieldset>

                        <div x-show="notifiable.includes(status)" x-cloak class="space-y-3 rounded-2xl bg-canvas p-3">
                            <x-ui.checkbox name="notify" :label="__('Text the applicant about this')" :checked="true" />
                            <div class="space-y-1.5">
                                <label for="message" class="block text-sm font-medium text-ink">{{ __('Message (optional)') }}</label>
                                <textarea id="message" name="message" rows="3" maxlength="300" class="field min-h-11 py-2.5 text-sm"
                                    placeholder="{{ __('e.g. Interview on Tuesday at 10 am at the school. Bring your certificates.') }}">{{ old('message') }}</textarea>
                                @error('message') <p class="text-sm font-medium text-danger">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <x-ui.button type="submit" icon="check" class="w-full">{{ __('Save') }}</x-ui.button>
                    </form>
                @endif
            </x-ui.card>

            <x-ui.card :title="__('Private notes')" :description="__('Only people who manage this job see these.')">
                <form method="POST" action="{{ route('jobs.applicants.notes', [$job, $application]) }}" class="space-y-3">
                    @csrf
                    @method('PUT')
                    <label for="notes" class="sr-only">{{ __('Notes') }}</label>
                    <textarea id="notes" name="notes" rows="5" maxlength="5000" class="field min-h-11 py-2.5 text-sm" placeholder="{{ __('Interview impressions, references called, salary discussed…') }}">{{ old('notes', $application->notes) }}</textarea>
                    <x-ui.button type="submit" variant="secondary" class="w-full">{{ __('Save notes') }}</x-ui.button>
                </form>
            </x-ui.card>
        </div>
    </div>
</x-layouts.app>
