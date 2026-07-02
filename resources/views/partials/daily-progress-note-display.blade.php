@php
    $note = $dailyProgressNote ?? null;
@endphp
@if(! empty($note))
    <div class="daily-progress-note-display">
        <h6 class="text-uppercase small fw-bold mb-3" style="color:var(--navy);letter-spacing:.04em;">Daily Progress Note Form</h6>
        <dl class="row mb-0 small">
            <dt class="col-sm-4 text-muted mb-2">Child name</dt>
            <dd class="col-sm-8 mb-2 fw-semibold" style="color:var(--navy);">{{ $note['child_name'] ?? '—' }}</dd>

            <dt class="col-sm-4 text-muted mb-2">Session date</dt>
            <dd class="col-sm-8 mb-2">{{ $note['session_date'] ?? '—' }}</dd>

            <dt class="col-sm-4 text-muted mb-2">Session number</dt>
            <dd class="col-sm-8 mb-2">#{{ $note['session_number'] ?? '—' }}</dd>
        </dl>

        <div class="mt-3 mb-3">
            <div class="small fw-semibold mb-1" style="color:var(--navy);">Daily progress</div>
            <div class="small" style="white-space:pre-wrap;">{{ $note['daily_progress'] ?? '—' }}</div>
        </div>

        <div class="mb-3">
            <div class="small fw-semibold mb-2" style="color:var(--navy);">Child's behaviour during session</div>
            @if(! empty($note['behaviour_labels']))
                <div class="d-flex flex-wrap gap-2">
                    @foreach($note['behaviour_labels'] as $label)
                        <span class="badge rounded-pill" style="background:var(--teal-light);color:var(--teal-dark);font-weight:500;">{{ $label }}</span>
                    @endforeach
                </div>
            @else
                <div class="small text-muted">—</div>
            @endif
        </div>

        <div>
            <div class="small fw-semibold mb-1" style="color:var(--navy);">Level of support</div>
            <div class="small">{{ $note['support_level_label'] ?? '—' }}</div>
        </div>
    </div>
@elseif(! empty($showEmpty))
    <p class="small text-muted mb-0">No daily progress note recorded for this session.</p>
@endif
