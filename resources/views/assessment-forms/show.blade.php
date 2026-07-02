@extends('layouts.app')
@section('title', $formTitle)
@section('page-title', $formTitle)

@push('styles')
<style>
.assessment-form-page .assessment-form-summary {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
    gap: 10px 18px;
    margin-bottom: 18px;
    padding-bottom: 16px;
    border-bottom: 1px solid var(--border-soft);
}
.assessment-form-page .assessment-form-summary-label {
    color: var(--text-muted);
    font-size: 12px;
    margin-bottom: 2px;
}
.assessment-form-page .assessment-form-summary-value {
    color: var(--navy);
    font-size: 14px;
    font-weight: 600;
    overflow-wrap: anywhere;
}
.assessment-form-section {
    padding: 16px 0;
    border-top: 1px solid var(--border-soft);
}
.assessment-form-section:first-of-type {
    border-top: 0;
    padding-top: 0;
}
.assessment-form-section h6 {
    color: var(--navy);
    font-family: 'Poppins', sans-serif;
    margin-bottom: 12px;
}
.assessment-form-response-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 12px 18px;
}
.assessment-form-response-item--wide {
    grid-column: 1 / -1;
}
.assessment-form-response-label {
    color: var(--text-muted);
    font-size: 12px;
    margin-bottom: 3px;
}
.assessment-form-response-value {
    color: var(--navy);
    font-size: 14px;
    font-weight: 500;
}
.assessment-form-response-nested {
    margin-top: 10px;
    padding-top: 10px;
    border-top: 1px dashed var(--border-soft);
}
.assessment-form-response-nested-item + .assessment-form-response-nested-item {
    margin-top: 8px;
}
.assessment-form-chip-list {
    display: flex;
    flex-wrap: wrap;
    gap: 5px;
}
.assessment-form-chip {
    display: inline-flex;
    align-items: center;
    max-width: 100%;
    padding: 4px 8px;
    border-radius: 6px;
    background: var(--teal-light);
    color: var(--navy);
    font-size: 12px;
    font-weight: 600;
    overflow-wrap: anywhere;
}
.assessment-form-header-actions {
    display: flex;
    gap: 6px;
    flex-wrap: wrap;
    justify-content: flex-end;
}
.assessment-form-delete-button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    border-radius: var(--radius-btn);
    border: 1.5px solid var(--danger);
    background: #fff;
    color: var(--danger);
    padding: 7px 12px;
    font-weight: 600;
}
@media (max-width: 575.98px) {
    .assessment-form-page .card-header-frc {
        align-items: flex-start;
        gap: 10px;
        flex-direction: column;
    }
    .assessment-form-header-actions {
        width: 100%;
        justify-content: flex-start;
    }
}
</style>
@endpush

@section('content')
@php
    $backRoute = auth()->user()?->isTherapist()
        ? route('therapist.assessments.show', $assessment)
        : route('assessments.show', $assessment);
    $canEditResponse = $canManageAssessmentForms && $response->service?->assessmentFormTemplate;
    $assessmentTime = filled($assessment->time)
        ? \Carbon\Carbon::parse($assessment->time)->format('h:i A')
        : null;
@endphp

<div class="mt-3 mb-3">
    <a href="{{ $backRoute }}" class="btn-outline-teal"><i class="fa-solid fa-arrow-left"></i> Back</a>
</div>

<div class="row justify-content-center g-3 assessment-form-page">
    <div class="col-12 col-xl-10 min-w-0">
        <div class="card-frc card-frc--panel">
            <div class="card-header-frc">
                <h6 class="card-title-frc"><i class="fa-solid fa-clipboard-check me-2" style="color:var(--teal);"></i>{{ $response->service?->name ?? 'Assessment Form' }}</h6>
                @if($canManageAssessmentForms)
                    <div class="assessment-form-header-actions">
                        @if($canEditResponse)
                            <a href="{{ route('therapist.assessments.forms.edit', [$assessment, $response->service]) }}" class="btn-outline-teal btn-sm-frc"><i class="fa-solid fa-pen"></i> Edit</a>
                        @endif
                        <form action="{{ route('therapist.assessments.forms.destroy', [$assessment, $response]) }}" method="POST" style="display:inline;">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="assessment-form-delete-button" data-confirm="Delete this submitted form?">
                                <i class="fa-solid fa-trash"></i> Delete
                            </button>
                        </form>
                    </div>
                @endif
            </div>

            <div class="assessment-form-summary">
                <div>
                    <div class="assessment-form-summary-label">Submitted</div>
                    <div class="assessment-form-summary-value">{{ $response->submitted_at?->format('d M Y h:i A') ?? '-' }}</div>
                </div>
                <div>
                    <div class="assessment-form-summary-label">Assessment Date</div>
                    <div class="assessment-form-summary-value">{{ $assessment->date->format('d M Y') }}{{ $assessmentTime ? ' '.$assessmentTime : '' }}</div>
                </div>
                <div>
                    <div class="assessment-form-summary-label">Branch</div>
                    <div class="assessment-form-summary-value">{{ $assessment->branch?->name ?? '-' }}</div>
                </div>
                <div>
                    <div class="assessment-form-summary-label">Therapist</div>
                    <div class="assessment-form-summary-value">{{ $response->therapist?->full_name ?? $assessment->therapist?->full_name ?? '-' }}</div>
                </div>
                
            </div>

            @if(empty($schema['sections']))
                <div class="empty-state" style="padding:20px;"><p>No form schema available.</p></div>
            @else
                @include('assessment-forms.partials.response-fields', [
                    'schema' => $schema,
                    'values' => $values ?? (array) $response->data,
                ])
            @endif
        </div>
    </div>
</div>
@endsection
