<?php

namespace App\Http\Controllers;

use App\Enums\IssueReviewStatus;
use App\Enums\ItemStatus;
use App\Enums\TaskStatus;
use App\Http\Requests\SubmitDepartmentClearanceRequest;
use App\Models\ClearanceWorkflowTask;
use App\Services\Workflow\WorkflowEngine;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * "My Department Tasks": the department steps assigned to the signed-in user.
 * Routes sit behind the "tasks.process" permission.
 */
class DepartmentTaskController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $filters = $request->validate([
            'tab' => ['nullable', Rule::in(['todo', 'done'])],
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $tab = $filters['tab'] ?? 'todo';

        $todoStatuses = [TaskStatus::InProgress->value, TaskStatus::ReturnedToDepartment->value];
        $doneStatuses = [TaskStatus::Approved->value, TaskStatus::PendingHrReview->value];

        $mine = fn () => ClearanceWorkflowTask::query()
            ->whereHas('assignees', fn ($q) => $q->whereKey($user->getKey()));

        $tasks = $mine()
            ->with(['request:id,request_number,employee_name,employee_code,employee_department,employee_department_ar,clearance_reason,status'])
            ->withCount('items')
            ->whereIn('status', $tab === 'todo' ? $todoStatuses : $doneStatuses)
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->whereHas('request', fn ($r) => $r->search($term)))
            ->orderBy($tab === 'todo' ? 'activated_at' : 'submitted_at', $tab === 'todo' ? 'asc' : 'desc')
            ->paginate(15)
            ->withQueryString();

        return view('tasks.index', [
            'tasks' => $tasks,
            'tab' => $tab,
            'filters' => $filters,
            'todoCount' => $mine()->whereIn('status', $todoStatuses)->count(),
            'doneCount' => $mine()->whereIn('status', $doneStatuses)->count(),
        ]);
    }

    public function show(ClearanceWorkflowTask $task): View
    {
        Gate::authorize('view', $task);

        $task->load([
            'request.reportingManager:id,name', 'request.managerDecider:id,name',
            'items.responses.responder:id,name', 'assignees:id,name', 'submitter:id,name', 'completer:id,name',
            'issueReviews.decider:id,name', 'issueReviews.raiser:id,name',
        ]);

        $lastReturn = $task->issueReviews->where('status', IssueReviewStatus::Returned)->last();

        return view('tasks.show', [
            'task' => $task,
            'request' => $task->request,
            'canProcess' => Gate::allows('process', $task),
            'answers' => ItemStatus::answers(),
            'lastReturn' => $lastReturn,
        ]);
    }

    public function submit(SubmitDepartmentClearanceRequest $httpRequest, ClearanceWorkflowTask $task, WorkflowEngine $engine): RedirectResponse
    {
        Gate::authorize('process', $task);

        $task = $engine->submitDepartment(
            $task,
            $httpRequest->user(),
            $httpRequest->answers(),
            $httpRequest->validated('department_comment'),
            (int) $httpRequest->validated('cycle'),
        );

        $message = match ($task->status) {
            TaskStatus::PendingHrReview => __(':department clearance submitted with issues. HR will review them before the request moves on.', ['department' => $task->department_label]),
            TaskStatus::Approved => __(':department clearance submitted. The request has moved on.', ['department' => $task->department_label]),
            default => __('Your sign-off was saved. Waiting for the other assigned users.'),
        };

        return redirect()->route('tasks.index')->with('success', "{$task->request->request_number}: {$message}");
    }
}
