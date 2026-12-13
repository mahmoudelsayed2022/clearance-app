<?php

namespace App\Http\Controllers;

use App\Enums\IssueReviewStatus;
use App\Enums\RequestStatus;
use App\Enums\TaskStatus;
use App\Models\ClearanceIssueReview;
use App\Models\ClearanceRequest;
use App\Models\ClearanceWorkflowTask;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * T16: "waiting for you" cards, status tiles, department statistics and a
 * filterable request table. Every figure is limited to the requests the
 * signed-in user is allowed to see.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::enum(RequestStatus::class)],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $visible = fn (): Builder => ClearanceRequest::query()->visibleTo($user);

        // Status tiles: one grouped query.
        $byStatus = $visible()->select('status', DB::raw('count(*) as n'))->groupBy('status')->pluck('n', 'status');
        $tiles = collect([
            ['label' => __('Total Requests'), 'icon' => 'file-earmark-text', 'color' => 'primary', 'count' => (int) $byStatus->sum(), 'status' => null],
            ['status' => RequestStatus::Draft, 'icon' => 'pencil-square'],
            ['status' => RequestStatus::PendingManagerApproval, 'icon' => 'hourglass-split'],
            ['status' => RequestStatus::InDepartmentClearance, 'icon' => 'arrow-repeat'],
            ['status' => RequestStatus::PendingHrReview, 'icon' => 'exclamation-triangle'],
            ['status' => RequestStatus::Completed, 'icon' => 'check-circle'],
            ['status' => RequestStatus::RejectedByManager, 'icon' => 'x-circle'],
        ])->map(fn ($t) => $t['status'] === null ? $t : $t + [
            'label' => $t['status']->label(),
            'color' => $t['status']->color(),
            'count' => (int) ($byStatus[$t['status']->value] ?? 0),
        ]);

        // Department statistics across the visible requests (cancelled ones left out).
        $departments = ClearanceWorkflowTask::query()
            ->whereHas('request', fn ($q) => $q->visibleTo($user)->where('status', '!=', RequestStatus::Cancelled->value))
            ->select('department_name', DB::raw('max(department_name_ar) as department_name_ar'),
                DB::raw("sum(case when status in ('".TaskStatus::InProgress->value."','".TaskStatus::ReturnedToDepartment->value."') then 1 else 0 end) as working"),
                DB::raw("sum(case when status = '".TaskStatus::PendingHrReview->value."' then 1 else 0 end) as with_hr"),
                DB::raw("sum(case when status = '".TaskStatus::Approved->value."' then 1 else 0 end) as cleared"),
                DB::raw("sum(case when status = '".TaskStatus::Pending->value."' then 1 else 0 end) as upcoming"),
                DB::raw('count(*) as total'))
            ->groupBy('department_name')
            ->orderBy('department_name')
            ->get();

        $requests = $visible()
            ->with(['currentTask:id,department_name,department_name_ar,status', 'tasks:id,clearance_request_id,status'])
            ->search($filters['q'] ?? null)
            ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($filters['from'] ?? null, fn ($q, $v) => $q->whereDate('request_date', '>=', $v))
            ->when($filters['to'] ?? null, fn ($q, $v) => $q->whereDate('request_date', '<=', $v))
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('dashboard', [
            'cards' => $this->waitingCards($user),
            'tiles' => $tiles,
            'departments' => $departments,
            'requests' => $requests,
            'filters' => $filters,
            'statuses' => RequestStatus::cases(),
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function waitingCards($user): array
    {
        $cards = [];

        if ($user->can('manager.decide')) {
            $n = ClearanceRequest::query()->awaitingManager($user)->count();
            $cards[] = ['count' => $n, 'icon' => 'hourglass-split', 'route' => route('manager.approvals.index'),
                'title' => $n ? trans_choice(':count request is waiting for your approval|:count requests are waiting for your approval', $n) : __('Nothing is waiting for your approval'),
                'hint' => __('Open Manager Approvals to review them')];
        }

        if ($user->can('tasks.process')) {
            $n = ClearanceWorkflowTask::query()
                ->whereIn('status', [TaskStatus::InProgress->value, TaskStatus::ReturnedToDepartment->value])
                ->whereHas('assignees', fn ($q) => $q->whereKey($user->getKey()))
                ->count();
            $cards[] = ['count' => $n, 'icon' => 'list-check', 'route' => route('tasks.index'),
                'title' => $n ? trans_choice(':count clearance is waiting for your department|:count clearances are waiting for your department', $n) : __('Nothing is waiting for your department'),
                'hint' => __('Open My Department Tasks to clear the items')];
        }

        if ($user->can('issues.review')) {
            $n = ClearanceIssueReview::query()->where('status', IssueReviewStatus::Open->value)->count();
            $cards[] = ['count' => $n, 'icon' => 'exclamation-triangle', 'route' => route('issues.index'),
                'title' => $n ? trans_choice(':count department issue needs HR review|:count department issues need HR review', $n) : __('No department issues need HR review'),
                'hint' => __('Open Issue Review to resolve or return them')];
        }

        return $cards;
    }
}
