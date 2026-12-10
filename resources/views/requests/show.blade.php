@extends('layouts.app')

@section('title', $clearanceRequest->request_number)
@section('header')
    {{ $clearanceRequest->request_number }}
    <x-status-badge :status="$clearanceRequest->status" class="align-middle fs-6 ms-2" />
@endsection
@section('subheader', $clearanceRequest->employee_name . ' · ' . $clearanceRequest->clearance_reason->label())

@section('actions')
    <a href="{{ route('requests.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Back</a>
    @can('update', $clearanceRequest)
        <a href="{{ route('requests.edit', $clearanceRequest) }}" class="btn btn-outline-primary"><i class="bi bi-pencil me-1"></i> Edit</a>
        <button type="button" class="btn btn-primary" disabled title="Submitting is added in T09">
            <i class="bi bi-send me-1"></i> Submit to manager
        </button>
    @endcan
@endsection

@section('content')
    @if ($clearanceRequest->isDraft())
        <div class="alert alert-secondary d-flex gap-2 align-items-start">
            <i class="bi bi-info-circle mt-1"></i>
            <div>This request is a <strong>draft</strong>. Nobody else is notified until it is submitted to the reporting manager.</div>
        </div>
    @endif

    <div class="row g-4">
        <div class="col-lg-8">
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

            <div class="card">
                <div class="card-header bg-white fw-semibold"><i class="bi bi-diagram-3 me-2"></i>Workflow</div>
                <div class="card-body text-body-secondary">
                    The manager approval and department clearance timeline will appear here after the request is submitted.
                </div>
            </div>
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
