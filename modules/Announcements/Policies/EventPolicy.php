<?php

namespace Modules\Announcements\Policies;

use App\Enums\Role;
use App\Models\User;
use App\Support\Scope\ActiveContext;
use Modules\Announcements\Models\Event;

/**
 * Who may do what with an event.
 *
 *  - manage: executives with "events.manage" whose role sits at or above the
 *    organiser (national runs everything, a state its own and its chapters',
 *    a chapter its own).
 *  - checkInOthers: those managers, plus the people they named as check-in
 *    helpers for this event (ushers, volunteers), whatever their role.
 *  - rsvp / checkIn: members (or anyone, for public events) while open.
 */
class EventPolicy
{
    public function __construct(private readonly ActiveContext $context) {}

    public function manage(User $user, Event $event): bool
    {
        return $this->context->allows('events.manage') && $event->isManageableBy($this->context);
    }

    /** Run the check-in desk: scan passes, tick people off, undo mistakes. */
    public function checkInOthers(User $user, Event $event): bool
    {
        if (! $event->isPublished() || $event->isCancelled()) {
            return false;
        }

        return $this->manage($user, $event) || $this->isHelper($user, $event);
    }

    /** RSVP to a published event that is still taking answers. */
    public function rsvp(User $user, Event $event): bool
    {
        return $event->rsvpIsOpen() && $this->audienceAllows($event);
    }

    /** Check in (yourself, via the venue QR) inside the check-in window. */
    public function checkIn(User $user, Event $event): bool
    {
        return $event->isPublished() && $event->checkInIsOpen() && $this->audienceAllows($event);
    }

    /** Members-only details (the online link, minutes). */
    public function viewMemberDetails(User $user, Event $event): bool
    {
        return $this->audienceAllows($event);
    }

    public function isHelper(User $user, Event $event): bool
    {
        return $event->relationLoaded('staff')
            ? $event->staff->contains('id', $user->id)
            : $event->staff()->whereKey($user->id)->exists();
    }

    private function audienceAllows(Event $event): bool
    {
        return match ($event->audience) {
            'members' => $this->context->role() !== null && $this->context->role() !== Role::Parent,
            default => true,
        };
    }
}
