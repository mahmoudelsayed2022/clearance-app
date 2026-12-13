@extends('layouts.app')

@section('title', $clearanceRequest->request_number)
@section('header')
    {{ $clearanceRequest->request_number }}
    <x-status-badge :status="$clearanceRequest->status" class="align-middle fs-6 ms-2" />
@endsection
@section('subheader', $clearanceRequest->employee_name . ' · ' . $clearanceRequest->clearance_reason->label())

@section('actions')
    @can('viewAny', App\Models\ClearanceRequest::class)
        <a href="{{ route('requests.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Back</a>
    @elsecan('manager.decide')
        <a href="{{ route('manager.approvals.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Back to approvals</a>
    @endcan
    @can('delete', $clearanceRequest)
        <form method="POST" action="{{ route('requests.destroy', $clearanceRequest) }}" class="d-inline">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-outline-danger"
                    data-confirm="Delete {{ $clearanceRequest->request_number }} ({{ $clearanceRequest->employee_name }}) permanently, with all department answers? This cannot be undone.">
                <i class="bi bi-trash3 me-1"></i> Delete
            </button>
        </form>
    @endcan
    @can('cancel', $clearanceRequest)
        <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#cancelModal"><i class="bi bi-slash-circle me-1"></i> Cancel request</button>
    @endcan
    @can('print', $clearanceRequest)
        <a href="{{ route('requests.print', $clearanceRequest) }}" target="_blank" rel="noopener" class="btn btn-outline-dark"><i class="bi bi-printer me-1"></i> Print report</a>
    @endcan
    @can('update', $clearanceRequest)
        <a href="{{ route('requests.edit', $clearanceRequest) }}" class="btn btn-outline-primary"><i class="bi bi-pencil me-1"></i> Edit</a>
    @endcan
    @can('submit', $clearanceRequest)
        <form method="POST" action="{{ route('requests.submit', $clearanceRequest) }}" class="d-inline">
            @csrf
            <button type="submit" class="btn btn-primary" @disabled($submitProblems)
                    data-confirm="Submit {{ $clearanceRequest->request_number }} to {{ $clearanceRequest->reportingManager?->name }}? The request can no longer be edited after this.">
                <i class="bi bi-send me-1"></i> Submit to manager
            </button>
        </form>
    @endcan
@endsection

@section('content')
    @if ($errors->has('submit') || ($submitProblems && auth()->user()->can('submit', $clearanceRequest)))
        <div class="alert alert-danger">
            <div class="fw-semibold mb-1"><i class="bi bi-x-circle me-1"></i> This request cannot be submitted yet:</div>
            <ul class="mb-0">
                @foreach ($errors->has('submit') ? $errors->get('submit') : $submitProblems as $problem)
                    <li>{{ $problem }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($clearanceRequest->status === \App\Enums\RequestStatus::Cancelled)
        <div class="alert alert-dark d-flex gap-2 align-items-start">
            <i class="bi bi-slash-circle mt-1"></i>
            <div>
                <strong>Cancelled</strong> by {{ $clearanceRequest->canceller?->name ?? 'a deleted user' }} on {{ $clearanceRequest->cancelled_at?->format('d M Y H:i') }}.
                <div>Reason: {{ $clearanceRequest->cancel_reason }}</div>
            </div>
        </div>
    @endif

    @can('cancel', $clearanceRequest)
        <div class="modal fade" id="cancelModal" tabindex="-1" aria-labelledby="cancelModalLabel" aria-hidden="true">
            <div class="modal-dialog">
                <form method="POST" action="{{ route('requests.cancel', $clearanceRequest) }}" class="modal-content">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title" id="cancelModalLabel">Cancel {{ $clearanceRequest->request_number }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <p class="text-body-secondary">The request stops where it is and leaves every queue. The people who were waiting on it are told. This cannot be undone.</p>
                        <label for="cancel_reason" class="form-label">Reason <span class="text-danger">*</span></label>
                        <textarea name="cancel_reason" id="cancel_reason" rows="3" required minlength="3" maxlength="1000" class="form-control @error('cancel_reason') is-invalid @enderror">{{ old('cancel_reason') }}</textarea>
                        @error('cancel_reason')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Keep the request</button>
                        <button type="submit" class="btn btn-danger"><i class="bi bi-slash-circle me-1"></i> Cancel request</button>
                    </div>
                </form>
            </div>
        </div>
        @error('cancel_reason')
            <script>document.addEventListener('DOMContentLoaded', () => bootstrap.Modal.getOrCreateInstance('#cancelModal').show());</script>
        @enderror
    @endcan

    @if ($clearanceRequest->isDraft())
        <div class="alert alert-secondary d-flex gap-2 align-items-start">
            <i class="bi bi-info-circle mt-1"></i>
            <div>This request is a <strong>draft</strong>. Nobody else is notified until it is submitted to the reporting manager.</div>
        </div>
    @endif

    <div class="row g-4">
        <div class="col-lg-8">
            @can('decide', $clearanceRequest)
                @include('requests._manager_decision_form')
            @endcan

            @if ($clearanceRequest->manager_decided_at)
                @include('requests._manager_decision_summary')
            @endif

            <div class="card mb-4">
                <div class="card-header bg-white fw-semibold"><i class="bi bi-person-vcard me-2"></i>Employee information</div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-4 text-body-secondary fw-normal">Employee ID</dt>
                        <dd class="col-sm-8">{{ $clearanceRequest->employee_code }}</dd>
                        <dt class="col-sm-4 text-body-secondary fw-normal">Employee name</dt>
                        <dd class="col-sm-8">{{ $clearanceRequest->employee_name }}</dd>
                        <dt class="col-sm-4 text-body-secondary fw-normal">Employee department</dt>
                        <dd class="col-sm-8">{{ $clearanceRequest->employee_department }}</dd>
                        <dt class="col-sm-4 text-body-secondary fw-normal">Reporting manager</dt>
                        <dd class="col-sm-8">{{ $clearanceRequest->reportingManager?->name }} <span class="text-body-secondary small">{{ $clearanceRequest->reportingManager?->email }}</span></dd>
                        <dt class="col-sm-4 text-body-secondary fw-normal">Clearance reason</dt>
                        <dd class="col-sm-8 mb-0">{{ $clearanceRequest->clearance_reason->label() }}</dd>
                    </dl>
                </div>
            </div>

            @if ($clearanceRequest->hr_notes)
                <div class="card mb-4">
                    <div class="card-header bg-white fw-semibold"><i class="bi bi-journal-text me-2"></i>Notes</div>
                    <div class="card-body" style="white-space: pre-line;">{{ $clearanceRequest->hr_notes }}</div>
                </div>
            @endif

            @include('requests._workflow', ['clearanceRequest' => $clearanceRequest])
            @include('requests._department_results', ['clearanceRequest' => $clearanceRequest])

            @if ($auditEntries->isNotEmpty())
                <section class="card form-section mt-4">
                    <div class="card-header form-section-header">
                        <span class="form-section-step"><i class="bi bi-journal-text"></i></span>
                        <div>
                            <div class="fw-semibold">Audit log</div>
                            <div class="small text-body-secondary">Everything that happened to this request, newest first</div>
                        </div>
                    </div>
                    @include('admin.audit._entries', ['logs' => $auditEntries, 'showRequest' => false, 'existingRequestIds' => [$clearanceRequest->id]])
                </section>
            @endif
        </div>

        <div class="col-lg-4">
            <div class="card">
                <div class="card-header bg-white fw-semibold"><i class="bi bi-file-earmark-text me-2"></i>Request</div>
                <div class="card-body">
                    <dl class="mb-0">
                        <dt class="text-body-secondary fw-normal small">Request number</dt>
                        <dd class="fw-semibold">{{ $clearanceRequest->request_number }}</dd>
                        <dt class="text-body-secondary fw-normal small">Request date</dt>
                        <dd>{{ $clearanceRequest->request_date->format('d M Y') }}</dd>
                        <dt class="text-body-secondary fw-normal small">Status</dt>
                        <dd><x-status-badge :status="$clearanceRequest->status" /></dd>
                        <dt class="text-body-secondary fw-normal small">Created by</dt>
                        <dd>{{ $clearanceRequest->creator?->name }} <span class="text-body-secondary small">· {{ $clearanceRequest->created_at->format('d M Y H:i') }}</span></dd>
                        @if ($clearanceRequest->submitted_at)
                            <dt class="text-body-secondary fw-normal small">Submitted by</dt>
                            <dd>{{ $clearanceRequest->submitter?->name }} <span class="text-body-secondary small">· {{ $clearanceRequest->submitted_at->format('d M Y H:i') }}</span></dd>
                        @endif
                        @if ($clearanceRequest->updater)
                            <dt class="text-body-secondary fw-normal small">Last edited by</dt>
                            <dd class="mb-0">{{ $clearanceRequest->updater->name }} <span class="text-body-secondary small">· {{ $clearanceRequest->updated_at->format('d M Y H:i') }}</span></dd>
                        @endif
                    </dl>
                </div>
            </div>
        </div>
    </div>
@endsection
