@php
    $link = fn (array $params) => route('complaints.index', array_filter([
        'tab' => $tab,
        'q' => $search ?: null,
        'category' => $category?->value,
        'level' => $level?->value,
        ...$params,
    ], fn ($v) => $v !== null && $v !== ''));

    $tabLabels = [
        'action' => ['label' => __('Needs us'), 'icon' => 'inbox'],
        'open' => ['label' => $schoolSide ? __('Open') : __('All open'), 'icon' => 'circle-dot'],
        'closed' => ['label' => __('Closed'), 'icon' => 'circle-check'],
    ];
    $filtered = $search !== '' || $category || $level;
@endphp

<x-layouts.app :title="__('Complaints')">
    <x-ui.page-header
        :eyebrow="$schoolSide ? __('Help from NAPPS') : __('Association')"
        :title="$schoolSide ? __('Complaints & help') : __('Complaints from schools')"
        :description="$schoolSide
            ? __('Tell the association about a problem. Your chapter answers first; you can escalate to the state or the legal panel at any time.')
            : __('Answer schools quickly, escalate what you cannot settle, and close the loop. New complaints should get a reply within :hours hours.', ['hours' => \Modules\Complaints\Models\Complaint::RESPONSE_HOURS])"
    >
        @if ($canCreate)
            <x-slot:actions>
                <x-ui.button :href="route('complaints.create')" variant="brand" icon="plus">{{ __('New complaint') }}</x-ui.button>
            </x-slot:actions>
        @endif
    </x-ui.page-header>

    @if (! $schoolSide && $overdue > 0)
        <x-ui.alert tone="warning" class="mb-5">
            {{ trans_choice(':count complaint has waited more than :hours hours for a first reply.|:count complaints have waited more than :hours hours for a first reply.', $overdue, ['hours' => \Modules\Complaints\Models\Complaint::RESPONSE_HOURS]) }}
        </x-ui.alert>
    @endif

    <div class="mb-4 flex flex-col gap-3">
        <x-ui.status-tabs variant="segmented" :label="__('Complaint lists')" :active="$tab" :tabs="collect($tabs)->mapWithKeys(fn ($key) => [$key => [
            ...$tabLabels[$key],
            'count' => $counts[$key],
            'href' => $link(['tab' => $key, 'page' => null]),
        ]])->all()" />

        <form method="GET" action="{{ route('complaints.index') }}" data-auto-submit class="grid gap-2 sm:grid-cols-[minmax(0,1fr)_14rem_11rem]" role="search">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <label class="relative block">
                <span class="sr-only">{{ __('Search complaints') }}</span>
                <x-ui.icon name="search" size="size-4" class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-placeholder" />
                <input type="search" name="q" value="{{ $search }}" placeholder="{{ $schoolSide ? __('Search reference or subject') : __('Reference, subject or school') }}"
                    class="field min-h-11 pl-10" autocomplete="off">
            </label>
            <label class="block">
                <span class="sr-only">{{ __('Category') }}</span>
                <select name="category" class="field min-h-11 pr-10">
                    <option value="">{{ __('All topics') }}</option>
                    @foreach (\Modules\Complaints\Enums\ComplaintCategory::cases() as $option)
                        <option value="{{ $option->value }}" @selected($category === $option)>{{ $option->label() }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block">
                <span class="sr-only">{{ __('Handled by') }}</span>
                <select name="level" class="field min-h-11 pr-10">
                    <option value="">{{ __('Any level') }}</option>
                    @foreach (\Modules\Complaints\Enums\ComplaintLevel::cases() as $option)
                        <option value="{{ $option->value }}" @selected($level === $option)>{{ $option->label() }}</option>
                    @endforeach
                </select>
            </label>
        </form>
    </div>

    @if ($complaints->isEmpty())
        <x-ui.card>
            @if ($filtered)
                <x-ui.empty-state icon="search" :title="__('No complaints match')" :description="__('Try another word or clear the filters.')">
                    <x-ui.button :href="route('complaints.index', ['tab' => $tab])" variant="secondary">{{ __('Clear filters') }}</x-ui.button>
                </x-ui.empty-state>
            @elseif ($tab === 'action')
                <x-ui.empty-state icon="circle-check" :title="__('Nothing waiting for you')" :description="__('New complaints at your level, and ones you are handling, appear here.')" />
            @elseif ($tab === 'closed')
                <x-ui.empty-state icon="archive" :title="__('No closed complaints yet')" :description="__('Resolved and withdrawn complaints are kept here.')" />
            @else
                <x-ui.empty-state icon="message-square-warning"
                    :title="$schoolSide ? __('No open complaints') : __('No open complaints from schools')"
                    :description="$schoolSide ? __('Having trouble with a regulator, a parent, a landlord or anything else? Tell the association and they will help.') : __('When a school files a complaint, it appears here.')">
                    @if ($canCreate)
                        <x-ui.button :href="route('complaints.create')" variant="brand" icon="plus">{{ __('New complaint') }}</x-ui.button>
                    @endif
                </x-ui.empty-state>
            @endif
        </x-ui.card>
    @else
        <div class="overflow-hidden rounded-2xl border border-line bg-white">
            <div class="flex items-center justify-between gap-3 border-b border-line bg-surface px-4 py-2.5 text-sm text-muted sm:px-5">
                <span><span class="font-semibold text-ink tabular">{{ number_format($complaints->total()) }}</span> {{ trans_choice('complaint|complaints', $complaints->total()) }}</span>
                <span class="hidden sm:inline">{{ __('Urgent first, then most recent activity') }}</span>
            </div>
            <ul class="divide-y divide-line">
                @foreach ($complaints as $complaint)
                    @include('complaints::partials.row', ['complaint' => $complaint, 'schoolSide' => $schoolSide])
                @endforeach
            </ul>
            @if ($complaints->hasPages())
                <div class="border-t border-line px-4 py-3 sm:px-5">{{ $complaints->links() }}</div>
            @endif
        </div>
    @endif
</x-layouts.app>
