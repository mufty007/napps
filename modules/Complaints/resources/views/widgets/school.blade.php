{{-- School dashboard card: the school's open complaints and a way to file one. Fed by Modules\Complaints\Support\ComplaintsWidget. --}}
@php $o = $complaintsOverview; @endphp
<div class="mt-6" x-reveal>
    <x-ui.card :title="__('Complaints & help')" :description="__('Problems you have raised with the association.')">
        <x-slot:actions>
            <x-ui.button :href="route('complaints.create')" variant="soft" size="sm" icon="plus">{{ __('New') }}</x-ui.button>
        </x-slot:actions>
        @if ($o['latest']->isEmpty())
            <div class="flex flex-col items-start gap-3 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-sm text-muted">{{ __('Trouble with a regulator, a parent or a landlord? Your chapter can help, and the legal panel is there if you need it.') }}</p>
                <x-ui.button :href="route('complaints.create')" variant="secondary" size="sm" icon="message-square-warning" class="shrink-0">{{ __('Ask for help') }}</x-ui.button>
            </div>
        @else
            <ul class="-mx-5 -my-5 divide-y divide-line">
                @foreach ($o['latest'] as $complaint)
                    <li>
                        <a href="{{ route('complaints.show', $complaint) }}" class="flex items-center gap-3 px-5 py-3 hover:bg-surface">
                            <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-brand-50 text-brand-700"><x-ui.icon :name="$complaint->category->icon()" size="size-4" /></span>
                            <span class="min-w-0 flex-1">
                                <span class="block truncate text-sm font-semibold text-ink">{{ $complaint->subject }}</span>
                                <span class="block truncate text-xs text-muted">{{ $complaint->reference }} · {{ $complaint->level->handlerLabel() }}</span>
                            </span>
                            <x-ui.badge :tone="$complaint->status->tone()" dot>{{ $complaint->status->label() }}</x-ui.badge>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-ui.card>
</div>
