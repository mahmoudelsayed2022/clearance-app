<?php

namespace App\Models;

use App\Enums\ItemStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClearanceItemResponse extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['status' => ItemStatus::class, 'responded_at' => 'datetime'];
    }

    /** @return BelongsTo<ClearanceRequestItem, $this> */
    public function item(): BelongsTo
    {
        return $this->belongsTo(ClearanceRequestItem::class, 'clearance_request_item_id');
    }

    /** @return BelongsTo<User, $this> */
    public function responder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responded_by');
    }
}
