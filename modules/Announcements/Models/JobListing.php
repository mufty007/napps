<?php

namespace Modules\Announcements\Models;

use App\Enums\ScopeLevel;
use App\Models\Chapter;
use App\Models\School;
use App\Models\Scopes\SchoolVisibilityScope;
use App\Models\State;
use App\Models\User;
use App\Support\Money;
use App\Support\Scope\ActiveContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Modules\Announcements\Support\Markdown;
use Modules\Announcements\Support\OrgAreas;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * A vacancy on the public job board. Posted by a member school (its
 * proprietor) or by an executive for their area. Applications arrive on the
 * platform (job_applications) unless the poster asked for email or a link.
 *
 * @property int|null $applications_count
 * @property int|null $new_applications_count
 */
class JobListing extends Model
{
    use LogsActivity;

    public const TYPES = ['full_time', 'part_time', 'contract', 'internship'];

    public const CATEGORIES = ['teaching', 'leadership', 'administration', 'finance', 'support', 'other'];

    public const APPLY_METHODS = ['platform', 'email', 'link'];

    protected $fillable = [
        'title', 'slug', 'school_name', 'school_id', 'level', 'state_id', 'chapter_id',
        'location', 'employment_type', 'category', 'openings', 'salary_min', 'salary_max',
        'contact_email', 'contact_phone', 'summary', 'body', 'requirements', 'apply_method', 'apply_url',
        'author_id', 'published_at', 'closes_at', 'filled_at',
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
            'closes_at' => 'datetime',
            'filled_at' => 'datetime',
            'openings' => 'integer',
            'salary_min' => 'integer',
            'salary_max' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $job) {
            if (blank($job->slug)) {
                $job->slug = Str::slug(Str::limit($job->title, 60, '')).'-'.Str::lower(Str::random(4));
            }
        });
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('jobs')
            ->logOnly(['title', 'school_name', 'level', 'state_id', 'chapter_id', 'school_id', 'employment_type', 'salary_min', 'salary_max', 'apply_method', 'published_at', 'closes_at', 'filled_at'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /** @return BelongsTo<User, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /**
     * The posting school, whoever is looking (guests, parents and executives
     * of other areas would otherwise get null through the visibility scope).
     *
     * @return BelongsTo<School, $this>
     */
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class)->withoutGlobalScope(SchoolVisibilityScope::class);
    }

    /** @return BelongsTo<State, $this> */
    public function state(): BelongsTo
    {
        return $this->belongsTo(State::class);
    }

    /** @return BelongsTo<Chapter, $this> */
    public function chapter(): BelongsTo
    {
        return $this->belongsTo(Chapter::class);
    }

    /** @return HasMany<JobApplication, $this> */
    public function applications(): HasMany
    {
        return $this->hasMany(JobApplication::class);
    }

    // ---------------------------------------------------------------- scopes

    /** @param  Builder<self>  $query */
    public function scopeOpen(Builder $query): void
    {
        $query->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->whereNull('filled_at')
            ->where(fn (Builder $q) => $q->whereNull('closes_at')->orWhere('closes_at', '>=', now()));
    }

    /** Published but no longer taking applications (filled or past the closing date). @param  Builder<self>  $query */
    public function scopeClosed(Builder $query): void
    {
        $query->whereNotNull('published_at')
            ->where(fn (Builder $q) => $q->whereNotNull('filled_at')->orWhere('closes_at', '<', now()));
    }

    /** @param  Builder<self>  $query */
    public function scopeSearch(Builder $query, ?string $term): void
    {
        $term = trim((string) $term);
        if ($term === '') {
            return;
        }

        $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term).'%';
        $query->where(fn (Builder $q) => $q->where('title', 'like', $like)
            ->orWhere('school_name', 'like', $like)
            ->orWhere('location', 'like', $like));
    }

    /** @param  Builder<self>  $query */
    public function scopeManageableBy(Builder $query, ActiveContext $context): void
    {
        match ($context->level()) {
            ScopeLevel::National => null,
            ScopeLevel::State => $query->where('state_id', $context->stateId()),
            ScopeLevel::Chapter => $query->where('chapter_id', $context->chapterId()),
            ScopeLevel::School => $query->where('school_id', $context->schoolId()),
            default => $query->whereRaw('1 = 0'),
        };
    }

    /** @param  Builder<self>  $query */
    public function scopeWithApplicationCounts(Builder $query): void
    {
        $query->withCount([
            'applications',
            'applications as new_applications_count' => fn (Builder $q) => $q->where('status', JobApplication::NEW),
        ]);
    }

    /**
     * Executives moderate listings in their area, including schools' own.
     */
    public function isManageableBy(ActiveContext $context): bool
    {
        return match ($context->level()) {
            ScopeLevel::National => true,
            ScopeLevel::State => $this->state_id !== null && $this->state_id === $context->stateId(),
            ScopeLevel::Chapter => $this->chapter_id !== null && $this->chapter_id === $context->chapterId(),
            ScopeLevel::School => $this->school_id !== null && $this->school_id === $context->schoolId(),
            default => false,
        };
    }

    /**
     * Applicants' details (CVs, phone numbers) are for the employer only: the
     * school for a school's vacancy, otherwise whoever manages the area.
     */
    public function applicationsVisibleTo(ActiveContext $context): bool
    {
        if ($this->school_id !== null) {
            return $context->level() === ScopeLevel::School && $this->school_id === $context->schoolId();
        }

        return $this->isManageableBy($context);
    }

    // ---------------------------------------------------------------- status

    public function isPublished(): bool
    {
        return $this->published_at !== null && $this->published_at->lte(now());
    }

    public function isFilled(): bool
    {
        return $this->filled_at !== null;
    }

    public function isPastDeadline(): bool
    {
        return $this->closes_at !== null && $this->closes_at->isPast();
    }

    public function isOpen(): bool
    {
        return $this->isPublished() && ! $this->isFilled() && ! $this->isPastDeadline();
    }

    public function acceptsApplicationsHere(): bool
    {
        return $this->isOpen() && $this->apply_method === 'platform';
    }

    public function isNew(): bool
    {
        return $this->published_at !== null && $this->published_at->gt(now()->subDays(3));
    }

    public function closesSoon(): bool
    {
        return $this->closes_at !== null && ! $this->closes_at->isPast() && $this->closes_at->lte(now()->addDays(7));
    }

    public function daysLeft(): ?int
    {
        return $this->closes_at && ! $this->closes_at->isPast()
            ? (int) ceil(now()->diffInHours($this->closes_at, true) / 24)
            : null;
    }

    /** @return array{0: string, 1: string} label, badge tone */
    public function status(): array
    {
        return match (true) {
            ! $this->published_at => [__('Draft'), 'neutral'],
            $this->isFilled() => [__('Filled'), 'ink'],
            $this->isPastDeadline() => [__('Closed'), 'neutral'],
            default => [__('Open'), 'success'],
        };
    }

    // --------------------------------------------------------------- display

    public function employerName(): string
    {
        return $this->school_name ?: ($this->school->name ?? $this->organiserLabel());
    }

    public function isMemberSchool(): bool
    {
        return $this->school_id !== null;
    }

    public function organiserLabel(): string
    {
        return match ($this->level) {
            'school' => $this->school->name ?? __('Member school'),
            'chapter' => $this->chapter->name ?? __('Chapter'),
            'state' => $this->state ? __(':name State', ['name' => $this->state->name]) : __('State'),
            default => __('NAPPS National'),
        };
    }

    public function areaKey(): ?string
    {
        return OrgAreas::keyFor($this->level, $this->state_id, $this->chapter_id, $this->school_id);
    }

    public function initials(): string
    {
        return collect(preg_split('/\s+/', trim($this->employerName())) ?: [])
            ->filter(fn (string $word) => ! in_array(mb_strtolower($word), ['the', 'of', 'and', '&'], true))
            ->take(2)
            ->map(fn (string $word) => mb_strtoupper(mb_substr($word, 0, 1)))
            ->implode('') ?: 'N';
    }

    /** @return array<string, string> */
    public static function typeLabels(): array
    {
        return [
            'full_time' => __('Full-time'),
            'part_time' => __('Part-time'),
            'contract' => __('Contract'),
            'internship' => __('NYSC / internship'),
        ];
    }

    public function employmentTypeLabel(): string
    {
        return self::typeLabels()[$this->employment_type] ?? __('Full-time');
    }

    /** @return array<string, string> */
    public static function categoryLabels(): array
    {
        return [
            'teaching' => __('Teaching'),
            'leadership' => __('Leadership'),
            'administration' => __('Administration'),
            'finance' => __('Finance & bursary'),
            'support' => __('Support staff'),
            'other' => __('Other'),
        ];
    }

    public function categoryLabel(): string
    {
        return self::categoryLabels()[$this->category] ?? __('Other');
    }

    public function categoryIcon(): string
    {
        return match ($this->category) {
            'leadership' => 'graduation-cap',
            'administration' => 'clipboard-list',
            'finance' => 'calculator',
            'support' => 'hand-helping',
            'other' => 'briefcase',
            default => 'book-open',
        };
    }

    /** "₦80,000 – ₦120,000", "From ₦80,000", "Up to ₦120,000" (monthly) or null. */
    public function salaryRange(): ?string
    {
        $min = $this->salary_min;
        $max = $this->salary_max;

        return match (true) {
            ! $min && ! $max => null,
            ! $max => __('From :amount', ['amount' => Money::format($min)]),
            ! $min => __('Up to :amount', ['amount' => Money::format($max)]),
            $min === $max => Money::format($min),
            default => Money::format($min).' – '.Money::format($max),
        };
    }

    /** "₦80,000 – ₦120,000 a month" (or "…/mo" when short), or null. */
    public function salaryLabel(bool $short = false): ?string
    {
        $range = $this->salaryRange();

        if ($range === null) {
            return null;
        }

        return $short ? $range.__('/mo') : __(':range a month', ['range' => $range]);
    }

    public function bodyHtml(): HtmlString
    {
        return Markdown::render($this->body);
    }

    /** @return list<string> */
    public function requirementList(): array
    {
        return collect(preg_split('/\r\n|\r|\n/', (string) $this->requirements) ?: [])
            ->map(fn (string $line) => trim(ltrim(trim($line), '-*•')))
            ->filter()
            ->values()
            ->all();
    }

    public function summaryText(int $limit = 160): string
    {
        return $this->summary ?: Markdown::plain($this->body, $limit);
    }
}
