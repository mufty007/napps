@php
    use Modules\Announcements\Models\JobApplication;
@endphp
<x-layouts.public :title="__('Apply: :role', ['role' => $job->title])">
    <div class="mx-auto max-w-2xl px-4 pt-6 pb-16 sm:px-6 sm:pt-8">
        <a href="{{ route('jobs.show', $job) }}" class="-ml-2 inline-flex min-h-11 items-center gap-1.5 rounded-xl px-2 text-sm font-semibold text-muted hover:bg-chip hover:text-ink">
            <x-ui.icon name="arrow-left" size="size-4" /> {{ __('Back to the job') }}
        </a>

        <div class="mt-4 flex items-center gap-4 rounded-3xl border border-line bg-white p-4 sm:p-5" data-enter>
            @include('announcements::jobs.partials.logo', ['job' => $job])
            <div class="min-w-0">
                <p class="text-xs font-semibold uppercase tracking-wider text-brand-700">{{ __('Applying for') }}</p>
                <h1 class="mt-0.5 text-lg font-bold leading-snug text-ink sm:text-xl">{{ $job->title }}</h1>
                <p class="truncate text-sm text-muted">{{ $job->employerName() }} · {{ $job->employmentTypeLabel() }}@if ($job->location) · {{ $job->location }}@endif</p>
            </div>
        </div>

        @if ($errors->any())
            <x-ui.alert tone="danger" class="mt-6" :title="__('Please check the form')">{{ __('Some answers need another look. They are marked below.') }}</x-ui.alert>
        @endif

        <form method="POST" action="{{ route('jobs.apply.store', $job) }}" enctype="multipart/form-data" class="mt-6 space-y-6">
            @csrf
            {{-- Honeypot: hidden from people and screen readers; bots fill it in. --}}
            <div class="absolute -left-[9999px] size-px overflow-hidden" aria-hidden="true">
                <label for="website">Website</label>
                <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
            </div>

            <x-ui.card :title="__('About you')" :description="__('We text you a reference and a link to follow your application.')">
                <div class="space-y-5">
                    <x-ui.input name="name" :label="__('Full name')" :value="$user?->name" required autocomplete="name" maxlength="120" />
                    <div class="grid gap-5 sm:grid-cols-2">
                        <x-ui.input name="phone" type="tel" :label="__('Phone number')" :value="$user?->phone ? \App\Support\PhoneNumber::format($user->phone) : null" required autocomplete="tel" inputmode="tel" placeholder="0803 123 4567" maxlength="20" />
                        <x-ui.input name="email" type="email" :label="__('Email (optional)')" :value="$user?->email" autocomplete="email" maxlength="255" />
                    </div>
                    <x-ui.input name="location" :label="__('Where you live (optional)')" :placeholder="__('e.g. Tarauni, Kano')" autocomplete="address-level2" maxlength="120" />
                </div>
            </x-ui.card>

            <x-ui.card :title="__('Experience')">
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-ui.select name="qualification" :label="__('Highest qualification')" :options="JobApplication::qualificationLabels()" :placeholder="__('Choose one')" />
                    <x-ui.input name="experience_years" type="number" min="0" max="60" inputmode="numeric" :label="__('Years of experience')" :hint="__('0 if you are just starting.')" />
                </div>
            </x-ui.card>

            <x-ui.card :title="__('Why you?')">
                <div class="space-y-1.5" x-data="{ count: {{ mb_strlen((string) old('cover_note')) }} }">
                    <label for="cover_note" class="block text-sm font-medium text-ink">{{ __('A short note to the school') }}</label>
                    <textarea id="cover_note" name="cover_note" rows="7" required minlength="30" maxlength="3000" aria-describedby="cover-hint"
                        x-on:input="count = $event.target.value.length"
                        @class(['field min-h-11 py-2.5', 'field-error' => $errors->has('cover_note')])
                        placeholder="{{ __('What you teach or do, where you have worked, and why this school.') }}">{{ old('cover_note') }}</textarea>
                    <div class="flex justify-between gap-3 text-xs text-muted">
                        <p id="cover-hint">{{ __('A few sentences is enough. Mention subjects and classes you have taught.') }}</p>
                        <p class="shrink-0 tabular" x-text="count + ' / 3000'" aria-hidden="true"></p>
                    </div>
                    @error('cover_note') <p class="text-sm font-medium text-danger">{{ $message }}</p> @enderror
                </div>
            </x-ui.card>

            <x-ui.card :title="__('CV (optional)')">
                <div x-data="{ name: null }">
                    <label class="flex min-h-28 cursor-pointer flex-col items-center justify-center gap-1.5 rounded-2xl border border-dashed border-line bg-canvas px-4 py-5 text-center hover:border-brand-300 hover:bg-brand-50/40 has-focus-visible:ring-2 has-focus-visible:ring-brand-600"
                        x-bind:class="name && 'border-brand-600 bg-brand-50/60'">
                        <x-ui.icon name="cloud-upload" size="size-6" class="text-brand-700" />
                        <span class="text-sm font-semibold text-ink" x-text="name || @js(__('Upload your CV'))">{{ __('Upload your CV') }}</span>
                        <span class="text-xs text-muted">{{ __('PDF or Word, up to :size MB', ['size' => JobApplication::CV_MAX_KB / 1024]) }}</span>
                        <input type="file" name="cv" accept=".pdf,.doc,.docx,application/pdf" class="sr-only" x-on:change="name = $event.target.files[0]?.name ?? null">
                    </label>
                    @error('cv') <p class="mt-1.5 text-sm font-medium text-danger">{{ $message }}</p> @enderror
                </div>
            </x-ui.card>

            <div class="rounded-2xl border border-line bg-white p-4 sm:p-5">
                <x-ui.checkbox name="consent" :label="__(':employer and NAPPS may use these details to consider me for this role. They are deleted a year after the role closes.', ['employer' => $job->employerName()])" required />
            </div>

            <div class="space-y-3">
                <x-ui.button type="submit" variant="brand" size="lg" icon-right="send" class="w-full">{{ __('Send application') }}</x-ui.button>
                <p class="flex items-start justify-center gap-2 text-center text-xs text-muted">
                    <x-ui.icon name="shield-check" size="size-4" class="text-brand-700" />
                    {{ __('Only the employer sees your CV and phone number. NAPPS schools never charge a fee to apply.') }}
                </p>
            </div>
        </form>
    </div>
</x-layouts.public>
