<?php

use App\Enums\Role;
use App\Models\State;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Modules\Announcements\Models\Event;
use Modules\Announcements\Models\EventCheckin;
use Modules\Announcements\Models\EventRsvp;
use Modules\Announcements\Notifications\EventNotice;

function managedEvent(array $attributes = []): Event
{
    return Event::query()->create([
        'title' => 'Chapter forum',
        'kind' => 'meeting',
        'starts_at' => now()->addDays(3),
        'ends_at' => now()->addDays(3)->addHours(2),
        'audience' => 'public',
        'level' => 'national',
        'author_id' => User::factory()->create()->id,
        'published_at' => now()->subDay(),
        ...$attributes,
    ]);
}

function liveEvent(array $attributes = []): Event
{
    return managedEvent(['starts_at' => now()->subHour(), 'ends_at' => now()->addHours(2), ...$attributes]);
}

function eventForm(array $overrides = []): array
{
    return [
        'title' => 'Proprietors training',
        'kind' => 'training',
        'starts_at' => now()->addWeek()->format('Y-m-d\TH:i'),
        'audience' => 'members',
        'publish' => '1',
        ...$overrides,
    ];
}

// ---------------------------------------------------------------- organiser scope

it('lets a chapter executive run events for their own chapter only', function () {
    $org = membershipOrg();
    $this->actingAsRole(Role::ChapterExecutive, $org['kanoChapter']->id);

    $this->post(route('events.store'), eventForm(['area' => 'chapter:'.$org['kanoChapter']->id]))->assertRedirect(route('events.manage'));

    $event = Event::query()->where('title', 'Proprietors training')->sole();
    expect($event->level)->toBe('chapter')
        ->and($event->chapter_id)->toBe($org['kanoChapter']->id)
        ->and($event->state_id)->toBe($org['kano']->id)
        ->and($event->audience)->toBe('members');

    // Another chapter is not on offer.
    $this->post(route('events.store'), eventForm(['title' => 'Elsewhere', 'area' => 'chapter:'.$org['katsinaNorth']->id]))->assertSessionHasErrors('area');
    $this->post(route('events.store'), eventForm(['title' => 'Everywhere', 'area' => 'national']))->assertSessionHasErrors('area');

    // National and other chapters' events are not theirs to edit or list.
    $national = managedEvent(['title' => 'National summit']);
    $katsina = managedEvent(['title' => 'Katsina meeting', 'level' => 'chapter', 'state_id' => $org['katsina']->id, 'chapter_id' => $org['katsinaNorth']->id]);

    $this->get(route('events.edit', $national))->assertForbidden();
    $this->get(route('events.attendance', $katsina))->assertForbidden();
    $this->put(route('events.update', $katsina), eventForm())->assertForbidden();

    $this->get(route('events.manage'))->assertOk()
        ->assertSee('Proprietors training')
        ->assertDontSee('National summit')
        ->assertDontSee('Katsina meeting');
});

it('lets a state executive manage the chapter events in their state', function () {
    $org = membershipOrg();
    $chapterEvent = managedEvent(['title' => 'Kano chapter AGM', 'level' => 'chapter', 'state_id' => $org['kano']->id, 'chapter_id' => $org['kanoChapter']->id]);

    $this->actingAsRole(Role::StateExecutive, $org['kano']->id);

    $this->get(route('events.edit', $chapterEvent))->assertOk()->assertSee('Kano chapter AGM');
    $this->get(route('events.create'))->assertOk()->assertSee('Kano State')->assertSee('Kano Chapter')->assertDontSee('Katsina North');
});

it('validates the RSVP deadline and capacity', function () {
    $this->actingAsRole(Role::NationalExecutive);

    $this->post(route('events.store'), eventForm([
        'capacity' => '0',
        'rsvp_closes_at' => now()->addWeeks(2)->format('Y-m-d\TH:i'),
    ]))->assertSessionHasErrors(['capacity', 'rsvp_closes_at']);

    expect(Event::query()->count())->toBe(0);
});

it('cancels an event, tells the people coming and closes RSVPs', function () {
    Notification::fake();
    $event = managedEvent();
    $going = User::factory()->create();
    $declined = User::factory()->create();
    EventRsvp::query()->create(['event_id' => $event->id, 'user_id' => $going->id, 'status' => 'going']);
    EventRsvp::query()->create(['event_id' => $event->id, 'user_id' => $declined->id, 'status' => 'declined']);

    $this->actingAsRole(Role::NationalExecutive);
    $this->post(route('events.cancel', $event), ['reason' => 'Venue flooded.'])->assertRedirect();

    expect($event->fresh()->isCancelled())->toBeTrue()
        ->and($event->fresh()->cancellation_reason)->toBe('Venue flooded.');
    Notification::assertSentTo($going, EventNotice::class, fn (EventNotice $n) => $n->kind === EventNotice::CANCELLED);
    Notification::assertNotSentTo($declined, EventNotice::class);

    $this->actingAsRole(Role::Proprietor, memberSchool(membershipOrg()['kanoChapter'])->id);
    $this->post(route('events.rsvp', $event), ['status' => 'going'])->assertForbidden();
    $this->get(route('events.show', $event))->assertOk()->assertSee('This event has been cancelled')->assertSee('Venue flooded.');
});

it('deletes drafts but not events people answered', function () {
    $this->actingAsRole(Role::NationalExecutive);

    $draft = managedEvent(['published_at' => null]);
    $this->delete(route('events.destroy', $draft))->assertRedirect(route('events.manage'));
    expect(Event::query()->whereKey($draft->id)->exists())->toBeFalse();

    $answered = managedEvent();
    EventRsvp::query()->create(['event_id' => $answered->id, 'user_id' => User::factory()->create()->id, 'status' => 'going']);
    $this->delete(route('events.destroy', $answered))->assertSessionHasErrors('event');
    expect(Event::query()->whereKey($answered->id)->exists())->toBeTrue();
});

// ---------------------------------------------------------------- capacity & waitlist

it('puts people on a waitlist when full and promotes them when a place frees up', function () {
    Notification::fake();
    $event = managedEvent(['capacity' => 1]);
    $school = memberSchool(membershipOrg()['kanoChapter']);

    $first = $this->actingAsRole(Role::Proprietor, $school->id);
    $this->post(route('events.rsvp', $event), ['status' => 'going']);

    $second = $this->actingAsRole(Role::Proprietor, $school->id);
    $this->post(route('events.rsvp', $event), ['status' => 'going'])->assertSessionHas('status', fn ($s) => str_contains($s, 'waitlist'));
    expect(EventRsvp::query()->where('user_id', $second->id)->sole()->status)->toBe(EventRsvp::WAITLIST);

    // Asking again keeps their place in the queue.
    $this->post(route('events.rsvp', $event), ['status' => 'going']);
    expect(EventRsvp::query()->where('user_id', $second->id)->sole()->status)->toBe(EventRsvp::WAITLIST);
    $this->get(route('events.show', $event))->assertSee("You're on the waitlist")->assertSee('number 1 in line');

    // The first person drops out: the second moves up and is told.
    $this->actingAs($first);
    $this->post(route('events.rsvp', $event), ['status' => 'declined']);

    expect(EventRsvp::query()->where('user_id', $second->id)->sole()->status)->toBe(EventRsvp::GOING);
    Notification::assertSentTo($second, EventNotice::class, fn (EventNotice $n) => $n->kind === EventNotice::SPOT_OPENED);
});

it('promotes the waitlist when an organiser raises the capacity', function () {
    Notification::fake();
    $event = managedEvent(['capacity' => 1]);
    EventRsvp::query()->create(['event_id' => $event->id, 'user_id' => User::factory()->create()->id, 'status' => 'going']);
    $waiting = User::factory()->create();
    EventRsvp::query()->create(['event_id' => $event->id, 'user_id' => $waiting->id, 'status' => 'waitlist']);

    $this->actingAsRole(Role::NationalExecutive);
    $this->put(route('events.update', $event), eventForm([
        'title' => $event->title,
        'starts_at' => $event->starts_at->format('Y-m-d\TH:i'),
        'capacity' => '5',
    ]))->assertRedirect();

    expect(EventRsvp::query()->where('user_id', $waiting->id)->sole()->status)->toBe('going');
});

// ---------------------------------------------------------------- check-in helpers & desk

it('lets organisers name check-in helpers who can then run the desk', function () {
    Notification::fake();
    $event = liveEvent();
    $helper = User::factory()->create(['name' => 'Usher Bala', 'phone' => '+2348031112222']);
    $attendee = User::factory()->create(['name' => 'Hauwa Garba']);
    EventRsvp::query()->create(['event_id' => $event->id, 'user_id' => $attendee->id, 'status' => 'going']);

    // A staff member with no events permission cannot use the desk yet.
    $this->actingAsRole(Role::Staff, memberSchool(membershipOrg()['kanoChapter'])->id, $helper);
    $this->get(route('events.desk', $event))->assertForbidden();

    $this->actingAsRole(Role::NationalExecutive);
    $this->post(route('events.helpers.store', $event), ['phone' => '0803 111 2222'])->assertSessionHasNoErrors();
    expect($event->staff()->whereKey($helper->id)->exists())->toBeTrue();
    Notification::assertSentTo($helper, EventNotice::class, fn (EventNotice $n) => $n->kind === EventNotice::HELPER_ADDED);

    $this->post(route('events.helpers.store', $event), ['phone' => '0809 999 9999'])->assertSessionHasErrors('phone');

    $this->actingAs($helper);
    $this->get(route('events.desk', $event))->assertOk()->assertSee('Hauwa Garba');
    $this->postJson(route('events.desk.check', [$event, $attendee]))
        ->assertOk()->assertJson(['state' => 'ok', 'id' => $attendee->id]);
    $this->postJson(route('events.desk.check', [$event, $attendee]))->assertJson(['state' => 'already']);

    $checkin = EventCheckin::query()->sole();
    expect($checkin->checked_in_by)->toBe($helper->id)->and($checkin->method)->toBe(EventCheckin::MANUAL);

    // Helpers do not get organiser screens.
    $this->get(route('events.attendance', $event))->assertForbidden();
    $this->get(route('events.edit', $event))->assertForbidden();

    // Removed helpers lose the desk.
    $this->actingAsRole(Role::NationalExecutive);
    $this->delete(route('events.helpers.destroy', [$event, $helper]))->assertRedirect();
    $this->actingAs($helper);
    $this->get(route('events.desk', $event))->assertForbidden();
});

it('answers pass scans from the desk camera as JSON', function () {
    $event = liveEvent();
    $attendee = User::factory()->create(['name' => 'Musa Ibrahim']);
    $pass = URL::temporarySignedRoute('events.checkin.scan', now()->addHours(5), ['event' => $event, 'user' => $attendee]);

    $this->actingAsRole(Role::NationalExecutive);
    $this->getJson($pass)->assertOk()->assertJson(['state' => 'ok', 'name' => 'Musa Ibrahim']);
    $this->getJson($pass)->assertOk()->assertJson(['state' => 'already']);

    expect(EventCheckin::query()->sole()->method)->toBe(EventCheckin::PASS)
        ->and(EventRsvp::query()->where('user_id', $attendee->id)->sole()->status)->toBe('going');
});

it('checks in walk-ins by phone number and undoes mistakes', function () {
    $event = liveEvent();
    $walkIn = User::factory()->create(['name' => 'Fatima Walk', 'phone' => '+2348035556666']);

    $this->actingAsRole(Role::NationalExecutive);

    $this->postJson(route('events.desk.walk-in', $event), ['phone' => '08035556666'])
        ->assertOk()->assertJson(['state' => 'ok', 'person' => ['name' => 'Fatima Walk']]);
    expect(EventCheckin::query()->where('user_id', $walkIn->id)->sole()->method)->toBe(EventCheckin::WALK_IN);

    $this->postJson(route('events.desk.walk-in', $event), ['phone' => '08030000000'])->assertUnprocessable();

    $this->deleteJson(route('events.desk.undo', [$event, $walkIn]))->assertOk()->assertJson(['state' => 'undone']);
    expect(EventCheckin::query()->count())->toBe(0);
});

it('keeps the desk closed outside the check-in window', function () {
    $event = managedEvent(['starts_at' => now()->addDays(2), 'ends_at' => now()->addDays(2)->addHours(2)]);
    $attendee = User::factory()->create();
    EventRsvp::query()->create(['event_id' => $event->id, 'user_id' => $attendee->id, 'status' => 'going']);

    $this->actingAsRole(Role::NationalExecutive);
    $this->get(route('events.desk', $event))->assertOk()->assertSee('Check-in is not open');
    $this->postJson(route('events.desk.check', [$event, $attendee]))->assertStatus(409)->assertJson(['state' => 'closed']);

    expect(EventCheckin::query()->count())->toBe(0);
});

it('exports attendance as CSV without spreadsheet formulas', function () {
    $event = liveEvent();
    $sneaky = User::factory()->create(['name' => '=HYPERLINK("x")']);
    EventRsvp::query()->create(['event_id' => $event->id, 'user_id' => $sneaky->id, 'status' => 'going']);

    $this->actingAsRole(Role::NationalExecutive);
    $csv = $this->get(route('events.attendance.export', $event))->assertOk()->streamedContent();

    expect($csv)->toContain("'=HYPERLINK")->toContain('Going');
});

// ---------------------------------------------------------------- public pages

it('lists upcoming events as cards, paginated, with past events on their own tab', function () {
    foreach (range(1, 14) as $i) {
        managedEvent(['title' => "Upcoming meeting {$i}", 'starts_at' => now()->addDays($i), 'ends_at' => now()->addDays($i)->addHour()]);
    }
    managedEvent(['title' => 'Last year AGM', 'starts_at' => now()->subMonths(2), 'ends_at' => now()->subMonths(2)->addHours(3)]);
    managedEvent(['title' => 'Secret draft', 'published_at' => null]);

    $this->get(route('events.index'))->assertOk()
        ->assertSee('Up next')
        ->assertSee('Upcoming meeting 1')
        ->assertDontSee('Last year AGM')
        ->assertDontSee('Secret draft')
        ->assertSee('Page navigation', false);

    $this->get(route('events.index', ['page' => 2]))->assertOk()->assertSee('Upcoming meeting 13');
    $this->get(route('events.index', ['when' => 'past']))->assertOk()->assertSee('Last year AGM')->assertDontSee('Upcoming meeting 14');
});

it('keeps the cached state filter readable when the cache serialises values', function () {
    // Production stores serialise and refuse to unserialise classes (cache.serializable_classes = false).
    config(['cache.stores.array.serialize' => true]);
    Cache::forgetDriver('array');
    membershipOrg();

    $this->get(route('events.index'))->assertOk();
    $this->get(route('events.index'))->assertOk()->assertSee('<option value="'.State::query()->where('name', 'Kano')->value('id').'"', false);
});

it('filters events by type, state and search', function () {
    $org = membershipOrg();
    managedEvent(['title' => 'Webinar on fees', 'kind' => 'webinar', 'online_url' => 'https://meet.example/x']);
    managedEvent(['title' => 'Kano AGM', 'kind' => 'agm', 'level' => 'state', 'state_id' => $org['kano']->id]);

    $this->get(route('events.index', ['kind' => 'webinar']))->assertSee('Webinar on fees')->assertDontSee('Kano AGM');
    $this->get(route('events.index', ['state' => $org['kano']->id]))->assertSee('Kano AGM')->assertDontSee('Webinar on fees');
    $this->get(route('events.index', ['q' => 'fees']))->assertSee('Webinar on fees')->assertDontSee('Kano AGM');
});

it('shows a month calendar with an agenda list', function () {
    $this->travelTo(now()->setDate(2026, 12, 2)->setTime(9, 0));
    managedEvent(['title' => 'December forum', 'starts_at' => now()->setDate(2026, 12, 12)->setTime(10, 0), 'ends_at' => now()->setDate(2026, 12, 12)->setTime(12, 0)]);
    managedEvent(['title' => 'January retreat', 'starts_at' => now()->setDate(2027, 1, 20)->setTime(10, 0), 'ends_at' => now()->setDate(2027, 1, 20)->setTime(12, 0)]);

    $this->get(route('events.index', ['view' => 'calendar']))->assertOk()
        ->assertSee('December 2026')
        ->assertSee('December forum')
        ->assertSee('id="day-2026-12-12"', false)
        ->assertDontSee('January retreat');

    $this->get(route('events.index', ['view' => 'calendar', 'month' => '2027-01']))->assertOk()
        ->assertSee('January retreat')->assertDontSee('December forum');
});

it('shows signed-in members their own events', function () {
    $mine = managedEvent(['title' => 'My workshop']);
    managedEvent(['title' => 'Someone else event']);
    $user = $this->actingAsRole(Role::Proprietor, memberSchool(membershipOrg()['kanoChapter'])->id);
    EventRsvp::query()->create(['event_id' => $mine->id, 'user_id' => $user->id, 'status' => 'going']);

    $this->get(route('events.index', ['when' => 'mine']))->assertOk()->assertSee('My workshop')->assertDontSee('Someone else event');
});

it('hides the online link of members-only events from guests', function () {
    $event = managedEvent(['audience' => 'members', 'online_url' => 'https://meet.example/private-room']);

    $this->get(route('events.show', $event))->assertOk()->assertDontSee('private-room')->assertSee('for signed-in members');

    $this->actingAsRole(Role::Proprietor, memberSchool(membershipOrg()['kanoChapter'])->id);
    $this->get(route('events.show', $event))->assertSee('https://meet.example/private-room');
});

it('lets organisers preview drafts that the public cannot see', function () {
    $draft = managedEvent(['title' => 'Draft retreat', 'published_at' => null]);

    $this->get(route('events.show', $draft))->assertNotFound();

    $this->actingAsRole(Role::NationalExecutive);
    $this->get(route('events.show', $draft))->assertOk()->assertSee('This is a draft');
});

it('offers an iCalendar file for published events', function () {
    $event = managedEvent(['title' => 'Budget, planning; and review']);

    $this->get(route('events.ics', $event))->assertOk()
        ->assertHeader('Content-Type', 'text/calendar; charset=utf-8')
        ->assertSee('BEGIN:VEVENT', false)
        ->assertSee('SUMMARY:Budget\, planning\; and review', false);

    $this->get(route('events.ics', managedEvent(['published_at' => null])))->assertNotFound();
});

it('features upcoming events on the landing page', function () {
    managedEvent(['title' => 'Landing page forum']);
    managedEvent(['title' => 'Cancelled forum', 'cancelled_at' => now()]);

    $this->get(route('home'))->assertOk()->assertSee("What's on")->assertSee('Landing page forum')->assertDontSee('Cancelled forum');
});
