<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A clearance item copied onto a request's department task at submit time.
 */
class ClearanceRequestItem extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['is_mandatory' => 'boolean'];
    }

    /** @return BelongsTo<ClearanceWorkflowTask, $this> */
    public function task(): BelongsTo
    {
        return $this->belongsTo(ClearanceWorkflowTask::class, 'clearance_workflow_task_id');
    }
}
