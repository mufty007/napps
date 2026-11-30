<?php

namespace Modules\Complaints\Enums;

/**
 * Entries on a complaint's thread. Replies and notes are written by people;
 * the rest are recorded by ComplaintService when something changes.
 */
enum UpdateType: string
{
    case Opened = 'opened';
    case Reply = 'reply';
    case Note = 'note';
    case Status = 'status';
    case Escalated = 'escalated';
    case Assigned = 'assigned';
    case Resolved = 'resolved';
    case Reopened = 'reopened';
    case Withdrawn = 'withdrawn';
    case Feedback = 'feedback';

    /** Written by a person, shown as a message bubble rather than a one-line event. */
    public function isMessage(): bool
    {
        return in_array($this, [self::Opened, self::Reply, self::Note, self::Resolved], true);
    }

    public function icon(): string
    {
        return match ($this) {
            self::Opened => 'flag',
            self::Reply => 'message-circle',
            self::Note => 'notebook-pen',
            self::Status => 'refresh-cw',
            self::Escalated => 'arrow-up-right',
            self::Assigned => 'user-check',
            self::Resolved => 'circle-check',
            self::Reopened => 'rotate-ccw',
            self::Withdrawn => 'circle-x',
            self::Feedback => 'star',
        };
    }
}
