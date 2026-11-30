{{--
    Event artwork: the cover photo when there is one, otherwise a generated
    panel in the kind's colour with its icon, so a grid never looks empty.
    $event, $class (sizing/rounding), $eager (above the fold: load at once).
--}}
@php
    $cover = $event->coverUrl();
    $tone = match ($event->kindTone()) {
        'sky' => 'from-sky to-ink-700',
        'gold' => 'from-accent-500 to-gold',
        'ink' => 'from-ink-600 to-ink',
        'forest' => 'from-forest-700 to-forest',
        default => 'from-brand-500 to-forest',
    };
@endphp
<div class="relative overflow-hidden bg-chip {{ $class ?? '' }}">
    @if ($cover)
        <img src="{{ $cover }}" alt="" @class(['absolute inset-0 size-full object-cover', 'grayscale' => $event->isCancelled()])
            @if ($eager ?? false) fetchpriority="high" @else loading="lazy" @endif decoding="async">
    @else
        <div @class(['absolute inset-0 bg-linear-to-br', $tone, 'grayscale' => $event->isCancelled()]) aria-hidden="true">
            <div class="absolute inset-0 bg-[radial-gradient(rgb(255_255_255/0.16)_1px,transparent_1px)] bg-size-[14px_14px]"></div>
            <div class="absolute -right-6 -bottom-8 text-white/15">
                <x-ui.icon :name="$event->kindIcon()" size="size-44" stroke-width="1.25" />
            </div>
            <div class="absolute -top-16 -left-10 size-48 rounded-full bg-white/10 blur-2xl"></div>
        </div>
    @endif
</div>
