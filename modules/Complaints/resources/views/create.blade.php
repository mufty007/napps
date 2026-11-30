@php
    $selectedCategory = old('category');
    $selectedLevel = old('level', \Modules\Complaints\Enums\ComplaintLevel::Chapter->value);
    $where = [
        'chapter' => $school->chapter?->name,
        'state' => $school->state?->name ? __(':state State executives', ['state' => $school->state->name]) : null,
        'legal' => __('NAPPS legal panel'),
    ];
@endphp

<x-layouts.app :title="__('New complaint')">
    <nav class="mb-3 text-sm" aria-label="{{ __('Breadcrumb') }}">
        <a href="{{ route('complaints.index') }}" class="inline-flex min-h-11 items-center gap-1.5 font-semibold text-muted hover:text-ink">
            <x-ui.icon name="arrow-left" size="size-4" /> {{ __('Complaints') }}
        </a>
    </nav>

    <x-ui.page-header
        :eyebrow="$school->name"
        :title="__('Tell the association what is wrong')"
        :description="__('Give as much detail as you can. Only the people handling it — and your school — can see it.')"
    />

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
        <form method="POST" action="{{ route('complaints.store') }}" enctype="multipart/form-data" class="space-y-6"
            x-data="{ files: [], subject: @js(old('subject', '')), details: @js(old('description', '')) }">
            @csrf

            {{-- 1. Topic --}}
            <x-ui.card>
                <fieldset>
                    <legend class="flex items-center gap-2 text-base font-semibold text-ink">
                        <span class="grid size-6 place-items-center rounded-full bg-ink text-xs font-bold text-white">1</span>
                        {{ __('What is it about?') }}
                    </legend>
                    @error('category')<p class="mt-2 text-sm font-medium text-danger" id="category-error">{{ $message }}</p>@enderror
                    <div class="mt-4 grid gap-2.5 sm:grid-cols-2">
                        @foreach ($categories as $option)
                            <label class="group relative flex cursor-pointer gap-3 rounded-2xl border border-line bg-white p-3.5 transition-colors hover:border-brand-300 has-[:checked]:border-brand-600 has-[:checked]:bg-brand-50/60 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-brand-600">
                                <input type="radio" name="category" value="{{ $option->value }}" class="sr-only" @checked($selectedCategory === $option->value) required
                                    @error('category') aria-invalid="true" aria-describedby="category-error" @enderror>
                                <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-chip text-muted transition-colors group-has-[:checked]:bg-brand-600 group-has-[:checked]:text-white">
                                    <x-ui.icon :name="$option->icon()" size="size-5" />
                                </span>
                                <span class="min-w-0">
                                    <span class="block text-sm font-semibold text-ink">{{ $option->label() }}</span>
                                    <span class="mt-0.5 block text-xs leading-snug text-muted">{{ $option->hint() }}</span>
                                </span>
                                <x-ui.icon name="circle-check" size="size-5" class="absolute right-3 top-3 hidden text-brand-600 group-has-[:checked]:block" />
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            </x-ui.card>

            {{-- 2. Details --}}
            <x-ui.card>
                <h2 class="flex items-center gap-2 text-base font-semibold text-ink">
                    <span class="grid size-6 place-items-center rounded-full bg-ink text-xs font-bold text-white">2</span>
                    {{ __('What happened?') }}
                </h2>
                <div class="mt-4 space-y-5">
                    <div class="space-y-1.5">
                        <x-ui.input name="subject" :label="__('Short title')" :placeholder="__('e.g. LGA officials demanding a second signage levy')" maxlength="160" required x-model="subject" />
                        <p class="text-right text-xs text-placeholder tabular" x-text="`${subject.length}/160`" aria-hidden="true"></p>
                    </div>

                    <div class="space-y-1.5">
                        <label for="description" class="block text-sm font-medium text-ink">{{ __('Details') }} <span class="text-danger" aria-hidden="true">*</span></label>
                        <textarea id="description" name="description" rows="7" maxlength="8000" required x-model="details"
                            @error('description') aria-invalid="true" aria-describedby="description-error" @enderror
                            @class(['field min-h-40', 'field-error' => $errors->has('description')])
                            placeholder="{{ __('When and where did it happen? Who was involved? What have you tried so far?') }}"></textarea>
                        <div class="flex items-start justify-between gap-3">
                            @error('description')<p id="description-error" class="text-sm font-medium text-danger">{{ $message }}</p>@else<p class="text-xs text-muted">{{ __('At least 20 characters. Names, dates and amounts help.') }}</p>@enderror
                            <p class="shrink-0 text-xs text-placeholder tabular" x-text="`${details.length}/8000`" aria-hidden="true"></p>
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <label for="desired_outcome" class="block text-sm font-medium text-ink">{{ __('What would you like to happen?') }} <span class="font-normal text-muted">({{ __('optional') }})</span></label>
                        <textarea id="desired_outcome" name="desired_outcome" rows="3" maxlength="2000" class="field"
                            placeholder="{{ __('e.g. The levy withdrawn, a meeting with the LGA chairman, a lawyer’s letter…') }}">{{ old('desired_outcome') }}</textarea>
                    </div>

                    <div class="space-y-2">
                        <span class="block text-sm font-medium text-ink">{{ __('Evidence') }} <span class="font-normal text-muted">({{ __('optional, up to 5 files') }})</span></span>
                        <label class="flex cursor-pointer flex-col items-center justify-center gap-2 rounded-2xl border border-dashed border-line bg-surface px-4 py-6 text-center transition-colors hover:border-brand-300 hover:bg-brand-50/40 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-brand-600">
                            <span class="grid size-10 place-items-center rounded-xl bg-white text-brand-700 ring-1 ring-line"><x-ui.icon name="paperclip" size="size-5" /></span>
                            <span class="text-sm font-semibold text-ink">{{ __('Add letters, receipts or photos') }}</span>
                            <span class="text-xs text-muted">{{ __('PDF, Word, JPG, PNG or WebP · up to 10 MB each') }}</span>
                            <input type="file" name="files[]" multiple accept=".pdf,.doc,.docx,image/jpeg,image/png,image/webp" class="sr-only"
                                x-on:change="files = [...$event.target.files].map(f => ({ name: f.name, size: f.size }))">
                        </label>
                        <ul class="space-y-1.5" x-show="files.length" x-cloak>
                            <template x-for="file in files" :key="file.name">
                                <li class="flex items-center gap-2 rounded-xl bg-chip px-3 py-2 text-sm">
                                    <x-ui.icon name="file-text" size="size-4" class="text-muted" />
                                    <span class="min-w-0 flex-1 truncate" x-text="file.name"></span>
                                    <span class="shrink-0 text-xs text-muted tabular" x-text="`${Math.max(1, Math.round(file.size / 1024))} KB`"></span>
                                </li>
                            </template>
                        </ul>
                        @error('files')<p class="text-sm font-medium text-danger">{{ $message }}</p>@enderror
                        @error('files.*')<p class="text-sm font-medium text-danger">{{ $message }}</p>@enderror
                    </div>
                </div>
            </x-ui.card>

            {{-- 3. Who --}}
            <x-ui.card>
                <fieldset>
                    <legend class="flex items-center gap-2 text-base font-semibold text-ink">
                        <span class="grid size-6 place-items-center rounded-full bg-ink text-xs font-bold text-white">3</span>
                        {{ __('Who should handle it?') }}
                    </legend>
                    <div class="mt-4 grid gap-2.5 md:grid-cols-3">
                        @foreach ($levels as $option)
                            <label class="group relative flex cursor-pointer flex-col gap-2 rounded-2xl border border-line bg-white p-4 transition-colors hover:border-brand-300 has-[:checked]:border-brand-600 has-[:checked]:bg-brand-50/60 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-brand-600">
                                <input type="radio" name="level" value="{{ $option->value }}" class="sr-only" @checked($selectedLevel === $option->value)>
                                <span class="flex items-center gap-2">
                                    <span class="grid size-9 place-items-center rounded-xl bg-chip text-muted group-has-[:checked]:bg-brand-600 group-has-[:checked]:text-white">
                                        <x-ui.icon :name="$option->icon()" size="size-[18px]" />
                                    </span>
                                    @if ($option === \Modules\Complaints\Enums\ComplaintLevel::Chapter)
                                        <x-ui.badge tone="success" class="ml-auto">{{ __('Recommended') }}</x-ui.badge>
                                    @endif
                                </span>
                                <span class="text-sm font-semibold text-ink">{{ $option->handlerLabel() }}</span>
                                @if ($where[$option->value] ?? null)
                                    <span class="text-xs font-medium text-brand-700">{{ $where[$option->value] }}</span>
                                @endif
                                <span class="text-xs leading-snug text-muted">{{ $option->hint() }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>

                <label class="mt-5 flex cursor-pointer items-start gap-3 rounded-2xl border border-line p-4 has-[:checked]:border-danger/40 has-[:checked]:bg-danger-50/50">
                    <input type="checkbox" name="urgent" value="1" @checked(old('urgent')) class="peer sr-only">
                    <span class="relative mt-0.5 inline-flex h-6 w-11 shrink-0 rounded-full bg-line transition-colors peer-checked:bg-danger peer-focus-visible:ring-2 peer-focus-visible:ring-brand-600 peer-focus-visible:ring-offset-2
                        after:absolute after:left-0.5 after:top-0.5 after:size-5 after:rounded-full after:bg-white after:shadow after:transition-transform peer-checked:after:translate-x-5" aria-hidden="true"></span>
                    <span>
                        <span class="block text-sm font-semibold text-ink">{{ __('This is urgent') }}</span>
                        <span class="block text-xs text-muted">{{ __('Safety risk, a closure order or a deadline in the next few days. Handlers also get an SMS for every update.') }}</span>
                    </span>
                </label>
            </x-ui.card>

            <div class="flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-end">
                <x-ui.button :href="route('complaints.index')" variant="ghost">{{ __('Cancel') }}</x-ui.button>
                <x-ui.button type="submit" variant="brand" size="lg" icon-right="send-horizontal">{{ __('Send complaint') }}</x-ui.button>
            </div>
        </form>

        <aside class="space-y-4 lg:sticky lg:top-24 lg:self-start">
            <x-ui.card :title="__('What happens next')">
                <ol class="space-y-4">
                    @foreach ([
                        ['bell-ring', __('The people you chose get an SMS straight away.')],
                        ['message-circle', __('They reply here, usually within :hours hours. You get an SMS when they ask you something.', ['hours' => \Modules\Complaints\Models\Complaint::RESPONSE_HOURS])],
                        ['arrow-up-right', __('Not getting anywhere? Escalate to the state, or ask for the legal panel.')],
                        ['circle-check', __('When it is resolved, tell them whether it worked. You can reopen it for :days days.', ['days' => \Modules\Complaints\Models\Complaint::REOPEN_DAYS])],
                    ] as [$icon, $text])
                        <li class="flex gap-3 text-sm text-muted">
                            <span class="grid size-8 shrink-0 place-items-center rounded-xl bg-brand-50 text-brand-700"><x-ui.icon :name="$icon" size="size-4" /></span>
                            <span class="pt-1.5">{{ $text }}</span>
                        </li>
                    @endforeach
                </ol>
            </x-ui.card>
            <p class="flex gap-2 px-1 text-xs text-muted">
                <x-ui.icon name="lock-keyhole" size="size-4" class="shrink-0" />
                {{ __('Only your school, the executives handling it and (if you ask) the legal panel can see this complaint.') }}
            </p>
        </aside>
    </div>
</x-layouts.app>
