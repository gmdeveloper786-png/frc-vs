@extends('layouts.app')
@section('title', 'Session details')
@section('page-title', 'Session details')

@section('content')
<div class="card-frc mb-4 session-details-page" style="border-radius:14px;overflow:hidden;">
    <div class="card-header-frc flex-wrap gap-2">
        <h6 class="card-title-frc mb-0"><i class="fa-solid fa-circle-info me-2" style="color:var(--teal);"></i>Session details</h6>
        <span class="badge-status {{ $statusBadge }}" style="font-size:12px;">{{ $occurrenceDetail['status_label'] ?? ucfirst(str_replace('_', ' ', $schedule->status)) }}</span>
    </div>
    <div class="p-3 p-md-4 session-details-body">
        <dl class="row mb-0 small">
            <dt class="col-sm-4 text-muted mb-2">Session date</dt>
            <dd class="col-sm-8 mb-2 fw-semibold" style="color:var(--navy);">{{ $occurrenceDetail['session_date_label'] ?? '—' }}</dd>

            <dt class="col-sm-4 text-muted mb-2">Day</dt>
            <dd class="col-sm-8 mb-2">{{ $occurrenceDetail['day_label'] ?? '—' }}</dd>

            <dt class="col-sm-4 text-muted mb-2">Time</dt>
            <dd class="col-sm-8 mb-2">{{ $occurrenceDetail['time_slot'] ?? '—' }}</dd>

            <dt class="col-sm-4 text-muted mb-2">Branch</dt>
            <dd class="col-sm-8 mb-2">{{ $occurrenceDetail['branch_name'] ?? '—' }}</dd>

            <dt class="col-sm-4 text-muted mb-2">Therapist</dt>
            <dd class="col-sm-8 mb-2">{{ $occurrenceDetail['therapist_name'] ?? '—' }}</dd>

            <dt class="col-sm-4 text-muted mb-2">Service</dt>
            <dd class="col-sm-8 mb-2">{{ $occurrenceDetail['service_name'] ?? '—' }}</dd>

            <dt class="col-sm-4 text-muted mb-2">Child</dt>
            <dd class="col-sm-8 mb-2 fw-semibold" style="color:var(--navy);">
                @if(! empty($occurrenceDetail['child_id']))
                    <a href="{{ route('therapist.children.show', $occurrenceDetail['child_id']) }}" style="color:var(--navy);">{{ $occurrenceDetail['child_name'] }}</a>
                @else
                    {{ $occurrenceDetail['child_name'] ?? '—' }}
                @endif
            </dd>

            <dt class="col-sm-4 text-muted mb-2">Status</dt>
            <dd class="col-sm-8 mb-2">
                {{ $occurrenceDetail['status_label'] ?? '—' }}
                @if(! empty($occurrenceDetail['is_makeup']))
                    <span class="badge-status badge-approved ms-1" style="font-size:11px;">Makeup Session</span>
                @endif
            </dd>

            @if(! empty($occurrenceDetail['is_makeup']) && ! empty($occurrenceDetail['makeup_for_date']))
                <dt class="col-sm-4 text-muted mb-2">Makeup for missed session</dt>
                <dd class="col-sm-8 mb-2">
                    @if(! empty($occurrenceDetail['makeup_for_schedule_id']) && (int) ($occurrenceDetail['makeup_for_therapist_id'] ?? 0) === (int) auth()->id())
                        <a href="{{ route('therapist.sessions.show', ['schedule' => $occurrenceDetail['makeup_for_schedule_id'], 'session_date' => $occurrenceDetail['makeup_for_date']]) }}" class="fw-semibold" style="color:var(--teal-dark);text-decoration:underline;">
                            {{ \Carbon\Carbon::parse($occurrenceDetail['makeup_for_date'])->format('l, d M Y') }}
                            <i class="fa-solid fa-arrow-up-right-from-square ms-1" style="font-size:11px;"></i>
                        </a>
                    @else
                        {{ \Carbon\Carbon::parse($occurrenceDetail['makeup_for_date'])->format('l, d M Y') }}
                    @endif
                </dd>
            @endif

            @if(! empty($occurrenceDetail['makeup_session_date']))
                <dt class="col-sm-4 text-muted mb-2">Makeup scheduled</dt>
                <dd class="col-sm-8 mb-2 fw-semibold">
                    @if(! empty($occurrenceDetail['makeup_schedule_id']) && (int) ($occurrenceDetail['makeup_therapist_id'] ?? 0) === (int) auth()->id())
                        <a href="{{ route('therapist.sessions.show', ['schedule' => $occurrenceDetail['makeup_schedule_id'], 'session_date' => $occurrenceDetail['makeup_session_date']]) }}" style="color:var(--teal-dark);text-decoration:underline;">
                            {{ \Carbon\Carbon::parse($occurrenceDetail['makeup_session_date'])->format('l, d M Y') }}
                            @if(! empty($occurrenceDetail['makeup_time_slot']))
                                ({{ $occurrenceDetail['makeup_time_slot'] }})
                            @endif
                            <i class="fa-solid fa-arrow-up-right-from-square ms-1" style="font-size:11px;"></i>
                        </a>
                    @else
                        <span style="color:var(--teal-dark);">
                            {{ \Carbon\Carbon::parse($occurrenceDetail['makeup_session_date'])->format('l, d M Y') }}
                            @if(! empty($occurrenceDetail['makeup_time_slot']))
                                ({{ $occurrenceDetail['makeup_time_slot'] }})
                            @endif
                            @if(! empty($occurrenceDetail['makeup_therapist_name']))
                                — {{ $occurrenceDetail['makeup_therapist_name'] }}
                            @endif
                        </span>
                    @endif
                </dd>
            @endif

            @if(! empty($occurrenceDetail['session_notes']))
                <dt class="col-sm-4 text-muted mb-2">Notes / instructions</dt>
                <dd class="col-sm-8 mb-2" style="white-space:pre-wrap;">{{ $occurrenceDetail['session_notes'] }}</dd>
            @endif
        </dl>

        <hr class="my-4" style="opacity:.15;">
        <h6 class="text-uppercase small fw-bold mb-3" style="color:var(--teal);letter-spacing:.04em;">Session lifecycle</h6>
        <dl class="row mb-0 small">
            <dt class="col-sm-4 text-muted mb-2">Started</dt>
            <dd class="col-sm-8 mb-2">
                @if(! empty($occurrenceDetail['started_at']))
                    {{ \Illuminate\Support\Carbon::parse($occurrenceDetail['started_at'])->timezone(config('app.timezone'))->format('d M Y, h:i A') }}
                    @if(! empty($occurrenceDetail['started_by_name']))
                        <span class="text-muted"> — {{ $occurrenceDetail['started_by_name'] }}</span>
                    @endif
                @else
                    —
                @endif
            </dd>
            <dt class="col-sm-4 text-muted mb-2">Completed</dt>
            <dd class="col-sm-8 mb-2">
                @if(! empty($occurrenceDetail['completed_at']))
                    {{ \Illuminate\Support\Carbon::parse($occurrenceDetail['completed_at'])->timezone(config('app.timezone'))->format('d M Y, h:i A') }}
                    @if(! empty($occurrenceDetail['completed_by_name']))
                        <span class="text-muted"> — {{ $occurrenceDetail['completed_by_name'] }}</span>
                    @endif
                @else
                    —
                @endif
            </dd>
            <dt class="col-sm-4 text-muted mb-2">Rescheduled</dt>
            <dd class="col-sm-8 mb-2">
                @if(! empty($occurrenceDetail['cancelled_at']))
                    {{ \Illuminate\Support\Carbon::parse($occurrenceDetail['cancelled_at'])->timezone(config('app.timezone'))->format('d M Y, h:i A') }}
                    @if(! empty($occurrenceDetail['cancelled_by_name']))
                        <span class="text-muted"> — {{ $occurrenceDetail['cancelled_by_name'] }}</span>
                    @endif
                @else
                    —
                @endif
            </dd>
            <dt class="col-sm-4 text-muted mb-2">Reschedule reason</dt>
            <dd class="col-sm-8 mb-2" style="white-space:pre-wrap;">{{ ! empty($occurrenceDetail['cancellation_reason']) ? $occurrenceDetail['cancellation_reason'] : '—' }}</dd>
        </dl>

        @if(($occurrenceDetail['status'] ?? '') === 'completed')
            <hr class="my-4" style="opacity:.15;">
            <h6 class="text-uppercase small fw-bold mb-4" style="color:var(--teal);letter-spacing:.04em;">Daily progress notes</h6>
            @include('partials.daily-progress-note-display', [
                'dailyProgressNote' => $occurrenceDetail['daily_progress_note'] ?? null,
                'showEmpty' => true,
            ])
        @endif

        <div class="mt-4 d-flex flex-wrap gap-2">
            <a href="{{ route('therapist.sessions.index') }}" class="btn-outline-teal d-inline-flex align-items-center gap-1">
                <i class="fa-solid fa-arrow-left"></i> Back to sessions
            </a>
        </div>
    </div>
</div>
@endsection
