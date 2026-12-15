{{-- Shared fields for creating and editing a draft clearance request. Single full-width column, sections stacked. --}}
@php
    $reasonIcons = [
        'resignation' => 'box-arrow-right',
        'termination' => 'x-octagon',
        'retirement' => 'sunset',
        'internal_transfer' => 'arrow-left-right',
        'contract_end' => 'calendar-x',
    ];
    $selectedReason = old('clearance_reason', $clearanceRequest->clearance_reason?->value);
@endphp

<div class="request-form">
    {{-- 1. Request details --}}
    <section class="card form-section mb-4">
        <div class="card-header form-section-header">
            <span class="form-section-step">1</span>
            <div>
                <div class="fw-semibold">{{ __('Request details') }}</div>
                <div class="small text-body-secondary">{{ __('Number, date and reason for the clearance') }}</div>
            </div>
        </div>
        <div class="card-body">
            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <label class="form-label">{{ __('Request number') }}</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-hash"></i></span>
                        <input class="form-control" value="{{ $clearanceRequest->request_number ?? __('Assigned automatically when saved') }}" disabled>
                    </div>
                </div>
                <div class="col-md-6">
                    <label for="request_date" class="form-label">{{ __('Request date') }} <span class="text-danger">*</span></label>
                    <div class="input-group has-validation">
                        <span class="input-group-text"><i class="bi bi-calendar-event"></i></span>
                        <input type="date" id="request_date" name="request_date" max="{{ now()->toDateString() }}"
                               value="{{ old('request_date', optional($clearanceRequest->request_date)->toDateString()) }}"
                               class="form-control @error('request_date') is-invalid @enderror" required>
                        @error('request_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
            </div>

            <label class="form-label d-block">{{ __('Clearance reason') }} <span class="text-danger">*</span></label>
            <div class="row g-3" role="radiogroup" aria-label="{{ __('Clearance reason') }}">
                @foreach ($reasons as $reason)
                    <div class="col-6 col-md">
                        <input type="radio" class="btn-check" name="clearance_reason" id="reason_{{ $reason->value }}"
                               value="{{ $reason->value }}" autocomplete="off" @checked($selectedReason === $reason->value)>
                        <label @class(['btn reason-option w-100', 'is-invalid' => $errors->has('clearance_reason')]) for="reason_{{ $reason->value }}">
                            <i class="bi bi-{{ $reasonIcons[$reason->value] ?? 'circle' }}"></i>
                            <span>{{ $reason->label() }}</span>
                        </label>
                    </div>
                @endforeach
            </div>
            @error('clearance_reason')<div class="small text-danger mt-2">{{ $message }}</div>@enderror
        </div>
    </section>

    {{-- 2. Employee information --}}
    <section class="card form-section mb-4">
        <div class="card-header form-section-header">
            <span class="form-section-step">2</span>
            <div>
                <div class="fw-semibold">{{ __('Employee information') }}</div>
                <div class="small text-body-secondary">{{ __('The employee being cleared and their reporting manager') }}</div>
            </div>
        </div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-4">
                    <label for="employee_code" class="form-label">{{ __('Employee ID') }} <span class="text-danger">*</span></label>
                    <input id="employee_code" name="employee_code" value="{{ old('employee_code', $clearanceRequest->employee_code) }}" maxlength="50"
                           class="form-control @error('employee_code') is-invalid @enderror" placeholder="{{ __('e.g. EMP-1001') }}" required>
                    @error('employee_code')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-8">
                    <label for="employee_name" class="form-label">{{ __('Employee name') }} <span class="text-danger">*</span></label>
                    <input id="employee_name" name="employee_name" value="{{ old('employee_name', $clearanceRequest->employee_name) }}" maxlength="150"
                           class="form-control @error('employee_name') is-invalid @enderror" placeholder="{{ __('Full name') }}" required>
                    @error('employee_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                @php($selectedDepartment = (string) old('employee_department_id', $clearanceRequest->employee_department_id))
                <div class="col-md-6">
                    <label for="employee_department_id" class="form-label">{{ __('Employee department') }} <span class="text-danger">*</span></label>
                    <select id="employee_department_id" name="employee_department_id" data-searchable data-placeholder="{{ __('Search departments') }}"
                            class="form-select @error('employee_department_id') is-invalid @enderror" required>
                        <option value="">{{ __('Select a department') }}</option>
                        @foreach ($departments as $department)
                            <option value="{{ $department->id }}" @selected($selectedDepartment === (string) $department->id)
                                    data-manager="{{ $department->manager?->is_active ? $department->manager->name : '' }}"
                                    data-manager-email="{{ $department->manager?->is_active ? $department->manager->email : '' }}">
                                {{ $department->label }} ({{ $department->code }})
                            </option>
                        @endforeach
                    </select>
                    @error('employee_department_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label">{{ __('Reporting manager') }}</label>
                    <div id="managerPreview" class="manager-preview" aria-live="polite">
                        <i class="bi bi-person-check"></i>
                        <div>
                            <div class="fw-semibold" data-manager-name>—</div>
                            <div class="small text-body-secondary" data-manager-hint>{{ __('Set automatically from the department') }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- 3. Notes --}}
    <section class="card form-section mb-4">
        <div class="card-header form-section-header">
            <span class="form-section-step">3</span>
            <div>
                <div class="fw-semibold">{{ __('Notes') }} <span class="fw-normal text-body-secondary small">{{ __('(optional)') }}</span></div>
                <div class="small text-body-secondary">{{ __('Anything the reporting manager and departments should know') }}</div>
            </div>
        </div>
        <div class="card-body">
            <label for="hr_notes" class="form-label visually-hidden">{{ __('Notes') }}</label>
            <textarea id="hr_notes" name="hr_notes" rows="4" maxlength="2000" placeholder="{{ __('e.g. Last working day, handover contact…') }}"
                      class="form-control @error('hr_notes') is-invalid @enderror">{{ old('hr_notes', $clearanceRequest->hr_notes) }}</textarea>
            @error('hr_notes')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
    </section>

    {{-- Actions --}}
    <div class="form-actions d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="small text-body-secondary">
            <i class="bi bi-info-circle me-1"></i> {{ __('Saved as a draft. Nobody is notified until you submit it.') }}
        </div>
        <div class="d-flex gap-2">
            <a href="{{ $cancelUrl }}" class="btn btn-outline-secondary px-4">{{ __('Cancel') }}</a>
            <button type="submit" class="btn btn-primary px-4"><i class="bi bi-save me-1"></i> {{ __('Save draft') }}</button>
        </div>
    </div>
</div>

@push('scripts')
<script type="module">
    // Show the department's manager as soon as a department is picked.
    const select = document.getElementById('employee_department_id');
    const preview = document.getElementById('managerPreview');
    const update = () => {
        const option = select.selectedOptions[0];
        const name = option?.value ? option.dataset.manager : '';
        const hasDepartment = Boolean(option?.value);
        preview.querySelector('[data-manager-name]').textContent = name || '—';
        preview.querySelector('[data-manager-hint]').textContent = !hasDepartment
            ? @js(__('Set automatically from the department'))
            : (name ? option.dataset.managerEmail : @js(__('This department has no manager yet. Ask the administrator to set one.')));
        preview.classList.toggle('is-set', Boolean(name));
        preview.classList.toggle('is-missing', hasDepartment && !name);
    };
    select.addEventListener('change', update);
    update();
</script>
@endpush
