@extends('layouts.app')
@section('title', 'Schedule Makeup Session')
@section('page-title', 'Schedule Makeup Session')

@section('content')
<div class="mb-3">
    <a href="{{ route('enrollments.schedule', $enrollment) }}" class="btn-outline-teal" style="font-size:13px;">
        <i class="fa-solid fa-arrow-left"></i> Back to schedule
    </a>
</div>

<div class="card-frc mb-3" style="border-radius:14px;">
    <div class="card-header-frc">
        <h6 class="card-title-frc mb-0">
            <i class="fa-solid fa-calendar-xmark me-2" style="color:var(--danger);"></i>Missed Session Summary
        </h6>
        <span class="badge-status {{ $detail['badge_class'] }}" style="font-size:11px;">{{ $detail['status_label'] }}</span>
    </div>
    <div class="p-3 p-md-4">
        <div class="row g-3 small">
            <div class="col-md-4">
                <div class="text-muted mb-1">Child</div>
                <div class="fw-semibold" style="color:var(--navy);">{{ $enrollment->child?->full_name ?? '—' }}</div>
            </div>
            <div class="col-md-4">
                <div class="text-muted mb-1">Branch</div>
                <div class="fw-semibold" style="color:var(--navy);">{{ $enrollment->branch?->displayLabel() ?? $enrollment->branch?->name ?? '—' }}</div>
            </div>
            <div class="col-md-4">
                <div class="text-muted mb-1">Service</div>
                <div class="fw-semibold" style="color:var(--navy);">{{ $enrollment->service?->name ?? '—' }}</div>
            </div>
            <div class="col-md-4">
                <div class="text-muted mb-1">Missed Date</div>
                <div class="fw-semibold">{{ $detail['session_date']->format('l, d M Y') }}</div>
            </div>
            <div class="col-md-4">
                <div class="text-muted mb-1">Original Slot</div>
                <div class="fw-semibold">{{ $detail['time_slot'] }}</div>
            </div>
            <div class="col-md-4">
                <div class="text-muted mb-1">Original Therapist</div>
                <div class="fw-semibold">{{ $detail['therapist_name'] }}</div>
            </div>
            @if(! empty($occurrenceDetail['cancellation_reason']))
                <div class="col-12">
                    <div class="text-muted mb-1">Reschedule Reason</div>
                    <div>{{ $occurrenceDetail['cancellation_reason'] }}</div>
                </div>
            @endif
        </div>
    </div>
</div>

<div class="card-frc" style="border-radius:14px;">
    <div class="card-header-frc">
        <h6 class="card-title-frc mb-0">
            <i class="fa-solid fa-calendar-plus me-2" style="color:var(--teal);"></i>Schedule Makeup Session (No Extra Fee)
        </h6>
    </div>
    <div class="p-3 p-md-4">
        <form method="POST" action="{{ route('enrollments.schedule.makeup.store', ['enrollment' => $enrollment, 'schedule' => $schedule]) }}" class="form-frc" id="makeupForm">
            @csrf
            <input type="hidden" name="source_date" value="{{ $sourceDate }}">

            <div class="row g-3">
                <div class="col-md-6">
                    <label for="makeup_therapist_id">Therapist <span style="color:var(--danger)">*</span></label>
                    <select name="therapist_id" id="makeup_therapist_id" class="form-control @error('therapist_id') is-invalid @enderror" required>
                        <option value="">Select Therapist</option>
                        @foreach($therapists as $therapist)
                            <option value="{{ $therapist->id }}"
                                {{ (string) old('therapist_id', $schedule->therapist_id) === (string) $therapist->id ? 'selected' : '' }}>
                                {{ $therapist->full_name }}
                            </option>
                        @endforeach
                    </select>
                    @error('therapist_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    <div id="makeupAvailableDaysHint" class="form-text text-muted mt-1"></div>
                </div>

                <div class="col-md-6">
                    <label for="makeup_session_date">Makeup Date <span style="color:var(--danger)">*</span></label>
                    <input type="date" name="session_date" id="makeup_session_date"
                        value="{{ old('session_date') }}"
                        min="{{ date('Y-m-d') }}"
                        class="form-control @error('session_date') is-invalid @enderror" required>
                    @error('session_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    <div id="makeupDateWarning" class="text-danger small mt-1 d-none"></div>
                </div>

                <div class="col-md-6">
                    <label for="makeup_time_slot">Time Slot <span style="color:var(--danger)">*</span></label>
                    <select name="time_slot" id="makeup_time_slot" class="form-control @error('time_slot') is-invalid @enderror" required>
                        <option value="">Select therapist and date first</option>
                    </select>
                    @error('time_slot') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    <div class="form-text text-muted mt-1">Already booked slots for the therapist or child on this date are disabled.</div>
                </div>

                <div class="col-md-6">
                    <label for="makeup_notes">Notes <span class="text-muted" style="font-weight:400;font-size:12px;">(Optional)</span></label>
                    <input type="text" name="notes" id="makeup_notes" value="{{ old('notes') }}"
                        class="form-control @error('notes') is-invalid @enderror"
                        placeholder="e.g. Makeup for missed session on {{ $detail['session_date']->format('d M Y') }}" maxlength="1000">
                    @error('notes') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
            </div>

            <div class="frc-form-actions mt-4">
                <a href="{{ route('enrollments.schedule', $enrollment) }}" class="btn-outline-teal">Cancel</a>
                <button type="submit" class="btn-teal" id="makeupSubmitBtn">
                    <i class="fa-solid fa-calendar-check me-1"></i> Schedule Makeup Session
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script nonce="{{ $cspNonce }}">
(function () {
    const therapistSelect = document.getElementById('makeup_therapist_id');
    const dateInput = document.getElementById('makeup_session_date');
    const slotSelect = document.getElementById('makeup_time_slot');
    const daysHint = document.getElementById('makeupAvailableDaysHint');
    const dateWarning = document.getElementById('makeupDateWarning');
    const submitBtn = document.getElementById('makeupSubmitBtn');
    const childId = @json((int) $enrollment->child_id);
    const oldSlot = @json(old('time_slot', ''));
    const endpointTemplate = @json(route('ajax.therapists.makeup-slots', ['therapist' => '__THERAPIST__']));

    async function refreshSlots() {
        const therapistId = therapistSelect.value;
        const sessionDate = dateInput.value;

        dateWarning.classList.add('d-none');
        dateWarning.textContent = '';

        if (!therapistId) {
            daysHint.textContent = '';
            slotSelect.innerHTML = '<option value="">Select therapist first</option>';
            return;
        }

        const url = new URL(endpointTemplate.replace('__THERAPIST__', encodeURIComponent(therapistId)), window.location.origin);
        url.searchParams.set('child_id', String(childId));
        if (sessionDate) {
            url.searchParams.set('session_date', sessionDate);
        }

        slotSelect.innerHTML = '<option value="">Loading slots...</option>';

        try {
            const res = await fetch(url.toString(), { headers: { 'Accept': 'application/json' } });
            if (!res.ok) throw new Error('Failed to load slots');
            const payload = await res.json();
            const data = payload.data || {};
            const availableDays = Array.isArray(data.available_days) ? data.available_days : [];
            const availableSlots = Array.isArray(data.available_slots) ? data.available_slots : [];
            const occupiedSlots = Array.isArray(data.occupied_slots) ? data.occupied_slots : [];
            const dayName = data.day_name || null;

            daysHint.textContent = availableDays.length
                ? 'Available days: ' + availableDays.join(', ')
                : 'No available days configured for this therapist.';

            const availableDaysLower = availableDays.map(d => String(d).trim().toLowerCase());
            if (dayName && !availableDaysLower.includes(dayName.toLowerCase())) {
                dateWarning.textContent = 'This therapist is not available on ' + dayName + '. Please choose an available day.';
                dateWarning.classList.remove('d-none');
                slotSelect.innerHTML = '<option value="">Therapist unavailable on ' + dayName + '</option>';
                submitBtn.disabled = true;
                return;
            }

            submitBtn.disabled = false;

            if (!sessionDate) {
                slotSelect.innerHTML = '<option value="">Select a date to see available slots</option>';
                return;
            }

            if (!availableSlots.length) {
                slotSelect.innerHTML = '<option value="">No time slots configured for this therapist</option>';
                return;
            }

            const occupiedSet = new Set(occupiedSlots.map(s => String(s).trim()));
            slotSelect.innerHTML = '<option value="">Select Time Slot</option>';

            let freeCount = 0;
            availableSlots.forEach(item => {
                const clean = typeof item === 'string' ? item.trim() : String(item.slot || '').trim();
                if (!clean) return;
                const isBreak = typeof item === 'object' && item !== null && Boolean(item.disabled);
                const isBooked = occupiedSet.has(clean);
                const opt = document.createElement('option');
                opt.value = clean;
                if (isBreak) {
                    opt.textContent = clean + ' (Break)';
                    opt.disabled = true;
                } else if (isBooked) {
                    opt.textContent = clean + ' (Booked)';
                    opt.disabled = true;
                } else {
                    opt.textContent = clean;
                    freeCount++;
                    if (oldSlot && oldSlot === clean) {
                        opt.selected = true;
                    }
                }
                slotSelect.appendChild(opt);
            });

            if (freeCount === 0) {
                dateWarning.textContent = 'All slots for this therapist on ' + sessionDate + ' are already booked.';
                dateWarning.classList.remove('d-none');
            }
        } catch (err) {
            slotSelect.innerHTML = '<option value="">Could not load slots</option>';
        }
    }

    therapistSelect.addEventListener('change', refreshSlots);
    dateInput.addEventListener('change', refreshSlots);

    if (therapistSelect.value) {
        refreshSlots();
    }
})();
</script>
@endpush
