<?php

namespace Modules\Announcements\Models;

use App\Enums\ScopeLevel;
use App\Models\Chapter;
use App\Models\State;
use App\Models\User;
use App\Support\Scope\ActiveContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Modules\Announcements\Support\Markdown;
use Modules\Announcements\Support\OrgAreas;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * News, circulars and notices from the national body, a state or a chapter.
 * Public posts are on the News page for everyone; members-only posts show
 * to signed-in members. A future published_at means "scheduled".
 */
class NewsPost extends Model implements HasMedia
{
    use InteractsWithMedia;
    use LogsActivity;

    public const CATEGORIES = ['news', 'circular', 'notice', 'press', 'spotlight'];

    public const AUDIENCES = ['public', 'members'];

    public const COVER_MAX_KB = 4096;

    public const FILE_MAX_KB = 10240;

    public const MAX_FILES = 5;

    /** What can be attached to a post (circular PDFs, forms, spreadsheets, images). */
    public const FILE_MIMES = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'jpg', 'jpeg', 'png'];

    protected $fillable = [
        'title', 'slug', 'category', 'excerpt', 'body', 'audience', 'pinned', 'level',
        'state_id', 'chapter_id', 'author_id', 'published_at',
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
            'pinned' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $post) {
            if (blank($post->slug)) {
                $post->slug = Str::slug(Str::limit($post->title, 60, '')).'-'.Str::lower(Str::random(4));
            }
        });
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('news')
            ->logOnly(['title', 'category', 'audience', 'pinned', 'level', 'state_id', 'chapter_id', 'published_at'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    public function registerMediaCollections(): void
    {
        $disk = config('napps.news.media_disk', 'local');

        $this->addMediaCollection('cover')
            ->singleFile()
            ->useDisk($disk)
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);

        $this->addMediaCollection('files')->useDisk($disk);
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        if (! Event::canMakePreviews()) {
            return;
        }

        $this->addMediaConversion('card')
            ->performOnCollections('cover')
            ->nonQueued()
            ->fit(Fit::Crop, 960, 540)
            ->format('jpg')
            ->quality(76);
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

    // ---------------------------------------------------------------- scopes

    /** @param  Builder<self>  $query */
    public function scopePublished(Builder $query): void
    {
        $query->whereNotNull('published_at')->where('published_at', '<=', now());
    }

    /** @param  Builder<self>  $query */
    public function scopeScheduled(Builder $query): void
    {
        $query->where('published_at', '>', now());
    }

    /** @param  Builder<self>  $query */
    public function scopeDrafts(Builder $query): void
    {
        $query->whereNull('published_at');
    }

    /**
     * Public posts, plus members-only ones when the reader is a member.
     *
     * @param  Builder<self>  $query
     */
    public function scopeVisibleTo(Builder $query, bool $member): void
    {
        $query->whereIn('audience', $member ? self::AUDIENCES : ['public']);
    }

    /** @param  Builder<self>  $query */
    public function scopeSearch(Builder $query, ?string $term): void
    {
        $term = trim((string) $term);
        if ($term === '') {
            return;
        }

        $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term).'%';
        $query->where(fn (Builder $q) => $q->where('title', 'like', $like)->orWhere('excerpt', 'like', $like));
    }

    /** @param  Builder<self>  $query */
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

    // ---------------------------------------------------------------- status

    public function isPublished(): bool
    {
        return $this->published_at !== null && $this->published_at->lte(now());
    }

    public function isScheduled(): bool
    {
        return $this->published_at !== null && $this->published_at->isFuture();
    }

    public function isMembersOnly(): bool
    {
        return $this->audience === 'members';
    }

    /** @return array{0: string, 1: string} label, badge tone */
    public function status(): array
    {
        return match (true) {
            $this->isPublished() => [__('Published'), 'success'],
            $this->isScheduled() => [__('Scheduled'), 'info'],
            default => [__('Draft'), 'neutral'],
        };
    }

    // --------------------------------------------------------------- display

    /** @return array<string, string> */
    public static function categoryLabels(): array
    {
        return [
            'news' => __('News'),
            'circular' => __('Circular'),
            'notice' => __('Notice'),
            'press' => __('Press release'),
            'spotlight' => __('Spotlight'),
        ];
    }

    public function categoryLabel(): string
    {
        return self::categoryLabels()[$this->category] ?? __('News');
    }

    public function categoryIcon(): string
    {
        return match ($this->category) {
            'circular' => 'scroll-text',
            'notice' => 'megaphone',
            'press' => 'mic',
            'spotlight' => 'sparkles',
            default => 'newspaper',
        };
    }

    /** Category colour for covers without an image: [from, to] Tailwind classes. */
    public function categoryTone(): string
    {
        return match ($this->category) {
            'circular' => 'from-sky to-ink-700',
            'notice' => 'from-accent-500 to-accent-600',
            'press' => 'from-ink-700 to-ink',
            'spotlight' => 'from-brand-500 to-forest',
            // Plain news varies a little, so a page of cards without photos does not look copy-pasted.
            default => ['from-brand-600 to-forest-700', 'from-naija to-forest', 'from-forest-700 to-ink-700'][$this->getKey() % 3],
        };
    }

    public function organiserLabel(): string
    {
        return match ($this->level) {
            'chapter' => $this->chapter->name ?? __('Chapter'),
            'state' => $this->state ? __(':name State', ['name' => $this->state->name]) : __('State'),
            default => __('NAPPS National'),
        };
    }

    public function areaKey(): ?string
    {
        return OrgAreas::keyFor($this->level, $this->state_id, $this->chapter_id);
    }

    public function summary(int $limit = 160): string
    {
        return $this->excerpt ?: Markdown::plain($this->body, $limit);
    }

    public function bodyHtml(): HtmlString
    {
        return Markdown::render($this->body);
    }

    public function readingMinutes(): int
    {
        return Markdown::readingMinutes($this->body);
    }

    public function hasCover(): bool
    {
        return $this->relationLoaded('media')
            ? $this->media->contains('collection_name', 'cover')
            : $this->getFirstMedia('cover') !== null;
    }

    public function coverUrl(bool $full = false): ?string
    {
        if (! $this->hasCover()) {
            return null;
        }

        $media = $this->getFirstMedia('cover');

        return route('news.cover', array_filter(['news' => $this, 'v' => $media?->updated_at?->timestamp, 'full' => $full ? 1 : null]));
    }

    public static function fileIcon(Media $file): string
    {
        return match (true) {
            str_contains($file->mime_type, 'pdf') => 'file-text',
            str_contains($file->mime_type, 'sheet') || str_contains($file->mime_type, 'excel') => 'file-spreadsheet',
            str_starts_with($file->mime_type, 'image/') => 'file-image',
            default => 'file',
        };
    }
}
