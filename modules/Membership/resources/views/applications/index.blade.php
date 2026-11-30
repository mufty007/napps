<x-layouts.app :title="__('Applications')">
    <x-ui.page-header
        :eyebrow="__('Membership')"
        :title="__('Membership applications')"
        :description="__('Chapters verify new schools; states approve them. Oldest waiting first.')"
    />

    <x-ui.status-tabs variant="pills" class="mb-6" :label="__('Application status')" :active="$status->value" :tabs="collect(\Modules\Membership\Enums\ApplicationStatus::cases())->mapWithKeys(fn ($tab) => [$tab->value => [
        'label' => $tab->shortLabel(),
        'count' => (int) ($counts[$tab->value] ?? 0),
        'href' => route('membership.applications.index', ['status' => $tab->value]),
    ]])->all()" />

    <x-ui.card :padding="$applications->isEmpty()">
        @if ($applications->isEmpty())
            <x-ui.empty-state
                icon="clipboard-check"
                :title="$status->isOpen() ? __('Nothing waiting for you') : __('No applications here yet')"
                :description="$status->isOpen() ? __('New applications from schools in your area appear here, and you get an SMS when one arrives.') : null"
            />
        @else
            <ul class="divide-y divide-line">
                @foreach ($applications as $application)
                    <li>
                        <a href="{{ route('membership.applications.show', $application) }}" class="flex min-h-16 flex-wrap items-center justify-between gap-x-4 gap-y-2 px-5 py-4 hover:bg-chip">
                            <span class="min-w-0 flex-1">
                                <span class="block truncate text-sm font-semibold text-ink">{{ $application->school->name }}</span>
                                <span class="block truncate text-sm text-muted">
                                    {{ $application->school->chapter?->name }}, {{ $application->school->state?->name }} · {{ $application->applicant->name }}
                                </span>
                            </span>
                            <span class="flex shrink-0 items-center gap-3 text-sm text-muted">
                                <span>{{ $application->reference() }}</span>
                                <span>{{ ($status->isOpen() ? $application->submitted_at : $application->updated_at)->diffForHumans() }}</span>
                                <x-ui.icon name="chevron-right" size="size-4" class="text-muted" />
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-ui.card>

    <div class="mt-6">{{ $applications->links() }}</div>
</x-layouts.app>
