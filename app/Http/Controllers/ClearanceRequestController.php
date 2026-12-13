<?php

namespace App\Http\Controllers;

use App\Enums\ClearanceReason;
use App\Enums\RequestStatus;
use App\Enums\TaskStatus;
use App\Http\Requests\ManagerDecisionRequest;
use App\Http\Requests\SaveClearanceRequestRequest;
use App\Models\AuditLog;
use App\Models\ClearanceRequest;
use App\Models\Department;
use App\Models\WorkflowConfiguration;
use App\Services\ClearanceRequestService;
use App\Services\Workflow\WorkflowConfigValidator;
use App\Services\Workflow\WorkflowEngine;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ClearanceRequestController extends Controller
{
    public function __construct(private readonly ClearanceRequestService $service) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', ClearanceRequest::class);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::enum(RequestStatus::class)],
            'reason' => ['nullable', Rule::enum(ClearanceReason::class)],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $requests = ClearanceRequest::query()
            ->with(['reportingManager:id,name'])
            ->search($filters['q'] ?? null)
            ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($filters['reason'] ?? null, fn ($q, $v) => $q->where('clearance_reason', $v))
            ->when($filters['from'] ?? null, fn ($q, $v) => $q->whereDate('request_date', '>=', $v))
            ->when($filters['to'] ?? null, fn ($q, $v) => $q->whereDate('request_date', '<=', $v))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('requests.index', [
            'requests' => $requests,
            'filters' => $filters,
            'statuses' => RequestStatus::cases(),
            'reasons' => ClearanceReason::cases(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', ClearanceRequest::class);

        return view('requests.create', [
            'clearanceRequest' => new ClearanceRequest(['request_date' => now()]),
            ...$this->formOptions(),
        ]);
    }

    public function store(SaveClearanceRequestRequest $request): RedirectResponse
    {
        Gate::authorize('create', ClearanceRequest::class);

        $clearanceRequest = $this->service->createDraft($request->validated(), $request->user());

        return redirect()
            ->route('requests.show', $clearanceRequest)
            ->with('success', __('Draft :number saved.', ['number' => $clearanceRequest->request_number]));
    }

    public function show(ClearanceRequest $request): View
    {
        Gate::authorize('view', $request);

        $request->load([
            'reportingManager:id,name,email', 'creator:id,name', 'updater:id,name', 'submitter:id,name', 'managerDecider:id,name',
            'tasks.assignees:id,name', 'tasks.items.responses', 'tasks.completer:id,name', 'tasks.submitter:id,name',
            'issueReviews.task:id,department_name,department_name_ar', 'issueReviews.raiser:id,name', 'issueReviews.decider:id,name',
        ]);

        // For drafts, tell HR up front if the workflow would block submitting.
        $submitProblems = $request->isDraft()
            ? app(WorkflowConfigValidator::class)->problems(WorkflowConfiguration::current())
            : [];

        $auditEntries = request()->user()->can('audit.view')
            ? AuditLog::query()->where('clearance_request_id', $request->id)->latest('id')->get()
            : collect();

        return view('requests.show', ['clearanceRequest' => $request, 'submitProblems' => $submitProblems, 'auditEntries' => $auditEntries]);
    }

    public function submit(ClearanceRequest $request, WorkflowEngine $engine): RedirectResponse
    {
        Gate::authorize('submit', $request);

        $engine->submit($request, request()->user());

        $request->refresh()->load('reportingManager');

        return redirect()->route('requests.show', $request)
            ->with('success', __(':number submitted to :manager for approval.', ['number' => $request->request_number, 'manager' => $request->reportingManager->name]));
    }

    public function edit(ClearanceRequest $request): View|RedirectResponse
    {
        Gate::authorize('view', $request);

        if (! $request->isDraft()) {
            return redirect()->route('requests.show', $request)
                ->with('warning', __('Only draft requests can be edited.'));
        }

        Gate::authorize('update', $request);

        return view('requests.edit', [
            'clearanceRequest' => $request,
            ...$this->formOptions(),
        ]);
    }

    public function update(SaveClearanceRequestRequest $httpRequest, ClearanceRequest $request): RedirectResponse
    {
        Gate::authorize('update', $request);

        $this->service->updateDraft($request, $httpRequest->validated(), $httpRequest->user());

        return redirect()
            ->route('requests.show', $request)
            ->with('success', __('Draft :number updated.', ['number' => $request->request_number]));
    }

    public function destroy(ClearanceRequest $request): RedirectResponse
    {
        Gate::authorize('delete', $request);

        $number = $request->request_number;
        $this->service->delete($request);

        return redirect()->route('requests.index')->with('success', __('Request :number was deleted permanently.', ['number' => $number]));
    }

    public function destroyAll(Request $httpRequest): RedirectResponse
    {
        Gate::authorize('deleteAll', ClearanceRequest::class);

        $httpRequest->validate(
            ['confirmation' => ['required', 'in:DELETE']],
            ['confirmation.in' => __('Type DELETE in capital letters to confirm.'), 'confirmation.required' => __('Type DELETE to confirm.')],
        );

        $count = $this->service->deleteAll();

        return redirect()->route('requests.index')
            ->with('success', trans_choice(':count request was deleted permanently. Numbering starts again from 00001.|:count requests were deleted permanently. Numbering starts again from 00001.', $count));
    }

    /**
     * Printable clearance report in the layout of the paper clearance form.
     */
    public function print(ClearanceRequest $request): View
    {
        Gate::authorize('print', $request);

        $request->load([
            'reportingManager:id,name,email', 'creator:id,name', 'submitter:id,name', 'managerDecider:id,name',
            'employeeDepartment:id,code,name',
            'tasks.items.responses', 'tasks.assignees:id,name', 'tasks.completer:id,name',
        ]);

        return view('requests.print', ['clearanceRequest' => $request]);
    }

    public function managerDecision(ManagerDecisionRequest $httpRequest, ClearanceRequest $request, WorkflowEngine $engine): RedirectResponse
    {
        Gate::authorize('decide', $request);

        $manager = $httpRequest->user();
        $comment = $httpRequest->validated('comment');

        if ($httpRequest->validated('decision') === 'approve') {
            $engine->managerApprove($request, $manager, (bool) $httpRequest->handover(), $comment);
            $first = $request->tasks()->where('status', TaskStatus::InProgress->value)->first()?->department_label;
            $message = __(':number approved.', ['number' => $request->request_number]).($first ? ' '.__('It is now with :department.', ['department' => $first]) : '');
        } else {
            $engine->managerReject($request, $manager, $httpRequest->handover(), $comment);
            $message = __(':number rejected. HR has been informed on the request.', ['number' => $request->request_number]);
        }

        return redirect()->route('manager.approvals.index')->with('success', $message);
    }

    public function cancel(Request $httpRequest, ClearanceRequest $request, WorkflowEngine $engine): RedirectResponse
    {
        Gate::authorize('cancel', $request);

        $reason = $httpRequest->validate(
            ['cancel_reason' => ['required', 'string', 'min:3', 'max:1000']],
            ['cancel_reason.required' => __('Write why the request is being cancelled.')],
        )['cancel_reason'];

        $engine->cancel($request, $httpRequest->user(), $reason);

        return redirect()->route('requests.show', $request)->with('success', __(':number was cancelled.', ['number' => $request->request_number]));
    }

    /**
     * @return array{departments: Collection<int, Department>, reasons: array<int, ClearanceReason>}
     */
    private function formOptions(): array
    {
        return [
            'departments' => Department::query()
                ->active()
                ->with('manager:id,name,email,is_active')
                ->orderBy('name')
                ->get(['id', 'code', 'name', 'manager_id']),
            'reasons' => ClearanceReason::cases(),
        ];
    }
}
