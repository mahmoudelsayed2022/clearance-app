@extends('layouts.app')

@section('title', __('Departments'))
@section('header', __('Departments'))
@section('subheader', __('Departments that sign off clearance requests, and their clearance items'))

@section('actions')
    <a href="{{ route('admin.departments.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> {{ __('New Department') }}</a>
@endsection

@section('content')
    <div class="row g-4">
        @forelse ($departments as $department)
            <div class="col-md-6 col-xl-4">
                <div @class(['card form-section h-100', 'opacity-75' => ! $department->is_active])>
                    <div class="card-header form-section-header justify-content-between">
                        <div class="d-flex align-items-center gap-3">
                            <span class="form-section-step"><i class="bi bi-building"></i></span>
                            <div>
                                <div class="fw-semibold">{{ $department->label }}</div>
                                <div class="small text-body-secondary">{{ __('Code') }} {{ $department->code }}</div>
                            </div>
                        </div>
                        @if ($department->is_active)
                            <span class="badge rounded-pill bg-success-subtle text-success-emphasis border border-success-subtle">{{ __('Active') }}</span>
                        @else
                            <span class="badge rounded-pill bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle">{{ __('Inactive') }}</span>
                        @endif
                    </div>
                    <div class="card-body d-flex flex-column">
                        <div class="small mb-2">
                            <i class="bi bi-person-check me-1"></i>
                            @if ($department->manager)
                                {{ __('Manager') }}: <strong>{{ $department->manager->name }}</strong>
                            @else
                                <span class="text-danger">{{ __('No manager set') }}</span>
                            @endif
                        </div>
                        <p class="text-body-secondary small flex-grow-1 mb-3">{{ $department->description ?: __('No description.') }}</p>
                        <div class="d-flex align-items-center justify-content-between">
                            <div class="small">
                                <i class="bi bi-list-check me-1"></i>
                                {{ trans_choice(':count active item|:count active items', $department->active_items_count) }}
                                @if ($department->items_count > $department->active_items_count)
                                    <span class="text-body-secondary">({{ __(':count inactive', ['count' => $department->items_count - $department->active_items_count]) }})</span>
                                @endif
                            </div>
                            <a href="{{ route('admin.departments.edit', $department) }}" class="btn btn-sm btn-outline-primary">{{ __('Manage') }} <i class="bi bi-arrow-right ms-1"></i></a>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="card"><div class="card-body text-center text-body-secondary py-5">{{ __('No departments yet.') }}</div></div>
            </div>
        @endforelse
    </div>
@endsection
