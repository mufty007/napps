<?php

use App\Enums\Role;
use App\Enums\ScopeLevel;
use App\Models\RoleAssignment;
use App\Models\User;
use App\Support\Scope\ActiveContext;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Modules\Announcements\Models\JobApplication;
use Modules\Announcements\Models\JobListing;
use Modules\Announcements\Notifications\ApplicationUpdate;
use Modules\Announcements\Notifications\NewJobApplication;

beforeEach(fn () => $this->seedRoles());

function openJob(array $attributes = []): JobListing
{
    return JobListing::query()->create([
        'title' => 'Mathematics teacher',
        'school_name' => 'Demo Academy',
        'level' => 'national',
        'employment_type' => 'full_time',
        'category' => 'teaching',
        'body' => 'Teach JSS maths.',
        'apply_method' => 'platform',
        'author_id' => User::factory()->create()->id,
        'published_at' => now()->subDay(),
        'closes_at' => now()->addWeeks(2),
        ...$attributes,
    ]);
}

/** A school's vacancy, posted by its proprietor. */
function schoolJob(array $org, array $attributes = []): array
{
    $proprietor = User::factory()->withTwoFactor()->create();
    $school = memberSchool($org['kanoChapter'], ['name' => 'Al-Ihsan Model Academy'], $proprietor);

    $job = openJob([
        'school_id' => $school->id,
        'school_name' => $school->name,
        'level' => 'school',
        'state_id' => $school->state_id,
        'chapter_id' => $school->chapter_id,
        'author_id' => $proprietor->id,
        ...$attributes,
    ]);

    return [$job, $proprietor, $school];
}

function applicationForm(array $overrides = []): array
{
    return [
        'name' => 'Aisha Musa',
        'phone' => '0803 111 2222',
        'email' => 'aisha@example.com',
        'qualification' => 'nce',
        'experience_years' => 4,
        'cover_note' => 'I have taught Basic 4 for four years and I run a reading corner.',
        'consent' => '1',
        ...$overrides,
    ];
}

// ---------------------------------------------------------------- posting

it('lets a proprietor post a vacancy for their own school', function () {
    $org = membershipOrg();
    $proprietor = User::factory()->withTwoFactor()->create();
    $school = memberSchool($org['kanoChapter'], ['name' => 'Al-Ihsan Model Academy'], $proprietor);
    $this->actingAs($proprietor);

    $this->get(route('jobs.create'))->assertOk()->assertSee('Al-Ihsan Model Academy');

    $this->post(route('jobs.store'), [
        'title' => 'Primary teacher',
        'area' => 'school:'.$school->id,
        'school_name' => 'Al-Ihsan Model Academy',
        'employment_type' => 'full_time',
        'category' => 'teaching',
        'openings' => 2,
        'salary_min' => '85,000',
        'salary_max' => '120000',
        'body' => 'Teach Basic 3.',
        'requirements' => "NCE\nTRCN",
        'apply_method' => 'platform',
        'contact_phone' => '0803 555 0000',
        'action' => 'publish',
    ])->assertRedirect(route('jobs.manage'));

    $job = JobListing::query()->sole();
    expect($job->level)->toBe('school')
        ->and($job->school_id)->toBe($school->id)
        ->and($job->chapter_id)->toBe($org['kanoChapter']->id)
        ->and($job->salary_min)->toBe(8_500_000)
        ->and($job->salary_max)->toBe(12_000_000)
        ->and($job->contact_phone)->toBe('+2348035550000')
        ->and($job->requirementList())->toBe(['NCE', 'TRCN'])
        ->and($job->isOpen())->toBeTrue();

    // Another school is not on offer.
    $other = memberSchool($org['kanoChapter']);
    $this->post(route('jobs.store'), ['title' => 'X', 'area' => 'school:'.$other->id, 'employment_type' => 'full_time', 'body' => 'x'])
        ->assertSessionHasErrors('area');
});

it('checks pay, links and how people apply', function () {
    $this->actingAsRole(Role::NationalExecutive);
    $base = ['title' => 'Bursar', 'employment_type' => 'full_time', 'body' => 'Fees.', 'action' => 'publish'];

    $this->post(route('jobs.store'), [...$base, 'salary_min' => 'a lot'])->assertSessionHasErrors('salary_min');
    $this->post(route('jobs.store'), [...$base, 'salary_min' => '90000', 'salary_max' => '50000'])->assertSessionHasErrors('salary_max');
    $this->post(route('jobs.store'), [...$base, 'apply_method' => 'link', 'apply_url' => 'javascript:alert(1)'])->assertSessionHasErrors('apply_url');
    $this->post(route('jobs.store'), [...$base, 'apply_method' => 'email'])->assertSessionHasErrors('contact_email');

    $this->post(route('jobs.store'), [...$base, 'apply_method' => 'email', 'contact_email' => 'hr@school.ng'])->assertSessionHasNoErrors();
    $job = JobListing::query()->sole();
    $this->get(route('jobs.show', $job))->assertOk()->assertSee('Apply by email')->assertDontSee(route('jobs.apply', $job));
    $this->get(route('jobs.apply', $job))->assertRedirect(route('jobs.show', $job));
});

it('lets executives moderate listings in their area but not read a school’s applicants', function () {
    $org = membershipOrg();
    [$job] = schoolJob($org);
    JobApplication::query()->create([...collect(applicationForm())->except(['consent', 'phone'])->all(), 'phone' => '+2348031112222', 'job_listing_id' => $job->id]);

    $this->actingAsRole(Role::ChapterExecutive, $org['kanoChapter']->id);
    $this->get(route('jobs.manage'))->assertOk()->assertSee('Mathematics teacher');
    $this->get(route('jobs.edit', $job))->assertOk();
    $this->get(route('jobs.applicants', $job))->assertForbidden();

    $this->actingAsRole(Role::ChapterExecutive, $org['katsinaNorth']->id);
    $this->get(route('jobs.edit', $job))->assertForbidden();
    $this->get(route('jobs.manage'))->assertDontSee('Mathematics teacher');
});

// ---------------------------------------------------------------- the board

it('lists open roles with filters and hides drafts, filled and expired roles', function () {
    $org = membershipOrg();
    openJob(['title' => 'Science teacher', 'state_id' => $org['kano']->id, 'salary_min' => 10_000_000]);
    openJob(['title' => 'School bursar', 'category' => 'finance', 'employment_type' => 'part_time']);
    openJob(['title' => 'Draft role', 'published_at' => null]);
    openJob(['title' => 'Filled role', 'filled_at' => now()]);
    openJob(['title' => 'Expired role', 'closes_at' => now()->subDay()]);

    $this->get(route('jobs.index'))
        ->assertOk()
        ->assertSee('Science teacher')->assertSee('₦100,000/mo')
        ->assertSee('School bursar')
        ->assertDontSee('Draft role')->assertDontSee('Filled role')->assertDontSee('Expired role')
        ->assertSee('2 open roles');

    $this->get(route('jobs.index', ['category' => 'finance']))->assertSee('School bursar')->assertDontSee('Science teacher');
    $this->get(route('jobs.index', ['type' => 'part_time']))->assertSee('School bursar')->assertDontSee('Science teacher');
    $this->get(route('jobs.index', ['state' => $org['kano']->id]))->assertSee('Science teacher')->assertDontSee('School bursar');
    $this->get(route('jobs.index', ['q' => 'bursar']))->assertSee('School bursar')->assertDontSee('Science teacher');
});

it('keeps the page of a filled role up, without the apply button', function () {
    $job = openJob(['filled_at' => now()]);

    $this->get(route('jobs.show', $job))->assertOk()->assertSee('This role has been filled')->assertDontSee('Apply now');
    $this->get(route('jobs.apply', $job))->assertRedirect(route('jobs.show', $job));
    $this->post(route('jobs.apply.store', $job), applicationForm())->assertRedirect(route('jobs.show', $job));
    expect(JobApplication::query()->count())->toBe(0);

    $this->get(route('jobs.show', openJob(['published_at' => null])))->assertNotFound();
});

// ---------------------------------------------------------------- applying

it('takes an application with a CV from someone without an account', function () {
    Notification::fake();
    $org = membershipOrg();
    [$job, $proprietor] = schoolJob($org);

    $this->get(route('jobs.show', $job))->assertOk()->assertSee('Apply now');
    $this->get(route('jobs.apply', $job))->assertOk()->assertSee('Applying for');

    $response = $this->post(route('jobs.apply.store', $job), applicationForm([
        'cv' => UploadedFile::fake()->create('Aisha CV.pdf', 200, 'application/pdf'),
    ]));

    $application = JobApplication::query()->sole();
    $response->assertRedirect($application->statusUrl());

    expect($application->phone)->toBe('+2348031112222')
        ->and($application->status)->toBe(JobApplication::NEW)
        ->and($application->reference)->toMatch('/^JB-[2-9A-Z]{6}$/')
        ->and($application->consented_at)->not->toBeNull()
        ->and($application->hasCv())->toBeTrue();

    Notification::assertSentOnDemand(ApplicationUpdate::class, function ($notification, array $channels, AnonymousNotifiable $notifiable) {
        return $notification->kind === ApplicationUpdate::RECEIVED
            && $notifiable->routes['sms'] === '+2348031112222'
            && in_array('mail', $channels, true);
    });
    Notification::assertSentTo($proprietor, NewJobApplication::class);

    // The applicant's private page works only with the signature.
    $this->get($application->statusUrl())->assertOk()->assertSee($application->reference)->assertSee('Application sent');
    $this->get(route('jobs.application', ['application' => $application->reference]))->assertForbidden();
});

it('validates applications and refuses a second one from the same phone', function () {
    Notification::fake();
    $job = openJob();

    $this->post(route('jobs.apply.store', $job), applicationForm(['phone' => '12345']))->assertSessionHasErrors('phone');
    $this->post(route('jobs.apply.store', $job), applicationForm(['consent' => null]))->assertSessionHasErrors('consent');
    $this->post(route('jobs.apply.store', $job), applicationForm(['cover_note' => 'Hi']))->assertSessionHasErrors('cover_note');
    $this->post(route('jobs.apply.store', $job), applicationForm(['cv' => UploadedFile::fake()->create('cv.exe', 10)]))->assertSessionHasErrors('cv');

    $this->post(route('jobs.apply.store', $job), applicationForm())->assertSessionHasNoErrors();
    $this->post(route('jobs.apply.store', $job), applicationForm(['phone' => '+234 803 111 2222']))->assertSessionHasErrors('phone');

    expect(JobApplication::query()->count())->toBe(1);
});

it('quietly drops bot submissions', function () {
    $job = openJob();

    $this->post(route('jobs.apply.store', $job), applicationForm(['website' => 'http://spam.example']))->assertRedirect(route('jobs.show', $job));

    expect(JobApplication::query()->count())->toBe(0);
});

it('lets an applicant withdraw and apply again', function () {
    Notification::fake();
    $job = openJob();
    $this->post(route('jobs.apply.store', $job), applicationForm());
    $application = JobApplication::query()->sole();

    $this->post(route('jobs.application.withdraw', ['application' => $application->reference]))->assertForbidden();
    $this->post($application->withdrawUrl())->assertRedirect($application->statusUrl());
    expect($application->fresh()->status)->toBe(JobApplication::WITHDRAWN);

    $this->post(route('jobs.apply.store', $job), applicationForm(['cover_note' => 'Applying again with a fuller note about my experience.']))->assertSessionHasNoErrors();
    expect(JobApplication::query()->count())->toBe(1)
        ->and($application->fresh()->status)->toBe(JobApplication::NEW);
});

// ---------------------------------------------------------------- reviewing

it('lets the school move an applicant through the pipeline and text them', function () {
    Notification::fake();
    $org = membershipOrg();
    [$job, $proprietor] = schoolJob($org);
    $this->post(route('jobs.apply.store', $job), applicationForm([
        'cv' => UploadedFile::fake()->create('cv.pdf', 50, 'application/pdf'),
    ]));
    $application = JobApplication::query()->sole();

    $this->actingAs($proprietor);
    $this->get(route('jobs.manage'))->assertOk()->assertSee('1 new');
    $this->get(route('jobs.applicants', $job))->assertOk()->assertSee('Aisha Musa');

    $this->get(route('jobs.applicants.show', [$job, $application]))->assertOk()->assertSee('I have taught Basic 4');
    expect($application->fresh()->viewed_at)->not->toBeNull();

    $this->get(route('jobs.applicants.cv', [$job, $application]))->assertOk()->assertDownload('aisha-musa-cv.pdf');

    $this->put(route('jobs.applicants.update', [$job, $application]), [
        'status' => JobApplication::INTERVIEW,
        'notify' => '1',
        'message' => 'Tuesday 10 am at the school.',
    ])->assertSessionHasNoErrors();

    expect($application->fresh()->status)->toBe(JobApplication::INTERVIEW);
    Notification::assertSentOnDemand(ApplicationUpdate::class, fn ($notification) => $notification->kind === ApplicationUpdate::STATUS
        && $notification->note === 'Tuesday 10 am at the school.'
        && str_contains($notification->toSms(new AnonymousNotifiable), 'Interview'));

    $this->put(route('jobs.applicants.notes', [$job, $application]), ['notes' => 'Strong phonics demo.'])->assertSessionHasNoErrors();
    expect($application->fresh()->notes)->toBe('Strong phonics demo.');

    // The applicant sees the new stage, never the notes.
    auth()->logout();
    $this->get($application->statusUrl())->assertOk()->assertSee('Interview')->assertDontSee('Strong phonics demo.');

    // Someone else's applicant cannot be reached through this job.
    $otherJob = openJob();
    $this->actingAs($proprietor);
    $this->get(route('jobs.applicants.show', [$otherJob, $application]))->assertNotFound();
});

it('moves a proprietor signed in as an executive to their school role to see applicants', function () {
    $org = membershipOrg();
    [$job, $proprietor] = schoolJob($org);
    $schoolRole = RoleAssignment::query()->where('user_id', $proprietor->id)->where('scope_type', ScopeLevel::School)->sole();
    $executive = RoleAssignment::grant($proprietor, Role::ChapterExecutive, ScopeLevel::Chapter, $org['kanoChapter']->id);

    $this->actingAs($proprietor)
        ->withSession([ActiveContext::SESSION_KEY => $executive->id])
        ->get(route('jobs.applicants', $job))
        ->assertOk()
        ->assertSessionHas(ActiveContext::SESSION_KEY, $schoolRole->id);

    // Someone with no role at that school is still refused.
    $this->actingAsRole(Role::ChapterExecutive, $org['kanoChapter']->id);
    $this->get(route('jobs.applicants', $job))->assertForbidden();
});

it('exports applicants as a spreadsheet-safe CSV', function () {
    $org = membershipOrg();
    [$job, $proprietor] = schoolJob($org);
    JobApplication::query()->create([
        'job_listing_id' => $job->id,
        'name' => '=HYPERLINK("http://evil.example")',
        'phone' => '+2348031112222',
        'cover_note' => 'Hello there, I would like this job.',
    ]);

    $this->actingAs($proprietor);
    $csv = $this->get(route('jobs.applicants.export', $job))->assertOk()->streamedContent();

    expect($csv)->toContain("'=HYPERLINK")->toContain('Reference');
});

it('marks a role filled and tells the applicants still waiting', function () {
    Notification::fake();
    $org = membershipOrg();
    [$job, $proprietor] = schoolJob($org);
    $this->post(route('jobs.apply.store', $job), applicationForm());
    $this->post(route('jobs.apply.store', $job), applicationForm(['phone' => '08031113333', 'name' => 'Ibrahim Sule']));
    $hired = JobApplication::query()->where('name', 'Ibrahim Sule')->sole();
    $hired->forceFill(['status' => JobApplication::HIRED])->save();

    $this->actingAs($proprietor);
    $this->post(route('jobs.close', $job), ['notify_others' => '1'])->assertRedirect(route('jobs.manage', ['tab' => 'closed']));

    expect($job->fresh()->isFilled())->toBeTrue()
        ->and(JobApplication::query()->where('name', 'Aisha Musa')->value('status'))->toBe(JobApplication::REJECTED)
        ->and($hired->fresh()->status)->toBe(JobApplication::HIRED);
    Notification::assertSentOnDemandTimes(ApplicationUpdate::class, 3); // two "received" + one "filled"

    $this->get(route('jobs.index'))->assertDontSee('Mathematics teacher');

    // Roles with applicants are closed, not deleted; reopening puts it back.
    $this->delete(route('jobs.destroy', $job))->assertSessionHasErrors('job');
    $this->post(route('jobs.reopen', $job))->assertRedirect(route('jobs.manage'));
    expect($job->fresh()->isOpen())->toBeTrue();
});

it('prunes applications a year after the role closed', function () {
    $job = openJob(['filled_at' => now()->subYears(2)]);
    JobApplication::query()->create(['job_listing_id' => $job->id, 'name' => 'Old applicant', 'phone' => '+2348030000001', 'cover_note' => 'Old note for an old role.']);
    $recent = openJob();
    JobApplication::query()->create(['job_listing_id' => $recent->id, 'name' => 'New applicant', 'phone' => '+2348030000002', 'cover_note' => 'New note for a new role.']);

    $this->artisan('model:prune', ['--model' => [JobApplication::class]])->assertSuccessful();

    expect(JobApplication::query()->pluck('name')->all())->toBe(['New applicant']);
});
