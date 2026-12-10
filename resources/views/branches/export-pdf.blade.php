<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Branches Full Export</title>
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
    <h1>Branches Directory — Full Export</h1>
    <div class="meta">Generated: {{ now()->format('d M Y, h:i A') }} &bull; Total Branches: {{ count($rows) }}</div>
    <table>
        <thead>
            <tr>
                <th style="width: 4%;">#</th>
                <th style="width: 5%;">ID</th>
                <th style="width: 14%;">Name</th>
                <th style="width: 10%;">City</th>
                <th style="width: 11%;">Phone</th>
                <th style="width: 20%;">Address</th>
                <th style="width: 8%;">Status</th>
                <th style="width: 14%;">Created</th>
                <th style="width: 14%;">Updated</th>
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
