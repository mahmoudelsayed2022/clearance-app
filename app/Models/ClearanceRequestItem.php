<?php

namespace App\Models;

use App\Support\Localized;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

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

    /** @return HasMany<ClearanceItemResponse, $this> */
    public function responses(): HasMany
    {
        return $this->hasMany(ClearanceItemResponse::class)->orderBy('cycle');
    }

    /**
     * The answer for a given cycle (defaults to the latest one given).
     */
    public function responseFor(?int $cycle = null): ?ClearanceItemResponse
    {
        $responses = $this->relationLoaded('responses') ? $this->responses : $this->responses()->get();

        return $cycle === null ? $responses->last() : $responses->firstWhere('cycle', $cycle);
    }

    /** Name in the interface language (Arabic when entered). */
    public function getLabelAttribute(): ?string
    {
        return Localized::pick($this->attributes['name'] ?? null, $this->attributes['name_ar'] ?? null);
    }
}
