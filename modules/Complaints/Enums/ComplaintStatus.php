<?php

namespace Modules\Complaints\Enums;

enum ComplaintStatus: string
{
    case Open = 'open';
    case InProgress = 'in_progress';
    case AwaitingSchool = 'awaiting_school';
    case Resolved = 'resolved';
    case Withdrawn = 'withdrawn';

    public function label(): string
    {
        return match ($this) {
            self::Open => __('New'),
            self::InProgress => __('In progress'),
            self::AwaitingSchool => __('Waiting for school'),
            self::Resolved => __('Resolved'),
            self::Withdrawn => __('Withdrawn'),
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Open => 'warning',
            self::InProgress => 'info',
            self::AwaitingSchool => 'brand',
            self::Resolved => 'success',
            self::Withdrawn => 'neutral',
        };
    }

    public function isOpen(): bool
    {
        return ! in_array($this, [self::Resolved, self::Withdrawn], true);
    }

    /** @return list<string> */
    public static function openValues(): array
    {
        return [self::Open->value, self::InProgress->value, self::AwaitingSchool->value];
    }

    /** @return list<string> */
    public static function closedValues(): array
    {
        return [self::Resolved->value, self::Withdrawn->value];
    }
}
