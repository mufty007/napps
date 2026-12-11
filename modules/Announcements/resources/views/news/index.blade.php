@php
    use Modules\Announcements\Models\NewsPost;

    $labels = NewsPost::categoryLabels();
    $current = array_filter($filters, fn ($value) => $value !== '');
    $link = fn (array $changes = []) => route('news.index', array_filter([...$current, ...$changes], fn ($value) => $value !== null && $value !== ''));

    $chips = array_values(array_filter([
        $filters['category'] !== '' ? ['label' => $labels[$filters['category']] ?? $filters['category'], 'href' => $link(['category' => null])] : null,
        $filters['q'] !== '' ? ['label' => '“'.$filters['q'].'”', 'href' => $link(['q' => null])] : null,
    ]));

    $countLabel = $posts->total() === 0 ? __('No posts') : trans_choice(':count update|:count updates', $posts->total());

    // First, unfiltered page: the lead story beside the next three (Mural "Featured post | New").
    $items = $posts->getCollection();
    $latest = $lead ? $items->slice(1, 3) : collect();
    $rest = $lead ? $items->slice(1 + $latest->count()) : $items;
    $date = fn (NewsPost $post) => $post->published_at?->timezone(config('app.timezone'))->translatedFormat('j M Y');
@endphp
<x-layouts.public :title="__('News & updates')" :description="__('Circulars, notices and association news from NAPPS national, states and chapters.')">
    <x-public.browse
        :kicker="__('From NAPPS')"
        :title="__('News & updates')"
        :description="__('Circulars, notices and association news for member schools and the public, from the national body, states and chapters.')"
        :figures="$figures"
        :count="$countLabel"
        :chips="$chips"
        :clear-url="route('news.index')"
        storage-key="news"
        :empty="$posts->isEmpty()"
    >
        <x-slot:sidebar>
            <x-public.filter-group :title="__('Search')">
                <form method="GET" action="{{ route('news.index') }}" role="search">
                    @if ($filters['category'] !== '') <input type="hidden" name="category" value="{{ $filters['category'] }}"> @endif
                    <label for="news-q" class="sr-only">{{ __('Search news') }}</label>
                    <div class="relative">
                        <x-ui.icon name="search" size="size-4" class="pointer-events-none absolute top-1/2 left-3.5 -translate-y-1/2 text-placeholder" />
                        <input id="news-q" type="search" name="q" value="{{ $filters['q'] }}" placeholder="{{ __('Search news') }}" autocomplete="off"
                            class="block min-h-11 w-full rounded-xl border border-line bg-white py-2.5 pr-3 pl-10 text-sm text-ink focus:border-brand-600 focus:ring-2 focus:ring-brand-100 focus:outline-none">
                    </div>
                </form>
            </x-public.filter-group>

            <x-public.filter-group :title="__('Category')">
                <x-public.filter-option :href="$link(['category' => null])" :active="$filters['category'] === ''" icon="layers" :count="array_sum($categoryCounts)">{{ __('All updates') }}</x-public.filter-option>
                @foreach ($labels as $key => $label)
                    <x-public.filter-option :href="$link(['category' => $key])" :active="$filters['category'] === $key" :icon="(new NewsPost(['category' => $key]))->categoryIcon()" :count="$categoryCounts[$key] ?? 0">{{ $label }}</x-public.filter-option>
                @endforeach
            </x-public.filter-group>

            @unless ($member)
                <div class="py-5">
                    <div class="rounded-2xl bg-brand-50 p-4">
                        <p class="flex items-center gap-2 text-sm font-semibold text-ink"><x-ui.icon name="lock" size="size-4" class="text-brand-700" />{{ __('Members see more') }}</p>
                        <p class="mt-1 text-sm leading-relaxed text-muted">{{ __('Some circulars are for member schools only. Sign in to read them.') }}</p>
                        <a href="{{ route('login') }}" class="mt-2 inline-flex min-h-11 items-center gap-1 text-sm font-semibold text-brand-700 hover:text-ink">{{ __('Sign in') }}<x-ui.icon name="arrow-right" size="size-4" /></a>
                    </div>
                </div>
            @endunless
        </x-slot:sidebar>

        @if ($lead)
            <x-slot:lead>
                <div class="grid gap-x-10 gap-y-8 border-b border-line pb-10 lg:grid-cols-[minmax(0,1.3fr)_minmax(0,1fr)]">
                    <article class="group relative">
                        @include('announcements::news.partials.art', ['post' => $lead, 'class' => 'aspect-[16/10] rounded-3xl', 'eager' => true])
                        <p class="mt-5 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs font-semibold tracking-wider uppercase">
                            <span class="text-brand-700">{{ $lead->categoryLabel() }}</span>
                            <span class="text-line" aria-hidden="true">•</span>
                            <time class="text-muted" datetime="{{ $lead->published_at?->toDateString() }}">{{ $date($lead) }}</time>
                            @if ($lead->pinned)
                                <span class="inline-flex items-center gap-1 rounded-full bg-accent-400 px-2 py-0.5 text-[11px] tracking-normal text-ink normal-case"><x-ui.icon name="pin" size="size-3" />{{ __('Pinned') }}</span>
                            @endif
                        </p>
                        <h2 class="mt-2 text-2xl leading-tight font-bold tracking-tight text-ink text-balance sm:text-3xl">
                            <a href="{{ route('news.show', $lead) }}" class="outline-none group-hover:text-brand-700 after:absolute after:inset-0 after:rounded-3xl focus-visible:underline">{{ $lead->title }}</a>
                        </h2>
                        <p class="mt-3 line-clamp-3 leading-relaxed text-muted">{{ $lead->summary(220) }}</p>
                        <p class="mt-4 flex items-center gap-2 text-sm text-muted">
                            <x-ui.icon name="landmark" size="size-4" class="text-brand-700" />
                            <span class="truncate">{{ $lead->organiserLabel() }}</span>
                            <span aria-hidden="true">·</span>
                            <span class="shrink-0">{{ trans_choice(':count min read|:count min read', $lead->readingMinutes()) }}</span>
                        </p>
                    </article>

                    @if ($latest->isNotEmpty())
                        <div>
                            <h2 class="border-b-2 border-ink pb-3 text-sm font-semibold tracking-kicker text-ink uppercase">{{ __('Latest') }}</h2>
                            <ol class="divide-y divide-line">
                                @foreach ($latest as $post)
                                    <li class="group relative py-5">
                                        <p class="flex flex-wrap items-center gap-x-2 text-xs font-semibold tracking-wider uppercase">
                                            <span class="text-brand-700">{{ $post->categoryLabel() }}</span>
                                            @if ($post->isMembersOnly())
                                                <span class="inline-flex items-center gap-1 tracking-normal text-ink normal-case"><x-ui.icon name="lock" size="size-3" />{{ __('Members') }}</span>
                                            @endif
                                        </p>
                                        <h3 class="mt-1.5 text-lg leading-snug font-semibold text-ink text-pretty">
                                            <a href="{{ route('news.show', $post) }}" class="outline-none group-hover:text-brand-700 after:absolute after:inset-0 focus-visible:underline">{{ $post->title }}</a>
                                        </h3>
                                        <p class="mt-1.5 text-sm text-muted">
                                            <time datetime="{{ $post->published_at?->toDateString() }}">{{ $date($post) }}</time>
                                            · {{ trans_choice(':count min read|:count min read', $post->readingMinutes()) }}
                                        </p>
                                    </li>
                                @endforeach
                            </ol>
                        </div>
                    @endif
                </div>
                @if ($rest->isNotEmpty())
                    <h2 class="mt-10 mb-5 text-sm font-semibold tracking-kicker text-muted uppercase">{{ __('More updates') }}</h2>
                @endif
            </x-slot:lead>
        @endif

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
            @elseif ($rest->isNotEmpty())
                <div class="grid gap-x-5 gap-y-6 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($rest as $post)
                        @include('announcements::news.partials.card', ['post' => $post])
                    @endforeach
                </div>
            @endif
        </x-slot:grid>

        <x-slot:table>
            <x-ui.table>
                <x-slot:head>
                    <th>{{ __('Title') }}</th>
                    <th class="hidden sm:table-cell">{{ __('Category') }}</th>
                    <th class="hidden md:table-cell">{{ __('From') }}</th>
                    <th>{{ __('Published') }}</th>
                </x-slot:head>
                @foreach ($posts as $post)
                    <tr>
                        <td>
                            <a href="{{ route('news.show', $post) }}" class="font-semibold text-ink hover:text-brand-700">{{ $post->title }}</a>
                            @if ($post->isMembersOnly())
                                <span class="mt-1 flex items-center gap-1 text-xs text-muted"><x-ui.icon name="lock" size="size-3" />{{ __('Members') }}</span>
                            @endif
                        </td>
                        <td class="hidden text-muted sm:table-cell">{{ $post->categoryLabel() }}</td>
                        <td class="hidden max-w-[12rem] truncate text-muted md:table-cell">{{ $post->organiserLabel() }}</td>
                        <td class="whitespace-nowrap text-muted">
                            <time datetime="{{ $post->published_at?->toDateString() }}">{{ $date($post) }}</time>
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
        </x-slot:table>

        <x-slot:after>
            {{ $posts->onEachSide(1)->links('public.partials.pager') }}
        </x-slot:after>
    </x-public.browse>
</x-layouts.public>
