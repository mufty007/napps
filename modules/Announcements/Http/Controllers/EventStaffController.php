<?php

namespace Modules\Announcements\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\PhoneNumber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Modules\Announcements\Models\Event;
use Modules\Announcements\Notifications\EventNotice;

/**
 * Organisers name check-in helpers for one event (ushers, volunteers, the
 * chapter secretary's assistant). Helpers can run the desk for that event
 * only; they get no other access. Found by phone number, never by browsing.
 */
class EventStaffController extends Controller
{
    public const MAX_HELPERS = 30;

    public function store(Request $request, Event $event): RedirectResponse
    {
        Gate::authorize('manage', $event);

        $phone = PhoneNumber::normalize($request->validate(['phone' => ['required', 'string', 'max:30']])['phone']);
        $user = $phone ? User::query()->where('phone', $phone)->first() : null;

        if ($user === null) {
            return back()->withErrors(['phone' => __('No member is registered with that phone number. They need an account first.')])->withInput();
        }

        if ($event->staff()->count() >= self::MAX_HELPERS) {
            return back()->withErrors(['phone' => __('An event can have up to :max helpers.', ['max' => self::MAX_HELPERS])]);
        }

        if ($event->staff()->whereKey($user->id)->exists()) {
            return back()->with('status', __(':name is already helping.', ['name' => $user->name]));
        }

        $event->staff()->attach($user->id, ['added_by' => $request->user()->id]);
        activity('events')->performedOn($event)->causedBy($request->user())
            ->withProperties(['user_id' => $user->id])->log('check-in helper added');

        $user->notify(new EventNotice($event, EventNotice::HELPER_ADDED));

        return back()->with('status', __(':name can now check people in.', ['name' => $user->name]));
    }

    public function destroy(Request $request, Event $event, User $user): RedirectResponse
    {
        Gate::authorize('manage', $event);

        if ($event->staff()->detach($user->id) > 0) {
            activity('events')->performedOn($event)->causedBy($request->user())
                ->withProperties(['user_id' => $user->id])->log('check-in helper removed');
        }

        return back()->with('status', __(':name removed from check-in.', ['name' => $user->name]));
    }
}
