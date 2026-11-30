@props(['title', 'description' => null, 'eyebrow' => null])

<div data-enter {{ $attributes->class('mb-6 flex flex-wrap items-end justify-between gap-4') }}>
    <div class="min-w-0">
        @if ($eyebrow)
            <p class="kicker">{{ $eyebrow }}</p>
        @endif
        <h1 class="mt-1 text-[28px] leading-tight font-bold tracking-tight text-ink sm:text-[32px]">{{ $title }}</h1>
        @if ($description)
            <p class="mt-1.5 max-w-2xl text-sm text-muted sm:text-base">{{ $description }}</p>
        @endif
    </div>
    @isset($actions)
        <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
    @endisset
</div>
