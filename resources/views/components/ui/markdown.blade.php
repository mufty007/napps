@props([
    'name',
    'label' => null,
    'value' => null,
    'hint' => null,
    'rows' => 12,
    'bag' => 'default',
])
{{--
    A textarea with a Markdown toolbar and a server-rendered Preview tab
    (resources/js/editor.js → route markdown.preview). Works as a plain
    textarea without JS. Render the saved text with
    Modules\Announcements\Support\Markdown::render().
--}}
@php
    $id = $attributes->get('id', $name);
    $error = $errors->getBag($bag)->first($name);
    $hintId = $id.'-hint';
    $tools = [
        ['wrap(\'**\')', 'bold', __('Bold (Ctrl+B)')],
        ['wrap(\'_\')', 'italic', __('Italic (Ctrl+I)')],
        ['lines(\'## \')', 'heading-2', __('Heading')],
        ['lines(\'- \')', 'list', __('Bulleted list')],
        ['lines(\'1. \')', 'list-ordered', __('Numbered list')],
        ['lines(\'> \')', 'quote', __('Quote')],
        ['link()', 'link-2', __('Link (Ctrl+K)')],
    ];
@endphp

<div {{ $attributes->only('class')->class('space-y-1.5') }}
     x-data="mdEditor({ previewUrl: @js(route('markdown.preview')), empty: @js(__('Nothing to preview yet.')) })">
    @if ($label)
        <label for="{{ $id }}" class="block text-sm font-medium text-ink">{{ $label }}</label>
    @endif

    <div @class([
        'overflow-hidden rounded-xl border bg-canvas transition focus-within:border-brand-600 focus-within:bg-white focus-within:ring-2 focus-within:ring-brand-100',
        'border-danger' => $error,
        'border-line' => ! $error,
    ])>
        <div class="flex items-center justify-between gap-2 border-b border-line bg-white px-1.5 py-1">
            <div class="flex min-w-0 items-center overflow-x-auto scrollbar-none" role="toolbar" aria-label="{{ __('Formatting') }}" x-show="tab === 'write'">
                @foreach ($tools as [$action, $icon, $tip])
                    <button type="button" class="inline-flex size-10 shrink-0 items-center justify-center rounded-lg text-muted hover:bg-chip hover:text-ink" x-on:click="{{ $action }}" title="{{ $tip }}" aria-label="{{ $tip }}">
                        <x-ui.icon :name="$icon" size="size-4" />
                    </button>
                @endforeach
            </div>
            <p class="px-2 text-xs font-medium text-muted" x-cloak x-show="tab === 'preview'">{{ __('How readers will see it') }}</p>
            <div class="flex shrink-0 rounded-lg bg-chip p-0.5 text-xs font-semibold" role="tablist" aria-label="{{ __('Editor mode') }}">
                <button type="button" role="tab" class="min-h-9 rounded-md px-3" x-bind:class="tab === 'write' ? 'bg-white text-ink shadow-sm' : 'text-muted hover:text-ink'" x-bind:aria-selected="(tab === 'write').toString()" x-on:click="write()">{{ __('Write') }}</button>
                <button type="button" role="tab" class="min-h-9 rounded-md px-3" x-bind:class="tab === 'preview' ? 'bg-white text-ink shadow-sm' : 'text-muted hover:text-ink'" x-bind:aria-selected="(tab === 'preview').toString()" x-on:click="preview()">{{ __('Preview') }}</button>
            </div>
        </div>

        <textarea
            id="{{ $id }}"
            name="{{ $name }}"
            rows="{{ $rows }}"
            x-ref="input"
            x-show="tab === 'write'"
            x-on:keydown="keydown($event)"
            @if ($hint) aria-describedby="{{ $hintId }}" @endif
            @if ($error) aria-invalid="true" @endif
            {{ $attributes->except(['class', 'id'])->class('block w-full resize-y border-0 bg-transparent px-3.5 py-3 text-base leading-relaxed text-ink focus:ring-0 focus:outline-none') }}
        >{{ old($name, $value) }}</textarea>

        <div x-cloak x-show="tab === 'preview'" class="min-h-48 bg-white px-4 py-4" aria-live="polite">
            <p x-show="busy" class="text-sm text-muted">{{ __('Loading preview…') }}</p>
            <p x-show="failed" class="text-sm font-medium text-danger">{{ __('Could not load the preview. Check your connection and try again.') }}</p>
            <div x-show="! busy && ! failed" class="prose-napps prose-napps-sm" x-html="html"></div>
        </div>
    </div>

    @if ($hint)
        <p id="{{ $hintId }}" class="text-sm text-muted">{{ $hint }}</p>
    @endif
    @if ($error)
        <p class="text-sm font-medium text-danger">{{ $error }}</p>
    @endif
</div>
