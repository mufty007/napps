{{--
    News artwork: the cover photo, or a panel in the category's colour with
    its icon. $post, $class (sizing/rounding), $eager (above the fold), $full (original size).
--}}
@php $cover = $post->coverUrl($full ?? false); @endphp
<div class="relative overflow-hidden bg-chip {{ $class ?? '' }}">
    @if ($cover)
        <img src="{{ $cover }}" alt="" class="absolute inset-0 size-full object-cover"
            @if ($eager ?? false) fetchpriority="high" @else loading="lazy" @endif decoding="async">
    @else
        <div class="absolute inset-0 bg-linear-to-br {{ $post->categoryTone() }}" aria-hidden="true">
            <div class="absolute inset-0 bg-[radial-gradient(rgb(255_255_255/0.16)_1px,transparent_1px)] bg-size-[14px_14px]"></div>
            <div class="absolute -right-6 -bottom-8 text-white/15">
                <x-ui.icon :name="$post->categoryIcon()" size="size-44" stroke-width="1.25" />
            </div>
            <div class="absolute -top-16 -left-10 size-48 rounded-full bg-white/10 blur-2xl"></div>
        </div>
    @endif
</div>
