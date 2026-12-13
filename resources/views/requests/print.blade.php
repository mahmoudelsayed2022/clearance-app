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
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Clearance Report {{ $r->request_number }}</title>
    <style>
        @page { size: A4; margin: 12mm 12mm 14mm; }
        * { box-sizing: border-box; }
        body { font-family: "Segoe UI", Roboto, Arial, sans-serif; color: #111; font-size: 11.5px; margin: 0; background: #e9edf2; }
        .sheet { background: #fff; width: 210mm; min-height: 297mm; margin: 16px auto; padding: 12mm; box-shadow: 0 2px 12px rgba(0,0,0,.12); }
        .toolbar { position: sticky; top: 0; z-index: 2; background: #14304d; color: #fff; padding: 10px 16px; display: flex; justify-content: space-between; align-items: center; font-size: 13px; }
        .toolbar button, .toolbar a { background: #fff; color: #14304d; border: 0; border-radius: 6px; padding: 7px 14px; font-weight: 600; cursor: pointer; text-decoration: none; margin-left: 8px; font-size: 13px; }
        .header { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2.5px solid #14304d; padding-bottom: 8px; margin-bottom: 12px; }
        .header h1 { font-size: 20px; margin: 0 0 2px; color: #14304d; letter-spacing: .3px; }
        .header .company { font-size: 12px; color: #555; }
        .meta { text-align: right; font-size: 11px; line-height: 1.6; }
        .meta strong { font-size: 13px; }
        .status { display: inline-block; border: 1.5px solid #14304d; border-radius: 12px; padding: 1px 10px; font-weight: 600; font-size: 11px; }
        h2 { font-size: 12.5px; background: #14304d; color: #fff; margin: 14px 0 0; padding: 5px 8px; text-transform: uppercase; letter-spacing: .4px; }
        table { width: 100%; border-collapse: collapse; }
        td, th { border: 1px solid #9aa7b4; padding: 5px 7px; vertical-align: top; }
        th { background: #eef2f7; text-align: left; font-weight: 600; }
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
        <span>Clearance report · {{ $r->request_number }}</span>
        <span>
            <a href="{{ route('requests.show', $r) }}">Back to request</a>
            <button type="button" onclick="window.print()">Print / Save as PDF</button>
        </span>
    </div>

    <div class="sheet">
        <div class="header">
            <div>
                <h1>Employee Clearance Form</h1>
                <div class="company">{{ config('app.name') }}</div>
            </div>
            <div class="meta">
                <div>Request No. <strong>{{ $r->request_number }}</strong></div>
                <div>Request date: {{ $r->request_date->format('d M Y') }}</div>
                <div>Status: <span class="status">{{ $r->status->label() }}</span></div>
            </div>
        </div>

        <h2>Employee Information</h2>
        <table class="info">
            <tr>
                <td class="label">Employee ID</td><td>{{ $r->employee_code }}</td>
                <td class="label">Employee Name</td><td>{{ $r->employee_name }}</td>
            </tr>
            <tr>
                <td class="label">Department</td><td>{{ $r->employee_department }}</td>
                <td class="label">Reporting Manager</td><td>{{ $r->reportingManager?->name }}</td>
            </tr>
            <tr>
                <td class="label">Clearance Reason</td>
                <td colspan="3">
                    @foreach (\App\Enums\ClearanceReason::cases() as $reason)
                        {{ $box($r->clearance_reason === $reason) }} {{ $reason->label() }}&nbsp;&nbsp;&nbsp;
                    @endforeach
                </td>
            </tr>
            <tr>
                <td class="label">Prepared by</td><td>{{ $r->creator?->name }} · {{ $r->created_at->format('d M Y') }}</td>
                <td class="label">Submitted</td><td>{{ $r->submitted_at ? $r->submitter?->name.' · '.$r->submitted_at->format('d M Y H:i') : 'Not submitted' }}</td>
            </tr>
            @if ($r->hr_notes)
                <tr><td class="label">Notes</td><td colspan="3" style="white-space: pre-line;">{{ $r->hr_notes }}</td></tr>
            @endif
        </table>

        <h2>Reporting Manager Approval</h2>
        <table class="sign">
            <tr>
                <td class="label">Handover</td>
                <td>{{ $box($r->manager_handover === true) }} Yes &nbsp;&nbsp; {{ $box($r->manager_handover === false) }} No</td>
                <td class="label">Decision</td>
                <td>{{ $box($approved) }} Approved &nbsp;&nbsp; {{ $box($rejected) }} Rejected</td>
            </tr>
            <tr>
                <td class="label">Comments</td>
                <td colspan="3" style="white-space: pre-line;">{{ $r->manager_comment }}</td>
            </tr>
            <tr>
                <td class="label">Name / Signature</td><td>{{ $r->managerDecider?->name }}</td>
                <td class="label">Date</td><td>{{ $r->manager_decided_at?->format('d M Y H:i') }}</td>
            </tr>
        </table>

        @forelse ($r->tasks as $task)
            <div class="dept">
                <h2 class="dept-title"><span>{{ $task->sequence }}. {{ $task->department_name }}</span><span>{{ $task->status->label() }}</span></h2>
                <table class="items">
                    <thead>
                        <tr>
                            <th>Item</th>
                            <th class="c">Cleared</th>
                            <th class="c">N/A</th>
                            <th class="c">Issue</th>
                            <th class="notes">Notes</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($task->items as $item)
                            @php($a = $answer($item))
                            @php($s = $a?->status?->value)
                            <tr>
                                <td>{{ $item->name }} @unless ($item->is_mandatory)<span class="optional">(optional)</span>@endunless</td>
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
                        <td class="label">Department Notes</td>
                        <td colspan="3" style="white-space: pre-line;">{{ $task->department_comment }}</td>
                    </tr>
                    <tr>
                        <td class="label">Name / Signature</td>
                        <td>{{ $task->completer?->name }} @unless ($task->completer)<span class="muted">Assigned: {{ $task->assignees->pluck('name')->join(', ') }}</span>@endunless</td>
                        <td class="label" style="width: 12%">Date</td>
                        <td style="width: 22%">{{ $task->completed_at?->format('d M Y H:i') }}</td>
                    </tr>
                </table>
            </div>
        @empty
            <h2>Department Clearance</h2>
            <table><tr><td class="muted">The departments are fixed when the request is submitted to the reporting manager.</td></tr></table>
        @endforelse

        <div class="dept">
            <h2>Final Clearance</h2>
            <table class="sign final">
                <tr>
                    <td class="label">Result</td>
                    <td>{{ $box($r->status === \App\Enums\RequestStatus::Completed) }} Clearance completed
                        @if ($r->completed_at) on {{ $r->completed_at->format('d M Y H:i') }} @endif</td>
                    <td class="label">HR Signature</td>
                    <td style="width: 28%"></td>
                </tr>
            </table>
        </div>

        <div class="footer">
            <span>Printed by {{ auth()->user()->name }} on {{ now()->format('d M Y H:i') }}</span>
            <span>{{ $r->request_number }}</span>
        </div>
    </div>
</body>
</html>
