@php
    $local = fn ($date) => $date?->timezone(config('app.timezone'))->format('Y-m-d\TH:i');
    $cover = $event->exists ? $event->coverUrl() : null;
    $textarea = 'field min-h-11 py-2.5';
@endphp
<x-layouts.app :title="$event->exists ? __('Edit event') : __('New event')">
    <x-ui.page-header
        :eyebrow="$event->exists ? __('Edit event') : __('New event')"
        :title="$event->exists ? $event->title : __('Schedule an event')"
        :description="__('Published events appear on the public Events page. Members-only events show to everyone, but only members can RSVP or see the online link.')"
    >
        @if ($event->exists)
            <x-slot:actions>
                <x-ui.button :href="route('events.attendance', $event)" variant="secondary" icon="users-round">{{ __('Attendance') }}</x-ui.button>
            </x-slot:actions>
        @endif
    </x-ui.page-header>

    @if ($event->isCancelled())
        <x-ui.alert tone="danger" class="mb-6" :title="__('Cancelled :date', ['date' => $event->cancelled_at->timezone(config('app.timezone'))->format('j M Y')])">{{ $event->cancellation_reason ?: __('No reason given.') }}</x-ui.alert>
    @endif

    <form method="POST" action="{{ $event->exists ? route('events.update', $event) : route('events.store') }}" enctype="multipart/form-data" class="mx-auto grid max-w-5xl gap-6 lg:grid-cols-[minmax(0,1fr)_18rem]">
        @csrf
        @if ($event->exists) @method('PUT') @endif

        <div class="min-w-0 space-y-6">
            <x-ui.card :title="__('Basics')">
                <div class="space-y-5">
                    <x-ui.input name="title" :label="__('Title')" :value="$event->title" required autofocus maxlength="180" />
                    <div class="grid gap-5 sm:grid-cols-2">
                        <x-ui.select name="kind" :label="__('Type')" :value="$event->kind" :options="\Modules\Announcements\Models\Event::kindLabels()" required />
                        <x-ui.select name="area" :label="__('Organised by')" :value="$area" :options="$areas" required :hint="__('Decides which executives can manage it.')" />
                    </div>
                    <x-ui.input name="summary" :label="__('One-line summary')" :value="$event->summary" maxlength="300" :hint="__('Shown on cards and in the calendar.')" />
                    <fieldset>
                        <legend class="text-sm font-medium text-ink">{{ __('Who can RSVP') }}</legend>
                        <div class="mt-2 grid gap-2 sm:grid-cols-2">
                            @foreach (['public' => [__('Anyone signed in'), __('Open event. Parents and the public can come.'), 'globe'], 'members' => [__('Members only'), __('Proprietors, staff and executives.'), 'lock']] as $value => [$label, $help, $icon])
                                <label class="flex cursor-pointer gap-3 rounded-2xl border border-line p-4 has-checked:border-brand-600 has-checked:bg-brand-50/60 has-focus-visible:ring-2 has-focus-visible:ring-brand-600">
                                    <input type="radio" name="audience" value="{{ $value }}" class="mt-0.5 size-5 border-line text-brand-600 focus:ring-0" @checked(old('audience', $event->audience ?? 'public') === $value)>
                                    <span>
                                        <span class="flex items-center gap-1.5 text-sm font-semibold text-ink"><x-ui.icon :name="$icon" size="size-4" class="text-brand-700" />{{ $label }}</span>
                                        <span class="mt-0.5 block text-xs text-muted">{{ $help }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        @error('audience') <p class="mt-1 text-sm font-medium text-danger">{{ $message }}</p> @enderror
                    </fieldset>
                </div>
            </x-ui.card>

            <x-ui.card :title="__('When & where')">
                <div class="space-y-5">
                    <div class="grid gap-5 sm:grid-cols-2">
                        <x-ui.input name="starts_at" type="datetime-local" :label="__('Starts')" :value="$local($event->starts_at)" required />
                        <x-ui.input name="ends_at" type="datetime-local" :label="__('Ends')" :value="$local($event->ends_at)" :hint="__('Optional. Without it, the event runs four hours.')" />
                    </div>
                    <x-ui.input name="venue" :label="__('Venue')" :value="$event->venue" maxlength="255" :placeholder="__('e.g. Kano Chapter secretariat, Zoo Road')" />
                    <x-ui.input name="online_url" type="url" :label="__('Online link')" :value="$event->online_url" placeholder="https://" :hint="__('Zoom, Google Meet or YouTube. Leave empty for in-person only.')" />
                </div>
            </x-ui.card>

            <x-ui.card :title="__('Registration')" :description="__('Optional limits. When going reaches the capacity, new RSVPs join a waitlist and move up automatically if someone drops out.')">
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-ui.input name="capacity" type="number" min="1" max="100000" inputmode="numeric" :label="__('Capacity')" :value="$event->capacity" :placeholder="__('No limit')" />
                    <x-ui.input name="rsvp_closes_at" type="datetime-local" :label="__('RSVPs close')" :value="$local($event->rsvp_closes_at)" :hint="__('Optional. Must be before the start.')" />
                </div>
            </x-ui.card>

            <x-ui.card :title="__('Details')">
                <div class="space-y-5">
                    <div class="space-y-1.5">
                        <label for="body" class="block text-sm font-medium text-ink">{{ __('Description') }}</label>
                        <textarea id="body" name="body" rows="7" maxlength="20000" class="{{ $textarea }}">{{ old('body', $event->body) }}</textarea>
                        @error('body') <p class="text-sm font-medium text-danger">{{ $message }}</p> @enderror
                    </div>
                    <div class="space-y-1.5">
                        <label for="agenda" class="block text-sm font-medium text-ink">{{ __('Agenda') }}</label>
                        <textarea id="agenda" name="agenda" rows="5" aria-describedby="agenda-hint" placeholder="09:00 | Registration&#10;10:00 | Opening and welcome&#10;12:30 | Lunch" class="{{ $textarea }} font-mono text-sm">{{ old('agenda', $event->agendaText()) }}</textarea>
                        <p id="agenda-hint" class="text-sm text-muted">{{ __('One item per line, as "time | title". The time is optional.') }}</p>
                        @error('agenda') <p class="text-sm font-medium text-danger">{{ $message }}</p> @enderror
                    </div>
                    @if ($event->exists)
                        <div class="space-y-1.5">
                            <label for="minutes" class="block text-sm font-medium text-ink">{{ __('Minutes') }}</label>
                            <textarea id="minutes" name="minutes" rows="7" aria-describedby="minutes-hint" class="{{ $textarea }}">{{ old('minutes', $event->minutes) }}</textarea>
                            <p id="minutes-hint" class="text-sm text-muted">{{ __('Add after the meeting. Shown to signed-in members on the event page.') }}</p>
                            @error('minutes') <p class="text-sm font-medium text-danger">{{ $message }}</p> @enderror
                        </div>
                    @endif
                </div>
            </x-ui.card>
        </div>

        <div class="space-y-6 lg:sticky lg:top-24 lg:self-start">
            <x-ui.card :title="__('Cover image')">
                <div x-data="{ preview: @js($cover), removed: false, pick(e) { const f = e.target.files[0]; if (f) { this.preview = URL.createObjectURL(f); this.removed = false } } }">
                    <div class="relative aspect-[16/9] overflow-hidden rounded-xl border border-dashed border-line bg-canvas">
                        <template x-if="preview && ! removed">
                            <img x-bind:src="preview" alt="" class="absolute inset-0 size-full object-cover">
                        </template>
                        <div x-show="! preview || removed" class="absolute inset-0 flex flex-col items-center justify-center gap-1 text-center text-xs text-muted">
                            <x-ui.icon name="image" size="size-6" class="text-placeholder" />
                            {{ __('No cover: a coloured panel is used') }}
                        </div>
                    </div>
                    <label class="mt-3 flex min-h-11 cursor-pointer items-center justify-center gap-2 rounded-xl border border-line bg-white px-4 text-sm font-semibold text-ink hover:bg-chip has-focus-visible:ring-2 has-focus-visible:ring-brand-600">
                        <x-ui.icon name="upload" size="size-4" />{{ __('Choose image') }}
                        <input type="file" name="cover" accept="image/jpeg,image/png,image/webp" class="sr-only" x-on:change="pick">
                    </label>
                    @if ($cover)
                        <label class="mt-2 flex min-h-11 items-center gap-2 text-sm text-muted">
                            <input type="checkbox" name="remove_cover" value="1" x-model="removed" class="size-5 rounded border-line text-danger focus:ring-danger"> {{ __('Remove cover') }}
                        </label>
                    @endif
                    <p class="mt-2 text-xs text-muted">{{ __('JPG, PNG or WebP, landscape, up to :size MB.', ['size' => \Modules\Announcements\Models\Event::COVER_MAX_KB / 1024]) }}</p>
                    @error('cover') <p class="mt-1 text-sm font-medium text-danger">{{ $message }}</p> @enderror
                </div>
            </x-ui.card>

            <x-ui.card>
                <div class="space-y-2">
                    @if (! $event->published_at)
                        <x-ui.button type="submit" name="publish" value="1" variant="brand" icon-right="send" class="w-full">{{ __('Publish') }}</x-ui.button>
                        <x-ui.button type="submit" variant="secondary" class="w-full">{{ __('Save draft') }}</x-ui.button>
                    @else
                        <x-ui.button type="submit" icon="check" class="w-full">{{ __('Save changes') }}</x-ui.button>
                        @unless ($event->isCancelled())
                            <x-ui.button type="submit" name="unpublish" value="1" variant="secondary" class="w-full">{{ __('Unpublish (back to draft)') }}</x-ui.button>
                        @endunless
                    @endif
                    <x-ui.button :href="route('events.manage')" variant="ghost" class="w-full">{{ __('Cancel') }}</x-ui.button>
                </div>
            </x-ui.card>
        </div>
    </form>

    @if ($event->exists && ! $event->isCancelled())
        <section class="mx-auto mt-10 max-w-5xl rounded-2xl border border-danger/20 bg-danger-50/40 p-5" aria-labelledby="danger-heading">
            <h2 id="danger-heading" class="font-semibold text-ink">{{ __('Call it off') }}</h2>
            @if ($event->isPublished())
                <p class="mt-1 text-sm text-muted">{{ __('Cancelling keeps the page up with a notice, and tells everyone going, maybe or waitlisted by app and SMS.') }}</p>
                <form method="POST" action="{{ route('events.cancel', $event) }}" class="mt-4 flex flex-wrap items-end gap-3" data-confirm="{{ __('Cancel this event and notify attendees?') }}" data-confirm-action="{{ __('Cancel event') }}" data-confirm-tone="danger">
                    @csrf
                    <x-ui.input name="reason" :label="__('Reason (optional, shared with attendees)')" maxlength="500" class="min-w-0 flex-1 basis-72" />
                    <x-ui.button type="submit" variant="danger" icon="calendar-x">{{ __('Cancel event') }}</x-ui.button>
                </form>
            @else
                <p class="mt-1 text-sm text-muted">{{ __('This draft has not been published. You can delete it.') }}</p>
                <form method="POST" action="{{ route('events.destroy', $event) }}" class="mt-4" data-confirm="{{ __('Delete this draft for good?') }}" data-confirm-action="{{ __('Delete draft') }}" data-confirm-tone="danger">
                    @csrf
                    @method('DELETE')
                    <x-ui.button type="submit" variant="danger" icon="trash-2">{{ __('Delete draft') }}</x-ui.button>
                </form>
            @endif
        </section>
    @endif
</x-layouts.app>
