{{-- One complaint in the list (index). --}}
@php
    $overdue = $complaint->isOverdue();
    $who = $complaint->level === \Modules\Complaints\Enums\ComplaintLevel::Legal
        ? ($complaint->lawyer?->name ?? __('Awaiting a lawyer'))
        : ($complaint->handler?->name ?? $complaint->level->handlerLabel());
@endphp
<li class="relative flex gap-3 px-4 py-4 transition-colors hover:bg-surface sm:gap-4 sm:px-5">
    <span @class([
        'mt-0.5 grid size-10 shrink-0 place-items-center rounded-xl',
        'bg-danger-50 text-danger' => $complaint->urgent && $complaint->isOpen(),
        'bg-brand-50 text-brand-700' => ! ($complaint->urgent && $complaint->isOpen()),
    ])>
        <x-ui.icon :name="$complaint->category->icon()" size="size-5" />
    </span>

    <div class="min-w-0 flex-1">
        <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
            <a href="{{ route('complaints.show', $complaint) }}" class="min-w-0 truncate font-semibold text-ink after:absolute after:inset-0 hover:text-brand-700">
                {{ $complaint->subject }}
            </a>
            @if ($complaint->urgent && $complaint->isOpen())
                <x-ui.badge tone="danger">{{ __('Urgent') }}</x-ui.badge>
            @endif
            @if ($overdue)
                <x-ui.badge tone="warning">{{ __('No reply yet') }}</x-ui.badge>
            @endif
        </div>
        <p class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-0.5 text-sm text-muted">
            <span class="font-medium tabular text-ink/80">{{ $complaint->reference }}</span>
            @unless ($schoolSide)
                <span aria-hidden="true">·</span>
                <span class="max-w-[16rem] truncate">{{ $complaint->school?->name }}</span>
            @endunless
            <span aria-hidden="true">·</span>
            <span>{{ $complaint->category->label() }}</span>
        </p>
        <p class="mt-2 flex flex-wrap items-center gap-2 text-xs text-muted sm:hidden">
            <x-ui.badge :tone="$complaint->status->tone()" dot>{{ $complaint->status->label() }}</x-ui.badge>
            <span class="inline-flex items-center gap-1"><x-ui.icon :name="$complaint->level->icon()" size="size-3.5" />{{ $complaint->level->label() }}</span>
            <span>{{ $complaint->last_activity_at?->diffForHumans(short: true) }}</span>
        </p>
    </div>

    <div class="hidden shrink-0 flex-col items-end gap-1.5 text-right sm:flex">
        <x-ui.badge :tone="$complaint->status->tone()" dot>{{ $complaint->status->label() }}</x-ui.badge>
        <span class="inline-flex max-w-[14rem] items-center gap-1.5 truncate text-xs text-muted">
            <x-ui.icon :name="$complaint->level->icon()" size="size-3.5" />
            <span class="truncate">{{ $who }}</span>
        </span>
        <span class="inline-flex items-center gap-2 text-xs text-placeholder">
            @if ($complaint->replies_count)
                <span class="inline-flex items-center gap-1"><x-ui.icon name="message-circle" size="size-3.5" />{{ $complaint->replies_count }}</span>
            @endif
            <time datetime="{{ $complaint->last_activity_at?->toIso8601String() }}">{{ $complaint->last_activity_at?->diffForHumans() }}</time>
        </span>
    </div>
</li>
