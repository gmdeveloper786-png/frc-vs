@once
@push('styles')
<style>
.assessment-form-card-list {
    display: grid;
    gap: 10px;
}
.assessment-form-card-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 12px 0;
    border-top: 1px solid var(--border-soft);
}
.assessment-form-card-item:first-child {
    border-top: 0;
    padding-top: 0;
}
.assessment-form-card-item:last-child {
    padding-bottom: 0;
}
.assessment-form-card-title {
    font-weight: 600;
    color: var(--navy);
    overflow-wrap: anywhere;
}
.assessment-form-card-meta {
    color: var(--text-muted);
    font-size: 12px;
    margin-top: 3px;
}
.assessment-form-card-actions {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 6px;
    flex-wrap: wrap;
}
.assessment-form-icon-button {
    width: 34px;
    height: 34px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border-radius: var(--radius-btn);
    border: 1.5px solid var(--teal);
    background: #fff;
    color: var(--teal);
    text-decoration: none;
}
.assessment-form-icon-button:hover {
    background: var(--teal);
    color: #fff;
}
.assessment-form-delete-button {
    width: 34px;
    height: 34px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border-radius: var(--radius-btn);
    border: 1.5px solid var(--danger);
    background: #fff;
    color: var(--danger);
}
@media (max-width: 575.98px) {
    .assessment-form-card-item {
        align-items: flex-start;
        flex-direction: column;
    }
    .assessment-form-card-actions {
        width: 100%;
        justify-content: flex-start;
    }
}
</style>
@endpush
@endonce

@php
    $canManageAssessmentForms = $canManageAssessmentForms ?? false;
    $responsesByServiceId = $assessment->formResponses->keyBy('service_id');
@endphp

<div class="card-frc card-frc--panel mb-3">
    <div class="card-header-frc">
        <h6 class="card-title-frc"><i class="fa-solid fa-clipboard-list me-2" style="color:var(--teal);"></i>Assessment Forms</h6>
    </div>

    @if($assessment->services->isEmpty())
        <div class="empty-state" style="padding:20px;"><p>No services linked with this assessment.</p></div>
    @else
        <div class="assessment-form-card-list">
            @foreach($assessment->services as $service)
                @php
                    $template = $service->assessmentFormTemplate;
                    $response = $responsesByServiceId->get($service->id);
                @endphp
                <div class="assessment-form-card-item">
                    <div class="min-w-0">
                        <div class="assessment-form-card-title">{{ $service->name }}</div>
                        <div class="assessment-form-card-meta">
                            @if($response)
                                Submitted{{ $response->submitted_at ? ' on '.$response->submitted_at->format('d M Y, h:i A') : '' }}
                                @if($response->therapist)
                                    by {{ $response->therapist->full_name }}
                                @endif
                            @elseif($template)
                                {{ $template->name }}
                            @else
                                No form linked
                            @endif
                        </div>
                    </div>
                    <div class="assessment-form-card-actions">
                        @if($response)
                            <span class="badge-status badge-completed">Submitted</span>
                            <a href="{{ route('assessment-forms.show', [$assessment, $response]) }}" class="btn-outline-teal btn-sm-frc">View</a>
                            @if($canManageAssessmentForms && $template && $template->status === 'publish')
                                <a href="{{ route('therapist.assessments.forms.edit', [$assessment, $service]) }}" class="assessment-form-icon-button" title="Edit form" aria-label="Edit form"><i class="fa-solid fa-pen"></i></a>
                            @endif
                            @if($canManageAssessmentForms)
                                <form action="{{ route('therapist.assessments.forms.destroy', [$assessment, $response]) }}" method="POST" style="display:inline;">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="assessment-form-delete-button" title="Delete form" aria-label="Delete form" data-confirm="Delete this submitted form?">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </form>
                            @endif
                        @elseif($template && $template->status === 'publish')
                            <span class="badge-status badge-draft">Pending</span>
                            @if($canManageAssessmentForms)
                                <a href="{{ route('therapist.assessments.forms.edit', [$assessment, $service]) }}" class="btn-teal btn-sm-frc"><i class="fa-solid fa-plus"></i> Add</a>
                            @endif
                        @elseif($template)
                            <span class="badge-status badge-draft">Template Draft</span>
                        @else
                            <span class="badge-status badge-draft">No Form</span>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
