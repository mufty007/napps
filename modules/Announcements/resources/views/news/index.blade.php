<x-layouts.public :title="__('News & updates')">
    <section class="border-b border-line bg-white">
        <div class="mx-auto max-w-6xl px-4 py-10 sm:px-6 sm:py-14" data-enter>
            <p class="kicker">{{ __('From NAPPS') }}</p>
            <h1 class="mt-2 text-[34px] font-bold leading-[1.05] tracking-[-0.03em] text-ink text-balance sm:text-5xl">{{ __('News & updates') }}</h1>
            <p class="mt-3 max-w-2xl text-base text-muted sm:text-lg">{{ __('Circulars, wins and association news for member schools and the public.') }}</p>
        </div>
    </section>

    <section class="mx-auto max-w-6xl px-4 py-8 sm:px-6 sm:py-12">
        @if ($posts->isEmpty())
            <div class="rounded-3xl border border-dashed border-line bg-white">
                <x-ui.empty-state icon="newspaper" :title="__('No posts yet')" :description="__('Check back soon for news from national, state and chapter leadership.')" />
            </div>
        @else
            @php $lead = $posts->onFirstPage() ? $posts->first() : null; @endphp

            @if ($lead)
                <article class="group relative mb-8 overflow-hidden rounded-3xl bg-forest p-6 text-white transition focus-within:ring-2 focus-within:ring-brand-600 focus-within:ring-offset-2 sm:p-10">
                    <div class="pointer-events-none absolute -top-20 -right-16 size-80 rounded-full bg-brand-500/40 blur-3xl" aria-hidden="true"></div>
                    <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(rgb(255_255_255/0.07)_1px,transparent_1px)] bg-size-[18px_18px]" aria-hidden="true"></div>
                    <div class="relative max-w-3xl">
                        <p class="text-xs font-semibold uppercase tracking-[0.14em] text-accent-300">{{ __('Latest') }} · <time datetime="{{ $lead->published_at?->toDateString() }}">{{ $lead->published_at?->translatedFormat('j F Y') }}</time></p>
                        <h2 class="mt-3 text-2xl font-bold leading-tight tracking-tight text-balance sm:text-4xl">
                            <a href="{{ route('news.show', $lead) }}" class="outline-none after:absolute after:inset-0">{{ $lead->title }}</a>
                        </h2>
                        <p class="mt-4 line-clamp-3 text-base leading-relaxed text-white/75 sm:text-lg">{{ $lead->excerpt ?: Str::limit(strip_tags($lead->body), 220) }}</p>
                        <span class="mt-6 inline-flex items-center gap-1.5 text-sm font-semibold text-white" aria-hidden="true">{{ __('Read the story') }}<x-ui.icon name="arrow-right" size="size-4" class="transition-transform motion-safe:group-hover:translate-x-0.5" /></span>
                    </div>
                </article>
            @endif

            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($posts as $post)
                    @continue($lead && $post->is($lead))
                    <article class="group relative flex flex-col rounded-3xl border border-line bg-white p-6 transition hover:border-brand-200 hover:shadow-card focus-within:ring-2 focus-within:ring-brand-600" x-reveal>
                        <time class="text-xs font-semibold uppercase tracking-wider text-brand-700" datetime="{{ $post->published_at?->toDateString() }}">{{ $post->published_at?->translatedFormat('j M Y') }}</time>
                        <h2 class="mt-3 text-lg font-semibold leading-snug text-ink text-pretty">
                            <a href="{{ route('news.show', $post) }}" class="outline-none after:absolute after:inset-0 after:rounded-3xl">{{ $post->title }}</a>
                        </h2>
                        <p class="mt-2 line-clamp-3 text-sm leading-relaxed text-muted">{{ $post->excerpt ?: Str::limit(strip_tags($post->body), 140) }}</p>
                        <span class="mt-auto inline-flex items-center gap-1 pt-5 text-sm font-semibold text-brand-700" aria-hidden="true">{{ __('Read more') }}<x-ui.icon name="arrow-right" size="size-4" class="transition-transform motion-safe:group-hover:translate-x-0.5" /></span>
                    </article>
                @endforeach
            </div>
            <div class="mt-10">{{ $posts->links() }}</div>
        @endif
    </section>
</x-layouts.public>
