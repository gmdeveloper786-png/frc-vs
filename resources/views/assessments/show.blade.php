@extends('layouts.app')
@section('title', 'Assessment Details')
@section('page-title', 'Assessment Details')

@push('styles')
<style>
.assessment-show-page .assessment-info-table {
    table-layout: auto;
}
.assessment-show-children-table {
    width: 100%;
    max-width: 100%;
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
}
.assessment-show-children-table .table-frc {
    min-width: 36rem;
    width: 100%;
}
.assessment-show-children-table .table-frc thead th,
.assessment-show-children-table .table-frc tbody td {
    white-space: nowrap;
}
.assessment-show-children-table .assessment-show-disabilities-cell {
    white-space: normal;
    min-width: 9rem;
    max-width: 16rem;
}
.assessment-show-children-table .assessment-show-disabilities-cell .child-show-tag-list {
    gap: 4px;
}
.assessment-show-children-table .assessment-show-disabilities-cell .child-show-tag {
    font-size: 11px;
    padding: 3px 8px;
    line-height: 1.35;
    max-width: 100%;
    overflow-wrap: anywhere;
    word-break: break-word;
    white-space: normal;
}
.assessment-show-disabilities-more {
    display: inline-flex;
    align-items: center;
    padding: 3px 8px;
    border-radius: 6px;
    font-size: 11px;
    font-weight: 600;
    line-height: 1.35;
    color: var(--teal-dark, #006666);
    background: var(--teal-light, #e6f5f5);
    border: 1px solid rgba(0, 128, 128, 0.3);
    white-space: nowrap;
    flex-shrink: 0;
    cursor: default;
}
</style>
@endpush

@section('content')

<div class="mt-3 mb-3">
    <a href="{{ route('assessments.index') }}" class="btn-outline-teal assessment-back"><i
            class="fa-solid fa-arrow-left"></i> Back</a>
</div>
<div class="row g-3 assessment-show-page">
    <div class="col-12 col-lg-4 min-w-0">
        <div class="card-frc">
            <h6 style="font-family:'Poppins',sans-serif;color:var(--navy);margin-bottom:16px;">Assessment Info</h6>
            <table class="assessment-info-table" style="width:100%;font-size:14px;">
                <tr><td style="color:var(--text-muted);padding:7px 0;">Date</td><td style="font-weight:500;">{{ $assessment->date->format('d M Y') }}</td></tr>
                <tr><td style="color:var(--text-muted);padding:7px 0;">Day</td><td>{{ $assessment->day }}</td></tr>
                <tr><td style="color:var(--text-muted);padding:7px 0;">Time</td><td>{{ date('g:i A', strtotime($assessment->time)) }}</td></tr>
                <tr><td style="color:var(--text-muted);padding:7px 0;">Branch</td><td>{{ $assessment->branch?->name ?? '—' }}</td></tr>
                <tr><td style="color:var(--text-muted);padding:7px 0;">Service</td><td>{{ $assessment->services->pluck('name')->join(', ') ?: '—' }}</td></tr>
                <tr><td style="color:var(--text-muted);padding:7px 0;">Therapist</td><td>{{ $assessment->therapist?->full_name ?? ($assessment->status === 'draft' ? 'Not assigned' : '—') }}</td></tr>
                <tr><td style="color:var(--text-muted);padding:7px 0;">Status</td><td><span class="badge-status badge-{{ $assessment->status === 'cancelled' ? 'cancelled' : $assessment->status }}">{{ $assessment->statusLabel() }}</span></td></tr>
                @if($assessment->status === 'completed')
                    <tr><td style="color:var(--text-muted);padding:7px 0;">Completed</td><td>{{ $assessment->completed_at?->format('d M Y, h:i A') ?? '—' }}</td></tr>
                    @if($assessment->completedBy)<tr><td style="color:var(--text-muted);padding:7px 0;">Completed by</td><td>{{ $assessment->completedBy->full_name }}</td></tr>@endif
                @endif
                @if($assessment->status === 'cancelled')
                    <tr><td style="color:var(--text-muted);padding:7px 0;">Cancelled at</td><td>{{ $assessment->cancelled_at?->format('d M Y, h:i A') ?? '—' }}</td></tr>
                    @if($assessment->cancelledBy)<tr><td style="color:var(--text-muted);padding:7px 0;">Cancelled by</td><td>{{ $assessment->cancelledBy->full_name }}</td></tr>@endif
                    @if($assessment->cancellation_reason)<tr><td style="color:var(--text-muted);padding:7px 0;vertical-align:top;">Cancellation reason</td><td style="white-space:pre-wrap;">{{ $assessment->cancellation_reason }}</td></tr>@endif
                @endif
            </table>
            @if($assessment->assessment_notes)
                <hr style="border-color:var(--border-soft);">
                <h6 style="font-family:'Poppins',sans-serif;color:var(--navy);margin-bottom:8px;">Completion notes</h6>
                <p style="font-size:14px;color:var(--text-muted);white-space:pre-wrap;overflow-wrap:anywhere;word-break:break-word;max-width:100%;">{{ $assessment->assessment_notes }}</p>
            @endif
        </div>
       
    </div>
    <div class="col-12 col-lg-8 min-w-0">
        <div class="card-frc mb-3">
            <div class="card-header-frc">
                <h6 class="card-title-frc"><i class="fa-solid fa-children me-2" style="color:var(--teal);"></i>Assigned Children ({{ $assessment->children->count() }})</h6>
            </div>
            @if($assessment->children->isEmpty())
                <div class="empty-state" style="padding:24px;"><p>No children assigned to this assessment.</p></div>
            @else
                <div class="table-responsive assessment-show-children-table">
                    <table class="table-frc mb-0">
                        <thead><tr><th>GR No.</th><th>Name</th><th>Age</th><th class="assessment-show-disabilities-cell">Present Complaints</th><th>Status</th></tr></thead>
                        <tbody>
                            @foreach($assessment->children as $child)
                                @php
                                    $sortedDisabilities = $child->disabilities->sortBy(fn ($d) => [strcasecmp($d->name, 'Other') === 0 ? 1 : 0, strtolower($child->disabilityLabel($d))]);
                                    $visibleDisabilities = $sortedDisabilities->take(2);
                                    $extraDisabilityCount = max(0, $sortedDisabilities->count() - 2);
                                    $allDisabilityLabels = $sortedDisabilities->map(fn ($d) => $child->disabilityLabel($d))->join(', ');
                                @endphp
                                <tr>
                                    <td style="font-weight:500;font-family:monospace;">{{ $child->gr_number ?? '—' }}</td>
                                    <td style="font-weight:500;"><a href="{{ route('children.show', $child->id) }}" style="color:var(--navy);">{{ $child->full_name }}</a></td>
                                    <td>{{ $child->age ? $child->age . 'y' : '—' }}</td>
                                    <td class="assessment-show-disabilities-cell">
                                        @if($sortedDisabilities->isNotEmpty())
                                            <div class="child-show-tag-list">
                                                @foreach($visibleDisabilities as $disability)
                                                    <span class="child-show-tag">{{ $child->disabilityLabel($disability) }}</span>
                                                @endforeach
                                                @if($extraDisabilityCount > 0)
                                                    <span class="assessment-show-disabilities-more" title="{{ $allDisabilityLabels }}">+{{ $extraDisabilityCount }} more</span>
                                                @endif
                                            </div>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                    <td><span class="badge-status badge-{{ $child->status }}">{{ ucfirst($child->status) }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        @include('assessment-forms._cards', [
            'assessment' => $assessment,
            'canManageAssessmentForms' => false,
        ])
    </div>
</div>

@if(auth()->user()->isSuperAdmin() && ! in_array($assessment->status, ['completed','cancelled'], true))
<div class="modal fade" id="cancelAssessmentModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content" style="border-radius:12px;">
            <div class="modal-header">
                <h6 class="modal-title">Cancel assessment</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('assessments.cancel', $assessment) }}" method="POST">
                @csrf
                <div class="modal-body">
                    <label class="form-label">Reason <span class="text-danger">*</span></label>
                    <textarea name="cancellation_reason" class="form-control" rows="3" required placeholder="Why is this assessment being cancelled?"></textarea>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-outline-teal" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn-teal">Confirm cancel</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endsection
