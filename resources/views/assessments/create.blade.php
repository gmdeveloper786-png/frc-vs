@extends('layouts.app')
@section('title', 'Schedule Assessment')
@section('page-title', 'Schedule Assessment')

@push('styles')
<style>
.assessment-create-page .assessment-block-extra {
    margin-top: 20px;
    padding-top: 20px;
    border-top: 2px solid var(--border-soft);
}
.assessment-create-page .assessment-block-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 12px;
}
.assessment-create-page .assessment-shared-children {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 10px 12px;
    margin-bottom: 14px;
    border: 1px solid var(--border-soft);
    border-radius: 6px;
    color: var(--text-muted);
    background: var(--bg-light);
    font-size: 13px;
}
.assessment-create-page .assessment-block-has-error {
    border-left: 3px solid var(--danger);
    padding-left: 12px;
}
.assessment-create-page .assessment-create-actions {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}
@media (max-width: 575.98px) {
    .assessment-create-page .assessment-create-actions > * {
        width: 100%;
        justify-content: center;
    }
}
</style>
@endpush

@section('content')
<div class="row justify-content-center assessment-create-page">
    <div class="col-12 col-lg-9">
        <form action="{{ route('assessments.store') }}" method="POST" class="form-frc" id="assessmentForm">
            @csrf

            <div class="form-section">
                <div class="form-section-title">
                    <i class="fa-solid fa-children" style="color:var(--teal);"></i> Assign Children
                </div>
                @include('partials.approved-child-checkboxes-field', [
                    'initialChildren' => $initialChildren,
                    'selectedIds' => old('child_ids', []),
                ])
                <small class="text-muted d-block mt-2">Selected children will be assigned to every assessment added below.</small>
            </div>

            <div id="multiAssessmentBanner" class="alert-frc warning mb-3" style="display:none;">
                <i class="fa-solid fa-layer-group"></i>
                <div>
                    <strong>Creating multiple assessments</strong>
                    <div class="small mt-1">Complete each assessment block below, then submit once.</div>
                </div>
            </div>

            <div id="assessmentBlocks">
                @include('assessments.partials.assessment-block', [
                    'blockIndex' => 0,
                    'branches' => $branches,
                    'services' => $services,
                ])

                @foreach(old('extra_assessments', []) as $extraIndex => $extraAssessment)
                    @include('assessments.partials.assessment-block', [
                        'blockIndex' => (int) $extraIndex,
                        'branches' => $branches,
                        'services' => $services,
                    ])
                @endforeach
            </div>

            <div class="assessment-create-actions">
                <button type="button" class="btn-outline-teal" id="addAnotherAssessmentBtn">
                    <i class="fa-solid fa-plus"></i> Add Another Assessment
                </button>
                <button type="submit" class="btn-teal">
                    <i class="fa-solid fa-check"></i> <span data-assessment-submit-label>Create Assessment</span>
                </button>
                <a href="{{ route('assessments.index') }}" class="btn-outline-teal">Cancel</a>
            </div>

            <template id="extraAssessmentBlockTemplate">
                @include('assessments.partials.assessment-block', [
                    'blockIndex' => '__INDEX__',
                    'branches' => $branches,
                    'services' => $services,
                ])
            </template>
        </form>
    </div>
</div>
@endsection

@push('scripts')
@include('assessments.partials.assessment-multi-block-scripts')
@include('partials.approved-child-picker-scripts', [
    'pickerMode' => 'checkboxes',
    'initialChildren' => $initialChildren,
    'pickerId' => 'approvedChildPicker',
])
@endpush
