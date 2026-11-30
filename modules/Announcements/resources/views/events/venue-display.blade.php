{{-- Full-screen venue QR for a projector or a tablet at the door. --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <x-layouts.partials.head :title="__('Check in · :title', ['title' => $event->title])" />
    <meta name="robots" content="noindex">
</head>
<body class="flex min-h-full flex-col bg-forest font-sans text-white">
    <main class="mx-auto flex w-full max-w-5xl flex-1 flex-col items-center justify-center gap-10 px-6 py-10 text-center lg:flex-row lg:text-left">
        <div class="max-w-md">
            <x-brand inverse />
            <p class="mt-10 text-sm font-semibold uppercase tracking-[0.2em] text-accent-300">{{ __('Welcome') }}</p>
            <h1 class="mt-3 text-4xl font-bold leading-tight tracking-tight text-balance sm:text-5xl">{{ $event->title }}</h1>
            <p class="mt-4 text-lg text-white/70">{{ $event->whenLabel() }}</p>
            <ol class="mt-10 space-y-4 text-left text-lg">
                @foreach ([__('Open your phone camera'), __('Point it at the code'), __('Tap the link, signed in to NAPPS')] as $i => $step)
                    <li class="flex items-center gap-4">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-white/10 font-bold tabular">{{ $i + 1 }}</span>{{ $step }}
                    </li>
                @endforeach
            </ol>
        </div>
        <div class="rounded-[2rem] bg-white p-6 shadow-panel [&_svg]:size-[min(70vw,26rem)]" role="img" aria-label="{{ __('Venue check-in QR code') }}">
            {!! \App\Support\QrCode::svg($venueUrl, 416) !!}
        </div>
    </main>
    <p class="pb-6 text-center text-sm text-white/50">{{ __('No phone? Give your number at the check-in desk.') }}</p>
</body>
</html>
