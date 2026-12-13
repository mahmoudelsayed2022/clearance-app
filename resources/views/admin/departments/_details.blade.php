<section class="card form-section mb-4">
    <div class="card-header form-section-header">
        <span class="form-section-step">1</span>
        <div>
            <div class="fw-semibold">{{ __('Department details') }}</div>
            <div class="small text-body-secondary">{{ __('Name and short code shown on requests') }}</div>
        </div>
    </div>
    <div class="card-body row g-3">
        <div class="col-md-3">
            <label for="code" class="form-label">{{ __('Code') }} <span class="text-danger">*</span></label>
            <input id="code" name="code" value="{{ old('code', $department->code) }}" maxlength="30" class="form-control text-uppercase @error('code') is-invalid @enderror" placeholder="{{ __('e.g. IT') }}" required>
            @error('code')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-9">
            <label for="name" class="form-label">{{ __('Name (English)') }} <span class="text-danger">*</span></label>
            <input id="name" name="name" value="{{ old('name', $department->name) }}" maxlength="150" dir="ltr" class="form-control @error('name') is-invalid @enderror" placeholder="e.g. IT Department" required>
            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-9 offset-md-3">
            <label for="name_ar" class="form-label">{{ __('Name (Arabic)') }}</label>
            <input id="name_ar" name="name_ar" value="{{ old('name_ar', $department->name_ar) }}" maxlength="150" dir="rtl" lang="ar" class="form-control @error('name_ar') is-invalid @enderror" placeholder="مثال: إدارة تقنية المعلومات">
            @error('name_ar')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-6">
            <label for="manager_id" class="form-label">{{ __('Department manager') }}</label>
            <select id="manager_id" name="manager_id" data-searchable data-placeholder="{{ __('Search managers') }}"
                    class="form-select @error('manager_id') is-invalid @enderror">
                <option value="">{{ __('No manager') }}</option>
                @foreach ($managers as $manager)
                    <option value="{{ $manager->id }}" @selected((string) old('manager_id', $department->manager_id) === (string) $manager->id)>{{ $manager->name }} ({{ $manager->email }})</option>
                @endforeach
            </select>
            @error('manager_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            <div class="form-text">{{ __('Clearance requests for this department\'s employees go to this manager first. Only users with the Reporting Manager role are listed.') }}</div>
        </div>
        <div class="col-md-6">
            <label for="description" class="form-label">{{ __('Description') }}</label>
            <textarea id="description" name="description" rows="2" maxlength="500" class="form-control @error('description') is-invalid @enderror">{{ old('description', $department->description) }}</textarea>
            @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-12">
            <input type="hidden" name="is_active" value="0">
            <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1" @checked(old('is_active', $department->is_active))>
                <label class="form-check-label" for="is_active">{{ __('Active — inactive departments are skipped for new requests') }}</label>
            </div>
        </div>
    </div>
    <div class="card-footer bg-white d-flex justify-content-end gap-2">
        <a href="{{ route('admin.departments.index') }}" class="btn btn-outline-secondary px-4">{{ __('Back') }}</a>
        <button type="submit" class="btn btn-primary px-4"><i class="bi bi-save me-1"></i> {{ __('Save department') }}</button>
    </div>
</section>
