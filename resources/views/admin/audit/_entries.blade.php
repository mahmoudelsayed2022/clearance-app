{{-- Audit entries table. Expects $logs (iterable of AuditLog), $showRequest (bool), $existingRequestIds (array). --}}
@php($fmt = fn ($v) => \App\Models\AuditLog::display($v))
<div class="table-responsive">
    <table class="table align-middle mb-0 audit-table">
        <thead class="table-light">
            <tr>
                <th style="width: 150px;">{{ __('When') }}</th>
                <th style="width: 170px;">{{ __('Who') }}</th>
                <th style="width: 190px;">{{ __('Action') }}</th>
                <th>{{ __('What happened') }}</th>
                @if ($showRequest)<th style="width: 150px;">{{ __('Request') }}</th>@endif
                <th style="width: 44px;"></th>
            </tr>
        </thead>
        <tbody>
            @forelse ($logs as $log)
                @php($hasDetails = $log->old_values || $log->new_values)
                <tr>
                    <td class="small text-nowrap">{{ $log->created_at->translatedFormat('d M Y') }}<div class="text-body-secondary">{{ $log->created_at->format('H:i:s') }}</div></td>
                    <td class="small">
                        @if ($log->user_id){{ $log->user_name }}@else<span class="text-body-secondary"><i class="bi bi-gear me-1"></i>{{ $log->user_name ?? __('System') }}</span>@endif
                        @if ($log->ip_address)<div class="text-body-secondary">{{ $log->ip_address }}</div>@endif
                    </td>
                    <td><span class="badge rounded-pill bg-{{ $log->color() }}-subtle text-{{ $log->color() }}-emphasis border border-{{ $log->color() }}-subtle">{{ $log->label() }}</span></td>
                    <td class="small">
                        {{ $log->description }}
                        @if ($log->department_name)<div class="text-body-secondary"><i class="bi bi-building me-1"></i>{{ $log->department_name }}</div>@endif
                    </td>
                    @if ($showRequest)
                        <td class="small">
                            @if ($log->request_number)
                                @if (in_array($log->clearance_request_id, $existingRequestIds, true))
                                    <a href="{{ route('requests.show', $log->clearance_request_id) }}" class="text-decoration-none">{{ $log->request_number }}</a>
                                @else
                                    <span class="text-body-secondary text-decoration-line-through" title="{{ __('Deleted') }}">{{ $log->request_number }}</span>
                                @endif
                            @endif
                        </td>
                    @endif
                    <td class="text-end">
                        @if ($hasDetails)
                            <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#log{{ $log->id }}" aria-expanded="false" aria-controls="log{{ $log->id }}" title="{{ __('Details') }}">
                                <i class="bi bi-chevron-down"></i>
                            </button>
                        @endif
                    </td>
                </tr>
                @if ($hasDetails)
                    <tr class="collapse audit-details" id="log{{ $log->id }}">
                        <td colspan="{{ $showRequest ? 6 : 5 }}">
                            <table class="table table-sm table-bordered mb-0 bg-white">
                                <thead><tr><th style="width: 22%;">{{ __('Field') }}</th><th style="width: 39%;">{{ __('Before') }}</th><th>{{ __('After') }}</th></tr></thead>
                                <tbody>
                                    @foreach ($log->changedKeys() as $key)
                                        @php($before = $log->old_values[$key] ?? null)
                                        @php($after = $log->new_values[$key] ?? null)
                                        <tr>
                                            <td class="fw-semibold">{{ str_replace('_', ' ', ucfirst($key)) }}</td>
                                            @foreach ([$before, $after] as $value)
                                                <td>
                                                    @if (is_array($value) && ! array_is_list($value))
                                                        <ul class="mb-0 ps-3">@foreach ($value as $k => $v)<li><span class="text-body-secondary">{{ $k }}:</span> {{ $fmt($v) }}</li>@endforeach</ul>
                                                    @elseif (is_array($value))
                                                        <ul class="mb-0 ps-3">@foreach ($value as $v)<li>{{ $fmt($v) }}</li>@endforeach</ul>
                                                    @else
                                                        {{ $fmt($value) }}
                                                    @endif
                                                </td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </td>
                    </tr>
                @endif
            @empty
                <tr><td colspan="6" class="text-center text-body-secondary py-5"><i class="bi bi-journal-x fs-2 d-block mb-2"></i>{{ __('No entries match these filters.') }}</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
