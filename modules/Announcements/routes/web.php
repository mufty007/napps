<?php

use Illuminate\Support\Facades\Route;
use Modules\Announcements\Http\Controllers\DirectoryController;
use Modules\Announcements\Http\Controllers\ElectionController;
use Modules\Announcements\Http\Controllers\EventCheckinController;
use Modules\Announcements\Http\Controllers\EventController;
use Modules\Announcements\Http\Controllers\EventRsvpController;
use Modules\Announcements\Http\Controllers\EventStaffController;
use Modules\Announcements\Http\Controllers\JobApplicantController;
use Modules\Announcements\Http\Controllers\JobApplicationController;
use Modules\Announcements\Http\Controllers\JobBoardController;
use Modules\Announcements\Http\Controllers\ManageEventController;
use Modules\Announcements\Http\Controllers\ManageJobController;
use Modules\Announcements\Http\Controllers\ManageNewsController;
use Modules\Announcements\Http\Controllers\NewsController;
use Modules\Announcements\Models\Event;
use Modules\Announcements\Models\JobApplication;
use Modules\Announcements\Models\JobListing;
use Modules\Announcements\Models\NewsPost;

Route::bind('news', fn (string $value) => NewsPost::query()
    ->where(ctype_digit($value) ? 'id' : 'slug', $value)
    ->firstOrFail());

Route::bind('event', fn (string $value) => Event::query()
    ->where(ctype_digit($value) ? 'id' : 'slug', $value)
    ->firstOrFail());

Route::bind('job', fn (string $value) => JobListing::query()
    ->where(ctype_digit($value) ? 'id' : 'slug', $value)
    ->firstOrFail());

// Applicants' private pages use the reference (JB-XXXXXX); employers' pages use the id.
Route::bind('application', fn (string $value) => JobApplication::query()
    ->where(ctype_digit($value) ? 'id' : 'reference', $value)
    ->firstOrFail());

// Public hubs
Route::get('/news', [NewsController::class, 'index'])->name('news.index');
Route::get('/news/{news}', [NewsController::class, 'show'])->name('news.show');
Route::get('/news/{news}/cover', [NewsController::class, 'cover'])->middleware('throttle:240,1')->name('news.cover');
Route::get('/news/{news}/files/{media}', [NewsController::class, 'file'])->middleware('throttle:60,1')->name('news.file');

Route::get('/events', [EventController::class, 'index'])->name('events.index');
Route::get('/events/{event}', [EventController::class, 'show'])->name('events.show');
Route::get('/events/{event}/calendar.ics', [EventController::class, 'ics'])->name('events.ics');
Route::get('/events/{event}/cover', [EventController::class, 'cover'])->middleware('throttle:240,1')->name('events.cover');

Route::get('/jobs', [JobBoardController::class, 'index'])->name('jobs.index');
// Applicants have no account: a signed link (sent by SMS) is their key.
Route::get('/jobs/application/{application}', [JobApplicationController::class, 'status'])->middleware('signed')->name('jobs.application');
Route::post('/jobs/application/{application}/withdraw', [JobApplicationController::class, 'withdraw'])->middleware(['signed', 'throttle:10,1'])->name('jobs.application.withdraw');
Route::get('/jobs/{job}', [JobBoardController::class, 'show'])->name('jobs.show');
Route::get('/jobs/{job}/apply', [JobApplicationController::class, 'create'])->name('jobs.apply');
Route::post('/jobs/{job}/apply', [JobApplicationController::class, 'store'])->middleware('throttle:6,1')->name('jobs.apply.store');

// What membership gives you (public: also a reason to join).
Route::view('/benefits', 'announcements::benefits')->name('benefits');

Route::middleware('member')->group(function () {
    // Event attendance: RSVP and QR check-in (the links are signed, see EventCheckinController).
    Route::post('/events/{event}/rsvp', [EventRsvpController::class, 'store'])->name('events.rsvp');
    Route::get('/events/{event}/check-in', [EventCheckinController::class, 'self'])
        ->middleware('signed')->name('events.checkin.self');
    Route::get('/events/{event}/check-in/{user}', [EventCheckinController::class, 'scan'])
        ->middleware('signed')->name('events.checkin.scan');

    // The check-in desk: organisers and the helpers they named for this event (EventPolicy::checkInOthers).
    Route::get('/events/{event}/desk', [EventCheckinController::class, 'desk'])->name('events.desk');
    Route::post('/events/{event}/desk/walk-in', [EventCheckinController::class, 'walkIn'])->middleware('throttle:60,1')->name('events.desk.walk-in');
    Route::post('/events/{event}/desk/{user}', [EventCheckinController::class, 'check'])->name('events.desk.check');
    Route::delete('/events/{event}/desk/{user}', [EventCheckinController::class, 'undo'])->name('events.desk.undo');

    // Member directory and elections.
    Route::get('/directory', [DirectoryController::class, 'index'])->name('directory.index');

    Route::prefix('elections')->name('elections.')->group(function () {
        Route::get('/', [ElectionController::class, 'index'])->name('index');
        Route::get('/create', [ElectionController::class, 'create'])->name('create');
        Route::post('/', [ElectionController::class, 'store'])->name('store');
        Route::get('/{election}', [ElectionController::class, 'show'])->name('show');
        Route::get('/{election}/edit', [ElectionController::class, 'edit'])->name('edit');
        Route::put('/{election}', [ElectionController::class, 'update'])->name('update');
        Route::delete('/{election}', [ElectionController::class, 'destroy'])->name('destroy');
        Route::post('/{election}/open', [ElectionController::class, 'open'])->name('open');
        Route::post('/{election}/close', [ElectionController::class, 'close'])->name('close');
        Route::post('/{election}/candidates', [ElectionController::class, 'storeCandidate'])->name('candidates.store');
        Route::delete('/{election}/candidates/{candidate}', [ElectionController::class, 'destroyCandidate'])->name('candidates.destroy');
        Route::post('/{election}/vote', [ElectionController::class, 'vote'])->name('vote');
    });
});

// Executive management
Route::middleware('member')->group(function () {
    // Markdown preview for the news, job and event editors.
    Route::post('/manage/preview', [ManageNewsController::class, 'preview'])->middleware('throttle:60,1')->name('markdown.preview');

    // Scoped to the author's area by NewsPostPolicy::manage.
    Route::middleware('can:announcements.send')->prefix('manage/news')->name('news.')->group(function () {
        Route::get('/', [ManageNewsController::class, 'index'])->name('manage');
        Route::get('/create', [ManageNewsController::class, 'create'])->name('create');
        Route::post('/', [ManageNewsController::class, 'store'])->name('store');
        Route::get('/{news}/edit', [ManageNewsController::class, 'edit'])->name('edit');
        Route::put('/{news}', [ManageNewsController::class, 'update'])->name('update');
        Route::delete('/{news}', [ManageNewsController::class, 'destroy'])->name('destroy');
    });

    // Scoped to the organiser's area by EventPolicy::manage.
    Route::middleware('can:events.manage')->prefix('manage/events')->name('events.')->group(function () {
        Route::get('/', [ManageEventController::class, 'index'])->name('manage');
        Route::get('/create', [ManageEventController::class, 'create'])->name('create');
        Route::post('/', [ManageEventController::class, 'store'])->name('store');
        Route::get('/{event}/edit', [ManageEventController::class, 'edit'])->name('edit');
        Route::put('/{event}', [ManageEventController::class, 'update'])->name('update');
        Route::delete('/{event}', [ManageEventController::class, 'destroy'])->name('destroy');
        Route::post('/{event}/cancel', [ManageEventController::class, 'cancel'])->name('cancel');
        Route::get('/{event}/attendance', [EventCheckinController::class, 'attendance'])->name('attendance');
        Route::get('/{event}/attendance/export', [EventCheckinController::class, 'export'])->name('attendance.export');
        Route::post('/{event}/attendance/{user}', [EventCheckinController::class, 'manual'])->name('attendance.checkin');
        Route::post('/{event}/helpers', [EventStaffController::class, 'store'])->name('helpers.store');
        Route::delete('/{event}/helpers/{user}', [EventStaffController::class, 'destroy'])->name('helpers.destroy');
    });

    // Proprietors post for their school, executives for their area (JobListingPolicy).
    Route::middleware('can:jobs.manage')->prefix('manage/jobs')->name('jobs.')->group(function () {
        Route::get('/', [ManageJobController::class, 'index'])->name('manage');
        Route::get('/create', [ManageJobController::class, 'create'])->name('create');
        Route::post('/', [ManageJobController::class, 'store'])->name('store');
        Route::get('/{job}/edit', [ManageJobController::class, 'edit'])->name('edit');
        Route::put('/{job}', [ManageJobController::class, 'update'])->name('update');
        Route::delete('/{job}', [ManageJobController::class, 'destroy'])->name('destroy');
        Route::post('/{job}/close', [ManageJobController::class, 'close'])->name('close');
        Route::post('/{job}/reopen', [ManageJobController::class, 'reopen'])->name('reopen');

        Route::get('/{job}/applicants', [JobApplicantController::class, 'index'])->name('applicants');
        Route::get('/{job}/applicants/export', [JobApplicantController::class, 'export'])->name('applicants.export');
        Route::get('/{job}/applicants/{application}', [JobApplicantController::class, 'show'])->name('applicants.show');
        Route::put('/{job}/applicants/{application}', [JobApplicantController::class, 'update'])->name('applicants.update');
        Route::put('/{job}/applicants/{application}/notes', [JobApplicantController::class, 'notes'])->name('applicants.notes');
        Route::get('/{job}/applicants/{application}/cv', [JobApplicantController::class, 'cv'])->name('applicants.cv');
    });
});
