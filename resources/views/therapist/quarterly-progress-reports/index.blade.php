@extends('layouts.app')
@section('title', 'Quarterly Progress Reports')
@section('page-title', 'Quarterly Progress Reports')

@push('styles')
<style>
.quarterly-reports-table .quarterly-report-child-cell {
    white-space: normal;
    min-width: 12rem;
}
.quarterly-reports-table .quarterly-report-actions {
    display: flex;
    gap: 7px;
    align-items: center;
    flex-wrap: wrap;
}
.quarterly-reports-table .quarterly-report-delete {
    border-color: var(--danger);
    color: var(--danger);
}
.quarterly-reports-table .quarterly-report-delete:hover {
    background: var(--danger);
    color: #fff;
}
@media (max-width: 575.98px) {
    .quarterly-reports-page .card-header-frc {
        align-items: stretch;
        gap: 10px;
    }
    .quarterly-reports-page .btn-view-all {
        justify-content: center;
        width: 100%;
    }
}
</style>
@endpush

@section('content')
<div class="card-frc card-frc--list-page mb-4 quarterly-reports-page">
    <div class="card-header-frc">
        <h6 class="card-title-frc mb-0">
            <i class="fa-solid fa-file-lines me-2" style="color:var(--teal);"></i>
            Quarterly Reports ({{ $reports->total() }})
        </h6>
        <a href="{{ route('therapist.quarterly-progress-reports.create') }}" class="btn-teal btn-view-all" style="white-space:nowrap;">
            <i class="fa-solid fa-plus"></i> Add Report
        </a>
    </div>

    @if($reports->isEmpty())
        <div class="empty-state py-5">
            <i class="fa-solid fa-file-lines empty-icon" style="font-size:28px;"></i>
            <p class="mb-0 mt-2">No quarterly progress reports found.</p>
            <a href="{{ route('therapist.quarterly-progress-reports.create') }}" class="btn-teal mt-3">Add Report</a>
        </div>
    @else
        <div class="table-responsive quarterly-reports-table">
            <table class="table-frc mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Date</th>
                        <th>Patient</th>
                        <th>Service</th>
                        <th>Total Sessions</th>
                        <th>Rating</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($reports as $report)
                        <tr>
                            <td style="color:var(--text-muted);white-space:nowrap;">{{ $reports->firstItem() + $loop->index }}</td>
                            <td style="font-weight:500;white-space:nowrap;">{{ $report->report_date?->format('d M Y') ?? '-' }}</td>
                            <td class="quarterly-report-child-cell">
                                <span style="font-weight:600;color:var(--navy);">{{ $report->child?->full_name ?? '-' }}</span>
                                @if($report->child?->gr_number)
                                    <span style="display:block;font-size:12px;color:var(--text-muted);font-weight:500;font-family:monospace;">GR No: {{ $report->child->gr_number }}</span>
                                @endif
                            </td>
                            <td style="white-space:nowrap;">{{ $report->service?->name ?? '-' }}</td>
                            <td style="white-space:nowrap;">{{ $report->total_sessions }}</td>
                            <td style="white-space:nowrap;">
                                <span class="badge-status badge-publish">{{ $report->ratingLabel() }}</span>
                            </td>
                            <td>
                                <div class="quarterly-report-actions">
                                    <a href="{{ route('therapist.quarterly-progress-reports.show', $report) }}" class="btn-outline-teal btn-sm-frc">
                                        <i class="fa-solid fa-eye"></i> View
                                    </a>
                                    <a href="{{ route('therapist.quarterly-progress-reports.edit', $report) }}" class="btn-outline-teal btn-sm-frc">
                                        <i class="fa-solid fa-pen"></i> Edit
                                    </a>
                                    <form action="{{ route('therapist.quarterly-progress-reports.destroy', $report) }}" method="POST" class="m-0">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-outline-teal btn-sm-frc quarterly-report-delete" data-confirm="Delete this report?">
                                            <i class="fa-solid fa-trash"></i> Delete
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if($reports->hasPages())
            <div class="frc-list-pagination" aria-label="Quarterly reports pages">
                {{ $reports->onEachSide(1)->links() }}
            </div>
        @endif
    @endif
</div>
@endsection
