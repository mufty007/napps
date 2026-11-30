<?php

namespace Modules\Complaints\Models;

use App\Enums\Role;
use App\Models\School;
use App\Models\User;
use App\Support\Scope\ActiveContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Modules\Complaints\Enums\ComplaintCategory;
use Modules\Complaints\Enums\ComplaintLevel;
use Modules\Complaints\Enums\ComplaintStatus;

/**
 * A complaint or request for help from a member school. It carries school_id
 * but is not school-scoped by a global scope: an assigned panel lawyer must
 * reach it too, so visibility is decided in scopeVisibleTo().
 *
 * @property ComplaintCategory $category
 * @property ComplaintLevel $level
 * @property ComplaintStatus $status
 * @property ?Carbon $first_response_at
 * @property ?Carbon $escalated_at
 * @property ?Carbon $resolved_at
 * @property ?Carbon $last_activity_at
 */
class Complaint extends Model
{
    /** Hours a new complaint may wait for a first answer before it shows as overdue. */
    public const RESPONSE_HOURS = 72;

    /** Days after resolution in which the school may reopen it. */
    public const REOPEN_DAYS = 14;

    protected $fillable = [
        'reference', 'school_id', 'opened_by', 'category', 'subject', 'description', 'desired_outcome',
        'urgent', 'level', 'status', 'handler_id', 'lawyer_id', 'first_response_at', 'escalated_at',
        'resolved_at', 'resolution', 'satisfied', 'last_activity_at',
    ];

    protected function casts(): array
    {
        return [
            'category' => ComplaintCategory::class,
            'level' => ComplaintLevel::class,
            'status' => ComplaintStatus::class,
            'urgent' => 'boolean',
            'satisfied' => 'boolean',
            'first_response_at' => 'datetime',
            'escalated_at' => 'datetime',
            'resolved_at' => 'datetime',
            'last_activity_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'reference';
    }

    /** @return BelongsTo<School, $this> */
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class)->withoutGlobalScopes();
    }

    /** @return BelongsTo<User, $this> */
    public function opener(): BelongsTo
    {
        return $this->belongsTo(User::class, 'opened_by');
    }

    /** @return BelongsTo<User, $this> */
    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handler_id');
    }

    /** @return BelongsTo<User, $this> */
    public function lawyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'lawyer_id');
    }

    /** @return HasMany<ComplaintUpdate, $this> */
    public function updates(): HasMany
    {
        return $this->hasMany(ComplaintUpdate::class)->oldest('id');
    }

    /** @param  Builder<self>  $query */
    public function scopeOpen(Builder $query): void
    {
        $query->whereIn('status', ComplaintStatus::openValues());
    }

    /** @param  Builder<self>  $query */
    public function scopeClosed(Builder $query): void
    {
        $query->whereIn('status', ComplaintStatus::closedValues());
    }

    /**
     * Reference, subject or school name.
     *
     * @param  Builder<self>  $query
     */
    public function scopeSearch(Builder $query, string $term): void
    {
        $term = trim($term);

        if ($term === '') {
            return;
        }

        $like = '%'.addcslashes($term, '%_\\').'%';

        $query->where(fn (Builder $q) => $q
            ->where('reference', 'like', $like)
            ->orWhere('subject', 'like', $like)
            ->orWhereHas('school', fn ($s) => $s->where('name', 'like', $like)));
    }

    /**
     * What the active role may see: the secretariat and national executives see
     * everything, panel lawyers the complaints passed to them, executives the
     * complaints of schools inside their State or Chapter, school leaders their
     * own school's, and staff only the ones they filed.
     *
     * @param  Builder<self>  $query
     */
    public function scopeVisibleTo(Builder $query, ActiveContext $context): void
    {
        if ($context->isSystem() || $context->is(Role::Secretariat, Role::NationalExecutive)) {
            return;
        }

        if ($context->is(Role::LegalPanel)) {
            $query->where('level', ComplaintLevel::Legal->value)->where('lawyer_id', $context->user()?->getKey() ?? 0);

            return;
        }

        if ($context->is(Role::Staff)) {
            $query->where('opened_by', $context->user()?->getKey() ?? 0);
        }

        if (! $context->is(Role::StateExecutive, Role::ChapterExecutive, Role::Proprietor, Role::Bursar, Role::Staff)) {
            $query->whereRaw('1 = 0');

            return;
        }

        $context->constrainBySchoolColumn($query);
    }

    public function isOpen(): bool
    {
        return $this->status->isOpen();
    }

    /** A new complaint nobody has answered within RESPONSE_HOURS. */
    public function isOverdue(): bool
    {
        return $this->status === ComplaintStatus::Open
            && $this->first_response_at === null
            && $this->created_at?->lt(now()->subHours(self::RESPONSE_HOURS));
    }

    public function canBeReopened(): bool
    {
        return $this->status === ComplaintStatus::Resolved
            && $this->resolved_at?->gt(now()->subDays(self::REOPEN_DAYS));
    }
}
