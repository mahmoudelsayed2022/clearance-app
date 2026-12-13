<?php

namespace App\Enums;

enum ItemStatus: string
{
    case Pending = 'pending';
    case Cleared = 'cleared';
    case NotApplicable = 'not_applicable';
    case IssueFound = 'issue_found';

    public function label(): string
    {
        return __(match ($this) {
            self::Pending => 'Pending',
            self::Cleared => 'Cleared',
            self::NotApplicable => 'Not Applicable',
            self::IssueFound => 'Issue Found',
        });
    }

    public function color(): string
    {
        return match ($this) {
            self::Pending => 'secondary',
            self::Cleared => 'success',
            self::NotApplicable => 'info',
            self::IssueFound => 'danger',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Pending => 'hourglass',
            self::Cleared => 'check-circle',
            self::NotApplicable => 'dash-circle',
            self::IssueFound => 'exclamation-triangle',
        };
    }

    /** The choices a department user can pick (Pending is not a valid answer). */
    public static function answers(): array
    {
        return [self::Cleared, self::NotApplicable, self::IssueFound];
    }
}
