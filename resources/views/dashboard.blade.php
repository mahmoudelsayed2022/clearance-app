@extends('layouts.app')

@section('title', 'Dashboard')
@section('header', 'Dashboard')
@section('subheader', 'Welcome back, ' . auth()->user()->name)

@section('content')
    @if ($awaitingMe !== null)
        <a href="{{ route('manager.approvals.index') }}" @class(['card awaiting-card text-decoration-none mb-4', 'has-items' => $awaitingMe > 0])>
            <div class="card-body d-flex align-items-center gap-3">
                <div class="awaiting-icon"><i class="bi bi-hourglass-split"></i></div>
                <div class="flex-grow-1">
                    <div class="fw-semibold fs-5">
                        @if ($awaitingMe > 0)
                            {{ $awaitingMe }} request{{ $awaitingMe === 1 ? ' is' : 's are' }} waiting for your approval
                        @else
                            Nothing is waiting for your approval
                        @endif
                    </div>
                    <div class="small text-body-secondary">Open Manager Approvals to review them</div>
                </div>
                <i class="bi bi-arrow-right fs-4"></i>
            </div>
        </a>
    @endif

    {{-- Placeholder tiles. Real figures are wired in T16. --}}
    <div class="row g-3 mb-4">
        @foreach ([
            ['Total Requests', 'file-earmark-text', 'primary'],
            ['Pending Manager Approval', 'hourglass-split', 'warning'],
            ['In Department Clearance', 'arrow-repeat', 'info'],
            ['Completed', 'check-circle', 'success'],
        ] as [$label, $icon, $color])
            <div class="col-sm-6 col-xl-3">
                <div class="card stat-card h-100">
                    <div class="card-body d-flex align-items-center gap-3">
                        <div class="rounded-3 bg-{{ $color }}-subtle text-{{ $color }}-emphasis p-3">
                            <i class="bi bi-{{ $icon }} fs-4"></i>
                        </div>
                        <div>
                            <div class="text-body-secondary small">{{ $label }}</div>
                            <div class="stat-value">&mdash;</div>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="card">
        <div class="card-body text-center text-body-secondary py-5">
            <i class="bi bi-inbox fs-1 d-block mb-2"></i>
            Clearance requests will appear here once the request workflow is built.
        </div>
    </div>
@endsection
