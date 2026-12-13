<?php

namespace App\Models;

use App\Support\Localized;
use Database\Factories\DepartmentClearanceItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DepartmentClearanceItem extends Model
{
    /** @use HasFactory<DepartmentClearanceItemFactory> */
    use HasFactory;

    protected $fillable = ['name', 'name_ar', 'description', 'is_mandatory', 'sort_order', 'is_active'];

    protected function casts(): array
    {
        return ['is_mandatory' => 'boolean', 'is_active' => 'boolean'];
    }

    /** @return BelongsTo<Department, $this> */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /** Name in the interface language (Arabic when entered). */
    public function getLabelAttribute(): ?string
    {
        return Localized::pick($this->attributes['name'] ?? null, $this->attributes['name_ar'] ?? null);
    }
}
