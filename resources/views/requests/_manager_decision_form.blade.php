{{-- Reporting manager's decision. Shown only to the manager the request is waiting for. --}}
@php($oldHandover = old('handover'))
<section class="card form-section decision-card mb-4" id="decision">
    <div class="card-header form-section-header">
        <span class="form-section-step"><i class="bi bi-person-check"></i></span>
        <div>
            <div class="fw-semibold">{{ __('Your decision') }}</div>
            <div class="small text-body-secondary">{{ __('This request is waiting for your approval as the reporting manager') }}</div>
        </div>
    </div>
    <form method="POST" action="{{ route('requests.manager-decision', $clearanceRequest) }}" novalidate>
        @csrf
        <div class="card-body">
            @error('decision')<div class="alert alert-danger py-2">{{ $message }}</div>@enderror
            <label class="form-label d-block">{{ __('Has the employee completed the handover?') }} <span class="text-danger">*</span></label>
            <div class="row g-3 mb-1" role="radiogroup" aria-label="{{ __('Handover') }}">
                <div class="col-6">
                    <input type="radio" class="btn-check" name="handover" id="handover_yes" value="yes" @checked($oldHandover === 'yes')>
                    <label @class(['btn reason-option w-100', 'is-invalid' => $errors->has('handover')]) for="handover_yes">
                        <i class="bi bi-check-circle"></i><span>{{ __('Yes, handover done') }}</span>
                    </label>
                </div>
                <div class="col-6">
                    <input type="radio" class="btn-check" name="handover" id="handover_no" value="no" @checked($oldHandover === 'no')>
                    <label @class(['btn reason-option w-100', 'is-invalid' => $errors->has('handover')]) for="handover_no">
                        <i class="bi bi-x-circle"></i><span>{{ __('No, not completed') }}</span>
                    </label>
                </div>
            </div>
            @error('handover')<div class="small text-danger mb-2">{{ $message }}</div>@enderror

            <label for="comment" class="form-label mt-3">{{ __('Comment') }} <span class="text-body-secondary small fw-normal">{{ __('(required to reject, or when handover is No)') }}</span></label>
            <textarea id="comment" name="comment" rows="3" maxlength="2000" class="form-control @error('comment') is-invalid @enderror"
                      placeholder="{{ __('e.g. Handover of client files to Sara is complete.') }}">{{ old('comment') }}</textarea>
            @error('comment')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="card-footer bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="small text-body-secondary">
                <i class="bi bi-info-circle me-1"></i>
                {{ __('Approving sends the request to :department.', ['department' => $clearanceRequest->tasks->first()?->department_label ?? __('the first department')]) }}
            </div>
            <div class="d-flex gap-2">
                <button type="submit" name="decision" value="reject" class="btn btn-outline-danger px-4"
                        data-confirm="{{ __('Reject :number? The clearance will stop here.', ['number' => $clearanceRequest->request_number]) }}">
                    <i class="bi bi-x-lg me-1"></i> {{ __('Reject') }}
                </button>
                <button type="submit" name="decision" value="approve" class="btn btn-success px-4"
                        data-confirm="{{ __('Approve :number and send it to the departments?', ['number' => $clearanceRequest->request_number]) }}">
                    <i class="bi bi-check-lg me-1"></i> {{ __('Approve') }}
                </button>
            </div>
        </div>
    </form>
</section>
