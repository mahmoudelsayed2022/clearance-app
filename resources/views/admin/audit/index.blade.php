@extends('layouts.app')

@section('title', __('Audit Log'))
@section('header', __('Audit Log'))
@section('subheader', __('Every change in the system, who made it and when. Entries cannot be edited or deleted.'))

@section('content')
    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" class="row g-2 align-items-end" data-no-disable>
                <div class="col-lg-3 col-md-6">
                    <label for="q" class="form-label small text-body-secondary mb-1">{{ __('Search') }}</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                        <input type="search" id="q" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control" placeholder="{{ __('Request no., user or text') }}">
                    </div>
                </div>
                <div class="col-lg-2 col-md-6">
                    <label for="area" class="form-label small text-body-secondary mb-1">{{ __('Area') }}</label>
                    <select id="area" name="area" class="form-select">
                        <option value="">{{ __('All areas') }}</option>
                        @foreach ($areas as $key => $label)
                            <option value="{{ $key }}" @selected(($filters['area'] ?? '') === $key)>{{ __($label) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-2 col-md-4">
                    <label for="user" class="form-label small text-body-secondary mb-1">{{ __('User') }}</label>
                    <select id="user" name="user" class="form-select">
                        <option value="">{{ __('Everyone') }}</option>
                        @foreach ($users as $u)
                            <option value="{{ $u->id }}" @selected((string) ($filters['user'] ?? '') === (string) $u->id)>{{ $u->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-2 col-md-4">
                    <label for="from" class="form-label small text-body-secondary mb-1">{{ __('From') }}</label>
                    <input type="date" id="from" name="from" value="{{ $filters['from'] ?? '' }}" class="form-control">
                </div>
                <div class="col-lg-2 col-md-4">
                    <label for="to" class="form-label small text-body-secondary mb-1">{{ __('To') }}</label>
                    <input type="date" id="to" name="to" value="{{ $filters['to'] ?? '' }}" class="form-control @error('to') is-invalid @enderror">
                </div>
                <div class="col-lg-1 d-flex gap-1">
                    <button type="submit" class="btn btn-outline-primary w-100" title="{{ __('Apply filters') }}"><i class="bi bi-funnel"></i></button>
                    @if (array_filter($filters))
                        <a href="{{ route('admin.audit.index') }}" class="btn btn-outline-secondary" title="{{ __('Clear filters') }}"><i class="bi bi-x-lg"></i></a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        @include('admin.audit._entries', ['logs' => $logs, 'showRequest' => true, 'existingRequestIds' => $existingRequestIds])
        @if ($logs->hasPages())
            <div class="card-footer bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="small text-body-secondary">{{ __('Showing :from–:to of :total', ['from' => $logs->firstItem(), 'to' => $logs->lastItem(), 'total' => $logs->total()]) }}</div>
                {{ $logs->links() }}
            </div>
        @endif
    </div>
@endsection
