{{-- The four pillars from napps.com.ng/about. --}}
<ul class="grid gap-4 sm:grid-cols-2">
    @foreach ([
        ['award', __('Quality education & standards'), __('Benchmarks that help every member school run well, teach well and stay well governed.'), 'bg-brand-50 text-brand-600'],
        ['users-round', __('Member support & networking'), __('A nationwide network of proprietors, from your ward and LGA to the state and national body.'), 'bg-accent-100 text-accent-600'],
        ['megaphone', __('Advocacy & policy engagement'), __('Enabling policies, argued with regulators and stakeholders on behalf of private schools.'), 'bg-accent-100 text-accent-600'],
        ['graduation-cap', __('Training & professional growth'), __('Capacity-building workshops for proprietors, school heads and teachers.'), 'bg-brand-50 text-brand-600'],
    ] as $i => [$icon, $title, $text, $tone])
        <li class="rounded-3xl border border-line bg-white p-6" x-reveal="{{ $i * 40 }}">
            <span class="flex size-11 items-center justify-center rounded-2xl {{ $tone }}"><x-ui.icon :name="$icon" /></span>
            <h3 class="mt-5 text-lg leading-snug font-semibold text-ink">{{ $title }}</h3>
            <p class="mt-2 text-sm leading-relaxed text-muted">{{ $text }}</p>
        </li>
    @endforeach
</ul>
