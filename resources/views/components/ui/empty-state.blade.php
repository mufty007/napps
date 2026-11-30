@props(['icon' => 'inbox', 'title', 'description' => null])

<div {{ $attributes->class('flex flex-col items-center px-6 py-10 text-center') }}>
    <div class="flex size-12 items-center justify-center rounded-2xl bg-brand-50 text-brand-700">
        <x-ui.icon :name="$icon" size="size-6" />
    </div>
    <h3 class="mt-4 text-base font-semibold text-ink">{{ $title }}</h3>
    @if ($description)
        <p class="mt-1 max-w-sm text-sm text-muted">{{ $description }}</p>
    @endif
    @if ($slot->isNotEmpty())
        <div class="mt-5 flex flex-wrap justify-center gap-2">{{ $slot }}</div>
    @endif
</div>
