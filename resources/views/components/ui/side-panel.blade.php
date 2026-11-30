@props(['title' => null, 'description' => null])

<aside {{ $attributes->class('space-y-6 rounded-2xl border border-line bg-white p-5 sm:p-6') }}>
    @if ($title)
        <header>
            <h2 class="text-base font-semibold text-ink">{{ $title }}</h2>
            @if ($description)
                <p class="mt-1 text-sm text-muted">{{ $description }}</p>
            @endif
        </header>
    @endif
    {{ $slot }}
</aside>
