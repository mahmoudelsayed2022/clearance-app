@extends('layouts.app')

@section('title', $task->department_label . ' · ' . $request->request_number)
@section('header')
    {{ $task->department_label }}
    <x-status-badge :status="$task->status" class="align-middle fs-6 ms-2" />
@endsection
@section('subheader', $request->request_number . ' · ' . $request->employee_name . ' · ' . $request->clearance_reason->label())

@section('actions')
    @can('tasks.process')
        <a href="{{ route('tasks.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> {{ __('My tasks') }}</a>
    @endcan
    @can('view', $request)
        <a href="{{ route('requests.show', $request) }}" class="btn btn-outline-secondary"><i class="bi bi-file-earmark-text me-1"></i> {{ __('Full request') }}</a>
    @endcan
@endsection

@section('content')
    @php
        // Pre-fill: this cycle's answers, else the previous cycle's (after HR returned the task).
        $prefill = fn ($item) => $item->responseFor($task->cycle) ?? $item->responseFor($task->cycle - 1);
        $shown = fn ($item) => $item->responseFor($task->cycle) ?? $item->responseFor();
    @endphp

    @if ($task->status === \App\Enums\TaskStatus::ReturnedToDepartment && $lastReturn)
        <div class="alert alert-danger d-flex gap-2">
            <i class="bi bi-arrow-return-left mt-1"></i>
            <div>
                <div class="fw-semibold">{{ __('HR returned this clearance for correction') }}</div>
                <div style="white-space: pre-line;">{{ $lastReturn->hr_comment }}</div>
                <div class="small mt-1">{{ $lastReturn->decider?->name }} · {{ $lastReturn->decided_at?->translatedFormat('d M Y H:i') }}. {{ __('Your previous answers are filled in below.') }}</div>
            </div>
        </div>
    @elseif ($task->status === \App\Enums\TaskStatus::PendingHrReview)
        <div class="alert alert-warning"><i class="bi bi-hourglass-split me-1"></i> {{ __('Submitted with issues. HR is reviewing them; the request is paused until HR decides.') }}</div>
    @elseif ($task->status === \App\Enums\TaskStatus::Approved)
        <div class="alert alert-success"><i class="bi bi-check-circle me-1"></i> {{ __('Cleared by :name on :date. This step is read-only.', ['name' => $task->completer?->name, 'date' => $task->completed_at?->translatedFormat('d M Y H:i')]) }}</div>
    @elseif ($task->isOpenForDepartment() && ! $canProcess && $task->approval_mode === \App\Enums\ApprovalMode::All)
        <div class="alert alert-info"><i class="bi bi-people me-1"></i> {{ __('You have signed off. Waiting for the other assigned users.') }}</div>
    @endif

    <section class="card form-section mb-4">
        <div class="card-header form-section-header">
            <span class="form-section-step"><i class="bi bi-person-vcard"></i></span>
            <div>
                <div class="fw-semibold">{{ __('Employee') }}</div>
                <div class="small text-body-secondary">{{ __('Step :step of the clearance · assigned to :names', ['step' => $task->sequence, 'names' => $task->assignees->pluck('name')->join(', ')]) }}</div>
            </div>
        </div>
        <div class="card-body">
            <div class="row g-3 small">
                <div class="col-md-3"><div class="text-body-secondary">{{ __('Employee ID') }}</div><div class="fw-semibold">{{ $request->employee_code }}</div></div>
                <div class="col-md-3"><div class="text-body-secondary">{{ __('Employee name') }}</div><div class="fw-semibold">{{ $request->employee_name }}</div></div>
                <div class="col-md-3"><div class="text-body-secondary">{{ __('Department') }}</div><div class="fw-semibold">{{ $request->employee_department_label }}</div></div>
                <div class="col-md-3"><div class="text-body-secondary">{{ __('Clearance reason') }}</div><div class="fw-semibold">{{ $request->clearance_reason->label() }}</div></div>
            </div>
        </div>
    </section>

    @if ($canProcess)
        <form method="POST" action="{{ route('tasks.submit', $task) }}" novalidate>
            @csrf
            <input type="hidden" name="cycle" value="{{ $task->cycle }}">

            <section class="card form-section mb-4">
                <div class="card-header form-section-header">
                    <span class="form-section-step">1</span>
                    <div>
                        <div class="fw-semibold">{{ __('Clearance items') }}</div>
                        <div class="small text-body-secondary">{{ __('Choose a status for every item. Issue Found needs an explanation and sends the request to HR.') }}</div>
                    </div>
                </div>
                <ul class="list-group list-group-flush">
                    @foreach ($task->items as $item)
                        @php
                            $previous = $prefill($item);
                            $value = old("items.{$item->id}.status", $previous?->status->value);
                            $note = old("items.{$item->id}.note", $previous?->note);
                        @endphp
                        <li class="list-group-item py-3 item-row" data-item>
                            <div class="row g-3 align-items-center">
                                <div class="col-lg-3">
                                    <div class="fw-semibold">{{ $item->label }}</div>
                                    <div class="small text-body-secondary">{{ $item->is_mandatory ? __('Mandatory') : __('Optional') }}</div>
                                </div>
                                <div class="col-lg-5">
                                    <div class="d-flex gap-2 flex-wrap" role="radiogroup" aria-label="{{ __('Status for :item', ['item' => $item->label]) }}">
                                        @foreach ($answers as $answer)
                                            <input type="radio" class="btn-check item-status" name="items[{{ $item->id }}][status]" id="i{{ $item->id }}_{{ $answer->value }}"
                                                   value="{{ $answer->value }}" autocomplete="off" @checked($value === $answer->value)>
                                            <label class="btn btn-sm status-pill status-{{ $answer->value }} @error("items.{$item->id}.status") is-invalid @enderror" for="i{{ $item->id }}_{{ $answer->value }}">
                                                <i class="bi bi-{{ $answer->icon() }} me-1"></i>{{ $answer->label() }}
                                            </label>
                                        @endforeach
                                    </div>
                                    @error("items.{$item->id}.status")<div class="small text-danger mt-1">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-lg-4">
                                    <label class="visually-hidden" for="note_{{ $item->id }}">{{ __('Note for :item', ['item' => $item->label]) }}</label>
                                    <input id="note_{{ $item->id }}" name="items[{{ $item->id }}][note]" value="{{ $note }}" maxlength="1000"
                                           class="form-control form-control-sm item-note @error("items.{$item->id}.note") is-invalid @enderror" placeholder="{{ __('Note (required for Issue Found)') }}">
                                    @error("items.{$item->id}.note")<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>

            <section class="card form-section mb-4">
                <div class="card-header form-section-header">
                    <span class="form-section-step">2</span>
                    <div>
                        <div class="fw-semibold">{{ __('Department comments') }} <span class="fw-normal text-body-secondary small">{{ __('(optional)') }}</span></div>
                        <div class="small text-body-secondary">{{ __('Anything else about this employee\'s clearance') }}</div>
                    </div>
                </div>
                <div class="card-body">
                    <textarea name="department_comment" rows="3" maxlength="2000" class="form-control" placeholder="{{ __('e.g. Laptop received in good condition.') }}">{{ old('department_comment', $task->department_comment) }}</textarea>
                </div>
            </section>

            <div class="form-actions d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
                <div class="small text-body-secondary"><i class="bi bi-info-circle me-1"></i> {{ __('Submitting signs the clearance in your name and moves the request to the next step.') }}</div>
                <button type="submit" class="btn btn-primary px-4" data-confirm="{{ __('Submit the :department clearance for :employee? You cannot change it afterwards.', ['department' => $task->department_label, 'employee' => $request->employee_name]) }}">
                    <i class="bi bi-send-check me-1"></i> {{ __('Submit clearance') }}
                </button>
            </div>
        </form>
    @else
        <section class="card form-section mb-4">
            <div class="card-header form-section-header">
                <span class="form-section-step"><i class="bi bi-list-check"></i></span>
                <div>
                    <div class="fw-semibold">{{ __('Clearance items') }}</div>
                    <div class="small text-body-secondary">
                        @if ($task->submitted_at) {{ __('Submitted by :name', ['name' => $task->submitter?->name]) }} · {{ $task->submitted_at->translatedFormat('d M Y H:i') }} @else {{ __('Not answered yet') }} @endif
                    </div>
                </div>
            </div>
            @include('tasks._answers', ['task' => $task, 'shown' => $shown])
            @if ($task->department_comment)
                <div class="card-body border-top"><div class="small text-body-secondary">{{ __('Department comments') }}</div><div style="white-space: pre-line;">{{ $task->department_comment }}</div></div>
            @endif
        </section>
    @endif
@endsection

@push('scripts')
<script type="module">
    // Highlight the note box when Issue Found is chosen.
    document.querySelectorAll('[data-item]').forEach((row) => {
        const note = row.querySelector('.item-note');
        const sync = () => {
            const issue = row.querySelector('.item-status:checked')?.value === 'issue_found';
            note?.classList.toggle('border-danger', issue);
            if (note) note.placeholder = issue ? @js(__('Explain the issue (required)')) : @js(__('Note (optional)'));
            row.classList.toggle('has-issue', issue);
        };
        row.addEventListener('change', sync);
        sync();
    });
</script>
@endpush
