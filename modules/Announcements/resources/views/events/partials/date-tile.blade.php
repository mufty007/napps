{{-- Calendar-page date: "DEC / 06". $size: sm | md | lg --}}
@php
    $start = $event->localStart();
    $size ??= 'md';
    $box = match ($size) {
        'sm' => 'w-12 py-1.5',
        'lg' => 'w-16 py-2.5',
        default => 'w-14 py-2',
    };
    $day = match ($size) {
        'sm' => 'text-lg',
        'lg' => 'text-3xl',
        default => 'text-2xl',
    };
@endphp
<span class="flex shrink-0 flex-col items-center rounded-2xl border border-line bg-white text-center shadow-sm {{ $box }} {{ $class ?? '' }}" aria-hidden="true">
    <span class="text-[11px] font-bold uppercase tracking-[0.12em] {{ $event->isCancelled() ? 'text-danger' : 'text-brand-700' }}">{{ $start->format('M') }}</span>
    <span class="{{ $day }} font-bold leading-none tracking-tight text-ink tabular">{{ $start->format('j') }}</span>
    @if ($size !== 'sm')
        <span class="mt-0.5 text-[10px] font-semibold uppercase tracking-wider text-muted">{{ $start->format('D') }}</span>
    @endif
</span>
