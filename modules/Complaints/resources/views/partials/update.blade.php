{{-- One entry on a complaint thread: a message bubble (reply, note, outcome) or a one-line event. --}}
@use('Modules\Complaints\Enums\ComplaintLevel')
@use('Modules\Complaints\Enums\ComplaintStatus')
@use('Modules\Complaints\Enums\UpdateType')
@php
    $meta = $update->meta ?? [];
    $name = $update->author?->name ?? __('NAPPS');
    $fromSchool = ($meta['side'] ?? null) === 'school'
        || ($update->user_id !== null && $update->user_id === $complaint->opened_by && $update->type !== UpdateType::Note);
    $event = match ($update->type) {
        UpdateType::Escalated => __(':name escalated it from the :from to the :to.', [
            'name' => $name,
            'from' => mb_strtolower(ComplaintLevel::tryFrom($meta['from'] ?? '')?->handlerLabel() ?? ''),
            'to' => mb_strtolower(ComplaintLevel::tryFrom($meta['to'] ?? '')?->handlerLabel() ?? ''),
        ]),
        UpdateType::Assigned => isset($meta['lawyer_id'])
            ? __(':name passed it to :lawyer.', ['name' => $name, 'lawyer' => $meta['name'] ?? __('a lawyer')])
            : __(':name is handling this complaint.', ['name' => $name]),
        UpdateType::Status => __(':name set it to “:status”.', ['name' => $name, 'status' => ComplaintStatus::tryFrom($meta['to'] ?? '')?->label() ?? '']),
        UpdateType::Reopened => __(':name reopened it.', ['name' => $name]),
        UpdateType::Withdrawn => __(':name withdrew it.', ['name' => $name]),
        UpdateType::Feedback => ($meta['satisfied'] ?? false)
            ? __(':name said the outcome worked for the school.', ['name' => $name])
            : __(':name said the outcome did not solve the problem.', ['name' => $name]),
        default => null,
    };
    $tone = match ($update->type) {
        UpdateType::Escalated => 'bg-gold-50 text-gold',
        UpdateType::Resolved, UpdateType::Feedback => 'bg-naija-50 text-naija-700',
        UpdateType::Withdrawn => 'bg-chip text-muted',
        default => 'bg-brand-50 text-brand-700',
    };
@endphp

<li class="relative flex gap-3" @if ($last) id="last-update" @endif>
    @if ($update->type === UpdateType::Reply || $update->type === UpdateType::Note)
        <span class="relative z-10 shrink-0"><x-ui.avatar :user="$update->author ?? $complaint->opener" class="!size-10" /></span>
        <div @class([
            'min-w-0 flex-1 rounded-2xl border px-4 py-3',
            'border-gold-200 bg-gold-50/70' => $update->internal,
            'border-line bg-white' => ! $update->internal && $fromSchool,
            'border-brand-100 bg-brand-50/50' => ! $update->internal && ! $fromSchool,
        ])>
            <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-sm">
                <span class="font-semibold text-ink">{{ $name }}</span>
                @if ($update->internal)
                    <x-ui.badge tone="warning"><x-ui.icon name="lock-keyhole" size="size-3" />{{ __('Internal note') }}</x-ui.badge>
                @elseif ($fromSchool)
                    <span class="text-xs text-muted">{{ $complaint->school?->name }}</span>
                @else
                    <x-ui.badge tone="brand">{{ __('NAPPS') }}</x-ui.badge>
                @endif
                <time class="ml-auto text-xs text-placeholder" datetime="{{ $update->created_at->toIso8601String() }}" title="{{ $update->created_at->format('j M Y, g:i a') }}">{{ $update->created_at->diffForHumans() }}</time>
            </div>
            <div class="mt-1.5 whitespace-pre-line text-[15px] leading-relaxed text-ink [overflow-wrap:anywhere]">{{ $update->body }}</div>
            @if ($update->media->isNotEmpty())
                <div class="mt-3">@include('complaints::partials.files', ['media' => $update->media, 'complaint' => $complaint])</div>
            @endif
        </div>
    @elseif ($update->type === UpdateType::Resolved)
        <span class="relative z-10 grid size-10 shrink-0 place-items-center rounded-full bg-naija text-white ring-4 ring-canvas"><x-ui.icon name="circle-check" size="size-5" /></span>
        <div class="min-w-0 flex-1 rounded-2xl border border-naija/25 bg-naija-50 px-4 py-3">
            <div class="flex flex-wrap items-center gap-x-2 text-sm">
                <span class="font-semibold text-naija-700">{{ __(':name resolved it', ['name' => $name]) }}</span>
                <time class="ml-auto text-xs text-muted" datetime="{{ $update->created_at->toIso8601String() }}">{{ $update->created_at->diffForHumans() }}</time>
            </div>
            <p class="mt-1.5 whitespace-pre-line text-[15px] leading-relaxed text-ink">{{ $update->body }}</p>
        </div>
    @else
        <span class="relative z-10 grid size-10 shrink-0 place-items-center rounded-full ring-4 ring-canvas {{ $tone }}"><x-ui.icon :name="$update->type->icon()" size="size-4" /></span>
        <div class="min-w-0 flex-1 pt-2">
            <p class="text-sm text-ink">
                {{ $event }}
                <time class="ml-1 text-xs text-placeholder" datetime="{{ $update->created_at->toIso8601String() }}" title="{{ $update->created_at->format('j M Y, g:i a') }}">{{ $update->created_at->diffForHumans() }}</time>
            </p>
            @if (filled($update->body))
                <p class="mt-1.5 whitespace-pre-line rounded-xl bg-white px-3.5 py-2.5 text-sm text-muted ring-1 ring-line">{{ $update->body }}</p>
            @endif
        </div>
    @endif
</li>
