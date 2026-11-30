{{-- Needs: $application, $documentRoute (route name taking [application, collection]) --}}
@php $school = $application->school; @endphp

<x-ui.card :title="__('School details')">
    <dl class="grid gap-x-6 gap-y-4 text-sm sm:grid-cols-2">
        <div class="sm:col-span-2">
            <dt class="text-muted">{{ __('School name') }}</dt>
            <dd class="mt-0.5 font-semibold text-ink">{{ $school->name }}</dd>
        </div>
        <div>
            <dt class="text-muted">{{ __('CAC / registration number') }}</dt>
            <dd class="mt-0.5 font-semibold text-ink">{{ $school->registration_number }}</dd>
        </div>
        <div>
            <dt class="text-muted">{{ __('Ministry approval number') }}</dt>
            <dd class="mt-0.5 font-semibold text-ink">
                @if ($school->ministry_approval_number)
                    {{ $school->ministry_approval_number }}
                @else
                    <x-ui.badge tone="warning">{{ __('Not provided') }}</x-ui.badge>
                @endif
            </dd>
        </div>
        <div>
            <dt class="text-muted">{{ __('Levels') }}</dt>
            <dd class="mt-0.5 font-semibold capitalize text-ink">{{ collect($school->levels)->implode(', ') ?: '—' }}</dd>
        </div>
        <div>
            <dt class="text-muted">{{ __('Pupils') }}</dt>
            <dd class="mt-0.5 font-semibold text-ink tabular">{{ number_format((int) $school->pupil_count) }}</dd>
        </div>
        <div>
            <dt class="text-muted">{{ __('Chapter') }}</dt>
            <dd class="mt-0.5 font-semibold text-ink">{{ $school->chapter?->name }}, {{ $school->state?->name }}</dd>
        </div>
        <div>
            <dt class="text-muted">{{ __('Local government area') }}</dt>
            <dd class="mt-0.5 font-semibold text-ink">{{ $school->lga ?: '—' }}</dd>
        </div>
        <div class="sm:col-span-2">
            <dt class="text-muted">{{ __('Address') }}</dt>
            <dd class="mt-0.5 font-semibold text-ink">
                {{ $school->address }}
                @if ($school->latitude && $school->longitude)
                    <a href="https://www.google.com/maps?q={{ $school->latitude }},{{ $school->longitude }}" target="_blank" rel="noopener" class="mt-1 flex min-h-11 items-center gap-1.5 font-semibold text-brand-700 hover:text-ink">
                        <x-ui.icon name="map-pin" size="size-4" /> {{ __('Open GPS location in Maps') }}
                    </a>
                @endif
            </dd>
        </div>
        <div>
            <dt class="text-muted">{{ __('School phone') }}</dt>
            <dd class="mt-0.5 font-semibold text-ink">{{ \App\Support\PhoneNumber::format($school->phone) }}</dd>
        </div>
        <div>
            <dt class="text-muted">{{ __('School email') }}</dt>
            <dd class="mt-0.5 font-semibold text-ink break-all">{{ $school->email ?: '—' }}</dd>
        </div>
    </dl>
</x-ui.card>

<x-ui.card :title="__('Documents')" :padding="false">
    <ul class="divide-y divide-line">
        @foreach (\Modules\Membership\Models\MembershipApplication::DOCUMENTS as $collection => [$label, $required])
            @php $media = $application->getFirstMedia($collection); @endphp
            <li class="flex min-h-14 flex-wrap items-center justify-between gap-3 px-5 py-3">
                <span class="flex min-w-0 items-center gap-3 text-sm">
                    <x-ui.icon :name="$media ? 'file-check' : 'file-x'" :class="$media ? 'text-brand-700' : 'text-muted'" />
                    <span class="min-w-0">
                        <span class="block font-medium text-ink">{{ __($label) }}</span>
                        @if ($media)
                            <span class="block truncate text-muted">{{ $media->file_name }} · {{ $media->human_readable_size }}</span>
                        @endif
                    </span>
                </span>
                @if ($media)
                    <x-ui.button :href="route($documentRoute, [$application, $collection])" variant="secondary" size="sm" icon="eye" target="_blank" rel="noopener">{{ __('Open') }}</x-ui.button>
                @else
                    <span class="text-sm text-muted">{{ $required ? __('Missing') : __('Not provided') }}</span>
                @endif
            </li>
        @endforeach
    </ul>
</x-ui.card>
