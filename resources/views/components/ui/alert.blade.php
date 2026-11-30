@props(['tone' => 'info', 'title' => null])
@php
    $styles = [
        'info' => ['border-sky/20 bg-sky-50', 'info', 'text-sky'],
        'success' => ['border-naija/20 bg-naija-50', 'circle-check', 'text-naija'],
        'warning' => ['border-gold/20 bg-gold-50', 'triangle-alert', 'text-gold'],
        'danger' => ['border-danger/20 bg-danger-50', 'circle-alert', 'text-danger'],
    ];
    [$box, $icon, $iconColor] = $styles[$tone] ?? $styles['info'];
@endphp

<div role="{{ in_array($tone, ['warning', 'danger']) ? 'alert' : 'status' }}" {{ $attributes->class('flex gap-3 rounded-2xl border p-4 text-sm text-ink '.$box) }}>
    <x-ui.icon :name="$icon" class="{{ $iconColor }} mt-0.5" />
    <div class="min-w-0 space-y-1">
        @if ($title)<p class="font-semibold">{{ $title }}</p>@endif
        <div>{{ $slot }}</div>
    </div>
</div>
