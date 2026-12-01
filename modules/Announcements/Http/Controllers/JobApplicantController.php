<?php

namespace Modules\Announcements\Http\Controllers;

use App\Enums\ScopeLevel;
use App\Http\Controllers\Controller;
use App\Models\RoleAssignment;
use App\Support\PhoneNumber;
use App\Support\Scope\ActiveContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Modules\Announcements\Models\JobApplication;
use Modules\Announcements\Models\JobListing;
use Modules\Announcements\Notifications\ApplicationUpdate;
use Spatie\Activitylog\Models\Activity;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The employer's side of applications: a pipeline per job (New →
 * Shortlisted → Interview → Offer → Hired, or Not selected), each
 * applicant's page with their CV, private notes and status changes, which
 * can be sent to the applicant by SMS/email. Guarded by
 * JobListingPolicy::reviewApplications.
 */
class JobApplicantController extends Controller
{
    public function __construct(private readonly ActiveContext $context) {}

    public function index(Request $request, JobListing $job): View
    {
        $this->authorizeReview($job);

        $status = in_array($request->query('status'), JobApplication::STATUSES, true) ? (string) $request->query('status') : 'all';
        $q = mb_substr(trim((string) $request->query('q')), 0, 80);

        $counts = $job->applications()
            ->toBase()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status')
            ->map(fn ($count) => (int) $count)
            ->all();

        $applications = $job->applications()
            ->with('media')
            ->when($status !== 'all', fn (Builder $query) => $query->where('status', $status))
            ->search($q)
            // Same order as next/previous on the applicant page; unopened ones are marked, not moved.
            ->latest()
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('announcements::jobs.applicants.index', [
            'job' => $job->load(['school:id,name', 'state:id,name', 'chapter:id,name']),
            'applications' => $applications,
            'counts' => $counts,
            'total' => array_sum($counts),
            'status' => $status,
            'q' => $q,
        ]);
    }

    public function show(Request $request, JobListing $job, JobApplication $application): View
    {
        $this->authorizeFor($job, $application);

        if ($application->viewed_at === null) {
            // Not a status change: keep it out of the activity log.
            $application->timestamps = false;
            $application->forceFill(['viewed_at' => now()])->saveQuietly();
            $application->timestamps = true;
        }

        $application->load(['media', 'reviewer:id,name', 'user:id,name']);

        // Next/previous in the same list the person came from (newest first).
        $siblings = $job->applications()->latest()->orderByDesc('id')->pluck('id');
        $index = $siblings->search($application->id);

        $history = Activity::query()
            ->where('subject_type', $application->getMorphClass())
            ->where('subject_id', $application->id)
            ->with('causer')
            ->latest()
            ->limit(20)
            ->get();

        return view('announcements::jobs.applicants.show', [
            'job' => $job->load(['school:id,name']),
            'application' => $application,
            'previous' => $index !== false && $index > 0 ? $siblings[$index - 1] : null,
            'next' => $index !== false && $index < $siblings->count() - 1 ? $siblings[$index + 1] : null,
            'position' => $index === false ? null : $index + 1,
            'total' => $siblings->count(),
            'history' => $history,
        ]);
    }

    public function update(Request $request, JobListing $job, JobApplication $application): RedirectResponse
    {
        $this->authorizeFor($job, $application);

        $data = $request->validate([
            'status' => ['required', Rule::in(array_diff(JobApplication::STATUSES, [JobApplication::WITHDRAWN]))],
            'notify' => ['nullable', 'boolean'],
            'message' => ['nullable', 'string', 'max:300'],
        ]);

        if ($application->status === JobApplication::WITHDRAWN) {
            return back()->withErrors(['status' => __('The applicant withdrew. They can apply again if they want to.')]);
        }

        $changed = $application->status !== $data['status'];
        $application->forceFill([
            'status' => $data['status'],
            'status_changed_at' => $changed ? now() : $application->status_changed_at,
            'reviewed_by' => $request->user()->id,
        ])->save();

        $told = false;
        if ($request->boolean('notify') && in_array($data['status'], JobApplication::NOTIFIABLE, true) && ($changed || filled($data['message'] ?? null))) {
            $application->setRelation('job', $job);
            Notification::send(ApplicationUpdate::routesFor($application), new ApplicationUpdate($application, ApplicationUpdate::STATUS, $data['message'] ?? null));
            activity('jobs')->performedOn($application)->causedBy($request->user())
                ->withProperties(['status' => $data['status']])->log('applicant notified');
            $told = true;
        }

        return back()->with('status', match (true) {
            $told => __(':name moved to :status and told by SMS.', ['name' => $application->name, 'status' => $application->statusLabel()]),
            $changed => __(':name moved to :status.', ['name' => $application->name, 'status' => $application->statusLabel()]),
            default => __('No change.'),
        });
    }

    public function notes(Request $request, JobListing $job, JobApplication $application): RedirectResponse
    {
        $this->authorizeFor($job, $application);

        $notes = $request->validate(['notes' => ['nullable', 'string', 'max:5000']])['notes'] ?? null;
        $application->timestamps = false;
        $application->forceFill(['notes' => $notes])->saveQuietly();

        return back()->with('status', __('Notes saved.'));
    }

    public function cv(JobListing $job, JobApplication $application): BinaryFileResponse
    {
        $this->authorizeFor($job, $application);

        $media = $application->getFirstMedia('cv');
        abort_if($media === null, 404);

        return response()->download($media->getPath(), $application->safeFileName().'.'.pathinfo($media->file_name, PATHINFO_EXTENSION), [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function export(Request $request, JobListing $job): StreamedResponse
    {
        $this->authorizeReview($job);

        activity('jobs')->performedOn($job)->causedBy($request->user())->log('applicants exported');

        return response()->streamDownload(function () use ($job) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // Excel: read as UTF-8
            fputcsv($out, [__('Reference'), __('Name'), __('Phone'), __('Email'), __('Location'), __('Qualification'), __('Experience (years)'), __('Status'), __('Applied'), __('CV')]);

            $job->applications()->with('media')->orderBy('id')->chunkById(200, function ($applications) use ($out) {
                foreach ($applications as $application) {
                    fputcsv($out, [
                        $application->reference,
                        $this->csvSafe($application->name),
                        $this->csvSafe(PhoneNumber::format($application->phone)),
                        $this->csvSafe($application->email),
                        $this->csvSafe($application->location),
                        $application->qualificationLabel(),
                        $application->experience_years,
                        $application->statusLabel(),
                        $application->created_at?->timezone(config('app.timezone'))->format('Y-m-d H:i'),
                        $application->hasCv() ? __('Yes') : __('No'),
                    ]);
                }
            });

            fclose($out);
        }, Str::slug($job->title).'-applicants.csv', ['Content-Type' => 'text/csv; charset=utf-8']);
    }

    private function authorizeFor(JobListing $job, JobApplication $application): void
    {
        abort_unless($application->job_listing_id === $job->id, 404);
        $this->authorizeReview($job);
    }

    /**
     * A proprietor who is signed in under another role (say, as a chapter
     * executive) and opens their school's applicants - from the "new
     * application" notice, for instance - is moved to their school role.
     */
    private function authorizeReview(JobListing $job): void
    {
        if (! Gate::allows('reviewApplications', $job) && $job->school_id !== null) {
            $schoolRole = $this->context->assignments()->first(fn (RoleAssignment $assignment) => $assignment->scope_type === ScopeLevel::School
                && $assignment->scope_id === $job->school_id
                && $assignment->role->permissions->contains('name', 'jobs.manage'));

            if ($schoolRole) {
                $this->context->switchTo($schoolRole);
                session()->flash('status', __('Switched to your :school role to show its applicants.', ['school' => $job->employerName()]));
            }
        }

        Gate::authorize('reviewApplications', $job);
    }

    /** Spreadsheet formula guard: a leading = + - @ (or tab/CR) becomes text. */
    private function csvSafe(?string $value): string
    {
        $value = (string) $value;

        return $value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true) ? "'".$value : $value;
    }
}
