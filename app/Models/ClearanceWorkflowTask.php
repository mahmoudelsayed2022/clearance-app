<?php

namespace App\Models;

use App\Enums\ApprovalMode;
use App\Enums\TaskStatus;
use App\Support\Localized;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One department step of one clearance request (copied at submit time).
 * Status changes go through the workflow engine only.
 */
class ClearanceWorkflowTask extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'approval_mode' => ApprovalMode::class,
            'status' => TaskStatus::class,
            'activated_at' => 'datetime',
            'submitted_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<ClearanceRequest, $this> */
    public function request(): BelongsTo
    {
        return $this->belongsTo(ClearanceRequest::class, 'clearance_request_id');
    }

    /** @return BelongsToMany<User, $this> */
    public function assignees(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'clearance_task_assignments')->withPivot('approved_at')->orderBy('name');
    }

    /** @return HasMany<ClearanceRequestItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(ClearanceRequestItem::class)->orderBy('sort_order');
    }

    /** @return HasMany<ClearanceIssueReview, $this> */
    public function issueReviews(): HasMany
    {
        return $this->hasMany(ClearanceIssueReview::class)->orderBy('id');
    }

    /** @return BelongsTo<User, $this> */
    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function isAssignedTo(User $user): bool
    {
        return $this->assignees()->whereKey($user->getKey())->exists();
    }

    /** True while the department can work on it (its turn, or returned by HR). */
    public function isOpenForDepartment(): bool
    {
        return in_array($this->status, [TaskStatus::InProgress, TaskStatus::ReturnedToDepartment], true);
    }

    /** @return BelongsTo<User, $this> */
    public function completer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by');
    }

    /** Department name in the interface language. */
    public function getDepartmentLabelAttribute(): ?string
    {
        return Localized::pick($this->attributes['department_name'] ?? null, $this->attributes['department_name_ar'] ?? null);
    }
}
