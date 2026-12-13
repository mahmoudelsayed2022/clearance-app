@extends('layouts.app')

@section('title', __('My Department Tasks'))
@section('header', __('My Department Tasks'))
@section('subheader', __('Clearance requests waiting for your department, one department at a time'))

@section('content')
    <ul class="nav nav-pills approval-tabs mb-3">
        <li class="nav-item">
            <a href="{{ route('tasks.index', ['tab' => 'todo']) }}" @class(['nav-link', 'active' => $tab === 'todo'])>
                <i class="bi bi-list-check me-1"></i> {{ __('To do') }}
                <span @class(['badge rounded-pill ms-1', 'bg-warning text-dark' => $todoCount > 0, 'bg-secondary' => $todoCount === 0])>{{ $todoCount }}</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="{{ route('tasks.index', ['tab' => 'done']) }}" @class(['nav-link', 'active' => $tab === 'done'])>
                <i class="bi bi-check2-all me-1"></i> {{ __('Submitted') }}
                <span class="badge rounded-pill bg-secondary ms-1">{{ $doneCount }}</span>
            </a>
        </li>
    </ul>

    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" class="row g-2 align-items-end" data-no-disable>
                <input type="hidden" name="tab" value="{{ $tab }}">
                <div class="col-lg-10">
                    <label for="q" class="form-label small text-body-secondary mb-1">{{ __('Search') }}</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                        <input type="search" id="q" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control" placeholder="{{ __('Request no., employee ID or name') }}">
                    </div>
                </div>
                <div class="col-lg-2"><button class="btn btn-outline-primary w-100"><i class="bi bi-funnel me-1"></i>{{ __('Filter') }}</button></div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>{{ __('Request No.') }}</th>
                        <th>{{ __('Employee') }}</th>
                        <th>{{ __('Department step') }}</th>
                        <th>{{ __('Items') }}</th>
                        <th>{{ $tab === 'todo' ? __('Your turn since') : __('Submitted') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th class="text-end"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($tasks as $task)
                        <tr>
                            <td class="fw-semibold">{{ $task->request->request_number }}</td>
                            <td>
                                <div>{{ $task->request->employee_name }}</div>
                                <div class="small text-body-secondary">{{ $task->request->employee_code }} · {{ $task->request->employee_department_label }}</div>
                            </td>
                            <td>{{ $task->sequence }}. {{ $task->department_label }}</td>
                            <td>{{ $task->items_count }}</td>
                            <td class="small">
                                @if ($tab === 'todo')
                                    {{ $task->activated_at?->translatedFormat('d M Y H:i') }}<div class="text-body-secondary">{{ $task->activated_at?->diffForHumans() }}</div>
                                @else
                                    {{ $task->submitted_at?->translatedFormat('d M Y H:i') }}
                                @endif
                            </td>
                            <td><x-status-badge :status="$task->status" /></td>
                            <td class="text-end">
                                @if ($tab === 'todo')
                                    <a href="{{ route('tasks.show', $task) }}" class="btn btn-sm btn-primary"><i class="bi bi-clipboard-check me-1"></i> {{ __('Clear items') }}</a>
                                @else
                                    <a href="{{ route('tasks.show', $task) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-eye me-1"></i> {{ __('View') }}</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-body-secondary py-5">
                                @if ($tab === 'todo')
                                    <i class="bi bi-check2-all fs-2 d-block mb-2 text-success"></i> {{ __('Nothing is waiting for your department.') }}
                                @else
                                    <i class="bi bi-inbox fs-2 d-block mb-2"></i> {{ __('You have not submitted any clearance yet.') }}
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
