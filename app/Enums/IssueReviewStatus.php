<?php

namespace App\Enums;

enum IssueReviewStatus: string
{
    case Open = 'open';
    case Resolved = 'resolved';
    case Returned = 'returned';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return __(match ($this) {
            self::Open => 'Waiting for HR',
            self::Resolved => 'Resolved by HR',
            self::Returned => 'Returned to department',
            self::Cancelled => 'Request cancelled',
        });
    }

    public function color(): string
    {
        return match ($this) {
            self::Open => 'warning',
            self::Resolved => 'success',
            self::Returned => 'danger',
            self::Cancelled => 'dark',
        };
    }
}
