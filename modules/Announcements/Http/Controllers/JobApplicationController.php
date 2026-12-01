<?php

namespace Modules\Announcements\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Support\PhoneNumber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Modules\Announcements\Models\JobApplication;
use Modules\Announcements\Models\JobListing;
use Modules\Announcements\Notifications\ApplicationUpdate;
use Modules\Announcements\Notifications\NewJobApplication;

/**
 * Applying for a job on the platform. Applicants do not need an account:
 * they get a reference by SMS and a private (signed) link to follow the
 * application or withdraw it.
 */
class JobApplicationController extends Controller
{
    public function create(Request $request, JobListing $job): View|RedirectResponse
    {
        abort_unless($job->isPublished(), 404);

        if (! $job->acceptsApplicationsHere()) {
            return redirect()->route('jobs.show', $job);
        }

        $job->load(['school:id,name', 'state:id,name', 'chapter:id,name']);

        return view('announcements::jobs.apply', [
            'job' => $job,
            'user' => $request->user(),
        ]);
    }

    public function store(Request $request, JobListing $job): RedirectResponse
    {
        abort_unless($job->isPublished(), 404);

        if (! $job->acceptsApplicationsHere()) {
            return redirect()->route('jobs.show', $job)->withErrors(['job' => __('This role is no longer taking applications.')]);
        }

        // Bots fill every field; people never see this one.
        if (filled($request->input('website'))) {
            return redirect()->route('jobs.show', $job);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'phone' => ['required', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'location' => ['nullable', 'string', 'max:120'],
            'qualification' => ['nullable', Rule::in(JobApplication::QUALIFICATIONS)],
            'experience_years' => ['nullable', 'integer', 'min:0', 'max:60'],
            'cover_note' => ['required', 'string', 'min:30', 'max:3000'],
            'cv' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:'.JobApplication::CV_MAX_KB],
            'consent' => ['accepted'],
        ], [
            'cover_note.min' => __('Tell the school a little more about yourself (at least :min characters).'),
            'consent.accepted' => __('Please agree so the school can use your details to consider you.'),
        ]);

        $phone = PhoneNumber::normalize($data['phone']);
        if ($phone === null) {
            throw ValidationException::withMessages(['phone' => __('Enter a Nigerian phone number, like 0803 123 4567.')]);
        }

        $application = DB::transaction(function () use ($request, $job, $data, $phone) {
            $existing = JobApplication::query()
                ->where('job_listing_id', $job->id)
                ->where('phone', $phone)
                ->lockForUpdate()
                ->first();

            if ($existing && $existing->status !== JobApplication::WITHDRAWN) {
                throw ValidationException::withMessages([
                    'phone' => __('This phone number has already applied for this role. Use the link in the SMS we sent to follow it.'),
                ]);
            }

            $attributes = [
                'user_id' => $request->user()?->id,
                'name' => Str::squish($data['name']),
                'phone' => $phone,
                'email' => $data['email'] ?? null,
                'location' => $data['location'] ?? null,
                'qualification' => $data['qualification'] ?? null,
                'experience_years' => $data['experience_years'] ?? null,
                'cover_note' => trim($data['cover_note']),
                'status' => JobApplication::NEW,
                'viewed_at' => null,
                'status_changed_at' => now(),
                'consented_at' => now(),
            ];

            // Someone who withdrew can apply again: reuse their row (one per phone per job).
            $application = $existing ? tap($existing)->update($attributes) : $job->applications()->create($attributes);

            if ($request->hasFile('cv')) {
                $application->addMediaFromRequest('cv')
                    ->usingName(Str::limit(pathinfo($request->file('cv')->getClientOriginalName(), PATHINFO_FILENAME), 120, ''))
                    ->usingFileName(Str::random(32).'.'.$request->file('cv')->extension())
                    ->toMediaCollection('cv');
            } elseif ($existing) {
                $application->clearMediaCollection('cv');
            }

            return $application;
        });

        $application->setRelation('job', $job);
        Notification::send(ApplicationUpdate::routesFor($application), new ApplicationUpdate($application));
        $job->author?->notify(new NewJobApplication($application));

        return redirect()->to($application->statusUrl())->with('applied', true);
    }

    /** The applicant's private page (signed link from the SMS). */
    public function status(JobApplication $application): View
    {
        $application->load(['job.school:id,name', 'job.state:id,name', 'job.chapter:id,name', 'media']);

        return view('announcements::jobs.application', [
            'application' => $application,
            'job' => $application->job,
        ]);
    }

    public function withdraw(JobApplication $application): RedirectResponse
    {
        if ($application->isActive()) {
            $application->forceFill([
                'status' => JobApplication::WITHDRAWN,
                'status_changed_at' => now(),
            ])->save();
        }

        return redirect()->to($application->statusUrl())->with('status', __('Your application has been withdrawn.'));
    }
}
