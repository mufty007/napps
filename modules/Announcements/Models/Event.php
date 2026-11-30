<?php

namespace Modules\Announcements\Models;

use App\Enums\ScopeLevel;
use App\Models\Chapter;
use App\Models\State;
use App\Models\User;
use App\Support\Scope\ActiveContext;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * A meeting, webinar, training or AGM run by the national body, a state or a
 * chapter. The organiser's place in the org chain (level + state_id +
 * chapter_id) decides which executives may manage it.
 *
 * @property int|null $going_count
 * @property int|null $checkins_count
 */
class Event extends Model implements HasMedia
{
    use InteractsWithMedia;
    use LogsActivity;

    public const KINDS = ['event', 'webinar', 'meeting', 'agm', 'training'];

    public const AUDIENCES = ['public', 'members'];

    public const COVER_MAX_KB = 4096;

    protected $fillable = [
        'title', 'slug', 'kind', 'summary', 'body', 'venue', 'online_url', 'capacity',
        'starts_at', 'ends_at', 'rsvp_closes_at', 'audience', 'level', 'state_id', 'chapter_id',
        'author_id', 'published_at', 'cancelled_at', 'cancellation_reason', 'agenda', 'minutes',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'rsvp_closes_at' => 'datetime',
            'published_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'capacity' => 'integer',
            'agenda' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $event) {
            if (blank($event->slug)) {
                $event->slug = Str::slug(Str::limit($event->title, 60, '')).'-'.Str::lower(Str::random(4));
            }
        });
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('events')
            ->logOnly(['title', 'kind', 'starts_at', 'ends_at', 'venue', 'capacity', 'audience', 'level', 'state_id', 'chapter_id', 'published_at', 'cancelled_at'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('cover')
            ->singleFile()
            ->useDisk(config('napps.events.media_disk', 'local'))
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);
    }

    /** A light 16:9 card image for slow connections; the original is kept. */
    public function registerMediaConversions(?Media $media = null): void
    {
        if (! self::canMakePreviews()) {
            return;
        }

        $this->addMediaConversion('card')
            ->performOnCollections('cover')
            ->nonQueued()
            ->fit(Fit::Crop, 960, 540)
            ->format('jpg')
            ->quality(76);
    }

    public static function canMakePreviews(): bool
    {
        if (config('media-library.image_driver') === 'imagick') {
            return extension_loaded('imagick');
        }

        return function_exists('imagejpeg') && function_exists('imagecreatefromjpeg')
            && function_exists('imagecreatefrompng') && function_exists('imagecreatefromwebp');
    }

    /** @return BelongsTo<User, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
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

    /** @return HasMany<EventRsvp, $this> */
    public function rsvps(): HasMany
    {
        return $this->hasMany(EventRsvp::class);
    }

    /** @return HasMany<EventCheckin, $this> */
    public function checkins(): HasMany
    {
        return $this->hasMany(EventCheckin::class);
    }

    /**
     * Check-in helpers (ushers) for this event who are not executives.
     *
     * @return BelongsToMany<User, $this>
     */
    public function staff(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'event_staff')->withPivot('added_by')->withTimestamps();
    }

    // ---------------------------------------------------------------- scopes

    /** @param  Builder<self>  $query */
    public function scopePublished(Builder $query): void
    {
        $query->whereNotNull('published_at')->where('published_at', '<=', now());
    }

    /** Not yet over (events with no end time run for four hours). @param  Builder<self>  $query */
    public function scopeUpcoming(Builder $query): void
    {
        $query->where(fn (Builder $q) => $q
            ->where('ends_at', '>=', now())
            ->orWhere(fn (Builder $q) => $q->whereNull('ends_at')->where('starts_at', '>=', now()->subHours(4))));
    }

    /** @param  Builder<self>  $query */
    public function scopePast(Builder $query): void
    {
        $query->where(fn (Builder $q) => $q
            ->where('ends_at', '<', now())
            ->orWhere(fn (Builder $q) => $q->whereNull('ends_at')->where('starts_at', '<', now()->subHours(4))));
    }

    /** @param  Builder<self>  $query */
    public function scopeSearch(Builder $query, ?string $term): void
    {
        $term = trim((string) $term);
        if ($term === '') {
            return;
        }

        $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $term).'%';
        $query->where(fn (Builder $q) => $q->where('title', 'like', $like)->orWhere('venue', 'like', $like)->orWhere('summary', 'like', $like));
    }

    /** Events in a state: the state's own events and its chapters'. @param  Builder<self>  $query */
    public function scopeInState(Builder $query, ?int $stateId): void
    {
        if ($stateId) {
            $query->where('state_id', $stateId);
        }
    }

    /** "going" RSVPs as going_count. @param  Builder<self>  $query */
    public function scopeWithGoingCount(Builder $query): void
    {
        $query->withCount(['rsvps as going_count' => fn (Builder $q) => $q->where('status', EventRsvp::GOING)]);
    }

    /**
     * Events the active executive role runs: national sees all, a state its
     * own and its chapters', a chapter its own.
     *
     * @param  Builder<self>  $query
     */
    public function scopeManageableBy(Builder $query, ActiveContext $context): void
    {
        match ($context->level()) {
            ScopeLevel::National => null,
            ScopeLevel::State => $query->where('state_id', $context->stateId()),
            ScopeLevel::Chapter => $query->where('chapter_id', $context->chapterId()),
            default => $query->whereRaw('1 = 0'),
        };
    }

    public function isManageableBy(ActiveContext $context): bool
    {
        return match ($context->level()) {
            ScopeLevel::National => true,
            ScopeLevel::State => $this->state_id !== null && $this->state_id === $context->stateId(),
            ScopeLevel::Chapter => $this->chapter_id !== null && $this->chapter_id === $context->chapterId(),
            default => false,
        };
    }

    // --------------------------------------------------------------- display

    /** @return array<string, string> */
    public static function kindLabels(): array
    {
        return [
            'event' => __('Event'),
            'meeting' => __('Meeting'),
            'webinar' => __('Webinar'),
            'training' => __('Training'),
            'agm' => __('AGM'),
        ];
    }

    public function kindLabel(): string
    {
        return self::kindLabels()[$this->kind] ?? __('Event');
    }

    /** Icon for the kind (Lucide). */
    public function kindIcon(): string
    {
        return match ($this->kind) {
            'webinar' => 'video',
            'meeting' => 'users-round',
            'training' => 'graduation-cap',
            'agm' => 'landmark',
            default => 'calendar-days',
        };
    }

    /** Card artwork tone when there is no cover photo. */
    public function kindTone(): string
    {
        return match ($this->kind) {
            'webinar' => 'sky',
            'meeting' => 'ink',
            'training' => 'gold',
            'agm' => 'forest',
            default => 'brand',
        };
    }

    /** "Kano Chapter", "Kano State", "NAPPS National". */
    public function organiserLabel(): string
    {
        if ($this->chapter_id && $this->chapter) {
            return $this->chapter->name;
        }

        if ($this->state_id && $this->state) {
            return __(':name State', ['name' => $this->state->name]);
        }

        return __('NAPPS National');
    }

    /** "state:3" style key used by the organiser select. */
    public function areaKey(): ?string
    {
        return match (true) {
            $this->chapter_id !== null => 'chapter:'.$this->chapter_id,
            $this->state_id !== null => 'state:'.$this->state_id,
            $this->exists => 'national',
            default => null,
        };
    }

    public function isOnline(): bool
    {
        return filled($this->online_url);
    }

    public function isHybrid(): bool
    {
        return $this->isOnline() && filled($this->venue);
    }

    public function isMembersOnly(): bool
    {
        return $this->audience === 'members';
    }

    public function isPublished(): bool
    {
        return $this->published_at !== null && $this->published_at->lte(now());
    }

    public function isCancelled(): bool
    {
        return $this->cancelled_at !== null;
    }

    public function localStart(): CarbonInterface
    {
        return $this->starts_at->copy()->timezone(config('app.timezone'));
    }

    public function localEnd(): CarbonInterface
    {
        return $this->endsAtOrDefault()->copy()->timezone(config('app.timezone'));
    }

    /** "Sat 6 Dec · 10:00am – 1:00pm" or across days "6 Dec 10:00am – 7 Dec 2:00pm". */
    public function whenLabel(): string
    {
        $start = $this->localStart();

        if ($this->ends_at === null) {
            return $start->format('D j M · g:ia');
        }

        $end = $this->localEnd();

        return $start->isSameDay($end)
            ? $start->format('D j M · g:ia').' – '.$end->format('g:ia')
            : $start->format('j M g:ia').' – '.$end->format('j M g:ia');
    }

    /** When the event is over (events with no end time run for four hours). */
    public function endsAtOrDefault(): CarbonInterface
    {
        return $this->ends_at ?? $this->starts_at->copy()->addHours(4);
    }

    public function hasEnded(): bool
    {
        return $this->endsAtOrDefault()->isPast();
    }

    public function hasStarted(): bool
    {
        return $this->starts_at->isPast();
    }

    public function isLive(): bool
    {
        return ! $this->isCancelled() && $this->hasStarted() && ! $this->hasEnded();
    }

    /** RSVPs close at the deadline if set, otherwise when the event ends. */
    public function rsvpClosesAt(): CarbonInterface
    {
        return $this->rsvp_closes_at ?? $this->endsAtOrDefault();
    }

    public function rsvpIsOpen(): bool
    {
        return $this->isPublished() && ! $this->isCancelled() && $this->rsvpClosesAt()->isFuture();
    }

    public function hasCapacity(): bool
    {
        return $this->capacity !== null && $this->capacity > 0;
    }

    public function spotsLeft(int $going): ?int
    {
        return $this->hasCapacity() ? max(0, $this->capacity - $going) : null;
    }

    /**
     * Where the event sits for organisers: draft, cancelled, live, ended or scheduled.
     *
     * @return array{0: string, 1: string} [label, badge tone]
     */
    public function status(): array
    {
        return match (true) {
            $this->isCancelled() => [__('Cancelled'), 'danger'],
            ! $this->isPublished() => [__('Draft'), 'neutral'],
            $this->isLive() => [__('Live now'), 'success'],
            $this->hasEnded() => [__('Ended'), 'neutral'],
            default => [__('Scheduled'), 'info'],
        };
    }

    /** Check-in opens three hours before the start. */
    public function checkInOpensAt(): CarbonInterface
    {
        return $this->starts_at->copy()->subHours(3);
    }

    /** ...and closes three hours after the end. */
    public function checkInClosesAt(): CarbonInterface
    {
        return $this->endsAtOrDefault()->copy()->addHours(3);
    }

    public function checkInIsOpen(): bool
    {
        return ! $this->isCancelled() && now()->between($this->checkInOpensAt(), $this->checkInClosesAt());
    }

    public function hasCover(): bool
    {
        return $this->relationLoaded('media')
            ? $this->media->contains('collection_name', 'cover')
            : $this->getFirstMedia('cover') !== null;
    }

    public function coverUrl(): ?string
    {
        if (! $this->hasCover()) {
            return null;
        }

        $media = $this->getFirstMedia('cover');

        return route('events.cover', ['event' => $this, 'v' => $media?->updated_at?->timestamp]);
    }

    /**
     * Agenda rows as stored: list of ["time" => "09:00", "title" => "Opening"].
     *
     * @return list<array{time: string, title: string}>
     */
    public function agendaItems(): array
    {
        return collect((array) $this->agenda)
            ->filter(fn ($row) => is_array($row) && filled($row['title'] ?? null))
            ->map(fn (array $row) => ['time' => (string) ($row['time'] ?? ''), 'title' => (string) $row['title']])
            ->values()
            ->all();
    }

    /** The agenda as the one-line-per-item text the form edits ("09:00 | Opening prayer"). */
    public function agendaText(): string
    {
        return collect($this->agendaItems())
            ->map(fn (array $item) => $item['time'] !== '' ? $item['time'].' | '.$item['title'] : $item['title'])
            ->implode("\n");
    }

    /**
     * Parse the agenda textarea: one item per line, optional "time | title".
     *
     * @return list<array{time: string, title: string}>|null
     */
    public static function parseAgenda(?string $text): ?array
    {
        $items = collect(preg_split('/\R/', (string) $text) ?: [])
            ->map(fn (string $line) => trim($line))
            ->filter()
            ->take(40)
            ->map(function (string $line) {
                if (str_contains($line, '|')) {
                    [$time, $title] = array_map('trim', explode('|', $line, 2));

                    return ['time' => mb_substr($time, 0, 20), 'title' => mb_substr($title, 0, 200)];
                }

                return ['time' => '', 'title' => mb_substr($line, 0, 200)];
            })
            ->filter(fn (array $item) => $item['title'] !== '')
            ->values()
            ->all();

        return $items === [] ? null : $items;
    }

    /** An iCalendar file so members can add the event to their phone calendar. */
    public function toIcs(string $url): string
    {
        $escape = fn (?string $text) => str_replace(['\\', ';', ',', "\r\n", "\n"], ['\\\\', '\;', '\,', '\n', '\n'], (string) $text);
        $stamp = fn (CarbonInterface $at) => $at->copy()->utc()->format('Ymd\THis\Z');
        $location = $this->venue ?: ($this->isOnline() ? $this->online_url : '');

        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//NAPPS//Events//EN',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'BEGIN:VEVENT',
            'UID:event-'.$this->id.'@'.parse_url((string) config('app.url'), PHP_URL_HOST),
            'DTSTAMP:'.$stamp(now()),
            'DTSTART:'.$stamp($this->starts_at),
            'DTEND:'.$stamp($this->endsAtOrDefault()),
            'SUMMARY:'.$escape(($this->isCancelled() ? __('Cancelled').': ' : '').$this->title),
            'DESCRIPTION:'.$escape(trim(($this->summary ? $this->summary."\n\n" : '').$url)),
            'LOCATION:'.$escape($location),
            'URL:'.$url,
            'STATUS:'.($this->isCancelled() ? 'CANCELLED' : 'CONFIRMED'),
            'END:VEVENT',
            'END:VCALENDAR',
        ];

        // RFC 5545: fold long lines at 75 octets.
        return collect($lines)
            ->map(fn (string $line) => rtrim(chunk_split($line, 74, "\r\n "), "\r\n "))
            ->implode("\r\n")."\r\n";
    }
}
