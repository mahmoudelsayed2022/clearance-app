@extends('layouts.app')

@section('title', __('Manager Approvals'))
@section('header', __('Manager Approvals'))
@section('subheader', __('Clearance requests waiting for you, and all requests of the departments you manage'))

@section('content')
    <ul class="nav nav-pills approval-tabs mb-3" role="tablist">
        <li class="nav-item">
            <a href="{{ route('manager.approvals.index', ['tab' => 'pending']) }}" @class(['nav-link', 'active' => $tab === 'pending']) @if ($tab === 'pending') aria-current="page" @endif>
                <i class="bi bi-hourglass-split me-1"></i> {{ __('Waiting for my approval') }}
                <span @class(['badge rounded-pill ms-1', 'bg-warning text-dark' => $pendingCount > 0, 'bg-secondary' => $pendingCount === 0])>{{ $pendingCount }}</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="{{ route('manager.approvals.index', ['tab' => 'department']) }}" @class(['nav-link', 'active' => $tab === 'department']) @if ($tab === 'department') aria-current="page" @endif>
                <i class="bi bi-building me-1"></i> {{ __('My department\'s requests') }}
                <span class="badge rounded-pill bg-secondary ms-1">{{ $departmentCount }}</span>
            </a>
        </li>
    </ul>

    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" class="row g-2 align-items-end" data-no-disable>
                <input type="hidden" name="tab" value="{{ $tab }}">
                <div class="{{ $tab === 'department' ? 'col-lg-6' : 'col-lg-10' }}">
                    <label for="q" class="form-label small text-body-secondary mb-1">{{ __('Search') }}</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                        <input type="search" id="q" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control" placeholder="{{ __('Request no., employee ID or name') }}">
                    </div>
                </div>
                @if ($tab === 'department')
                    <div class="col-lg-4">
                        <label for="status" class="form-label small text-body-secondary mb-1">{{ __('Status') }}</label>
                        <select id="status" name="status" class="form-select">
                            <option value="">{{ __('All statuses') }}</option>
                            @foreach ($statuses as $status)
                                <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div class="col-lg-2 d-flex gap-1">
                    <button type="submit" class="btn btn-outline-primary w-100"><i class="bi bi-funnel me-1"></i>{{ __('Filter') }}</button>
                    @if (! empty($filters['q']) || ! empty($filters['status']))
                        <a href="{{ route('manager.approvals.index', ['tab' => $tab]) }}" class="btn btn-outline-secondary" title="{{ __('Clear filters') }}"><i class="bi bi-x-lg"></i></a>
                    @endif
                </div>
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
                        <th>{{ __('Department') }}</th>
                        <th>{{ __('Reason') }}</th>
                        <th>{{ __('Submitted') }}</th>
                        @if ($tab === 'department')<th>{{ __('Status') }}</th>@endif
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
                            <td>{{ $item->employee_department_label }}</td>
                            <td>{{ $item->clearance_reason->label() }}</td>
                            <td>
                                <div>{{ $item->submitted_at?->translatedFormat('d M Y') }}</div>
                                <div class="small text-body-secondary">{{ $item->submitted_at?->diffForHumans() }} · by {{ $item->creator?->name }}</div>
                            </td>
                            @if ($tab === 'department')<td><x-status-badge :status="$item->status" /></td>@endif
                            <td class="text-end text-nowrap">
                                @can('decide', $item)
                                    <a href="{{ route('requests.show', $item) }}#decision" class="btn btn-sm btn-primary"><i class="bi bi-check2-square me-1"></i> {{ __('Review') }}</a>
                                @else
                                    <a href="{{ route('requests.show', $item) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-eye me-1"></i> {{ __('View') }}</a>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-body-secondary py-5">
                                @if ($tab === 'pending')
                                    <i class="bi bi-check2-all fs-2 d-block mb-2 text-success"></i> {{ __('Nothing is waiting for your approval.') }}
                                @else
                                    <i class="bi bi-inbox fs-2 d-block mb-2"></i> {{ __('No submitted requests for your departments yet.') }}
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($requests->hasPages())
            <div class="card-footer bg-white">{{ $requests->links() }}</div>
        @endif
    </div>
@endsection
