<?php

namespace Modules\Announcements\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Support\Scope\ActiveContext;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Modules\Announcements\Models\NewsPost;
use Modules\Announcements\Support\Markdown;
use Modules\Announcements\Support\OrgAreas;

/**
 * Executives (announcements.send) write, schedule, pin and publish the news
 * of their own area. Everything here is scoped by NewsPostPolicy::manage.
 */
class ManageNewsController extends Controller
{
    private const TABS = ['published', 'scheduled', 'drafts'];

    public function __construct(
        private readonly ActiveContext $context,
        private readonly OrgAreas $areas,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('announcements.send');

        $tab = in_array($request->query('tab'), self::TABS, true) ? (string) $request->query('tab') : 'published';
        $q = mb_substr(trim((string) $request->query('q')), 0, 80);

        $counts = collect(self::TABS)->mapWithKeys(fn (string $key) => [$key => $this->inTab($key, $q)->count()]);

        $posts = $this->inTab($tab, $q)
            ->with(['media', 'state:id,name', 'chapter:id,name', 'author:id,name'])
            ->when($tab === 'scheduled', fn (Builder $q) => $q->orderBy('published_at'))
            ->when($tab === 'published', fn (Builder $q) => $q->orderByDesc('pinned')->orderByDesc('published_at'))
            ->orderByDesc('updated_at')
            ->paginate(15)
            ->withQueryString();

        return view('announcements::news.manage', compact('posts', 'tab', 'counts', 'q'));
    }

    public function create(): View
    {
        Gate::authorize('announcements.send');
        abort_if($this->areas->options() === [], 403);

        return view('announcements::news.form', [
            'post' => new NewsPost(['category' => 'news', 'audience' => 'public']),
            'areas' => $this->areas->options(),
            'area' => $this->areas->default(),
            'files' => collect(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('announcements.send');

        $data = $this->validated($request);
        $post = new NewsPost([
            ...$this->attributes($data),
            ...$this->areas->resolve($data['area'] ?? (string) $this->areas->default()),
            'author_id' => $request->user()->id,
        ]);
        $this->applyAction($request, $post, $data);
        $post->save();
        $this->saveMedia($request, $post);

        return $this->done($post, __('Post published.'), __('Draft saved.'));
    }

    public function edit(NewsPost $news): View
    {
        Gate::authorize('manage', $news);

        $areas = $this->areas->options();
        if (($key = $news->areaKey()) && ! array_key_exists($key, $areas)) {
            $areas = [$key => $news->organiserLabel()] + $areas;
        }

        return view('announcements::news.form', [
            'post' => $news->load('media'),
            'areas' => $areas,
            'area' => $news->areaKey(),
            'files' => $news->getMedia('files'),
        ]);
    }

    public function update(Request $request, NewsPost $news): RedirectResponse
    {
        Gate::authorize('manage', $news);

        $data = $this->validated($request, $news);
        $news->fill($this->attributes($data));

        if (isset($data['area']) && $data['area'] !== $news->areaKey()) {
            $news->fill($this->areas->resolve($data['area']));
        }

        $this->applyAction($request, $news, $data);
        $news->save();
        $this->saveMedia($request, $news);

        return $this->done($news, __('Post updated.'), __('Saved as a draft.'));
    }

    public function destroy(NewsPost $news): RedirectResponse
    {
        Gate::authorize('manage', $news);

        activity('news')->performedOn($news)->withProperties(['title' => $news->title])->log('deleted');
        $news->delete();

        return redirect()->route('news.manage')->with('status', __('Post deleted.'));
    }

    /** Renders Markdown for the editor's Preview tab (news, jobs and events forms). */
    public function preview(Request $request): JsonResponse
    {
        abort_unless(
            Gate::any(['announcements.send', 'jobs.manage', 'events.manage']),
            403,
        );

        $body = (string) $request->validate(['body' => ['nullable', 'string', 'max:50000']])['body'];

        return response()->json(['html' => (string) Markdown::render($body)]);
    }

    /**
     * publish (now, or at publish_at), draft, unpublish, or save (keep state).
     *
     * @param  array<string, mixed>  $data
     */
    private function applyAction(Request $request, NewsPost $post, array $data): void
    {
        $at = isset($data['publish_at'])
            ? CarbonImmutable::parse($data['publish_at'], config('app.timezone'))->utc()
            : null;

        $action = $request->input('action')
            ?? ($request->boolean('publish') ? 'publish' : ($request->boolean('unpublish') ? 'unpublish' : 'save'));

        match ($action) {
            'publish' => $post->published_at = $at ?? ($post->isPublished() ? $post->published_at : now()),
            'draft', 'unpublish' => $post->published_at = null,
            // Save changes on a live or scheduled post: a new date reschedules it.
            default => $post->published_at = $post->published_at && $at ? $at : $post->published_at,
        };
    }

    private function done(NewsPost $post, string $published, string $draft): RedirectResponse
    {
        $message = match (true) {
            $post->isScheduled() => __('Scheduled for :when.', ['when' => $post->published_at->timezone(config('app.timezone'))->translatedFormat('D j M, g:i a')]),
            $post->isPublished() => $published,
            default => $draft,
        };

        $tab = match (true) {
            $post->isScheduled() => 'scheduled',
            $post->isPublished() => null,
            default => 'drafts',
        };

        return redirect()->route('news.manage', array_filter(['tab' => $tab]))->with('status', $message);
    }

    /**
     * The active role's posts in one tab of the list.
     *
     * @return Builder<NewsPost>
     */
    private function inTab(string $tab, string $search): Builder
    {
        $query = NewsPost::query()->manageableBy($this->context)->search($search);

        return match ($tab) {
            'scheduled' => $query->scheduled(),
            'drafts' => $query->drafts(),
            default => $query->published(),
        };
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function attributes(array $data): array
    {
        return [
            ...collect($data)->only(['title', 'category', 'excerpt', 'body', 'audience'])->all(),
            'pinned' => (bool) ($data['pinned'] ?? false),
        ];
    }

    private function saveMedia(Request $request, NewsPost $post): void
    {
        if ($request->boolean('remove_cover')) {
            $post->clearMediaCollection('cover');
        }

        if ($request->hasFile('cover')) {
            $post->addMediaFromRequest('cover')
                ->usingFileName(Str::random(32).'.'.$request->file('cover')->extension())
                ->toMediaCollection('cover');
        }

        $remove = array_map('intval', (array) $request->input('remove_files', []));
        if ($remove !== []) {
            $post->getMedia('files')->whereIn('id', $remove)->each->delete();
        }

        /** @var list<UploadedFile> $uploads */
        $uploads = (array) $request->file('files', []);
        foreach ($uploads as $file) {
            $base = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'file';
            $post->addMedia($file)
                ->usingName(Str::limit(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME), 120, ''))
                ->usingFileName(Str::limit($base, 80, '').'.'.$file->extension())
                ->toMediaCollection('files');
        }
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?NewsPost $post = null): array
    {
        $areas = array_keys($this->areas->options());
        if ($post && ($key = $post->areaKey())) {
            $areas[] = $key;
        }

        $existing = $post ? $post->getMedia('files')->count() : 0;
        $removing = count((array) $request->input('remove_files', []));

        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'category' => ['sometimes', 'required', Rule::in(NewsPost::CATEGORIES)],
            'area' => ['sometimes', 'required', 'string', Rule::in($areas)],
            'audience' => ['required', Rule::in(NewsPost::AUDIENCES)],
            'excerpt' => ['nullable', 'string', 'max:300'],
            'body' => ['required', 'string', 'max:50000'],
            'pinned' => ['nullable', 'boolean'],
            'publish_at' => ['nullable', 'date'],
            'action' => ['nullable', Rule::in(['publish', 'draft', 'unpublish', 'save'])],
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.NewsPost::COVER_MAX_KB, 'dimensions:min_width=480,min_height=270'],
            'remove_cover' => ['nullable', 'boolean'],
            'files' => ['nullable', 'array', 'max:'.max(0, NewsPost::MAX_FILES - $existing + $removing)],
            'files.*' => ['file', 'mimes:'.implode(',', NewsPost::FILE_MIMES), 'max:'.NewsPost::FILE_MAX_KB],
            'remove_files' => ['nullable', 'array'],
            'remove_files.*' => ['integer'],
        ], [
            'files.max' => __('A post can have up to :max files.', ['max' => NewsPost::MAX_FILES]),
        ]);

        $data['category'] ??= $post->category ?? 'news';

        return $data;
    }
}
