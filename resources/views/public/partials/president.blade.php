@php
    $president = config('napps.president');
    $photo = $president['photo'] && file_exists(public_path($president['photo'])) ? asset($president['photo']) : null;
@endphp
{{--
    "From the President's desk", as on napps.com.ng. Portrait left, a pull
    quote in brand green, then the full message (Upwork "Our impact" layout).
--}}
<section class="border-y border-brand-100 bg-brand-50" aria-labelledby="president-heading">
    <div @class([
        'mx-auto grid max-w-7xl items-center gap-10 px-4 py-16 sm:px-6 sm:py-24 lg:gap-20',
        'lg:grid-cols-[minmax(0,0.8fr)_minmax(0,1.2fr)]' => $photo,
        'max-w-4xl' => ! $photo,
    ])>
        @if ($photo)
            <div class="mx-auto w-full max-w-sm lg:max-w-none" x-reveal>
                <img src="{{ $photo }}" alt="{{ __('Portrait of :name', ['name' => $president['name']]) }}" width="640" height="823" loading="lazy" decoding="async"
                    class="aspect-[4/5] w-full rounded-[2rem] object-cover object-top">
            </div>
        @endif

        <figure>
            <p class="kicker flex items-center gap-2.5"><span class="h-[3px] w-6 rounded-full bg-accent-500" aria-hidden="true"></span>{{ __('From the President\'s desk') }}</p>
            <h2 id="president-heading" class="mt-3 text-3xl font-bold tracking-tight text-ink sm:text-4xl">{{ __('Together, we rise') }}</h2>
            <blockquote class="mt-8">
                <x-ui.icon name="quote" size="size-10" class="text-accent-500" stroke-width="1.75" />
                <p class="mt-4 text-2xl leading-snug font-semibold tracking-tight text-brand-700 text-balance sm:text-[2rem] sm:leading-[1.25]">
                    {{ __('“My vision is simple: to make school ownership easier, smarter and more rewarding.”') }}
                </p>
                <p class="mt-6 text-lg leading-relaxed text-ink-700">
                    {{ __('Every private school owner is more than a manager of classrooms. You are a builder of dreams, a nurturer of futures, and a driver of national progress. At NAPPS, we celebrate your resilience, creativity and courage. Together, let us write a story of excellence that inspires not just education, but the nation itself.') }}
                </p>
            </blockquote>
            <figcaption class="mt-8 flex items-center gap-4 border-t border-brand-100 pt-6">
                <img src="{{ asset('images/napps-seal.png') }}" alt="" class="h-11 w-auto shrink-0" width="47" height="44" loading="lazy" decoding="async">
                <span>
                    <span class="block font-semibold text-ink">{{ $president['name'] }}</span>
                    <span class="block text-sm text-muted">{{ $president['title'] }}</span>
                </span>
            </figcaption>
        </figure>
    </div>
</section>
