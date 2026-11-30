@aware(['active' => null])
@props(['name'])
{{-- One panel of <x-ui.tabs>. Hidden panels are cloaked until Alpine takes over. --}}
<div
    role="tabpanel"
    tabindex="0"
    data-panel="{{ $name }}"
    x-bind:id="$id('panel', @js((string) $name))"
    x-bind:aria-labelledby="$id('tab', @js((string) $name))"
    x-show="current === @js((string) $name)"
    @if ((string) $active !== (string) $name) x-cloak @endif
    {{ $attributes->class('rounded-xl focus-visible:outline-2 focus-visible:outline-offset-4') }}
>
    {{ $slot }}
</div>
