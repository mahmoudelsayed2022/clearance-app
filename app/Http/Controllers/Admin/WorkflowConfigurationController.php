<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ApprovalMode;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveWorkflowConfigurationRequest;
use App\Models\Department;
use App\Models\User;
use App\Models\WorkflowConfiguration;
use App\Services\Workflow\WorkflowConfigurationService;
use App\Services\Workflow\WorkflowConfigValidator;
use App\Support\Access;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * The workflow configuration screen. Routes sit behind "workflow.configure".
 */
class WorkflowConfigurationController extends Controller
{
    public function __construct(
        private readonly WorkflowConfigurationService $service,
        private readonly WorkflowConfigValidator $validator,
    ) {}

    public function edit(): View
    {
        $current = WorkflowConfiguration::current()?->load('departments.users:id', 'creator:id,name');

        // Rows in the current order, then any department not in the workflow yet.
        $configured = $current?->departments->keyBy('department_id') ?? collect();
        $departments = Department::query()->withCount(['items as active_items_count' => fn ($q) => $q->where('is_active', true)])->get()
            ->sortBy(fn (Department $d) => [$configured->has($d->id) ? $configured[$d->id]->sequence : 1000, $d->name])
            ->values();

        $rows = $departments->map(fn (Department $d) => [
            'department' => $d,
            'participates' => $configured->has($d->id) ? $configured[$d->id]->is_active : false,
            'approval_mode' => $configured->has($d->id) ? $configured[$d->id]->approval_mode : ApprovalMode::Any,
            'users' => $configured->has($d->id) ? $configured[$d->id]->users->pluck('id')->all() : [],
        ]);

        return view('admin.workflow.edit', [
            'current' => $current,
            'rows' => $rows,
            // Validate a fresh copy: the one above only loaded user ids for the form.
            'problems' => $current ? $this->validator->problems(WorkflowConfiguration::current()) : [],
            'assignableUsers' => User::query()->active()->role(Access::ROLE_DEPARTMENT)->orderBy('name')->get(['id', 'name', 'email']),
            'modes' => ApprovalMode::cases(),
            'history' => WorkflowConfiguration::query()->with('creator:id,name')->withCount('departments')->latest('version')->limit(10)->get(),
        ]);
    }

    public function update(SaveWorkflowConfigurationRequest $request): RedirectResponse
    {
        $config = $this->service->saveNewVersion($request->steps(), $request->user(), $request->validated('notes'));

        return redirect()->route('admin.workflow.index')
            ->with('success', __('Workflow saved as version :version. New requests will follow it; existing requests keep their own copy.', ['version' => $config->version]));
    }
}
