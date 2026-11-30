@props(['items' => []])

<ol {{ $attributes->class('relative space-y-0') }}>
    @forelse ($items as $i => $item)
        @php
            $state = $item['state'] ?? 'next'; // done | current | next
            $title = $item['title'] ?? '';
            $meta = $item['meta'] ?? null;
            $body = $item['body'] ?? null;
        @endphp
        <li class="relative flex gap-3 pb-4 last:pb-0" @if ($state === 'current') aria-current="step" @endif>
            @unless ($loop->last)
                <span @class([
                    'absolute left-[0.6875rem] top-6 h-[calc(100%-1.25rem)] w-px',
                    'bg-brand-600' => $state === 'done',
                    'bg-line' => $state !== 'done',
                ]) aria-hidden="true"></span>
            @endunless
            <span @class([
                'relative flex size-6 shrink-0 items-center justify-center rounded-full text-xs font-bold',
                'bg-brand-600 text-white' => $state === 'done',
                'bg-ink text-white ring-4 ring-brand-100' => $state === 'current',
                'bg-white text-muted border border-line' => $state === 'next',
            ])>
                @if ($state === 'done')
                    <x-ui.icon name="check" size="size-3.5" />
                @else
                    {{ $i + 1 }}
                @endif
            </span>
            <div class="min-w-0 flex-1 pt-0.5">
                <p @class([
                    'text-sm',
                    'font-semibold text-ink' => $state === 'current',
                    'text-ink' => $state === 'done',
                    'text-muted' => $state === 'next',
                ])>{{ $title }}</p>
                @if ($meta)
                    <p class="mt-0.5 text-xs text-muted">{{ $meta }}</p>
                @endif
                @if ($body)
                    <p class="mt-1 whitespace-pre-wrap text-sm text-muted">{{ $body }}</p>
                @endif
            </div>
        </li>
    @empty
        <li class="text-sm text-muted">{{ __('No activity yet.') }}</li>
    @endforelse
</ol>
