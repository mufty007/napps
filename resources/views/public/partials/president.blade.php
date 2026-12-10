@php
    $president = config('napps.president');
    $photo = $president['photo'] && file_exists(public_path($president['photo'])) ? asset($president['photo']) : null;
@endphp
{{-- "From the President's desk", as on napps.com.ng. --}}
<section class="border-y border-brand-100 bg-brand-50" aria-labelledby="president-heading">
    <div @class([
        'mx-auto grid max-w-6xl items-center gap-10 px-4 py-16 sm:px-6 sm:py-24 lg:gap-16',
        'lg:grid-cols-[minmax(0,0.75fr)_minmax(0,1.25fr)]' => $photo,
    ])>
        @if ($photo)
            <div class="mx-auto w-full max-w-xs sm:max-w-sm lg:max-w-none" x-reveal>
                <img src="{{ $photo }}" alt="{{ __('Portrait of :name', ['name' => $president['name']]) }}" width="640" height="823" loading="lazy" decoding="async"
                    class="aspect-[4/5] w-full rounded-[2rem] object-cover object-top">
            </div>
        @endif

        <figure>
            <p class="kicker flex items-center gap-2.5"><span class="h-[3px] w-6 rounded-full bg-accent-500" aria-hidden="true"></span>{{ __('From the President\'s desk') }}</p>
            <h2 id="president-heading" class="mt-3 text-3xl font-bold tracking-tight text-ink text-balance sm:text-4xl">{{ __('Together, we rise') }}</h2>
            <blockquote class="mt-7 border-l-4 border-accent-400 pl-5 sm:pl-7">
                <p class="text-lg leading-relaxed text-ink sm:text-xl sm:leading-relaxed">
                    {{ __('“Every private school owner is more than a manager of classrooms. You are a builder of dreams, a nurturer of futures, and a driver of national progress. At NAPPS, we celebrate your resilience, creativity and courage. My vision is simple: to make school ownership easier, smarter and more rewarding. Together, let us write a story of excellence that inspires not just education, but the nation itself.”') }}
                </p>
            </blockquote>
            <figcaption class="mt-7 flex items-center gap-3 pl-6 sm:pl-8">
                <span>
                    <span class="block font-semibold text-ink">{{ $president['name'] }}</span>
                    <span class="block text-sm text-muted">{{ $president['title'] }}</span>
                </span>
            </figcaption>
        </figure>
    </div>
</section>
