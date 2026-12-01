<?php

namespace Modules\Announcements\Policies;

use App\Models\User;
use App\Support\Scope\ActiveContext;
use Modules\Announcements\Models\JobListing;

/**
 * - manage: "jobs.manage" holders over the listing's place in the org chain.
 *   A proprietor manages their own school's vacancies; executives can edit,
 *   close or unpublish anything in their area (moderation).
 * - reviewApplications: only the employer reads applicants' details and CVs,
 *   i.e. the school for a school's vacancy, otherwise the area's managers.
 */
class JobListingPolicy
{
    public function __construct(private readonly ActiveContext $context) {}

    public function manage(User $user, JobListing $job): bool
    {
        return $this->context->allows('jobs.manage') && $job->isManageableBy($this->context);
    }

    public function reviewApplications(User $user, JobListing $job): bool
    {
        return $this->context->allows('jobs.manage') && $job->applicationsVisibleTo($this->context);
    }
}
