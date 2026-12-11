@props(['title' => null, 'heading' => null, 'subheading' => null])
{{--
    Sign-in, sign-up and recovery pages. The form sits on white with the
    logo above and a way back to the public site (Braintrust); from lg up a
    solid NAPPS-green panel shows what members get, with the digital
    membership ID (the landing page hero's card). No gradients or patterns.
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <x-layouts.partials.head :title="$title ?? $heading" />
</head>
<body class="min-h-full bg-white font-sans text-ink">
    <div class="flex min-h-dvh lg:grid lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]">
        <div class="flex min-w-0 flex-1 flex-col px-4 py-5 sm:px-10 lg:px-16 lg:py-8">
            <header class="flex items-center justify-between gap-4">
                <a href="{{ route('home') }}" class="inline-flex rounded-xl"><x-brand /></a>
                <a href="{{ route('home') }}" class="inline-flex min-h-11 items-center gap-1.5 rounded-xl px-2 text-sm font-semibold text-muted hover:text-ink">
                    <x-ui.icon name="arrow-left" size="size-4" />{{ __('Back to site') }}
                </a>
            </header>

            <main id="main" class="flex flex-1 items-start py-10 sm:py-14 lg:items-center">
                <div class="mx-auto w-full max-w-[25rem]" data-enter>
                    @if ($heading)
                        <h1 class="text-[clamp(2rem,4vw,2.5rem)] leading-[1.08] font-bold tracking-[-0.03em] text-ink text-balance">{{ $heading }}</h1>
                    @endif
                    @if ($subheading)
                        <p class="mt-3 text-base leading-relaxed text-muted">{{ $subheading }}</p>
                    @endif

                    <div @class(['mt-8' => $heading || $subheading])>
                        {{ $slot }}
                    </div>
                </div>
            </main>

            <footer class="flex flex-wrap items-center justify-between gap-x-6 gap-y-2 border-t border-line pt-4 text-xs text-muted">
                <p>© {{ now()->year }} {{ config('napps.name') }} · {{ __('Your data is handled under the NDPA 2023.') }}</p>
                <nav class="flex gap-4" aria-label="{{ __('Help') }}">
                    @if (Route::has('verify.index'))
                        <a href="{{ route('verify.index') }}" class="inline-flex min-h-11 items-center font-semibold hover:text-ink">{{ __('Verify a school') }}</a>
                    @endif
                    <a href="{{ route('contact') }}" class="inline-flex min-h-11 items-center font-semibold hover:text-ink">{{ __('Contact') }}</a>
                </nav>
            </footer>
        </div>

        {{-- Brand panel (decorative) --}}
        <aside class="hidden p-3 lg:block" aria-hidden="true">
            <div class="sticky top-3 flex h-[calc(100dvh-1.5rem)] min-h-[40rem] flex-col overflow-hidden rounded-[2rem] bg-brand-700 px-12 pt-12 text-white xl:px-16 xl:pt-16">
                <p class="text-[13px] font-semibold tracking-kicker text-accent-300 uppercase">{{ config('napps.name') }} · {{ __('Member Schools') }}</p>
                <p class="mt-5 max-w-lg text-[clamp(2rem,3.2vw,3rem)] leading-[1.05] font-bold tracking-[-0.035em] text-balance">{{ __('One home for every NAPPS member school.') }}</p>
                <ul class="mt-7 flex max-w-lg flex-wrap gap-2">
                    @foreach ([__('Dues'), __('School fees'), __('Records'), __('Debt claims'), __('Events'), __('Community')] as $feature)
                        <li class="rounded-full border border-white/25 px-3.5 py-1.5 text-sm font-medium text-white/90">{{ $feature }}</li>
                    @endforeach
                </ul>

                <div class="relative mt-auto flex justify-center pt-14">
                    <div class="relative w-full max-w-[24rem] translate-y-10">
                        @include('public.partials.member-card', ['class' => '-rotate-2'])
                        <div class="absolute -top-10 -right-4 rounded-2xl bg-accent-400 px-4 py-3 text-ink shadow-float">
                            <p class="text-2xl leading-none font-bold tracking-tight">{{ config('napps.figures.members') }}</p>
                            <p class="mt-1 text-xs font-semibold">{{ __('members') }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </aside>
    </div>

    <x-ui.toaster />
    <x-ui.confirm-dialog />
</body>
</html>
