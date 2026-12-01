<?php

namespace Modules\Announcements\Http\Controllers;

use App\Enums\ScopeLevel;
use App\Http\Controllers\Controller;
use App\Models\School;
use App\Support\Money;
use App\Support\PhoneNumber;
use App\Support\Scope\ActiveContext;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Modules\Announcements\Models\JobApplication;
use Modules\Announcements\Models\JobListing;
use Modules\Announcements\Notifications\ApplicationUpdate;
use Modules\Announcements\Support\OrgAreas;

/**
 * Posting and running vacancies (jobs.manage). A proprietor posts for their
 * own school; executives post for their area and moderate listings in it.
 */
class ManageJobController extends Controller
{
    private const TABS = ['open', 'drafts', 'closed'];

    public function __construct(
        private readonly ActiveContext $context,
        private readonly OrgAreas $areas,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('jobs.manage');

        $tab = in_array($request->query('tab'), self::TABS, true) ? (string) $request->query('tab') : 'open';
        $q = mb_substr(trim((string) $request->query('q')), 0, 80);

        $counts = collect(self::TABS)->mapWithKeys(fn (string $key) => [$key => $this->inTab($key, $q)->count()]);

        $jobs = $this->inTab($tab, $q)
            ->with(['school:id,name', 'state:id,name', 'chapter:id,name'])
            ->withApplicationCounts()
            ->orderByDesc($tab === 'drafts' ? 'updated_at' : 'published_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('announcements::jobs.manage', compact('jobs', 'tab', 'counts', 'q'));
    }

    public function create(): View
    {
        Gate::authorize('jobs.manage');
        abort_if($this->areas->options(true) === [], 403);

        $school = $this->postingSchool();

        return view('announcements::jobs.form', [
            'job' => new JobListing([
                'employment_type' => 'full_time',
                'category' => 'teaching',
                'openings' => 1,
                'apply_method' => 'platform',
                'school_name' => $school?->name,
                'location' => $school ? trim(implode(', ', array_filter([$school->lga, $school->state?->name])), ', ') : null,
            ]),
            'areas' => $this->areas->options(true),
            'area' => $this->areas->default(true),
            'school' => $school,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('jobs.manage');

        $data = $this->validated($request);
        $job = new JobListing([
            ...$this->attributes($data),
            ...['school_id' => null],
            ...$this->areas->resolve($data['area'] ?? (string) $this->areas->default(true), true),
            'author_id' => $request->user()->id,
            'published_at' => $request->input('action') === 'publish' || $request->boolean('publish') ? now() : null,
        ]);
        $job->save();

        return redirect()->route('jobs.manage', $job->published_at ? [] : ['tab' => 'drafts'])
            ->with('status', $job->published_at ? __('Job published. It is on the job board now.') : __('Draft saved.'));
    }

    public function edit(JobListing $job): View
    {
        Gate::authorize('manage', $job);

        $areas = $this->areas->options(true);
        if (($key = $job->areaKey()) && ! array_key_exists($key, $areas)) {
            $areas = [$key => $job->organiserLabel()] + $areas;
        }

        return view('announcements::jobs.form', [
            'job' => $job->loadCount('applications'),
            'areas' => $areas,
            'area' => $job->areaKey(),
            'school' => $job->level === 'school' ? $job->school : null,
        ]);
    }

    public function update(Request $request, JobListing $job): RedirectResponse
    {
        Gate::authorize('manage', $job);

        $data = $this->validated($request, $job);
        $job->fill($this->attributes($data));

        if (isset($data['area']) && $data['area'] !== $job->areaKey()) {
            $job->fill(['school_id' => null, ...$this->areas->resolve($data['area'], true)]);
        }

        $action = $request->input('action') ?? ($request->boolean('publish') ? 'publish' : ($request->boolean('unpublish') ? 'unpublish' : 'save'));
        match ($action) {
            'publish' => $job->published_at ??= now(),
            'unpublish', 'draft' => $job->published_at = null,
            default => null,
        };

        // A new closing date in the future reopens a role that had passed its deadline.
        $job->save();

        return redirect()->route('jobs.manage', $job->published_at ? [] : ['tab' => 'drafts'])->with('status', __('Job updated.'));
    }

    /**
     * Mark the role filled. Optionally tell everyone still waiting that it
     * has gone to someone else (they move to "Not selected").
     */
    public function close(Request $request, JobListing $job): RedirectResponse
    {
        Gate::authorize('manage', $job);

        $notify = $request->boolean('notify_others') && Gate::allows('reviewApplications', $job);

        $waiting = DB::transaction(function () use ($job, $notify, $request) {
            $job->forceFill(['filled_at' => now()])->save();

            if (! $notify) {
                return collect();
            }

            $waiting = $job->applications()->whereIn('status', [JobApplication::NEW, JobApplication::SHORTLISTED, JobApplication::INTERVIEW])->get();
            foreach ($waiting as $application) {
                $application->forceFill([
                    'status' => JobApplication::REJECTED,
                    'status_changed_at' => now(),
                    'reviewed_by' => $request->user()->id,
                ])->save();
            }

            return $waiting;
        });

        foreach ($waiting as $application) {
            $application->setRelation('job', $job);
            Notification::send(ApplicationUpdate::routesFor($application), new ApplicationUpdate($application, ApplicationUpdate::STATUS, __('The role has now been filled. Thank you for your interest.')));
        }

        return redirect()->route('jobs.manage', ['tab' => 'closed'])->with('status', $waiting->isNotEmpty()
            ? trans_choice('Role marked as filled. :count applicant was told.|Role marked as filled. :count applicants were told.', $waiting->count())
            : __('Role marked as filled. It is off the job board.'));
    }

    public function reopen(Request $request, JobListing $job): RedirectResponse
    {
        Gate::authorize('manage', $job);

        $closes = $request->validate(['closes_at' => ['nullable', 'date', 'after:today']])['closes_at'] ?? null;

        $job->forceFill([
            'filled_at' => null,
            'closes_at' => $closes ? CarbonImmutable::parse($closes, config('app.timezone'))->endOfDay()->utc() : ($job->isPastDeadline() ? null : $job->closes_at),
            'published_at' => $job->published_at ?? now(),
        ])->save();

        return redirect()->route('jobs.manage')->with('status', __('The role is open again.'));
    }

    /** Drafts, and roles nobody applied to, can go; anything else is closed instead. */
    public function destroy(JobListing $job): RedirectResponse
    {
        Gate::authorize('manage', $job);

        if ($job->applications()->exists()) {
            return back()->withErrors(['job' => __('People have applied for this role. Mark it as filled instead, so their applications are kept.')]);
        }

        activity('jobs')->performedOn($job)->withProperties(['title' => $job->title])->log('deleted');
        $job->delete();

        return redirect()->route('jobs.manage')->with('status', __('Job deleted.'));
    }

    /**
     * @return Builder<JobListing>
     */
    private function inTab(string $tab, string $search): Builder
    {
        $query = JobListing::query()->manageableBy($this->context)->search($search);

        return match ($tab) {
            'drafts' => $query->whereNull('published_at'),
            'closed' => $query->closed(),
            default => $query->open(),
        };
    }

    private function postingSchool(): ?School
    {
        return $this->context->level() === ScopeLevel::School
            ? School::query()->with('state:id,name')->find($this->context->schoolId())
            : null;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function attributes(array $data): array
    {
        $attributes = collect($data)->only([
            'title', 'school_name', 'location', 'employment_type', 'category', 'openings',
            'contact_email', 'summary', 'body', 'requirements', 'apply_method', 'apply_url',
        ])->all();

        $attributes['salary_min'] = Money::toKobo($data['salary_min'] ?? null);
        $attributes['salary_max'] = Money::toKobo($data['salary_max'] ?? null);
        $attributes['contact_phone'] = isset($data['contact_phone']) ? PhoneNumber::normalize($data['contact_phone']) : null;
        $attributes['closes_at'] = isset($data['closes_at'])
            ? CarbonImmutable::parse($data['closes_at'], config('app.timezone'))->endOfDay()->utc()
            : null;
        $attributes['openings'] = (int) ($data['openings'] ?? 1);

        if (($attributes['apply_method'] ?? 'platform') !== 'link') {
            $attributes['apply_url'] = null;
        }

        return $attributes;
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?JobListing $job = null): array
    {
        $areas = array_keys($this->areas->options(true));
        if ($job && ($key = $job->areaKey())) {
            $areas[] = $key;
        }

        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'area' => ['sometimes', 'required', 'string', Rule::in($areas)],
            'school_name' => ['nullable', 'string', 'max:180'],
            'location' => ['nullable', 'string', 'max:180'],
            'employment_type' => ['required', Rule::in(JobListing::TYPES)],
            'category' => ['sometimes', 'required', Rule::in(JobListing::CATEGORIES)],
            'openings' => ['nullable', 'integer', 'min:1', 'max:500'],
            'salary_min' => ['nullable', 'string', 'max:20'],
            'salary_max' => ['nullable', 'string', 'max:20'],
            'summary' => ['nullable', 'string', 'max:300'],
            'body' => ['required', 'string', 'max:20000'],
            'requirements' => ['nullable', 'string', 'max:3000'],
            'apply_method' => ['sometimes', 'required', Rule::in(JobListing::APPLY_METHODS)],
            'apply_url' => ['nullable', 'required_if:apply_method,link', 'url:http,https', 'max:500'],
            'contact_email' => ['nullable', 'required_if:apply_method,email', 'email', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:40'],
            'closes_at' => ['nullable', 'date', 'after:today'],
        ], [
            'apply_url.required_if' => __('Add the link where people apply.'),
            'contact_email.required_if' => __('Add the email address applications go to.'),
        ]);

        foreach (['salary_min', 'salary_max'] as $field) {
            if (filled($data[$field] ?? null) && Money::toKobo($data[$field]) === null) {
                throw ValidationException::withMessages([$field => __('Enter an amount in naira, like 85,000.')]);
            }
        }

        if (filled($data['salary_min'] ?? null) && filled($data['salary_max'] ?? null) && Money::toKobo($data['salary_max']) < Money::toKobo($data['salary_min'])) {
            throw ValidationException::withMessages(['salary_max' => __('The top of the range must be at least the bottom.')]);
        }

        if (filled($data['contact_phone'] ?? null) && PhoneNumber::normalize($data['contact_phone']) === null) {
            throw ValidationException::withMessages(['contact_phone' => __('Enter a Nigerian phone number, like 0803 123 4567.')]);
        }

        // Older listings had no category / apply method in the form.
        $data['category'] ??= $job->category ?? 'teaching';
        $data['apply_method'] ??= $job->apply_method ?? 'platform';

        return $data;
    }
}
