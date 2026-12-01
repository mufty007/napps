@php
    $link = fn (array $changes = []) => route('news.index', array_filter([
        'category' => $filters['category'] ?: null,
        'q' => $filters['q'] ?: null,
        ...$changes,
    ], fn ($value) => $value !== null && $value !== ''));

    $categories = ['' => ['label' => __('All'), 'href' => $link(['category' => null])]];
    foreach (\Modules\Announcements\Models\NewsPost::categoryLabels() as $key => $label) {
        $categories[$key] = ['label' => $label, 'href' => $link(['category' => $key])];
    }
@endphp
<x-layouts.public :title="__('News & updates')" :description="__('Circulars, notices and association news from NAPPS national, states and chapters.')">
    <section class="border-b border-line bg-white">
        <div class="mx-auto max-w-6xl px-4 pt-10 pb-6 sm:px-6 sm:pt-14">
            <div class="flex flex-wrap items-end justify-between gap-6">
                <div data-enter class="max-w-2xl">
                    <p class="kicker">{{ __('From NAPPS') }}</p>
                    <h1 class="mt-2 text-[34px] font-bold leading-[1.05] tracking-[-0.03em] text-ink text-balance sm:text-5xl">{{ __('News & updates') }}</h1>
                    <p class="mt-3 text-base text-muted sm:text-lg">{{ __('Circulars, notices and association news for member schools and the public.') }}</p>
                </div>

                <form method="GET" action="{{ route('news.index') }}" data-auto-submit class="w-full sm:w-80" role="search">
                    @if ($filters['category']) <input type="hidden" name="category" value="{{ $filters['category'] }}"> @endif
                    <label class="relative block">
                        <span class="sr-only">{{ __('Search news') }}</span>
                        <x-ui.icon name="search" size="size-4" class="pointer-events-none absolute top-1/2 left-3.5 -translate-y-1/2 text-placeholder" />
                        <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="{{ __('Search news and circulars') }}" class="field min-h-11 py-2.5 pl-10" autocomplete="off">
                    </label>
                </form>
            </div>

            <div class="mt-8">
                <x-ui.status-tabs variant="pills" :label="__('Categories')" :active="$filters['category']" :tabs="$categories" />
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-6xl px-4 py-8 sm:px-6 sm:py-12">
        @if ($posts->isEmpty())
            <div class="rounded-3xl border border-dashed border-line bg-white">
                @if ($filtered)
                    <x-ui.empty-state icon="search-x" :title="__('Nothing matches')" :description="__('Try another category or search word.')" />
                    <div class="-mt-4 pb-8 text-center"><x-ui.button :href="route('news.index')" variant="secondary">{{ __('Clear filters') }}</x-ui.button></div>
                @else
                    <x-ui.empty-state icon="newspaper" :title="__('No posts yet')" :description="__('Check back soon for news from national, state and chapter leadership.')" />
                @endif
            </div>
        @else
            @if ($lead)
                <article class="group relative mb-10 grid overflow-hidden rounded-3xl border border-line bg-white transition hover:border-brand-200 hover:shadow-card focus-within:ring-2 focus-within:ring-brand-600 focus-within:ring-offset-2 lg:grid-cols-[minmax(0,1.15fr)_minmax(0,1fr)]">
                    @include('announcements::news.partials.art', ['post' => $lead, 'class' => 'aspect-[16/9] lg:aspect-auto lg:min-h-96', 'eager' => true])
                    <div class="flex flex-col p-6 sm:p-8 lg:p-10">
                        <div class="flex flex-wrap items-center gap-2">
                            <x-ui.badge tone="brand"><x-ui.icon :name="$lead->categoryIcon()" size="size-3.5" />{{ $lead->categoryLabel() }}</x-ui.badge>
                            @if ($lead->pinned)
                                <x-ui.badge tone="warning"><x-ui.icon name="pin" size="size-3.5" />{{ __('Pinned') }}</x-ui.badge>
                            @else
                                <x-ui.badge>{{ __('Latest') }}</x-ui.badge>
                            @endif
                            @if ($lead->isMembersOnly())
                                <x-ui.badge tone="ink"><x-ui.icon name="lock" size="size-3.5" />{{ __('Members only') }}</x-ui.badge>
                            @endif
                        </div>
                        <h2 class="mt-5 text-2xl font-bold leading-tight tracking-tight text-ink text-balance sm:text-[34px]">
                            <a href="{{ route('news.show', $lead) }}" class="outline-none after:absolute after:inset-0">{{ $lead->title }}</a>
                        </h2>
                        <p class="mt-4 line-clamp-4 text-base leading-relaxed text-muted sm:text-lg">{{ $lead->summary(260) }}</p>
                        <div class="mt-auto flex flex-wrap items-center justify-between gap-4 pt-8">
                            <div class="flex min-w-0 items-center gap-3">
                                <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-brand-50 text-brand-700" aria-hidden="true"><x-ui.icon name="landmark" size="size-5" /></span>
                                <div class="min-w-0 text-sm">
                                    <p class="truncate font-semibold text-ink">{{ $lead->organiserLabel() }}</p>
                                    <p class="text-muted"><time datetime="{{ $lead->published_at?->toDateString() }}">{{ $lead->published_at?->timezone(config('app.timezone'))->translatedFormat('j F Y') }}</time> · {{ trans_choice(':count min read|:count min read', $lead->readingMinutes()) }}</p>
                                </div>
                            </div>
                            <span class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-ink px-5 text-sm font-semibold text-white transition-colors group-hover:bg-brand-600" aria-hidden="true">
                                {{ __('Read the story') }} <x-ui.icon name="arrow-right" size="size-4" class="transition-transform motion-safe:group-hover:translate-x-0.5" />
                            </span>
                        </div>
                    </div>
                </article>
            @endif

            <h2 class="sr-only">{{ __('More posts') }}</h2>
            <div class="grid gap-x-5 gap-y-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($posts as $post)
                    @continue($lead && $post->is($lead))
                    @include('announcements::news.partials.card', ['post' => $post])
                @endforeach
            </div>

            <div class="mt-10">{{ $posts->links() }}</div>
        @endif
    </section>
</x-layouts.public>
