@props(['tabs' => [], 'active' => null, 'label' => null, 'variant' => 'underline'])
{{--
    Link tabs that filter a list (?status=…, ?tab=…). On a phone they scroll
    sideways instead of wrapping onto a second row, and the active tab is kept
    in view. They load in place through resources/js/navigate.js, or through a
    surrounding ajaxFilter when a tab sets 'ajax' => true (data-ajax-tab).

    Each tab: 'key' => ['label' => …, 'href' => …, 'count' => ?, 'icon' => ?, 'ajax' => ?]
    variant: underline (default) | pills | segmented
--}}
@php
    $rows = [
        'underline' => 'flex min-w-max gap-1 border-b border-line',
        'pills' => 'flex min-w-max gap-2',
        'segmented' => 'flex min-w-max gap-1 rounded-2xl bg-chip p-1',
    ];
    $base = [
        'underline' => '-mb-px inline-flex min-h-11 shrink-0 items-center gap-2 whitespace-nowrap border-b-2 px-3 text-sm font-semibold transition-colors',
        'pills' => 'inline-flex min-h-11 shrink-0 items-center gap-2 whitespace-nowrap rounded-full border px-4 text-sm font-semibold transition-colors',
        'segmented' => 'inline-flex min-h-10 shrink-0 items-center justify-center gap-2 whitespace-nowrap rounded-xl px-3.5 text-sm font-semibold transition-colors',
    ];
    $on = [
        'underline' => 'border-brand-600 text-brand-700',
        'pills' => 'border-brand-700 bg-brand-700 text-white',
        'segmented' => 'bg-white text-ink shadow-sm',
    ];
    $off = [
        'underline' => 'border-transparent text-muted hover:border-line hover:text-ink',
        'pills' => 'border-line bg-white text-ink hover:bg-chip',
        'segmented' => 'text-muted hover:text-ink',
    ];
    $countOn = ['underline' => 'bg-brand-50 text-brand-700', 'pills' => 'bg-white/20 text-white', 'segmented' => 'bg-brand-50 text-brand-700'];
    $variant = array_key_exists($variant, $rows) ? $variant : 'underline';
@endphp

<nav
    {{ $attributes->class('relative -mx-4 overflow-x-auto px-4 scrollbar-none sm:mx-0 sm:px-0') }}
    aria-label="{{ $label ?? __('Filters') }}"
    x-data
    x-init="const a = $el.querySelector('[aria-current]'); if (a && $el.scrollWidth > $el.clientWidth) $el.scrollLeft = a.offsetLeft - ($el.clientWidth - a.offsetWidth) / 2"
>
    <div class="{{ $rows[$variant] }}">
        @foreach ($tabs as $value => $tab)
            @php
                $text = is_array($tab) ? ($tab['label'] ?? $value) : $tab;
                $count = is_array($tab) ? ($tab['count'] ?? null) : null;
                $href = is_array($tab) ? ($tab['href'] ?? '#') : '#';
                $icon = is_array($tab) ? ($tab['icon'] ?? null) : null;
                $isActive = (string) $active === (string) $value;
            @endphp
            <a href="{{ $href }}"
                @class([$base[$variant], $on[$variant] => $isActive, $off[$variant] => ! $isActive])
                @if ($isActive) aria-current="page" @endif
                @if (is_array($tab) && ! empty($tab['ajax'])) data-ajax-tab="{{ $value }}" @endif
            >
                @if ($icon)<x-ui.icon :name="$icon" size="size-4" />@endif
                {{ $text }}
                @if ($count !== null && $count !== '')
                    <span @class([
                        'min-w-6 rounded-full px-1.5 py-0.5 text-center text-xs tabular',
                        $countOn[$variant] => $isActive,
                        'bg-chip text-muted' => ! $isActive && $variant !== 'segmented',
                        'bg-white/70 text-muted' => ! $isActive && $variant === 'segmented',
                    ])>{{ is_numeric($count) ? number_format((int) $count) : $count }}</span>
                @endif
            </a>
        @endforeach
    </div>
</nav>
