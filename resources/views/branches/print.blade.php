<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Print Branches Directory</title>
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
        <a href="{{ route('branches.index', request()->query()) }}" class="btn">&larr; Back</a>
        <button type="button" class="btn btn-primary" onclick="window.print()">Print</button>
    </div>

    <h1>Branches Directory — Full Report</h1>
    <div class="meta">Generated: {{ now()->format('d M Y, h:i A') }} &bull; Total Branches: {{ count($rows) }}</div>

    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>ID</th>
                <th>Name</th>
                <th>City</th>
                <th>Phone</th>
                <th>Address</th>
                <th>Status</th>
                <th>Created</th>
                <th>Updated</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $r)
                <tr>
                    <td>{{ $r['seq'] }}</td>
                    <td>#{{ $r['id'] }}</td>
                    <td>{{ $r['name'] }}</td>
                    <td>{{ $r['city'] }}</td>
                    <td>{{ $r['phone'] }}</td>
                    <td>{{ $r['address'] }}</td>
                    <td>{{ $r['status'] }}</td>
                    <td>{{ $r['created_by'] }}<br>{{ $r['created_at'] }}</td>
                    <td>{{ $r['updated_by'] }}<br>{{ $r['updated_at'] }}</td>
                </tr>
            @empty
                <tr><td colspan="9" style="text-align:center;">No branches found.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
