<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveDepartmentRequest;
use App\Models\Department;
use App\Models\User;
use App\Services\AuditLogger;
use App\Support\Access;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Departments taking part in clearance. Routes sit behind "departments.manage".
 */
class DepartmentController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function index(): View
    {
        $departments = Department::query()
            ->with('manager:id,name')
            ->withCount([
                'items',
                'items as active_items_count' => fn ($q) => $q->where('is_active', true),
            ])
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get();

        return view('admin.departments.index', ['departments' => $departments]);
    }

    public function create(): View
    {
        return view('admin.departments.create', [
            'department' => new Department(['is_active' => true]),
            'managers' => $this->managers(),
        ]);
    }

    public function store(SaveDepartmentRequest $request): RedirectResponse
    {
        $department = Department::create($request->validated());
        $this->audit->log('department.created', "Created department {$department->name}", $department,
            new: $department->only(['code', 'name', 'manager_id', 'is_active']), department: $department);

        return redirect()->route('admin.departments.edit', $department)
            ->with('success', __(':department created. Add its clearance items below.', ['department' => $department->label]));
    }

    public function edit(Department $department): View
    {
        $department->load('items');

        return view('admin.departments.edit', ['department' => $department, 'managers' => $this->managers()]);
    }

    public function update(SaveDepartmentRequest $request, Department $department): RedirectResponse
    {
        $department->update($request->validated());
        [$old, $new] = $this->audit->diff($department);
        if ($new !== []) {
            $this->audit->log('department.updated', "Updated department {$department->name}", $department, $old, $new, department: $department);
        }

        return redirect()->route('admin.departments.edit', $department)->with('success', __(':department saved.', ['department' => $department->label]));
    }

    public function toggleActive(Department $department): RedirectResponse
    {
        $department->update(['is_active' => ! $department->is_active]);
        $this->audit->log($department->is_active ? 'department.activated' : 'department.deactivated',
            ($department->is_active ? 'Activated' : 'Deactivated')." department {$department->name}", $department,
            ['is_active' => ! $department->is_active], ['is_active' => $department->is_active], department: $department);

        return back()->with('success', $department->is_active
            ? __(':department activated.', ['department' => $department->label])
            : __(':department deactivated. It will be skipped for new requests.', ['department' => $department->label]));
    }

    /**
     * @return Collection<int, User>
     */
    private function managers(): Collection
    {
        return User::query()->active()->role(Access::ROLE_MANAGER)->orderBy('name')->get(['id', 'name', 'email']);
    }
}
