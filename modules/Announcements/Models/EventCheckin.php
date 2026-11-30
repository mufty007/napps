<?php

namespace Modules\Announcements\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventCheckin extends Model
{
    /** The attendee scanned the venue QR at the door. */
    public const VENUE = 'venue';

    /** Staff scanned the attendee's personal pass. */
    public const PASS = 'pass';

    /** Staff ticked them off the list. */
    public const MANUAL = 'manual';

    /** Turned up without an RSVP; found by phone number at the desk. */
    public const WALK_IN = 'walk_in';

    protected $fillable = ['event_id', 'user_id', 'checked_in_by', 'method', 'checked_in_at'];

    protected function casts(): array
    {
        return ['checked_in_at' => 'datetime'];
    }

    public function methodLabel(): string
    {
        return match ($this->method) {
            self::VENUE => __('Venue QR'),
            self::PASS => __('Pass scanned'),
            self::WALK_IN => __('Walk-in'),
            default => __('By hand'),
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

    /** @return BelongsTo<User, $this> */
    public function checkedInBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_in_by');
    }
}
