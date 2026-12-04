@extends('layouts.app')
@section('title', 'Sessions')
@section('page-title', 'Sessions & Schedule')

@push('styles')
<style>
.therapist-sessions-table .therapist-sessions-child-cell {
    white-space: normal;
    min-width: 11rem;
}
.therapist-sessions-children-more {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    margin-top: 5px;
    padding: 3px 9px;
    border-radius: 6px;
    font-size: 11px;
    font-weight: 600;
    line-height: 1.3;
    color: var(--teal-dark, #006666);
    background: var(--teal-light, #e6f5f5);
    border: 1px solid rgba(0, 128, 128, 0.3);
    white-space: nowrap;
}
.therapist-sessions-children-more i {
    font-size: 10px;
    opacity: 0.9;
}
.therapist-sessions-group-badge {
    display: inline-block;
    margin-top: 5px;
    font-size: 10px;
    vertical-align: middle;
}
.therapist-sessions-filters-card .card-header-frc {
    margin-bottom: 14px;
    padding-bottom: 14px;
}
.therapist-sessions-filters-details > summary {
    list-style: none;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 0 0 14px;
    margin-bottom: 0;
    font-family: 'Poppins', sans-serif;
    font-weight: 600;
    font-size: 15px;
    color: var(--navy);
    border-bottom: 1px solid var(--border-soft);
}
.therapist-sessions-filters-details > summary::-webkit-details-marker {
    display: none;
}
.therapist-sessions-filters-summary-chevron {
    color: var(--teal);
    transition: transform .2s ease;
}
.therapist-sessions-filters-details[open] .therapist-sessions-filters-summary-chevron {
    transform: rotate(180deg);
}
.therapist-sessions-filters-body {
    padding-top: 14px;
}
@media (min-width: 992px) {
    .therapist-sessions-filters-details > summary {
        display: none;
    }
    .therapist-sessions-filters-details:not([open]) > :not(summary) {
        display: block !important;
    }
    .therapist-sessions-filters-details:not([open]) .card-header-frc.d-lg-flex {
        display: flex !important;
    }
    .therapist-sessions-filters-details .therapist-sessions-filters-body {
        display: block !important;
    }
    .therapist-sessions-filters-body {
        padding-top: 0;
    }
}
@media (max-width: 575.98px) {
    .therapist-sessions-filters-card .frc-sessions-filters-row {
        gap: 0.65rem;
    }
    .therapist-sessions-filters-card .frc-sessions-filter-field--half {
        flex: 1 1 calc(50% - 0.325rem);
        min-width: 0;
    }
    .therapist-sessions-filters-card .frc-sessions-filter-field .form-select,
    .therapist-sessions-filters-card .frc-sessions-filter-field .form-control {
        font-size: 13px;
    }
    .therapist-sessions-filters-hint {
        font-size: 11px;
        line-height: 1.45;
    }
}
</style>
@endpush

@section('content')
@php
    $statuses = [
        'all' => 'All statuses',
        'scheduled' => 'Scheduled',
        'completed' => 'Completed',
        'cancelled' => 'Rescheduled',
    ];
@endphp

<div class="card-frc card-frc--panel therapist-sessions-filters-card mb-3 mb-lg-4">
    <details class="therapist-sessions-filters-details" open>
        <summary class="d-lg-none therapist-sessions-filters-summary">
            <span><i class="fa-solid fa-filter me-2" style="color:var(--teal);"></i>Filters</span>
            <i class="fa-solid fa-chevron-down therapist-sessions-filters-summary-chevron" aria-hidden="true"></i>
        </summary>
        <div class="card-header-frc d-none d-lg-flex">
            <h6 class="card-title-frc mb-0"><i class="fa-solid fa-filter me-2" style="color:var(--teal);"></i>Filters</h6>
        </div>
        <div class="therapist-sessions-filters-body">
            <form method="get" action="{{ route('therapist.sessions.index') }}" id="therapistSessionsFilterForm" class="frc-sessions-filters">
                <div class="frc-sessions-filters-row">
                    <div class="frc-sessions-filter-field">
                        <label class="form-label small text-muted mb-1" for="filter_child_id">Child</label>
                        <select id="filter_child_id" name="child_id" class="form-select form-select-sm w-100" data-auto-submit>
                            <option value="">All children</option>
                            @foreach($filterChildren ?? [] as $c)
                                <option value="{{ $c->id }}" @selected(($filterChildId ?? null) === (int) $c->id)>
                                    {{ $c->full_name }}@if(filled($c->gr_number)) — {{ $c->gr_number }}@endif
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="frc-sessions-filter-field">
                        <label class="form-label small text-muted mb-1" for="filter_service_id">Service</label>
                        <select id="filter_service_id" name="service_id" class="form-select form-select-sm w-100" data-auto-submit>
                            <option value="">All services</option>
                            @foreach($filterServices ?? [] as $svc)
                                <option value="{{ $svc->id }}" @selected(($filterServiceId ?? null) === (int) $svc->id)>{{ $svc->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="frc-sessions-filter-field">
                        <label class="form-label small text-muted mb-1" for="filter_status">Status</label>
                        <select id="filter_status" name="status" class="form-select form-select-sm w-100" data-auto-submit>
                            @foreach($statuses as $key => $label)
                                <option value="{{ $key }}" @selected(($status ?? 'all') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="frc-sessions-filter-field frc-sessions-filter-field--half">
                        <label class="form-label small text-muted mb-1" for="filter_start_date">Start date</label>
                        <input type="date" id="filter_start_date" name="start_date" class="form-control form-control-sm w-100"
                            value="{{ $startDate ?? '' }}" data-auto-submit>
                    </div>
                    <div class="frc-sessions-filter-field frc-sessions-filter-field--half">
                        <label class="form-label small text-muted mb-1" for="filter_end_date">End date</label>
                        <input type="date" id="filter_end_date" name="end_date" class="form-control form-control-sm w-100"
                            value="{{ $endDate ?? '' }}" data-auto-submit>
                    </div>
                    @if($hasDateFilter ?? false)
                        <div class="frc-sessions-filter-field frc-sessions-filter-actions">
                            <label class="form-label small text-muted mb-1 frc-sessions-filter-actions-label" aria-hidden="true">&nbsp;</label>
                            <div class="filter-actions">
                                <a href="{{ route('therapist.sessions.index', array_filter([
                                    'status' => ($status ?? 'all') !== 'all' ? $status : null,
                                    'child_id' => $filterChildId ?? null,
                                    'service_id' => $filterServiceId ?? null,
                                ])) }}" class="btn-outline-teal">
                                    <i class="fa-solid fa-calendar-xmark me-1"></i>Clear dates
                                </a>
                            </div>
                        </div>
                    @endif
                </div>
            </form>
            @if(!empty($defaultRangeHint))
                <p class="small text-muted mb-0 mt-2 therapist-sessions-filters-hint">{{ $defaultRangeHint }}</p>
            @endif
        </div>
    </details>
</div>

<div class="card-frc card-frc--panel frc-sessions-schedule-card">
    <div class="card-header-frc">
        <h6 class="card-title-frc mb-0"><i class="fa-solid fa-hand-holding-medical me-2" style="color:var(--teal);"></i>Your sessions ({{ $sessions->total() }})</h6>
    </div>
    @if($sessions->isEmpty())
        @php
            $filterServiceName = ($hasServiceFilter ?? false)
                ? (($filterServices ?? collect())->firstWhere('id', $filterServiceId)?->name ?? 'this service')
                : null;
            $emptyMessage = match (true) {
                ($hasStatusFilter ?? false) && ($hasDateFilter ?? false) => 'No sessions with status “' . ($statuses[$status] ?? $status) . '” in the selected date range.',
                ($hasStatusFilter ?? false) => 'No sessions with status “' . ($statuses[$status] ?? $status) . '”. Try another status or set a wider date range.',
                ($hasChildFilter ?? false) && ($hasDateFilter ?? false) => 'No sessions for this child in the selected date range.',
                ($hasChildFilter ?? false) => 'No sessions for this child. Try another child or adjust the date range.',
                ($hasServiceFilter ?? false) && ($hasDateFilter ?? false) => 'No sessions for ' . $filterServiceName . ' in the selected date range.',
                ($hasServiceFilter ?? false) => 'No sessions for ' . $filterServiceName . '. Try another service or adjust the date range.',
                ($hasDateFilter ?? false) => 'No sessions between the selected start and end dates.',
                default => 'No upcoming sessions scheduled.',
            };
        @endphp
        <div class="empty-state py-5">
            <i class="fa-solid fa-calendar-xmark empty-icon" style="font-size:28px;"></i>
            <p class="mb-0">{{ $emptyMessage }}</p>
        </div>
    @else
        <div class="table-responsive frc-sessions-table-wrap therapist-sessions-table">
            <table class="table-frc mb-0">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Day</th>
                        <th>Time</th>
                        <th>Child</th>
                        <th>Service</th>
                        <th>Branch</th>
                        <th>Status</th>
                        <th class="text-end" style="min-width:84px;width:1%;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($sessions as $row)
                        @php
                            $sch = $row['schedule'];
                            $groupMembers = $row['group_members'] ?? null;
                            $isGroupRow = ! empty($groupMembers);
                            $occStatus = (string) ($row['status'] ?? $sch->status);
                            $badge = match ($occStatus) {
                                'scheduled' => 'badge-session-scheduled',
                                'completed' => 'badge-session-completed',
                                'cancelled' => 'badge-session-cancelled',
                                'no_show' => 'badge-session-no-show',
                                default => 'badge-draft',
                            };
                            $cid = $sch->enrollment?->child_id;
                            $dateIso = $row['effective_date']->toDateString();
                            $groupShowUrl = $isGroupRow
                                ? route('therapist.sessions.group-show', ['schedule' => $sch->id]).'?session_date='.urlencode($dateIso)
                                : null;
                        @endphp
                        <tr>
                            <td style="font-weight:600;color:var(--navy); white-space:nowrap;">
                                {{ $row['effective_date']->format('d M Y') }}
                                @if(! empty($sch->is_makeup))
                                    <span class="badge-status badge-approved ms-1" style="font-size:10px;padding:2px 6px;">Makeup</span>
                                    @if(! empty($row['makeup_for_date']))
                                        <div style="font-size:11px;font-weight:500;margin-top:2px;">
                                            @if(! empty($row['makeup_for_owned_by_therapist']) && ! empty($row['makeup_for_schedule_id']))
                                                <a href="{{ route('therapist.sessions.show', ['schedule' => $row['makeup_for_schedule_id'], 'session_date' => $row['makeup_for_date']]) }}" style="color:var(--teal-dark);text-decoration:underline;">
                                                    For: {{ \Carbon\Carbon::parse($row['makeup_for_date'])->format('d M Y') }} <i class="fa-solid fa-arrow-up-right-from-square" style="font-size:9px;"></i>
                                                </a>
                                            @else
                                                <span style="color:var(--teal-dark);">For: {{ \Carbon\Carbon::parse($row['makeup_for_date'])->format('d M Y') }}</span>
                                            @endif
                                        </div>
                                    @endif
                                @endif
                            </td>
                            <td class="small text-muted white-space:nowrap;">{{ $row['effective_date']->format('l') }}</td>
                            <td style="white-space:nowrap;">{{ $row['time_slot'] }}</td>
                            <td class="therapist-sessions-child-cell">
                                @if($isGroupRow)
                                    @php
                                        $gmList = is_array($groupMembers) ? $groupMembers : collect($groupMembers)->all();
                                        $firstMember = $gmList[0] ?? null;
                                        $gmExtra = max(0, count($gmList) - 1);
                                        $allChildNames = collect($gmList)->pluck('child_name')->filter()->join(', ');
                                        $firstChildId = (int) ($firstMember['child_id'] ?? 0);
                                        $firstGrNumber = $firstMember['schedule']->enrollment?->child?->gr_number ?? null;
                                    @endphp
                                    @if($firstMember)
                                        @if($firstChildId > 0)
                                            <a href="{{ route('therapist.children.show', $firstChildId) }}" style="color:var(--navy);font-weight:500;text-decoration:underline;">{{ $firstMember['child_name'] }}</a>
                                        @else
                                            <span style="font-weight:500;color:var(--navy);">{{ $firstMember['child_name'] }}</span>
                                        @endif
                                        <div style="font-size:12px;color:var(--text-muted);">
                                            GR No: {{ $firstGrNumber ?? '—' }}
                                        </div>
                                        @if($gmExtra > 0)
                                            <span class="therapist-sessions-children-more" title="{{ $allChildNames }}">
                                                <i class="fa-solid fa-users" aria-hidden="true"></i>
                                                +{{ $gmExtra }} more
                                            </span>
                                        @endif
                                        <span class="badge-status badge-draft therapist-sessions-group-badge">Group</span>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                @elseif($cid)
                                    <a href="{{ route('therapist.children.show', $cid) }}" style="color:var(--navy);font-weight:500;text-decoration:underline;">{{ $row['child_name'] }}</a>
                                    <div style="font-size:12px;color:var(--text-muted);">
                                        GR No: {{ $sch->enrollment?->child?->gr_number ?? '—' }}
                                    </div>
                                @else
                                    {{ $row['child_name'] }}
                                @endif
                            </td>
                            <td class="small" style="white-space:nowrap;">{{ $row['service_name'] }}</td>
                            <td class="small" style="white-space:nowrap;">{{ $row['branch_name'] }}</td>
                            <td style="white-space:nowrap;">
                                <span class="badge-status {{ $badge }}" style="font-size:11px;">{{ $occStatus === 'cancelled' ? 'Rescheduled' : ucfirst(str_replace('_', ' ', $occStatus)) }}</span>
                                @if(! empty($row['makeup_session_date']))
                                    <div style="font-size:11px;margin-top:2px;">
                                        @if(! empty($row['makeup_owned_by_therapist']) && ! empty($row['makeup_schedule_id']))
                                            <a href="{{ route('therapist.sessions.show', ['schedule' => $row['makeup_schedule_id'], 'session_date' => $row['makeup_session_date']]) }}" style="color:var(--teal-dark);font-weight:600;text-decoration:underline;">
                                                Makeup: {{ \Carbon\Carbon::parse($row['makeup_session_date'])->format('d M Y') }} <i class="fa-solid fa-arrow-up-right-from-square" style="font-size:9px;"></i>
                                            </a>
                                        @else
                                            <span style="color:var(--teal-dark);font-weight:600;">
                                                Makeup: {{ \Carbon\Carbon::parse($row['makeup_session_date'])->format('d M Y') }}
                                                @if(! empty($row['makeup_therapist_name']))
                                                    ({{ $row['makeup_therapist_name'] }})
                                                @endif
                                            </span>
                                        @endif
                                    </div>
                                @endif
                            </td>
                            <td class="text-end align-middle pe-3">
                                <div class="dropdown d-inline-block">
                                    <button
                                        class="btn btn-sm btn-outline-teal dropdown-toggle frc-session-actions-btn"
                                        type="button"
                                        data-bs-toggle="dropdown"
                                        aria-expanded="false"
                                        aria-haspopup="true"
                                        title="Session actions"
                                    >
                                        <i class="fa-solid fa-ellipsis-vertical" aria-hidden="true"></i>
                                        <span class="visually-hidden">Open session actions</span>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end frc-session-actions-menu">
                                        @if($isGroupRow)
                                            <li>
                                                <a class="dropdown-item d-flex align-items-center gap-2" href="{{ $groupShowUrl }}">
                                                    <i class="fa-solid fa-eye"></i><span>Session details</span>
                                                </a>
                                            </li>
                                            @if($occStatus === 'scheduled')
                                                <li><hr class="dropdown-divider"></li>
                                                @if($row['can_complete_session_now'] ?? false)
                                                    <li>
                                                        <button type="button" class="dropdown-item d-flex align-items-center gap-2"
                                                            data-bs-toggle="modal" data-bs-target="#frcTherapistCompleteModal"
                                                            data-complete-url="{{ route('therapist.sessions.group-complete', $sch) }}"
                                                            data-session-date="{{ $dateIso }}"
                                                            data-session-date-label="{{ $row['session_date_label'] ?? $occ->format('d M Y') }}"
                                                            data-child-name="Group session"
                                                            data-session-number=""
                                                            data-is-group="1">
                                                            <i class="fa-solid fa-check"></i><span>Complete</span>
                                                        </button>
                                                    </li>
                                                @elseif(! ($row['session_action_window_passed'] ?? false))
                                                    <li>
                                                        <span class="dropdown-item disabled d-flex flex-column align-items-start gap-1 py-2">
                                                            <span class="d-flex align-items-center gap-2"><i class="fa-solid fa-clock"></i><span>Complete</span></span>
                                                            @if(! empty($row['occurrence_starts_at'] ?? null))
                                                                <span class="small text-muted">Available on {{ $row['occurrence_starts_at']->timezone(config('app.timezone'))->format('d M Y') }}</span>
                                                            @else
                                                                <span class="small text-muted">Not available yet</span>
                                                            @endif
                                                        </span>
                                                    </li>
                                                @endif
                                                <li>
                                                    <button type="button" class="dropdown-item d-flex align-items-center gap-2 text-danger"
                                                        data-bs-toggle="modal" data-bs-target="#frcTherapistCancelModal"
                                                        data-cancel-url="{{ route('therapist.sessions.group-cancel', $sch) }}"
                                                        data-session-date="{{ $dateIso }}"
                                                        data-is-group="1">
                                                        <i class="fa-solid fa-calendar-day"></i><span>Reschedule</span>
                                                    </button>
                                                </li>
                                            @endif
                                        @else
                                        <li>
                                            <a class="dropdown-item d-flex align-items-center gap-2" href="{{ route('therapist.sessions.show', ['schedule' => $sch->id, 'session_date' => $dateIso]) }}">
                                                <i class="fa-solid fa-eye"></i><span>View session details</span>
                                            </a>
                                        </li>

                                        @if($occStatus === 'scheduled')
                                            <li><hr class="dropdown-divider"></li>
                                            @if($row['can_complete_session_now'] ?? false)
                                                <li>
                                                    <button type="button" class="dropdown-item d-flex align-items-center gap-2"
                                                        data-bs-toggle="modal" data-bs-target="#frcTherapistCompleteModal"
                                                        data-complete-url="{{ route('therapist.sessions.complete', $sch) }}"
                                                        data-session-date="{{ $dateIso }}"
                                                        data-session-date-label="{{ $row['session_date_label'] ?? $occ->format('d M Y') }}"
                                                        data-child-name="{{ $row['child_name'] }}"
                                                        data-session-number="{{ $row['session_number'] ?? '' }}"
                                                        data-is-group="0">
                                                        <i class="fa-solid fa-check"></i><span>Complete</span>
                                                    </button>
                                                </li>
                                            @elseif(! ($row['session_action_window_passed'] ?? false))
                                                <li>
                                                    <span class="dropdown-item disabled d-flex flex-column align-items-start gap-1 py-2">
                                                        <span class="d-flex align-items-center gap-2"><i class="fa-solid fa-clock"></i><span>Complete</span></span>
                                                        @if(! empty($row['occurrence_starts_at'] ?? null))
                                                            <span class="small text-muted">Available on {{ $row['occurrence_starts_at']->timezone(config('app.timezone'))->format('d M Y') }}</span>
                                                        @else
                                                            <span class="small text-muted">Not available yet</span>
                                                        @endif
                                                    </span>
                                                </li>
                                            @endif
                                            <li>
                                                <button type="button" class="dropdown-item d-flex align-items-center gap-2 text-danger"
                                                    data-bs-toggle="modal" data-bs-target="#frcTherapistCancelModal"
                                                    data-cancel-url="{{ route('therapist.sessions.cancel', $sch) }}"
                                                    data-session-date="{{ $dateIso }}"
                                                    data-is-group="0">
                                                    <i class="fa-solid fa-calendar-day"></i><span>Reschedule</span>
                                                </button>
                                            </li>
                                        @endif

                                        @endif
                                    </ul>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if($sessions->hasPages())
            <div class="frc-list-pagination" aria-label="Sessions list pages">
                {{ $sessions->onEachSide(1)->links() }}
            </div>
        @endif
    @endif
</div>

<div class="modal fade" id="frcTherapistCompleteModal" tabindex="-1" aria-labelledby="frcTherapistCompleteLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg frc-therapist-complete-modal">
        <div class="modal-content frc-therapist-complete-modal__content">
            <div class="modal-header frc-therapist-complete-modal__header">
                <h5 class="modal-title" id="frcTherapistCompleteLabel">Complete session</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="post" action="" class="frc-therapist-complete-modal__form">
                @csrf
                <input type="hidden" name="session_date" value="" autocomplete="off">
                <div class="modal-body frc-therapist-complete-modal__body">
                    <p class="small text-muted mb-3" id="frcTherapistCompleteModalBody">Fill in the daily progress note below. Session moves to <strong>completed</strong> after you submit.</p>
                    @include('partials.daily-progress-note-form', ['fieldPrefix' => '', 'idPrefix' => 'frcComplete'])
                </div>
                <div class="modal-footer frc-therapist-complete-modal__footer">
                    <button type="button" class="btn-outline-teal" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn-teal">Mark completed</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="frcTherapistCancelModal" tabindex="-1" aria-labelledby="frcTherapistCancelLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius:14px;border:1px solid var(--border-soft);overflow:hidden;">
            <div class="modal-header" style="background:#fde8e8;border-bottom:1px solid var(--border-soft);">
                <h5 class="modal-title" id="frcTherapistCancelLabel" style="font-family:'Poppins',sans-serif;font-weight:600;color:var(--danger);font-size:17px;">Reschedule session</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="post" action="">
                @csrf
                <input type="hidden" name="session_date" value="" autocomplete="off">
                <div class="modal-body">
                    <p class="small text-muted mb-2" id="frcTherapistCancelModalIntro">A reschedule reason is required.</p>
                    <label class="form-label small fw-semibold" style="color:var(--navy);">Reschedule reason <span class="text-danger">*</span></label>
                    <textarea name="cancellation_reason" class="form-control" rows="4" required minlength="1" maxlength="5000" placeholder="Explain why this session needs to be rescheduled…"></textarea>
                </div>
                <div class="modal-footer" style="border-top:1px solid var(--border-soft);gap:8px;">
                    <button type="button" class="btn-outline-teal" data-bs-dismiss="modal" style="border-radius:10px;">Close</button>
                    <button type="submit" class="btn-teal" style="border-radius:10px;background:var(--danger);border-color:var(--danger);">Confirm reschedule</button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script nonce="{{ $cspNonce }}">
(function () {
    document.querySelectorAll('.frc-sessions-schedule-card .frc-session-actions-btn').forEach(function (toggleEl) {
        var existing = bootstrap.Dropdown.getInstance(toggleEl);
        if (existing) {
            existing.dispose();
        }
        new bootstrap.Dropdown(toggleEl, {
            popperConfig: function (defaultBsPopperConfig) {
                return Object.assign({}, defaultBsPopperConfig || {}, { strategy: 'fixed' });
            }
        });
    });

    var completeModal = document.getElementById('frcTherapistCompleteModal');
    if (completeModal) {
        completeModal.addEventListener('show.bs.modal', function (event) {
            var btn = event.relatedTarget;
            var url = btn && btn.getAttribute('data-complete-url');
            var sessionDate = btn && btn.getAttribute('data-session-date');
            var sessionDateLabel = btn && btn.getAttribute('data-session-date-label');
            var childName = btn && btn.getAttribute('data-child-name');
            var sessionNumber = btn && btn.getAttribute('data-session-number');
            var isGroup = btn && btn.getAttribute('data-is-group') === '1';
            var form = completeModal.querySelector('form');
            if (form && url) form.setAttribute('action', url);
            var hid = completeModal.querySelector('input[name="session_date"]');
            if (hid) hid.value = sessionDate || '';
            var childInput = document.getElementById('frcCompleteChildName');
            if (childInput) childInput.value = childName || '';
            var dateInput = document.getElementById('frcCompleteSessionDate');
            if (dateInput) dateInput.value = sessionDateLabel || sessionDate || '';
            var numberInput = document.getElementById('frcCompleteSessionNumber');
            if (numberInput) {
                numberInput.value = isGroup ? 'Per child' : (sessionNumber ? ('#' + sessionNumber) : '');
            }
            if (form) {
                form.querySelectorAll('textarea[name="daily_progress"]').forEach(function (ta) { ta.value = ''; });
                form.querySelectorAll('input[name="child_behaviours[]"]').forEach(function (cb) { cb.checked = false; });
                form.querySelectorAll('input[name="support_level"]').forEach(function (rb) { rb.checked = false; });
            }
            var behavioursField = document.getElementById('frcCompleteBehavioursField');
            var behavioursError = document.getElementById('frcCompleteBehavioursError');
            if (behavioursField) behavioursField.classList.remove('is-invalid');
            if (behavioursError) behavioursError.classList.add('d-none');
            var p = document.getElementById('frcTherapistCompleteModalBody');
            if (p) {
                p.innerHTML = isGroup
                    ? 'This marks <strong>every child</strong> in the group slot as <strong>completed</strong> with the same daily progress note (session number is saved per child).'
                    : 'Fill in the daily progress note below. Session moves to <strong>completed</strong> after you submit.';
            }
        });

        var completeForm = completeModal.querySelector('form');
        if (completeForm) {
            completeForm.addEventListener('submit', function (event) {
                var checked = completeForm.querySelectorAll('input[name="child_behaviours[]"]:checked');
                var behavioursField = document.getElementById('frcCompleteBehavioursField');
                var behavioursError = document.getElementById('frcCompleteBehavioursError');
                if (checked.length === 0) {
                    event.preventDefault();
                    if (behavioursField) behavioursField.classList.add('is-invalid');
                    if (behavioursError) behavioursError.classList.remove('d-none');
                    if (behavioursField) behavioursField.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                    return;
                }
                if (behavioursField) behavioursField.classList.remove('is-invalid');
                if (behavioursError) behavioursError.classList.add('d-none');
            });
        }

        completeModal.querySelectorAll('input[name="child_behaviours[]"]').forEach(function (checkbox) {
            checkbox.addEventListener('change', function () {
                if (completeModal.querySelectorAll('input[name="child_behaviours[]"]:checked').length > 0) {
                    var behavioursField = document.getElementById('frcCompleteBehavioursField');
                    var behavioursError = document.getElementById('frcCompleteBehavioursError');
                    if (behavioursField) behavioursField.classList.remove('is-invalid');
                    if (behavioursError) behavioursError.classList.add('d-none');
                }
            });
        });
    }

    var cancelModal = document.getElementById('frcTherapistCancelModal');
    if (cancelModal) {
        cancelModal.addEventListener('show.bs.modal', function (event) {
            var btn = event.relatedTarget;
            var url = btn && btn.getAttribute('data-cancel-url');
            var sessionDate = btn && btn.getAttribute('data-session-date');
            var isGroup = btn && btn.getAttribute('data-is-group') === '1';
            var form = cancelModal.querySelector('form');
            if (form && url) form.setAttribute('action', url);
            var hid = cancelModal.querySelector('input[name="session_date"]');
            if (hid) hid.value = sessionDate || '';
            var ta = cancelModal.querySelector('textarea[name="cancellation_reason"]');
            if (ta) {
                ta.value = '';
                ta.classList.remove('is-invalid');
            }
            var intro = document.getElementById('frcTherapistCancelModalIntro');
            if (intro) {
                intro.textContent = isGroup
                    ? 'This marks the session for rescheduling for every child in this group slot. A reschedule reason is required.'
                    : 'A reschedule reason is required.';
            }
        });
    }
})();
</script>
@endpush
@endsection
