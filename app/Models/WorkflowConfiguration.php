<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One saved version of the department sequence. Versions are never edited:
 * saving the configuration screen creates a new version and archives the old one.
 */
class WorkflowConfiguration extends Model
{
    public const STATUS_ACTIVE = 'active';

    public const STATUS_ARCHIVED = 'archived';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['activated_at' => 'datetime'];
    }

    public static function current(): ?self
    {
        return static::query()->where('status', self::STATUS_ACTIVE)->latest('version')->first();
    }

    /** @return HasMany<WorkflowConfigurationDepartment, $this> */
    public function departments(): HasMany
    {
        return $this->hasMany(WorkflowConfigurationDepartment::class)->orderBy('sequence');
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
