<?php

namespace Modules\Announcements\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Support\Scope\ActiveContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Modules\Announcements\Models\Event;
use Modules\Announcements\Services\EventAttendance;
use Modules\Announcements\Support\EventAreas;

/**
 * Organisers (events.manage) schedule, publish, edit and cancel the events
 * of their own area. Everything here is scoped by EventPolicy::manage.
 */
class ManageEventController extends Controller
{
    private const TABS = ['upcoming', 'past', 'drafts', 'cancelled'];

    public function __construct(
        private readonly ActiveContext $context,
        private readonly EventAreas $areas,
        private readonly EventAttendance $attendance,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('events.manage');

        $tab = in_array($request->query('tab'), self::TABS, true) ? (string) $request->query('tab') : 'upcoming';
        $q = mb_substr(trim((string) $request->query('q')), 0, 80);

        $counts = collect(self::TABS)->mapWithKeys(fn (string $key) => [$key => $this->inTab($key, $q)->count()]);

        $events = $this->inTab($tab, $q)
            ->with(['state:id,name', 'chapter:id,name', 'media'])
            ->withGoingCount()
            ->withCount('checkins')
            ->orderBy('starts_at', $tab === 'upcoming' || $tab === 'drafts' ? 'asc' : 'desc')
            ->paginate(15)
            ->withQueryString();

        return view('announcements::events.manage', compact('events', 'tab', 'counts', 'q'));
    }

    public function create(): View
    {
        Gate::authorize('events.manage');
        abort_if($this->areas->options() === [], 403);

        return view('announcements::events.form', [
            'event' => new Event(['kind' => 'event', 'audience' => 'public']),
            'areas' => $this->areas->options(),
            'area' => $this->areas->default(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('events.manage');

        $data = $this->validated($request);
        $event = new Event([
            ...$this->attributes($data),
            ...$this->areas->resolve($data['area'] ?? (string) $this->areas->default()),
            'author_id' => $request->user()->id,
            'published_at' => $request->boolean('publish') ? now() : null,
        ]);
        $event->save();
        $this->saveCover($request, $event);

        return redirect()->route('events.manage', $event->published_at ? [] : ['tab' => 'drafts'])
            ->with('status', $event->published_at ? __('Event published.') : __('Draft saved.'));
    }

    public function edit(Event $event): View
    {
        Gate::authorize('manage', $event);

        $areas = $this->areas->options();
        // Keep the current organiser selectable even if it sits outside the list (e.g. legacy national events).
        if (($key = $event->areaKey()) && ! array_key_exists($key, $areas)) {
            $areas = [$key => $event->organiserLabel()] + $areas;
        }

        return view('announcements::events.form', [
            'event' => $event->load('media'),
            'areas' => $areas,
            'area' => $event->areaKey(),
        ]);
    }

    public function update(Request $request, Event $event): RedirectResponse
    {
        Gate::authorize('manage', $event);

        $data = $this->validated($request, $event);
        $event->fill($this->attributes($data));

        if (isset($data['area']) && $data['area'] !== $event->areaKey()) {
            $event->fill($this->areas->resolve($data['area']));
        }

        if ($request->boolean('publish') && ! $event->published_at) {
            $event->published_at = now();
        }
        if ($request->boolean('unpublish')) {
            $event->published_at = null;
        }

        $capacityGrew = $event->isDirty('capacity');
        $event->save();
        $this->saveCover($request, $event);

        // More places (or no limit any more): move people up from the waitlist.
        if ($capacityGrew) {
            $this->attendance->promote($event);
        }

        return redirect()->route('events.manage')->with('status', __('Event updated.'));
    }

    public function cancel(Request $request, Event $event): RedirectResponse
    {
        Gate::authorize('manage', $event);
        abort_if($event->isCancelled(), 409);

        $reason = $request->validate(['reason' => ['nullable', 'string', 'max:500']])['reason'] ?? null;
        $this->attendance->cancel($event, $reason);

        return redirect()->route('events.manage', ['tab' => 'cancelled'])
            ->with('status', __(':event is cancelled. Everyone who was coming has been told.', ['event' => $event->title]));
    }

    /** Drafts and events nobody answered can be deleted; anything else is cancelled instead. */
    public function destroy(Event $event): RedirectResponse
    {
        Gate::authorize('manage', $event);

        if ($event->isPublished() && $event->rsvps()->exists()) {
            return back()->withErrors(['event' => __('People have answered this event. Cancel it instead, so they are told.')]);
        }

        $event->delete();

        return redirect()->route('events.manage')->with('status', __('Event deleted.'));
    }

    /**
     * The active role's events in one tab of the list.
     *
     * @return Builder<Event>
     */
    private function inTab(string $tab, string $search): Builder
    {
        $query = Event::query()->manageableBy($this->context)->search($search);

        return match ($tab) {
            'drafts' => $query->whereNull('published_at')->whereNull('cancelled_at'),
            'cancelled' => $query->whereNotNull('cancelled_at'),
            'past' => $query->whereNotNull('published_at')->whereNull('cancelled_at')->past(),
            default => $query->whereNotNull('published_at')->whereNull('cancelled_at')->upcoming(),
        };
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function attributes(array $data): array
    {
        $attributes = collect($data)->only([
            'title', 'kind', 'summary', 'body', 'venue', 'online_url', 'capacity',
            'starts_at', 'ends_at', 'rsvp_closes_at', 'audience', 'minutes',
        ])->all();

        // Only touch the agenda when the form sent it, so partial updates keep it.
        if (array_key_exists('agenda', $data)) {
            $attributes['agenda'] = Event::parseAgenda($data['agenda']);
        }

        return $attributes;
    }

    private function saveCover(Request $request, Event $event): void
    {
        if ($request->boolean('remove_cover')) {
            $event->clearMediaCollection('cover');
        }

        if ($request->hasFile('cover')) {
            $event->addMediaFromRequest('cover')
                ->usingFileName(Str::random(32).'.'.$request->file('cover')->extension())
                ->toMediaCollection('cover');
        }
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?Event $event = null): array
    {
        $areas = array_keys($this->areas->options());
        if ($event && ($key = $event->areaKey())) {
            $areas[] = $key;
        }

        return $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'kind' => ['required', Rule::in(Event::KINDS)],
            'area' => ['sometimes', 'required', 'string', Rule::in($areas)],
            'summary' => ['nullable', 'string', 'max:300'],
            'body' => ['nullable', 'string', 'max:20000'],
            'venue' => ['nullable', 'string', 'max:255'],
            'online_url' => ['nullable', 'url:http,https', 'max:500'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'rsvp_closes_at' => ['nullable', 'date', 'before_or_equal:starts_at'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'audience' => ['required', Rule::in(Event::AUDIENCES)],
            'agenda' => ['nullable', 'string', 'max:5000'],
            'minutes' => ['nullable', 'string', 'max:50000'],
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.Event::COVER_MAX_KB, 'dimensions:min_width=480,min_height=270'],
            'remove_cover' => ['nullable', 'boolean'],
        ], [
            'rsvp_closes_at.before_or_equal' => __('RSVPs must close before the event starts.'),
        ]);
    }
}
