{{-- Sequential workflow of one request. Before submit it explains what will happen; after submit it shows the request's own copy. --}}
@php
    $status = $clearanceRequest->status;
    $managerState = match (true) {
        $status === \App\Enums\RequestStatus::Draft => 'upcoming',
        $status === \App\Enums\RequestStatus::PendingManagerApproval => 'current',
        $status === \App\Enums\RequestStatus::RejectedByManager => 'rejected',
        default => 'done',
    };
@endphp

<section class="card form-section">
    <div class="card-header form-section-header">
        <span class="form-section-step"><i class="bi bi-diagram-3"></i></span>
        <div>
            <div class="fw-semibold">{{ __('Workflow') }}</div>
            <div class="small text-body-secondary">
                @if ($clearanceRequest->isDraft())
                    {{ __('The departments are fixed when the request is submitted') }}
                @else
                    {{ __('Fixed at submission (workflow v:version). Later changes to the workflow do not affect this request.', ['version' => $clearanceRequest->workflowConfiguration?->version]) }}
                @endif
            </div>
        </div>
    </div>
    <div class="card-body">
        <ol class="timeline list-unstyled mb-0">
            <li class="timeline-step is-done">
                <span class="timeline-dot"><i class="bi bi-check-lg"></i></span>
                <div>
                    <div class="fw-semibold">{{ __('HR request') }}</div>
                    <div class="small text-body-secondary">
                        @if ($clearanceRequest->submitted_at)
                            {{ __('Submitted by :name', ['name' => $clearanceRequest->submitter?->name]) }} · {{ $clearanceRequest->submitted_at->translatedFormat('d M Y H:i') }}
                        @else
                            {{ __('Draft created by :name', ['name' => $clearanceRequest->creator?->name]) }}
                        @endif
                    </div>
                </div>
            </li>

            <li class="timeline-step is-{{ $managerState }}">
                <span class="timeline-dot">
                    @if ($managerState === 'done')<i class="bi bi-check-lg"></i>@elseif ($managerState === 'rejected')<i class="bi bi-x-lg"></i>@else<i class="bi bi-person-check"></i>@endif
                </span>
                <div>
                    <div class="fw-semibold">{{ __('Manager approval') }}</div>
                    <div class="small text-body-secondary">
                        {{ $clearanceRequest->reportingManager?->name }}
                        @if ($managerState === 'current') · <span class="text-warning-emphasis fw-semibold">{{ __('Waiting for approval') }}</span>@endif
                        @if ($clearanceRequest->manager_decided_at) · {{ $clearanceRequest->manager_decision === 'approved' ? __('Approved') : __('Rejected') }} {{ $clearanceRequest->manager_decided_at->translatedFormat('d M Y H:i') }}@endif
                    </div>
                </div>
            </li>

            @foreach ($clearanceRequest->tasks as $task)
                @php($state = match ($task->status) {
                    \App\Enums\TaskStatus::Approved => 'done',
                    \App\Enums\TaskStatus::InProgress, \App\Enums\TaskStatus::ReturnedToDepartment => 'current',
                    \App\Enums\TaskStatus::PendingHrReview => 'review',
                    \App\Enums\TaskStatus::Cancelled => 'cancelled',
                    default => 'upcoming',
                })
                <li class="timeline-step is-{{ $state }}">
                    <span class="timeline-dot">@if ($state === 'done')<i class="bi bi-check-lg"></i>@else{{ $task->sequence }}@endif</span>
                    <div class="flex-grow-1">
                        <div class="d-flex flex-wrap justify-content-between gap-2">
                            <div class="fw-semibold">
                                @can('view', $task)<a href="{{ route('tasks.show', $task) }}" class="text-decoration-none">{{ $task->department_label }}</a>@else{{ $task->department_label }}@endcan
                            </div>
                            <x-status-badge :status="$task->status" />
                        </div>
                        <div class="small text-body-secondary">
                            <i class="bi bi-people me-1"></i>{{ $task->assignees->pluck('name')->join(', ') }}
                            · {{ $task->approval_mode->label() }}
                            · {{ trans_choice(':count item|:count items', $task->items->count()) }}
                        </div>
                        @if ($task->completed_at)
                            <div class="small text-success-emphasis"><i class="bi bi-check2 me-1"></i>{{ __('Cleared by :name', ['name' => $task->completer?->name]) }} · {{ $task->completed_at->translatedFormat('d M Y H:i') }}</div>
                        @elseif ($task->status === \App\Enums\TaskStatus::PendingHrReview)
                            <div class="small text-warning-emphasis"><i class="bi bi-exclamation-triangle me-1"></i>{{ __('Issue reported · waiting for HR review') }}</div>
                        @elseif ($task->status === \App\Enums\TaskStatus::ReturnedToDepartment)
                            <div class="small text-danger-emphasis"><i class="bi bi-arrow-return-left me-1"></i>{{ __('Returned by HR for correction') }}</div>
                        @endif
                    </div>
                </li>
            @endforeach

            @if ($clearanceRequest->isDraft())
                <li class="timeline-step is-upcoming">
                    <span class="timeline-dot"><i class="bi bi-three-dots"></i></span>
                    <div>
                        <div class="fw-semibold">{{ __('Department clearance') }}</div>
                        <div class="small text-body-secondary">{{ __('Each department in the active workflow, one at a time') }}</div>
                    </div>
                </li>
            @endif

            <li @class(['timeline-step', 'is-done' => $status === \App\Enums\RequestStatus::Completed, 'is-upcoming' => $status !== \App\Enums\RequestStatus::Completed])>
                <span class="timeline-dot"><i class="bi bi-flag"></i></span>
                <div>
                    <div class="fw-semibold">{{ __('Completed automatically') }}</div>
                    <div class="small text-body-secondary">
                        @if ($clearanceRequest->completed_at)
                            {{ __('Completed') }} {{ $clearanceRequest->completed_at->translatedFormat('d M Y H:i') }}
                        @else
                            {{ __('When every department has cleared the request') }}
                        @endif
                    </div>
                </div>
            </li>
        </ol>
    </div>
</section>
