<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Payments Full Export</title>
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
    <h1>Payments Directory — Full Export</h1>
    <div class="meta">Generated: {{ now()->format('d M Y, h:i A') }} &bull; Total Payments: {{ count($rows) }}</div>
    <table>
        <thead>
            <tr>
                <th style="width: 2.5%;">#</th>
                <th style="width: 7%;">Receipt / ID</th>
                <th style="width: 11%;">Child / GR / NIC / Ph</th>
                <th style="width: 9%;">Enroll / Branch / Service</th>
                <th style="width: 10%;">Enrollment Fee Summary</th>
                <th style="width: 8%;">Payment Amount &amp; Method</th>
                <th style="width: 7%;">Payment Date &amp; Ref</th>
                <th style="width: 7%;">Verification &amp; Slip</th>
                <th style="width: 10%;">Received / Verified By</th>
                <th style="width: 10%;">Notes / Rejection</th>
                <th style="width: 8%;">Recorded At</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $r)
                <tr>
                    <td>{{ $r['seq'] }}</td>
                    <td>
                        <strong>{{ $r['receipt_number'] }}</strong><br>
                        ID: #{{ $r['id'] }}
                    </td>
                    <td>
                        <strong>{{ $r['child_name'] }}</strong><br>
                        GR: {{ $r['gr_number'] }}<br>
                        NIC: {{ $r['child_nic'] }}<br>
                        Ph: {{ $r['child_phone'] }}
                    </td>
                    <td>
                        Enroll: {{ $r['enrollment_id'] }}<br>
                        {{ $r['branch'] }}<br>
                        {{ $r['service'] }} ({{ $r['therapist'] }})
                    </td>
                    <td>
                        Total: {{ $r['enrollment_total'] }}<br>
                        Paid: {{ $r['enrollment_paid'] }}<br>
                        Rem: {{ $r['enrollment_remaining'] }}<br>
                        ({{ $r['enrollment_payment_status'] }})
                    </td>
                    <td>
                        <strong>{{ $r['amount'] }}</strong><br>
                        {{ $r['payment_method'] }}<br>
                        Role: {{ $r['submitted_by_role'] }}
                    </td>
                    <td>
                        {{ $r['payment_date'] }}<br>
                        Ref: {{ $r['transaction_reference'] }}
                    </td>
                    <td>
                        {{ $r['verification_status'] }}<br>
                        Slip: {{ $r['has_slip'] }}
                    </td>
                    <td>
                        Rec: {{ $r['received_by'] }}<br>
                        Ver: {{ $r['verified_by'] }}
                        @if($r['verified_at'] !== '—')
                            <br>({{ $r['verified_at'] }})
                        @endif
                    </td>
                    <td>
                        {{ $r['notes'] }}
                        @if($r['rejection_reason'] !== '—')
                            <br>Rej: {{ $r['rejection_reason'] }}
                        @endif
                    </td>
                    <td>{{ $r['created_at'] }}</td>
                </tr>
            @empty
                <tr><td colspan="11" style="text-align:center;">No payments found.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
