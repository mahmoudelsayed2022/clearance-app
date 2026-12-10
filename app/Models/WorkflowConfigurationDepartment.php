<?php

namespace App\Models;

use App\Enums\ApprovalMode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class WorkflowConfigurationDepartment extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['approval_mode' => ApprovalMode::class, 'is_active' => 'boolean'];
    }

    /** @return BelongsTo<Department, $this> */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /** @return BelongsTo<WorkflowConfiguration, $this> */
    public function configuration(): BelongsTo
    {
        return $this->belongsTo(WorkflowConfiguration::class, 'workflow_configuration_id');
    }

    /** @return BelongsToMany<User, $this> */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'workflow_configuration_users')->orderBy('name');
    }
}
