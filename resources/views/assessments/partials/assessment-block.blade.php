@php
    $rawBlockIndex = $blockIndex ?? 0;
    $isTemplate = $rawBlockIndex === '__INDEX__';
    $blockIndex = $isTemplate ? '__INDEX__' : (int) $rawBlockIndex;
    $isPrimary = ! $isTemplate && $blockIndex === 0;

    $fieldName = function (string $field) use ($isPrimary, $blockIndex): string {
        return $isPrimary ? $field : "extra_assessments[{$blockIndex}][{$field}]";
    };

    $fieldOld = function (string $field, mixed $default = null) use ($isPrimary, $isTemplate, $blockIndex): mixed {
        if ($isPrimary) {
            return old($field, $default);
        }

        return $isTemplate ? $default : old("extra_assessments.{$blockIndex}.{$field}", $default);
    };

    $fieldError = function (string $field) use ($isPrimary, $blockIndex): string {
        return $isPrimary ? $field : "extra_assessments.{$blockIndex}.{$field}";
    };

    $blockHasErrors = ! $isTemplate && collect([
        'date', 'time', 'branch_id', 'service_id', 'status', 'therapist_id',
    ])->contains(fn (string $field): bool => $errors->has($fieldError($field)));
@endphp

<div class="assessment-block{{ $isPrimary ? '' : ' assessment-block-extra' }}{{ $blockHasErrors ? ' assessment-block-has-error' : '' }}"
    data-assessment-block
    data-block-index="{{ $blockIndex }}"
    data-old-therapist-id="{{ $fieldOld('therapist_id', '') }}">

    @unless($isPrimary)
        <div class="assessment-block-header">
            <div class="form-section-title mb-0">
                <i class="fa-solid fa-clipboard-check" style="color:var(--teal);"></i>
                Assessment <span data-assessment-number>{{ $isTemplate ? '' : $blockIndex + 1 }}</span>
            </div>
            <button type="button" class="btn-outline-danger btn-sm" data-remove-assessment title="Remove this assessment">
                <i class="fa-solid fa-trash"></i> Remove
            </button>
        </div>
        <div class="assessment-shared-children">
            <i class="fa-solid fa-children"></i>
            Same children as selected in the first section.
        </div>
    @endunless

    <div class="form-section">
        <div class="form-section-title">
            <i class="fa-solid fa-clipboard-list" style="color:var(--teal);"></i>
            Assessment Details
        </div>
        <div class="row g-3">
            <div class="col-md-4">
                <label>Date <span style="color:var(--danger)">*</span></label>
                <input type="date" name="{{ $fieldName('date') }}" value="{{ $fieldOld('date') }}"
                    min="{{ now()->format('Y-m-d') }}" data-assessment-date
                    class="form-control @error($fieldError('date')) is-invalid @enderror">
                @error($fieldError('date')) <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-4">
                <label>Day (auto) <span style="color:var(--danger)">*</span></label>
                <input type="text" class="form-control" readonly placeholder="Auto-calculated"
                    data-assessment-day style="background:var(--bg-light);">
            </div>
            <div class="col-md-4">
                <label>Time <span style="color:var(--danger)">*</span></label>
                <input type="time" name="{{ $fieldName('time') }}" value="{{ $fieldOld('time') }}"
                    data-assessment-time class="form-control @error($fieldError('time')) is-invalid @enderror">
                @error($fieldError('time')) <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-4">
                <label>Branch <span style="color:var(--danger)">*</span></label>
                @if($branches->count() === 1)
                    @php $onlyBranch = $branches->first(); @endphp
                    <input type="hidden" name="{{ $fieldName('branch_id') }}" value="{{ $onlyBranch->id }}" data-assessment-branch>
                    <input type="text" class="form-control" value="{{ $onlyBranch->displayLabel() }}" readonly>
                @else
                    <select name="{{ $fieldName('branch_id') }}" data-assessment-branch
                        class="form-control @error($fieldError('branch_id')) is-invalid @enderror" required>
                        <option value="">Select Branch</option>
                        @foreach($branches as $branch)
                            <option value="{{ $branch->id }}" {{ (string) $fieldOld('branch_id') === (string) $branch->id ? 'selected' : '' }}>
                                {{ $branch->displayLabel() }}
                            </option>
                        @endforeach
                    </select>
                @endif
                @error($fieldError('branch_id')) <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-4">
                <label>Service <span style="color:var(--danger)">*</span></label>
                <select name="{{ $fieldName('service_id') }}" data-assessment-service
                    class="form-control @error($fieldError('service_id')) is-invalid @enderror">
                    <option value="">Select Service</option>
                    @foreach($services as $svc)
                        <option value="{{ $svc->id }}" {{ (int) $fieldOld('service_id') === $svc->id ? 'selected' : '' }}>{{ $svc->name }}</option>
                    @endforeach
                </select>
                @error($fieldError('service_id')) <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-4">
                <label>Status <span style="color:var(--danger)">*</span></label>
                <select name="{{ $fieldName('status') }}" class="form-control" data-assessment-status>
                    <option value="publish" {{ $fieldOld('status', 'publish') === 'publish' ? 'selected' : '' }}>Scheduled</option>
                    <option value="draft" {{ $fieldOld('status') === 'draft' ? 'selected' : '' }}>Draft</option>
                </select>
            </div>
        </div>
    </div>

    <div class="form-section">
        <div class="form-section-title">
            <i class="fa-solid fa-user-doctor" style="color:var(--teal);"></i> Therapist
        </div>
        @error($fieldError('therapist_id')) <div class="invalid-feedback d-block mb-2">{{ $message }}</div> @enderror
        <label>Therapist <span style="color:var(--danger)">*</span></label>
        <select name="{{ $fieldName('therapist_id') }}" data-assessment-therapist class="form-control">
            <option value="">Select branch &amp; service first</option>
        </select>
        <div data-assessment-therapist-hint style="display:none;margin-top:8px;font-size:13px;color:var(--danger);"></div>
        <small style="color:var(--text-muted);font-size:12px;display:block;margin-top:6px;">
            Required when status is Scheduled. Draft assessments may leave therapist unset. Therapists are filtered by branch and service.
        </small>
    </div>
</div>
