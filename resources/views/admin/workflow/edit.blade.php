@extends('layouts.app')

@section('title', __('Workflow Configuration'))
@section('header', __('Workflow Configuration'))
@section('subheader', __('Which departments clear a request, in what order, and who signs off for each'))

@section('content')
    @if ($errors->has('workflow'))
        <div class="alert alert-danger">
            <div class="fw-semibold mb-1"><i class="bi bi-x-circle me-1"></i> {{ __('The workflow was not saved:') }}</div>
            <ul class="mb-0">
                @foreach ($errors->get('workflow') as $problem)
                    <li>{{ $problem }}</li>
                @endforeach
            </ul>
        </div>
    @elseif ($problems)
        <div class="alert alert-warning">
            <div class="fw-semibold mb-1"><i class="bi bi-exclamation-triangle me-1"></i> {{ __('HR cannot submit requests until this is fixed:') }}</div>
            <ul class="mb-0">
                @foreach ($problems as $problem)
                    <li>{{ $problem }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Current flow at a glance --}}
    <section class="card form-section mb-4">
        <div class="card-header form-section-header justify-content-between">
            <div class="d-flex align-items-center gap-3">
                <span class="form-section-step"><i class="bi bi-diagram-3"></i></span>
                <div>
                    <div class="fw-semibold">{{ __('Current flow') }}</div>
                    <div class="small text-body-secondary">
                        @if ($current)
                            {{ __('Version :version · saved by :name', ['version' => $current->version, 'name' => $current->creator?->name]) }} {{ $current->activated_at?->diffForHumans() }}
                        @else
                            {{ __('Not configured yet') }}
                        @endif
                    </div>
                </div>
            </div>
        </div>
        <div class="card-body">
            <div class="flow-strip d-flex flex-wrap align-items-center gap-2">
                <span class="flow-chip flow-chip-muted"><i class="bi bi-person-badge me-1"></i>{{ __('HR request') }}</span>
                <i class="bi bi-chevron-right text-body-secondary"></i>
                <span class="flow-chip flow-chip-muted"><i class="bi bi-person-check me-1"></i>{{ __('Manager approval') }}</span>
                @foreach ($rows->where('participates', true) as $row)
                    @continue(! $row['department']->is_active)
                    <i class="bi bi-chevron-right text-body-secondary"></i>
                    <span class="flow-chip"><span class="flow-chip-no">{{ $loop->iteration }}</span>{{ $row['department']->label }}</span>
                @endforeach
                <i class="bi bi-chevron-right text-body-secondary"></i>
                <span class="flow-chip flow-chip-done"><i class="bi bi-check2-circle me-1"></i>{{ __('Completed') }}</span>
            </div>
        </div>
    </section>

    <form method="POST" action="{{ route('admin.workflow.update') }}" id="workflowForm" novalidate>
        @csrf
        @method('PUT')

        <section class="card form-section mb-4">
            <div class="card-header form-section-header">
                <span class="form-section-step">1</span>
                <div>
                    <div class="fw-semibold">{{ __('Department sequence') }}</div>
                    <div class="small text-body-secondary">{{ __('Drag') }} <i class="bi bi-grip-vertical"></i> {{ __('to reorder. Departments are cleared one at a time, top to bottom.') }}</div>
                </div>
            </div>

            <ul class="list-group list-group-flush" id="stepList">
                @foreach ($rows as $row)
                    @php($d = $row['department'])
                    <li class="list-group-item step-row py-3 {{ $row['participates'] ? '' : 'step-off' }}" data-id="{{ $d->id }}">
                        <input type="hidden" name="order[]" value="{{ $d->id }}">
                        <div class="row g-3 align-items-center">
                            <div class="col-xl-3 col-lg-4 d-flex align-items-center gap-3">
                                <i class="bi bi-grip-vertical text-body-secondary drag-handle" title="{{ __('Drag to reorder') }}" role="button"></i>
                                <span class="step-no">{{ $loop->iteration }}</span>
                                <div>
                                    <div class="fw-semibold">
                                        {{ $d->label }}
                                        @unless ($d->is_active)
                                            <span class="badge bg-secondary ms-1">{{ __('Department inactive') }}</span>
                                        @endunless
                                    </div>
                                    <div class="small text-body-secondary">{{ trans_choice(':count active item|:count active items', $d->active_items_count) }}</div>
                                </div>
                            </div>
                            <div class="col-xl-2 col-lg-2 col-md-4">
                                <input type="hidden" name="steps[{{ $d->id }}][participates]" value="0">
                                <div class="form-check form-switch">
                                    <input class="form-check-input step-toggle" type="checkbox" role="switch" id="participates_{{ $d->id }}"
                                           name="steps[{{ $d->id }}][participates]" value="1" @checked(old("steps.{$d->id}.participates", $row['participates']))>
                                    <label class="form-check-label" for="participates_{{ $d->id }}">{{ __('Takes part') }}</label>
                                </div>
                            </div>
                            <div class="col-xl-3 col-lg-6 col-md-8">
                                <label class="form-label small mb-1 visually-hidden" for="mode_{{ $d->id }}">{{ __('Approval mode') }}</label>
                                <select id="mode_{{ $d->id }}" name="steps[{{ $d->id }}][approval_mode]" class="form-select form-select-sm">
                                    @foreach ($modes as $mode)
                                        <option value="{{ $mode->value }}" @selected(old("steps.{$d->id}.approval_mode", $row['approval_mode']->value) === $mode->value)>{{ $mode->label() }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-xl-4 col-lg-12">
                                <label class="form-label small mb-1 visually-hidden" for="users_{{ $d->id }}">{{ __('Assigned users') }}</label>
                                @php($selected = array_map('intval', old("steps.{$d->id}.users", $row['users'])))
                                <select id="users_{{ $d->id }}" name="steps[{{ $d->id }}][users][]" multiple data-searchable data-placeholder="{{ __('Assign users…') }}" class="form-select">
                                    @foreach ($assignableUsers as $u)
                                        <option value="{{ $u->id }}" @selected(in_array($u->id, $selected, true))>{{ $u->name }} ({{ $u->email }})</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>
            @if ($assignableUsers->isEmpty())
                <div class="card-body pt-0"><div class="form-text text-danger">{{ __('No active users have the Department User role. Assign the role under Users first.') }}</div></div>
            @endif
        </section>

        <section class="card form-section mb-4">
            <div class="card-header form-section-header">
                <span class="form-section-step">2</span>
                <div>
                    <div class="fw-semibold">{{ __('Change note') }} <span class="fw-normal text-body-secondary small">{{ __('(optional)') }}</span></div>
                    <div class="small text-body-secondary">{{ __('Why the workflow is changing, kept with this version') }}</div>
                </div>
            </div>
            <div class="card-body">
                <input name="notes" maxlength="500" class="form-control" value="{{ old('notes') }}" placeholder="{{ __('e.g. Finance moved before IT') }}">
            </div>
        </section>

        <div class="form-actions d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
            <div class="small text-body-secondary"><i class="bi bi-info-circle me-1"></i> {{ __('Saving creates a new version. Requests already submitted keep the flow they started with.') }}</div>
            <button type="submit" class="btn btn-primary px-4"><i class="bi bi-save me-1"></i> {{ __('Save as new version') }}</button>
        </div>
    </form>

    <section class="card form-section">
        <div class="card-header form-section-header">
            <span class="form-section-step"><i class="bi bi-clock-history"></i></span>
            <div>
                <div class="fw-semibold">{{ __('Version history') }}</div>
                <div class="small text-body-secondary">{{ __('Last 10 versions') }}</div>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light"><tr><th>{{ __('Version') }}</th><th>{{ __('Status') }}</th><th>{{ __('Saved by') }}</th><th>{{ __('Saved') }}</th><th>{{ __('Note') }}</th></tr></thead>
                <tbody>
                    @forelse ($history as $version)
                        <tr>
                            <td class="fw-semibold">v{{ $version->version }}</td>
                            <td>
                                @if ($version->status === 'active')
                                    <span class="badge rounded-pill bg-success-subtle text-success-emphasis border border-success-subtle">{{ __('Active') }}</span>
                                @else
                                    <span class="badge rounded-pill bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle">{{ __('Archived') }}</span>
                                @endif
                            </td>
                            <td>{{ $version->creator?->name }}</td>
                            <td>{{ $version->activated_at?->translatedFormat('d M Y H:i') }}</td>
                            <td class="small text-body-secondary">{{ $version->notes ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-body-secondary py-4">{{ __('No versions saved yet.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection

@push('scripts')
<script type="module">
    const list = document.getElementById('stepList');
    const renumber = () => {
        let n = 0;
        list.querySelectorAll('.step-row').forEach((row) => {
            const on = row.querySelector('.step-toggle').checked;
            row.classList.toggle('step-off', !on);
            row.querySelector('.step-no').textContent = on ? ++n : '–';
        });
    };
    list.addEventListener('change', (e) => { if (e.target.classList.contains('step-toggle')) renumber(); });
    window.Sortable.create(list, { handle: '.drag-handle', animation: 150, onEnd: renumber });
    renumber();
</script>
@endpush
