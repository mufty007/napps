{{-- Day divider in a conversation. Needs: $date (Carbon in the app timezone). --}}
<li data-day="{{ $date->toDateString() }}" class="relative my-4 flex justify-center" role="separator" aria-label="{{ $date->isToday() ? __('Today') : ($date->isYesterday() ? __('Yesterday') : $date->translatedFormat('l, j F')) }}">
    <span class="absolute inset-x-0 top-1/2 h-px bg-line" aria-hidden="true"></span>
    <span class="relative rounded-full border border-line bg-white px-3 py-1 text-xs font-semibold text-ink">
        {{ $date->isToday() ? __('Today') : ($date->isYesterday() ? __('Yesterday') : $date->translatedFormat($date->isCurrentYear() ? 'l, j F' : 'j F Y')) }}
    </span>
</li>
