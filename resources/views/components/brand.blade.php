@props(['compact' => false, 'inverse' => false, 'mark' => false, 'tagline' => false])
{{--
    Official NAPPS seal with the wordmark set in the logo green, as on
    napps.com.ng. Compact / mark = seal only. tagline = the motto instead
    of "Member Schools" (public header).
--}}
<span {{ $attributes->class('inline-flex items-center gap-2.5') }}>
    <img
        src="{{ asset('images/napps-icon.png') }}"
        alt=""
        width="40"
        height="40"
        @class(['size-10 shrink-0 rounded-full bg-white ring-1', 'ring-line' => ! $inverse, 'ring-white/25' => $inverse])
        decoding="async"
    >
    @unless ($compact || $mark)
        <span class="leading-tight">
            <span @class(['block text-lg leading-none font-bold tracking-tight', 'text-brand-600' => ! $inverse, 'text-white' => $inverse])>{{ config('napps.name') }}</span>
            {{-- The motto needs ~190px: dropped on narrow phones so the header fits 360px. --}}
            <span @class(['mt-1 block text-[0.7rem] font-medium', 'max-[440px]:hidden' => $tagline, 'text-muted' => ! $inverse, 'text-white/70' => $inverse])>{{ $tagline ? config('napps.motto') : __('Member Schools') }}</span>
        </span>
    @endunless
</span>
