<?php

namespace Modules\Announcements\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\State;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;
use Modules\Announcements\Models\Event;
use Modules\Announcements\Models\EventCheckin;
use Modules\Announcements\Models\EventRsvp;
use Modules\Announcements\Services\EventAttendance;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * The public events hub: a card grid (upcoming, past, "my events") or a
 * month calendar, and the event page with RSVP and the attendee's pass.
 */
class EventController extends Controller
{
    private const PER_PAGE = 12;

    public function __construct(private readonly EventAttendance $attendance) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $view = $request->query('view') === 'calendar' ? 'calendar' : 'grid';
        $tab = in_array($request->query('when'), ['past', 'mine'], true) ? (string) $request->query('when') : 'upcoming';
        if ($tab === 'mine' && $user === null) {
            $tab = 'upcoming';
        }

        $filters = [
            'kind' => in_array($request->query('kind'), Event::KINDS, true) ? (string) $request->query('kind') : '',
            'state' => ctype_digit((string) $request->query('state')) ? (int) $request->query('state') : null,
            'q' => mb_substr(trim((string) $request->query('q')), 0, 80),
        ];

        $base = fn (): Builder => Event::query()
            ->published()
            ->with(['state:id,name', 'chapter:id,name', 'media'])
            ->withGoingCount()
            ->when($filters['kind'] !== '', fn (Builder $q) => $q->where('kind', $filters['kind']))
            ->inState($filters['state'])
            ->search($filters['q']);

        // Events per type for the filter column: every other filter applies, the type does not.
        $kindCounts = Event::query()
            ->published()
            ->inState($filters['state'])
            ->search($filters['q'])
            ->when($view === 'grid', fn (Builder $q) => match ($tab) {
                'past' => $q->past(),
                'mine' => $q->whereIn('id', $this->myEventIds($request)),
                default => $q->upcoming(),
            })
            ->selectRaw('kind, count(*) as aggregate')
            ->groupBy('kind')
            ->pluck('aggregate', 'kind')
            ->map(fn ($count) => (int) $count)
            ->all();

        $upcoming = fn (): Builder => Event::query()->published()->upcoming();

        $shared = [
            'view' => $view,
            'tab' => $tab,
            'filters' => $filters,
            'filtered' => $filters['kind'] !== '' || $filters['state'] !== null || $filters['q'] !== '',
            // Plain array: the cache only unserialises scalars and arrays (config cache.serializable_classes).
            'states' => Cache::remember('events.state-options', now()->addHour(), fn (): array => State::query()->orderBy('name')->pluck('name', 'id')->all()),
            'kindCounts' => $kindCounts,
            'figures' => [
                [$upcoming()->count(), __('Upcoming events')],
                [$upcoming()->whereNotNull('online_url')->where('online_url', '!=', '')->count(), __('Online or hybrid')],
                [$upcoming()->whereNotNull('state_id')->distinct()->count('state_id'), __('States hosting')],
            ],
        ];

        if ($view === 'calendar') {
            return view('announcements::events.index', [...$shared, ...$this->calendar($request, $base())]);
        }

        $query = $base();
        match ($tab) {
            'past' => $query->past()->orderByDesc('starts_at'),
            'mine' => $query->whereIn('id', $this->myEventIds($request))->orderByDesc('starts_at'),
            default => $query->upcoming()->orderBy('starts_at'),
        };

        $events = $query->paginate(self::PER_PAGE)->withQueryString();

        // The next event gets the large card on the first, unfiltered page.
        $featured = $tab === 'upcoming' && ! $shared['filtered'] && $events->onFirstPage() ? $events->first() : null;

        return view('announcements::events.index', [
            ...$shared,
            'events' => $events,
            'featured' => $featured,
            'answers' => $this->answers($request, $events->getCollection()),
        ]);
    }

    public function show(Request $request, Event $event): View
    {
        $user = $request->user();
        $canManage = $user !== null && Gate::allows('manage', $event);
        abort_unless($event->isPublished() || $canManage, 404);

        $event->load(['state:id,name', 'chapter:id,name', 'media']);

        $rsvp = $user ? $event->rsvps()->where('user_id', $user->id)->first() : null;
        $checkedIn = $user ? $event->checkins()->where('user_id', $user->id)->first() : null;
        $goingCount = $this->attendance->goingCount($event);

        $waitlistPosition = $rsvp?->status === EventRsvp::WAITLIST
            ? $event->rsvps()->where('status', EventRsvp::WAITLIST)
                ->where(fn (Builder $q) => $q->where('updated_at', '<', $rsvp->updated_at)
                    ->orWhere(fn (Builder $q) => $q->where('updated_at', $rsvp->updated_at)->where('id', '<', $rsvp->id)))
                ->count() + 1
            : null;

        // Signed-in members see who else is going (initials only); guests see the number.
        $attendees = $user
            ? $event->rsvps()->where('status', EventRsvp::GOING)->with('user:id,name')->latest('updated_at')->limit(6)->get()->pluck('user')->filter()
            : collect();

        $more = Event::query()->published()->upcoming()
            ->whereKeyNot($event->id)
            ->whereNull('cancelled_at')
            ->with(['state:id,name', 'chapter:id,name', 'media'])
            ->withGoingCount()
            ->orderByRaw('case when state_id = ? then 0 else 1 end', [$event->state_id ?? 0])
            ->orderBy('starts_at')
            ->limit(3)
            ->get();

        return view('announcements::events.show', [
            'event' => $event,
            'user' => $user,
            'rsvp' => $rsvp,
            'checkedIn' => $checkedIn,
            'canRsvp' => $user !== null && Gate::allows('rsvp', $event),
            'canManage' => $canManage,
            'canDesk' => $user !== null && Gate::allows('checkInOthers', $event),
            'memberDetails' => $event->isMembersOnly() ? ($user !== null && Gate::allows('viewMemberDetails', $event)) : true,
            'goingCount' => $goingCount,
            'spotsLeft' => $event->spotsLeft($goingCount),
            'waitlistPosition' => $waitlistPosition,
            'attendees' => $attendees,
            'more' => $more,
            // Personal QR for a going attendee: helpers scan it to check them in.
            'passUrl' => $user && $rsvp?->status === EventRsvp::GOING && ! $checkedIn && ! $event->hasEnded() && ! $event->isCancelled()
                ? URL::temporarySignedRoute('events.checkin.scan', $event->checkInClosesAt(), ['event' => $event, 'user' => $user])
                : null,
        ]);
    }

    /** Add to calendar (.ics), for phones and desktop calendars. */
    public function ics(Event $event): Response
    {
        abort_unless($event->isPublished(), 404);

        return response($event->toIcs(route('events.show', $event)), 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="'.$event->slug.'.ics"',
        ]);
    }

    public function cover(Request $request, Event $event): BinaryFileResponse
    {
        $published = $event->isPublished();
        abort_unless($published || ($request->user() !== null && Gate::allows('manage', $event)), 404);

        $media = $event->getFirstMedia('cover');
        abort_if($media === null, 404);

        $conversion = ! $request->boolean('full') && $media->hasGeneratedConversion('card') ? 'card' : '';

        return response()->file($media->getPath($conversion), [
            // The URL carries ?v=<updated time>, so a new cover gets a new URL.
            'Cache-Control' => ($published ? 'public' : 'private').', max-age=2592000, immutable',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * A month grid (Monday first) with the events on each day.
     *
     * @param  Builder<Event>  $query
     * @return array<string, mixed>
     */
    private function calendar(Request $request, Builder $query): array
    {
        $tz = config('app.timezone');
        $month = CarbonImmutable::now($tz)->startOfMonth();

        if (preg_match('/^(\d{4})-(\d{2})$/', (string) $request->query('month'), $m) && (int) $m[2] >= 1 && (int) $m[2] <= 12) {
            $month = CarbonImmutable::create((int) $m[1], (int) $m[2], 1, 0, 0, 0, $tz);
        }

        $gridStart = $month->startOfWeek(CarbonImmutable::MONDAY);
        $gridEnd = $month->endOfMonth()->endOfWeek(CarbonImmutable::SUNDAY);

        $events = $query
            ->whereBetween('starts_at', [$gridStart->utc(), $gridEnd->utc()])
            ->orderBy('starts_at')
            ->limit(500)
            ->get();

        $days = [];
        for ($day = $gridStart; $day->lte($gridEnd); $day = $day->addDay()) {
            $days[] = $day;
        }

        return [
            'month' => $month,
            'days' => $days,
            'byDay' => $events->groupBy(fn (Event $event) => $event->localStart()->toDateString()),
            'monthEvents' => $events->filter(fn (Event $event) => $event->localStart()->isSameMonth($month))->values(),
            'today' => CarbonImmutable::now($tz)->toDateString(),
        ];
    }

    /**
     * Events the person is going to, might go to, is waiting for, attended or helps run.
     *
     * @return Collection<int, int>
     */
    private function myEventIds(Request $request): Collection
    {
        $userId = $request->user()->id;

        return EventRsvp::query()->where('user_id', $userId)
            ->whereIn('status', [EventRsvp::GOING, EventRsvp::MAYBE, EventRsvp::WAITLIST])
            ->pluck('event_id')
            ->merge(EventCheckin::query()->where('user_id', $userId)->pluck('event_id'))
            ->merge(Event::query()->whereHas('staff', fn (Builder $q) => $q->whereKey($userId))->pluck('id'))
            ->unique()
            ->values();
    }

    /**
     * The signed-in person's answers for the events on this page.
     *
     * @param  Collection<int, Event>  $events
     * @return Collection<int, string> event id => status
     */
    private function answers(Request $request, Collection $events): Collection
    {
        if ($request->user() === null || $events->isEmpty()) {
            return collect();
        }

        return EventRsvp::query()
            ->where('user_id', $request->user()->id)
            ->whereIn('event_id', $events->pluck('id'))
            ->pluck('status', 'event_id');
    }
}
