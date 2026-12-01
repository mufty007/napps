{{-- A news card for grids: $post (with media, state, chapter loaded). --}}
<article class="group relative flex flex-col overflow-hidden rounded-3xl border border-line bg-white transition hover:border-brand-200 hover:shadow-card focus-within:ring-2 focus-within:ring-brand-600 focus-within:ring-offset-2" x-reveal>
    @include('announcements::news.partials.art', ['post' => $post, 'class' => 'aspect-[16/9]'])
    <div class="flex flex-1 flex-col p-5 sm:p-6">
        <p class="flex flex-wrap items-center gap-x-2 gap-y-1 text-xs font-semibold uppercase tracking-wider">
            <span class="text-brand-700">{{ $post->categoryLabel() }}</span>
            <span class="text-line" aria-hidden="true">•</span>
            <time class="text-muted" datetime="{{ $post->published_at?->toDateString() }}">{{ $post->published_at?->timezone(config('app.timezone'))->translatedFormat('j M Y') }}</time>
            @if ($post->isMembersOnly())
                <span class="ml-auto inline-flex items-center gap-1 normal-case tracking-normal text-ink"><x-ui.icon name="lock" size="size-3.5" />{{ __('Members') }}</span>
            @endif
        </p>
        <h3 class="mt-3 text-lg font-semibold leading-snug text-ink text-pretty">
            <a href="{{ route('news.show', $post) }}" class="outline-none after:absolute after:inset-0">{{ $post->title }}</a>
        </h3>
        <p class="mt-2 line-clamp-3 text-sm leading-relaxed text-muted">{{ $post->summary(160) }}</p>
        <p class="mt-auto flex items-center gap-2 pt-5 text-xs font-medium text-muted">
            <x-ui.icon name="landmark" size="size-3.5" class="text-brand-700" />
            <span class="truncate">{{ $post->organiserLabel() }}</span>
            <span aria-hidden="true">·</span>
            <span class="shrink-0">{{ trans_choice(':count min read|:count min read', $post->readingMinutes()) }}</span>
        </p>
    </div>
</article>
