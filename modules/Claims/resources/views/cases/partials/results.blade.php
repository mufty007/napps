<div data-ajax-results>
    @php
        $link = fn (array $params) => route('claims.index', array_filter($params, fn ($v) => $v !== null && $v !== ''));
    @endphp

    <x-ui.status-tabs
        class="mb-4"
        :active="$status"
        :tabs="[
            'open' => ['label' => __('Open'), 'count' => $counts['open'], 'href' => $link(['status' => 'open', 'q' => $search]), 'ajax' => true],
            'closed' => ['label' => __('Closed'), 'count' => $counts['closed'], 'href' => $link(['status' => 'closed', 'q' => $search]), 'ajax' => true],
        ]"
    />

    @if ($stages !== [])
        <x-ui.status-tabs variant="pills" class="mb-4" :label="__('Filter by stage')" :active="$stage?->value ?? ''" :tabs="[
            '' => ['label' => __('All stages'), 'href' => $link(['status' => $status, 'q' => $search]), 'ajax' => true],
            ...collect($stages)->mapWithKeys(fn ($s) => [$s->value => [
                'label' => $s->label(),
                'count' => (int) ($stageCounts[$s->value] ?? 0),
                'href' => $link(['status' => $status, 'stage' => $s->value, 'q' => $search]),
                'ajax' => true,
            ]])->all(),
        ]" />
    @endif

    @if ($cases->isEmpty())
        <x-ui.card>
            @if ($search !== '' || $stage)
                <x-ui.empty-state icon="search" :title="__('No claims match')" :description="__('Try a different search or clear the stage filter.')">
                    <x-ui.button :href="route('claims.index', ['status' => $status])" variant="secondary" data-ajax-pill>{{ __('Clear filters') }}</x-ui.button>
                </x-ui.empty-state>
            @else
                <x-ui.empty-state
                    icon="scale"
                    :title="$status === 'closed' ? __('No closed claims') : __('No open claims')"
                    :description="__('When a school escalates a 90-day debt, the claim pack appears here.')"
                >
                    @if ($canOpen)
                        <x-ui.button :href="route('claims.create')" icon="plus">{{ __('Open a claim') }}</x-ui.button>
                    @endif
                </x-ui.empty-state>
            @endif
        </x-ui.card>
    @else
        <x-ui.table>
            <x-slot:toolbar><span class="font-semibold text-ink">{{ trans_choice(':count case|:count cases', $cases->total()) }}</span></x-slot:toolbar>
            <x-slot:head>
                <th scope="col">{{ __('Reference') }}</th>
                <th scope="col">{{ __('Debtor') }}</th>
                <th scope="col" class="hidden lg:table-cell">{{ __('School') }}</th>
                <th scope="col" class="text-right">{{ __('Amount') }}</th>
                <th scope="col">{{ __('Stage') }}</th>
                <th scope="col" class="hidden xl:table-cell">{{ __('Lawyer') }}</th>
                <th scope="col" class="hidden md:table-cell">{{ __('Next hearing') }}</th>
            </x-slot:head>
            @foreach ($cases as $case)
                @php $next = $case->nextHearing(); @endphp
                <tr>
                    <td class="whitespace-nowrap">
                        <a href="{{ route('claims.show', $case) }}" class="inline-flex min-h-11 items-center font-semibold tabular text-brand-700 hover:text-ink">{{ $case->reference }}</a>
                    </td>
                    <td class="max-w-[12rem]">
                        <span class="block truncate font-medium text-ink">{{ $case->debtor_name }}</span>
                        <span class="block truncate text-xs text-muted lg:hidden">{{ $case->school?->name }}</span>
                    </td>
                    <td class="hidden max-w-[14rem] truncate lg:table-cell">{{ $case->school?->name }}</td>
                    <td class="whitespace-nowrap text-right font-semibold tabular text-ink">{{ $case->amount() }}</td>
                    <td><x-ui.badge :tone="$case->stage->tone()">{{ $case->stage->label() }}</x-ui.badge></td>
                    <td class="hidden xl:table-cell">{{ $case->lawyer?->name ?? __('Unassigned') }}</td>
                    <td class="hidden whitespace-nowrap tabular md:table-cell">{{ $next ? $next->scheduled_at->format('j M, g:ia') : '—' }}</td>
                </tr>
            @endforeach
            <x-slot:footer>{{ $cases->links() }}</x-slot:footer>
        </x-ui.table>
    @endif
</div>
