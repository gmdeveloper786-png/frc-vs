<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Print Assessments Directory</title>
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
            body { margin: 0; font-size: 9.5px; }
            @page { size: landscape; margin: 10mm; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <a href="{{ route('assessments.index', request()->query()) }}" class="btn">&larr; Back</a>
        <button type="button" class="btn btn-primary" onclick="window.print()">Print</button>
    </div>

    <h1>Assessments Directory — Full Report</h1>
    <div class="meta">Generated: {{ now()->format('d M Y, h:i A') }} &bull; Total Assessments: {{ count($rows) }}</div>

    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>ID</th>
                <th>Date</th>
                <th>Day</th>
                <th>Time</th>
                <th>Branch</th>
                <th>Therapist</th>
                <th>Services</th>
                <th>Children</th>
                <th>Status</th>
                <th>Assessment Notes</th>
                <th>Completed</th>
                <th>Cancelled</th>
                <th>Created / Updated</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $r)
                <tr>
                    <td>{{ $r['seq'] }}</td>
                    <td>#{{ $r['id'] }}</td>
                    <td>{{ $r['date'] }}</td>
                    <td>{{ $r['day'] }}</td>
                    <td>{{ $r['time'] }}</td>
                    <td>{{ $r['branch'] }}</td>
                    <td>{{ $r['therapist'] }}</td>
                    <td>{{ $r['services'] }}</td>
                    <td>{{ $r['children'] }}</td>
                    <td>{{ $r['status'] }}</td>
                    <td>{{ $r['assessment_notes'] }}</td>
                    <td>
                        @if($r['completed_by'] !== '—' || $r['completed_at'] !== '—')
                            {{ $r['completed_by'] }}<br>{{ $r['completed_at'] }}
                        @else
                            —
                        @endif
                    </td>
                    <td>
                        @if($r['cancelled_by'] !== '—' || $r['cancelled_at'] !== '—')
                            {{ $r['cancelled_by'] }} ({{ $r['cancelled_at'] }})
                            @if($r['cancellation_reason'] !== '—')
                                <br>Reason: {{ $r['cancellation_reason'] }}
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
                <tr><td colspan="14" style="text-align:center;">No assessments found.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
