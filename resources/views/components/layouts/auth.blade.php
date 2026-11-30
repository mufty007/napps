@props(['title' => null, 'heading' => null, 'subheading' => null])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <x-layouts.partials.head :title="$title ?? $heading" />
</head>
<body class="min-h-full bg-canvas font-sans text-ink">
    <div class="flex min-h-screen flex-col lg:grid lg:grid-cols-[minmax(0,1.1fr)_minmax(0,1fr)]">
        {{-- Form side --}}
        <main id="main" class="relative flex flex-1 flex-col bg-canvas px-4 py-8 sm:px-8 lg:justify-center lg:px-16">
            <a href="{{ route('home') }}" class="mb-10 inline-flex self-start rounded-xl lg:absolute lg:left-16 lg:top-8 lg:mb-0"><x-brand /></a>

            <div class="mx-auto w-full max-w-sm" data-enter>
                <div>
                    @if ($heading)
                        <h1 class="text-[28px] leading-tight font-bold tracking-tight text-ink sm:text-[32px]">{{ $heading }}</h1>
                    @endif
                    @if ($subheading)
                        <p class="mt-2 text-sm text-muted sm:text-base">{{ $subheading }}</p>
                    @endif
                </div>

                <div class="mt-8">
                    {{ $slot }}
                </div>
            </div>
        </main>

        {{-- Decorative side --}}
        <aside class="relative hidden overflow-hidden bg-ink text-white lg:flex lg:flex-col lg:justify-between lg:p-12">
            <div class="pointer-events-none absolute -right-24 -top-24 size-96 rounded-full bg-brand-600/30 blur-3xl" aria-hidden="true"></div>
            <div class="pointer-events-none absolute -bottom-32 -left-20 size-[28rem] rounded-full bg-brand-400/20 blur-3xl" aria-hidden="true"></div>
            <div class="pointer-events-none absolute right-16 top-1/2 size-40 rounded-full border border-white/10" aria-hidden="true"></div>

            <p class="kicker relative !text-brand-300">{{ config('napps.name') }} · {{ __('Member Schools') }}</p>

            <div class="relative max-w-md">
                <img src="{{ asset('images/napps-seal.png') }}" alt="" class="mb-8 h-28 w-auto" width="238" height="222" decoding="async">
                <p class="text-3xl font-bold leading-tight tracking-tight text-balance">
                    {{ __('One home for every NAPPS member school.') }}
                </p>
                <p class="mt-4 text-ink-300">
                    {{ __('Dues, fees, records, claims and community, from your chapter to the national secretariat.') }}
                </p>
            </div>

            <p class="relative text-sm text-ink-300">{{ config('napps.full_name') }} · {{ config('napps.motto') }}</p>
        </aside>
    </div>

    <x-ui.toaster />
    <x-ui.confirm-dialog />
</body>
</html>
