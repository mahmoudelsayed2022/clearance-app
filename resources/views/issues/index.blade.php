@extends('layouts.app')

@section('title', __('Issue Review'))
@section('header', __('Issue Review'))
@section('subheader', __('Departments that reported Issue Found. The request stays paused until HR resolves the issue or returns it.'))

@section('content')
    <ul class="nav nav-pills approval-tabs mb-3">
        <li class="nav-item">
            <a href="{{ route('issues.index', ['tab' => 'open']) }}" @class(['nav-link', 'active' => $tab === 'open'])>
                <i class="bi bi-exclamation-triangle me-1"></i> {{ __('Waiting for HR') }}
                <span @class(['badge rounded-pill ms-1', 'bg-warning text-dark' => $openCount > 0, 'bg-secondary' => $openCount === 0])>{{ $openCount }}</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="{{ route('issues.index', ['tab' => 'decided']) }}" @class(['nav-link', 'active' => $tab === 'decided'])><i class="bi bi-clock-history me-1"></i> {{ __('Decided') }}</a>
        </li>
    </ul>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr><th>{{ __('Request No.') }}</th><th>{{ __('Employee') }}</th><th>{{ __('Department') }}</th><th>{{ __('Reported by') }}</th><th>{{ __('Status') }}</th><th class="text-end"></th></tr>
                </thead>
                <tbody>
                    @forelse ($reviews as $review)
                        <tr>
                            <td class="fw-semibold">{{ $review->request->request_number }}</td>
                            <td>{{ $review->request->employee_name }}<div class="small text-body-secondary">{{ $review->request->employee_code }}</div></td>
                            <td>{{ $review->task->department_label }}</td>
                            <td class="small">{{ $review->raiser?->name }}<div class="text-body-secondary">{{ $review->raised_at->translatedFormat('d M Y H:i') }}</div></td>
                            <td><x-review-status-badge :status="$review->status" />
                                @if ($review->decider)<div class="small text-body-secondary">{{ $review->decider->name }}</div>@endif</td>
                            <td class="text-end">
                                <a href="{{ route('issues.show', $review) }}" @class(['btn btn-sm', 'btn-primary' => $review->isOpen(), 'btn-outline-secondary' => ! $review->isOpen()])>
                                    <i class="bi bi-{{ $review->isOpen() ? 'clipboard-check' : 'eye' }} me-1"></i>{{ $review->isOpen() ? __('Review') : __('View') }}
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-body-secondary py-5">
                            @if ($tab === 'open')<i class="bi bi-check2-all fs-2 d-block mb-2 text-success"></i> {{ __('No issues are waiting for HR.') }}@else {{ __('No decided issues yet.') }}@endif
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($reviews->hasPages())<div class="card-footer bg-white">{{ $reviews->links() }}</div>@endif
    </div>
@endsection
