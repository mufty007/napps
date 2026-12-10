@php
    $tz = config('app.timezone');
    $published = $post->published_at?->timezone($tz);
    $url = route('news.show', $post);
    $description = $post->isMembersOnly() ? ($post->excerpt ?: __('A members-only update from NAPPS.')) : $post->summary(200);
    $cover = $post->coverUrl(true);
@endphp
<x-layouts.public :title="$post->title" :description="$description" :image="$cover">
    <article class="pb-16">
        {{-- Full-bleed hero: title, chips, source and meta sit on the cover. --}}
        <header class="relative isolate min-h-[28rem] overflow-hidden text-white sm:min-h-[32rem]">
            <div class="absolute inset-0">
                @if ($cover)
                    <img src="{{ $cover }}" alt="" class="size-full object-cover" fetchpriority="high" decoding="async">
                @else
                    <div class="size-full {{ $post->categoryTone() }}">
                        <div class="absolute -right-10 -bottom-16 text-white/10">
                            <x-ui.icon :name="$post->categoryIcon()" size="size-64" stroke-width="1.1" />
                        </div>
                    </div>
                @endif
                <div class="absolute inset-0 bg-gradient-to-t from-ink via-ink/70 to-ink/25" aria-hidden="true"></div>
            </div>

            <div class="relative mx-auto flex min-h-[28rem] max-w-7xl flex-col justify-end px-4 pb-10 pt-28 sm:min-h-[32rem] sm:px-6 sm:pb-14 sm:pt-32">
                @if ($canManage)
                    <div class="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-white/15 bg-white/10 p-4 backdrop-blur">
                        <p class="text-sm font-medium text-white/90">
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

                <div class="flex flex-wrap items-center gap-2" data-enter>
                    <a href="{{ route('news.index', ['category' => $post->category]) }}" class="inline-flex min-h-8 items-center gap-1.5 rounded-full bg-white/15 px-3 text-xs font-semibold tracking-wider text-white uppercase backdrop-blur hover:bg-white/25">
                        <x-ui.icon :name="$post->categoryIcon()" size="size-3.5" />{{ $post->categoryLabel() }}
                    </a>
                    @if ($post->isMembersOnly())
                        <span class="inline-flex min-h-8 items-center gap-1.5 rounded-full bg-ink/50 px-3 text-xs font-semibold text-white backdrop-blur"><x-ui.icon name="lock" size="size-3.5" />{{ __('Members only') }}</span>
                    @endif
                    @if ($post->pinned)
                        <span class="inline-flex min-h-8 items-center gap-1.5 rounded-full bg-accent-400/90 px-3 text-xs font-semibold text-ink"><x-ui.icon name="pin" size="size-3.5" />{{ __('Pinned') }}</span>
                    @endif
                </div>

                <h1 class="mt-4 max-w-4xl text-[clamp(1.85rem,5vw,3.25rem)] font-bold leading-[1.08] tracking-[-0.03em] text-balance" data-enter>{{ $post->title }}</h1>

                @if ($post->excerpt)
                    <p class="mt-4 max-w-2xl text-base leading-relaxed text-white/80 text-pretty sm:text-lg" data-enter>{{ $post->excerpt }}</p>
                @endif

                <div class="mt-8 flex flex-wrap items-center gap-4 border-t border-white/15 pt-5" data-enter>
                    <span class="flex size-11 shrink-0 items-center justify-center rounded-full bg-white/15 text-white backdrop-blur" aria-hidden="true"><x-ui.icon name="landmark" size="size-5" /></span>
                    <div class="min-w-0 text-sm">
                        <p class="font-semibold text-white">{{ $post->organiserLabel() }}</p>
                        <p class="text-white/70">
                            @if ($published)
                                <time datetime="{{ $published->toIso8601String() }}">{{ $published->translatedFormat('j F Y') }}</time> ·
                            @endif
                            {{ trans_choice(':count min read|:count min read', $post->readingMinutes()) }}
                        </p>
                    </div>
                </div>
            </div>
        </header>

        <div class="relative mx-auto grid max-w-7xl gap-8 px-4 py-10 sm:px-6 lg:grid-cols-[minmax(0,1fr)_3.5rem] lg:gap-10 lg:py-14">
            <div class="mx-auto w-full max-w-3xl lg:mx-0">
                @if ($locked)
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
                @else
                    <div class="prose-napps">{{ $post->bodyHtml() }}</div>

                    @if ($files->isNotEmpty())
                        <section class="mt-12" aria-labelledby="files-heading">
                            <h2 id="files-heading" class="flex items-center gap-2 text-sm font-semibold tracking-wider text-muted uppercase"><x-ui.icon name="paperclip" size="size-4" />{{ trans_choice('Attachment|Attachments', $files->count()) }}</h2>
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
            </div>

            <aside class="hidden lg:block">
                <div class="sticky top-28">
                    <x-public.share-rail :url="$url" :title="$post->title" />
                </div>
            </aside>
        </div>

        {{-- Mobile share strip --}}
        <div class="border-t border-line px-4 py-4 lg:hidden sm:px-6">
            <div class="mx-auto flex max-w-3xl items-center justify-between gap-3">
                <p class="text-sm font-medium text-ink">{{ __('Share this update') }}</p>
                <div class="flex gap-2" x-data="shareLink({ url: @js($url), title: @js($post->title) })">
                    <a href="https://wa.me/?text={{ rawurlencode($post->title.' '.$url) }}" class="inline-flex size-11 items-center justify-center rounded-full border border-line bg-white text-ink hover:bg-chip" target="_blank" rel="noopener" data-no-nav><x-ui.icon name="message-circle" size="size-4" /><span class="sr-only">WhatsApp</span></a>
                    <button type="button" class="inline-flex size-11 items-center justify-center rounded-full border border-line bg-white text-ink hover:bg-chip" x-on:click="copy()"><x-ui.icon name="link-2" size="size-4" /><span class="sr-only">{{ __('Copy link') }}</span></button>
                    <button type="button" class="inline-flex size-11 items-center justify-center rounded-full border border-line bg-white text-ink hover:bg-chip" x-on:click="share()"><x-ui.icon name="share-2" size="size-4" /><span class="sr-only">{{ __('Share') }}</span></button>
                </div>
            </div>
        </div>
    </article>

    @if ($more->isNotEmpty())
        <section class="border-t border-line bg-white" aria-labelledby="more-heading">
            <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 sm:py-16">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <h2 id="more-heading" class="text-2xl font-bold tracking-tight text-ink">{{ __('More from NAPPS') }}</h2>
                    <x-ui.button :href="route('news.index')" variant="secondary" size="sm" icon-right="arrow-right" class="min-h-11">{{ __('Browse news') }}</x-ui.button>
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
