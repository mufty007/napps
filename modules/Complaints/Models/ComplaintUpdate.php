<?php

namespace Modules\Complaints\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Complaints\Enums\UpdateType;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/**
 * One entry on a complaint's thread: a reply, an internal note, or a change
 * (escalation, status, assignment). Replies can carry files.
 *
 * @property UpdateType $type
 * @property array<string, mixed>|null $meta
 */
class ComplaintUpdate extends Model implements HasMedia
{
    use InteractsWithMedia;

    public const FILE_MAX_KB = 10240;

    public const FILE_MIMES = ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'doc', 'docx'];

    protected $fillable = ['complaint_id', 'user_id', 'type', 'body', 'internal', 'meta'];

    protected function casts(): array
    {
        return [
            'type' => UpdateType::class,
            'internal' => 'boolean',
            'meta' => 'array',
        ];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('files')
            ->useDisk(config('napps.complaints.files_disk', config('napps.membership.documents_disk', 'local')))
            ->acceptsMimeTypes([
                'application/pdf', 'image/jpeg', 'image/png', 'image/webp',
                'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            ]);
    }

    /** @return BelongsTo<Complaint, $this> */
    public function complaint(): BelongsTo
    {
        return $this->belongsTo(Complaint::class);
    }

    /** @return BelongsTo<User, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
