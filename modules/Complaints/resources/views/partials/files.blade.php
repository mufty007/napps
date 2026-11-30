{{-- Files attached to a complaint entry. Downloads go through ComplaintController@file (policy-checked). --}}
<ul class="grid gap-2 sm:grid-cols-2">
    @foreach ($media as $file)
        <li>
            <a href="{{ route('complaints.files.show', [$complaint, $file]) }}" data-no-nav
                class="flex min-h-12 items-center gap-3 rounded-xl border border-line bg-white px-3 py-2 text-sm transition-colors hover:border-brand-300 hover:bg-brand-50/40">
                <span class="grid size-8 shrink-0 place-items-center rounded-lg bg-chip text-muted">
                    <x-ui.icon :name="str_starts_with((string) $file->mime_type, 'image/') ? 'image' : 'file-text'" size="size-4" />
                </span>
                <span class="min-w-0 flex-1">
                    <span class="block truncate font-medium text-ink">{{ $file->file_name }}</span>
                    <span class="block text-xs text-muted">{{ $file->human_readable_size }}</span>
                </span>
                <x-ui.icon name="download" size="size-4" class="shrink-0 text-placeholder" />
            </a>
        </li>
    @endforeach
</ul>
