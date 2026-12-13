<?php

namespace App\Models;

use Database\Factories\DepartmentFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Department extends Model
{
    /** @use HasFactory<DepartmentFactory> */
    use HasFactory;

    protected $fillable = ['code', 'name', 'description', 'manager_id', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /** Manager who approves clearance requests for this department's employees. */
    /** @return BelongsTo<User, $this> */
    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    /** @return HasMany<DepartmentClearanceItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(DepartmentClearanceItem::class)->orderBy('sort_order')->orderBy('id');
    }

    /** @return HasMany<DepartmentClearanceItem, $this> */
    public function activeItems(): HasMany
    {
        return $this->items()->where('is_active', true);
    }

    /** @param Builder<Department> $query */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }
}
