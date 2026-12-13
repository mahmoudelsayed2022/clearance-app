<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\ClearanceRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Read-only audit log viewer. Routes sit behind "audit.view".
 */
class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'area' => ['nullable', Rule::in(array_keys(AuditLog::AREAS))],
            'user' => ['nullable', 'integer'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $logs = AuditLog::query()
            ->search($filters['q'] ?? null)
            ->when($filters['area'] ?? null, fn ($q, $area) => $q->where('action', 'like', $area.'.%'))
            ->when($filters['user'] ?? null, fn ($q, $id) => $q->where('user_id', $id))
            ->when($filters['from'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($filters['to'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '<=', $d))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.audit.index', [
            'logs' => $logs,
            'filters' => $filters,
            'areas' => AuditLog::AREAS,
            'users' => User::query()->orderBy('name')->get(['id', 'name']),
            'existingRequestIds' => ClearanceRequest::query()
                ->whereIn('id', $logs->pluck('clearance_request_id')->filter()->unique())
                ->pluck('id')->all(),
        ]);
    }
}
