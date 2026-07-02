@php
    use App\Models\SessionDailyProgressNote;
    $prefix = $fieldPrefix ?? '';
    $idPrefix = $idPrefix ?? 'frcDailyProgress';
@endphp
<div class="daily-progress-note-form">
    <h6 class="text-uppercase small fw-bold mb-3" style="color:var(--navy);letter-spacing:.04em;">Daily Progress Note Form</h6>

    <div class="row g-3 mb-3 daily-progress-meta-fields">
        <div class="col-12 col-sm-6 col-lg-4">
            <label class="form-label small fw-semibold mb-1 daily-progress-field-label" for="{{ $idPrefix }}ChildName">Child name</label>
            <input type="text" class="form-control form-control-sm" id="{{ $idPrefix }}ChildName" value="" disabled readonly>
        </div>
        <div class="col-12 col-sm-6 col-lg-4">
            <label class="form-label small fw-semibold mb-1 daily-progress-field-label" for="{{ $idPrefix }}SessionDate">Session date</label>
            <input type="text" class="form-control form-control-sm" id="{{ $idPrefix }}SessionDate" value="" disabled readonly>
        </div>
        <div class="col-12 col-lg-4">
            <label class="form-label small fw-semibold mb-1 daily-progress-field-label" for="{{ $idPrefix }}SessionNumber">Session number</label>
            <input type="text" class="form-control form-control-sm" id="{{ $idPrefix }}SessionNumber" value="" disabled readonly>
        </div>
    </div>

    <div class="mb-3">
        <label class="form-label small fw-semibold" style="color:var(--navy);">Daily progress <span class="text-danger">*</span></label>
        <textarea name="{{ $prefix }}daily_progress" class="form-control" rows="4" maxlength="5000" required placeholder="Describe today's progress…"></textarea>
    </div>

    <div class="mb-3" id="{{ $idPrefix }}BehavioursField">
        <div class="small fw-semibold mb-2" style="color:var(--navy);">Child's behaviour during session <span class="text-danger">*</span></div>
        <div class="daily-progress-behaviours-grid" role="group" aria-labelledby="{{ $idPrefix }}BehavioursLabel">
            @foreach(SessionDailyProgressNote::BEHAVIOURS as $key => $label)
                <label class="daily-progress-behaviour-option" for="{{ $idPrefix }}Behaviour{{ $key }}">
                    <input
                        class="daily-progress-behaviour-input"
                        type="checkbox"
                        name="{{ $prefix }}child_behaviours[]"
                        value="{{ $key }}"
                        id="{{ $idPrefix }}Behaviour{{ $key }}"
                    >
                    <span class="daily-progress-behaviour-label">{{ $label }}</span>
                </label>
            @endforeach
        </div>
        <div class="invalid-feedback d-block small mt-1 d-none" id="{{ $idPrefix }}BehavioursError">Select at least one behaviour.</div>
        @error('child_behaviours')
            <div class="invalid-feedback d-block small mt-1">{{ $message }}</div>
        @enderror
    </div>

    <div class="mb-1">
        <div class="small fw-semibold mb-2" style="color:var(--navy);">Level of support <span class="text-danger">*</span></div>
        <div class="daily-progress-support-grid" role="radiogroup">
            @foreach(SessionDailyProgressNote::SUPPORT_LEVELS as $key => $label)
                <label class="daily-progress-support-option" for="{{ $idPrefix }}Support{{ $key }}">
                    <input class="daily-progress-support-input" type="radio" name="{{ $prefix }}support_level" value="{{ $key }}" id="{{ $idPrefix }}Support{{ $key }}" required>
                    <span class="daily-progress-support-label">{{ $label }}</span>
                </label>
            @endforeach
        </div>
    </div>
</div>
