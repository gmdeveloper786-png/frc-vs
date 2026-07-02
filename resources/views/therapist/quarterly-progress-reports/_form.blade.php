@php
    use App\Models\QuarterlyProgressReport;

    $selectedChildId = (int) old('child_id', $report->child_id);
    $selectedServiceId = (int) old('service_id', $report->service_id);
    $serviceOptionsJson = collect($serviceOptionsByChild)
        ->map(fn ($services) => array_values($services))
        ->all();
    $selectedTotalSessions = 0;
    if ($selectedChildId && $selectedServiceId && isset($serviceOptionsByChild[$selectedChildId][$selectedServiceId])) {
        $selectedTotalSessions = (int) $serviceOptionsByChild[$selectedChildId][$selectedServiceId]['total_sessions'];
    } elseif ($report->exists) {
        $selectedTotalSessions = (int) $report->total_sessions;
    }
    $selectedKeyAreas = session()->hasOldInput()
        ? (array) old('key_areas', [])
        : (array) ($report->key_areas ?? []);
@endphp

@push('styles')
<style>
.quarterly-report-form-page .quarterly-report-summary-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 14px 18px;
}
.quarterly-report-form-page .quarterly-report-check-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 8px 14px;
}
.quarterly-report-form-page .quarterly-report-check {
    display: flex;
    align-items: flex-start;
    gap: 7px;
    color: var(--navy);
    font-size: 14px;
    line-height: 1.4;
}
.quarterly-report-form-page .quarterly-report-check input {
    margin-top: 3px;
    accent-color: var(--teal);
}
@media (max-width: 575.98px) {
    .quarterly-report-form-page .frc-form-actions {
        flex-direction: column;
        align-items: stretch;
    }
    .quarterly-report-form-page .frc-form-actions .btn-teal,
    .quarterly-report-form-page .frc-form-actions .btn-outline-teal {
        width: 100%;
        justify-content: center;
    }
}
</style>
@endpush

<form action="{{ $action }}" method="POST" class="form-frc quarterly-report-form-page" id="quarterlyReportForm">
    @csrf
    @if($method !== 'POST')
        @method($method)
    @endif

    <div class="quarterly-report-summary-grid">
        <div class="mb-3">
            <label>Patient Name <span style="color:var(--danger)">*</span></label>
            <select name="child_id" id="quarterlyReportChild" class="form-control @error('child_id') is-invalid @enderror">
                <option value="">Select child</option>
                @foreach($children as $child)
                    <option value="{{ $child->id }}" @selected((int) $child->id === $selectedChildId)>
                        {{ $child->full_name }}{{ $child->gr_number ? ' - '.$child->gr_number : '' }}
                    </option>
                @endforeach
            </select>
            @error('child_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="mb-3">
            <label>Service <span style="color:var(--danger)">*</span></label>
            <select name="service_id" id="quarterlyReportService" class="form-control @error('service_id') is-invalid @enderror" data-selected-service="{{ $selectedServiceId }}">
                <option value="">Select service</option>
            </select>
            @error('service_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="mb-3">
            <label>Therapist</label>
            <input type="text" value="{{ $therapist->full_name }}" class="form-control" disabled>
        </div>

        <div class="mb-3">
            <label>Total Sessions</label>
            <input type="text" id="quarterlyReportTotalSessions" value="{{ $selectedTotalSessions ?: '' }}" class="form-control" disabled>
        </div>

        <div class="mb-3">
            <label>Date <span style="color:var(--danger)">*</span></label>
            <input type="date" name="report_date" value="{{ old('report_date', $report->report_date?->format('Y-m-d') ?? now()->toDateString()) }}" class="form-control @error('report_date') is-invalid @enderror">
            @error('report_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
    </div>

    <div class="mb-3">
        <label>Quarterly Progress Overview <span style="color:var(--danger)">*</span></label>
        <textarea name="progress_overview" rows="4" class="form-control @error('progress_overview') is-invalid @enderror">{{ old('progress_overview', $report->progress_overview) }}</textarea>
        @error('progress_overview') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="mb-3">
        <label>Key Areas of Progress <span style="color:var(--danger)">*</span></label>
        <div class="quarterly-report-check-grid">
            @foreach(QuarterlyProgressReport::KEY_AREAS as $value => $label)
                <label class="quarterly-report-check">
                    <input type="checkbox" name="key_areas[]" value="{{ $value }}" @checked(in_array($value, $selectedKeyAreas, true))>
                    <span>{{ $label }}</span>
                </label>
            @endforeach
        </div>
        @error('key_areas') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
        @error('key_areas.*') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
    </div>

    <div class="mb-3">
        <label>Overall Progress Rating <span style="color:var(--danger)">*</span></label>
        <div class="quarterly-report-check-grid">
            @foreach(QuarterlyProgressReport::RATINGS as $value => $label)
                <label class="quarterly-report-check">
                    <input type="radio" name="overall_rating" value="{{ $value }}" @checked(old('overall_rating', $report->overall_rating) === $value)>
                    <span>{{ $label }}</span>
                </label>
            @endforeach
        </div>
        @error('overall_rating') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
    </div>

    <div class="mb-3">
        <label>Recommendations & Future Focus Areas <span style="color:var(--danger)">*</span></label>
        <textarea name="recommendations" rows="4" class="form-control @error('recommendations') is-invalid @enderror">{{ old('recommendations', $report->recommendations) }}</textarea>
        @error('recommendations') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="frc-form-actions">
        <button type="submit" class="btn-teal"><i class="fa-solid fa-check"></i> Save Report</button>
        <a href="{{ route('therapist.quarterly-progress-reports.index') }}" class="btn-outline-teal">Cancel</a>
    </div>
</form>

@push('scripts')
<script nonce="{{ $cspNonce }}">
document.addEventListener('DOMContentLoaded', function () {
    var serviceOptionsByChild = @json($serviceOptionsJson);
    var childSelect = document.getElementById('quarterlyReportChild');
    var serviceSelect = document.getElementById('quarterlyReportService');
    var totalSessionsInput = document.getElementById('quarterlyReportTotalSessions');
    if (!childSelect || !serviceSelect || !totalSessionsInput) {
        return;
    }

    function servicesForSelectedChild() {
        return serviceOptionsByChild[childSelect.value] || [];
    }

    function refreshServiceOptions() {
        var selectedService = serviceSelect.getAttribute('data-selected-service') || serviceSelect.value;
        var services = servicesForSelectedChild();
        serviceSelect.innerHTML = '<option value="">Select service</option>';

        services.forEach(function (service) {
            var option = document.createElement('option');
            option.value = String(service.id);
            option.textContent = service.name;
            option.dataset.totalSessions = String(service.total_sessions || 0);
            if (String(service.id) === String(selectedService)) {
                option.selected = true;
            }
            serviceSelect.appendChild(option);
        });

        serviceSelect.removeAttribute('data-selected-service');
        refreshTotalSessions();
    }

    function refreshTotalSessions() {
        var selected = serviceSelect.options[serviceSelect.selectedIndex];
        totalSessionsInput.value = selected && selected.dataset.totalSessions ? selected.dataset.totalSessions : '';
    }

    childSelect.addEventListener('change', function () {
        serviceSelect.setAttribute('data-selected-service', '');
        refreshServiceOptions();
    });
    serviceSelect.addEventListener('change', refreshTotalSessions);
    refreshServiceOptions();
});
</script>
@endpush
