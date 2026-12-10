<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Enrollments Full Export</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 8.5px; color: #1e293b; margin: 12px; }
        h1 { font-size: 14px; margin: 0 0 4px 0; color: #0f766e; }
        .meta { font-size: 8.5px; color: #64748b; margin-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        th, td { border: 1px solid #cbd5e1; padding: 3px 4px; text-align: left; vertical-align: top; word-wrap: break-word; }
        th { background-color: #f1f5f9; font-weight: bold; font-size: 7.5px; text-transform: uppercase; color: #334155; }
        tr:nth-child(even) td { background-color: #f8fafc; }
    </style>
</head>
<body>
    <h1>Enrollments Directory — Full Export</h1>
    <div class="meta">Generated: {{ now()->format('d M Y, h:i A') }} &bull; Total Enrollments: {{ count($rows) }}</div>
    <table>
        <thead>
            <tr>
                <th style="width: 2.5%;">#</th>
                <th style="width: 3.5%;">ID</th>
                <th style="width: 6%;">Start Date</th>
                <th style="width: 11%;">Child / GR / NIC / Phone</th>
                <th style="width: 7%;">Branch</th>
                <th style="width: 8%;">Therapist &amp; Service</th>
                <th style="width: 13%;">Schedule &amp; Duration</th>
                <th style="width: 11%;">Fee &amp; Discount</th>
                <th style="width: 9%;">Paid / Remaining</th>
                <th style="width: 7%;">Payment &amp; Zakat</th>
                <th style="width: 6%;">Status</th>
                <th style="width: 8%;">Approval / Rejection</th>
                <th style="width: 8%;">Created / Updated</th>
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
                        C: {{ $r['created_by'] }} ({{ $r['created_at'] }})
                        @if($r['updated_by'] !== '—' || $r['updated_at'] !== '—')
                            <br>U: {{ $r['updated_by'] }} ({{ $r['updated_at'] }})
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
