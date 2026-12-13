<?php

namespace App\Models;

use App\Enums\IssueReviewStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * HR's review of a department submission that reported Issue Found.
 */
class ClearanceIssueReview extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'status' => IssueReviewStatus::class,
            'raised_at' => 'datetime',
            'decided_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<ClearanceRequest, $this> */
    public function request(): BelongsTo
    {
        return $this->belongsTo(ClearanceRequest::class, 'clearance_request_id');
    }

    /** @return BelongsTo<ClearanceWorkflowTask, $this> */
    public function task(): BelongsTo
    {
        return $this->belongsTo(ClearanceWorkflowTask::class, 'clearance_workflow_task_id');
    }

    /** @return BelongsTo<User, $this> */
    public function raiser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'raised_by');
    }

    /** @return BelongsTo<User, $this> */
    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function isOpen(): bool
    {
        return $this->status === IssueReviewStatus::Open;
    }
}
