{{--
    The digital membership ID every member school receives (decorative: the
    caller hides it from assistive tech). $class adds rotation or sizing.
--}}
<div class="rounded-[1.75rem] bg-white p-4 text-ink shadow-panel sm:p-7 {{ $class ?? '' }}">
    <div class="flex items-center gap-3">
        <img src="{{ asset('images/napps-icon.png') }}" alt="" class="size-12 shrink-0 rounded-full ring-1 ring-line" width="48" height="48" decoding="async">
        <div class="min-w-0">
            <p class="text-[11px] font-semibold tracking-kicker text-brand-600 uppercase">{{ __('Membership ID') }}</p>
            <p class="truncate font-bold">{{ __('NAPPS Nigeria') }}</p>
        </div>
        <span class="ml-auto inline-flex items-center gap-1 rounded-full bg-naija-50 px-2.5 py-1 text-xs font-semibold text-naija-700"><x-ui.icon name="badge-check" size="size-3.5" />{{ __('Active') }}</span>
    </div>
    <div class="mt-6 rounded-2xl bg-brand-50 p-4">
        <p class="text-xs text-muted">{{ __('Member school') }}</p>
        <p class="mt-0.5 text-lg leading-snug font-bold">{{ __('Al-Ihsan Model Academy') }}</p>
        <p class="text-sm text-muted">{{ __('Kano Municipal Chapter · Kano') }}</p>
    </div>
    <dl class="mt-4 grid grid-cols-[minmax(0,1.45fr)_minmax(0,1fr)] gap-3 text-sm">
        <div class="rounded-2xl border border-line p-3">
            <dt class="text-xs text-muted">{{ __('Membership no.') }}</dt>
            <dd class="mt-0.5 font-semibold whitespace-nowrap text-brand-700 tabular">NAPPS-KN-00012</dd>
        </div>
        <div class="rounded-2xl border border-line p-3">
            <dt class="text-xs text-muted">{{ __('Dues') }}</dt>
            <dd class="mt-0.5 font-semibold">{{ __(':year paid', ['year' => now()->year]) }}</dd>
        </div>
    </dl>
    <div class="mt-5 flex items-center justify-between gap-4 border-t border-dashed border-line pt-4">
        <p class="text-xs leading-relaxed text-muted">{{ __('Parents scan the code to check the school on the live register.') }}</p>
        <x-ui.icon name="qr-code" size="size-14" class="text-ink" stroke-width="1.5" />
    </div>
</div>
