@extends('layouts.app')

@section('title', __('Users'))
@section('header', __('Users'))
@section('subheader', __('System accounts, their roles and status'))

@section('actions')
    <a href="{{ route('admin.users.create') }}" class="btn btn-primary"><i class="bi bi-person-plus me-1"></i> {{ __('New User') }}</a>
@endsection

@section('content')
    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" class="row g-2 align-items-end" data-no-disable>
                <div class="col-lg-5 col-md-12">
                    <label for="q" class="form-label small text-body-secondary mb-1">{{ __('Search') }}</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                        <input type="search" id="q" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control" placeholder="{{ __('Name, email or employee no.') }}">
                    </div>
                </div>
                <div class="col-lg-3 col-md-5">
                    <label for="role" class="form-label small text-body-secondary mb-1">{{ __('Role') }}</label>
                    <select id="role" name="role" class="form-select">
                        <option value="">{{ __('All roles') }}</option>
                        @foreach ($roles as $role)
                            <option value="{{ $role }}" @selected(($filters['role'] ?? '') === $role)>{{ __($role) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-2 col-md-4">
                    <label for="status" class="form-label small text-body-secondary mb-1">{{ __('Status') }}</label>
                    <select id="status" name="status" class="form-select">
                        <option value="">{{ __('All') }}</option>
                        <option value="active" @selected(($filters['status'] ?? '') === 'active')>{{ __('Active') }}</option>
                        <option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>{{ __('Inactive') }}</option>
                    </select>
                </div>
                <div class="col-lg-2 col-md-3 d-flex gap-1">
                    <button type="submit" class="btn btn-outline-primary w-100"><i class="bi bi-funnel me-1"></i>{{ __('Filter') }}</button>
                    @if (array_filter($filters))
                        <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary" title="{{ __('Clear filters') }}"><i class="bi bi-x-lg"></i></a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>{{ __('Name') }}</th>
                        <th>{{ __('Employee No.') }}</th>
                        <th>{{ __('Roles') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th>{{ __('Last sign-in') }}</th>
                        <th class="text-end"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $user)
                        <tr @class(['text-body-secondary' => ! $user->is_active])>
                            <td>
                                <div class="fw-semibold">{{ $user->name }}</div>
                                <div class="small text-body-secondary">{{ $user->email }}@if ($user->job_title) · {{ $user->job_title }}@endif</div>
                            </td>
                            <td>{{ $user->employee_no ?? '—' }}</td>
                            <td>
                                @forelse ($user->roles as $role)
                                    <span class="badge bg-primary-subtle text-primary-emphasis border border-primary-subtle">{{ __($role->name) }}</span>
                                @empty
                                    <span class="small text-body-secondary">{{ __('No role') }}</span>
                                @endforelse
                            </td>
                            <td>
                                @if ($user->is_active)
                                    <span class="badge rounded-pill bg-success-subtle text-success-emphasis border border-success-subtle">{{ __('Active') }}</span>
                                @else
                                    <span class="badge rounded-pill bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle">{{ __('Inactive') }}</span>
                                @endif
                            </td>
                            <td class="small">{{ $user->last_login_at?->diffForHumans() ?? __('Never') }}</td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('admin.users.edit', $user) }}" class="btn btn-sm btn-outline-primary" title="{{ __('Edit') }}"><i class="bi bi-pencil"></i></a>
                                @unless ($user->is(auth()->user()))
                                    <form method="POST" action="{{ route('admin.users.toggle-active', $user) }}" class="d-inline">
                                        @csrf
                                        @method('PATCH')
                                        @if ($user->is_active)
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="{{ __('Deactivate') }}" data-confirm="Deactivate {{ $user->name }}? They will not be able to sign in."><i class="bi bi-person-slash"></i></button>
                                        @else
                                            <button type="submit" class="btn btn-sm btn-outline-success" title="{{ __('Activate') }}"><i class="bi bi-person-check"></i></button>
                                        @endif
                                    </form>
                                @endunless
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-body-secondary py-5">{{ __('No users match these filters.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($users->hasPages())
            <div class="card-footer bg-white">{{ $users->links() }}</div>
        @endif
    </div>
@endsection
