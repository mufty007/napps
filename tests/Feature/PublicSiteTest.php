<?php

use App\Enums\MembershipStatus;
use App\Models\Chapter;
use App\Models\School;
use App\Models\State;
use App\Support\ChapterDirectory;
use Database\Seeders\OrgSeeder;

it('shows the association, its president and its contacts on the landing page', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee(config('napps.tagline'))
        ->assertSee(config('napps.president.name'))
        ->assertSee(config('napps.contact.phone'))
        ->assertSee(route('chapters'));
});

it('lists every state chapter with its live member count', function () {
    $kano = State::factory()->create(['name' => 'Kano', 'code' => 'KN']);
    $chapter = Chapter::factory()->create(['state_id' => $kano->id, 'name' => 'Gwale Chapter']);
    School::factory()->count(2)->create(['chapter_id' => $chapter->id]);
    School::factory()->status(MembershipStatus::Pending)->create(['chapter_id' => $chapter->id]);

    $this->get(route('chapters'))
        ->assertOk()
        ->assertSee('id="state-kn"', false)
        ->assertSee('Gwale Chapter')
        ->assertSee(route('events.index', ['state' => $kano->id]), false);

    $kanoRow = collect(ChapterDirectory::all())->firstWhere('code', 'KN');
    expect($kanoRow['schools'])->toBe(2)->and($kanoRow['chapters'])->toBe(['Gwale Chapter'])->and($kanoRow['zone'])->toBe('north-west');
});

it('serves the about and contact pages from config', function () {
    $this->get(route('about'))->assertOk()->assertSee('Our vision')->assertSee(config('napps.president.name'));
    $this->get(route('contact'))->assertOk()->assertSee(config('napps.contact.email'))->assertSee('mailto:'.config('napps.contact.email'), false);
});

it('places every state in exactly one geopolitical zone', function () {
    $zoned = collect(ChapterDirectory::ZONES)->flatten()->sort()->values()->all();
    $states = collect(array_keys(OrgSeeder::STATES))->sort()->values()->all();

    expect($zoned)->toBe($states)
        ->and(ChapterDirectory::zoneOf('kn'))->toBe('north-west')
        ->and(ChapterDirectory::zoneOf('FC'))->toBe('north-central');
});

it('groups the chapters page by zone', function () {
    State::factory()->create(['name' => 'Lagos', 'code' => 'LA']);

    $this->get(route('chapters'))
        ->assertOk()
        ->assertSee('South West')
        ->assertSee('id="state-la"', false);
});
