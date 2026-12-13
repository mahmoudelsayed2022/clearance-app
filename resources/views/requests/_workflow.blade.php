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
            <div class="fw-semibold">Workflow</div>
            <div class="small text-body-secondary">
                @if ($clearanceRequest->isDraft())
                    The departments are fixed when the request is submitted
                @else
                    Fixed at submission (workflow v{{ $clearanceRequest->workflowConfiguration?->version }}). Later changes to the workflow do not affect this request.
                @endif
            </div>
        </div>
    </div>
    <div class="card-body">
        <ol class="timeline list-unstyled mb-0">
            <li class="timeline-step is-done">
                <span class="timeline-dot"><i class="bi bi-check-lg"></i></span>
                <div>
                    <div class="fw-semibold">HR request</div>
                    <div class="small text-body-secondary">
                        @if ($clearanceRequest->submitted_at)
                            Submitted by {{ $clearanceRequest->submitter?->name }} · {{ $clearanceRequest->submitted_at->format('d M Y H:i') }}
                        @else
                            Draft created by {{ $clearanceRequest->creator?->name }}
                        @endif
                    </div>
                </div>
            </li>

            <li class="timeline-step is-{{ $managerState }}">
                <span class="timeline-dot">
                    @if ($managerState === 'done')<i class="bi bi-check-lg"></i>@elseif ($managerState === 'rejected')<i class="bi bi-x-lg"></i>@else<i class="bi bi-person-check"></i>@endif
                </span>
                <div>
                    <div class="fw-semibold">Manager approval</div>
                    <div class="small text-body-secondary">
                        {{ $clearanceRequest->reportingManager?->name }}
                        @if ($managerState === 'current') · <span class="text-warning-emphasis fw-semibold">Waiting for approval</span>@endif
                        @if ($clearanceRequest->manager_decided_at) · {{ $clearanceRequest->manager_decision === 'approved' ? 'Approved' : 'Rejected' }} {{ $clearanceRequest->manager_decided_at->format('d M Y H:i') }}@endif
                    </div>
                </div>
            </li>

            @foreach ($clearanceRequest->tasks as $task)
                @php($state = match ($task->status) {
                    \App\Enums\TaskStatus::Approved => 'done',
                    \App\Enums\TaskStatus::InProgress, \App\Enums\TaskStatus::ReturnedToDepartment => 'current',
                    \App\Enums\TaskStatus::PendingHrReview => 'review',
                    default => 'upcoming',
                })
                <li class="timeline-step is-{{ $state }}">
                    <span class="timeline-dot">@if ($state === 'done')<i class="bi bi-check-lg"></i>@else{{ $task->sequence }}@endif</span>
                    <div class="flex-grow-1">
                        <div class="d-flex flex-wrap justify-content-between gap-2">
                            <div class="fw-semibold">{{ $task->department_name }}</div>
                            <x-status-badge :status="$task->status" />
                        </div>
                        <div class="small text-body-secondary">
                            <i class="bi bi-people me-1"></i>{{ $task->assignees->pluck('name')->join(', ') }}
                            · {{ $task->approval_mode->label() }}
                            · {{ $task->items->count() }} item{{ $task->items->count() === 1 ? '' : 's' }}
                        </div>
                    </div>
                </li>
            @endforeach

            @if ($clearanceRequest->isDraft())
                <li class="timeline-step is-upcoming">
                    <span class="timeline-dot"><i class="bi bi-three-dots"></i></span>
                    <div>
                        <div class="fw-semibold">Department clearance</div>
                        <div class="small text-body-secondary">Each department in the active workflow, one at a time</div>
                    </div>
                </li>
            @endif

            <li @class(['timeline-step', 'is-done' => $status === \App\Enums\RequestStatus::Completed, 'is-upcoming' => $status !== \App\Enums\RequestStatus::Completed])>
                <span class="timeline-dot"><i class="bi bi-flag"></i></span>
                <div>
                    <div class="fw-semibold">Completed automatically</div>
                    <div class="small text-body-secondary">When every department has cleared the request</div>
                </div>
            </li>
        </ol>
    </div>
</section>
