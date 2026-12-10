<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Staff Users Export</title>
<style>
    * { box-sizing: border-box; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 8px; color: #1e293b; }
    h1 { font-size: 13px; margin: 0 0 8px 0; color: #0f766e; }
    table.data { width: 100%; border-collapse: collapse; table-layout: fixed; }
    table.data th, table.data td {
        border: 1px solid #cbd5e1;
        padding: 3px 4px;
        text-align: left;
        vertical-align: top;
        word-wrap: break-word;
        line-height: 1.2;
    }
    table.data th { background: #f1f5f9; font-size: 7.5px; font-weight: bold; }
    table.data tbody td { font-size: 7.5px; }
    .seq { text-align: center; }
</style>
</head>
<body>
<h1>Staff Users Directory — {{ frc_datetime() }} ({{ count($rows) }} records)</h1>
<table class="data">
    <thead>
        <tr>
            <th style="width:3%;">#</th>
            <th style="width:11%;">Name / Father</th>
            <th style="width:14%;">Email / Phone</th>
            <th style="width:8%;">Gender / DOB</th>
            <th style="width:14%;">Address</th>
            <th style="width:9%;">Role</th>
            <th style="width:11%;">Branch / City</th>
            <th style="width:6%;">Status</th>
            <th style="width:12%;">Created</th>
            <th style="width:12%;">Updated</th>
        </tr>
    </thead>
    <tbody>
        @forelse($rows as $r)
            <tr>
                <td class="seq">{{ $r['seq'] }}</td>
                <td>
                    <strong>{{ $r['full_name'] ?: '—' }}</strong>
                    @if($r['father_name'] !== '')
                        <br>S/D/O: {{ $r['father_name'] }}
                    @endif
                </td>
                <td>
                    {{ $r['email'] ?: '—' }}
                    @if($r['phone_number'] !== '')
                        <br>Ph: {{ $r['phone_number'] }}
                    @endif
                    @if($r['whatsapp_number'] !== '')
                        <br>WA: {{ $r['whatsapp_number'] }}
                    @endif
                </td>
                <td>
                    {{ $r['gender'] ?: '—' }}
                    @if($r['date_of_birth'] !== '')
                        <br>{{ $r['date_of_birth'] }}
                    @endif
                </td>
                <td>{{ $r['address'] ?: '—' }}</td>
                <td>{{ $r['role'] ?: '—' }}</td>
                <td>
                    {{ $r['branch'] ?: '—' }}
                    @if($r['city'] !== '')
                        <br>{{ $r['city'] }}
                    @endif
                </td>
                <td>{{ $r['status'] ?: '—' }}</td>
                <td>
                    {{ $r['created_at'] ?: '—' }}
                    @if($r['created_by'] !== '')
                        <br>By: {{ $r['created_by'] }}
                    @endif
                </td>
                <td>
                    {{ $r['updated_at'] ?: '—' }}
                    @if($r['updated_by'] !== '')
                        <br>By: {{ $r['updated_by'] }}
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="10" style="text-align:center;padding:10px;">No staff users match the selected filters.</td></tr>
        @endforelse
    </tbody>
</table>
</body>
</html>
