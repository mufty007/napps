<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Running events properly: capacity with a waitlist, an RSVP deadline,
 * cancellation, how each person was checked in, and per-event check-in
 * helpers (ushers) who are not executives.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->unsignedInteger('capacity')->nullable()->after('online_url');
            $table->timestamp('rsvp_closes_at')->nullable()->after('ends_at');
            $table->timestamp('cancelled_at')->nullable()->after('published_at');
            $table->string('cancellation_reason', 500)->nullable()->after('cancelled_at');

            // Public listing (published, by date) and the organiser's area.
            $table->index(['published_at', 'starts_at']);
            $table->index(['state_id', 'chapter_id']);
        });

        Schema::table('event_rsvps', function (Blueprint $table) {
            $table->index(['event_id', 'status']);
            $table->index('user_id');
        });

        Schema::table('event_checkins', function (Blueprint $table) {
            // venue (attendee scanned the door QR) | pass (staff scanned the attendee) | manual | walk_in
            $table->string('method', 20)->default('manual')->after('checked_in_by');
        });

        Schema::create('event_staff', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('added_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['event_id', 'user_id']);
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_staff');

        Schema::table('event_checkins', function (Blueprint $table) {
            $table->dropColumn('method');
        });

        Schema::table('event_rsvps', function (Blueprint $table) {
            $table->dropIndex(['event_id', 'status']);
            $table->dropIndex(['user_id']);
        });

        Schema::table('events', function (Blueprint $table) {
            $table->dropIndex(['published_at', 'starts_at']);
            $table->dropIndex(['state_id', 'chapter_id']);
            $table->dropColumn(['capacity', 'rsvp_closes_at', 'cancelled_at', 'cancellation_reason']);
        });
    }
};
