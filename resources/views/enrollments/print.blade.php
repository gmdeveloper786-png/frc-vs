<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Print Enrollments Directory</title>
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; font-size: 11px; color: #1e293b; margin: 16px; }
        .toolbar { display: flex; gap: 8px; margin-bottom: 14px; }
        .btn { display: inline-block; padding: 6px 14px; border-radius: 6px; font-size: 12px; font-weight: 600; text-decoration: none; cursor: pointer; border: 1px solid #cbd5e1; background: #fff; color: #334155; }
        .btn-primary { background: #0f766e; border-color: #0f766e; color: #fff; }
        h1 { font-size: 16px; margin: 0 0 4px 0; color: #0f766e; }
        .meta { font-size: 11px; color: #64748b; margin-bottom: 12px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #cbd5e1; padding: 5px 6px; text-align: left; vertical-align: top; }
        th { background-color: #f1f5f9; font-weight: 600; font-size: 10px; text-transform: uppercase; color: #334155; }
        tr:nth-child(even) td { background-color: #f8fafc; }
        @media print {
            .toolbar { display: none; }
            body { margin: 0; font-size: 9px; }
            @page { size: landscape; margin: 10mm; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <a href="{{ route('enrollments.index', request()->query()) }}" class="btn">&larr; Back</a>
        <button type="button" class="btn btn-primary" onclick="window.print()">Print</button>
    </div>

    <h1>Enrollments Directory — Full Report</h1>
    <div class="meta">Generated: {{ now()->format('d M Y, h:i A') }} &bull; Total Enrollments: {{ count($rows) }}</div>

    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>ID</th>
                <th>Start Date</th>
                <th>Child / GR / NIC / Phone</th>
                <th>Branch</th>
                <th>Therapist &amp; Service</th>
                <th>Schedule &amp; Duration</th>
                <th>Fee &amp; Discount</th>
                <th>Paid / Remaining</th>
                <th>Payment &amp; Zakat</th>
                <th>Status</th>
                <th>Approval / Rejection</th>
                <th>Created / Updated</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $r)
                <tr>
                    <td>{{ $r['seq'] }}</td>
                    <td>#{{ $r['id'] }}</td>
                    <td>{{ $r['start_date'] }}</td>
                    <td>
                        <strong>{{ $r['child_name'] }}</strong><br>
                        GR: {{ $r['gr_number'] }}<br>
                        NIC: {{ $r['child_cnic'] }}<br>
                        Ph: {{ $r['child_phone'] }}
                    </td>
                    <td>{{ $r['branch'] }}</td>
                    <td>
                        <strong>{{ $r['therapist'] }}</strong><br>
                        {{ $r['service'] }}
                        @if($r['group_id'] !== '—')
                            <br>Group: {{ $r['group_id'] }}
                        @endif
                    </td>
                    <td>
                        {{ $r['total_sessions'] }} sessions ({{ $r['duration'] }})<br>
                        Weekly: {{ $r['repeat_weekly'] }}<br>
                        {{ $r['schedules'] }}
                    </td>
                    <td>
                        Sub: {{ $r['subtotal'] }} ({{ $r['price_per_session'] }}/sess)<br>
                        Disc: {{ $r['discount_percentage'] }} ({{ $r['discount_amount'] }})<br>
                        <strong>Total: {{ $r['final_total'] }}</strong>
                        @if($r['discount_reason'] !== '—')
                            <br>Reason: {{ $r['discount_reason'] }}
                        @endif
                    </td>
                    <td>
                        Paid: {{ $r['paid_amount'] }}<br>
                        Rem: {{ $r['remaining_amount'] }}
                    </td>
                    <td>
                        {{ $r['payment_status'] }}<br>
                        Zakat: {{ $r['zakat_eligibility'] }}
                    </td>
                    <td>{{ $r['status'] }}</td>
                    <td>
                        @if($r['approved_by'] !== '—' || $r['approved_at'] !== '—')
                            App: {{ $r['approved_by'] }} ({{ $r['approved_at'] }})
                        @elseif($r['rejected_by'] !== '—' || $r['rejected_at'] !== '—')
                            Rej: {{ $r['rejected_by'] }} ({{ $r['rejected_at'] }})
                            @if($r['rejection_reason'] !== '—')
                                <br>{{ $r['rejection_reason'] }}
                            @endif
                        @else
                            —
                        @endif
                    </td>
                    <td>
                        Created: {{ $r['created_by'] }} ({{ $r['created_at'] }})
                        @if($r['updated_by'] !== '—' || $r['updated_at'] !== '—')
                            <br>Updated: {{ $r['updated_by'] }} ({{ $r['updated_at'] }})
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="13" style="text-align:center;">No enrollments found.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
