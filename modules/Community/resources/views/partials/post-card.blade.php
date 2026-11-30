{{-- Needs: $post (author, space, comments_count, reactions_count), $liked, $directory. Optional: $showSpace (true), $full (false). --}}
@php
    $showSpace = $showSpace ?? true;
    $full = $full ?? false;
    $viewer = auth()->user();
    $own = $post->author_id === $viewer->id;
    $canPin = $directory->canPin($viewer, $post->space);
    $canModerate = $directory->canModerate($viewer, $post->space);
    $long = mb_strlen($post->body) > 420;
@endphp
<article id="post-{{ $post->id }}" class="rounded-2xl border border-line bg-white"
    x-data="{
        open: @js($full),
        loaded: @js($full),
        comments: {{ (int) $post->comments_count }},
        toggleComments() {
            this.open = ! this.open;
            if (this.open && ! this.loaded) {
                this.loaded = true;
                fetch(@js(route('community.posts.comments.index', $post)), { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                    .then((r) => r.text()).then((html) => { this.$refs.comments.innerHTML = html });
            }
        },
        copyLink() {
            navigator.clipboard?.writeText(@js(route('community.posts.show', $post)))
                .then(() => this.$store.toasts?.push(@js(__('Link to post copied.')), 'success'));
        },
    }"
    x-on:comment-added="comments++">
    <div class="px-5 pt-5">
        <header class="flex items-start gap-3">
            <x-ui.avatar :user="$post->author" size="size-10" />
            <div class="min-w-0 flex-1">
                <p class="flex flex-wrap items-center gap-x-2 gap-y-1">
                    <span class="font-semibold text-ink">{{ $post->author->name }}</span>
                    @if ($post->pinned)
                        <x-ui.badge tone="brand"><x-ui.icon name="pin" size="size-3" /> {{ __('Pinned') }}</x-ui.badge>
                    @endif
                    @if ($post->type === 'question')
                        <x-ui.badge tone="info">{{ __('Question') }}</x-ui.badge>
                    @elseif ($post->type === 'showcase')
                        <x-ui.badge tone="warning"><x-ui.icon name="trophy" size="size-3" /> {{ __('Showcase') }}</x-ui.badge>
                    @endif
                </p>
                <p class="mt-0.5 truncate text-xs text-muted">
                    @if ($badge = $directory->badgeFor($post->author)){{ $badge }} · @endif
                    @if ($showSpace)<a href="{{ route('community.feed', ['space' => $post->space_id]) }}" class="font-medium text-muted hover:text-brand-700">{{ $post->space->name }}</a> · @endif
                    <a href="{{ route('community.posts.show', $post) }}" class="hover:text-brand-700"><time datetime="{{ $post->created_at->toIso8601String() }}">{{ $post->created_at->diffForHumans() }}</time></a>
                </p>
            </div>

            <x-ui.dropdown width="w-56">
                <x-slot:trigger>
                    <button type="button" class="-mr-2 -mt-1 flex size-11 items-center justify-center rounded-xl text-muted hover:bg-chip hover:text-ink">
                        <x-ui.icon name="ellipsis" />
                        <span class="sr-only">{{ __('Post options') }}</span>
                    </button>
                </x-slot:trigger>
                @if ($canPin)
                    <form method="POST" action="{{ route('community.posts.pin', $post) }}">
                        @csrf
                        <x-ui.dropdown-item :icon="$post->pinned ? 'pin-off' : 'pin'">{{ $post->pinned ? __('Unpin') : __('Pin to top') }}</x-ui.dropdown-item>
                    </form>
                @endif
                @unless ($own)
                    <x-ui.dropdown-item icon="flag" type="button" x-on:click="$dispatch('report', { type: 'post', id: {{ $post->id }} })">{{ __('Report') }}</x-ui.dropdown-item>
                @endunless
                @if ($own || $canModerate)
                    <form method="POST" action="{{ route('community.posts.destroy', $post) }}">
                        @csrf
                        @method('DELETE')
                        <x-ui.dropdown-item icon="trash-2" class="text-danger">{{ $own ? __('Delete post') : __('Hide post') }}</x-ui.dropdown-item>
                    </form>
                @endif
            </x-ui.dropdown>
        </header>

        <div @class(['mt-3 break-words text-[0.95rem] leading-relaxed text-ink', 'line-clamp-6' => $long && ! $full])>{{ \Modules\Community\Support\RichText::render($post->body) }}</div>
        @if ($long && ! $full)
            <a href="{{ route('community.posts.show', $post) }}" class="mt-1 inline-flex min-h-11 items-center text-sm font-semibold text-brand-700 hover:text-ink">{{ __('Read more') }}</a>
        @endif

        @if ($post->relationLoaded('poll') && $post->poll)
            @include('community::polls.card', ['poll' => $post->poll->setRelation('post', $post)])
        @endif
    </div>

    {{-- LinkedIn-style: counts row, then an equal-width action bar --}}
    <footer class="mt-3" x-data="likeButton(@js($liked), @js((int) $post->reactions_count))">
        <div class="flex min-h-9 items-center justify-between gap-3 px-5 text-[13px] text-muted" x-show="count > 0 || comments > 0" @if ((int) $post->reactions_count === 0 && (int) $post->comments_count === 0) x-cloak @endif>
            <span class="flex items-center gap-1.5" x-show="count > 0">
                <span class="grid size-[18px] place-items-center rounded-full bg-danger text-white" aria-hidden="true"><x-ui.icon name="heart" size="size-2.5" fill="currentColor" /></span>
                <span class="tabular" x-text="count">{{ (int) $post->reactions_count }}</span>
                <span class="sr-only">{{ __('likes') }}</span>
            </span>
            <button type="button" x-show="comments > 0" x-on:click="{{ $full ? 'document.getElementById(\'comments\')?.scrollIntoView({ behavior: \'smooth\' })' : 'toggleComments()' }}" class="ml-auto min-h-9 hover:text-brand-700 hover:underline">
                <span class="tabular" x-text="comments">{{ (int) $post->comments_count }}</span>
                <span x-text="comments === 1 ? @js(__('comment')) : @js(__('comments'))">{{ (int) $post->comments_count === 1 ? __('comment') : __('comments') }}</span>
            </button>
        </div>

        <div class="mx-3 grid grid-cols-3 gap-1 border-t border-line py-1">
            <form method="POST" action="{{ route('community.posts.react', $post) }}" x-on:submit.prevent="toggle($el)">
                @csrf
                <button
                    type="submit"
                    class="flex min-h-11 w-full items-center justify-center gap-2 rounded-xl text-sm font-semibold transition-colors hover:bg-chip"
                    :class="liked ? 'text-danger' : 'text-muted'"
                    @class(['text-danger' => $liked, 'text-muted' => ! $liked])
                    aria-pressed="{{ $liked ? 'true' : 'false' }}"
                    :aria-pressed="liked.toString()"
                >
                    <x-ui.icon name="heart" x-bind:fill="liked ? 'currentColor' : 'none'" :fill="$liked ? 'currentColor' : 'none'" />
                    <span x-text="liked ? @js(__('Liked')) : @js(__('Like'))">{{ $liked ? __('Liked') : __('Like') }}</span>
                </button>
            </form>
            @if ($full)
                <a href="#comment-body-{{ $post->id }}" x-on:click="$nextTick(() => document.getElementById('comment-body-{{ $post->id }}')?.focus())" class="flex min-h-11 items-center justify-center gap-2 rounded-xl text-sm font-semibold text-muted hover:bg-chip hover:text-ink">
                    <x-ui.icon name="message-circle" /> {{ __('Comment') }}
                </a>
            @else
                <a href="{{ route('community.posts.show', $post) }}#comments" x-on:click.prevent="toggleComments()" x-bind:aria-expanded="open.toString()"
                    class="flex min-h-11 items-center justify-center gap-2 rounded-xl text-sm font-semibold text-muted hover:bg-chip hover:text-ink">
                    <x-ui.icon name="message-circle" /> {{ __('Comment') }}
                </a>
            @endif
            <button type="button" x-on:click="copyLink()" class="flex min-h-11 items-center justify-center gap-2 rounded-xl text-sm font-semibold text-muted hover:bg-chip hover:text-ink">
                <x-ui.icon name="link" /> <span>{{ __('Copy link') }}</span>
            </button>
        </div>
    </footer>

    @unless ($full)
        <div x-show="open" x-cloak class="border-t border-line px-5 py-4">
            <div x-ref="comments"><p class="text-sm text-muted">{{ __('Loading comments…') }}</p></div>
        </div>
    @endunless
</article>
