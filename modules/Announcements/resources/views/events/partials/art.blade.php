{{--
    Event artwork: the cover photo when there is one, otherwise a generated
    panel in the kind's colour with its icon, so a grid never looks empty.
    $event, $class (sizing/rounding), $eager (above the fold: load at once).
--}}
@php
    $cover = $event->coverUrl();
    $tone = match ($event->kindTone()) {
        'sky' => 'bg-sky',
        'gold' => 'bg-accent-600',
        'ink' => 'bg-ink-700',
        'forest' => 'bg-forest-700',
        default => 'bg-brand-700',
    };
@endphp
<div class="relative overflow-hidden bg-chip {{ $class ?? '' }}">
    @if ($cover)
        <img src="{{ $cover }}" alt="" @class(['absolute inset-0 size-full object-cover', 'grayscale' => $event->isCancelled()])
            @if ($eager ?? false) fetchpriority="high" @else loading="lazy" @endif decoding="async">
    @else
        <div @class(['absolute inset-0', $tone, 'grayscale' => $event->isCancelled()]) aria-hidden="true">
            <div class="absolute -right-6 -bottom-8 text-white/15">
                <x-ui.icon :name="$event->kindIcon()" size="size-44" stroke-width="1.25" />
            </div>
        </div>
    @endif
</div>
