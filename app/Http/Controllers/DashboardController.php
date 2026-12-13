<?php

namespace App\Http\Controllers;

use App\Enums\IssueReviewStatus;
use App\Enums\TaskStatus;
use App\Models\ClearanceIssueReview;
use App\Models\ClearanceRequest;
use App\Models\ClearanceWorkflowTask;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * "Waiting for you" cards per role. Full statistics arrive in T16.
     */
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $cards = [];

        if ($user->can('manager.decide')) {
            $n = ClearanceRequest::query()->awaitingManager($user)->count();
            $cards[] = ['count' => $n, 'icon' => 'hourglass-split', 'route' => route('manager.approvals.index'),
                'title' => $n ? "{$n} request".($n === 1 ? ' is' : 's are').' waiting for your approval' : 'Nothing is waiting for your approval',
                'hint' => 'Open Manager Approvals to review them'];
        }

        if ($user->can('tasks.process')) {
            $n = ClearanceWorkflowTask::query()
                ->whereIn('status', [TaskStatus::InProgress->value, TaskStatus::ReturnedToDepartment->value])
                ->whereHas('assignees', fn ($q) => $q->whereKey($user->getKey()))
                ->count();
            $cards[] = ['count' => $n, 'icon' => 'list-check', 'route' => route('tasks.index'),
                'title' => $n ? "{$n} clearance".($n === 1 ? ' is' : 's are').' waiting for your department' : 'Nothing is waiting for your department',
                'hint' => 'Open My Department Tasks to clear the items'];
        }

        if ($user->can('issues.review')) {
            $n = ClearanceIssueReview::query()->where('status', IssueReviewStatus::Open->value)->count();
            $cards[] = ['count' => $n, 'icon' => 'exclamation-triangle', 'route' => route('issues.index'),
                'title' => $n ? "{$n} department issue".($n === 1 ? ' needs' : 's need').' HR review' : 'No department issues need HR review',
                'hint' => 'Open Issue Review to resolve or return them'];
        }

        return view('dashboard', ['cards' => $cards]);
    }
}
