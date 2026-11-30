<?php

use Illuminate\Support\Facades\Route;
use Modules\Complaints\Http\Controllers\ComplaintController;

// Access is decided by ComplaintPolicy (active role + scope), not by route middleware.
Route::middleware('member')->prefix('complaints')->name('complaints.')->group(function () {
    Route::get('/', [ComplaintController::class, 'index'])->name('index');
    Route::get('/new', [ComplaintController::class, 'create'])->name('create');
    Route::post('/', [ComplaintController::class, 'store'])->name('store');

    Route::get('/{complaint}', [ComplaintController::class, 'show'])->name('show');
    Route::post('/{complaint}/replies', [ComplaintController::class, 'reply'])->name('reply');
    Route::post('/{complaint}/status', [ComplaintController::class, 'status'])->name('status');
    Route::post('/{complaint}/escalate', [ComplaintController::class, 'escalate'])->name('escalate');
    Route::post('/{complaint}/assign', [ComplaintController::class, 'assign'])->name('assign');
    Route::post('/{complaint}/claim', [ComplaintController::class, 'claim'])->name('claim');
    Route::post('/{complaint}/resolve', [ComplaintController::class, 'resolve'])->name('resolve');
    Route::post('/{complaint}/withdraw', [ComplaintController::class, 'withdraw'])->name('withdraw');
    Route::post('/{complaint}/reopen', [ComplaintController::class, 'reopen'])->name('reopen');
    Route::post('/{complaint}/feedback', [ComplaintController::class, 'feedback'])->name('feedback');
    Route::get('/{complaint}/files/{media}', [ComplaintController::class, 'file'])->name('files.show');
});
