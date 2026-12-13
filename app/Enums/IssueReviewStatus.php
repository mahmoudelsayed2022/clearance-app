<?php

namespace App\Enums;

enum IssueReviewStatus: string
{
    case Open = 'open';
    case Resolved = 'resolved';
    case Returned = 'returned';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Waiting for HR',
            self::Resolved => 'Resolved by HR',
            self::Returned => 'Returned to department',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Open => 'warning',
            self::Resolved => 'success',
            self::Returned => 'danger',
        };
    }
}
