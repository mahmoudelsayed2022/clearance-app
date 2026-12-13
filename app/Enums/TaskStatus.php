<?php

namespace App\Enums;

enum TaskStatus: string
{
    case Pending = 'pending';
    case InProgress = 'in_progress';
    case PendingHrReview = 'pending_hr_review';
    case Approved = 'approved';
    case ReturnedToDepartment = 'returned_to_department';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return __(match ($this) {
            self::Pending => 'Pending',
            self::InProgress => 'In Progress',
            self::PendingHrReview => 'Pending HR Review',
            self::Approved => 'Approved',
            self::ReturnedToDepartment => 'Returned to Department',
            self::Cancelled => 'Cancelled',
        });
    }

    public function color(): string
    {
        return match ($this) {
            self::Pending => 'secondary',
            self::InProgress => 'info',
            self::PendingHrReview => 'warning',
            self::Approved => 'success',
            self::ReturnedToDepartment => 'danger',
            self::Cancelled => 'dark',
        };
    }
}
