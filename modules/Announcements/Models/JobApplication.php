<?php

namespace Modules\Announcements\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/**
 * Someone applying for a job listing through the platform. Applicants are
 * usually not members, so they get a reference and a private (signed)
 * status link instead of an account. The CV sits on a private disk and only
 * the employer can download it. Kept for a year after the role closes.
 */
class JobApplication extends Model implements HasMedia
{
    use InteractsWithMedia;
    use LogsActivity;
    use Prunable;

    public const NEW = 'new';

    public const SHORTLISTED = 'shortlisted';

    public const INTERVIEW = 'interview';

    public const OFFERED = 'offered';

    public const HIRED = 'hired';

    public const REJECTED = 'rejected';

    public const WITHDRAWN = 'withdrawn';

    /** The pipeline, in order. */
    public const STATUSES = [self::NEW, self::SHORTLISTED, self::INTERVIEW, self::OFFERED, self::HIRED, self::REJECTED, self::WITHDRAWN];

    /** Still in the running. */
    public const ACTIVE = [self::NEW, self::SHORTLISTED, self::INTERVIEW, self::OFFERED];

    /** Statuses the applicant can be told about. */
    public const NOTIFIABLE = [self::SHORTLISTED, self::INTERVIEW, self::OFFERED, self::HIRED, self::REJECTED];

    public const QUALIFICATIONS = ['ssce', 'nce', 'ond', 'hnd', 'bachelors', 'pgde', 'masters', 'phd', 'other'];

    public const CV_MAX_KB = 5120;

    protected $fillable = [
        'job_listing_id', 'user_id', 'reference', 'name', 'phone', 'email', 'location',
        'qualification', 'experience_years', 'cover_note', 'status', 'notes', 'reviewed_by',
        'viewed_at', 'status_changed_at', 'consented_at',
    ];

    protected function casts(): array
    {
        return [
            'experience_years' => 'integer',
            'viewed_at' => 'datetime',
            'status_changed_at' => 'datetime',
            'consented_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $application) {
            $application->reference ??= self::newReference();
            $application->status ??= self::NEW;
        });
    }

    /** "JB-7K2Q9X": short enough to read out on the phone, no 0/O or 1/I. */
    public static function newReference(): string
    {
        do {
            $code = 'JB-'.collect(range(1, 6))->map(fn () => '23456789ABCDEFGHJKLMNPQRSTUVWXYZ'[random_int(0, 31)])->implode('');
        } while (self::query()->where('reference', $code)->exists());

        return $code;
    }

    public function getActivitylogOptions(): LogOptions
    {
        // Status moves only: notes and the cover letter stay out of the audit trail.
        return LogOptions::defaults()
            ->useLogName('jobs')
            ->logOnly(['status'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('cv')
            ->singleFile()
            ->useDisk(config('napps.jobs.cv_disk', 'local'));
    }

    /** Applications for roles that closed more than a year ago (NDPA: keep no longer than needed). */
    public function prunable(): Builder
    {
        return static::query()->whereHas('job', fn (Builder $q) => $q->where(fn (Builder $q) => $q
            ->where('filled_at', '<', now()->subYear())
            ->orWhere(fn (Builder $q) => $q->whereNull('filled_at')->where('closes_at', '<', now()->subYear()))));
    }

    /** @return BelongsTo<JobListing, $this> */
    public function job(): BelongsTo
    {
        return $this->belongsTo(JobListing::class, 'job_listing_id');
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<User, $this> */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /** @param  Builder<self>  $query */
    public function scopeSearch(Builder $query, ?string $term): void
    {
        $term = trim((string) $term);
        if ($term === '') {
            return;
        }

        $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term).'%';
        $digits = preg_replace('/\D+/', '', $term);
        $query->where(function (Builder $q) use ($like, $digits, $term) {
            $q->where('name', 'like', $like)
                ->orWhere('email', 'like', $like)
                ->orWhere('reference', strtoupper($term));
            if ($digits !== null && strlen($digits) >= 4) {
                $q->orWhere('phone', 'like', '%'.ltrim($digits, '0').'%');
            }
        });
    }

    // --------------------------------------------------------------- display

    /** @return array<string, string> */
    public static function statusLabels(): array
    {
        return [
            self::NEW => __('New'),
            self::SHORTLISTED => __('Shortlisted'),
            self::INTERVIEW => __('Interview'),
            self::OFFERED => __('Offer made'),
            self::HIRED => __('Hired'),
            self::REJECTED => __('Not selected'),
            self::WITHDRAWN => __('Withdrawn'),
        ];
    }

    public function statusLabel(): string
    {
        return self::statusLabels()[$this->status] ?? __('New');
    }

    public static function toneFor(string $status): string
    {
        return match ($status) {
            self::SHORTLISTED => 'info',
            self::INTERVIEW => 'brand',
            self::OFFERED => 'warning',
            self::HIRED => 'success',
            self::REJECTED, self::WITHDRAWN => 'neutral',
            default => 'ink',
        };
    }

    public function statusTone(): string
    {
        return self::toneFor($this->status);
    }

    /** @return array<string, string> */
    public static function qualificationLabels(): array
    {
        return [
            'ssce' => __('SSCE / WAEC'),
            'nce' => __('NCE'),
            'ond' => __('OND'),
            'hnd' => __('HND'),
            'bachelors' => __('Bachelor’s degree'),
            'pgde' => __('PGDE'),
            'masters' => __('Master’s degree'),
            'phd' => __('PhD'),
            'other' => __('Other'),
        ];
    }

    public function qualificationLabel(): ?string
    {
        return $this->qualification ? (self::qualificationLabels()[$this->qualification] ?? null) : null;
    }

    public function experienceLabel(): ?string
    {
        if ($this->experience_years === null) {
            return null;
        }

        return $this->experience_years === 0
            ? __('New to teaching')
            : trans_choice(':count year’s experience|:count years’ experience', $this->experience_years);
    }

    public function initials(): string
    {
        return collect(preg_split('/\s+/', trim($this->name)) ?: [])
            ->filter()
            ->take(2)
            ->map(fn (string $part) => mb_strtoupper(mb_substr($part, 0, 1)))
            ->implode('');
    }

    public function isActive(): bool
    {
        return in_array($this->status, self::ACTIVE, true);
    }

    public function hasCv(): bool
    {
        return $this->relationLoaded('media')
            ? $this->media->contains('collection_name', 'cv')
            : $this->getFirstMedia('cv') !== null;
    }

    /** The applicant's private page: status, and a way to withdraw. */
    public function statusUrl(): string
    {
        return URL::signedRoute('jobs.application', ['application' => $this->reference]);
    }

    public function withdrawUrl(): string
    {
        return URL::signedRoute('jobs.application.withdraw', ['application' => $this->reference]);
    }

    /** What the applicant sees for each step on their status page. */
    public function applicantMessage(): string
    {
        return match ($this->status) {
            self::SHORTLISTED => __('Good news: you are on the shortlist. The employer may call you soon.'),
            self::INTERVIEW => __('You have been invited to an interview. Check your SMS or email for the details.'),
            self::OFFERED => __('The employer would like to offer you the role. They will contact you.'),
            self::HIRED => __('Congratulations, you got the job.'),
            self::REJECTED => __('The employer has decided not to go ahead with your application this time.'),
            self::WITHDRAWN => __('You withdrew this application.'),
            default => __('Your application has been sent. The employer will review it.'),
        };
    }

    public function safeFileName(): string
    {
        return Str::slug($this->name).'-cv';
    }
}
