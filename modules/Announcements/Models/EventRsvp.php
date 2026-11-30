<?php

namespace Modules\Announcements\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventRsvp extends Model
{
    public const GOING = 'going';

    public const MAYBE = 'maybe';

    public const DECLINED = 'declined';

    /** Asked to go when the event was full; promoted in order when a place frees up. */
    public const WAITLIST = 'waitlist';

    /** What a member can choose. Waitlist is given, never chosen. */
    public const STATUSES = [self::GOING, self::MAYBE, self::DECLINED];

    protected $fillable = ['event_id', 'user_id', 'status'];

    /** @return array<string, string> */
    public static function statusLabels(): array
    {
        return [
            self::GOING => __('Going'),
            self::MAYBE => __('Maybe'),
            self::DECLINED => __("Can't go"),
        ];
    }

    public function statusLabel(): string
    {
        return $this->status === self::WAITLIST ? __('Waitlist') : (self::statusLabels()[$this->status] ?? $this->status);
    }

    public function statusTone(): string
    {
        return match ($this->status) {
            self::GOING => 'success',
            self::MAYBE => 'warning',
            self::WAITLIST => 'info',
            default => 'neutral',
        };
    }

    /** @return BelongsTo<Event, $this> */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
