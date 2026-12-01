<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * News: categories, pinning and covers/attachments (media library).
 * Jobs: pay, category, requirements, how to apply, school postings, and
 * applications made on the platform (job_applications).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('news_posts', function (Blueprint $table) {
            $table->string('category', 20)->default('news')->after('slug');
            $table->boolean('pinned')->default(false)->after('audience');
            $table->index(['audience', 'published_at']);
            $table->index(['state_id', 'chapter_id']);
        });

        Schema::table('job_listings', function (Blueprint $table) {
            $table->string('level', 20)->default('national')->after('school_id');
            $table->string('category', 20)->default('teaching')->after('employment_type');
            $table->unsignedSmallInteger('openings')->default(1)->after('category');
            $table->unsignedBigInteger('salary_min')->nullable()->after('openings'); // kobo a month
            $table->unsignedBigInteger('salary_max')->nullable()->after('salary_min');
            $table->text('requirements')->nullable()->after('body');
            $table->string('apply_method', 10)->default('platform')->after('requirements'); // platform | email | link
            $table->string('apply_url', 500)->nullable()->after('apply_method');
            $table->timestamp('filled_at')->nullable()->after('closes_at');
            $table->index(['published_at', 'closes_at']);
            $table->index(['state_id', 'chapter_id']);
        });

        Schema::create('job_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_listing_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('reference', 12)->unique();
            $table->string('name', 120);
            $table->string('phone', 20);
            $table->string('email')->nullable();
            $table->string('location', 120)->nullable();
            $table->string('qualification', 20)->nullable();
            $table->unsignedTinyInteger('experience_years')->nullable();
            $table->text('cover_note');
            $table->string('status', 20)->default('new');
            $table->text('notes')->nullable(); // internal, never shown to the applicant
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('viewed_at')->nullable();
            $table->timestamp('status_changed_at')->nullable();
            $table->timestamp('consented_at')->nullable();
            $table->timestamps();

            $table->unique(['job_listing_id', 'phone']);
            $table->index(['job_listing_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_applications');

        Schema::table('job_listings', function (Blueprint $table) {
            $table->dropIndex(['published_at', 'closes_at']);
            $table->dropIndex(['state_id', 'chapter_id']);
            $table->dropColumn(['level', 'category', 'openings', 'salary_min', 'salary_max', 'requirements', 'apply_method', 'apply_url', 'filled_at']);
        });

        Schema::table('news_posts', function (Blueprint $table) {
            $table->dropIndex(['audience', 'published_at']);
            $table->dropIndex(['state_id', 'chapter_id']);
            $table->dropColumn(['category', 'pinned']);
        });
    }
};
