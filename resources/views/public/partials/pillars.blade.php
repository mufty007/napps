{{-- The four pillars from napps.com.ng/about, as numbered rows (Mews "constitution" list). --}}
<ol class="border-b border-line">
    @foreach ([
        ['award', __('Quality education & standards'), __('Benchmarks that help every member school run well, teach well and stay well governed.'), 'bg-brand-50 text-brand-600'],
        ['users-round', __('Member support & networking'), __('A nationwide network of proprietors, from your ward and LGA to the state and national body.'), 'bg-accent-100 text-accent-600'],
        ['megaphone', __('Advocacy & policy engagement'), __('Enabling policies, argued with regulators and stakeholders on behalf of private schools.'), 'bg-brand-50 text-brand-600'],
        ['graduation-cap', __('Training & professional growth'), __('Capacity-building workshops for proprietors, school heads and teachers.'), 'bg-accent-100 text-accent-600'],
    ] as $i => [$icon, $title, $text, $tone])
        <li class="grid grid-cols-[auto_minmax(0,1fr)] gap-x-4 gap-y-1.5 border-t border-line py-6 sm:grid-cols-[auto_minmax(0,1fr)_auto] sm:gap-x-6 sm:py-7" x-reveal="{{ $i * 40 }}">
            <span class="row-span-2 flex size-12 items-center justify-center rounded-2xl {{ $tone }}"><x-ui.icon :name="$icon" /></span>
            <h3 class="self-center text-lg leading-snug font-semibold text-ink sm:text-xl">{{ $title }}</h3>
            <span class="hidden pt-1 text-sm font-semibold text-muted tabular sm:row-span-2 sm:block" aria-hidden="true">/ {{ sprintf('%02d', $i + 1) }}</span>
            <p class="leading-relaxed text-muted">{{ $text }}</p>
        </li>
    @endforeach
</ol>
