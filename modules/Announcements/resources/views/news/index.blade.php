@php
    $link = fn (array $changes = []) => route('news.index', array_filter([
        'category' => $filters['category'] ?: null,
        'q' => $filters['q'] ?: null,
        ...$changes,
    ], fn ($value) => $value !== null && $value !== ''));

    $countLabel = $posts->total() === 0
        ? __('No posts')
        : trans_choice(':count update|:count updates', $posts->total());
@endphp
<x-layouts.public :title="__('News & updates')" :description="__('Circulars, notices and association news from NAPPS national, states and chapters.')">
    <x-public.browse
        :kicker="__('From NAPPS')"
        :title="__('News & updates')"
        :description="__('Circulars, notices and association news for member schools and the public.')"
        :count="$filtered ? $countLabel.' · '.__('Filtered') : $countLabel"
        storage-key="news"
        :empty="$posts->isEmpty()"
    >
        <x-slot:sidebar>
            <form method="GET" action="{{ route('news.index') }}" data-auto-submit class="space-y-5" role="search">
                <div>
                    <label for="news-q" class="mb-1.5 block text-xs font-semibold tracking-wide text-muted uppercase">{{ __('Search') }}</label>
                    <div class="relative">
                        <x-ui.icon name="search" size="size-4" class="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-placeholder" />
                        <input id="news-q" type="search" name="q" value="{{ $filters['q'] }}" placeholder="{{ __('Search news') }}" class="field min-h-11 bg-canvas py-2.5 pl-9 text-sm" autocomplete="off">
                    </div>
                </div>

                <div>
                    <p class="mb-2 text-xs font-semibold tracking-wide text-muted uppercase">{{ __('Category') }}</p>
                    <div class="space-y-1" role="list">
                        <a href="{{ $link(['category' => null]) }}" @class([
                            'flex min-h-10 items-center rounded-xl px-3 text-sm font-medium transition-colors',
                            'bg-ink text-white' => $filters['category'] === '',
                            'text-ink hover:bg-chip' => $filters['category'] !== '',
                        ])>{{ __('All') }}</a>
                        @foreach (\Modules\Announcements\Models\NewsPost::categoryLabels() as $key => $label)
                            <a href="{{ $link(['category' => $key]) }}" @class([
                                'flex min-h-10 items-center gap-2 rounded-xl px-3 text-sm font-medium transition-colors',
                                'bg-ink text-white' => $filters['category'] === $key,
                                'text-ink hover:bg-chip' => $filters['category'] !== $key,
                            ])>
                                <x-ui.icon :name="(new \Modules\Announcements\Models\NewsPost(['category' => $key]))->categoryIcon()" size="size-4" class="opacity-70" />
                                {{ $label }}
                            </a>
                        @endforeach
                    </div>
                </div>

                @if ($filters['category'] || $filters['q'])
                    <input type="hidden" name="category" value="{{ $filters['category'] }}">
                    <a href="{{ route('news.index') }}" class="inline-flex min-h-10 items-center text-sm font-semibold text-brand-700 hover:text-ink">{{ __('Clear filters') }}</a>
                @endif
            </form>
        </x-slot:sidebar>

        <x-slot:grid>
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
                <div class="grid gap-x-5 gap-y-6 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($posts as $post)
                        @include('announcements::news.partials.card', ['post' => $post])
                    @endforeach
                </div>
            @endif
        </x-slot:grid>

        <x-slot:table>
            @if ($posts->isEmpty())
                <div class="rounded-3xl border border-dashed border-line bg-white">
                    <x-ui.empty-state icon="newspaper" :title="__('No posts to list')" :description="__('Nothing matches the current filters.')" />
                </div>
            @else
                <x-ui.table>
                    <x-slot:head>
                        <th>{{ __('Title') }}</th>
                        <th class="hidden sm:table-cell">{{ __('Category') }}</th>
                        <th class="hidden md:table-cell">{{ __('From') }}</th>
                        <th>{{ __('Published') }}</th>
                    </x-slot:head>
                    @foreach ($posts as $post)
                        <tr class="cursor-pointer" onclick="window.location='{{ route('news.show', $post) }}'">
                            <td>
                                <a href="{{ route('news.show', $post) }}" class="font-semibold text-ink hover:text-brand-700">{{ $post->title }}</a>
                                @if ($post->isMembersOnly())
                                    <span class="mt-1 flex items-center gap-1 text-xs text-muted"><x-ui.icon name="lock" size="size-3" />{{ __('Members') }}</span>
                                @endif
                            </td>
                            <td class="hidden sm:table-cell text-muted">{{ $post->categoryLabel() }}</td>
                            <td class="hidden max-w-[12rem] truncate md:table-cell text-muted">{{ $post->organiserLabel() }}</td>
                            <td class="whitespace-nowrap text-muted">
                                <time datetime="{{ $post->published_at?->toDateString() }}">{{ $post->published_at?->timezone(config('app.timezone'))->translatedFormat('j M Y') }}</time>
                            </td>
                        </tr>
                    @endforeach
                </x-ui.table>
            @endif
        </x-slot:table>

        <x-slot:after>
            @if ($posts->hasPages())
                {{ $posts->links() }}
            @endif
        </x-slot:after>
    </x-public.browse>
</x-layouts.public>
