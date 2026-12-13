{{-- Each department's answers (latest submission) and the HR issue review history. --}}
@php($answered = $clearanceRequest->tasks->filter(fn ($t) => $t->submitted_at))

@foreach ($answered as $task)
    <section class="card form-section mt-4">
        <div class="card-header form-section-header justify-content-between">
            <div class="d-flex align-items-center gap-3">
                <span class="form-section-step">{{ $task->sequence }}</span>
                <div>
                    <div class="fw-semibold">{{ $task->department_name }} clearance</div>
                    <div class="small text-body-secondary">Submitted by {{ $task->submitter?->name }} · {{ $task->submitted_at->format('d M Y H:i') }}</div>
                </div>
            </div>
            <x-status-badge :status="$task->status" />
        </div>
        @include('tasks._answers', ['task' => $task, 'shown' => fn ($item) => $item->responseFor()])
        @if ($task->department_comment)
            <div class="card-body border-top small"><span class="text-body-secondary">Department comments:</span> {{ $task->department_comment }}</div>
        @endif
    </section>
@endforeach

@if ($clearanceRequest->issueReviews->isNotEmpty())
    <section class="card form-section mt-4">
        <div class="card-header form-section-header">
            <span class="form-section-step"><i class="bi bi-shield-exclamation"></i></span>
            <div>
                <div class="fw-semibold">Issue review history</div>
                <div class="small text-body-secondary">Every issue reported by a department and HR's decision</div>
            </div>
        </div>
        <ul class="list-group list-group-flush">
            @foreach ($clearanceRequest->issueReviews as $review)
                <li class="list-group-item py-3">
                    <div class="d-flex flex-wrap justify-content-between gap-2">
                        <div>
                            <span class="fw-semibold">{{ $review->task->department_name }}</span>
                            <span class="small text-body-secondary">· reported by {{ $review->raiser?->name }} {{ $review->raised_at->format('d M Y H:i') }}</span>
                        </div>
                        <x-review-status-badge :status="$review->status" />
                    </div>
                    @if ($review->hr_comment)
                        <div class="small mt-1"><span class="text-body-secondary">HR ({{ $review->decider?->name }}, {{ $review->decided_at?->format('d M Y H:i') }}):</span> {{ $review->hr_comment }}</div>
                    @endif
                    @can('issues.review')
                        @if ($review->isOpen())
                            <a href="{{ route('issues.show', $review) }}" class="btn btn-sm btn-primary mt-2"><i class="bi bi-clipboard-check me-1"></i> Review issue</a>
                        @endif
                    @endcan
                </li>
            @endforeach
        </ul>
    </section>
@endif
