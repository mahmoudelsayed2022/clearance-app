<?php

namespace App\Enums;

enum RequestStatus: string
{
    case Draft = 'draft';
    case PendingManagerApproval = 'pending_manager_approval';
    case RejectedByManager = 'rejected_by_manager';
    case InDepartmentClearance = 'in_department_clearance';
    case PendingHrReview = 'pending_hr_review';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return __(match ($this) {
            self::Draft => 'Draft',
            self::PendingManagerApproval => 'Pending Manager Approval',
            self::RejectedByManager => 'Rejected by Manager',
            self::InDepartmentClearance => 'In Department Clearance',
            self::PendingHrReview => 'Pending HR Review',
            self::Completed => 'Completed',
            self::Cancelled => 'Cancelled',
        });
    }

    /** Bootstrap colour name used for the status badge. */
    public function color(): string
    {
        return match ($this) {
            self::Draft => 'secondary',
            self::PendingManagerApproval => 'warning',
            self::RejectedByManager => 'danger',
            self::InDepartmentClearance => 'info',
            self::PendingHrReview => 'warning',
            self::Completed => 'success',
            self::Cancelled => 'dark',
        };
    }

    public function isFinal(): bool
    {
        return in_array($this, [self::RejectedByManager, self::Completed, self::Cancelled], true);
    }

    /**
     * Moves the workflow engine may make from this status (enforced from T09/T11).
     *
     * @return array<int, self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Draft => [self::PendingManagerApproval, self::Cancelled],
            self::PendingManagerApproval => [self::InDepartmentClearance, self::RejectedByManager, self::Cancelled],
            self::InDepartmentClearance => [self::PendingHrReview, self::Completed, self::Cancelled],
            self::PendingHrReview => [self::InDepartmentClearance, self::Cancelled],
            self::RejectedByManager, self::Completed, self::Cancelled => [],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedTransitions(), true);
    }
}
