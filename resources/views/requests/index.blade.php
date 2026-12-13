@extends('layouts.app')

@section('title', __('Clearance Requests'))
@section('header', __('Clearance Requests'))
@section('subheader', __('All employee clearance requests'))

@section('actions')
    @can('deleteAll', App\Models\ClearanceRequest::class)
        @if ($requests->total() > 0 || array_filter($filters))
            <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#deleteAllModal">
                <i class="bi bi-trash3 me-1"></i> {{ __('Delete all requests') }}
            </button>
        @endif
    @endcan
    @can('create', App\Models\ClearanceRequest::class)
        <a href="{{ route('requests.create') }}" class="btn btn-primary">
            <i class="bi bi-plus-lg me-1"></i> {{ __('New Request') }}
        </a>
    @endcan
@endsection

@section('content')
    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('requests.index') }}" class="row g-2 align-items-end" data-no-disable>
                <div class="col-lg-3 col-md-6">
                    <label for="q" class="form-label small text-body-secondary mb-1">{{ __('Search') }}</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                        <input type="search" id="q" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control" placeholder="{{ __('Request no., employee ID or name') }}">
                    </div>
                </div>
                <div class="col-lg-2 col-md-6">
                    <label for="status" class="form-label small text-body-secondary mb-1">{{ __('Status') }}</label>
                    <select id="status" name="status" class="form-select">
                        <option value="">{{ __('All statuses') }}</option>
                        @foreach ($statuses as $status)
                            <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-2 col-md-4">
                    <label for="reason" class="form-label small text-body-secondary mb-1">{{ __('Reason') }}</label>
                    <select id="reason" name="reason" class="form-select">
                        <option value="">{{ __('All reasons') }}</option>
                        @foreach ($reasons as $reason)
                            <option value="{{ $reason->value }}" @selected(($filters['reason'] ?? '') === $reason->value)>{{ $reason->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-2 col-md-4">
                    <label for="from" class="form-label small text-body-secondary mb-1">{{ __('From') }}</label>
                    <input type="date" id="from" name="from" value="{{ $filters['from'] ?? '' }}" class="form-control @error('from') is-invalid @enderror">
                </div>
                <div class="col-lg-2 col-md-4">
                    <label for="to" class="form-label small text-body-secondary mb-1">{{ __('To') }}</label>
                    <input type="date" id="to" name="to" value="{{ $filters['to'] ?? '' }}" class="form-control @error('to') is-invalid @enderror">
                </div>
                <div class="col-lg-1 d-flex gap-1">
                    <button type="submit" class="btn btn-outline-primary w-100" title="{{ __('Apply filters') }}"><i class="bi bi-funnel"></i></button>
                    @if (array_filter($filters))
                        <a href="{{ route('requests.index') }}" class="btn btn-outline-secondary" title="{{ __('Clear filters') }}"><i class="bi bi-x-lg"></i></a>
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
                        <th>{{ __('Request No.') }}</th>
                        <th>{{ __('Employee') }}</th>
                        <th>{{ __('Department') }}</th>
                        <th>{{ __('Reason') }}</th>
                        <th>{{ __('Request Date') }}</th>
                        <th>{{ __('Reporting Manager') }}</th>
                        <th>{{ __('Status') }}</th>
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
                            <td>{{ $item->request_date->translatedFormat('d M Y') }}</td>
                            <td>{{ $item->reportingManager?->name }}</td>
                            <td><x-status-badge :status="$item->status" /></td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('requests.show', $item) }}" class="btn btn-sm btn-outline-secondary" title="{{ __('View') }}"><i class="bi bi-eye"></i></a>
                                @can('print', $item)
                                    <a href="{{ route('requests.print', $item) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-dark" title="{{ __('Print report') }}"><i class="bi bi-printer"></i></a>
                                @endcan
                                @can('update', $item)
                                    <a href="{{ route('requests.edit', $item) }}" class="btn btn-sm btn-outline-primary" title="{{ __('Edit') }}"><i class="bi bi-pencil"></i></a>
                                @endcan
                                @can('delete', $item)
                                    <form method="POST" action="{{ route('requests.destroy', $item) }}" class="d-inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="{{ __('Delete') }}"
                                                data-confirm="{{ __('Delete :number (:employee) permanently? This cannot be undone.', ['number' => $item->request_number, 'employee' => $item->employee_name]) }}">
                                            <i class="bi bi-trash3"></i>
                                        </button>
                                    </form>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-body-secondary py-5">
                                <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                                @if (array_filter($filters))
                                    {{ __('No requests match these filters.') }}
                                @else
                                    {{ __('No clearance requests yet.') }}
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($requests->hasPages())
            <div class="card-footer bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="small text-body-secondary">{{ __('Showing :from–:to of :total', ['from' => $requests->firstItem(), 'to' => $requests->lastItem(), 'total' => $requests->total()]) }}</div>
                {{ $requests->links() }}
            </div>
        @endif
    </div>

    @can('deleteAll', App\Models\ClearanceRequest::class)
        <div class="modal fade" id="deleteAllModal" tabindex="-1" aria-labelledby="deleteAllTitle" aria-hidden="true">
            <div class="modal-dialog">
                <form method="POST" action="{{ route('requests.destroy-all') }}" class="modal-content" novalidate>
                    @csrf
                    @method('DELETE')
                    <div class="modal-header bg-danger-subtle">
                        <h2 class="modal-title fs-5 text-danger-emphasis" id="deleteAllTitle"><i class="bi bi-exclamation-octagon me-1"></i> {{ __('Delete all requests') }}</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
                    </div>
                    <div class="modal-body">
                        <p class="mb-2">{{ __('This permanently deletes every clearance request (:count shown with the current filters, all others included), with their department answers and issue reviews. Numbering starts again from 00001.', ['count' => $requests->total()]) }}</p>
                        <p class="mb-3">{{ __('Users, departments, items and the workflow are not affected. This cannot be undone.') }}</p>
                        <label for="confirmation" class="form-label">{!! __('Type :word to confirm', ['word' => '<strong>DELETE</strong>']) !!}</label>
                        <input id="confirmation" name="confirmation" autocomplete="off" class="form-control @error('confirmation') is-invalid @enderror" placeholder="DELETE">
                        @error('confirmation')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                        <button type="submit" class="btn btn-danger" id="deleteAllSubmit" disabled><i class="bi bi-trash3 me-1"></i> {{ __('Delete everything') }}</button>
                    </div>
                </form>
            </div>
        </div>
    @endcan
@endsection

@push('scripts')
<script type="module">
    const input = document.getElementById('confirmation');
    if (input) {
        const button = document.getElementById('deleteAllSubmit');
        input.addEventListener('input', () => { button.disabled = input.value.trim() !== 'DELETE'; });
        @if ($errors->has('confirmation'))
            window.bootstrap.Modal.getOrCreateInstance(document.getElementById('deleteAllModal')).show();
        @endif
    }
</script>
@endpush
