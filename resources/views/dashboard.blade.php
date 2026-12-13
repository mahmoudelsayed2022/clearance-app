@extends('layouts.app')

@section('title', __('Dashboard'))
@section('header', __('Dashboard'))
@section('subheader', __('Welcome back, :name', ['name' => auth()->user()->name]))

@section('content')
    @foreach ($cards as $card)
        <a href="{{ $card['route'] }}" @class(['card awaiting-card text-decoration-none mb-3', 'has-items' => $card['count'] > 0])>
            <div class="card-body d-flex align-items-center gap-3">
                <div class="awaiting-icon"><i class="bi bi-{{ $card['icon'] }}"></i></div>
                <div class="flex-grow-1">
                    <div class="fw-semibold fs-5">{{ $card['title'] }}</div>
                    <div class="small text-body-secondary">{{ $card['hint'] }}</div>
                </div>
                <i class="bi bi-arrow-right fs-4"></i>
            </div>
        </a>
    @endforeach

    {{-- Status tiles: each one filters the table below. --}}
    <div class="row g-3 mb-4 stat-tiles">
        @foreach ($tiles as $tile)
            @php $active = ($filters['status'] ?? null) === $tile['status']?->value; @endphp
            <div class="col-6 col-md-4 col-xl">
                <a href="{{ route('dashboard', $tile['status'] ? ['status' => $tile['status']->value] : []) }}#requests"
                   @class(['card stat-card h-100 text-decoration-none', 'is-active' => $active])>
                    <div class="card-body">
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <span class="stat-icon bg-{{ $tile['color'] }}-subtle text-{{ $tile['color'] }}-emphasis"><i class="bi bi-{{ $tile['icon'] }}"></i></span>
                            <span class="small text-body-secondary lh-sm">{{ $tile['label'] }}</span>
                        </div>
                        <div class="stat-value">{{ number_format($tile['count']) }}</div>
                    </div>
                </a>
            </div>
        @endforeach
    </div>

    {{-- Department statistics --}}
    <div class="card mb-4">
        <div class="card-header bg-white d-flex align-items-center justify-content-between">
            <span class="fw-semibold"><i class="bi bi-diagram-3 me-1"></i> {{ __('Department clearance') }}</span>
            <span class="small text-body-secondary d-none d-md-flex gap-3 legend">
                <span><i class="legend-dot seg-cleared"></i>{{ __('Cleared') }}</span>
                <span><i class="legend-dot seg-working"></i>{{ __('Working on it') }}</span>
                <span><i class="legend-dot seg-hr"></i>{{ __('Issue with HR') }}</span>
                <span><i class="legend-dot seg-upcoming"></i>{{ __('Not their turn yet') }}</span>
            </span>
        </div>
        @if ($departments->isEmpty())
            <div class="card-body text-center text-body-secondary py-4">{{ __('No department has received a clearance yet.') }}</div>
        @else
            <div class="table-responsive">
                <table class="table align-middle mb-0 dept-stats">
                    <thead>
                        <tr>
                            <th>{{ __('Department') }}</th>
                            <th class="text-end">{{ __('Working on it') }}</th>
                            <th class="text-end">{{ __('Issue with HR') }}</th>
                            <th class="text-end">{{ __('Cleared') }}</th>
                            <th class="text-end">{{ __('Not yet') }}</th>
                            <th style="width: 32%">{{ __('Progress') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($departments as $d)
                            <tr>
                                <td class="fw-semibold">{{ $d->department_label }}</td>
                                <td class="text-end">{{ $d->working }}</td>
                                <td class="text-end">{{ $d->with_hr }}</td>
                                <td class="text-end">{{ $d->cleared }}</td>
                                <td class="text-end">{{ $d->upcoming }}</td>
                                <td>
                                    <div class="stack-bar" role="img" aria-label="{{ $d->department_label }}: {{ $d->cleared }} cleared, {{ $d->working }} working, {{ $d->with_hr }} with HR, {{ $d->upcoming }} not yet, of {{ $d->total }}">
                                        @foreach (['cleared' => $d->cleared, 'working' => $d->working, 'hr' => $d->with_hr, 'upcoming' => $d->upcoming] as $seg => $n)
                                            @if ($n > 0)
                                                <span class="seg seg-{{ $seg }}" style="width: {{ $n / $d->total * 100 }}%" title="{{ __(['cleared' => 'Cleared', 'working' => 'Working on it', 'hr' => 'Issue with HR', 'upcoming' => 'Not their turn yet'][$seg]) }}: {{ $n }}"></span>
                                            @endif
                                        @endforeach
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    {{-- Requests --}}
    <div class="card" id="requests">
        <div class="card-header bg-white">
            <form method="GET" action="{{ route('dashboard') }}#requests" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label small mb-1" for="q">{{ __('Search') }}</label>
                    <input type="search" class="form-control" id="q" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="{{ __('Request no., employee code or name') }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label small mb-1" for="status">{{ __('Status') }}</label>
                    <select class="form-select" id="status" name="status">
                        <option value="">{{ __('All statuses') }}</option>
                        @foreach ($statuses as $s)
                            <option value="{{ $s->value }}" @selected(($filters['status'] ?? '') === $s->value)>{{ $s->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small mb-1" for="from">{{ __('From') }}</label>
                    <input type="date" class="form-control" id="from" name="from" value="{{ $filters['from'] ?? '' }}">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small mb-1" for="to">{{ __('To') }}</label>
                    <input type="date" class="form-control" id="to" name="to" value="{{ $filters['to'] ?? '' }}">
                </div>
                <div class="col-md-1 d-flex gap-1">
                    <button class="btn btn-primary flex-grow-1" type="submit" aria-label="{{ __('Filter') }}"><i class="bi bi-funnel"></i></button>
                    @if (array_filter($filters))
                        <a href="{{ route('dashboard') }}#requests" class="btn btn-outline-secondary" aria-label="{{ __('Clear filters') }}"><i class="bi bi-x-lg"></i></a>
                    @endif
                </div>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>{{ __('Request No.') }}</th>
                        <th>{{ __('Employee') }}</th>
                        <th>{{ __('Date') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th>{{ __('Current department') }}</th>
                        <th style="width: 18%">{{ __('Workflow progress') }}</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($requests as $r)
                        @php
                            $total = $r->tasks->count();
                            $done = $r->tasks->where('status', \App\Enums\TaskStatus::Approved)->count();
                        @endphp
                        <tr>
                            <td class="fw-semibold text-nowrap">{{ $r->request_number }}</td>
                            <td>{{ $r->employee_name }}<div class="small text-body-secondary">{{ $r->employee_code }}</div></td>
                            <td class="text-nowrap">{{ $r->request_date?->translatedFormat('d M Y') }}</td>
                            <td><x-status-badge :status="$r->status" /></td>
                            <td>
                                @if ($r->status === \App\Enums\RequestStatus::PendingManagerApproval)
                                    <span class="text-body-secondary">{{ __('Reporting manager') }}</span>
                                @elseif ($r->currentTask && ! $r->status->isFinal())
                                    {{ $r->currentTask->department_label }}
                                @else
                                    <span class="text-body-secondary">&mdash;</span>
                                @endif
                            </td>
                            <td>
                                @if ($total > 0)
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="progress flex-grow-1" style="height: 8px" role="progressbar" aria-valuenow="{{ $done }}" aria-valuemin="0" aria-valuemax="{{ $total }}" aria-label="{{ $done }} of {{ $total }} departments cleared">
                                            <div class="progress-bar" style="width: {{ $done / $total * 100 }}%"></div>
                                        </div>
                                        <span class="small text-body-secondary text-nowrap">{{ $done }}/{{ $total }}</span>
                                    </div>
                                @else
                                    <span class="small text-body-secondary">{{ __('Not submitted') }}</span>
                                @endif
                            </td>
                            <td class="text-end"><a href="{{ route('requests.show', $r) }}" class="btn btn-sm btn-outline-primary">{{ __('View') }}</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-body-secondary py-5"><i class="bi bi-inbox fs-2 d-block mb-2"></i>{{ __('No requests match.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($requests->hasPages())<div class="card-footer bg-white">{{ $requests->links() }}</div>@endif
    </div>
@endsection
