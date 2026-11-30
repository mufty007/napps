@props(['compact' => false, 'inverse' => false, 'mark' => false])
{{-- Official NAPPS seal (circular emblem). Compact / mark = icon only. --}}
<span {{ $attributes->class('inline-flex items-center gap-2.5') }}>
    <img
        src="{{ asset('images/napps-icon.png') }}"
        alt=""
        width="36"
        height="36"
        @class(['size-9 shrink-0 rounded-full bg-white ring-1', 'ring-line' => ! $inverse, 'ring-white/25' => $inverse])
        decoding="async"
    >
    @unless ($compact || $mark)
        <span class="leading-tight">
            <span @class(['block text-[0.95rem] font-bold tracking-tight', 'text-ink' => ! $inverse, 'text-white' => $inverse])>{{ config('napps.name') }}</span>
            <span @class(['block text-[0.7rem] font-medium', 'text-muted' => ! $inverse, 'text-white/60' => $inverse])>{{ __('Member Schools') }}</span>
        </span>
    @endunless
</span>
