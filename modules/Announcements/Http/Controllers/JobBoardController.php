<?php

namespace Modules\Announcements\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\State;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Modules\Announcements\Models\JobApplication;
use Modules\Announcements\Models\JobListing;

/**
 * The public job board: open roles at member schools and chapters, with
 * search and filters, and the job page with its "Apply" panel.
 */
class JobBoardController extends Controller
{
    private const PER_PAGE = 12;

    public function index(Request $request): View
    {
        $filters = [
            'q' => mb_substr(trim((string) $request->query('q')), 0, 80),
            'state' => ctype_digit((string) $request->query('state')) ? (int) $request->query('state') : null,
            'category' => in_array($request->query('category'), JobListing::CATEGORIES, true) ? (string) $request->query('category') : '',
            'type' => in_array($request->query('type'), JobListing::TYPES, true) ? (string) $request->query('type') : '',
            'sort' => $request->query('sort') === 'closing' ? 'closing' : 'newest',
        ];

        $jobs = JobListing::query()
            ->open()
            ->search($filters['q'])
            ->when($filters['state'], fn (Builder $q, int $state) => $q->where('state_id', $state))
            ->when($filters['category'] !== '', fn (Builder $q) => $q->where('category', $filters['category']))
            ->when($filters['type'] !== '', fn (Builder $q) => $q->where('employment_type', $filters['type']))
            ->with(['school:id,name', 'state:id,name', 'chapter:id,name'])
            ->when(
                $filters['sort'] === 'closing',
                fn (Builder $q) => $q->orderByRaw('closes_at is null')->orderBy('closes_at'),
                fn (Builder $q) => $q->latest('published_at'),
            )
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        // Open roles per facet for the filter column: each count applies every filter but its own.
        $facet = fn (string $column, string $skip): array => JobListing::query()
            ->open()
            ->search($filters['q'])
            ->when($filters['state'], fn (Builder $q, int $state) => $q->where('state_id', $state))
            ->when($skip !== 'category' && $filters['category'] !== '', fn (Builder $q) => $q->where('category', $filters['category']))
            ->when($skip !== 'type' && $filters['type'] !== '', fn (Builder $q) => $q->where('employment_type', $filters['type']))
            ->selectRaw($column.' as facet, count(*) as aggregate')
            ->groupBy($column)
            ->pluck('aggregate', 'facet')
            ->map(fn ($count) => (int) $count)
            ->all();

        $open = fn (): Builder => JobListing::query()->open();

        return view('announcements::jobs.index', [
            'jobs' => $jobs,
            'categoryCounts' => $facet('category', 'category'),
            'typeCounts' => $facet('employment_type', 'type'),
            'figures' => [
                [$open()->count(), __('Open roles')],
                [$open()->whereNotNull('school_id')->distinct()->count('school_id'), __('Schools hiring')],
                [$open()->whereNotNull('state_id')->distinct()->count('state_id'), __('States')],
            ],
            'filters' => $filters,
            'filtered' => $filters['q'] !== '' || $filters['state'] !== null || $filters['category'] !== '' || $filters['type'] !== '',
            // Plain array: the cache only unserialises scalars and arrays.
            'states' => Cache::remember('events.state-options', now()->addHour(), fn (): array => State::query()->orderBy('name')->pluck('name', 'id')->all()),
        ]);
    }

    public function show(Request $request, JobListing $job): View
    {
        $job->load(['school:id,name,lga,membership_status', 'state:id,name', 'chapter:id,name']);

        $canManage = $request->user() !== null && Gate::allows('manage', $job);
        abort_unless($job->isPublished() || $canManage, 404);

        $applied = $request->user()
            ? JobApplication::query()->where('job_listing_id', $job->id)->where('user_id', $request->user()->id)->first()
            : null;

        $similar = JobListing::query()
            ->open()
            ->whereKeyNot($job->getKey())
            ->with(['school:id,name', 'state:id,name', 'chapter:id,name'])
            ->orderByRaw('case when category = ? then 0 else 1 end', [$job->category])
            ->orderByRaw('case when state_id = ? then 0 else 1 end', [(int) $job->state_id])
            ->latest('published_at')
            ->limit(4)
            ->get();

        return view('announcements::jobs.show', [
            'job' => $job,
            'canManage' => $canManage,
            'canReview' => $request->user() !== null && Gate::allows('reviewApplications', $job),
            'applied' => $applied,
            'similar' => $similar,
        ]);
    }
}
