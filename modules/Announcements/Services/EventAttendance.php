<?php

namespace Modules\Announcements\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Modules\Announcements\Models\Event;
use Modules\Announcements\Models\EventCheckin;
use Modules\Announcements\Models\EventRsvp;
use Modules\Announcements\Notifications\EventNotice;

/**
 * The rules for who is coming and who has arrived.
 *
 *  - Capacity: once "going" reaches it, new "going" answers join a waitlist.
 *    When someone going drops out, the longest-waiting person is promoted and told.
 *  - Check-in is idempotent (a second scan keeps the first arrival time) and
 *    counts as going, even past capacity: they are already in the room.
 *  - Check-ins and their undoing are audit-logged with who did it and how.
 */
class EventAttendance
{
    /**
     * Record (or change) a member's answer. Returns the stored RSVP, whose
     * status is "waitlist" when they asked to go and the event was full.
     */
    public function respond(Event $event, User $user, string $status): EventRsvp
    {
        return DB::transaction(function () use ($event, $user, $status) {
            // Serialise answers for this event so two people cannot take the last place.
            Event::query()->whereKey($event->id)->lockForUpdate()->first();

            $rsvp = EventRsvp::query()->firstOrNew(['event_id' => $event->id, 'user_id' => $user->id]);
            $wasGoing = $rsvp->exists && $rsvp->status === EventRsvp::GOING;

            if ($status === EventRsvp::GOING && ! $wasGoing && $this->isFull($event)) {
                // Already waiting keeps their place in the queue.
                $status = EventRsvp::WAITLIST;
                if ($rsvp->exists && $rsvp->status === EventRsvp::WAITLIST) {
                    return $rsvp;
                }
            }

            $rsvp->status = $status;
            $rsvp->save();

            if ($wasGoing && $status !== EventRsvp::GOING) {
                $this->promote($event);
            }

            return $rsvp;
        });
    }

    public function goingCount(Event $event): int
    {
        return $event->rsvps()->where('status', EventRsvp::GOING)->count();
    }

    public function isFull(Event $event): bool
    {
        return $event->hasCapacity() && $this->goingCount($event) >= $event->capacity;
    }

    /**
     * Fill free places from the waitlist, oldest request first.
     *
     * @return int how many people were promoted
     */
    public function promote(Event $event): int
    {
        if (! $event->hasCapacity() || $event->isCancelled() || $event->hasEnded()) {
            return 0;
        }

        $free = $event->capacity - $this->goingCount($event);
        if ($free <= 0) {
            return 0;
        }

        $waiting = $event->rsvps()
            ->where('status', EventRsvp::WAITLIST)
            ->with('user')
            ->orderBy('updated_at')
            ->orderBy('id')
            ->limit($free)
            ->get();

        foreach ($waiting as $rsvp) {
            $rsvp->update(['status' => EventRsvp::GOING]);
            $rsvp->user?->notify(new EventNotice($event, EventNotice::SPOT_OPENED));
        }

        return $waiting->count();
    }

    /**
     * Check someone in. Idempotent: a second scan keeps the first arrival time.
     *
     * @return array{0: EventCheckin, 1: bool} [check-in, created now?]
     */
    public function checkIn(Event $event, User $user, ?User $by, string $method): array
    {
        return DB::transaction(function () use ($event, $user, $by, $method) {
            $checkin = EventCheckin::query()->firstOrCreate(
                ['event_id' => $event->id, 'user_id' => $user->id],
                ['checked_in_at' => now(), 'checked_in_by' => $by?->id, 'method' => $method],
            );

            // Turning up counts as going, capacity or not.
            EventRsvp::query()->updateOrCreate(
                ['event_id' => $event->id, 'user_id' => $user->id],
                ['status' => EventRsvp::GOING],
            );

            if ($checkin->wasRecentlyCreated) {
                activity('events')->performedOn($event)->causedBy($by ?? $user)
                    ->withProperties(['user_id' => $user->id, 'method' => $method])
                    ->log('checked in');
            }

            return [$checkin, $checkin->wasRecentlyCreated];
        });
    }

    /** Take a check-in back (wrong person ticked). Their RSVP stays as it is. */
    public function undo(Event $event, User $user, User $by): bool
    {
        $deleted = EventCheckin::query()->where('event_id', $event->id)->where('user_id', $user->id)->delete() > 0;

        if ($deleted) {
            activity('events')->performedOn($event)->causedBy($by)
                ->withProperties(['user_id' => $user->id])
                ->log('check-in undone');
        }

        return $deleted;
    }

    /** Cancel the event and tell everyone who was coming or waiting. */
    public function cancel(Event $event, ?string $reason): void
    {
        $event->forceFill(['cancelled_at' => now(), 'cancellation_reason' => $reason])->save();

        $event->rsvps()
            ->whereIn('status', [EventRsvp::GOING, EventRsvp::MAYBE, EventRsvp::WAITLIST])
            ->with('user')
            ->chunkById(200, function ($rsvps) use ($event) {
                foreach ($rsvps as $rsvp) {
                    $rsvp->user?->notify(new EventNotice($event, EventNotice::CANCELLED));
                }
            });
    }
}
