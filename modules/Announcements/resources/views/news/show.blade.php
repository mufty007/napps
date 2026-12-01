@php
    $tz = config('app.timezone');
    $published = $post->published_at?->timezone($tz);
    $url = route('news.show', $post);
    // Members-only text never goes into link previews: only the summary the author wrote.
    $description = $post->isMembersOnly() ? ($post->excerpt ?: __('A members-only update from NAPPS.')) : $post->summary(200);
@endphp
<x-layouts.public :title="$post->title" :description="$description" :image="$post->coverUrl(true)">
    <article class="pb-16">
        <header class="mx-auto max-w-3xl px-4 pt-6 sm:px-6 sm:pt-8">
            <a href="{{ route('news.index') }}" class="-ml-2 inline-flex min-h-11 items-center gap-1.5 rounded-xl px-2 text-sm font-semibold text-muted hover:bg-chip hover:text-ink">
                <x-ui.icon name="arrow-left" size="size-4" /> {{ __('All news') }}
            </a>

            @if ($canManage)
                <div class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-sky/20 bg-sky-50 p-4">
                    <p class="text-sm font-medium text-sky">
                        @if ($post->isScheduled())
                            {{ __('Scheduled for :when. Only editors can see it until then.', ['when' => $published->translatedFormat('D j M, g:i a')]) }}
                        @elseif (! $post->isPublished())
                            {{ __('This is a draft. Only editors can see it.') }}
                        @else
                            {{ __('You can edit this post.') }}
                        @endif
                    </p>
                    <x-ui.button :href="route('news.edit', $post)" size="sm" variant="secondary" icon="pencil" class="min-h-11">{{ __('Edit post') }}</x-ui.button>
                </div>
            @endif

            <div class="mt-8 flex flex-wrap items-center gap-2" data-enter>
                <a href="{{ route('news.index', ['category' => $post->category]) }}" class="inline-flex min-h-8 items-center gap-1.5 rounded-full bg-brand-50 px-3 text-xs font-semibold uppercase tracking-wider text-brand-700 hover:bg-brand-100">
                    <x-ui.icon :name="$post->categoryIcon()" size="size-3.5" />{{ $post->categoryLabel() }}
                </a>
                @if ($post->isMembersOnly())
                    <x-ui.badge tone="ink"><x-ui.icon name="lock" size="size-3.5" />{{ __('Members only') }}</x-ui.badge>
                @endif
            </div>

            <h1 class="mt-4 text-[32px] font-bold leading-[1.1] tracking-[-0.03em] text-ink text-balance sm:text-5xl" data-enter>{{ $post->title }}</h1>

            @if ($post->excerpt)
                <p class="mt-4 text-lg leading-relaxed text-muted text-pretty sm:text-xl" data-enter>{{ $post->excerpt }}</p>
            @endif

            <div class="mt-8 flex flex-wrap items-center justify-between gap-4 border-y border-line py-4">
                <div class="flex min-w-0 items-center gap-3">
                    <span class="flex size-11 shrink-0 items-center justify-center rounded-full bg-forest text-white" aria-hidden="true"><x-ui.icon name="landmark" size="size-5" /></span>
                    <div class="min-w-0 text-sm">
                        <p class="truncate font-semibold text-ink">{{ $post->organiserLabel() }}</p>
                        <p class="text-muted">
                            @if ($published)
                                <time datetime="{{ $published->toIso8601String() }}">{{ $published->translatedFormat('j F Y') }}</time> ·
                            @endif
                            {{ trans_choice(':count min read|:count min read', $post->readingMinutes()) }}
                        </p>
                    </div>
                </div>
                <div x-data="shareLink({ url: @js($url), title: @js($post->title) })">
                    <x-ui.button variant="secondary" size="sm" icon="share-2" class="min-h-11" x-on:click="share()">{{ __('Share') }}</x-ui.button>
                </div>
            </div>
        </header>

        @if ($post->hasCover())
            <figure class="mx-auto mt-8 max-w-5xl px-4 sm:px-6">
                @include('announcements::news.partials.art', ['post' => $post, 'class' => 'aspect-[16/9] rounded-3xl border border-line', 'eager' => true])
            </figure>
        @endif

        <div class="mx-auto mt-10 max-w-3xl px-4 sm:px-6">
            @if ($locked)
                <div>
                    <div class="rounded-3xl border border-line bg-white p-6 text-center shadow-card sm:p-8">
                        <span class="mx-auto flex size-12 items-center justify-center rounded-2xl bg-ink text-white"><x-ui.icon name="lock" /></span>
                        <h2 class="mt-4 text-xl font-bold text-ink">{{ __('This update is for member schools') }}</h2>
                        @auth
                            <p class="mt-2 text-sm text-muted">{{ __('Switch to your school or executive role to read it.') }}</p>
                        @else
                            <p class="mt-2 text-sm text-muted">{{ __('Sign in with your school account to read the full post and its files.') }}</p>
                            <div class="mt-5 flex flex-wrap justify-center gap-2">
                                <x-ui.button :href="route('login')" icon="log-in">{{ __('Sign in') }}</x-ui.button>
                                <x-ui.button :href="route('join')" variant="secondary">{{ __('Join NAPPS') }}</x-ui.button>
                            </div>
                        @endauth
                    </div>
                </div>
            @else
                <div class="prose-napps">{{ $post->bodyHtml() }}</div>

                @if ($files->isNotEmpty())
                    <section class="mt-12" aria-labelledby="files-heading">
                        <h2 id="files-heading" class="flex items-center gap-2 text-sm font-semibold uppercase tracking-wider text-muted"><x-ui.icon name="paperclip" size="size-4" />{{ trans_choice('Attachment|Attachments', $files->count()) }}</h2>
                        <ul class="mt-3 grid gap-3 sm:grid-cols-2">
                            @foreach ($files as $file)
                                <li>
                                    <a href="{{ route('news.file', [$post, $file]) }}" data-no-nav class="group flex min-h-16 items-center gap-3 rounded-2xl border border-line bg-white p-3 pr-4 transition hover:border-brand-200 hover:shadow-card">
                                        <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-700"><x-ui.icon :name="\Modules\Announcements\Models\NewsPost::fileIcon($file)" /></span>
                                        <span class="min-w-0 flex-1">
                                            <span class="block truncate text-sm font-semibold text-ink">{{ $file->name }}</span>
                                            <span class="block text-xs text-muted uppercase">{{ pathinfo($file->file_name, PATHINFO_EXTENSION) }} · {{ $file->human_readable_size }}</span>
                                        </span>
                                        <x-ui.icon name="download" size="size-5" class="text-muted group-hover:text-brand-700" />
                                        <span class="sr-only">{{ __('Download') }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif
            @endif

            <div class="mt-12 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-line bg-white p-4 sm:p-5">
                <p class="text-sm font-medium text-ink">{{ __('Found this useful? Pass it on to other proprietors.') }}</p>
                <div class="flex gap-2" x-data="shareLink({ url: @js($url), title: @js($post->title) })">
                    <x-ui.button :href="'https://wa.me/?text='.rawurlencode($post->title.' '.$url)" variant="secondary" size="sm" icon="message-circle" class="min-h-11" target="_blank" rel="noopener" data-no-nav>WhatsApp</x-ui.button>
                    <x-ui.button variant="secondary" size="sm" icon="link-2" class="min-h-11" x-on:click="copy()">{{ __('Copy link') }}</x-ui.button>
                </div>
            </div>
        </div>
    </article>

    @if ($more->isNotEmpty())
        <section class="border-t border-line bg-white" aria-labelledby="more-heading">
            <div class="mx-auto max-w-6xl px-4 py-12 sm:px-6 sm:py-16">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <h2 id="more-heading" class="text-2xl font-bold tracking-tight text-ink">{{ __('More from NAPPS') }}</h2>
                    <x-ui.button :href="route('news.index')" variant="secondary" size="sm" icon-right="arrow-right" class="min-h-11">{{ __('All news') }}</x-ui.button>
                </div>
                <div class="mt-8 grid gap-x-5 gap-y-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($more as $item)
                        @include('announcements::news.partials.card', ['post' => $item])
                    @endforeach
                </div>
            </div>
        </section>
    @endif
</x-layouts.public>
