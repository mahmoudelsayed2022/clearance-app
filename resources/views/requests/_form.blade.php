{{-- Shared fields for creating and editing a draft clearance request. --}}
<div class="row g-4">
    <div class="col-lg-8">
        <div class="card mb-4">
            <div class="card-header bg-white fw-semibold"><i class="bi bi-person-vcard me-2"></i>Employee information</div>
            <div class="card-body row g-3">
                <div class="col-md-4">
                    <label for="employee_code" class="form-label">Employee ID <span class="text-danger">*</span></label>
                    <input id="employee_code" name="employee_code" value="{{ old('employee_code', $clearanceRequest->employee_code) }}" maxlength="50"
                           class="form-control @error('employee_code') is-invalid @enderror" required>
                    @error('employee_code')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-8">
                    <label for="employee_name" class="form-label">Employee name <span class="text-danger">*</span></label>
                    <input id="employee_name" name="employee_name" value="{{ old('employee_name', $clearanceRequest->employee_name) }}" maxlength="150"
                           class="form-control @error('employee_name') is-invalid @enderror" required>
                    @error('employee_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label for="employee_department" class="form-label">Employee department <span class="text-danger">*</span></label>
                    <input id="employee_department" name="employee_department" value="{{ old('employee_department', $clearanceRequest->employee_department) }}" maxlength="150"
                           class="form-control @error('employee_department') is-invalid @enderror" required>
                    @error('employee_department')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label for="reporting_manager_id" class="form-label">Reporting manager <span class="text-danger">*</span></label>
                    <select id="reporting_manager_id" name="reporting_manager_id" data-searchable data-placeholder="Search by name or email"
                            class="form-select @error('reporting_manager_id') is-invalid @enderror" required>
                        <option value="">Select a manager</option>
                        @foreach ($managers as $manager)
                            <option value="{{ $manager->id }}" @selected((string) old('reporting_manager_id', $clearanceRequest->reporting_manager_id) === (string) $manager->id)>
                                {{ $manager->name }} ({{ $manager->email }})
                            </option>
                        @endforeach
                    </select>
                    @error('reporting_manager_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    @if ($managers->isEmpty())
                        <div class="form-text text-danger">No active users have the Reporting Manager role yet. Ask the administrator to assign it.</div>
                    @endif
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header bg-white fw-semibold"><i class="bi bi-journal-text me-2"></i>Notes</div>
            <div class="card-body">
                <label for="hr_notes" class="form-label visually-hidden">Notes</label>
                <textarea id="hr_notes" name="hr_notes" rows="3" maxlength="2000" placeholder="Optional notes for the reporting manager and departments"
                          class="form-control @error('hr_notes') is-invalid @enderror">{{ old('hr_notes', $clearanceRequest->hr_notes) }}</textarea>
                @error('hr_notes')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card">
            <div class="card-header bg-white fw-semibold"><i class="bi bi-file-earmark-text me-2"></i>Request</div>
            <div class="card-body">
                <div class="mb-3">
                    <label class="form-label">Request number</label>
                    <input class="form-control" value="{{ $clearanceRequest->request_number ?? 'Assigned when saved' }}" disabled>
                </div>
                <div class="mb-3">
                    <label for="request_date" class="form-label">Request date <span class="text-danger">*</span></label>
                    <input type="date" id="request_date" name="request_date" max="{{ now()->toDateString() }}"
                           value="{{ old('request_date', optional($clearanceRequest->request_date)->toDateString()) }}"
                           class="form-control @error('request_date') is-invalid @enderror" required>
                    @error('request_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div>
                    <label class="form-label d-block">Clearance reason <span class="text-danger">*</span></label>
                    @foreach ($reasons as $reason)
                        <div class="form-check">
                            <input class="form-check-input @error('clearance_reason') is-invalid @enderror" type="radio" name="clearance_reason"
                                   id="reason_{{ $reason->value }}" value="{{ $reason->value }}"
                                   @checked(old('clearance_reason', $clearanceRequest->clearance_reason?->value) === $reason->value)>
                            <label class="form-check-label" for="reason_{{ $reason->value }}">{{ $reason->label() }}</label>
                        </div>
                    @endforeach
                    @error('clearance_reason')<div class="small text-danger mt-1">{{ $message }}</div>@enderror
                </div>
            </div>
            <div class="card-footer bg-white d-grid gap-2">
                <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> Save draft</button>
                <a href="{{ $cancelUrl }}" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </div>
    </div>
</div>
