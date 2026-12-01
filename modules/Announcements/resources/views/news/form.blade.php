@php
    use Modules\Announcements\Models\NewsPost;

    $tz = config('app.timezone');
    $cover = $post->exists ? $post->coverUrl() : null;
    $publishAt = old('publish_at', $post->published_at?->timezone($tz)->format('Y-m-d\TH:i'));
    [$statusLabel, $statusTone] = $post->exists ? $post->status() : [__('New post'), 'neutral'];
    $live = $post->exists && $post->published_at !== null;
@endphp
<x-layouts.app :title="$post->exists ? __('Edit post') : __('New post')">
    <x-ui.page-header
        :eyebrow="$post->exists ? __('Edit post') : __('New post')"
        :title="$post->exists ? $post->title : __('Write an update')"
        :description="__('Public posts appear on the News page for everyone. Members-only posts show to signed-in members.')"
    >
        @if ($post->exists)
            <x-slot:actions>
                <x-ui.button :href="route('news.show', $post)" variant="secondary" icon="eye">{{ $post->isPublished() ? __('View post') : __('Preview') }}</x-ui.button>
            </x-slot:actions>
        @endif
    </x-ui.page-header>

    <form method="POST" action="{{ $post->exists ? route('news.update', $post) : route('news.store') }}" enctype="multipart/form-data" class="mx-auto grid max-w-5xl gap-6 lg:grid-cols-[minmax(0,1fr)_19rem]">
        @csrf
        @if ($post->exists) @method('PUT') @endif

        <div class="min-w-0 space-y-6">
            <x-ui.card :title="__('Basics')">
                <div class="space-y-5">
                    <x-ui.input name="title" :label="__('Headline')" :value="$post->title" required autofocus maxlength="180" />
                    <div class="grid gap-5 sm:grid-cols-2">
                        <x-ui.select name="category" :label="__('Category')" :value="$post->category" :options="NewsPost::categoryLabels()" required />
                        <x-ui.select name="area" :label="__('Posted by')" :value="$area" :options="$areas" required :hint="__('Decides which executives can edit it.')" />
                    </div>
                    <x-ui.input name="excerpt" :label="__('Summary')" :value="$post->excerpt" maxlength="300" :hint="__('One or two sentences under the headline, and on cards and link previews.')" />
                    <fieldset>
                        <legend class="text-sm font-medium text-ink">{{ __('Who can read it') }}</legend>
                        <div class="mt-2 grid gap-2 sm:grid-cols-2">
                            @foreach (['public' => [__('Everyone'), __('On the public News page.'), 'globe'], 'members' => [__('Members only'), __('Proprietors, staff and executives who are signed in.'), 'lock']] as $value => [$label, $help, $icon])
                                <label class="flex cursor-pointer gap-3 rounded-2xl border border-line p-4 has-checked:border-brand-600 has-checked:bg-brand-50/60 has-focus-visible:ring-2 has-focus-visible:ring-brand-600">
                                    <input type="radio" name="audience" value="{{ $value }}" class="mt-0.5 size-5 border-line text-brand-600 focus:ring-0" @checked(old('audience', $post->audience ?? 'public') === $value)>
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

            <x-ui.card :title="__('Story')">
                <x-ui.markdown name="body" :label="__('Body')" :value="$post->body" rows="16" required maxlength="50000"
                    :hint="__('Use the toolbar for headings, lists and links, or type Markdown (**bold**, - list). Preview shows exactly how it will look.')" />
            </x-ui.card>

            <x-ui.card :title="__('Attachments')" :description="__('Circular PDFs, forms or spreadsheets readers can download. Up to :count files, :size MB each.', ['count' => NewsPost::MAX_FILES, 'size' => NewsPost::FILE_MAX_KB / 1024])">
                <div class="space-y-3" x-data="{ picked: [] }">
                    @if ($files->isNotEmpty())
                        <ul class="divide-y divide-line rounded-xl border border-line">
                            @foreach ($files as $file)
                                <li class="flex items-center gap-3 px-3 py-2.5">
                                    <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-700"><x-ui.icon :name="NewsPost::fileIcon($file)" size="size-4" /></span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate text-sm font-medium text-ink">{{ $file->name }}</span>
                                        <span class="block text-xs text-muted uppercase">{{ pathinfo($file->file_name, PATHINFO_EXTENSION) }} · {{ $file->human_readable_size }}</span>
                                    </span>
                                    <label class="flex min-h-11 shrink-0 cursor-pointer items-center gap-2 text-sm text-muted">
                                        <input type="checkbox" name="remove_files[]" value="{{ $file->id }}" class="size-5 rounded border-line text-danger focus:ring-danger"> {{ __('Remove') }}
                                    </label>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                    <label class="flex min-h-24 cursor-pointer flex-col items-center justify-center gap-1 rounded-xl border border-dashed border-line bg-canvas px-4 py-4 text-center hover:border-brand-300 hover:bg-brand-50/40 has-focus-visible:ring-2 has-focus-visible:ring-brand-600">
                        <x-ui.icon name="cloud-upload" class="text-brand-700" />
                        <span class="text-sm font-semibold text-ink">{{ __('Add files') }}</span>
                        <span class="text-xs text-muted">{{ __('PDF, Word, Excel, JPG or PNG') }}</span>
                        <input type="file" name="files[]" multiple accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png" class="sr-only" x-on:change="picked = Array.from($event.target.files).map(f => f.name)">
                    </label>
                    <ul x-cloak x-show="picked.length" class="space-y-1 text-sm text-ink">
                        <template x-for="name in picked" :key="name">
                            <li class="flex items-center gap-2"><x-ui.icon name="paperclip" size="size-4" class="text-muted" /><span class="truncate" x-text="name"></span></li>
                        </template>
                    </ul>
                    @error('files') <p class="text-sm font-medium text-danger">{{ $message }}</p> @enderror
                    @error('files.*') <p class="text-sm font-medium text-danger">{{ $message }}</p> @enderror
                </div>
            </x-ui.card>
        </div>

        <div class="space-y-6 lg:sticky lg:top-24 lg:self-start">
            <x-ui.card>
                <div class="space-y-4" x-data="{ at: @js($publishAt), get later() { return this.at && new Date(this.at) > new Date() } }">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-sm font-semibold text-ink">{{ __('Status') }}</p>
                        <x-ui.badge :tone="$statusTone" dot>{{ $statusLabel }}</x-ui.badge>
                    </div>

                    <div class="space-y-1.5">
                        <label for="publish_at" class="block text-sm font-medium text-ink">{{ __('Publish date') }}</label>
                        <input id="publish_at" type="datetime-local" name="publish_at" x-model="at" class="field min-h-11 py-2.5" aria-describedby="publish-at-hint">
                        <p id="publish-at-hint" class="text-xs text-muted">{{ __('Empty: publish now. A future time schedules it.') }}</p>
                        @error('publish_at') <p class="text-sm font-medium text-danger">{{ $message }}</p> @enderror
                    </div>

                    <x-ui.checkbox name="pinned" :label="__('Pin to the top of the News page')" :checked="$post->pinned" />

                    <div class="space-y-2 border-t border-line pt-4">
                        @if (! $live)
                            <button type="submit" name="action" value="publish" class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl bg-brand-600 px-5 text-sm font-semibold text-white transition-colors hover:bg-brand-700">
                                <x-ui.icon name="send" size="size-4" /><span x-text="later ? @js(__('Schedule')) : @js(__('Publish now'))">{{ __('Publish') }}</span>
                            </button>
                            <x-ui.button type="submit" name="action" value="draft" variant="secondary" class="w-full">{{ __('Save draft') }}</x-ui.button>
                        @else
                            <x-ui.button type="submit" name="action" value="save" icon="check" class="w-full">{{ __('Save changes') }}</x-ui.button>
                            <x-ui.button type="submit" name="action" value="unpublish" variant="secondary" class="w-full">{{ __('Unpublish (back to draft)') }}</x-ui.button>
                        @endif
                        <x-ui.button :href="route('news.manage')" variant="ghost" class="w-full">{{ __('Cancel') }}</x-ui.button>
                    </div>
                </div>
            </x-ui.card>

            <x-ui.card :title="__('Cover image')">
                <div x-data="{ preview: @js($cover), removed: false, pick(e) { const f = e.target.files[0]; if (f) { this.preview = URL.createObjectURL(f); this.removed = false } } }">
                    <div class="relative aspect-[16/9] overflow-hidden rounded-xl border border-dashed border-line bg-canvas">
                        <template x-if="preview && ! removed">
                            <img x-bind:src="preview" alt="" class="absolute inset-0 size-full object-cover">
                        </template>
                        <div x-show="! preview || removed" class="absolute inset-0 flex flex-col items-center justify-center gap-1 px-4 text-center text-xs text-muted">
                            <x-ui.icon name="image" size="size-6" class="text-placeholder" />
                            {{ __('No cover: the category colour is used') }}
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
                    <p class="mt-2 text-xs text-muted">{{ __('JPG, PNG or WebP, landscape, up to :size MB.', ['size' => NewsPost::COVER_MAX_KB / 1024]) }}</p>
                    @error('cover') <p class="mt-1 text-sm font-medium text-danger">{{ $message }}</p> @enderror
                </div>
            </x-ui.card>
        </div>
    </form>

    @if ($post->exists)
        <section class="mx-auto mt-10 max-w-5xl rounded-2xl border border-danger/20 bg-danger-50/40 p-5" aria-labelledby="danger-heading">
            <h2 id="danger-heading" class="font-semibold text-ink">{{ __('Delete this post') }}</h2>
            <p class="mt-1 text-sm text-muted">{{ __('It disappears from the News page and links to it stop working. Unpublishing keeps it as a draft instead.') }}</p>
            <form method="POST" action="{{ route('news.destroy', $post) }}" class="mt-4" data-confirm="{{ __('Delete this post and its files for good?') }}" data-confirm-action="{{ __('Delete post') }}" data-confirm-tone="danger">
                @csrf
                @method('DELETE')
                <x-ui.button type="submit" variant="danger" icon="trash-2">{{ __('Delete post') }}</x-ui.button>
            </form>
        </section>
    @endif
</x-layouts.app>
