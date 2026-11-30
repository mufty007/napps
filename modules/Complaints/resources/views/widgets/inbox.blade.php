{{-- Dashboard card for executives, the secretariat and the legal panel. Fed by Modules\Complaints\Support\ComplaintsWidget. --}}
@php $o = $complaintsOverview; @endphp
<div class="mt-6" x-reveal>
    <x-ui.card :title="__('Complaints from schools')" :description="__('Waiting on you, most urgent first.')">
        <x-slot:actions>
            <x-ui.button :href="route('complaints.index')" variant="ghost" size="sm" icon-right="arrow-right">{{ __('Open') }}</x-ui.button>
        </x-slot:actions>
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-ui.stat :label="__('Waiting on you')" :value="$o['waiting']" icon="inbox" :href="route('complaints.index')" />
            <x-ui.stat :label="__('Urgent')" :value="$o['urgent']" icon="siren" />
            <x-ui.stat :label="__('No reply in :hours h', ['hours' => \Modules\Complaints\Models\Complaint::RESPONSE_HOURS])" :value="$o['overdue']" icon="clock-alert" />
            <x-ui.stat :label="__('Resolved in 30 days')" :value="$o['resolved']" icon="circle-check" :href="route('complaints.index', ['tab' => 'closed'])" />
        </div>
        @if ($o['latest']->isNotEmpty())
            <ul class="-mx-5 -mb-5 mt-5 divide-y divide-line border-t border-line">
                @foreach ($o['latest'] as $complaint)
                    <li>
                        <a href="{{ route('complaints.show', $complaint) }}" class="flex items-center gap-3 px-5 py-3 hover:bg-surface">
                            <span @class(['grid size-9 shrink-0 place-items-center rounded-xl', 'bg-danger-50 text-danger' => $complaint->urgent, 'bg-brand-50 text-brand-700' => ! $complaint->urgent])>
                                <x-ui.icon :name="$complaint->category->icon()" size="size-4" />
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block truncate text-sm font-semibold text-ink">{{ $complaint->subject }}</span>
                                <span class="block truncate text-xs text-muted">{{ $complaint->school?->name }} · {{ $complaint->level->label() }}</span>
                            </span>
                            <x-ui.badge :tone="$complaint->status->tone()" dot class="hidden sm:inline-flex">{{ $complaint->status->label() }}</x-ui.badge>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-ui.card>
</div>
