@extends('layouts.app')
@section('title', 'Parent Feedback')
@section('page-title', 'Parent Feedback Detail')

@php
    use App\Models\ParentFeedbackForm;

    $progress = (array) ($feedback->progress_evaluation ?? []);
    $readOnly = $readOnly ?? false;
    $indexRoute = $indexRoute ?? route('child.parent-feedback.index');
@endphp

@push('styles')
<style>
.parent-feedback-show .parent-feedback-show-actions {
    display: flex;
    gap: 8px;
    align-items: center;
    flex-wrap: wrap;
}
.parent-feedback-show .parent-feedback-delete {
    border-color: var(--danger);
    color: var(--danger);
}
.parent-feedback-show .parent-feedback-delete:hover {
    background: var(--danger);
    color: #fff;
}
.parent-feedback-show .parent-feedback-meta-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
    gap: 16px 22px;
    padding-bottom: 18px;
    border-bottom: 1px solid var(--border-soft);
    margin-bottom: 18px;
}
.parent-feedback-show .parent-feedback-label {
    color: var(--text-muted);
    font-size: 12px;
    margin-bottom: 4px;
}
.parent-feedback-show .parent-feedback-value {
    color: var(--navy);
    font-weight: 600;
}
.parent-feedback-show .parent-feedback-section {
    padding-bottom: 18px;
    margin-bottom: 18px;
    border-bottom: 1px solid var(--border-soft);
}
.parent-feedback-show .parent-feedback-section:last-child {
    padding-bottom: 0;
    margin-bottom: 0;
    border-bottom: 0;
}
.parent-feedback-show .parent-feedback-text {
    color: var(--navy);
    font-size: 14px;
    line-height: 1.65;
    white-space: pre-wrap;
    overflow-wrap: anywhere;
}
.parent-feedback-show .parent-feedback-chip {
    display: inline-flex;
    align-items: center;
    padding: 5px 9px;
    border-radius: 6px;
    color: var(--navy);
    background: var(--teal-light);
    font-size: 12px;
    font-weight: 600;
}
.parent-feedback-show .parent-feedback-rating-table {
    min-width: 620px;
}
@media (max-width: 575.98px) {
    .parent-feedback-show .card-header-frc,
    .parent-feedback-show .parent-feedback-show-actions {
        align-items: stretch;
    }
    .parent-feedback-show .parent-feedback-show-actions,
    .parent-feedback-show .parent-feedback-show-actions .btn-outline-teal,
    .parent-feedback-show .parent-feedback-show-actions form,
    .parent-feedback-show .parent-feedback-show-actions button {
        width: 100%;
        justify-content: center;
    }
}
</style>
@endpush

@section('content')
<div class="mt-3 mb-3">
    <a href="{{ $indexRoute }}" class="btn-outline-teal">
        <i class="fa-solid fa-arrow-left"></i> Back
    </a>
</div>

<div class="card-frc card-frc--panel parent-feedback-show">
    <div class="card-header-frc">
        <h6 class="card-title-frc mb-0">
            <i class="fa-solid fa-message me-2" style="color:var(--teal);"></i>
            Parent Feedback Form
        </h6>
        @unless($readOnly)
        <div class="parent-feedback-show-actions">
            <a href="{{ route('child.parent-feedback.edit', $feedback) }}" class="btn-outline-teal">
                <i class="fa-solid fa-pen"></i> Edit
            </a>
            <form action="{{ route('child.parent-feedback.destroy', $feedback) }}" method="POST" class="m-0">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn-outline-teal parent-feedback-delete" data-confirm="Delete this feedback form?">
                    <i class="fa-solid fa-trash"></i> Delete
                </button>
            </form>
        </div>
        @endunless
    </div>

    <div class="parent-feedback-meta-grid">
        <div>
            <div class="parent-feedback-label">Child's Name</div>
            <div class="parent-feedback-value">{{ $feedback->child_name ?: '-' }}</div>
        </div>
        <div>
            <div class="parent-feedback-label">Parent Name</div>
            <div class="parent-feedback-value">{{ $feedback->parent_name ?: '-' }}</div>
        </div>
        <div>
            <div class="parent-feedback-label">Date</div>
            <div class="parent-feedback-value">{{ $feedback->feedback_date?->format('d M Y') ?? '-' }}</div>
        </div>
        <div>
            <div class="parent-feedback-label">Program Enrolled</div>
            <div class="parent-feedback-value">{{ $feedback->service?->name ?? '-' }}</div>
        </div>
    </div>

    <div class="parent-feedback-section">
        <h6 style="font-family:'Poppins',sans-serif;color:var(--navy);margin-bottom:10px;">Progress Evaluation</h6>
        <div class="table-responsive">
            <table class="table-frc parent-feedback-rating-table mb-0">
                <thead>
                    <tr>
                        <th>Area of Development</th>
                        <th>Rating</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach(ParentFeedbackForm::DEVELOPMENT_AREAS as $area => $areaLabel)
                        <tr>
                            <td style="font-weight:600;color:var(--navy);">{{ $areaLabel }}</td>
                            <td>
                                <span class="parent-feedback-chip">
                                    {{ ParentFeedbackForm::PROGRESS_RATINGS[$progress[$area] ?? ''] ?? '-' }}
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="parent-feedback-section">
        <h6 style="font-family:'Poppins',sans-serif;color:var(--navy);margin-bottom:10px;">Parent Satisfaction</h6>
        <div class="parent-feedback-meta-grid" style="border-bottom:0;margin-bottom:0;padding-bottom:0;">
            <div>
                <div class="parent-feedback-label">Satisfaction</div>
                <div class="parent-feedback-value">{{ $feedback->satisfactionLabel() }}</div>
            </div>
            <div>
                <div class="parent-feedback-label">Therapy/program meeting needs</div>
                <div class="parent-feedback-value">{{ $feedback->therapyNeedsLabel() }}</div>
            </div>
            <div>
                <div class="parent-feedback-label">Recommend services</div>
                <div class="parent-feedback-value">{{ $feedback->recommendServicesLabel() }}</div>
            </div>
        </div>
    </div>

    <div class="parent-feedback-section">
        <h6 style="font-family:'Poppins',sans-serif;color:var(--navy);margin-bottom:10px;">Parent Feedback</h6>
        <div class="mb-3">
            <div class="parent-feedback-label">Positive changes observed</div>
            <div class="parent-feedback-text">{{ $feedback->positive_changes ?: '-' }}</div>
        </div>
        <div class="mb-3">
            <div class="parent-feedback-label">Concerns / recommendations / additional support</div>
            <div class="parent-feedback-text">{{ $feedback->concerns_recommendations ?: '-' }}</div>
        </div>
        <div>
            <div class="parent-feedback-label">Overall Rating</div>
            <span class="badge-status badge-publish">{{ $feedback->overallRatingLabel() }}</span>
        </div>
    </div>
</div>
@endsection
