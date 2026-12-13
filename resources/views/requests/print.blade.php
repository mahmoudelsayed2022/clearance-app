{{-- Printable Employee Clearance Form. Mirrors the company's paper/Excel form; standalone page so nothing else prints. --}}
@php
    $r = $clearanceRequest;
    $box = fn (bool $checked) => $checked ? '☑' : '☐';
    $approved = $r->manager_decision === 'approved';
    $rejected = $r->manager_decision === 'rejected';
    // Latest answer given by the department for each item (empty until the department submits).
    $answer = fn ($item) => $item->responseFor();
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('Clearance report') }} {{ $r->request_number }}</title>
    <style>
        @page { size: A4; margin: 12mm 12mm 14mm; }
        * { box-sizing: border-box; }
        body { font-family: "Segoe UI", Roboto, Arial, sans-serif; color: #111; font-size: 11.5px; margin: 0; background: #e9edf2; }
        .sheet { background: #fff; width: 210mm; min-height: 297mm; margin: 16px auto; padding: 12mm; box-shadow: 0 2px 12px rgba(0,0,0,.12); }
        .toolbar { position: sticky; top: 0; z-index: 2; background: #14304d; color: #fff; padding: 10px 16px; display: flex; justify-content: space-between; align-items: center; font-size: 13px; }
        .toolbar button, .toolbar a { background: #fff; color: #14304d; border: 0; border-radius: 6px; padding: 7px 14px; font-weight: 600; cursor: pointer; text-decoration: none; margin-inline-start: 8px; font-size: 13px; }
        .header { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2.5px solid #14304d; padding-bottom: 8px; margin-bottom: 12px; }
        .header h1 { font-size: 20px; margin: 0 0 2px; color: #14304d; letter-spacing: .3px; }
        .header .company { font-size: 12px; color: #555; }
        .meta { text-align: end; font-size: 11px; line-height: 1.6; }
        .meta strong { font-size: 13px; }
        .status { display: inline-block; border: 1.5px solid #14304d; border-radius: 12px; padding: 1px 10px; font-weight: 600; font-size: 11px; }
        h2 { font-size: 12.5px; background: #14304d; color: #fff; margin: 14px 0 0; padding: 5px 8px; text-transform: uppercase; letter-spacing: .4px; }
        table { width: 100%; border-collapse: collapse; }
        td, th { border: 1px solid #9aa7b4; padding: 5px 7px; vertical-align: top; }
        th { background: #eef2f7; text-align: start; font-weight: 600; }
        .info td.label { width: 22%; background: #f6f8fb; font-weight: 600; }
        .items th.c, .items td.c { width: 10%; text-align: center; }
        .items td.c { font-size: 15px; line-height: 1; }
        .items .notes { width: 32%; }
        .sign td { height: 34px; }
        .sign td.label { width: 22%; background: #f6f8fb; font-weight: 600; vertical-align: middle; }
        .dept { break-inside: avoid; page-break-inside: avoid; }
        .dept-title { display: flex; justify-content: space-between; }
        .muted { color: #666; }
        .optional { color: #666; font-size: 10px; }
        .footer { margin-top: 16px; border-top: 1px solid #9aa7b4; padding-top: 6px; display: flex; justify-content: space-between; font-size: 10px; color: #555; }
        .final td { height: 46px; }
        @media print {
            body { background: #fff; }
            .toolbar { display: none; }
            .sheet { width: auto; min-height: 0; margin: 0; padding: 0; box-shadow: none; }
            h2, th, .info td.label, .sign td.label { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <span>{{ __('Clearance report') }} · {{ $r->request_number }}</span>
        <span>
            <a href="{{ route('requests.show', $r) }}">{{ __('Back to request') }}</a>
            <button type="button" onclick="window.print()">{{ __('Print / Save as PDF') }}</button>
        </span>
    </div>

    <div class="sheet">
        <div class="header">
            <div>
                <h1>{{ __('Employee Clearance Form') }}</h1>
                <div class="company">{{ __(config('app.name')) }}</div>
            </div>
            <div class="meta">
                <div>{{ __('Request No.') }} <strong>{{ $r->request_number }}</strong></div>
                <div>{{ __('Request date') }}: {{ $r->request_date->translatedFormat('d M Y') }}</div>
                <div>{{ __('Status') }}: <span class="status">{{ $r->status->label() }}</span></div>
            </div>
        </div>

        <h2>{{ __('Employee Information') }}</h2>
        <table class="info">
            <tr>
                <td class="label">{{ __('Employee ID') }}</td><td>{{ $r->employee_code }}</td>
                <td class="label">{{ __('Employee Name') }}</td><td>{{ $r->employee_name }}</td>
            </tr>
            <tr>
                <td class="label">{{ __('Department') }}</td><td>{{ $r->employee_department_label }}</td>
                <td class="label">{{ __('Reporting Manager') }}</td><td>{{ $r->reportingManager?->name }}</td>
            </tr>
            <tr>
                <td class="label">{{ __('Clearance Reason') }}</td>
                <td colspan="3">
                    @foreach (\App\Enums\ClearanceReason::cases() as $reason)
                        {{ $box($r->clearance_reason === $reason) }} {{ $reason->label() }}&nbsp;&nbsp;&nbsp;
                    @endforeach
                </td>
            </tr>
            <tr>
                <td class="label">{{ __('Prepared by') }}</td><td>{{ $r->creator?->name }} · {{ $r->created_at->translatedFormat('d M Y') }}</td>
                <td class="label">{{ __('Submitted') }}</td><td>{{ $r->submitted_at ? $r->submitter?->name.' · '.$r->submitted_at->translatedFormat('d M Y H:i') : __('Not submitted') }}</td>
            </tr>
            @if ($r->hr_notes)
                <tr><td class="label">{{ __('Notes') }}</td><td colspan="3" style="white-space: pre-line;">{{ $r->hr_notes }}</td></tr>
            @endif
        </table>

        <h2>{{ __('Reporting Manager Approval') }}</h2>
        <table class="sign">
            <tr>
                <td class="label">{{ __('Handover') }}</td>
                <td>{{ $box($r->manager_handover === true) }} {{ __('Yes') }} &nbsp;&nbsp; {{ $box($r->manager_handover === false) }} {{ __('No') }}</td>
                <td class="label">{{ __('Decision') }}</td>
                <td>{{ $box($approved) }} {{ __('Approved') }} &nbsp;&nbsp; {{ $box($rejected) }} {{ __('Rejected') }}</td>
            </tr>
            <tr>
                <td class="label">{{ __('Comments') }}</td>
                <td colspan="3" style="white-space: pre-line;">{{ $r->manager_comment }}</td>
            </tr>
            <tr>
                <td class="label">{{ __('Name / Signature') }}</td><td>{{ $r->managerDecider?->name }}</td>
                <td class="label">{{ __('Date') }}</td><td>{{ $r->manager_decided_at?->translatedFormat('d M Y H:i') }}</td>
            </tr>
        </table>

        @forelse ($r->tasks as $task)
            <div class="dept">
                <h2 class="dept-title"><span>{{ $task->sequence }}. {{ $task->department_label }}</span><span>{{ $task->status->label() }}</span></h2>
                <table class="items">
                    <thead>
                        <tr>
                            <th>{{ __('Item') }}</th>
                            <th class="c">{{ __('Cleared') }}</th>
                            <th class="c">{{ __('Not Applicable') }}</th>
                            <th class="c">{{ __('Issue Found') }}</th>
                            <th class="notes">{{ __('Notes') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($task->items as $item)
                            @php($a = $answer($item))
                            @php($s = $a?->status?->value)
                            <tr>
                                <td>{{ $item->label }} @unless ($item->is_mandatory)<span class="optional">{{ __('(optional)') }}</span>@endunless</td>
                                <td class="c">{{ $box($s === 'cleared') }}</td>
                                <td class="c">{{ $box($s === 'not_applicable') }}</td>
                                <td class="c">{{ $box($s === 'issue_found') }}</td>
                                <td>{{ $a?->note }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <table class="sign">
                    <tr>
                        <td class="label">{{ __('Department Notes') }}</td>
                        <td colspan="3" style="white-space: pre-line;">{{ $task->department_comment }}</td>
                    </tr>
                    <tr>
                        <td class="label">{{ __('Name / Signature') }}</td>
                        <td>{{ $task->completer?->name }} @unless ($task->completer)<span class="muted">{{ __('Assigned') }}: {{ $task->assignees->pluck('name')->join(', ') }}</span>@endunless</td>
                        <td class="label" style="width: 12%">{{ __('Date') }}</td>
                        <td style="width: 22%">{{ $task->completed_at?->translatedFormat('d M Y H:i') }}</td>
                    </tr>
                </table>
            </div>
        @empty
            <h2>{{ __('Department Clearance') }}</h2>
            <table><tr><td class="muted">{{ __('The departments are fixed when the request is submitted to the reporting manager.') }}</td></tr></table>
        @endforelse

        <div class="dept">
            <h2>{{ __('Final Clearance') }}</h2>
            <table class="sign final">
                <tr>
                    <td class="label">{{ __('Result') }}</td>
                    <td>{{ $box($r->status === \App\Enums\RequestStatus::Completed) }} {{ __('Clearance completed') }}
                        @if ($r->completed_at) {{ __('on') }} {{ $r->completed_at->translatedFormat('d M Y H:i') }} @endif</td>
                    <td class="label">{{ __('HR Signature') }}</td>
                    <td style="width: 28%"></td>
                </tr>
            </table>
        </div>

        <div class="footer">
            <span>{{ __('Printed by :name on :date', ['name' => auth()->user()->name, 'date' => now()->translatedFormat('d M Y H:i')]) }}</span>
            <span>{{ $r->request_number }}</span>
        </div>
    </div>
</body>
</html>
