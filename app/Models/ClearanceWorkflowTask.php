<?php

namespace App\Models;

use App\Enums\ApprovalMode;
use App\Enums\TaskStatus;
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

    /** @return BelongsTo<User, $this> */
    public function completer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by');
    }
}
