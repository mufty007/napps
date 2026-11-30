@php $canRemove = $comment->author_id === auth()->id() || $directory->canModerate(auth()->user(), $post->space); @endphp
<div class="flex gap-3">
    <x-ui.avatar :user="$comment->author" size="size-8" />
    <div class="min-w-0 flex-1">
        <div class="rounded-2xl bg-canvas px-4 py-2.5">
            <p class="text-sm"><span class="font-semibold text-ink">{{ $comment->author->name }}</span> <span class="text-xs text-muted">· {{ $comment->created_at->diffForHumans() }}</span></p>
            @if ($comment->hidden_at)
                <p class="mt-0.5 text-sm italic text-muted">{{ __('Hidden by a moderator.') }}</p>
            @else
                <div class="mt-0.5 break-words text-sm text-ink">{{ \Modules\Community\Support\RichText::render($comment->body) }}</div>
            @endif
        </div>
        <div class="flex gap-1 pl-2 text-xs">
            @if ($comment->author_id !== auth()->id())
                <button type="button" class="min-h-9 px-1 font-semibold text-muted hover:text-ink" x-on:click="$dispatch('report', { type: 'comment', id: {{ $comment->id }} })">{{ __('Report') }}</button>
            @endif
            @if ($canRemove && ! $comment->hidden_at)
                <form method="POST" action="{{ route('community.comments.destroy', $comment) }}">@csrf @method('DELETE')
                    <button type="submit" class="min-h-9 px-1 font-semibold text-muted hover:text-danger">{{ __('Remove') }}</button>
                </form>
            @endif
        </div>
    </div>
</div>
