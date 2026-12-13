<?php

namespace App\Http\Controllers;

use App\Enums\IssueReviewStatus;
use App\Models\ClearanceIssueReview;
use App\Services\Workflow\WorkflowEngine;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * HR issue review (separate from the HR Department's own clearance task).
 * Routes sit behind the "issues.review" permission.
 */
class IssueReviewController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate(['tab' => ['nullable', Rule::in(['open', 'decided'])]]);
        $tab = $filters['tab'] ?? 'open';

        $reviews = ClearanceIssueReview::query()
            ->with(['request:id,request_number,employee_name,employee_code', 'task:id,department_name,department_name_ar', 'raiser:id,name', 'decider:id,name'])
            ->when($tab === 'open', fn ($q) => $q->where('status', IssueReviewStatus::Open->value)->oldest('raised_at'))
            ->when($tab === 'decided', fn ($q) => $q->where('status', '!=', IssueReviewStatus::Open->value)->latest('decided_at'))
            ->paginate(15)
            ->withQueryString();

        return view('issues.index', [
            'reviews' => $reviews,
            'tab' => $tab,
            'openCount' => ClearanceIssueReview::query()->where('status', IssueReviewStatus::Open->value)->count(),
        ]);
    }

    public function show(ClearanceIssueReview $review): View
    {
        $review->load([
            'request.reportingManager:id,name', 'raiser:id,name', 'decider:id,name',
            'task.items.responses.responder:id,name', 'task.issueReviews.decider:id,name',
        ]);

        return view('issues.show', ['review' => $review, 'task' => $review->task, 'request' => $review->request]);
    }

    public function resolve(Request $request, ClearanceIssueReview $review, WorkflowEngine $engine): RedirectResponse
    {
        $data = $request->validate(['hr_comment' => ['required', 'string', 'max:2000']], [
            'hr_comment.required' => __('Record how the issue was resolved or why it is accepted.'),
        ]);

        $engine->resolveIssue($review, $request->user(), $data['hr_comment']);

        return redirect()->route('issues.index')
            ->with('success', __('Issue on :number resolved. The request has moved on.', ['number' => $review->request->request_number]));
    }

    public function return(Request $request, ClearanceIssueReview $review, WorkflowEngine $engine): RedirectResponse
    {
        $data = $request->validate(['hr_comment' => ['required', 'string', 'max:2000']], [
            'hr_comment.required' => __('Tell the department what to correct.'),
        ]);

        $engine->returnIssue($review, $request->user(), $data['hr_comment']);

        return redirect()->route('issues.index')
            ->with('success', __(':number returned to :department for correction.', ['number' => $review->request->request_number, 'department' => $review->task->department_label]));
    }
}
