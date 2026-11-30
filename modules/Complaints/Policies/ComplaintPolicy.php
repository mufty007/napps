<?php

namespace Modules\Complaints\Policies;

use App\Enums\Role;
use App\Models\User;
use App\Support\Scope\ActiveContext;
use Modules\Complaints\Enums\ComplaintLevel;
use Modules\Complaints\Enums\ComplaintStatus;
use Modules\Complaints\Models\Complaint;

/**
 * Who may see and move a complaint, decided from the *active* role:
 *
 *  - the school side (`complaints.file`: proprietors, bursars, staff) files,
 *    replies, escalates, withdraws and confirms the outcome;
 *  - executives (`complaints.handle`) work complaints sitting at their own
 *    level and may pull up one from a level below them;
 *  - the panel lawyer it was passed to works it once it is with the legal panel;
 *  - the secretariat can do anything.
 */
class ComplaintPolicy
{
    public function __construct(private readonly ActiveContext $context) {}

    public function viewAny(User $user): bool
    {
        return $this->context->allows('complaints.file')
            || $this->context->allows('complaints.handle')
            || $this->context->is(Role::LegalPanel);
    }

    public function view(User $user, Complaint $complaint): bool
    {
        return $this->viewAny($user)
            && Complaint::query()->visibleTo($this->context)->whereKey($complaint->getKey())->exists();
    }

    /** File a complaint for the school of the active role. */
    public function create(User $user): bool
    {
        return $this->context->allows('complaints.file') && $this->context->schoolId() !== null;
    }

    /** Speak for the school that filed it. */
    public function actForSchool(User $user, Complaint $complaint): bool
    {
        return $this->context->allows('complaints.file') && $this->view($user, $complaint);
    }

    /** Work the complaint where it sits now. */
    public function handle(User $user, Complaint $complaint): bool
    {
        if (! $this->view($user, $complaint)) {
            return false;
        }

        if ($this->context->is(Role::Secretariat)) {
            return true;
        }

        if ($complaint->level === ComplaintLevel::Legal) {
            return $this->context->is(Role::LegalPanel) && $complaint->lawyer_id === $user->getKey();
        }

        return $this->context->allows('complaints.handle')
            && ComplaintLevel::forRole($this->context->role()) === $complaint->level;
    }

    /** Internal notes are for the association side only, never the school. */
    public function viewInternal(User $user, Complaint $complaint): bool
    {
        return $this->view($user, $complaint)
            && ($this->context->allows('complaints.handle') || $this->context->is(Role::LegalPanel));
    }

    public function reply(User $user, Complaint $complaint): bool
    {
        return $complaint->isOpen()
            && ($this->handle($user, $complaint) || $this->actForSchool($user, $complaint));
    }

    public function note(User $user, Complaint $complaint): bool
    {
        return $this->viewInternal($user, $complaint);
    }

    /** Move it up: the school, whoever holds it, or an executive above it pulling it up to their level. */
    public function escalate(User $user, Complaint $complaint): bool
    {
        if (! $complaint->isOpen() || $complaint->level === ComplaintLevel::Legal) {
            return false;
        }

        if ($this->actForSchool($user, $complaint) || $this->handle($user, $complaint)) {
            return true;
        }

        $mine = ComplaintLevel::forRole($this->context->role());

        return $this->context->allows('complaints.handle')
            && $mine !== null
            && $mine->rank() > $complaint->level->rank()
            && $this->view($user, $complaint);
    }

    /** Name or change the panel lawyer. */
    public function assignLawyer(User $user, Complaint $complaint): bool
    {
        return $complaint->isOpen()
            && $this->context->allows('complaints.assign')
            && $this->view($user, $complaint);
    }

    /** "Assign to me" for someone who can work it but is not yet its handler. */
    public function claim(User $user, Complaint $complaint): bool
    {
        return $complaint->isOpen()
            && $complaint->level !== ComplaintLevel::Legal
            && $complaint->handler_id !== $user->getKey()
            && $this->handle($user, $complaint);
    }

    public function withdraw(User $user, Complaint $complaint): bool
    {
        return $complaint->isOpen() && $this->actForSchool($user, $complaint);
    }

    public function reopen(User $user, Complaint $complaint): bool
    {
        return $complaint->canBeReopened() && $this->actForSchool($user, $complaint);
    }

    /** The school says whether the outcome worked for them (once). */
    public function feedback(User $user, Complaint $complaint): bool
    {
        return $complaint->status === ComplaintStatus::Resolved
            && $complaint->satisfied === null
            && $this->actForSchool($user, $complaint);
    }
}
