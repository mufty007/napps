<?php

namespace Modules\Announcements\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\PhoneNumber;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;
use Modules\Announcements\Models\Event;
use Modules\Announcements\Models\EventCheckin;
use Modules\Announcements\Models\EventRsvp;
use Modules\Announcements\Services\EventAttendance;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Getting people through the door.
 *
 *  - Venue QR ("self", signed): shown at the entrance; a signed-in member
 *    scans it with their phone and is checked in.
 *  - Attendee pass ("scan", signed): the QR on a going member's event page.
 *    An organiser or a named helper scans it, from the check-in desk's
 *    camera or any phone camera.
 *  - The desk: a phone-first list for helpers to search, tick off, add
 *    walk-ins by phone number and undo mistakes.
 * Signatures stop anyone forging a check-in by editing the URL.
 */
class EventCheckinController extends Controller
{
    public function __construct(private readonly EventAttendance $attendance) {}

    public function self(Request $request, Event $event): View|Response
    {
        abort_unless($event->isPublished(), 404);

        if (! $event->checkInIsOpen()) {
            return response()->view('announcements::events.checkin', [
                'event' => $event, 'state' => 'closed', 'attendee' => $request->user(), 'checkin' => null,
            ], 403);
        }

        Gate::authorize('checkIn', $event);

        [$checkin, $created] = $this->attendance->checkIn($event, $request->user(), null, EventCheckin::VENUE);

        return view('announcements::events.checkin', [
            'event' => $event,
            'state' => $created ? 'ok' : 'already',
            'attendee' => $request->user(),
            'checkin' => $checkin,
        ]);
    }

    /** A helper scanned an attendee's pass. Answers JSON for the desk's camera. */
    public function scan(Request $request, Event $event, User $user): View|JsonResponse|Response
    {
        Gate::authorize('checkInOthers', $event);

        if (! $event->checkInIsOpen()) {
            return $request->wantsJson()
                ? response()->json(['state' => 'closed', 'message' => $this->closedMessage($event)], 409)
                : response()->view('announcements::events.checkin', ['event' => $event, 'state' => 'closed', 'attendee' => $user, 'checkin' => null, 'staff' => true], 409);
        }

        [$checkin, $created] = $this->attendance->checkIn($event, $user, $request->user(), EventCheckin::PASS);

        if ($request->wantsJson()) {
            return response()->json($this->result($user, $checkin, $created));
        }

        return view('announcements::events.checkin', [
            'event' => $event,
            'state' => $created ? 'ok' : 'already',
            'attendee' => $user,
            'checkin' => $checkin,
            'staff' => true,
        ]);
    }

    /** The check-in desk, for organisers and the helpers they named. */
    public function desk(Request $request, Event $event): View
    {
        Gate::authorize('checkInOthers', $event);

        $checkins = $event->checkins()->get(['user_id', 'checked_in_at', 'method'])->keyBy('user_id');

        $people = $event->rsvps()
            ->whereIn('status', [EventRsvp::GOING, EventRsvp::MAYBE, EventRsvp::WAITLIST])
            ->with('user:id,name,phone')
            ->get()
            ->filter(fn (EventRsvp $rsvp) => $rsvp->user !== null)
            ->map(fn (EventRsvp $rsvp) => $this->row($rsvp->user, $rsvp->status, $checkins->get($rsvp->user_id)));

        // Walk-ins and people checked in without an RSVP still belong on the list.
        $missing = $checkins->keys()->diff($people->pluck('id'));
        if ($missing->isNotEmpty()) {
            User::query()->whereKey($missing->all())->get(['id', 'name', 'phone'])
                ->each(fn (User $user) => $people->push($this->row($user, EventRsvp::GOING, $checkins->get($user->id))));
        }

        return view('announcements::events.desk', [
            'event' => $event,
            'people' => $people->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)->values(),
            'canManage' => Gate::allows('manage', $event),
        ]);
    }

    /** Tick someone off the list (they RSVPed). */
    public function check(Request $request, Event $event, User $user): JsonResponse|RedirectResponse
    {
        Gate::authorize('checkInOthers', $event);
        abort_unless($event->rsvps()->where('user_id', $user->id)->exists() || $event->checkins()->where('user_id', $user->id)->exists(), 404);

        if ($closed = $this->refuseWhenClosed($request, $event)) {
            return $closed;
        }

        [$checkin, $created] = $this->attendance->checkIn($event, $user, $request->user(), EventCheckin::MANUAL);

        return $request->wantsJson()
            ? response()->json($this->result($user, $checkin, $created))
            : back()->with('status', __(':name checked in.', ['name' => $user->name]));
    }

    /** Someone turned up without an RSVP: find them by phone number. */
    public function walkIn(Request $request, Event $event): JsonResponse|RedirectResponse
    {
        Gate::authorize('checkInOthers', $event);

        if ($closed = $this->refuseWhenClosed($request, $event)) {
            return $closed;
        }

        $phone = PhoneNumber::normalize($request->validate(['phone' => ['required', 'string', 'max:30']])['phone']);
        $user = $phone ? User::query()->where('phone', $phone)->first() : null;

        if ($user === null) {
            $message = __('No member is registered with that phone number.');

            return $request->wantsJson()
                ? response()->json(['message' => $message, 'errors' => ['phone' => [$message]]], 422)
                : back()->withErrors(['phone' => $message])->withInput();
        }

        [$checkin, $created] = $this->attendance->checkIn($event, $user, $request->user(), EventCheckin::WALK_IN);

        return $request->wantsJson()
            ? response()->json($this->result($user, $checkin, $created) + ['person' => $this->row($user, EventRsvp::GOING, $checkin)])
            : back()->with('status', __(':name checked in.', ['name' => $user->name]));
    }

    /** Take a check-in back. */
    public function undo(Request $request, Event $event, User $user): JsonResponse|RedirectResponse
    {
        Gate::authorize('checkInOthers', $event);

        $this->attendance->undo($event, $user, $request->user());

        return $request->wantsJson()
            ? response()->json(['state' => 'undone', 'id' => $user->id])
            : back()->with('status', __('Check-in for :name undone.', ['name' => $user->name]));
    }

    /** Organisers: who is coming, who has arrived, helpers and the venue QR. */
    public function attendance(Request $request, Event $event): View
    {
        Gate::authorize('manage', $event);

        $status = in_array($request->query('status'), ['going', 'maybe', 'waitlist', 'declined', 'arrived'], true)
            ? (string) $request->query('status') : 'all';

        $rsvps = $event->rsvps()->with('user:id,name,phone')->orderBy('updated_at')->get();
        $checkins = $event->checkins()->with(['user:id,name,phone', 'checkedInBy:id,name'])->latest('checked_in_at')->get();
        $checkedIn = $checkins->keyBy('user_id');

        $rows = match ($status) {
            'arrived' => $rsvps->filter(fn (EventRsvp $rsvp) => $checkedIn->has($rsvp->user_id)),
            'all' => $rsvps,
            default => $rsvps->where('status', $status),
        };

        $venueUrl = $event->isPublished() && ! $event->isCancelled() && $event->checkInClosesAt()->isFuture()
            ? URL::temporarySignedRoute('events.checkin.self', $event->checkInClosesAt(), ['event' => $event])
            : null;

        return view('announcements::events.attendance', [
            'event' => $event->load('staff:id,name,phone'),
            'rows' => $rows->values(),
            'status' => $status,
            'counts' => $rsvps->countBy('status'),
            'total' => $rsvps->count(),
            'checkins' => $checkins,
            'checkedIn' => $checkedIn,
            'venueUrl' => $venueUrl,
            'display' => $request->boolean('display'),
        ]);
    }

    /** Organisers tick someone off from the attendance list (no camera, flat battery...). */
    public function manual(Request $request, Event $event, User $user): RedirectResponse
    {
        Gate::authorize('manage', $event);
        abort_unless($event->rsvps()->where('user_id', $user->id)->exists(), 404);

        $this->attendance->checkIn($event, $user, $request->user(), EventCheckin::MANUAL);

        return redirect()->route('events.attendance', $event)->with('status', __(':name checked in.', ['name' => $user->name]));
    }

    /** The attendance list as CSV (RSVPs plus walk-ins). */
    public function export(Event $event): StreamedResponse
    {
        Gate::authorize('manage', $event);

        activity('events')->performedOn($event)->causedBy(auth()->user())->log('attendance exported');

        $rsvps = $event->rsvps()->with('user:id,name,phone')->orderBy('created_at')->get()->keyBy('user_id');
        $checkins = $event->checkins()->with('user:id,name,phone')->get()->keyBy('user_id');
        $ids = $rsvps->keys()->merge($checkins->keys())->unique();

        return response()->streamDownload(function () use ($ids, $rsvps, $checkins) {
            $out = fopen('php://output', 'w');
            fputcsv($out, [__('Name'), __('Phone'), __('RSVP'), __('Answered'), __('Checked in'), __('How')]);

            foreach ($ids as $id) {
                $rsvp = $rsvps->get($id);
                $checkin = $checkins->get($id);
                $user = $rsvp->user ?? $checkin?->user;

                fputcsv($out, [
                    $this->csvSafe($user?->name),
                    $this->csvSafe(PhoneNumber::format($user?->phone)),
                    $rsvp?->statusLabel() ?? __('Walk-in'),
                    $rsvp?->created_at?->format('Y-m-d H:i'),
                    $checkin?->checked_in_at?->format('Y-m-d H:i'),
                    $checkin?->methodLabel(),
                ]);
            }

            fclose($out);
        }, $event->slug.'-attendance.csv', ['Content-Type' => 'text/csv; charset=utf-8']);
    }

    /** Stop spreadsheet formula injection from names typed by members. */
    private function csvSafe(?string $value): string
    {
        $value = (string) $value;

        return $value !== '' && in_array($value[0], ['=', '+', '-', '@'], true) ? "'".$value : $value;
    }

    private function refuseWhenClosed(Request $request, Event $event): JsonResponse|RedirectResponse|null
    {
        if ($event->checkInIsOpen()) {
            return null;
        }

        $message = $this->closedMessage($event);

        return $request->wantsJson()
            ? response()->json(['state' => 'closed', 'message' => $message], 409)
            : back()->withErrors(['checkin' => $message]);
    }

    private function closedMessage(Event $event): string
    {
        return __('Check-in runs from :from to :to.', [
            'from' => $event->checkInOpensAt()->timezone(config('app.timezone'))->format('g:ia, j M'),
            'to' => $event->checkInClosesAt()->timezone(config('app.timezone'))->format('g:ia, j M'),
        ]);
    }

    /** @return array{state: string, id: int, name: string, time: string, message: string} */
    private function result(User $user, EventCheckin $checkin, bool $created): array
    {
        $time = $checkin->checked_in_at->timezone(config('app.timezone'))->format('g:ia');

        return [
            'state' => $created ? 'ok' : 'already',
            'id' => $user->id,
            'name' => $user->name,
            'time' => $time,
            'message' => $created
                ? __(':name is checked in.', ['name' => $user->name])
                : __(':name was already checked in at :time.', ['name' => $user->name, 'time' => $time]),
        ];
    }

    /** @return array{id: int, name: string, initials: string, phone: string, status: string, checkedIn: string|null, method: string|null} */
    private function row(User $user, string $status, ?EventCheckin $checkin): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'initials' => $user->initials(),
            'phone' => PhoneNumber::mask($user->phone),
            'status' => $status,
            'checkedIn' => $checkin?->checked_in_at?->timezone(config('app.timezone'))->format('g:ia'),
            'method' => $checkin?->methodLabel(),
        ];
    }
}
