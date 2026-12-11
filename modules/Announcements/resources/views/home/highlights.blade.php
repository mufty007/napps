{{-- Landing page strips: the next events and the latest news (fed by HomeHighlights). --}}
@if ($homeEvents->isNotEmpty())
    <section class="mx-auto max-w-7xl px-4 py-16 sm:px-6 sm:py-20" aria-labelledby="whats-on-heading">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div class="max-w-2xl">
                <p class="kicker">{{ __("What's on") }}</p>
                <h2 id="whats-on-heading" class="mt-3 text-3xl font-bold tracking-tight text-ink text-balance sm:text-4xl">{{ __('Meet, learn and vote together') }}</h2>
            </div>
            <x-ui.button :href="route('events.index')" variant="secondary" icon-right="arrow-right">{{ __('All events') }}</x-ui.button>
        </div>
        <div class="mt-10 grid gap-x-5 gap-y-6 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($homeEvents as $event)
                @include('announcements::events.partials.card', ['event' => $event])
            @endforeach
        </div>
    </section>
@endif

@if ($homeNews->isNotEmpty())
    <section class="border-t border-line bg-white" aria-labelledby="news-heading">
        <div class="mx-auto max-w-7xl px-4 py-16 sm:px-6 sm:py-20">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div class="max-w-2xl">
                    <p class="kicker">{{ __('From the association') }}</p>
                    <h2 id="news-heading" class="mt-3 text-3xl font-bold tracking-tight text-ink text-balance sm:text-4xl">{{ __('News & circulars') }}</h2>
                </div>
                <x-ui.button :href="route('news.index')" variant="secondary" icon-right="arrow-right">{{ __('All news') }}</x-ui.button>
            </div>
            <div class="mt-10 grid gap-5 md:grid-cols-3">
                @foreach ($homeNews as $post)
                    <article class="group relative flex flex-col rounded-3xl border border-line bg-canvas p-6 transition hover:border-brand-200 hover:bg-white hover:shadow-card focus-within:ring-2 focus-within:ring-brand-600" x-reveal>
                        <p class="text-xs font-semibold uppercase tracking-wider"><span class="text-brand-700">{{ $post->categoryLabel() }}</span> <span class="text-muted">· <time datetime="{{ $post->published_at?->toDateString() }}">{{ $post->published_at?->translatedFormat('j M Y') }}</time></span></p>
                        <h3 class="mt-3 text-lg font-semibold leading-snug text-ink text-pretty">
                            <a href="{{ route('news.show', $post) }}" class="outline-none after:absolute after:inset-0">{{ $post->title }}</a>
                        </h3>
                        <p class="mt-2 line-clamp-3 text-sm leading-relaxed text-muted">{{ $post->summary(160) }}</p>
                        <span class="mt-auto inline-flex items-center gap-1 pt-5 text-sm font-semibold text-brand-700" aria-hidden="true">{{ __('Read more') }}<x-ui.icon name="arrow-right" size="size-4" class="transition-transform motion-safe:group-hover:translate-x-0.5" /></span>
                    </article>
                @endforeach
            </div>
        </div>
    </section>
@endif
