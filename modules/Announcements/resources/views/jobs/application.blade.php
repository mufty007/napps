@php
    use Modules\Announcements\Models\JobApplication;

    $tz = config('app.timezone');
    $steps = [
        JobApplication::NEW => __('Application sent'),
        JobApplication::SHORTLISTED => __('Shortlisted'),
        JobApplication::INTERVIEW => __('Interview'),
        JobApplication::OFFERED => __('Offer'),
        JobApplication::HIRED => __('Hired'),
    ];
    $order = array_keys($steps);
    $reached = array_search($application->status, $order, true);
    $ended = in_array($application->status, [JobApplication::REJECTED, JobApplication::WITHDRAWN], true);

    $items = [];
    foreach ($order as $i => $key) {
        $items[] = [
            'title' => $steps[$key],
            'state' => $ended ? ($i === 0 ? 'done' : 'next') : ($reached === false ? 'next' : ($i < $reached ? 'done' : ($i === $reached ? 'current' : 'next'))),
            'meta' => $i === 0 ? $application->created_at->timezone($tz)->translatedFormat('j M Y, g:i a') : null,
        ];
    }
@endphp
<x-layouts.public :title="__('Your application')">
    <div class="mx-auto max-w-xl px-4 pt-8 pb-16 sm:px-6 sm:pt-12">
        @if (session('applied'))
            <div class="text-center" data-enter>
                <span class="mx-auto flex size-16 items-center justify-center rounded-full bg-brand-600 text-white shadow-float" x-pop><x-ui.icon name="check" size="size-8" stroke-width="2.5" /></span>
                <h1 class="mt-5 text-3xl font-bold tracking-tight text-ink">{{ __('Application sent') }}</h1>
                <p class="mt-2 text-base text-muted">{{ __('We texted your reference to :phone. Keep this page: it shows where your application is.', ['phone' => \App\Support\PhoneNumber::mask($application->phone)]) }}</p>
            </div>
        @else
            <div data-enter>
                <p class="kicker">{{ __('Your application') }}</p>
                <h1 class="mt-2 text-3xl font-bold tracking-tight text-ink">{{ __('Hello, :name', ['name' => Str::before($application->name, ' ')]) }}</h1>
            </div>
        @endif

        <section class="mt-8 overflow-hidden rounded-3xl border border-line bg-white shadow-card">
            <div class="flex items-center gap-4 border-b border-line p-5">
                @include('announcements::jobs.partials.logo', ['job' => $job])
                <div class="min-w-0 flex-1">
                    <p class="truncate font-semibold text-ink">{{ $job->title }}</p>
                    <p class="truncate text-sm text-muted">{{ $job->employerName() }}</p>
                </div>
                <x-ui.badge :tone="$application->statusTone()">{{ $application->statusLabel() }}</x-ui.badge>
            </div>

            <dl class="grid grid-cols-2 gap-4 border-b border-line p-5 text-sm">
                <div>
                    <dt class="text-muted">{{ __('Reference') }}</dt>
                    <dd class="mt-0.5 font-mono text-base font-semibold tracking-wider text-ink">{{ $application->reference }}</dd>
                </div>
                <div>
                    <dt class="text-muted">{{ __('Applied') }}</dt>
                    <dd class="mt-0.5 font-medium text-ink">{{ $application->created_at->timezone($tz)->translatedFormat('j M Y') }}</dd>
                </div>
            </dl>

            <div class="p-5">
                <p @class([
                    'rounded-2xl p-4 text-sm font-medium',
                    'bg-brand-50 text-brand-800' => in_array($application->status, [JobApplication::SHORTLISTED, JobApplication::INTERVIEW, JobApplication::OFFERED, JobApplication::HIRED], true),
                    'bg-chip text-ink' => ! in_array($application->status, [JobApplication::SHORTLISTED, JobApplication::INTERVIEW, JobApplication::OFFERED, JobApplication::HIRED], true),
                ]) role="status">{{ $application->applicantMessage() }}</p>

                @unless ($ended)
                    <x-ui.timeline :items="$items" class="mt-6" />
                @endunless
            </div>
        </section>

        <div class="mt-6 flex flex-wrap gap-2">
            <x-ui.button :href="route('jobs.show', $job)" variant="secondary" icon="briefcase" class="flex-1">{{ __('View the job') }}</x-ui.button>
            <x-ui.button :href="route('jobs.index')" variant="secondary" icon="search" class="flex-1">{{ __('More jobs') }}</x-ui.button>
        </div>

        @if ($application->isActive())
            <form method="POST" action="{{ $application->withdrawUrl() }}" class="mt-8 text-center"
                data-confirm="{{ __('Withdraw your application? The school will no longer consider you for this role.') }}" data-confirm-action="{{ __('Withdraw') }}" data-confirm-tone="danger">
                @csrf
                <button type="submit" class="inline-flex min-h-11 items-center gap-1.5 rounded-xl px-3 text-sm font-semibold text-danger hover:bg-danger-50">
                    <x-ui.icon name="undo-2" size="size-4" />{{ __('Withdraw application') }}
                </button>
            </form>
        @endif

        <p class="mt-8 flex items-start gap-2 text-xs leading-relaxed text-muted">
            <x-ui.icon name="lock" size="size-4" class="mt-0.5" />
            {{ __('This page is private to you. Anyone with the link can see it, so do not share it.') }}
        </p>
    </div>
</x-layouts.public>
