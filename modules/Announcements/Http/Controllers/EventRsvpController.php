<?php

namespace Modules\Announcements\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Modules\Announcements\Models\Event;
use Modules\Announcements\Models\EventRsvp;
use Modules\Announcements\Services\EventAttendance;

class EventRsvpController extends Controller
{
    /**
     * Set (or change) the signed-in person's answer. One row per person per
     * event; "going" on a full event joins the waitlist.
     */
    public function store(Request $request, Event $event, EventAttendance $attendance): RedirectResponse
    {
        Gate::authorize('rsvp', $event);

        $status = $request->validate([
            'status' => ['required', Rule::in(EventRsvp::STATUSES)],
        ])['status'];

        $rsvp = $attendance->respond($event, $request->user(), $status);

        return redirect()->route('events.show', $event)->with('status', match ($rsvp->status) {
            EventRsvp::GOING => __("You're going. See you there."),
            EventRsvp::WAITLIST => __("The event is full, so you're on the waitlist. We'll tell you if a place opens up."),
            EventRsvp::MAYBE => __('Marked as maybe.'),
            default => __('Marked as not going.'),
        });
    }
}
