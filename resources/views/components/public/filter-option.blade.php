@props(['href', 'active' => false, 'count' => null, 'icon' => null])
{{-- A single-choice filter link with its result count (Tripadvisor / Dovetail category lists). --}}
<a href="{{ $href }}" @if ($active) aria-current="true" @endif {{ $attributes->class([
    '-mx-3 flex min-h-11 items-center gap-2.5 rounded-xl px-3 text-sm transition-colors',
    'bg-brand-50 font-semibold text-brand-800' => $active,
    'font-medium text-ink hover:bg-chip' => ! $active,
]) }}>
    @if ($icon)
        <x-ui.icon :name="$icon" size="size-4" @class(['shrink-0', 'text-brand-700' => $active, 'text-muted' => ! $active]) />
    @endif
    <span class="min-w-0 flex-1 truncate">{{ $slot }}</span>
    @if ($count !== null)
        <span @class(['shrink-0 text-xs tabular', 'text-brand-700' => $active, 'text-muted' => ! $active])>{{ number_format((int) $count) }}</span>
    @endif
    @if ($active)
        <x-ui.icon name="check" size="size-4" class="shrink-0 text-brand-700" />
    @endif
</a>
