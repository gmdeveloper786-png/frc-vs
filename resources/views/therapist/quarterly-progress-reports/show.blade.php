@extends('layouts.app')
@section('title', 'Quarterly Progress Report')
@section('page-title', 'Quarterly Progress Report')

@php
    use App\Models\QuarterlyProgressReport;

    $keyAreaLabels = collect($report->key_areas ?? [])
        ->map(fn ($area) => QuarterlyProgressReport::KEY_AREAS[$area] ?? $area)
        ->filter()
        ->values();
@endphp

@push('styles')
<style>
.quarterly-report-show-page .quarterly-report-show-actions {
    display: flex;
    gap: 8px;
    align-items: center;
    flex-wrap: wrap;
}
.quarterly-report-show-page .quarterly-report-delete {
    border-color: var(--danger);
    color: var(--danger);
}
.quarterly-report-show-page .quarterly-report-delete:hover {
    background: var(--danger);
    color: #fff;
}
.quarterly-report-show-page .quarterly-report-meta-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
    gap: 16px 22px;
    padding-bottom: 18px;
    border-bottom: 1px solid var(--border-soft);
    margin-bottom: 18px;
}
.quarterly-report-show-page .quarterly-report-meta-label,
.quarterly-report-show-page .quarterly-report-section-label {
    color: var(--text-muted);
    font-size: 12px;
    margin-bottom: 4px;
}
.quarterly-report-show-page .quarterly-report-meta-value {
    color: var(--navy);
    font-weight: 600;
}
.quarterly-report-show-page .quarterly-report-section {
    padding-bottom: 18px;
    margin-bottom: 18px;
    border-bottom: 1px solid var(--border-soft);
}
.quarterly-report-show-page .quarterly-report-section:last-child {
    padding-bottom: 0;
    margin-bottom: 0;
    border-bottom: 0;
}
.quarterly-report-show-page .quarterly-report-text {
    color: var(--navy);
    font-size: 14px;
    line-height: 1.65;
    white-space: pre-wrap;
    overflow-wrap: anywhere;
}
.quarterly-report-show-page .quarterly-report-chip-list {
    display: flex;
    flex-wrap: wrap;
    gap: 7px;
}
.quarterly-report-show-page .quarterly-report-chip {
    display: inline-flex;
    align-items: center;
    padding: 5px 9px;
    border-radius: 6px;
    color: var(--navy);
    background: var(--teal-light);
    font-size: 12px;
    font-weight: 600;
}
@media (max-width: 575.98px) {
    .quarterly-report-show-page .card-header-frc,
    .quarterly-report-show-page .quarterly-report-show-actions {
        align-items: stretch;
    }
    .quarterly-report-show-page .quarterly-report-show-actions,
    .quarterly-report-show-page .quarterly-report-show-actions .btn-outline-teal,
    .quarterly-report-show-page .quarterly-report-show-actions form,
    .quarterly-report-show-page .quarterly-report-show-actions button {
        width: 100%;
        justify-content: center;
    }
}
</style>
@endpush

@section('content')
<div class="mt-3 mb-3">
    <a href="{{ route('therapist.quarterly-progress-reports.index') }}" class="btn-outline-teal">
        <i class="fa-solid fa-arrow-left"></i> Back
    </a>
</div>

<div class="card-frc card-frc--panel quarterly-report-show-page">
    <div class="card-header-frc">
        <h6 class="card-title-frc mb-0">
            <i class="fa-solid fa-file-lines me-2" style="color:var(--teal);"></i>
            Quarterly Progress Report
        </h6>
        <div class="quarterly-report-show-actions">
            <a href="{{ route('therapist.quarterly-progress-reports.edit', $report) }}" class="btn-outline-teal">
                <i class="fa-solid fa-pen"></i> Edit
            </a>
            <form action="{{ route('therapist.quarterly-progress-reports.destroy', $report) }}" method="POST" class="m-0">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn-outline-teal quarterly-report-delete" data-confirm="Delete this report?">
                    <i class="fa-solid fa-trash"></i> Delete
                </button>
            </form>
        </div>
    </div>

    <div class="quarterly-report-meta-grid">
        <div>
            <div class="quarterly-report-meta-label">Patient Name</div>
            <div class="quarterly-report-meta-value">{{ $report->child?->full_name ?? '-' }}</div>
            @if($report->child?->gr_number)
                <div style="font-size:12px;color:var(--text-muted);font-family:monospace;">GR No: {{ $report->child->gr_number }}</div>
            @endif
        </div>
        <div>
            <div class="quarterly-report-meta-label">Service</div>
            <div class="quarterly-report-meta-value">{{ $report->service?->name ?? '-' }}</div>
        </div>
        <div>
            <div class="quarterly-report-meta-label">Therapist</div>
            <div class="quarterly-report-meta-value">{{ $report->therapist?->full_name ?? '-' }}</div>
        </div>
        <div>
            <div class="quarterly-report-meta-label">Total Sessions</div>
            <div class="quarterly-report-meta-value">{{ $report->total_sessions }}</div>
        </div>
        <div>
            <div class="quarterly-report-meta-label">Date</div>
            <div class="quarterly-report-meta-value">{{ $report->report_date?->format('d M Y') ?? '-' }}</div>
        </div>
    </div>

    <div class="quarterly-report-section">
        <h6 style="font-family:'Poppins',sans-serif;color:var(--navy);margin-bottom:10px;">Quarterly Progress Overview</h6>
        <div class="quarterly-report-text">{{ $report->progress_overview ?: '-' }}</div>
    </div>

    <div class="quarterly-report-section">
        <h6 style="font-family:'Poppins',sans-serif;color:var(--navy);margin-bottom:10px;">Key Areas of Progress</h6>
        @if($keyAreaLabels->isEmpty())
            <div class="quarterly-report-text">-</div>
        @else
            <div class="quarterly-report-chip-list">
                @foreach($keyAreaLabels as $label)
                    <span class="quarterly-report-chip">{{ $label }}</span>
                @endforeach
            </div>
        @endif
    </div>

    <div class="quarterly-report-section">
        <h6 style="font-family:'Poppins',sans-serif;color:var(--navy);margin-bottom:10px;">Overall Progress Rating</h6>
        <span class="badge-status badge-publish">{{ $report->ratingLabel() }}</span>
    </div>

    <div class="quarterly-report-section">
        <h6 style="font-family:'Poppins',sans-serif;color:var(--navy);margin-bottom:10px;">Recommendations & Future Focus Areas</h6>
        <div class="quarterly-report-text">{{ $report->recommendations ?: '-' }}</div>
    </div>
</div>
@endsection
