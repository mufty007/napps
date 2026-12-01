<x-layouts.app :title="__('Manage news')">
    <x-ui.page-header :eyebrow="__('Publish')" :title="__('News & updates')" :description="__('Write news, circulars and notices for your area. Schedule them, pin the important ones and attach PDFs.')">
        <x-slot:actions>
            <x-ui.button :href="route('news.index')" variant="secondary" icon="external-link">{{ __('Public page') }}</x-ui.button>
            <x-ui.button :href="route('news.create')" icon="plus">{{ __('New post') }}</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    @php
        $tz = config('app.timezone');
        $tabs = [];
        foreach (['published' => __('Published'), 'scheduled' => __('Scheduled'), 'drafts' => __('Drafts')] as $key => $label) {
            $tabs[$key] = ['label' => $label, 'count' => $counts[$key], 'href' => route('news.manage', array_filter(['tab' => $key === 'published' ? null : $key, 'q' => $q ?: null]))];
        }
    @endphp

    <div class="flex flex-wrap items-end justify-between gap-4">
        <x-ui.status-tabs :tabs="$tabs" :active="$tab" :label="__('Post status')" class="min-w-0 flex-1" />
        <form method="GET" action="{{ route('news.manage') }}" class="w-full sm:w-72" role="search">
            @if ($tab !== 'published') <input type="hidden" name="tab" value="{{ $tab }}"> @endif
            <label class="relative block">
                <span class="sr-only">{{ __('Search posts') }}</span>
                <x-ui.icon name="search" size="size-4" class="pointer-events-none absolute top-1/2 left-3.5 -translate-y-1/2 text-placeholder" />
                <input type="search" name="q" value="{{ $q }}" placeholder="{{ __('Search posts') }}" class="field min-h-11 py-2.5 pl-10">
            </label>
        </form>
    </div>

    @if ($posts->isEmpty())
        <x-ui.card class="mt-6">
            @if ($q !== '')
                <x-ui.empty-state icon="search-x" :title="__('No posts match “:q”', ['q' => $q])" />
            @elseif ($tab === 'published')
                <x-ui.empty-state icon="newspaper" :title="__('Nothing published yet')" :description="__('Write the first update for your members. You can save it as a draft or schedule it.')" />
                <div class="-mt-4 pb-8 text-center"><x-ui.button :href="route('news.create')" icon="plus">{{ __('New post') }}</x-ui.button></div>
            @elseif ($tab === 'scheduled')
                <x-ui.empty-state icon="calendar-clock" :title="__('Nothing scheduled')" :description="__('Pick a publish date in the future when you write a post, and it goes live on its own.')" />
            @else
                <x-ui.empty-state icon="file-pen-line" :title="__('No drafts')" />
            @endif
        </x-ui.card>
    @else
        <ul class="mt-6 space-y-3">
            @foreach ($posts as $post)
                @php [$statusLabel, $statusTone] = $post->status(); @endphp
                <li class="group relative flex gap-4 rounded-2xl border border-line bg-white p-3 transition hover:border-brand-200 sm:p-4">
                    @include('announcements::news.partials.art', ['post' => $post, 'class' => 'hidden aspect-[16/10] w-36 shrink-0 rounded-xl sm:block'])
                    <div class="min-w-0 flex-1 py-0.5">
                        <div class="flex flex-wrap items-center gap-2">
                            <x-ui.badge :tone="$statusTone" dot>{{ $statusLabel }}</x-ui.badge>
                            <x-ui.badge tone="brand">{{ $post->categoryLabel() }}</x-ui.badge>
                            @if ($post->pinned) <x-ui.badge tone="warning"><x-ui.icon name="pin" size="size-3" />{{ __('Pinned') }}</x-ui.badge> @endif
                            @if ($post->isMembersOnly()) <x-ui.badge tone="ink"><x-ui.icon name="lock" size="size-3" />{{ __('Members') }}</x-ui.badge> @endif
                        </div>
                        <h2 class="mt-2 text-base font-semibold text-ink sm:text-lg">
                            <a href="{{ route('news.edit', $post) }}" class="line-clamp-2 hover:text-brand-700">{{ $post->title }}</a>
                        </h2>
                        <p class="mt-1 flex flex-wrap gap-x-3 gap-y-1 text-sm text-muted">
                            <span class="inline-flex items-center gap-1.5"><x-ui.icon name="landmark" size="size-3.5" />{{ $post->organiserLabel() }}</span>
                            <span class="inline-flex items-center gap-1.5">
                                <x-ui.icon name="clock" size="size-3.5" />
                                @if ($post->isScheduled())
                                    {{ __('Goes live :when', ['when' => $post->published_at->timezone($tz)->translatedFormat('D j M, g:i a')]) }}
                                @elseif ($post->isPublished())
                                    {{ $post->published_at->timezone($tz)->translatedFormat('j M Y') }}
                                @else
                                    {{ __('Edited :when', ['when' => $post->updated_at?->diffForHumans()]) }}
                                @endif
                            </span>
                            @if ($post->author)
                                <span class="inline-flex items-center gap-1.5"><x-ui.icon name="user-round" size="size-3.5" />{{ $post->author->name }}</span>
                            @endif
                        </p>
                    </div>
                    <div class="flex shrink-0 flex-col items-end justify-between gap-1 sm:flex-row sm:items-center">
                        <x-ui.button :href="route('news.edit', $post)" size="sm" variant="ghost" icon="pencil" class="min-h-11">{{ __('Edit') }}</x-ui.button>
                        <x-ui.button :href="route('news.show', $post)" size="sm" variant="ghost" icon="eye" class="min-h-11">{{ $post->isPublished() ? __('View') : __('Preview') }}</x-ui.button>
                    </div>
                </li>
            @endforeach
        </ul>
        <div class="mt-6">{{ $posts->links() }}</div>
    @endif
</x-layouts.app>
