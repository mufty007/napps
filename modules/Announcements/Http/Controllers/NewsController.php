<?php

namespace Modules\Announcements\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Support\Scope\ActiveContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Modules\Announcements\Models\NewsPost;
use Modules\Announcements\Policies\NewsPostPolicy;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * The public News & updates hub and the article page. Members-only posts are
 * listed for signed-in members; anyone else who follows a link sees the
 * headline and a prompt to sign in.
 */
class NewsController extends Controller
{
    private const PER_PAGE = 12;

    public function __construct(private readonly ActiveContext $context) {}

    public function index(Request $request): View
    {
        $member = NewsPostPolicy::isMember($this->context);
        $filters = [
            'category' => in_array($request->query('category'), NewsPost::CATEGORIES, true) ? (string) $request->query('category') : '',
            'q' => mb_substr(trim((string) $request->query('q')), 0, 80),
        ];

        $posts = NewsPost::query()
            ->published()
            ->visibleTo($member)
            ->when($filters['category'] !== '', fn (Builder $q) => $q->where('category', $filters['category']))
            ->search($filters['q'])
            ->with(['media', 'state:id,name', 'chapter:id,name'])
            // Pinned posts lead; then newest first.
            ->orderByDesc('pinned')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        $filtered = $filters['category'] !== '' || $filters['q'] !== '';
        // The newest post leads the first, unfiltered page (Mural "Featured post").
        $lead = ! $filtered && $posts->onFirstPage() ? $posts->first() : null;

        $visible = fn (): Builder => NewsPost::query()->published()->visibleTo($member);

        return view('announcements::news.index', [
            'posts' => $posts,
            'lead' => $lead,
            'filters' => $filters,
            'filtered' => $filtered,
            // Posts per category for the filter column (the search applies, the category does not).
            'categoryCounts' => $visible()
                ->search($filters['q'])
                ->selectRaw('category, count(*) as aggregate')
                ->groupBy('category')
                ->pluck('aggregate', 'category')
                ->map(fn ($count) => (int) $count)
                ->all(),
            'figures' => [
                [$visible()->count(), __('Updates published')],
                [$visible()->where('published_at', '>=', now()->subDays(30))->count(), __('In the last 30 days')],
                [$visible()->where('category', 'circular')->count(), __('Circulars')],
            ],
            'member' => $member,
        ]);
    }

    public function show(Request $request, NewsPost $news): View
    {
        $news->load(['media', 'state:id,name', 'chapter:id,name', 'author:id,name']);

        $canManage = $request->user() !== null && Gate::allows('manage', $news);
        abort_unless($news->isPublished() || $canManage, 404);

        // Members-only and the reader is not a member: show the headline, not the story.
        $locked = ! Gate::allows('view', $news);

        $more = NewsPost::query()
            ->published()
            ->visibleTo(NewsPostPolicy::isMember($this->context))
            ->whereKeyNot($news->getKey())
            ->with(['media', 'state:id,name', 'chapter:id,name'])
            ->orderByRaw('case when category = ? then 0 else 1 end', [$news->category])
            ->orderByDesc('published_at')
            ->limit(3)
            ->get();

        return view('announcements::news.show', [
            'post' => $news,
            'locked' => $locked,
            'canManage' => $canManage,
            'files' => $locked ? collect() : $news->getMedia('files'),
            'more' => $more,
        ]);
    }

    public function cover(Request $request, NewsPost $news): BinaryFileResponse
    {
        abort_unless($news->isPublished() || ($request->user() !== null && Gate::allows('manage', $news)), 404);

        $media = $news->getFirstMedia('cover');
        abort_if($media === null, 404);

        $conversion = ! $request->boolean('full') && $media->hasGeneratedConversion('card') ? 'card' : '';
        $public = $news->isPublished() && ! $news->isMembersOnly();

        return response()->file($media->getPath($conversion), [
            // The URL carries ?v=<updated time>, so a new cover gets a new URL.
            'Cache-Control' => ($public ? 'public' : 'private').', max-age=2592000, immutable',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /** An attachment (circular PDF, form...), for whoever may read the post. */
    public function file(Request $request, NewsPost $news, Media $media): BinaryFileResponse
    {
        abort_unless(
            $media->model_type === $news->getMorphClass()
            && (int) $media->model_id === $news->getKey()
            && $media->collection_name === 'files',
            404,
        );
        abort_unless(Gate::allows('view', $news), $request->user() ? 403 : 404);

        return response()->download($media->getPath(), $media->file_name, [
            'Cache-Control' => 'private, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
