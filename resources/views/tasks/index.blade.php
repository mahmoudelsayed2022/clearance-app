@extends('layouts.app')

@section('title', 'My Department Tasks')
@section('header', 'My Department Tasks')
@section('subheader', 'Clearance requests waiting for your department, one department at a time')

@section('content')
    <ul class="nav nav-pills approval-tabs mb-3">
        <li class="nav-item">
            <a href="{{ route('tasks.index', ['tab' => 'todo']) }}" @class(['nav-link', 'active' => $tab === 'todo'])>
                <i class="bi bi-list-check me-1"></i> To do
                <span @class(['badge rounded-pill ms-1', 'bg-warning text-dark' => $todoCount > 0, 'bg-secondary' => $todoCount === 0])>{{ $todoCount }}</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="{{ route('tasks.index', ['tab' => 'done']) }}" @class(['nav-link', 'active' => $tab === 'done'])>
                <i class="bi bi-check2-all me-1"></i> Submitted
                <span class="badge rounded-pill bg-secondary ms-1">{{ $doneCount }}</span>
            </a>
        </li>
    </ul>

    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" class="row g-2 align-items-end" data-no-disable>
                <input type="hidden" name="tab" value="{{ $tab }}">
                <div class="col-lg-10">
                    <label for="q" class="form-label small text-body-secondary mb-1">Search</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                        <input type="search" id="q" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control" placeholder="Request no., employee ID or name">
                    </div>
                </div>
                <div class="col-lg-2"><button class="btn btn-outline-primary w-100"><i class="bi bi-funnel me-1"></i>Filter</button></div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Request No.</th>
                        <th>Employee</th>
                        <th>Department step</th>
                        <th>Items</th>
                        <th>{{ $tab === 'todo' ? 'Your turn since' : 'Submitted' }}</th>
                        <th>Status</th>
                        <th class="text-end"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($tasks as $task)
                        <tr>
                            <td class="fw-semibold">{{ $task->request->request_number }}</td>
                            <td>
                                <div>{{ $task->request->employee_name }}</div>
                                <div class="small text-body-secondary">{{ $task->request->employee_code }} · {{ $task->request->employee_department }}</div>
                            </td>
                            <td>{{ $task->sequence }}. {{ $task->department_name }}</td>
                            <td>{{ $task->items_count }}</td>
                            <td class="small">
                                @if ($tab === 'todo')
                                    {{ $task->activated_at?->format('d M Y H:i') }}<div class="text-body-secondary">{{ $task->activated_at?->diffForHumans() }}</div>
                                @else
                                    {{ $task->submitted_at?->format('d M Y H:i') }}
                                @endif
                            </td>
                            <td><x-status-badge :status="$task->status" /></td>
                            <td class="text-end">
                                @if ($tab === 'todo')
                                    <a href="{{ route('tasks.show', $task) }}" class="btn btn-sm btn-primary"><i class="bi bi-clipboard-check me-1"></i> Clear items</a>
                                @else
                                    <a href="{{ route('tasks.show', $task) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-eye me-1"></i> View</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-body-secondary py-5">
                                @if ($tab === 'todo')
                                    <i class="bi bi-check2-all fs-2 d-block mb-2 text-success"></i> Nothing is waiting for your department.
                                @else
                                    <i class="bi bi-inbox fs-2 d-block mb-2"></i> You have not submitted any clearance yet.
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($tasks->hasPages())
            <div class="card-footer bg-white">{{ $tasks->links() }}</div>
        @endif
    </div>
@endsection
