@php
    use App\Models\ParentFeedbackForm;

    $selectedServiceId = (int) old('service_id', $feedback->service_id);
    $selectedProgress = session()->hasOldInput()
        ? (array) old('progress_evaluation', [])
        : (array) ($feedback->progress_evaluation ?? []);
@endphp

@push('styles')
<style>
.parent-feedback-form-page .parent-feedback-meta-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 14px 18px;
}
.parent-feedback-form-page .parent-feedback-section {
    padding-top: 18px;
    margin-top: 18px;
    border-top: 1px solid var(--border-soft);
}
.parent-feedback-form-page .parent-feedback-section-title {
    font-family: 'Poppins', sans-serif;
    color: var(--navy);
    font-size: 17px;
    font-weight: 700;
    margin-bottom: 12px;
}
.parent-feedback-form-page .parent-feedback-rating-table {
    min-width: 720px;
}
.parent-feedback-form-page .parent-feedback-rating-table th,
.parent-feedback-form-page .parent-feedback-rating-table td {
    text-align: center;
    vertical-align: middle;
}
.parent-feedback-form-page .parent-feedback-rating-table th:first-child,
.parent-feedback-form-page .parent-feedback-rating-table td:first-child {
    text-align: left;
    width: 34%;
}
.parent-feedback-form-page .parent-feedback-check-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 8px 14px;
}
.parent-feedback-form-page .parent-feedback-check {
    display: flex;
    align-items: flex-start;
    gap: 7px;
    color: var(--navy);
    font-size: 14px;
    line-height: 1.4;
}
.parent-feedback-form-page .parent-feedback-check input {
    margin-top: 3px;
    accent-color: var(--teal);
}
@media (max-width: 575.98px) {
    .parent-feedback-form-page .frc-form-actions {
        flex-direction: column;
        align-items: stretch;
    }
    .parent-feedback-form-page .frc-form-actions .btn-teal,
    .parent-feedback-form-page .frc-form-actions .btn-outline-teal {
        width: 100%;
        justify-content: center;
    }
}
</style>
@endpush

<form action="{{ $action }}" method="POST" class="form-frc parent-feedback-form-page">
    @csrf
    @if($method !== 'POST')
        @method($method)
    @endif

    @if($serviceOptions->isEmpty())
        <div class="alert-frc warning mb-3">
            <i class="fa-solid fa-circle-info"></i>
            <div>No enrolled service found for your account.</div>
        </div>
    @endif

    <div class="parent-feedback-meta-grid">
        <div class="mb-3">
            <label>Child's Name</label>
            <input type="text" value="{{ $child->full_name }}" class="form-control" disabled>
        </div>

        <div class="mb-3">
            <label>Parent Name</label>
            <input type="text" value="{{ $child->father_name ?: '-' }}" class="form-control" disabled>
        </div>

        <div class="mb-3">
            <label>Date <span style="color:var(--danger)">*</span></label>
            <input type="date" name="feedback_date" value="{{ old('feedback_date', $feedback->feedback_date?->format('Y-m-d') ?? now()->toDateString()) }}" class="form-control @error('feedback_date') is-invalid @enderror">
            @error('feedback_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="mb-3">
            <label>Program Enrolled <span style="color:var(--danger)">*</span></label>
            <select name="service_id" class="form-control @error('service_id') is-invalid @enderror" @disabled($serviceOptions->isEmpty())>
                <option value="">Select service</option>
                @foreach($serviceOptions as $service)
                    <option value="{{ $service->id }}" @selected((int) $service->id === $selectedServiceId)>{{ $service->name }}</option>
                @endforeach
            </select>
            @error('service_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
    </div>

    <div class="parent-feedback-section">
        <h6 class="parent-feedback-section-title">Progress Evaluation</h6>
        <p class="text-muted small mb-3">Please rate the progress you have observed in your child:</p>

        <div class="table-responsive">
            <table class="table-frc parent-feedback-rating-table mb-0">
                <thead>
                    <tr>
                        <th>Area of Development</th>
                        @foreach(ParentFeedbackForm::PROGRESS_RATINGS as $ratingLabel)
                            <th>{{ $ratingLabel }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach(ParentFeedbackForm::DEVELOPMENT_AREAS as $area => $areaLabel)
                        <tr>
                            <td style="font-weight:600;color:var(--navy);">{{ $areaLabel }}</td>
                            @foreach(ParentFeedbackForm::PROGRESS_RATINGS as $ratingValue => $ratingLabel)
                                <td>
                                    <input type="radio" name="progress_evaluation[{{ $area }}]" value="{{ $ratingValue }}" @checked(($selectedProgress[$area] ?? null) === $ratingValue)>
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @error('progress_evaluation') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
        @error('progress_evaluation.*') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
    </div>

    <div class="parent-feedback-section">
        <h6 class="parent-feedback-section-title">Parent Satisfaction</h6>

        <div class="mb-3">
            <label>1. Overall, how satisfied are you with your child's progress? <span style="color:var(--danger)">*</span></label>
            <div class="parent-feedback-check-grid">
                @foreach(ParentFeedbackForm::SATISFACTION_LEVELS as $value => $label)
                    <label class="parent-feedback-check">
                        <input type="radio" name="satisfaction_level" value="{{ $value }}" @checked(old('satisfaction_level', $feedback->satisfaction_level) === $value)>
                        <span>{{ $label }}</span>
                    </label>
                @endforeach
            </div>
            @error('satisfaction_level') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
        </div>

        <div class="mb-3">
            <label>2. Do you feel the therapy/program is meeting your child's needs? <span style="color:var(--danger)">*</span></label>
            <div class="parent-feedback-check-grid">
                @foreach(ParentFeedbackForm::THERAPY_NEEDS_OPTIONS as $value => $label)
                    <label class="parent-feedback-check">
                        <input type="radio" name="therapy_needs_met" value="{{ $value }}" @checked(old('therapy_needs_met', $feedback->therapy_needs_met) === $value)>
                        <span>{{ $label }}</span>
                    </label>
                @endforeach
            </div>
            @error('therapy_needs_met') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
        </div>

        <div class="mb-0">
            <label>3. Would you recommend our services to other families? <span style="color:var(--danger)">*</span></label>
            <div class="parent-feedback-check-grid">
                @foreach(ParentFeedbackForm::YES_NO_OPTIONS as $value => $label)
                    <label class="parent-feedback-check">
                        <input type="radio" name="recommend_services" value="{{ $value }}" @checked(old('recommend_services', $feedback->recommend_services) === $value)>
                        <span>{{ $label }}</span>
                    </label>
                @endforeach
            </div>
            @error('recommend_services') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
        </div>
    </div>

    <div class="parent-feedback-section">
        <h6 class="parent-feedback-section-title">Parent Feedback</h6>

        <div class="mb-3">
            <label>What positive changes have you observed in your child? <span style="color:var(--danger)">*</span></label>
            <textarea name="positive_changes" rows="4" class="form-control @error('positive_changes') is-invalid @enderror">{{ old('positive_changes', $feedback->positive_changes) }}</textarea>
            @error('positive_changes') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="mb-3">
            <label>Any concerns, recommendations, or areas where you would like additional support?</label>
            <textarea name="concerns_recommendations" rows="4" class="form-control @error('concerns_recommendations') is-invalid @enderror">{{ old('concerns_recommendations', $feedback->concerns_recommendations) }}</textarea>
            @error('concerns_recommendations') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="mb-0">
            <label>Overall Rating <span style="color:var(--danger)">*</span></label>
            <div class="parent-feedback-check-grid">
                @foreach(ParentFeedbackForm::PROGRESS_RATINGS as $value => $label)
                    <label class="parent-feedback-check">
                        <input type="radio" name="overall_rating" value="{{ $value }}" @checked(old('overall_rating', $feedback->overall_rating) === $value)>
                        <span>{{ $label }}</span>
                    </label>
                @endforeach
            </div>
            @error('overall_rating') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
        </div>
    </div>

    <div class="frc-form-actions">
        <button type="submit" class="btn-teal" @disabled($serviceOptions->isEmpty())><i class="fa-solid fa-check"></i> Save Feedback</button>
        <a href="{{ route('child.parent-feedback.index') }}" class="btn-outline-teal">Cancel</a>
    </div>
</form>
