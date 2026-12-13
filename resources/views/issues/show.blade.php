@extends('layouts.app')

@section('title', 'Issue · ' . $request->request_number)
@section('header')
    Issue from {{ $task->department_name }}
    <x-review-status-badge :status="$review->status" class="align-middle fs-6 ms-2" />
@endsection
@section('subheader', $request->request_number . ' · ' . $request->employee_name . ' · reported by ' . $review->raiser?->name . ' on ' . $review->raised_at->format('d M Y H:i'))

@section('actions')
    <a href="{{ route('issues.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Issues</a>
    <a href="{{ route('requests.show', $request) }}" class="btn btn-outline-secondary"><i class="bi bi-file-earmark-text me-1"></i> Full request</a>
@endsection

@section('content')
    @php($shown = fn ($item) => $item->responseFor($review->cycle))

    <section class="card form-section mb-4">
        <div class="card-header form-section-header">
            <span class="form-section-step"><i class="bi bi-list-check"></i></span>
            <div>
                <div class="fw-semibold">{{ $task->department_name }} answers</div>
                <div class="small text-body-secondary">Submission {{ $review->cycle }} · items marked Issue Found are highlighted</div>
            </div>
        </div>
        @include('tasks._answers', ['task' => $task, 'shown' => $shown])
        @if ($task->department_comment)
            <div class="card-body border-top"><div class="small text-body-secondary">Department comments</div><div style="white-space: pre-line;">{{ $task->department_comment }}</div></div>
        @endif
    </section>

    @if ($review->isOpen())
        <section class="card form-section decision-card mb-4">
            <div class="card-header form-section-header">
                <span class="form-section-step"><i class="bi bi-shield-check"></i></span>
                <div>
                    <div class="fw-semibold">HR decision</div>
                    <div class="small text-body-secondary">The clearance cannot continue until you decide. Your comment is kept in the request's history.</div>
                </div>
            </div>
            <form method="POST" novalidate>
                @csrf
                <div class="card-body">
                    <label for="hr_comment" class="form-label">Comment <span class="text-danger">*</span></label>
                    <textarea id="hr_comment" name="hr_comment" rows="3" maxlength="2000" class="form-control @error('hr_comment') is-invalid @enderror"
                              placeholder="Resolve: how the issue was settled. Return: what the department must correct.">{{ old('hr_comment') }}</textarea>
                    @error('hr_comment')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="card-footer bg-white d-flex flex-wrap justify-content-end gap-2">
                    <button type="submit" formaction="{{ route('issues.return', $review) }}" class="btn btn-outline-danger px-4"
                            data-confirm="Return {{ $request->request_number }} to {{ $task->department_name }} for correction?">
                        <i class="bi bi-arrow-return-left me-1"></i> Return to department
                    </button>
                    <button type="submit" formaction="{{ route('issues.resolve', $review) }}" class="btn btn-success px-4"
                            data-confirm="Mark the issue as resolved and continue the clearance?">
                        <i class="bi bi-check-lg me-1"></i> Resolve / accept
                    </button>
                </div>
            </form>
        </section>
    @else
        <section class="card form-section mb-4">
            <div class="card-header form-section-header">
                <span class="form-section-step"><i class="bi bi-shield-check"></i></span>
                <div>
                    <div class="fw-semibold">HR decision: {{ $review->status->label() }}</div>
                    <div class="small text-body-secondary">{{ $review->decider?->name }} · {{ $review->decided_at?->format('d M Y H:i') }}</div>
                </div>
            </div>
            <div class="card-body" style="white-space: pre-line;">{{ $review->hr_comment }}</div>
        </section>
    @endif
@endsection
