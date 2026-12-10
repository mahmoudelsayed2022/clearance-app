<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveDepartmentItemRequest;
use App\Models\Department;
use App\Models\DepartmentClearanceItem;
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
    public function store(SaveDepartmentItemRequest $request, Department $department): RedirectResponse
    {
        $item = new DepartmentClearanceItem($request->validated());
        $item->sort_order = (int) $department->items()->max('sort_order') + 1;
        $department->items()->save($item);

        return back()->with('success', "Item \"{$item->name}\" added.");
    }

    public function update(SaveDepartmentItemRequest $request, Department $department, DepartmentClearanceItem $item): RedirectResponse
    {
        $this->ensureBelongs($department, $item);
        $item->update($request->validated());

        return back()->with('success', "Item \"{$item->name}\" saved.");
    }

    public function toggleActive(Department $department, DepartmentClearanceItem $item): RedirectResponse
    {
        $this->ensureBelongs($department, $item);
        $item->update(['is_active' => ! $item->is_active]);

        return back()->with('success', $item->is_active ? "\"{$item->name}\" activated." : "\"{$item->name}\" deactivated.");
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
            foreach ($ids as $position => $id) {
                $department->items()->whereKey($id)->update(['sort_order' => $position + 1]);
            }
        });

        return response()->json(['message' => 'Order saved.']);
    }

    private function ensureBelongs(Department $department, DepartmentClearanceItem $item): void
    {
        abort_unless($item->department_id === $department->id, 404);
    }
}
