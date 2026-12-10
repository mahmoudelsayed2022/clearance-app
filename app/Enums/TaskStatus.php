<?php

namespace App\Enums;

enum TaskStatus: string
{
    case Pending = 'pending';
    case InProgress = 'in_progress';
    case PendingHrReview = 'pending_hr_review';
    case Approved = 'approved';
    case ReturnedToDepartment = 'returned_to_department';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::InProgress => 'In Progress',
            self::PendingHrReview => 'Pending HR Review',
            self::Approved => 'Approved',
            self::ReturnedToDepartment => 'Returned to Department',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Pending => 'secondary',
            self::InProgress => 'info',
            self::PendingHrReview => 'warning',
            self::Approved => 'success',
            self::ReturnedToDepartment => 'danger',
        };
    }
}
