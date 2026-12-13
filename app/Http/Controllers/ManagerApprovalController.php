<?php

namespace App\Http\Controllers;

use App\Enums\RequestStatus;
use App\Models\ClearanceRequest;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * The reporting manager's screen: requests waiting for their decision, and
 * every submitted request of the departments they manage.
 * Routes sit behind the "manager.decide" permission.
 */
class ManagerApprovalController extends Controller
{
    public function index(Request $request): View
    {
        $manager = $request->user();

        $filters = $request->validate([
            'tab' => ['nullable', Rule::in(['pending', 'department'])],
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::enum(RequestStatus::class)],
        ]);
        $tab = $filters['tab'] ?? 'pending';

        $query = ClearanceRequest::query()
            ->with(['employeeDepartment:id,name,code', 'creator:id,name'])
            ->search($filters['q'] ?? null);

        if ($tab === 'pending') {
            $query->awaitingManager($manager)->oldest('submitted_at');
        } else {
            $query->visibleToManager($manager)
                ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
                ->latest('submitted_at');
        }

        return view('manager.approvals', [
            'requests' => $query->paginate(15)->withQueryString(),
            'tab' => $tab,
            'filters' => $filters,
            'pendingCount' => ClearanceRequest::query()->awaitingManager($manager)->count(),
            'departmentCount' => ClearanceRequest::query()->visibleToManager($manager)->count(),
            'statuses' => array_filter(RequestStatus::cases(), fn ($s) => $s !== RequestStatus::Draft),
        ]);
    }
}
