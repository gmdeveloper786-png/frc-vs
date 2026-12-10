<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Assessments Full Export</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #1e293b; margin: 14px; }
        h1 { font-size: 14px; margin: 0 0 4px 0; color: #0f766e; }
        .meta { font-size: 8.5px; color: #64748b; margin-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        th, td { border: 1px solid #cbd5e1; padding: 4px 5px; text-align: left; vertical-align: top; word-wrap: break-word; }
        th { background-color: #f1f5f9; font-weight: bold; font-size: 8px; text-transform: uppercase; color: #334155; }
        tr:nth-child(even) td { background-color: #f8fafc; }
    </style>
</head>
<body>
    <h1>Assessments Directory — Full Export</h1>
    <div class="meta">Generated: {{ now()->format('d M Y, h:i A') }} &bull; Total Assessments: {{ count($rows) }}</div>
    <table>
        <thead>
            <tr>
                <th style="width: 3%;">#</th>
                <th style="width: 4%;">ID</th>
                <th style="width: 7%;">Date / Day</th>
                <th style="width: 6%;">Time</th>
                <th style="width: 8%;">Branch</th>
                <th style="width: 8%;">Therapist</th>
                <th style="width: 10%;">Services</th>
                <th style="width: 12%;">Children</th>
                <th style="width: 6%;">Status</th>
                <th style="width: 12%;">Notes</th>
                <th style="width: 8%;">Completed</th>
                <th style="width: 8%;">Cancelled</th>
                <th style="width: 8%;">Created / Updated</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $r)
                <tr>
                    <td>{{ $r['seq'] }}</td>
                    <td>#{{ $r['id'] }}</td>
                    <td>{{ $r['date'] }}<br>{{ $r['day'] }}</td>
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
                        C: {{ $r['created_by'] }} ({{ $r['created_at'] }})
                        @if($r['updated_by'] !== '—' || $r['updated_at'] !== '—')
                            <br>U: {{ $r['updated_by'] }} ({{ $r['updated_at'] }})
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="13" style="text-align:center;">No assessments found.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
