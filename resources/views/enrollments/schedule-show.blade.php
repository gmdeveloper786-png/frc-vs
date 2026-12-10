@extends('layouts.app')
@section('title', 'Session details')
@section('page-title', 'Session details')

@push('styles')
    <style>
        .enrollment-session-show-actions .btn-teal,
        .enrollment-session-show-actions .btn-outline-teal {
            text-decoration: none !important;
            justify-content: center;
            line-height: 1.35;
        }

        @media (min-width: 576px) {
            .enrollment-session-show-actions {
                justify-content: flex-start;
            }

            .enrollment-session-show-actions .btn-teal,
            .enrollment-session-show-actions .btn-outline-teal {
                flex: 0 0 auto;
                width: auto;
            }
        }

        @media (max-width: 575.98px) {
            .enrollment-session-show-actions {
                flex-direction: column;
                align-items: stretch;
                gap: 10px;
            }

            .enrollment-session-show-actions .btn-teal,
            .enrollment-session-show-actions .btn-outline-teal {
                flex: none !important;
                display: flex !important;
                width: 100% !important;
                max-width: 100%;
                align-self: stretch;
                box-sizing: border-box;
                padding: 11px 14px;
                font-size: 13px;
                white-space: nowrap;
                text-align: center;
            }
        }
    </style>
@endpush

@section('content')
    <div class="card-frc mb-4 session-details-page" style="border-radius:14px;overflow:hidden;">
        <div class="card-header-frc flex-wrap gap-2">
            <h6 class="card-title-frc mb-0"><i class="fa-solid fa-circle-info me-2" style="color:var(--teal);"></i>Session
                details</h6>
            <span class="badge-status {{ $detail['badge_class'] }}"
                style="font-size:12px;">{{ $detail['status_label'] }}</span>
        </div>
        <div class="p-3 p-md-4 session-details-body">
            <dl class="row mb-0 small">
                <dt class="col-sm-4 text-muted mb-2">Session date</dt>
                <dd class="col-sm-8 mb-2 fw-semibold" style="color:var(--navy);">
                    {{ $detail['session_date']->format('l, d M Y') }}
                </dd>

                <dt class="col-sm-4 text-muted mb-2">Day</dt>
                <dd class="col-sm-8 mb-2">{{ $detail['day_label'] }}</dd>

                <dt class="col-sm-4 text-muted mb-2">Time</dt>
                <dd class="col-sm-8 mb-2">{{ $detail['time_slot'] }}</dd>

                <dt class="col-sm-4 text-muted mb-2">Branch</dt>
                <dd class="col-sm-8 mb-2">{{ $detail['branch_name'] }}</dd>

                <dt class="col-sm-4 text-muted mb-2">Therapist</dt>
                <dd class="col-sm-8 mb-2">{{ $detail['therapist_name'] }}</dd>

                <dt class="col-sm-4 text-muted mb-2">Service</dt>
                <dd class="col-sm-8 mb-2">{{ $detail['service_name'] }}</dd>

                <dt class="col-sm-4 text-muted mb-2">Child</dt>
                <dd class="col-sm-8 mb-2 fw-semibold" style="color:var(--navy);">{{ $enrollment->child?->full_name ?? '—' }}
                </dd>

                <dt class="col-sm-4 text-muted mb-2">Enrollment reference</dt>
                <dd class="col-sm-8 mb-2">{{ $detail['enrollment_label'] }}</dd>

                <dt class="col-sm-4 text-muted mb-2">Status</dt>
                <dd class="col-sm-8 mb-2">
                    {{ $detail['status_label'] }}
                    @if(!empty($detail['is_makeup']))
                        <span class="badge-status badge-approved ms-1" style="font-size:11px;">Makeup Session</span>
                    @endif
                </dd>

                @if(!empty($detail['is_makeup']) && !empty($detail['makeup_for_date']))
                    <dt class="col-sm-4 text-muted mb-2">Makeup for missed session</dt>
                    <dd class="col-sm-8 mb-2">
                        @if(!empty($detail['makeup_for_schedule_id']))
                            <a href="{{ route('enrollments.schedule.show', ['enrollment' => $enrollment, 'schedule' => $detail['makeup_for_schedule_id'], 'session_date' => $detail['makeup_for_date']]) }}" class="fw-semibold" style="color:var(--teal-dark);text-decoration:underline;">
                                {{ \Carbon\Carbon::parse($detail['makeup_for_date'])->format('l, d M Y') }}
                                <i class="fa-solid fa-arrow-up-right-from-square ms-1" style="font-size:11px;"></i>
                            </a>
                        @else
                            {{ \Carbon\Carbon::parse($detail['makeup_for_date'])->format('l, d M Y') }}
                        @endif
                    </dd>
                @endif

                @if(!empty($detail['makeup_session_date']))
                    <dt class="col-sm-4 text-muted mb-2">Makeup scheduled</dt>
                    <dd class="col-sm-8 mb-2 fw-semibold">
                        @if(!empty($detail['makeup_schedule_id']))
                            <a href="{{ route('enrollments.schedule.show', ['enrollment' => $enrollment, 'schedule' => $detail['makeup_schedule_id'], 'session_date' => $detail['makeup_session_date']]) }}" style="color:var(--teal-dark);text-decoration:underline;">
                                {{ \Carbon\Carbon::parse($detail['makeup_session_date'])->format('l, d M Y') }}
                                @if(!empty($detail['makeup_time_slot']))
                                    ({{ $detail['makeup_time_slot'] }})
                                @endif
                                @if(!empty($detail['makeup_therapist_name']))
                                    — {{ $detail['makeup_therapist_name'] }}
                                @endif
                                <i class="fa-solid fa-arrow-up-right-from-square ms-1" style="font-size:11px;"></i>
                            </a>
                        @else
                            <span style="color:var(--teal-dark);">
                                {{ \Carbon\Carbon::parse($detail['makeup_session_date'])->format('l, d M Y') }}
                                @if(!empty($detail['makeup_time_slot']))
                                    ({{ $detail['makeup_time_slot'] }})
                                @endif
                                @if(!empty($detail['makeup_therapist_name']))
                                    — {{ $detail['makeup_therapist_name'] }}
                                @endif
                            </span>
                        @endif
                    </dd>
                @endif

                @if(!empty($detail['notes']))
                    <dt class="col-sm-4 text-muted mb-2">Notes / instructions</dt>
                    <dd class="col-sm-8 mb-2" style="white-space:pre-wrap;">{{ $detail['notes'] }}</dd>
                @endif
            </dl>

            @if(!empty($occurrenceDetail))
                <hr class="my-4" style="opacity:.15;">
                <h6 class="text-uppercase small fw-bold mb-3" style="color:var(--teal);letter-spacing:.04em;">Session lifecycle
                </h6>
                <dl class="row mb-0 small">
                    <dt class="col-sm-4 text-muted mb-2">Started</dt>
                    <dd class="col-sm-8 mb-2">
                        @if(!empty($occurrenceDetail['started_at']))
                            {{ \Illuminate\Support\Carbon::parse($occurrenceDetail['started_at'])->timezone(config('app.timezone'))->format('d M Y, h:i A') }}
                            @if(!empty($occurrenceDetail['started_by_name']))
                                <span class="text-muted"> — {{ $occurrenceDetail['started_by_name'] }}</span>
                            @endif
                        @else
                            —
                        @endif
                    </dd>
                    <dt class="col-sm-4 text-muted mb-2">Completed</dt>
                    <dd class="col-sm-8 mb-2">
                        @if(!empty($occurrenceDetail['completed_at']))
                            {{ \Illuminate\Support\Carbon::parse($occurrenceDetail['completed_at'])->timezone(config('app.timezone'))->format('d M Y, h:i A') }}
                            @if(!empty($occurrenceDetail['completed_by_name']))
                                <span class="text-muted"> — {{ $occurrenceDetail['completed_by_name'] }}</span>
                            @endif
                        @else
                            —
                        @endif
                    </dd>
                    <dt class="col-sm-4 text-muted mb-2">Rescheduled</dt>
                    <dd class="col-sm-8 mb-2">
                        @if(!empty($occurrenceDetail['cancelled_at']))
                            {{ \Illuminate\Support\Carbon::parse($occurrenceDetail['cancelled_at'])->timezone(config('app.timezone'))->format('d M Y, h:i A') }}
                            @if(!empty($occurrenceDetail['cancelled_by_name']))
                                <span class="text-muted"> — {{ $occurrenceDetail['cancelled_by_name'] }}</span>
                            @endif
                        @else
                            —
                        @endif
                    </dd>
                    <dt class="col-sm-4 text-muted mb-2">Reschedule reason</dt>
                    <dd class="col-sm-8 mb-2" style="white-space:pre-wrap;">
                        {{ !empty($occurrenceDetail['cancellation_reason']) ? $occurrenceDetail['cancellation_reason'] : '—' }}
                    </dd>
                </dl>

                @if(($occurrenceDetail['status'] ?? '') === 'completed')
                    <hr class="my-4" style="opacity:.15;">
                    <h6 class="text-uppercase small fw-bold mb-3" style="color:var(--teal);letter-spacing:.04em;">Daily progress
                        notes</h6>
                    @include('partials.daily-progress-note-display', [
                        'dailyProgressNote' => $occurrenceDetail['daily_progress_note'] ?? null,
                        'showEmpty' => true,
                    ])
                @endif
            @endif

            <div class="frc-form-actions enrollment-session-show-actions">
                <a href="{{ route('enrollments.schedule', $enrollment) }}" class="btn-outline-teal"><i
                        class="fa-solid fa-arrow-left"></i> Back to schedule</a>
                @if(
                        in_array($detail['status'] ?? '', ['cancelled', 'no_show'], true)
                        && empty($detail['makeup_schedule_id'])
                        && auth()->user()?->hasAnyRole(['super_admin', 'admin'])
                        && auth()->user()?->hasPermission('manage_enrollments')
                    )
                    <a href="{{ route('enrollments.schedule.makeup.create', ['enrollment' => $enrollment, 'schedule' => $detail['schedule_id'], 'session_date' => $detail['date_iso']]) }}"
                        class="btn-teal">
                        <i class="fa-solid fa-calendar-plus"></i> Schedule Makeup Session
                    </a>
                @endif
                @if(auth()->user()?->hasPermission('manage_enrollments') || auth()->user()?->hasPermission('view_enrollments'))
                    <a href="{{ route('enrollments.show', $enrollment->id) }}" class="btn-teal"><i
                            class="fa-solid fa-file-contract"></i> Enrollment detail</a>
                @endif
            </div>
        </div>
    </div>
@endsection