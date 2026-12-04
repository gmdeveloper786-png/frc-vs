@extends('layouts.app')
@section('title', 'Enrollment Schedule')
@section('page-title', 'Enrollment Schedule')

@push('styles')
<style>
.enrollment-schedule-page > .card-header-frc {
    flex-wrap: wrap;
    gap: 10px;
}
.enrollment-schedule-page > .card-header-frc .card-title-frc {
    flex: 1 1 auto;
    min-width: 0;
}
.enrollment-schedule-table {
    width: 100%;
    max-width: 100%;
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
}
.enrollment-schedule-table .table-frc thead th,
.enrollment-schedule-table .table-frc tbody td {
    white-space: nowrap;
}
@media (max-width: 575.98px) {
    .frc-main:has(.enrollment-schedule-page) {
        padding-left: 10px;
        padding-right: 10px;
        padding-top: 12px;
    }
    .enrollment-schedule-page.card-frc {
        padding: 12px;
        border-radius: 12px;
    }
    .enrollment-schedule-page > .card-header-frc {
        padding-bottom: 10px;
        margin-bottom: 12px;
    }
    .enrollment-schedule-page .enrollment-schedule-body {
        padding: 0 !important;
    }
    .enrollment-schedule-page .enrollment-schedule-summary {
        padding: 10px !important;
        margin-bottom: 10px !important;
    }
    .enrollment-schedule-page .enrollment-schedule-filters .btn-teal,
    .enrollment-schedule-page .enrollment-schedule-filters .btn-outline-teal {
        flex: 1 1 calc(50% - 4px);
        justify-content: center;
    }
    .enrollment-schedule-page .enrollment-schedule-table .table-frc thead th,
    .enrollment-schedule-page .enrollment-schedule-table .table-frc tbody td {
        padding: 8px 10px;
        font-size: 12px;
    }
}
</style>
@endpush

@section('content')
@php
    $statusFilter = request('status', 'all');
@endphp

<div class="card-frc mb-4 enrollment-schedule-page" style="border-radius:14px;overflow:hidden;">
    <div class="card-header-frc flex-wrap gap-2">
        <h6 class="card-title-frc mb-0"><i class="fa-solid fa-calendar-week me-2" style="color:var(--teal);"></i>Enrollment Schedule</h6>
        @if(auth()->user()?->hasPermission('manage_enrollments') || auth()->user()?->hasPermission('view_enrollments') || auth()->user()->isFinance())
            <a href="{{ route('enrollments.show', $enrollment->id) }}" class="btn-outline-teal d-inline-flex align-items-center gap-1" style="font-size:13px;padding:6px 14px;">
                <i class="fa-solid fa-arrow-left"></i> Enrollment detail
            </a>
        @elseif(auth()->user()->role?->name === 'child')
            <a href="{{ route('child.enrollment') }}" class="btn-outline-teal d-inline-flex align-items-center gap-1" style="font-size:13px;padding:6px 14px;">
                <i class="fa-solid fa-arrow-left"></i> Enrollment
            </a>
        @elseif(auth()->user()->role?->name === 'therapist')
            <a href="{{ route('therapist.sessions.index') }}" class="btn-outline-teal d-inline-flex align-items-center gap-1" style="font-size:13px;padding:6px 14px;">
                <i class="fa-solid fa-arrow-left"></i> Session Scheduled
            </a>
        @endif
        {{-- @elseif(auth()->user()->role?->name === 'finance')
            <a href="{{ route('dashboard.finance') }}" class="btn-outline-teal d-inline-flex align-items-center gap-1" style="font-size:13px;padding:6px 14px;">
                <i class="fa-solid fa-arrow-left"></i> Dashboard
            </a>
        @endif --}}
    </div>
    <div class="enrollment-schedule-body p-3 p-md-4">
        <div class="mb-4 p-3 enrollment-schedule-summary" style="background:var(--bg-light);border-radius:12px;border:1px solid var(--border-soft);">
            <div class="row g-3 small">
                <div class="col-12 col-sm-6 col-lg-4">
                    <div class="text-muted mb-1">Child</div>
                    <div style="font-weight:600;color:var(--navy);">{{ $enrollment->child?->full_name ?? '—' }}</div>
                </div>
                <div class="col-6 col-lg-2">
                    <div class="text-muted mb-1">Enrollment ID</div>
                    <div style="font-weight:600;color:var(--navy);">#{{ $enrollment->id }}</div>
                </div>
                <div class="col-12 col-sm-6 col-lg-3">
                    <div class="text-muted mb-1">Branch</div>
                    <div style="font-weight:600;color:var(--navy);">{{ $enrollment->branch?->name ?? '—' }}</div>
                </div>
                <div class="col-12 col-sm-6 col-lg-3">
                    <div class="text-muted mb-1">Therapist</div>
                    <div style="font-weight:600;color:var(--navy);">{{ $enrollment->therapist?->full_name ?? '—' }}</div>
                </div>
                <div class="col-12 col-sm-6 col-lg-4">
                    <div class="text-muted mb-1">Service</div>
                    <div style="font-weight:600;color:var(--navy);">{{ $enrollment->service?->name ?? '—' }}</div>
                </div>
                <div class="col-6 col-lg-2">
                    <div class="text-muted mb-1">Total sessions</div>
                    <div style="font-weight:600;color:var(--navy);">{{ $stats['total_sessions'] }}</div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="text-muted mb-1">Completed</div>
                    <div style="font-weight:600;color:var(--success);">{{ $stats['completed_sessions'] }}</div>
                </div>
                <div class="col-12 col-sm-6 col-lg-3">
                    <div class="text-muted mb-1">Upcoming</div>
                    <div style="font-weight:600;color:var(--teal-dark);">{{ $stats['upcoming_sessions'] }}</div>
                </div>
                <div class="col-12">
                    <div class="text-muted mb-1">Payment status</div>
                    <span class="badge-status badge-{{ $enrollment->payment_status }}" style="font-size:11px;">{{ $stats['payment_status_label'] }}</span>
                </div>
            </div>
        </div>

        <form method="get" action="{{ route('enrollments.schedule', $enrollment) }}" class="row g-3 align-items-end mb-4 enrollment-schedule-filters">
            <div class="col-6 col-md-4 col-lg">
                <label class="small text-muted mb-1">Date from</label>
                <input type="date" name="date_from" value="{{ request('date_from') }}" class="form-control form-control-sm">
            </div>
            <div class="col-6 col-md-4 col-lg">
                <label class="small text-muted mb-1">Date to</label>
                <input type="date" name="date_to" value="{{ request('date_to') }}" class="form-control form-control-sm">
            </div>
            <div class="col-12 col-md-4 col-lg">
                <label class="small text-muted mb-1">Status</label>
                <select name="status" class="form-control form-control-sm">
                    <option value="all" {{ $statusFilter==='all' ? 'selected' : '' }}>All</option>
                    <option value="scheduled" {{ $statusFilter==='scheduled' ? 'selected' : '' }}>Scheduled</option>
                    <option value="completed" {{ $statusFilter==='completed' ? 'selected' : '' }}>Completed</option>
                    <option value="cancelled" {{ $statusFilter==='cancelled' ? 'selected' : '' }}>Rescheduled</option>
                </select>
            </div>
            {{-- <div class="col-6 col-lg">
                <label class="small text-muted mb-1">Service</label>
                <select name="service_id" class="form-control form-control-sm">
                    <option value="">All services</option>
                    @foreach($filterOptions['services'] as $svc)
                        <option value="{{ $svc['id'] }}" {{ (string) request('service_id') === (string) $svc['id'] ? 'selected' : '' }}>{{ $svc['name'] }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-lg">
                <label class="small text-muted mb-1">Therapist</label>
                <select name="therapist_id" class="form-control form-control-sm">
                    <option value="">All Therapists</option>
                    @foreach($filterOptions['therapists'] as $th)
                        <option value="{{ $th['id'] }}" {{ (string) request('therapist_id') === (string) $th['id'] ? 'selected' : '' }}>{{ $th['name'] }}</option>
                    @endforeach
                </select>
            </div> --}}
            <div class="col-12 col-lg-auto d-flex flex-wrap gap-2">
                <button type="submit" class="btn-teal" style="font-size:13px;padding:8px 16px;">Filter</button>
                @if(
                    request()->filled('date_from') ||
                    request()->filled('date_to') ||
                    ($statusFilter ?? 'all') !== 'all'
                    /* Add more filter checks here as needed, e.g.,
                       request()->filled('service_id') ||
                       request()->filled('therapist_id')
                    */
                )
                    <a href="{{ route('enrollments.schedule', $enrollment) }}" class="btn-outline-teal" style="font-size:13px;padding:8px 16px;">Clear</a>
                @endif
            </div>
      
        </form>

        @if($paginator->isEmpty())
            <div class="empty-state py-5">
                <i class="fa-regular fa-calendar-xmark empty-icon"></i>
                <h5>No dated sessions found.</h5>
                <p class="text-muted mb-0 small">Adjust filters or ensure this enrolment has schedule slots configured.</p>
            </div>
        @else
            <div class="frc-table-wrap frc-table-wrap--wide table-scroll enrollment-schedule-table">
                <table class="table-frc mb-0">
                    <thead>
                        <tr>
                            <th style="white-space:nowrap;">Session date</th>
                            <th>Day</th>
                            <th>Time</th>
                            <th>Branch</th>
                            <th>Therapist</th>
                            <th>Service</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($paginator as $row)
                            <tr>
                                <td style="font-weight:600;color:var(--navy);white-space:nowrap;">
                                    {{ $row['session_date']->format('d M Y') }}
                                    @if(! empty($row['is_makeup']))
                                        <span class="badge-status badge-approved ms-1" style="font-size:10px;padding:2px 6px;">Makeup</span>
                                        @if(! empty($row['makeup_for_schedule_id']) && ! empty($row['makeup_for_date']))
                                            <div style="font-size:11px;font-weight:500;margin-top:2px;">
                                                <a href="{{ route('enrollments.schedule.show', ['enrollment' => $enrollment, 'schedule' => $row['makeup_for_schedule_id'], 'session_date' => $row['makeup_for_date']]) }}" style="color:var(--teal-dark);text-decoration:underline;">
                                                    For: {{ \Carbon\Carbon::parse($row['makeup_for_date'])->format('d M Y') }} <i class="fa-solid fa-arrow-up-right-from-square" style="font-size:9px;"></i>
                                                </a>
                                            </div>
                                        @endif
                                    @endif
                                </td>
                                <td style="white-space:nowrap;">{{ $row['day_label'] }}</td>
                                <td style="white-space:nowrap;">{{ $row['time_slot'] }}</td>
                                <td style="white-space:nowrap;">{{ $row['branch_name'] }}</td>
                                <td style="white-space:nowrap;">{{ $row['therapist_name'] }}</td>
                                <td style="white-space:nowrap;">{{ $row['service_name'] }}</td>
                                <td style="white-space:nowrap;">
                                    <span class="badge-status {{ $row['badge_class'] }}" style="font-size:11px;">{{ $row['status_label'] }}</span>
                                    @if(! empty($row['makeup_schedule_id']) && ! empty($row['makeup_session_date']))
                                        <div style="font-size:11px;margin-top:2px;">
                                            <a href="{{ route('enrollments.schedule.show', ['enrollment' => $enrollment, 'schedule' => $row['makeup_schedule_id'], 'session_date' => $row['makeup_session_date']]) }}" style="color:var(--teal-dark);font-weight:600;text-decoration:underline;">
                                                Makeup: {{ \Carbon\Carbon::parse($row['makeup_session_date'])->format('d M Y') }} <i class="fa-solid fa-arrow-up-right-from-square" style="font-size:9px;"></i>
                                            </a>
                                        </div>
                                    @endif
                                </td>
                                <td style="white-space:nowrap;">
                                    <div class="d-inline-flex align-items-center gap-1">
                                        <a href="{{ route('enrollments.schedule.show', ['enrollment' => $enrollment, 'schedule' => $row['schedule_id'], 'session_date' => $row['date_iso']]) }}" class="btn-outline-teal d-inline-flex align-items-center gap-1" style="font-size:11px;padding:4px 10px;">
                                            <i class="fa-solid fa-eye" style="font-size:10px;"></i> View details
                                        </a>
                                        @if(
                                            in_array($row['status'] ?? '', ['cancelled', 'no_show'], true)
                                            && empty($row['makeup_schedule_id'])
                                            && auth()->user()?->hasAnyRole(['super_admin', 'admin'])
                                            && auth()->user()?->hasPermission('manage_enrollments')
                                        )
                                            <a href="{{ route('enrollments.schedule.makeup.create', ['enrollment' => $enrollment, 'schedule' => $row['schedule_id'], 'session_date' => $row['date_iso']]) }}" class="btn-teal d-inline-flex align-items-center gap-1" style="font-size:11px;padding:4px 10px;">
                                                <i class="fa-solid fa-calendar-plus" style="font-size:10px;"></i> Schedule Makeup
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if($paginator->hasPages())
                <div class="pt-3">{{ $paginator->withQueryString()->links() }}</div>
            @endif
        @endif
    </div>
</div>
@endsection
