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
.assessment-form-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
    gap: 14px 18px;
}
.assessment-form-field--wide {
    grid-column: 1 / -1;
}
.assessment-form-check-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
    gap: 8px 12px;
}
.assessment-form-check {
    display: flex;
    align-items: flex-start;
    gap: 7px;
    color: var(--navy);
    font-size: 13px;
    line-height: 1.4;
}
.assessment-form-check input {
    margin-top: 2px;
    accent-color: var(--teal);
}
.assessment-form-nested-fields {
    margin-top: 12px;
}
.assessment-form-nested-field .form-label {
    margin-bottom: 6px;
}
.assessment-form-readonly-value {
    color: var(--navy);
    font-size: 14px;
    font-weight: 600;
    min-height: 28px;
    padding-top: 2px;
    overflow-wrap: anywhere;
    white-space: pre-wrap;
}
.assessment-form-readonly-chip-list {
    display: flex;
    flex-wrap: wrap;
    gap: 5px;
    min-height: 28px;
}
.assessment-form-readonly-chip {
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
@media (max-width: 575.98px) {
    .assessment-form-page .frc-form-actions {
        flex-direction: column;
        align-items: stretch;
    }
    .assessment-form-page .frc-form-actions .btn-teal,
    .assessment-form-page .frc-form-actions .btn-outline-teal {
        width: 100%;
        justify-content: center;
    }
}
</style>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.assessment-form-page form').forEach(function (form) {
        function syncConditionalFields() {
            form.querySelectorAll('.assessment-form-conditional-field').forEach(function (field) {
                var showField = field.getAttribute('data-show-when-field');
                var showValue = field.getAttribute('data-show-when-contains');
                var controls = Array.from(form.querySelectorAll('[data-assessment-form-field]')).filter(function (control) {
                    return control.getAttribute('data-assessment-form-field') === showField
                        && control.getAttribute('data-assessment-form-value') === showValue;
                });
                var active = controls.some(function (control) {
                    return control.checked;
                });

                field.style.display = active ? '' : 'none';
                field.querySelectorAll('input, textarea, select').forEach(function (input) {
                    input.disabled = ! active;
                    if (! active) {
                        input.value = '';
                    }
                });
            });
        }

        syncConditionalFields();
        form.addEventListener('change', syncConditionalFields);
    });
});
</script>
@endpush

@section('content')
@php
    $values = array_replace((array) ($defaultValues ?? []), (array) ($response?->data ?? []));
    $lockedFieldNames = match ($template->template_key) {
        'speech_therapy' => ['child_name', 'child_age', 'child_gender'],
        'behavioral_therapy' => ['child_name', 'child_age', 'child_gender'],
        'school_readiness' => ['child_name', 'child_age', 'child_gender', 'present_complaints'],
        'remedial_therapy' => ['child_name', 'child_age', 'child_gender', 'present_complaints'],
        'occupational_therapy' => ['child_name', 'child_age', 'child_gender', 'therapist_name'],
        'pediatric_physiotherapy' => ['child_name', 'child_age', 'child_gender'],
        default => [],
    };
@endphp

<div class="mt-3 mb-3">
    <a href="{{ route('therapist.assessments.show', $assessment) }}" class="btn-outline-teal"><i class="fa-solid fa-arrow-left"></i> Back</a>
</div>

<div class="row justify-content-center g-3 assessment-form-page">
    <div class="col-12 col-xl-10 min-w-0">
        <div class="card-frc card-frc--panel">
            <div class="card-header-frc">
                <h6 class="card-title-frc"><i class="fa-solid fa-clipboard-list me-2" style="color:var(--teal);"></i>{{ $service->name }}</h6>
            </div>

            <div class="assessment-form-summary">
                <div>
                    <div class="assessment-form-summary-label">Date</div>
                    <div class="assessment-form-summary-value">{{ $assessment->date->format('d M Y') }}</div>
                </div>
                <div>
                    <div class="assessment-form-summary-label">Time</div>
                    <div class="assessment-form-summary-value">{{ \Carbon\Carbon::parse($assessment->time)->format('h:i A') }}</div>
                </div>
                <div>
                    <div class="assessment-form-summary-label">Branch</div>
                    <div class="assessment-form-summary-value">{{ $assessment->branch?->name ?? '-' }}</div>
                </div>
                <div>
                    @if(in_array($template->template_key, ['speech_therapy', 'behavioral_therapy', 'school_readiness', 'remedial_therapy', 'pediatric_physiotherapy'], true))
                        <div class="assessment-form-summary-label">Therapist</div>
                        <div class="assessment-form-summary-value">{{ $assessment->therapist?->full_name ?? '-' }}</div>
                    @else
                        <div class="assessment-form-summary-label">Children</div>
                        <div class="assessment-form-summary-value">{{ $assessment->children->pluck('full_name')->join(', ') ?: '-' }}</div>
                    @endif
                </div>
            </div>

            @error('data')
                <div class="alert alert-danger py-2">{{ $message }}</div>
            @enderror

            <form action="{{ route('therapist.assessments.forms.update', [$assessment, $service]) }}" method="POST" class="form-frc">
                @csrf
                @method('PUT')

                @include('assessment-forms.partials.fields', [
                    'schema' => $schema,
                    'values' => $values,
                    'lockedFieldNames' => $lockedFieldNames,
                ])

                <div class="frc-form-actions">
                    <button type="submit" class="btn-teal"><i class="fa-solid fa-check"></i> Save Form</button>
                    <a href="{{ route('therapist.assessments.show', $assessment) }}" class="btn-outline-teal">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
