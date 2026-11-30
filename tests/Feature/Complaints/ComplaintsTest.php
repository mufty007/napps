<?php

use App\Enums\Role;
use App\Enums\ScopeLevel;
use App\Models\RoleAssignment;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Modules\Complaints\Enums\ComplaintLevel;
use Modules\Complaints\Enums\ComplaintStatus;
use Modules\Complaints\Enums\UpdateType;
use Modules\Complaints\Models\Complaint;
use Modules\Complaints\Notifications\ComplaintUpdated;
use Modules\Complaints\Services\ComplaintService;

beforeEach(function () {
    Storage::fake('local');
    Notification::fake();
    $this->seedRoles();

    $this->org = membershipOrg();
    $this->proprietor = User::factory()->create(['phone' => '+2348031110101']);
    $this->school = memberSchool($this->org['kanoChapter'], ['name' => 'Al-Ihsan Model Academy'], $this->proprietor);

    $this->chapterExec = officer(Role::ChapterExecutive, $this->org['kanoChapter']->id);
    $this->stateExec = officer(Role::StateExecutive, $this->org['kano']->id);
    $this->otherChapterExec = officer(Role::ChapterExecutive, $this->org['katsinaNorth']->id);
    $this->secretariat = officer(Role::Secretariat);

    $this->lawyer = User::factory()->create(['phone' => '+2348031110102']);
    RoleAssignment::grant($this->lawyer, Role::LegalPanel, ScopeLevel::Personal);
});

function complaintPayload(array $overrides = []): array
{
    return [
        'category' => 'government',
        'subject' => 'LGA demanding a second signage levy',
        'description' => 'Officials came on Monday and demanded a levy we already paid in January.',
        'desired_outcome' => 'The double charge dropped.',
        'level' => 'chapter',
        ...$overrides,
    ];
}

function fileComplaint(array $overrides = []): Complaint
{
    $data = complaintPayload($overrides);

    return app(ComplaintService::class)->file(test()->proprietor, test()->school->load('state'), $data);
}

it('lets a proprietor file a complaint with evidence and tells the chapter', function () {
    $this->actingAs($this->proprietor)
        ->post(route('complaints.store'), complaintPayload([
            'urgent' => '1',
            'files' => [fakePdf('receipt.pdf'), UploadedFile::fake()->image('notice.png')],
        ]))
        ->assertRedirect();

    $complaint = Complaint::query()->sole();

    expect($complaint->reference)->toStartWith('CMP-KN-')
        ->and($complaint->level)->toBe(ComplaintLevel::Chapter)
        ->and($complaint->status)->toBe(ComplaintStatus::Open)
        ->and($complaint->urgent)->toBeTrue()
        ->and($complaint->updates()->first()->getMedia('files'))->toHaveCount(2);

    Notification::assertSentTo($this->chapterExec, ComplaintUpdated::class, fn ($n) => $n->event === 'opened');
    Notification::assertNotSentTo($this->otherChapterExec, ComplaintUpdated::class);

    $this->actingAs($this->proprietor)->get(route('complaints.show', $complaint))
        ->assertOk()
        ->assertSee('LGA demanding a second signage levy')
        ->assertSee('receipt.pdf');
});

it('validates the complaint form', function () {
    $this->actingAs($this->proprietor)
        ->post(route('complaints.store'), complaintPayload(['description' => 'Too short', 'level' => 'national']))
        ->assertSessionHasErrors(['description', 'level']);

    expect(Complaint::query()->count())->toBe(0);
});

it('keeps complaints inside the right chapter, state and school', function () {
    $complaint = fileComplaint();
    $stranger = User::factory()->create();
    memberSchool($this->org['kanoChapter'], ['name' => 'Another School'], $stranger);

    $this->actingAs($this->chapterExec)->get(route('complaints.show', $complaint))->assertOk();
    $this->actingAs($this->stateExec)->get(route('complaints.show', $complaint))->assertOk();
    $this->actingAs($this->otherChapterExec)->get(route('complaints.show', $complaint))->assertForbidden();
    $this->actingAs($stranger)->get(route('complaints.show', $complaint))->assertForbidden();
    $this->actingAs($this->lawyer)->get(route('complaints.show', $complaint))->assertForbidden();

    $this->actingAs($this->chapterExec)->get(route('complaints.index'))
        ->assertOk()
        ->assertSee($complaint->subject);
});

it('lets the chapter answer, ask the school and resolve; replies move the status', function () {
    $complaint = fileComplaint();

    $this->actingAs($this->chapterExec)
        ->post(route('complaints.reply', $complaint), ['body' => 'Please do not pay. We are meeting the LGA on Thursday.'])
        ->assertRedirect();

    $complaint->refresh();
    expect($complaint->status)->toBe(ComplaintStatus::InProgress)
        ->and($complaint->first_response_at)->not->toBeNull()
        ->and($complaint->handler_id)->toBe($this->chapterExec->id);
    Notification::assertSentTo($this->proprietor, ComplaintUpdated::class, fn ($n) => $n->event === 'reply');

    $this->actingAs($this->chapterExec)
        ->post(route('complaints.status', $complaint), ['status' => 'awaiting_school', 'message' => 'Send the demand notice please.'])
        ->assertRedirect();
    expect($complaint->refresh()->status)->toBe(ComplaintStatus::AwaitingSchool);

    $this->actingAs($this->proprietor)
        ->post(route('complaints.reply', $complaint), ['body' => 'They gave no written notice.'])
        ->assertRedirect();
    expect($complaint->refresh()->status)->toBe(ComplaintStatus::InProgress);

    // A school cannot resolve; the chapter can.
    $this->actingAs($this->proprietor)
        ->post(route('complaints.resolve', $complaint), ['resolution' => 'We sorted it ourselves.'])
        ->assertForbidden();

    $this->actingAs($this->chapterExec)
        ->post(route('complaints.resolve', $complaint), ['resolution' => 'The LGA withdrew the second levy for all schools.'])
        ->assertRedirect();

    expect($complaint->refresh()->status)->toBe(ComplaintStatus::Resolved);

    $this->actingAs($this->proprietor)
        ->post(route('complaints.feedback', $complaint), ['satisfied' => '1', 'comment' => 'Thank you'])
        ->assertRedirect();
    expect($complaint->refresh()->satisfied)->toBeTrue();
});

it('hides internal notes from the school', function () {
    $complaint = fileComplaint();

    $this->actingAs($this->chapterExec)
        ->post(route('complaints.reply', $complaint), ['body' => 'Third school this week from Nassarawa.', 'internal' => '1'])
        ->assertRedirect();

    expect($complaint->updates()->where('type', UpdateType::Note->value)->sole()->internal)->toBeTrue();

    $this->actingAs($this->proprietor)->get(route('complaints.show', $complaint))
        ->assertOk()
        ->assertDontSee('Third school this week');

    $this->actingAs($this->stateExec)->get(route('complaints.show', $complaint))
        ->assertOk()
        ->assertSee('Third school this week');

    // Schools cannot write internal notes.
    $this->actingAs($this->proprietor)
        ->post(route('complaints.reply', $complaint), ['body' => 'Secret?', 'internal' => '1'])
        ->assertForbidden();
});

it('lets the school escalate to the state, and the state take it from there', function () {
    $complaint = fileComplaint();

    $this->actingAs($this->proprietor)
        ->post(route('complaints.escalate', $complaint), ['level' => 'state', 'reason' => 'No reply from the chapter after a week.'])
        ->assertRedirect();

    $complaint->refresh();
    expect($complaint->level)->toBe(ComplaintLevel::State)
        ->and($complaint->status)->toBe(ComplaintStatus::Open)
        ->and($complaint->escalated_at)->not->toBeNull();

    Notification::assertSentTo($this->stateExec, ComplaintUpdated::class, fn ($n) => $n->event === 'escalated');

    // The chapter can still see it but no longer works it.
    $this->actingAs($this->chapterExec)->get(route('complaints.show', $complaint))->assertOk();
    $this->actingAs($this->chapterExec)
        ->post(route('complaints.resolve', $complaint), ['resolution' => 'Closing this from the chapter.'])
        ->assertForbidden();

    $this->actingAs($this->stateExec)
        ->post(route('complaints.claim', $complaint))
        ->assertRedirect();
    expect($complaint->refresh()->handler_id)->toBe($this->stateExec->id);

    // Escalation never goes down.
    $this->actingAs($this->stateExec)
        ->post(route('complaints.escalate', $complaint), ['level' => 'chapter', 'reason' => 'Send it back down please.'])
        ->assertSessionHasErrors('level');
});

it('lets a state executive pull up a chapter complaint and refer it to a lawyer', function () {
    $complaint = fileComplaint(['category' => 'property']);

    $this->actingAs($this->stateExec)
        ->post(route('complaints.escalate', $complaint), [
            'level' => 'legal',
            'reason' => 'The landlord will only respond to a lawyer’s letter.',
            'lawyer_id' => $this->lawyer->id,
        ])
        ->assertRedirect();

    $complaint->refresh();
    expect($complaint->level)->toBe(ComplaintLevel::Legal)
        ->and($complaint->lawyer_id)->toBe($this->lawyer->id);

    Notification::assertSentTo($this->lawyer, ComplaintUpdated::class);

    $this->actingAs($this->lawyer)->get(route('complaints.show', $complaint))->assertOk();
    $this->actingAs($this->lawyer)
        ->post(route('complaints.reply', $complaint), ['body' => 'Letter goes out tomorrow.'])
        ->assertRedirect();
    $this->actingAs($this->lawyer)
        ->post(route('complaints.resolve', $complaint), ['resolution' => 'Access to the annex restored.'])
        ->assertRedirect();

    expect($complaint->refresh()->status)->toBe(ComplaintStatus::Resolved);
});

it('sends school requests for the legal panel to the secretariat to pick a lawyer', function () {
    $complaint = fileComplaint(['level' => 'legal']);

    expect($complaint->level)->toBe(ComplaintLevel::Legal)->and($complaint->lawyer_id)->toBeNull();
    Notification::assertSentTo($this->secretariat, ComplaintUpdated::class, fn ($n) => $n->event === 'opened');

    // No lawyer sees it until one is assigned.
    $this->actingAs($this->lawyer)->get(route('complaints.show', $complaint))->assertForbidden();

    $this->actingAs($this->secretariat)
        ->post(route('complaints.assign', $complaint), ['lawyer_id' => $this->lawyer->id])
        ->assertRedirect();

    expect($complaint->refresh()->lawyer_id)->toBe($this->lawyer->id);
    $this->actingAs($this->lawyer)->get(route('complaints.show', $complaint))->assertOk();

    // Only panel lawyers can be assigned.
    $this->actingAs($this->secretariat)
        ->post(route('complaints.assign', $complaint), ['lawyer_id' => $this->chapterExec->id])
        ->assertSessionHas('error');
});

it('lets the school withdraw and reopen within the window', function () {
    $complaint = fileComplaint();

    app(ComplaintService::class)->resolve($complaint, $this->chapterExec, 'Sorted with the LGA directly.');

    $this->actingAs($this->proprietor)
        ->post(route('complaints.reopen', $complaint), ['reason' => 'They came back again this morning.'])
        ->assertRedirect();
    expect($complaint->refresh()->status)->toBe(ComplaintStatus::InProgress);

    $this->actingAs($this->proprietor)
        ->post(route('complaints.withdraw', $complaint))
        ->assertRedirect();
    expect($complaint->refresh()->status)->toBe(ComplaintStatus::Withdrawn);

    $this->actingAs($this->proprietor)
        ->post(route('complaints.reply', $complaint), ['body' => 'Too late?'])
        ->assertForbidden();
});

it('shows staff only the complaints they filed', function () {
    $staff = User::factory()->create();
    RoleAssignment::grant($staff, Role::Staff, ScopeLevel::School, $this->school->id);

    $theirs = app(ComplaintService::class)->file($staff, $this->school->load('state'), complaintPayload(['subject' => 'Staff own complaint']));
    $owners = fileComplaint(['subject' => 'Proprietor complaint']);

    $this->actingAs($staff)->get(route('complaints.index'))
        ->assertOk()
        ->assertSee('Staff own complaint')
        ->assertDontSee('Proprietor complaint');

    $this->actingAs($staff)->get(route('complaints.show', $owners))->assertForbidden();
    $this->actingAs($staff)->get(route('complaints.show', $theirs))->assertOk();
    $this->actingAs($this->proprietor)->get(route('complaints.show', $theirs))->assertOk();
});

it('does not give parents or moderators the complaints screens', function () {
    $parent = User::factory()->create();
    RoleAssignment::grant($parent, Role::Parent, ScopeLevel::Personal);

    $this->actingAs($parent)->get(route('complaints.index'))->assertForbidden();
    $this->actingAs($parent)->get(route('complaints.create'))->assertForbidden();
});

it('protects attached files', function () {
    $this->actingAs($this->proprietor)
        ->post(route('complaints.store'), complaintPayload(['files' => [fakePdf('evidence.pdf')]]));

    $complaint = Complaint::query()->sole();
    $media = $complaint->updates()->first()->getFirstMedia('files');

    $this->actingAs($this->chapterExec)->get(route('complaints.files.show', [$complaint, $media]))->assertOk();
    $this->actingAs($this->otherChapterExec)->get(route('complaints.files.show', [$complaint, $media]))->assertForbidden();
});

it('shows the complaints inbox on executive and school dashboards', function () {
    fileComplaint(['urgent' => true]);

    $this->actingAs($this->chapterExec)->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Complaints from schools')
        ->assertSee('LGA demanding a second signage levy');

    $this->actingAs($this->proprietor)->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Complaints &amp; help', false);
});
