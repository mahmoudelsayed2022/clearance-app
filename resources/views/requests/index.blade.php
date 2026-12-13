@extends('layouts.app')

@section('title', 'Clearance Requests')
@section('header', 'Clearance Requests')
@section('subheader', 'All employee clearance requests')

@section('actions')
    @can('create', App\Models\ClearanceRequest::class)
        <a href="{{ route('requests.create') }}" class="btn btn-primary">
            <i class="bi bi-plus-lg me-1"></i> New Request
        </a>
    @endcan
@endsection

@section('content')
    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('requests.index') }}" class="row g-2 align-items-end" data-no-disable>
                <div class="col-lg-3 col-md-6">
                    <label for="q" class="form-label small text-body-secondary mb-1">Search</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                        <input type="search" id="q" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control" placeholder="Request no., employee ID or name">
                    </div>
                </div>
                <div class="col-lg-2 col-md-6">
                    <label for="status" class="form-label small text-body-secondary mb-1">Status</label>
                    <select id="status" name="status" class="form-select">
                        <option value="">All statuses</option>
                        @foreach ($statuses as $status)
                            <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-2 col-md-4">
                    <label for="reason" class="form-label small text-body-secondary mb-1">Reason</label>
                    <select id="reason" name="reason" class="form-select">
                        <option value="">All reasons</option>
                        @foreach ($reasons as $reason)
                            <option value="{{ $reason->value }}" @selected(($filters['reason'] ?? '') === $reason->value)>{{ $reason->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-2 col-md-4">
                    <label for="from" class="form-label small text-body-secondary mb-1">From</label>
                    <input type="date" id="from" name="from" value="{{ $filters['from'] ?? '' }}" class="form-control @error('from') is-invalid @enderror">
                </div>
                <div class="col-lg-2 col-md-4">
                    <label for="to" class="form-label small text-body-secondary mb-1">To</label>
                    <input type="date" id="to" name="to" value="{{ $filters['to'] ?? '' }}" class="form-control @error('to') is-invalid @enderror">
                </div>
                <div class="col-lg-1 d-flex gap-1">
                    <button type="submit" class="btn btn-outline-primary w-100" title="Apply filters"><i class="bi bi-funnel"></i></button>
                    @if (array_filter($filters))
                        <a href="{{ route('requests.index') }}" class="btn btn-outline-secondary" title="Clear filters"><i class="bi bi-x-lg"></i></a>
                    @endif
                </div>
                @error('to')<div class="col-12 small text-danger">{{ $message }}</div>@enderror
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
                        <th>Department</th>
                        <th>Reason</th>
                        <th>Request Date</th>
                        <th>Reporting Manager</th>
                        <th>Status</th>
                        <th class="text-end"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($requests as $item)
                        <tr>
                            <td class="fw-semibold"><a href="{{ route('requests.show', $item) }}" class="text-decoration-none">{{ $item->request_number }}</a></td>
                            <td>
                                <div>{{ $item->employee_name }}</div>
                                <div class="small text-body-secondary">{{ $item->employee_code }}</div>
                            </td>
                            <td>{{ $item->employee_department }}</td>
                            <td>{{ $item->clearance_reason->label() }}</td>
                            <td>{{ $item->request_date->format('d M Y') }}</td>
                            <td>{{ $item->reportingManager?->name }}</td>
                            <td><x-status-badge :status="$item->status" /></td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('requests.show', $item) }}" class="btn btn-sm btn-outline-secondary" title="View"><i class="bi bi-eye"></i></a>
                                @can('print', $item)
                                    <a href="{{ route('requests.print', $item) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-dark" title="Print report"><i class="bi bi-printer"></i></a>
                                @endcan
                                @can('update', $item)
                                    <a href="{{ route('requests.edit', $item) }}" class="btn btn-sm btn-outline-primary" title="Edit"><i class="bi bi-pencil"></i></a>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-body-secondary py-5">
                                <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                                @if (array_filter($filters))
                                    No requests match these filters.
                                @else
                                    No clearance requests yet.
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($requests->hasPages())
            <div class="card-footer bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="small text-body-secondary">Showing {{ $requests->firstItem() }}–{{ $requests->lastItem() }} of {{ $requests->total() }}</div>
                {{ $requests->links() }}
            </div>
        @endif
    </div>
@endsection
