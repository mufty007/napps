@props(['label', 'value' => 0, 'icon' => null, 'format' => null, 'hint' => null, 'href' => null, 'tone' => 'brand'])
{{-- Dashboard number tile. format: null | 'currency' | 'percent'. tone: brand | naija | gold | sky | danger --}}
@php
    $modifier = $format === 'currency' ? '.currency' : '';
    $tag = $href ? 'a' : 'div';
    $wells = [
        'brand' => 'bg-brand-50 text-brand-700',
        'naija' => 'bg-naija-50 text-naija-700',
        'gold' => 'bg-gold-50 text-gold',
        'sky' => 'bg-sky-50 text-sky',
        'danger' => 'bg-danger-50 text-danger',
    ];
    $well = $wells[$tone] ?? $wells['brand'];
@endphp

<{{ $tag }} @if ($href) href="{{ $href }}" @endif {{ $attributes->class([
    'group block rounded-2xl border border-line bg-white p-5',
    'transition-colors hover:border-brand-300' => $href,
]) }}>
    <div class="flex items-center justify-between gap-3">
        <p class="text-sm font-medium text-muted">{{ $label }}</p>
        @if ($icon)
            <span class="flex size-9 items-center justify-center rounded-xl {{ $well }}">
                <x-ui.icon :name="$icon" size="size-[18px]" />
            </span>
        @endif
    </div>
    <p class="mt-2 text-3xl font-bold tracking-tight text-ink tabular">
        @if (is_numeric($value))
            <span x-data x-count-up{{ $modifier }}="{{ $value }}">{{ $format === 'currency' ? '₦'.number_format((float) $value) : number_format((float) $value) }}</span>@if ($format === 'percent')<span class="text-xl text-placeholder">%</span>@endif
        @else
            {{ $value }}
        @endif
    </p>
    @if ($hint)
        <p class="mt-1 text-sm text-muted">{{ $hint }}</p>
    @endif
</{{ $tag }}>
