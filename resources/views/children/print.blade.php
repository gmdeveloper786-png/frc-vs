<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Children Directory</title>
<style>
    :root {
        --navy: #11517c;
        --teal: #008080;
    }
    * { box-sizing: border-box; }
    @page {
        size: A4 landscape;
        margin: 10mm;
    }
    html, body {
        margin: 0;
        padding: 0;
        font-family: 'Segoe UI', system-ui, sans-serif;
        font-size: 11px;
        color: #1e293b;
        background: #fff;
    }
    body { padding: 16px 20px; }
    .toolbar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 10px;
        margin-bottom: 14px;
    }
    .btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 7px 14px;
        border-radius: 8px;
        font-size: 12px;
        font-weight: 600;
        text-decoration: none;
        cursor: pointer;
        border: 1.5px solid var(--teal);
    }
    .btn-primary { background: var(--teal); color: #fff; }
    .btn-outline { background: #fff; color: var(--teal); }
    h1 { font-size: 16px; margin: 0 0 10px 0; color: var(--navy); }
    table { width: 100%; border-collapse: collapse; }
    th, td {
        border: 1px solid #cbd5e1;
        padding: 5px 6px;
        text-align: left;
        vertical-align: top;
        font-size: 10px;
        line-height: 1.3;
    }
    th { background: #f1f5f9; font-weight: 600; color: var(--navy); }
    @media print {
        .toolbar { display: none !important; }
        body { padding: 0; }
    }
</style>
</head>
<body>
<div class="toolbar">
    <a href="{{ route('children.index', request()->query()) }}" class="btn btn-outline">← Back to Children</a>
    <button type="button" class="btn btn-primary" onclick="window.print()">Print</button>
</div>
<h1>Faizan Rehabilitation Centre — Children Directory ({{ count($rows) }} records · {{ frc_datetime() }})</h1>
<table>
    <thead>
        <tr>
            <th>#</th>
            <th>GR No.</th>
            <th>Full Name</th>
            <th>Father Name</th>
            <th>NIC</th>
            <th>Email</th>
            <th>Phone</th>
            <th>WhatsApp</th>
            <th>Gender / DOB / Age</th>
            <th>Address</th>
            <th>Branch</th>
            <th>Present Complaints</th>
            <th>Parent Notes</th>
            <th>Docs</th>
            <th>Assess / Enroll</th>
            <th>Status</th>
            <th>Approval / Rejection</th>
            <th>Registered</th>
        </tr>
    </thead>
    <tbody>
        @forelse($rows as $r)
            <tr>
                <td>{{ $r['seq'] }}</td>
                <td style="font-family:monospace;white-space:nowrap;">{{ $r['gr_number'] ?: '—' }}</td>
                <td><strong>{{ $r['full_name'] ?: '—' }}</strong></td>
                <td>{{ $r['father_name'] ?: '—' }}</td>
                <td style="font-family:monospace;white-space:nowrap;">{{ $r['nic'] ?: '—' }}</td>
                <td>{{ $r['email'] ?: '—' }}</td>
                <td>{{ $r['phone_number'] ?: '—' }}</td>
                <td>{{ $r['whatsapp_number'] ?: '—' }}</td>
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
                <td>{{ $r['documents_count'] }}</td>
                <td>{{ $r['assessments_count'] }} / {{ $r['enrollments_count'] }}</td>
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
                <td style="white-space:nowrap;">{{ $r['created_at'] ?: '—' }}</td>
            </tr>
        @empty
            <tr><td colspan="18" style="text-align:center;padding:16px;">No children match the selected filters.</td></tr>
        @endforelse
    </tbody>
</table>
</body>
</html>
