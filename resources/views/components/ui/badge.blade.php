@props(['tone' => 'neutral', 'dot' => false])
@php
    // Semantic names (success/warning/info) and palette names (naija/gold/sky/chip) are interchangeable.
    $aliases = ['chip' => 'neutral', 'naija' => 'success', 'gold' => 'warning', 'sky' => 'info'];
    $tone = $aliases[$tone] ?? $tone;

    $tones = [
        'neutral' => 'bg-chip text-muted',
        'brand' => 'bg-brand-50 text-brand-700',
        'success' => 'bg-naija-50 text-naija-700',
        'warning' => 'bg-gold-50 text-gold',
        'danger' => 'bg-danger-50 text-danger',
        'info' => 'bg-sky-50 text-sky',
        'ink' => 'bg-ink text-white',
    ];
    $dots = [
        'neutral' => 'bg-placeholder',
        'brand' => 'bg-brand-600',
        'success' => 'bg-naija',
        'warning' => 'bg-accent-500',
        'danger' => 'bg-danger',
        'info' => 'bg-sky',
        'ink' => 'bg-white',
    ];
@endphp

<span {{ $attributes->class('inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold whitespace-nowrap '.($tones[$tone] ?? $tones['neutral'])) }}>
    @if ($dot)<span class="size-1.5 rounded-full {{ $dots[$tone] ?? $dots['neutral'] }}" aria-hidden="true"></span>@endif
    {{ $slot }}
</span>
