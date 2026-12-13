<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveDepartmentItemRequest;
use App\Models\Department;
use App\Models\DepartmentClearanceItem;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Clearance items inside a department. Routes sit behind "items.manage".
 * Items are never hard-deleted: deactivating keeps history intact.
 */
class DepartmentItemController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function store(SaveDepartmentItemRequest $request, Department $department): RedirectResponse
    {
        $item = new DepartmentClearanceItem($request->validated());
        $item->sort_order = (int) $department->items()->max('sort_order') + 1;
        $department->items()->save($item);
        $this->audit->log('item.created', "Added item \"{$item->name}\" to {$department->name}", $item,
            new: $item->only(['name', 'is_mandatory', 'is_active', 'sort_order']), department: $department);

        return back()->with('success', __('Item ":item" added.', ['item' => $item->label]));
    }

    public function update(SaveDepartmentItemRequest $request, Department $department, DepartmentClearanceItem $item): RedirectResponse
    {
        $this->ensureBelongs($department, $item);
        $item->update($request->validated());
        [$old, $new] = $this->audit->diff($item);
        if ($new !== []) {
            $this->audit->log('item.updated', "Updated item \"{$item->name}\" in {$department->name}", $item, $old, $new, department: $department);
        }

        return back()->with('success', __('Item ":item" saved.', ['item' => $item->label]));
    }

    public function toggleActive(Department $department, DepartmentClearanceItem $item): RedirectResponse
    {
        $this->ensureBelongs($department, $item);
        $item->update(['is_active' => ! $item->is_active]);
        $this->audit->log($item->is_active ? 'item.activated' : 'item.deactivated',
            ($item->is_active ? 'Activated' : 'Deactivated')." item \"{$item->name}\" in {$department->name}", $item,
            ['is_active' => ! $item->is_active], ['is_active' => $item->is_active], department: $department);

        return back()->with('success', $item->is_active ? __('":item" activated.', ['item' => $item->label]) : __('":item" deactivated.', ['item' => $item->label]));
    }

    /**
     * Save a new order from the drag-and-drop list (AJAX).
     */
    public function reorder(Request $request, Department $department): JsonResponse
    {
        $data = $request->validate([
            'items' => ['required', 'array'],
            'items.*' => ['integer'],
        ]);

        $ids = array_values(array_unique($data['items']));
        $owned = $department->items()->pluck('id')->all();

        abort_unless(count($ids) === count($owned) && array_diff($ids, $owned) === [], 422, 'The list does not match this department\'s items.');

        DB::transaction(function () use ($ids, $department) {
            $before = $department->items()->pluck('name')->all();
            foreach ($ids as $position => $id) {
                $department->items()->whereKey($id)->update(['sort_order' => $position + 1]);
            }
            $this->audit->log('item.reordered', "Reordered the items of {$department->name}",
                old: ['order' => $before], new: ['order' => $department->items()->pluck('name')->all()], department: $department);
        });

        return response()->json(['message' => __('Order saved.')]);
    }

    private function ensureBelongs(Department $department, DepartmentClearanceItem $item): void
    {
        abort_unless($item->department_id === $department->id, 404);
    }
}
