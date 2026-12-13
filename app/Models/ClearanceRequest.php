<?php

namespace App\Models;

use App\Enums\ClearanceReason;
use App\Enums\RequestStatus;
use App\Enums\TaskStatus;
use App\Support\Localized;
use Database\Factories\ClearanceRequestFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClearanceRequest extends Model
{
    /** @use HasFactory<ClearanceRequestFactory> */
    use HasFactory;

    /**
     * Only the fields HR edits on the form. Status, numbers and workflow
     * fields are set by services, never mass-assigned from input.
     *
     * @var list<string>
     */
    protected $fillable = [
        'request_date',
        'employee_code',
        'employee_name',
        'employee_department_id',
        'clearance_reason',
        'hr_notes',
    ];

    protected function casts(): array
    {
        return [
            'request_date' => 'date',
            'clearance_reason' => ClearanceReason::class,
            'status' => RequestStatus::class,
            'manager_handover' => 'boolean',
            'manager_decided_at' => 'datetime',
            'submitted_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function reportingManager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporting_manager_id');
    }

    /** @return BelongsTo<Department, $this> */
    public function employeeDepartment(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'employee_department_id');
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return BelongsTo<User, $this> */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /** @return HasMany<ClearanceWorkflowTask, $this> */
    /** @return BelongsTo<User, $this> */
    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(ClearanceWorkflowTask::class)->orderBy('sequence');
    }

    /** @return HasMany<ClearanceIssueReview, $this> */
    public function issueReviews(): HasMany
    {
        return $this->hasMany(ClearanceIssueReview::class)->orderBy('id');
    }

    /** @return BelongsTo<ClearanceWorkflowTask, $this> */
    public function currentTask(): BelongsTo
    {
        return $this->belongsTo(ClearanceWorkflowTask::class, 'current_task_id');
    }

    /** @return BelongsTo<WorkflowConfiguration, $this> */
    public function workflowConfiguration(): BelongsTo
    {
        return $this->belongsTo(WorkflowConfiguration::class);
    }

    /** @return BelongsTo<User, $this> */
    public function managerDecider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_decided_by');
    }

    /** @return BelongsTo<User, $this> */
    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function isDraft(): bool
    {
        return $this->status === RequestStatus::Draft;
    }

    /**
     * Requests a manager may see: submitted requests that were sent to them,
     * or that belong to an employee of a department they manage.
     *
     * @param  Builder<ClearanceRequest>  $query
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if ($user->can('requests.view_all')) {
            return;
        }

        if (! $user->can('requests.view_assigned')) {
            $query->whereRaw('1 = 0');

            return;
        }

        // Same rules as ClearanceRequestPolicy::view().
        $query->where('status', '!=', RequestStatus::Draft->value)
            ->where(function (Builder $q) use ($user) {
                $q->where('reporting_manager_id', $user->id)
                    ->orWhereHas('employeeDepartment', fn (Builder $d) => $d->where('manager_id', $user->id));

                if ($user->can('tasks.process')) {
                    $q->orWhereHas('tasks', fn (Builder $t) => $t
                        ->where('status', '!=', TaskStatus::Pending->value)
                        ->whereHas('assignees', fn (Builder $a) => $a->whereKey($user->getKey())));
                }
            });
    }

    /**
     * @param  Builder<ClearanceRequest>  $query
     */
    public function scopeVisibleToManager(Builder $query, User $manager): void
    {
        $query->where('status', '!=', RequestStatus::Draft->value)
            ->where(function (Builder $q) use ($manager) {
                $q->where('reporting_manager_id', $manager->id)
                    ->orWhereHas('employeeDepartment', fn (Builder $d) => $d->where('manager_id', $manager->id));
            });
    }

    /**
     * Requests waiting for this manager's decision.
     *
     * @param  Builder<ClearanceRequest>  $query
     */
    public function scopeAwaitingManager(Builder $query, User $manager): void
    {
        $query->where('status', RequestStatus::PendingManagerApproval->value)
            ->where('reporting_manager_id', $manager->id);
    }

    /**
     * Search on request number, employee code and employee name.
     *
     * @param  Builder<ClearanceRequest>  $query
     */
    public function scopeSearch(Builder $query, ?string $term): void
    {
        $term = trim((string) $term);

        if ($term === '') {
            return;
        }

        $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $term).'%';

        $query->where(function (Builder $q) use ($like) {
            $q->where('request_number', 'like', $like)
                ->orWhere('employee_code', 'like', $like)
                ->orWhere('employee_name', 'like', $like);
        });
    }

    /** Employee department in the interface language. */
    public function getEmployeeDepartmentLabelAttribute(): ?string
    {
        return Localized::pick($this->attributes['employee_department'] ?? null, $this->attributes['employee_department_ar'] ?? null);
    }
}
