@props(['tabs' => [], 'active' => null, 'label' => null, 'hash' => false, 'full' => false])
{{--
    In-page tabs (WAI-ARIA tabs pattern): arrow keys, Home and End move between
    tabs; only the selected tab is in the tab order. Pair with <x-ui.tab-panel>.

        <x-ui.tabs :tabs="['stage' => __('Stage'), 'note' => ['label' => __('Note'), 'icon' => 'pencil']]" active="stage" :label="__('Case actions')">
            <x-ui.tab-panel name="stage">…</x-ui.tab-panel>
            <x-ui.tab-panel name="note">…</x-ui.tab-panel>
        </x-ui.tabs>

    Always pass :active so the right panel shows before scripts load.
    hash: remember the tab in the address (#tab-note) so a link can open it.
    full: stretch the tabs across the width (two or three short choices).
--}}
@php
    $active = (string) ($active ?? array_key_first($tabs));
@endphp

<div {{ $attributes }} x-data="tabs(@js($active), { hash: @js((bool) $hash) })" x-id="['tab', 'panel']">
    <div @class(['mb-5', '-mx-1 overflow-x-auto px-1 scrollbar-none' => ! $full])>
        <div role="tablist" @if ($label) aria-label="{{ $label }}" @endif @class([
            'gap-1 rounded-2xl bg-chip p-1',
            'inline-flex min-w-max' => ! $full,
            'grid auto-cols-fr grid-flow-col' => $full,
        ]) x-on:keydown="keydown($event)">
            @foreach ($tabs as $key => $tab)
                @php
                    $key = (string) $key;
                    $text = is_array($tab) ? ($tab['label'] ?? $key) : $tab;
                    $icon = is_array($tab) ? ($tab['icon'] ?? null) : null;
                    $count = is_array($tab) ? ($tab['count'] ?? null) : null;
                    $selected = $key === $active;
                @endphp
                <button
                    type="button"
                    role="tab"
                    data-tab="{{ $key }}"
                    aria-selected="{{ $selected ? 'true' : 'false' }}"
                    tabindex="{{ $selected ? '0' : '-1' }}"
                    x-bind:id="$id('tab', @js($key))"
                    x-bind:aria-controls="$id('panel', @js($key))"
                    x-bind:aria-selected="(current === @js($key)).toString()"
                    x-bind:tabindex="current === @js($key) ? 0 : -1"
                    x-on:click="select(@js($key))"
                    class="inline-flex min-h-10 shrink-0 items-center justify-center gap-2 whitespace-nowrap rounded-xl px-3.5 text-sm font-semibold text-muted transition-colors hover:text-ink aria-selected:bg-white aria-selected:text-ink aria-selected:shadow-sm"
                >
                    @if ($icon)<x-ui.icon :name="$icon" size="size-4" />@endif
                    {{ $text }}
                    @if ($count !== null && $count !== '')
                        <span class="min-w-6 rounded-full bg-white/70 px-1.5 py-0.5 text-center text-xs tabular text-muted">{{ $count }}</span>
                    @endif
                </button>
            @endforeach
        </div>
    </div>

    {{ $slot }}
</div>
