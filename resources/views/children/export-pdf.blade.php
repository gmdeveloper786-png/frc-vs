<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Children Export</title>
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
<h1>Children Directory — {{ frc_datetime() }} ({{ count($rows) }} records)</h1>
<table class="data">
    <thead>
        <tr>
            <th style="width:2.5%;">#</th>
            <th style="width:7%;">GR No.</th>
            <th style="width:9%;">Name / Father</th>
            <th style="width:8%;">NIC</th>
            <th style="width:9%;">Email / Phone</th>
            <th style="width:7%;">Gender / DOB / Age</th>
            <th style="width:9%;">Address</th>
            <th style="width:7%;">Branch</th>
            <th style="width:11%;">Complaints</th>
            <th style="width:8%;">Parent Notes</th>
            <th style="width:4%;">Docs</th>
            <th style="width:5%;">Assess / Enroll</th>
            <th style="width:6%;">Status</th>
            <th style="width:8%;">Approval / Rejection</th>
            <th style="width:7%;">Registered</th>
        </tr>
    </thead>
    <tbody>
        @forelse($rows as $r)
            <tr>
                <td class="seq">{{ $r['seq'] }}</td>
                <td>{{ $r['gr_number'] ?: '—' }}</td>
                <td>
                    <strong>{{ $r['full_name'] ?: '—' }}</strong>
                    @if($r['father_name'] !== '')
                        <br>S/D/O: {{ $r['father_name'] }}
                    @endif
                </td>
                <td>{{ $r['nic'] ?: '—' }}</td>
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
                    @if($r['age'] !== '')
                        ({{ $r['age'] }}y)
                    @endif
                </td>
                <td>{{ $r['address'] ?: '—' }}</td>
                <td>{{ $r['branch'] ?: '—' }}</td>
                <td>{{ $r['complaints'] ?: '—' }}</td>
                <td>{{ $r['parent_notes'] ?: '—' }}</td>
                <td class="seq">{{ $r['documents_count'] }}</td>
                <td class="seq">{{ $r['assessments_count'] }} / {{ $r['enrollments_count'] }}</td>
                <td>{{ $r['status'] ?: '—' }}</td>
                <td>
                    @if($r['approved_at'] !== '')
                        Approved: {{ $r['approved_at'] }}
                        @if($r['approved_by'] !== '')
                            ({{ $r['approved_by'] }})
                        @endif
                    @elseif($r['rejected_at'] !== '')
                        Rejected: {{ $r['rejected_at'] }}
                        @if($r['rejected_by'] !== '')
                            ({{ $r['rejected_by'] }})
                        @endif
                        @if($r['rejection_reason'] !== '')
                            <br>Reason: {{ $r['rejection_reason'] }}
                        @endif
                    @else
                        —
                    @endif
                </td>
                <td>{{ $r['created_at'] ?: '—' }}</td>
            </tr>
        @empty
            <tr><td colspan="15" style="text-align:center;padding:10px;">No children match the selected filters.</td></tr>
        @endforelse
    </tbody>
</table>
</body>
</html>
