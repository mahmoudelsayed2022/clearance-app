{{-- Recorded reporting manager decision. --}}
@php($approved = $clearanceRequest->manager_decision === 'approved')
<section class="card form-section mb-4">
    <div class="card-header form-section-header justify-content-between">
        <div class="d-flex align-items-center gap-3">
            <span class="form-section-step"><i class="bi bi-person-check"></i></span>
            <div>
                <div class="fw-semibold">{{ __('Reporting manager approval') }}</div>
                <div class="small text-body-secondary">{{ $clearanceRequest->managerDecider?->name }} · {{ $clearanceRequest->manager_decided_at->translatedFormat('d M Y H:i') }}</div>
            </div>
        </div>
        @if ($approved)
            <span class="badge rounded-pill bg-success-subtle text-success-emphasis border border-success-subtle fs-6"><i class="bi bi-check-lg me-1"></i>{{ __('Approved') }}</span>
        @else
            <span class="badge rounded-pill bg-danger-subtle text-danger-emphasis border border-danger-subtle fs-6"><i class="bi bi-x-lg me-1"></i>{{ __('Rejected') }}</span>
        @endif
    </div>
    <div class="card-body">
        <dl class="row mb-0">
            <dt class="col-sm-4 text-body-secondary fw-normal">{{ __('Handover') }}</dt>
            <dd class="col-sm-8">
                @if ($clearanceRequest->manager_handover === true)
                    <span class="text-success fw-semibold"><i class="bi bi-check-circle me-1"></i>{{ __('Yes') }}</span>
                @elseif ($clearanceRequest->manager_handover === false)
                    <span class="text-danger fw-semibold"><i class="bi bi-x-circle me-1"></i>{{ __('No') }}</span>
                @else
                    <span class="text-body-secondary">{{ __('Not stated') }}</span>
                @endif
            </dd>
            <dt class="col-sm-4 text-body-secondary fw-normal">{{ __('Comment') }}</dt>
            <dd class="col-sm-8 mb-0" style="white-space: pre-line;">{{ $clearanceRequest->manager_comment ?: '—' }}</dd>
        </dl>
    </div>
</section>
