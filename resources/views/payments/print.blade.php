<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Print Payments Directory</title>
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
    @php
        $backRoute = auth()->user()?->isFinance() ? 'finance.payments' : 'payments.index';
    @endphp
    <div class="toolbar">
        <a href="{{ route($backRoute, request()->query()) }}" class="btn">&larr; Back</a>
        <button type="button" class="btn btn-primary" onclick="window.print()">Print</button>
    </div>

    <h1>Payments Directory — Full Report</h1>
    <div class="meta">Generated: {{ now()->format('d M Y, h:i A') }} &bull; Total Payments: {{ count($rows) }}</div>

    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Receipt / ID</th>
                <th>Child / GR / NIC / Phone</th>
                <th>Enroll / Branch / Service</th>
                <th>Enrollment Fee Summary</th>
                <th>Payment Amount &amp; Method</th>
                <th>Payment Date &amp; Ref</th>
                <th>Verification &amp; Slip</th>
                <th>Received / Verified By</th>
                <th>Notes / Rejection</th>
                <th>Recorded At</th>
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
