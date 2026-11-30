{{--
    One chat message, Slack style: avatar, name and time, then the text and
    photo. Runs from the same person within five minutes collapse under the
    first one (chatRoom.regroup() sets data-compact).
--}}
@php
    $mine = $message->sender_id === auth()->id();
    $photo = $message->hidden_at ? null : $message->photo();
    $caption = trim((string) $message->body);
    $at = $message->created_at->timezone(config('app.timezone'));
@endphp
<li id="message-{{ $message->id }}" data-id="{{ $message->id }}" data-sender="{{ $message->sender_id }}" data-at="{{ $at->getTimestamp() }}" data-day="{{ $at->toDateString() }}" @if ($mine) data-mine @endif
    class="group/msg relative flex gap-3 rounded-xl px-2 pb-1 pt-2 transition-colors hover:bg-canvas data-[compact]:pt-0.5">
    <div class="w-9 shrink-0">
        <x-ui.avatar :user="$message->sender" size="size-9" class="!ring-0 group-data-[compact]/msg:hidden" />
        <time datetime="{{ $at->toIso8601String() }}" class="hidden pt-1 text-right text-[0.65rem] leading-5 text-placeholder group-data-[compact]/msg:group-hover/msg:block">{{ $at->format('g:i') }}</time>
    </div>
    <div class="min-w-0 flex-1 pr-8">
        <p class="flex items-baseline gap-2 group-data-[compact]/msg:hidden">
            <span class="truncate text-[15px] font-semibold text-ink">{{ $message->sender?->name }}</span>
            <time datetime="{{ $at->toIso8601String() }}" class="shrink-0 text-xs text-muted">{{ $at->format('g:ia') }}</time>
        </p>
        @if ($message->hidden_at)
            <p class="text-[15px] italic text-muted">{{ __('Removed by a moderator') }}</p>
        @else
            @if ($caption !== '')
                <div class="break-words text-[15px] leading-relaxed text-ink">{{ \Modules\Community\Support\RichText::render($message->body) }}</div>
            @endif
            @if ($photo)
                @php $src = route('community.chat.photo', [$conversation, $message]); @endphp
                <a href="{{ $src }}?full=1" target="_blank" rel="noopener" class="mt-1.5 block w-fit overflow-hidden rounded-xl border border-line bg-chip">
                    <img src="{{ $src }}" alt="{{ $caption !== '' ? $caption : __('Photo from :name', ['name' => $message->sender?->name]) }}" loading="lazy" decoding="async" class="block max-h-72 w-auto max-w-full object-cover sm:max-w-sm">
                    <span class="sr-only">{{ __('Open full size') }}</span>
                </a>
            @endif
        @endif
    </div>
    @unless ($mine || $message->hidden_at)
        <button type="button" x-on:click="$dispatch('report', { type: 'message', id: {{ $message->id }} })"
            class="absolute right-1 top-1 flex size-9 items-center justify-center rounded-lg text-placeholder hover:bg-white hover:text-ink sm:opacity-0 sm:focus:opacity-100 sm:group-hover/msg:opacity-100">
            <x-ui.icon name="flag" size="size-4" /><span class="sr-only">{{ __('Report message from :name', ['name' => $message->sender?->name]) }}</span>
        </button>
    @endunless
</li>
