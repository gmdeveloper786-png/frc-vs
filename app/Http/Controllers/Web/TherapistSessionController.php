<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\CompleteSessionDailyProgressRequest;
use App\Models\EnrollmentSchedule;
use App\Services\SessionOccurrenceDetailService;
use App\Services\SessionOccurrenceStateService;
use App\Services\SessionTimeSlotParser;
use App\Services\TherapistPortalService;
use App\Services\TherapistSessionService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TherapistSessionController extends Controller
{
    public function __construct(
        private readonly TherapistPortalService $portal,
        private readonly TherapistSessionService $sessionService,
        private readonly SessionOccurrenceDetailService $occurrenceDetailService,
        private readonly SessionOccurrenceStateService $occurrenceState,
    ) {}

    public function index(Request $request): View
    {
        $validated = $request->validate([
            'start_date' => ['nullable', 'date'],
            'end_date'   => ['nullable', 'date'],
            'status'     => ['nullable', 'string'],
            'child_id'   => ['nullable', 'integer', 'min:1'],
            'service_id' => ['nullable', 'integer', 'min:1'],
        ]);

        $startDate = $request->filled('start_date') ? (string) $request->query('start_date') : null;
        $endDate = $request->filled('end_date') ? (string) $request->query('end_date') : null;
        $status = $validated['status'] ?? $request->query('status', 'all');
        if (! in_array($status, ['all', 'scheduled', 'completed', 'cancelled', 'no_show'], true)) {
            $status = 'all';
        }

        $filterChildId = null;
        if ($request->filled('child_id')) {
            $cid = (int) $request->query('child_id');
            $filterChildId = $cid > 0 ? $cid : null;
        }

        $filterServiceId = null;
        if ($request->filled('service_id')) {
            $sid = (int) $request->query('service_id');
            $filterServiceId = $sid > 0 ? $sid : null;
        }

        $perPage = 15;
        $currentPage = max(1, (int) $request->query('page', 1));
        $sessions = $this->portal->paginateTherapistSessionsFiltered(
            (int) auth()->id(),
            $startDate,
            $endDate,
            $status !== null && $status !== 'all' ? (string) $status : null,
            $filterChildId,
            $filterServiceId,
            $perPage,
            $currentPage,
            route('therapist.sessions.index'),
        );
        $sessions->appends($request->query());

        $filterChildren = $this->portal->childrenForSessionFilter(auth()->id());
        $filterServices = $this->portal->servicesForSessionFilter(auth()->id());

        $hasDateFilter = $startDate !== null || $endDate !== null;
        $hasStatusFilter = $status !== 'all';
        $hasChildFilter = $filterChildId !== null;
        $hasServiceFilter = $filterServiceId !== null;
        $defaultRangeHint = ! $hasDateFilter
            ? sprintf(
                'Showing %d weeks before today through %d weeks ahead. Use Start/End date to see more.',
                TherapistPortalService::SESSIONS_DEFAULT_PAST_WEEKS,
                TherapistPortalService::SESSIONS_DEFAULT_FUTURE_WEEKS,
            )
            : null;

        return view('therapist.sessions.index', compact(
            'sessions',
            'startDate',
            'endDate',
            'status',
            'filterChildren',
            'filterServices',
            'filterChildId',
            'filterServiceId',
            'hasDateFilter',
            'hasStatusFilter',
            'hasChildFilter',
            'hasServiceFilter',
            'defaultRangeHint',
        ));
    }

    public function showGroupOccurrence(Request $request, EnrollmentSchedule $schedule): View|RedirectResponse
    {
        $therapist = auth()->user();
        $this->occurrenceDetailService->authorizeAssignedTherapist($therapist, $schedule);

        $sessionDate = (string) $request->query('session_date', '');
        abort_if($sessionDate === '', 404);

        $schedule->loadMissing('enrollment');
        if (! filled($schedule->enrollment?->enrollment_group_id)) {
            return redirect()->route('therapist.sessions.show', [
                'schedule'     => $schedule->id,
                'session_date' => $sessionDate,
            ]);
        }

        abort_unless(
            $this->portal->therapistOwnsScheduleOccurrence((int) $therapist->id, $schedule, $sessionDate),
            404,
        );

        $groupSchedules = $this->portal->groupSchedulesMatchingAnchorSlot($schedule);
        foreach ($groupSchedules as $s) {
            abort_unless(
                $this->portal->therapistOwnsScheduleOccurrence((int) $therapist->id, $s, $sessionDate),
                404,
            );
        }

        $sessionDay = Carbon::parse($sessionDate)->startOfDay();
        $memberRows = [];
        foreach ($groupSchedules as $s) {
            $this->occurrenceState->repairLegacyTemplateOccurrence($s, $sessionDay);
            $s->refresh();
            $detail = $this->occurrenceDetailService->buildTherapistOccurrenceDetail($s, $sessionDate);
            if ($detail === []) {
                continue;
            }
            $detailStatus = (string) ($detail['status'] ?? $s->status);
            $statusBadge = match ($detailStatus) {
                'scheduled' => 'badge-session-scheduled',
                'completed' => 'badge-session-completed',
                'cancelled' => 'badge-session-cancelled',
                'no_show' => 'badge-session-no-show',
                default => 'badge-draft',
            };
            $memberRows[] = [
                'schedule'     => $s,
                'detail'       => $detail,
                'status_badge' => $statusBadge,
            ];
        }

        abort_if($memberRows === [], 404);

        $canCancelGroup = collect($memberRows)->every(function (array $r): bool {
            return ($r['detail']['status'] ?? '') === 'scheduled';
        });

        return view('therapist.sessions.group-show', [
            'sessionDate'     => $sessionDate,
            'memberRows'      => $memberRows,
            'anchorSchedule'  => $schedule,
            'canCancelGroup'  => $canCancelGroup,
        ]);
    }

    public function showOccurrence(Request $request, EnrollmentSchedule $schedule): View
    {
        $therapist = auth()->user();
        $this->occurrenceDetailService->authorizeAssignedTherapist($therapist, $schedule);

        $sessionDate = (string) $request->query('session_date', '');
        abort_if($sessionDate === '', 404);

        abort_unless(
            $this->portal->therapistOwnsScheduleOccurrence((int) $therapist->id, $schedule, $sessionDate),
            404,
        );

        $this->occurrenceState->repairLegacyTemplateOccurrence(
            $schedule,
            Carbon::parse($sessionDate)->startOfDay(),
        );
        $schedule->refresh();

        $occurrenceDetail = $this->occurrenceDetailService->buildTherapistOccurrenceDetail($schedule, $sessionDate);
        abort_if($occurrenceDetail === [], 404);

        $detailStatus = (string) ($occurrenceDetail['status'] ?? $schedule->status);
        $statusBadge = match ($detailStatus) {
            'scheduled' => 'badge-session-scheduled',
            'completed' => 'badge-session-completed',
            'cancelled' => 'badge-session-cancelled',
            'no_show' => 'badge-session-no-show',
            default => 'badge-draft',
        };

        return view('therapist.sessions.show', compact('schedule', 'occurrenceDetail', 'statusBadge'));
    }

    public function completeGroup(CompleteSessionDailyProgressRequest $request, EnrollmentSchedule $schedule): RedirectResponse
    {
        $this->occurrenceDetailService->authorizeAssignedTherapist(auth()->user(), $schedule);

        $iso = Carbon::parse($request->validated('session_date'))->toDateString();
        $count = $this->sessionService->completeGroupSessions(
            auth()->user(),
            $schedule,
            $iso,
            $request->progressNoteData(),
        );

        return redirect()->back()->with(
            'success',
            $count > 1
                ? "Group session marked completed for {$count} children."
                : 'Session marked completed.',
        );
    }

    public function cancelGroup(Request $request, EnrollmentSchedule $schedule): RedirectResponse
    {
        $this->occurrenceDetailService->authorizeAssignedTherapist(auth()->user(), $schedule);

        $merged = trim((string) $request->input('cancellation_reason', ''));
        if ($merged === '') {
            $merged = trim((string) $request->input('session_notes', ''));
        }
        $request->merge(['cancellation_reason' => $merged]);

        $data = $request->validate([
            'session_date'        => ['required', 'date'],
            'cancellation_reason' => ['required', 'string', 'max:5000', function (string $attribute, mixed $value, \Closure $fail): void {
                if (trim((string) $value) === '') {
                    $fail('Cancellation reason is required.');
                }
            }],
        ]);

        $iso = Carbon::parse($data['session_date'])->toDateString();
        $count = $this->sessionService->cancelGroupSessions(
            auth()->user(),
            $schedule,
            $iso,
            trim($data['cancellation_reason']),
        );

        return redirect()->back()->with(
            'success',
            $count > 1
                ? "Group session marked for rescheduling for {$count} children."
                : 'Session marked for rescheduling.',
        );
    }

    public function occurrenceDetail(Request $request, EnrollmentSchedule $schedule): JsonResponse
    {
        $this->occurrenceDetailService->authorizeAssignedTherapist(auth()->user(), $schedule);

        $sessionDate = (string) $request->query('session_date', '');
        if ($sessionDate === '') {
            return response()->json(['message' => 'session_date is required.'], 422);
        }

        $payload = $this->occurrenceDetailService->buildTherapistOccurrenceDetail($schedule, $sessionDate);
        if ($payload === []) {
            return response()->json(['message' => 'Invalid session date.'], 422);
        }

        return response()->json(['data' => $payload]);
    }

    public function complete(CompleteSessionDailyProgressRequest $request, EnrollmentSchedule $schedule): RedirectResponse
    {
        $iso = Carbon::parse($request->validated('session_date'))->toDateString();
        $this->sessionService->completeSession(
            auth()->user(),
            $schedule,
            $iso,
            $request->progressNoteData(),
        );

        return redirect()->back()->with('success', 'Session marked completed.');
    }

    public function cancel(Request $request, EnrollmentSchedule $schedule): RedirectResponse
    {
        $merged = trim((string) $request->input('cancellation_reason', ''));
        if ($merged === '') {
            $merged = trim((string) $request->input('session_notes', ''));
        }
        $request->merge(['cancellation_reason' => $merged]);

        $data = $request->validate([
            'session_date'        => ['required', 'date'],
            'cancellation_reason' => ['required', 'string', 'max:5000', function (string $attribute, mixed $value, \Closure $fail): void {
                if (trim((string) $value) === '') {
                    $fail('Reschedule reason is required.');
                }
            }],
        ]);

        $iso = Carbon::parse($data['session_date'])->toDateString();
        $this->sessionService->cancelSession(
            auth()->user(),
            $schedule,
            $iso,
            trim($data['cancellation_reason']),
        );

        return redirect()->back()->with('success', 'Session marked for rescheduling.');
    }

    public function noShow(Request $request, EnrollmentSchedule $schedule): RedirectResponse
    {
        $data = $request->validate([
            'session_date'  => ['required', 'date'],
            'session_notes' => ['nullable', 'string', 'max:5000'],
        ]);
        $iso = Carbon::parse($data['session_date'])->toDateString();
        $this->sessionService->markNoShow(auth()->user(), $schedule, $iso, $data['session_notes'] ?? null);

        return redirect()->back()->with('success', 'Marked as no-show.');
    }

    public function updateNotes(Request $request, EnrollmentSchedule $schedule): RedirectResponse
    {
        $data = $request->validate([
            'session_notes' => ['required', 'string', 'max:5000'],
        ]);
        $this->sessionService->updateSessionNotes(auth()->user(), $schedule, $data['session_notes']);

        return redirect()->back()->with('success', 'Session notes saved.');
    }
}
