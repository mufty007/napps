@props(['kicker' => null, 'title', 'description' => null, 'flush' => false])
{{--
    Header band for public pages: NAPPS light green (#F0F7F3), kicker with a
    seal-amber rule, title and lead. Named slot `aside` sits beside the title
    (search, view switch, seal); the default slot runs full width below it
    (filters, tabs). flush = no bottom padding, for underline tabs that sit
    on the band's bottom edge.
--}}
<section {{ $attributes->class('border-b border-brand-100 bg-brand-50') }}>
    <div @class(['mx-auto max-w-6xl px-4 pt-10 sm:px-6 sm:pt-14', 'pb-8 sm:pb-10' => ! $flush])>
        <div class="flex flex-wrap items-end justify-between gap-6">
            <div data-enter class="max-w-2xl">
                @if ($kicker)
                    <p class="kicker flex items-center gap-2.5"><span class="h-[3px] w-6 rounded-full bg-accent-500" aria-hidden="true"></span>{{ $kicker }}</p>
                @endif
                <h1 class="mt-3 text-[34px] leading-[1.05] font-bold tracking-[-0.03em] text-ink text-balance sm:text-5xl">{{ $title }}</h1>
                @if ($description)
                    <p class="mt-4 text-base leading-relaxed text-muted sm:text-lg">{{ $description }}</p>
                @endif
            </div>
            {{ $aside ?? '' }}
        </div>
        {{ $slot }}
    </div>
</section>
