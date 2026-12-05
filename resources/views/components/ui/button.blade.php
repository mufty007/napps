@props([
    'variant' => 'primary',
    'size' => 'md',
    'href' => null,
    'icon' => null,
    'iconRight' => null,
    'type' => 'button',
])
@php
    $sizes = [
        'sm' => 'min-h-9 px-3.5 text-sm gap-1.5',
        'md' => 'min-h-11 px-5 text-sm gap-2',
        'lg' => 'min-h-12 px-6 text-base gap-2',
    ];
    // `accent` is the legacy gold variant; it now resolves to the brand button.
    $brand = 'bg-brand-600 text-white hover:bg-brand-700 active:bg-brand-800';
    $variants = [
        'primary' => 'bg-ink text-white hover:bg-brand-600 active:bg-brand-700',
        'brand' => $brand,
        'soft' => 'bg-brand-50 text-brand-700 hover:bg-brand-100 active:bg-brand-200',
        'secondary' => 'border border-line bg-white text-ink hover:bg-chip active:bg-line',
        'ghost' => 'text-ink hover:bg-chip active:bg-line',
        'danger' => 'bg-danger text-white hover:bg-danger/90 active:bg-danger/80',
        // For solid brand or ink panels (landing hero, verify header, CTAs).
        'inverse' => 'bg-white text-brand-800 hover:bg-brand-50 active:bg-brand-100',
        'inverse-outline' => 'border border-white/40 text-white hover:border-white hover:bg-white/10 active:bg-white/15',
        'accent' => $brand,
    ];
    $classes = 'inline-flex items-center justify-center rounded-xl font-semibold transition-colors duration-150 select-none disabled:pointer-events-none disabled:opacity-50 '
        .($sizes[$size] ?? $sizes['md']).' '.($variants[$variant] ?? $variants['primary']);
    $iconSize = $size === 'lg' ? 'size-5' : 'size-4';
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>
        @if ($icon)<x-ui.icon :name="$icon" :size="$iconSize" />@endif
        <span>{{ $slot }}</span>
        @if ($iconRight)<x-ui.icon :name="$iconRight" :size="$iconSize" />@endif
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->class($classes) }}>
        @if ($icon)<x-ui.icon :name="$icon" :size="$iconSize" />@endif
        <span>{{ $slot }}</span>
        @if ($iconRight)<x-ui.icon :name="$iconRight" :size="$iconSize" />@endif
    </button>
@endif
