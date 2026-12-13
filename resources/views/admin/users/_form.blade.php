@php
    $roleHelp = [
        \App\Support\Access::ROLE_ADMIN => __('Users, departments, workflow configuration and audit log'),
        \App\Support\Access::ROLE_HR => __('Creates and submits clearance requests, reviews department issues'),
        \App\Support\Access::ROLE_MANAGER => __('Approves or rejects requests for their employees'),
        \App\Support\Access::ROLE_DEPARTMENT => __('Completes clearance items for their department'),
    ];
    $selectedRoles = old('roles', $user->exists ? $user->getRoleNames()->all() : []);
@endphp

<section class="card form-section mb-4">
    <div class="card-header form-section-header">
        <span class="form-section-step">1</span>
        <div>
            <div class="fw-semibold">{{ __('Account details') }}</div>
            <div class="small text-body-secondary">{{ __('Who this person is and how they sign in') }}</div>
        </div>
    </div>
    <div class="card-body row g-3">
        <div class="col-md-6">
            <label for="name" class="form-label">{{ __('Full name') }} <span class="text-danger">*</span></label>
            <input id="name" name="name" value="{{ old('name', $user->name) }}" class="form-control @error('name') is-invalid @enderror" required maxlength="150">
            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-6">
            <label for="email" class="form-label">{{ __('Email') }} <span class="text-danger">*</span></label>
            <input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" class="form-control @error('email') is-invalid @enderror" required maxlength="190">
            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-6">
            <label for="employee_no" class="form-label">{{ __('Employee no.') }}</label>
            <input id="employee_no" name="employee_no" value="{{ old('employee_no', $user->employee_no) }}" class="form-control @error('employee_no') is-invalid @enderror" maxlength="50">
            @error('employee_no')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-6">
            <label for="job_title" class="form-label">{{ __('Job title') }}</label>
            <input id="job_title" name="job_title" value="{{ old('job_title', $user->job_title) }}" class="form-control @error('job_title') is-invalid @enderror" maxlength="150">
            @error('job_title')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-6">
            <label for="password" class="form-label">{{ __('Password') }} @unless ($user->exists)<span class="text-danger">*</span>@endunless</label>
            <input id="password" type="password" name="password" autocomplete="new-password" class="form-control @error('password') is-invalid @enderror" @unless ($user->exists) required @endunless>
            @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
            <div class="form-text">{{ __('At least 8 characters.') }}@if ($user->exists) {{ __('Leave blank to keep the current password.') }}@endif</div>
        </div>
        <div class="col-md-6">
            <label for="password_confirmation" class="form-label">{{ __('Confirm password') }}</label>
            <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" class="form-control">
        </div>
        <div class="col-12">
            <input type="hidden" name="is_active" value="0">
            <div class="form-check form-switch">
                <input class="form-check-input @error('is_active') is-invalid @enderror" type="checkbox" role="switch" id="is_active" name="is_active" value="1" @checked(old('is_active', $user->is_active))>
                <label class="form-check-label" for="is_active">{{ __('Active — the user can sign in') }}</label>
                @error('is_active')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
        </div>
    </div>
</section>

<section class="card form-section mb-4">
    <div class="card-header form-section-header">
        <span class="form-section-step">2</span>
        <div>
            <div class="fw-semibold">{{ __('Roles') }}</div>
            <div class="small text-body-secondary">{{ __('A user can hold more than one role') }}</div>
        </div>
    </div>
    <div class="card-body">
        <div class="row g-3">
            @foreach ($roles as $role)
                <div class="col-md-6">
                    <input type="checkbox" class="btn-check" name="roles[]" id="role_{{ $loop->index }}" value="{{ $role }}" autocomplete="off" @checked(in_array($role, $selectedRoles, true))>
                    <label class="btn reason-option role-option w-100 text-start" for="role_{{ $loop->index }}">
                        <span class="fw-semibold">{{ __($role) }}</span>
                        <span class="small text-body-secondary fw-normal">{{ $roleHelp[$role] ?? '' }}</span>
                    </label>
                </div>
            @endforeach
        </div>
        @error('roles')<div class="small text-danger mt-2">{{ $message }}</div>@enderror
    </div>
</section>

<div class="form-actions d-flex flex-wrap justify-content-end align-items-center gap-2">
    <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary px-4">{{ __('Cancel') }}</a>
    <button type="submit" class="btn btn-primary px-4"><i class="bi bi-save me-1"></i> {{ __('Save user') }}</button>
</div>
