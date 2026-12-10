<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Therapists Export</title>
<style>
    * { box-sizing: border-box; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 7.5px; color: #1e293b; }
    h1 { font-size: 13px; margin: 0 0 8px 0; color: #0f766e; }
    table.data { width: 100%; border-collapse: collapse; table-layout: fixed; }
    table.data th, table.data td {
        border: 1px solid #cbd5e1;
        padding: 2px 3px;
        text-align: left;
        vertical-align: top;
        word-wrap: break-word;
        line-height: 1.2;
    }
    table.data th { background: #f1f5f9; font-size: 7px; font-weight: bold; }
    table.data tbody td { font-size: 7px; }
    .seq { text-align: center; }
</style>
</head>
<body>
<h1>Therapists Directory — {{ frc_datetime() }} ({{ count($rows) }} records)</h1>
<table class="data">
    <thead>
        <tr>
            <th style="width:2.5%;">#</th>
            <th style="width:7%;">Name / Father</th>
            <th style="width:9%;">Email / Phone</th>
            <th style="width:7.5%;">CNIC</th>
            <th style="width:6%;">Gender / DOB / Age</th>
            <th style="width:8%;">Address</th>
            <th style="width:7%;">Branch</th>
            <th style="width:7%;">Qualification</th>
            <th style="width:12%;">Services</th>
            <th style="width:9%;">Working Days</th>
            <th style="width:14%;">Schedule Time</th>
            <th style="width:6%;">Break</th>
            <th style="width:5%;">Docs</th>
            <th style="width:5%;">Status</th>
            <th style="width:5%;">Registered</th>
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
                <td>{{ $r['cnic_number'] ?: '—' }}</td>
                <td>
                    {{ $r['gender'] ?: '—' }}
                    @if($r['date_of_birth'] !== '')
                        <br>{{ $r['date_of_birth'] }}
                    @endif
                    @if($r['age'] !== '')
                        ({{ $r['age'] }}y)
                    @endif
                </td>
                <td>{{ $r['address'] ?: '—' }}</td>
                <td>{{ $r['branch'] ?: '—' }}</td>
                <td>{{ $r['qualification'] ?: '—' }}</td>
                <td>{{ $r['services'] ?: '—' }}</td>
                <td>{{ $r['working_days'] ?: '—' }}</td>
                <td>{{ $r['available_slots'] ?: '—' }}</td>
                <td>{{ $r['break_time'] ?: '—' }}</td>
                <td class="seq">{{ $r['documents_count'] }}</td>
                <td>{{ $r['profile_status'] ?: $r['account_status'] ?: '—' }}</td>
                <td>{{ $r['created_at'] ?: '—' }}</td>
            </tr>
        @empty
            <tr><td colspan="15" style="text-align:center;padding:10px;">No therapists match the selected filters.</td></tr>
        @endforelse
    </tbody>
</table>
</body>
</html>
