<?php

namespace App\Services;

use App\Models\Assessment;
use App\Models\Enrollment;
use App\Models\EnrollmentSchedule;
use App\Models\EnrollmentScheduleOccurrence;
use App\Models\Service;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection as SupportCollection;

/**
 * Therapist-facing dashboard & roster queries (assigned assessments, children, sessions).
 *
 * Authorization for HTTP/API routes remains in controllers / middleware ({@see RoleMiddleware}).
 */
class TherapistPortalService
{
    public const DASHBOARD_PREVIEW_LIMIT = 5;

    /** Default session list window when no start/end dates are submitted. */
    public const SESSIONS_DEFAULT_PAST_WEEKS = 4;

    public const SESSIONS_DEFAULT_FUTURE_WEEKS = 8;

    /** Wider lookback when filtering by status/child without explicit dates. */
    public const SESSIONS_STATUS_FILTER_PAST_WEEKS = 12;

    /** Occurrence expansion window for assigned-children session summaries. */
    public const ASSIGNED_CHILDREN_SESSION_PAST_WEEKS = 12;

    public const ASSIGNED_CHILDREN_SESSION_FUTURE_WEEKS = 8;

    public function __construct(
        private readonly AssessmentService $assessmentService,
        private readonly ChildScheduleService $childScheduleService,
        private readonly SessionOccurrenceDetailService $occurrenceDetailService,
        private readonly SessionOccurrenceStateService $occurrenceState,
        private readonly UserNotificationService $userNotifications,
    ) {}

    public function getAssignedChildIds(int $therapistId): SupportCollection
    {
        $fromAssessments = Assessment::query()
            ->where('therapist_id', $therapistId)
            ->whereIn('status', ['publish', 'completed'])
            ->join('assessment_children', 'assessments.id', '=', 'assessment_children.assessment_id')
            ->pluck('assessment_children.child_id');

        $fromEnrollments = Enrollment::query()
            ->where('therapist_id', $therapistId)
            ->whereIn('status', ['approved', 'active'])
            ->pluck('child_id');

        $fromSchedules = EnrollmentSchedule::query()
            ->where('enrollment_schedules.therapist_id', $therapistId)
            ->whereHas('enrollment', fn($q) => $q->whereIn('status', ['approved', 'active']))
            ->join('enrollments', 'enrollment_schedules.enrollment_id', '=', 'enrollments.id')
            ->pluck('enrollments.child_id');

        return $fromAssessments->merge($fromEnrollments)->merge($fromSchedules)->unique()->filter()->values();
    }

    public function therapistHasAccessToChild(int $therapistId, int $childId): bool
    {
        return $this->getAssignedChildIds($therapistId)->containsStrict($childId);
    }

    /** Base query: schedules assigned to therapist with active enrolments. */
    public function sessionsBaseQuery(int $therapistId)
    {
        return EnrollmentSchedule::query()
            ->where('therapist_id', $therapistId)
            ->whereHas('enrollment', fn($q) => $q->whereIn('status', ['approved', 'active']));
    }

    public function dayMatchesCalendarWeekday(?string $scheduleDay, string $calendarWeekdayFull): bool
    {
        $s = strtolower(trim((string) $scheduleDay));
        $c = strtolower(trim($calendarWeekdayFull));
        if ($s === '' || $c === '') {
            return false;
        }

        return str_starts_with($c, $s) || str_starts_with($s, substr($c, 0, 3));
    }

    /**
     * Actual session occurrences on a calendar day (respects enrollment start, duration, and caps).
     * Same expansion as the therapist sessions list — not raw weekly template rows.
     *
     * @return SupportCollection<int, array<string, mixed>>
     */
    public function schedulesForCalendarDay(int $therapistId, Carbon $day): SupportCollection
    {
        $from = $day->copy()->startOfDay();
        $to = $day->copy()->endOfDay();

        return $this->collectExpandedSessionsInRange($therapistId, $from, $to);
    }

    /**
     * @param  array{
     *     today_assessments_count?: int,
     *     today_sessions_count?: int,
     *     assessment_counts?: array{upcoming_week: int, completed: int, cancelled: int}
     * }  $context
     */
    public function dashboardStats(int $therapistId, array $context = []): array
    {
        $assessmentCounts = $context['assessment_counts']
            ?? $this->assessmentService->getTherapistDashboardAssessmentCounts($therapistId);

        $weekStart = now()->copy()->addDay()->startOfDay();
        $weekEnd = now()->copy()->addDays(7)->endOfDay();

        $upcomingSessions = $this->collectExpandedSessionsInRange($therapistId, $weekStart, $weekEnd)
            ->filter(fn(array $r): bool => ($r['status'] ?? '') === 'scheduled')
            ->count();

        return [
            'assigned_children'     => $this->getAssignedChildIds($therapistId)->count(),
            'today_assessments'     => $context['today_assessments_count']
                ?? $this->assessmentService->getTherapistTodayAssessments($therapistId)->count(),
            'upcoming_assessments'  => $assessmentCounts['upcoming_week'],
            'completed_assessments' => $assessmentCounts['completed'],
            'today_sessions'        => $context['today_sessions_count']
                ?? $this->schedulesForCalendarDay($therapistId, now())->count(),
            'upcoming_sessions'     => $upcomingSessions,
            'completed_sessions'    => $this->countCompletedSessionOccurrences($therapistId),
            'cancelled_sessions'    => $this->countCancelledSessionOccurrences($therapistId),
            'cancelled_assessments' => $assessmentCounts['cancelled'],
        ];
    }

    public function countCompletedSessionOccurrences(int $therapistId): int
    {
        $fixed = $this->sessionsBaseQuery($therapistId)
            ->where('status', 'completed')
            ->where(function ($query): void {
                $query->whereNotNull('session_date')
                    ->orWhereHas('enrollment', fn ($enrollmentQuery) => $enrollmentQuery->where('repeat_weekly', false));
            })
            ->count();

        $recurring = EnrollmentScheduleOccurrence::query()
            ->where('status', 'completed')
            ->whereHas('schedule', fn($q) => $q->where('therapist_id', $therapistId))
            ->count();

        return $fixed + $recurring;
    }

    public function countCancelledSessionOccurrences(int $therapistId): int
    {
        $fixed = $this->sessionsBaseQuery($therapistId)
            ->where('status', 'cancelled')
            ->where(function ($query): void {
                $query->whereNotNull('session_date')
                    ->orWhereHas('enrollment', fn ($enrollmentQuery) => $enrollmentQuery->where('repeat_weekly', false));
            })
            ->count();

        $recurring = EnrollmentScheduleOccurrence::query()
            ->where('status', 'cancelled')
            ->whereHas('schedule', fn($q) => $q->where('therapist_id', $therapistId))
            ->count();

        return $fixed + $recurring;
    }

    /**
     * Validates therapist owns schedule, session is completed for template row, and occurrence exists on enrollment calendar.
     */
    public function occurrenceBelongsToTherapistCompletedSchedule(int $therapistId, int $scheduleId, string $sessionDateIso): bool
    {
        $schedule = EnrollmentSchedule::query()
            ->whereKey($scheduleId)
            ->where('therapist_id', $therapistId)
            ->whereHas('enrollment', fn($q) => $q->whereIn('status', ['approved', 'active']))
            ->first();

        if ($schedule === null) {
            return false;
        }

        try {
            $target = Carbon::parse($sessionDateIso)->startOfDay();
        } catch (\Throwable) {
            return false;
        }

        if ($this->occurrenceState->effectiveStatus($schedule, $target) !== 'completed') {
            return false;
        }

        $rows = $this->childScheduleService->getExpandedOccurrencesForEnrollmentId((int) $schedule->enrollment_id);

        return $rows->contains(function (array $row) use ($scheduleId, $target): bool {
            return (int) ($row['schedule_id'] ?? 0) === $scheduleId
                && $row['session_date']->equalTo($target);
        });
    }

    /**
     * True when this calendar occurrence exists for the therapist's schedule row (any schedule status).
     */
    public function therapistOwnsScheduleOccurrence(int $therapistId, EnrollmentSchedule $schedule, string $sessionDateIso): bool
    {
        if ((int) $schedule->therapist_id !== $therapistId) {
            return false;
        }

        $schedule->loadMissing('enrollment');
        if (! $schedule->enrollment || ! in_array($schedule->enrollment->status, ['approved', 'active'], true)) {
            return false;
        }

        try {
            $target = Carbon::parse($sessionDateIso)->startOfDay();
        } catch (\Throwable) {
            return false;
        }

        $rows = $this->childScheduleService->getExpandedOccurrencesForEnrollmentId((int) $schedule->enrollment_id);

        return $rows->contains(function (array $row) use ($schedule, $target): bool {
            return (int) ($row['schedule_id'] ?? 0) === (int) $schedule->id
                && $row['session_date']->equalTo($target);
        });
    }

    /**
     * Flatten schedules into dated rows for a calendar window.
     *
     * Uses the same recurrence rules and {@see Enrollment::total_sessions} cap as the child portal
     * ({@see ChildScheduleService::expandEnrollmentSchedules}); never emits extra weekly copies beyond billed sessions.
     *
     * @return SupportCollection<int, array<string,mixed>>
     */
    public function collectExpandedSessionsInRange(int $therapistId, Carbon $from, Carbon $to): SupportCollection
    {
        $slots = $this->sessionsBaseQuery($therapistId)
            ->with(['enrollment.child', 'enrollment.service', 'branch'])
            ->get();

        if ($slots->isEmpty()) {
            return collect();
        }

        $slotsById = $slots->keyBy('id');
        $enrollmentIds = $slots->pluck('enrollment_id')->unique()->filter()->values();

        $fromDay = $from->copy()->startOfDay();
        $toDay = $to->copy()->endOfDay();

        $out = collect();

        foreach ($enrollmentIds as $enrollmentId) {
            $rows = $this->childScheduleService->getExpandedOccurrencesForEnrollmentId((int) $enrollmentId);

            foreach ($rows as $row) {
                $scheduleId = (int) ($row['schedule_id'] ?? 0);
                if (! isset($slotsById[$scheduleId])) {
                    continue;
                }

                /** @var Carbon $sessionDate */
                $sessionDate = $row['session_date'];
                if ($sessionDate->lt($fromDay) || $sessionDate->gt($toDay)) {
                    continue;
                }

                $slot = $slotsById[$scheduleId];
                $expanded = $this->expandSessionRow($slot, $sessionDate, $row);
                $expanded['makeup_for_owned_by_therapist'] = ! empty($row['makeup_for_schedule_id'])
                    && isset($slotsById[(int) $row['makeup_for_schedule_id']]);
                $expanded['makeup_owned_by_therapist'] = ! empty($row['makeup_schedule_id'])
                    && isset($slotsById[(int) $row['makeup_schedule_id']]);
                $out->push($expanded);
            }
        }

        $sorted = $this->sortSessionRowsChronologically($out);

        return $this->mergeGroupSessionRows(
            $this->occurrenceState->attachEffectiveStatuses($sorted),
        );
    }

    /**
     * Merge same-day group therapy occurrences into one list row.
     *
     * @param  SupportCollection<int, array<string, mixed>>  $rows
     * @return SupportCollection<int, array<string, mixed>>
     */
    private function mergeGroupSessionRows(SupportCollection $rows): SupportCollection
    {
        if ($rows->isEmpty()) {
            return $rows;
        }

        $singles  = collect();
        $buckets  = [];

        foreach ($rows as $row) {
            $groupId = $row['schedule']->enrollment?->enrollment_group_id;
            if (! filled($groupId)) {
                $singles->push($row);

                continue;
            }

            $dateKey = $row['effective_date']->toDateString();
            $key     = $groupId . '|' . $dateKey . '|' . (string) ($row['time_slot'] ?? '');
            $buckets[$key] ??= [];
            $buckets[$key][] = $row;
        }

        $merged = $singles;
        foreach ($buckets as $bucket) {
            $merged->push($this->buildMergedGroupSessionRow($bucket));
        }

        return $this->sortSessionRowsChronologically($merged);
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<string, mixed>
     */
    private function buildMergedGroupSessionRow(array $rows): array
    {
        usort($rows, fn(array $a, array $b): int => strcmp(
            (string) ($a['schedule']->enrollment?->child?->full_name ?? ''),
            (string) ($b['schedule']->enrollment?->child?->full_name ?? ''),
        ));

        $priority = [
            'scheduled'   => 4,
            'completed'   => 3,
            'no_show'     => 2,
            'cancelled'   => 1,
        ];

        $mergedStatus = (string) ($rows[0]['status'] ?? $rows[0]['schedule']->status);
        $names        = [];
        $members      = [];

        foreach ($rows as $row) {
            $sch    = $row['schedule'];
            $status = (string) ($row['status'] ?? $sch->status);
            if (($priority[$status] ?? 0) > ($priority[$mergedStatus] ?? 0)) {
                $mergedStatus = $status;
            }

            $name = $sch->enrollment?->child?->full_name ?? '—';
            $names[] = $name;
            $members[] = [
                'child_id'      => (int) ($sch->enrollment?->child_id ?? 0),
                'child_name'    => $name,
                'schedule'      => $sch,
                'enrollment_id' => (int) ($sch->enrollment_id ?? 0),
                'status'        => $status,
            ];
        }

        $primary = $rows[0];

        return array_merge($primary, [
            'child_name'    => implode(', ', $names),
            'is_group'      => true,
            'group_members' => $members,
            'status'        => $mergedStatus,
        ]);
    }

    private function expandSessionRow(EnrollmentSchedule $slot, Carbon $effectiveDate, array $sourceRow = []): array
    {
        return [
            'schedule'               => $slot,
            'effective_date'         => $effectiveDate->copy()->startOfDay(),
            'status'                 => $slot->status,
            'time_slot'              => $slot->time_slot,
            'child_name'             => $slot->enrollment?->child?->full_name ?? '—',
            'service_name'           => $slot->enrollment?->service?->name ?? '—',
            'branch_name'            => $slot->branch?->name ?? $slot->enrollment?->branch?->name ?? '—',
            'is_makeup'              => (bool) ($sourceRow['is_makeup'] ?? $slot->is_makeup),
            'makeup_for_schedule_id' => $sourceRow['makeup_for_schedule_id'] ?? $slot->makeup_for_schedule_id,
            'makeup_for_date'        => $sourceRow['makeup_for_date'] ?? $slot->makeup_for_date?->toDateString(),
            'makeup_schedule_id'     => $sourceRow['makeup_schedule_id'] ?? null,
            'makeup_session_date'    => $sourceRow['makeup_session_date'] ?? null,
            'makeup_therapist_name'  => $sourceRow['makeup_therapist_name'] ?? null,
        ];
    }

    /**
     * All schedule rows for the same group therapy slot (same therapist, weekday, time slot).
     *
     * @return SupportCollection<int, EnrollmentSchedule>
     */
    public function groupSchedulesMatchingAnchorSlot(EnrollmentSchedule $anchor): SupportCollection
    {
        $anchor->loadMissing('enrollment');

        $enrollment = $anchor->enrollment;
        if (! $enrollment || ! filled($enrollment->enrollment_group_id)) {
            return collect([$anchor]);
        }

        $groupId = (string) $enrollment->enrollment_group_id;
        $dayNorm = strtolower(trim((string) $anchor->day));
        $slot    = trim((string) $anchor->time_slot);
        $tid     = (int) $anchor->therapist_id;

        return EnrollmentSchedule::query()
            ->where('therapist_id', $tid)
            ->whereRaw('LOWER(TRIM(day)) = ?', [$dayNorm])
            ->where('time_slot', $slot)
            ->whereHas('enrollment', static function ($q) use ($groupId): void {
                $q->where('enrollment_group_id', $groupId);
            })
            ->with(['enrollment.child'])
            ->orderBy('id')
            ->get();
    }

    public function upcomingAssessmentBucketsFiltered(int $therapistId, string $filter): Collection
    {
        return match ($filter) {
            'today' => $this->assessmentService->getTherapistTodayAssessments($therapistId),
            'week' => $this->assessmentService->getTherapistUpcomingPublishedAssessments(
                $therapistId,
                now()->copy()->endOfWeek()->toDateString(),
            ),
            'month' => $this->assessmentService->getTherapistUpcomingPublishedAssessments(
                $therapistId,
                now()->copy()->endOfMonth()->toDateString(),
            ),
            default => $this->assessmentService->getTherapistUpcomingPublishedAssessments($therapistId),
        };
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    public function resolveSessionFilterBounds(
        ?string $startDate,
        ?string $endDate,
        bool $includePastWhenNoDates = false,
    ): array {
        $startDate = self::normalizeFilterDate($startDate);
        $endDate = self::normalizeFilterDate($endDate);

        $today = now()->startOfDay();
        $defaultEnd = $today->copy()->addWeeks(self::SESSIONS_DEFAULT_FUTURE_WEEKS)->endOfDay();
        $defaultFrom = $includePastWhenNoDates
            ? $today->copy()->subWeeks(self::SESSIONS_STATUS_FILTER_PAST_WEEKS)->startOfDay()
            : $today->copy()->subWeeks(self::SESSIONS_DEFAULT_PAST_WEEKS)->startOfDay();

        if ($startDate === null && $endDate === null) {
            return [$defaultFrom, $defaultEnd];
        }

        $from = $startDate !== null
            ? Carbon::parse($startDate)->startOfDay()
            : ($includePastWhenNoDates
                ? $today->copy()->subWeeks(self::SESSIONS_STATUS_FILTER_PAST_WEEKS)->startOfDay()
                : $today->copy()->subWeeks(self::SESSIONS_DEFAULT_PAST_WEEKS)->startOfDay());
        $to = $endDate !== null
            ? Carbon::parse($endDate)->endOfDay()
            : $defaultEnd;

        if ($from->gt($to)) {
            return [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
        }

        return [$from, $to];
    }

    private static function normalizeFilterDate(?string $date): ?string
    {
        if ($date === null || trim($date) === '') {
            return null;
        }

        return $date;
    }

    public function upcomingSessionsFiltered(
        int $therapistId,
        ?string $startDate = null,
        ?string $endDate = null,
        ?string $statusFilter = null,
        ?int $childId = null,
        ?int $serviceId = null,
    ): SupportCollection {
        $startDate = self::normalizeFilterDate($startDate);
        $endDate = self::normalizeFilterDate($endDate);

        $hasNonDateFilters = ($statusFilter !== null && $statusFilter !== '' && $statusFilter !== 'all')
            || ($childId !== null && $childId > 0)
            || ($serviceId !== null && $serviceId > 0);
        $includePast = $hasNonDateFilters && $startDate === null && $endDate === null;

        [$from, $to] = $this->resolveSessionFilterBounds($startDate, $endDate, $includePast);

        $rows = $this->collectExpandedSessionsInRange($therapistId, $from, $to);

        if ($statusFilter && $statusFilter !== 'all') {
            $rows = $rows->filter(fn(array $r) => $r['status'] === $statusFilter);
        }

        if ($childId !== null && $childId > 0) {
            if (! $this->therapistHasAccessToChild($therapistId, $childId)) {
                return collect();
            }
            $rows = $rows->filter(function (array $r) use ($childId): bool {
                if (! empty($r['group_members'])) {
                    return collect($r['group_members'])->contains(
                        fn(array $m): bool => (int) ($m['child_id'] ?? 0) === $childId,
                    );
                }

                return (int) ($r['schedule']->enrollment?->child_id) === $childId;
            });
        }

        if ($serviceId !== null && $serviceId > 0) {
            $rows = $rows->filter(function (array $r) use ($serviceId): bool {
                if (! empty($r['group_members'])) {
                    return collect($r['group_members'])->contains(
                        fn(array $m): bool => (int) ($m['schedule']->enrollment?->service_id ?? 0) === $serviceId,
                    ) || (int) ($r['schedule']->enrollment?->service_id ?? 0) === $serviceId;
                }

                return (int) ($r['schedule']->enrollment?->service_id ?? 0) === $serviceId;
            });
        }

        return $rows;
    }

    /**
     * Services linked to this therapist's enrollments (for session list filter).
     *
     * @return SupportCollection<int, Service>
     */
    public function servicesForSessionFilter(int $therapistId): SupportCollection
    {
        $serviceIds = Enrollment::query()
            ->where('therapist_id', $therapistId)
            ->whereNotNull('service_id')
            ->distinct()
            ->pluck('service_id');

        if ($serviceIds->isEmpty()) {
            return collect();
        }

        return Service::query()
            ->whereIn('id', $serviceIds)
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    /**
     * Paginated therapist session list: filter + slice first, then attach occurrence timing for one page.
     */
    public function paginateTherapistSessionsFiltered(
        int $therapistId,
        ?string $startDate,
        ?string $endDate,
        ?string $statusFilter,
        ?int $childId,
        ?int $serviceId,
        int $perPage,
        int $page,
        string $path,
    ): LengthAwarePaginator {
        $rows = $this->upcomingSessionsFiltered($therapistId, $startDate, $endDate, $statusFilter, $childId, $serviceId);
        $page = max(1, $page);
        $pageRows = $rows->forPage($page, $perPage)->values();

        $enriched = $this->occurrenceDetailService->enrichTherapistSessionListRows($pageRows);

        $enriched = $enriched->map(function (array $row): array {
            if (empty($row['group_members'])) {
                return $row;
            }

            $row['group_members'] = collect($row['group_members'])->map(function (array $member) use ($row): array {
                $sch        = $member['schedule'];
                $sessionDay = $row['effective_date']->copy()->startOfDay();
                $occStatus  = (string) ($member['status'] ?? $sch->status);
                $rawStatus = $this->occurrenceState->rawEffectiveStatus($sch, $sessionDay);
                $member['can_complete_session_now'] = $this->occurrenceState->canCompleteStatus($rawStatus)
                    && SessionTimeSlotParser::isSessionDayToday($sessionDay);
                $member['session_action_window_passed'] = $rawStatus === 'scheduled'
                    && SessionTimeSlotParser::isSessionDayPast($sessionDay);

                return $member;
            })->all();

            $row['can_complete_session_now'] = collect($row['group_members'])->contains(
                fn(array $m): bool => (bool) ($m['can_complete_session_now'] ?? false),
            );

            return $row;
        });

        return new LengthAwarePaginator(
            $enriched->all(),
            $rows->count(),
            $perPage,
            $page,
            ['path' => $path],
        );
    }

    /**
     * Children the therapist may see on the session filter (assigned via enrollment, schedule, or assessment).
     *
     * @return SupportCollection<int, User>
     */
    public function childrenForSessionFilter(int $therapistId): SupportCollection
    {
        $ids = $this->getAssignedChildIds($therapistId);
        if ($ids->isEmpty()) {
            return collect();
        }

        return User::query()
            ->children()
            ->whereIn('id', $ids)
            ->orderBy('full_name')
            ->get(['id', 'full_name', 'gr_number']);
    }

    /**
     * @return SupportCollection<int, array<string, mixed>>
     */
    public function assignedChildrenRows(int $therapistId): SupportCollection
    {
        $ids = $this->getAssignedChildIds($therapistId);
        if ($ids->isEmpty()) {
            return collect();
        }

        $children = User::query()
            ->children()
            ->with([
                'disabilities',
                'enrollments' => fn($q) => $q->where('therapist_id', $therapistId)->with(['service', 'branch']),
            ])
            ->whereIn('id', $ids)
            ->orderBy('full_name')
            ->get();

        $childIds = $children->pluck('id')->map(fn($id) => (int) $id)->all();
        $lastAssessmentByChild = $this->latestPublishedAssessmentsByChild($therapistId, $childIds);
        $sessionSummaries = $this->sessionSummariesByChild($therapistId, $childIds);

        return $children->map(
            fn(User $child) => $this->mapAssignedChildRow($child, $lastAssessmentByChild, $sessionSummaries),
        );
    }

    /**
     * @param  array<int, Assessment>  $lastAssessmentByChild
     * @param  array<int, array{last_session_date: ?string, next_session: ?EnrollmentSchedule}>  $sessionSummaries
     * @return array<string, mixed>
     */
    private function mapAssignedChildRow(User $child, array $lastAssessmentByChild, array $sessionSummaries): array
    {
        $childId = (int) $child->id;
        $primaryEnrollment = $child->enrollments->first();
        $summary = $sessionSummaries[$childId] ?? ['last_session_date' => null, 'next_session' => null];

        return [
            'child'             => $child,
            'last_assessment'   => $lastAssessmentByChild[$childId] ?? null,
            'last_session_date' => $summary['last_session_date'],
            'next_session'      => $summary['next_session'],
            'enrollment_status' => $primaryEnrollment?->status ?? '—',
            'services_label'    => $primaryEnrollment?->service?->name ?? '—',
            'branch_name'       => $primaryEnrollment?->branch?->name ?? '—',
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginateAssignedChildren(int $therapistId, int $perPage, int $page, string $path, array $filters = []): LengthAwarePaginator
    {
        $ids = $this->getAssignedChildIds($therapistId);
        if ($ids->isEmpty()) {
            return new LengthAwarePaginator([], 0, $perPage, max(1, $page), ['path' => $path]);
        }

        $query = User::query()
            ->children()
            ->with([
                'disabilities',
                'enrollments' => fn($q) => $q->where('therapist_id', $therapistId)->with(['service', 'branch']),
            ])
            ->whereIn('id', $ids)
            ->when(! empty($filters['search']), function ($q) use ($filters): void {
                $like = frc_like_pattern(trim((string) $filters['search']));
                $q->where(function ($inner) use ($like): void {
                    $inner->where('full_name', 'like', $like)
                        ->orWhere('gr_number', 'like', $like);
                });
            })
            ->when(! empty($filters['gender']), fn($q) => $q->where('gender', $filters['gender']))
            ->when(! empty($filters['disability_id']), fn($q) => $q->whereHas(
                'disabilities',
                fn($d) => $d->where('disabilities.id', (int) $filters['disability_id']),
            ))
            ->when(! empty($filters['enrollment_status']), function ($q) use ($filters, $therapistId): void {
                if ($filters['enrollment_status'] === 'none') {
                    $q->whereDoesntHave('enrollments', fn($e) => $e->where('therapist_id', $therapistId));
                } else {
                    $q->whereHas('enrollments', fn($e) => $e
                        ->where('therapist_id', $therapistId)
                        ->where('status', $filters['enrollment_status']));
                }
            })
            ->orderBy('full_name');

        if (! empty($filters['next_session'])) {
            $children = $query->get();
            $allChildIds = $children->pluck('id')->map(fn($id) => (int) $id)->all();
            if ($allChildIds === []) {
                return new LengthAwarePaginator([], 0, $perPage, max(1, $page), ['path' => $path]);
            }

            $sessionSummaries = $this->sessionSummariesByChild($therapistId, $allChildIds);
            $wantUpcoming = $filters['next_session'] === 'has_upcoming';
            $filteredChildren = $children->filter(function (User $child) use ($sessionSummaries, $wantUpcoming): bool {
                $hasNext = ($sessionSummaries[(int) $child->id]['next_session'] ?? null) !== null;

                return $wantUpcoming ? $hasNext : ! $hasNext;
            })->values();

            $total = $filteredChildren->count();
            $pageItems = $filteredChildren->forPage($page, $perPage)->values();
            $pageChildIds = $pageItems->pluck('id')->map(fn($id) => (int) $id)->all();
            $lastAssessmentByChild = $this->latestPublishedAssessmentsByChild($therapistId, $pageChildIds);

            $rows = $pageItems->map(
                fn(User $child) => $this->mapAssignedChildRow($child, $lastAssessmentByChild, $sessionSummaries),
            );

            return new LengthAwarePaginator($rows, $total, $perPage, max(1, $page), ['path' => $path]);
        }

        $paginator = $query->paginate($perPage, ['*'], 'page', $page);

        $childIds = $paginator->getCollection()->pluck('id')->map(fn($id) => (int) $id)->all();
        if ($childIds === []) {
            return $paginator;
        }

        $lastAssessmentByChild = $this->latestPublishedAssessmentsByChild($therapistId, $childIds);
        $sessionSummaries = $this->sessionSummariesByChild($therapistId, $childIds);

        $rows = $paginator->getCollection()->map(
            fn(User $child) => $this->mapAssignedChildRow($child, $lastAssessmentByChild, $sessionSummaries),
        );

        $paginator->setCollection($rows);

        return $paginator;
    }

    /**
     * @param  list<int>  $childIds
     * @return array<int, Assessment>
     */
    private function latestPublishedAssessmentsByChild(int $therapistId, array $childIds): array
    {
        if ($childIds === []) {
            return [];
        }

        $assessments = Assessment::query()
            ->where('therapist_id', $therapistId)
            ->whereIn('status', ['publish', 'completed'])
            ->whereHas('children', fn($q) => $q->whereIn('users.id', $childIds))
            ->with(['children' => fn($q) => $q->whereIn('users.id', $childIds)->select('users.id')])
            ->orderByDesc('date')
            ->get();

        $map = [];
        foreach ($assessments as $assessment) {
            foreach ($assessment->children as $child) {
                $cid = (int) $child->id;
                if (! isset($map[$cid])) {
                    $map[$cid] = $assessment;
                }
            }
        }

        return $map;
    }

    /**
     * Last completed and next upcoming session per child (occurrence-aware, bounded window).
     *
     * @param  list<int>  $childIds
     * @return array<int, array{last_session_date: ?string, next_session: ?EnrollmentSchedule}>
     */
    private function sessionSummariesByChild(int $therapistId, array $childIds): array
    {
        if ($childIds === []) {
            return [];
        }

        $today = now()->startOfDay();
        $from = $today->copy()->subWeeks(self::ASSIGNED_CHILDREN_SESSION_PAST_WEEKS);
        $to = $today->copy()->addWeeks(self::ASSIGNED_CHILDREN_SESSION_FUTURE_WEEKS)->endOfDay();

        $expanded = $this->collectExpandedSessionsInRangeForChildren($therapistId, $from, $to, $childIds);

        $lastByChild = [];
        $nextByChild = [];

        foreach ($expanded as $row) {
            $childId = (int) ($row['schedule']->enrollment?->child_id ?? 0);
            if ($childId === 0) {
                continue;
            }

            /** @var Carbon $occ */
            $occ = $row['effective_date'];
            $status = (string) ($row['status'] ?? '');

            if ($status === 'completed' && $occ->lte($today)) {
                if (! isset($lastByChild[$childId]) || $occ->gt($lastByChild[$childId]['date'])) {
                    $lastByChild[$childId] = ['date' => $occ->copy(), 'schedule' => $row['schedule']];
                }
            }

            if ($status === 'scheduled' && $occ->gte($today)) {
                if (! isset($nextByChild[$childId]) || $occ->lt($nextByChild[$childId]['date'])) {
                    $nextByChild[$childId] = ['date' => $occ->copy(), 'schedule' => $row['schedule']];
                }
            }
        }

        $out = [];
        foreach ($childIds as $childId) {
            $lastDate = isset($lastByChild[$childId])
                ? $lastByChild[$childId]['date']->toDateString()
                : null;

            $nextSession = null;
            if (isset($nextByChild[$childId])) {
                $nextSession = clone $nextByChild[$childId]['schedule'];
                $nextSession->setAttribute('session_date', $nextByChild[$childId]['date']);
            }

            $out[$childId] = [
                'last_session_date' => $lastDate,
                'next_session'      => $nextSession,
            ];
        }

        return $out;
    }

    /**
     * @param  list<int>  $childIds
     * @return SupportCollection<int, array<string, mixed>>
     */
    private function collectExpandedSessionsInRangeForChildren(
        int $therapistId,
        Carbon $from,
        Carbon $to,
        array $childIds,
    ): SupportCollection {
        if ($childIds === []) {
            return collect();
        }

        $slots = $this->sessionsBaseQuery($therapistId)
            ->with(['enrollment.child', 'enrollment.service', 'branch'])
            ->whereHas('enrollment', fn($q) => $q->whereIn('child_id', $childIds))
            ->get();

        if ($slots->isEmpty()) {
            return collect();
        }

        $slotsById = $slots->keyBy('id');
        $enrollmentIds = $slots->pluck('enrollment_id')->unique()->filter()->values();

        $fromDay = $from->copy()->startOfDay();
        $toDay = $to->copy()->endOfDay();

        $out = collect();

        foreach ($enrollmentIds as $enrollmentId) {
            $rows = $this->childScheduleService->getExpandedOccurrencesForEnrollmentId((int) $enrollmentId);

            foreach ($rows as $row) {
                $scheduleId = (int) ($row['schedule_id'] ?? 0);
                if (! isset($slotsById[$scheduleId])) {
                    continue;
                }

                /** @var Carbon $sessionDate */
                $sessionDate = $row['session_date'];
                if ($sessionDate->lt($fromDay) || $sessionDate->gt($toDay)) {
                    continue;
                }

                $slot = $slotsById[$scheduleId];
                $expanded = $this->expandSessionRow($slot, $sessionDate, $row);
                $expanded['makeup_for_owned_by_therapist'] = ! empty($row['makeup_for_schedule_id'])
                    && isset($slotsById[(int) $row['makeup_for_schedule_id']]);
                $expanded['makeup_owned_by_therapist'] = ! empty($row['makeup_schedule_id'])
                    && isset($slotsById[(int) $row['makeup_schedule_id']]);
                $out->push($expanded);
            }
        }

        return $this->occurrenceState->attachEffectiveStatuses(
            $this->sortSessionRowsChronologically($out),
        );
    }

    /**
     * @return array{data: list<array<string, mixed>>, meta: array<string, int|bool>}
     */
    public function assignedChildrenApiResponse(int $therapistId, int $perPage, int $page): array
    {
        $paginator = $this->paginateAssignedChildren($therapistId, $perPage, $page, '');

        return [
            'data' => $paginator->getCollection()
                ->map(fn(array $row): array => $this->serializeAssignedChildRowForApi($row))
                ->values()
                ->all(),
            'meta' => $this->apiPaginationMeta($paginator),
        ];
    }

    /**
     * @return array{data: list<array<string, mixed>>, meta: array<string, int|bool>, default_range: ?array<string, string>}
     */
    public function therapistScheduleApiResponse(
        int $therapistId,
        ?string $startDate,
        ?string $endDate,
        ?string $statusFilter,
        ?int $childId,
        ?int $serviceId,
        int $perPage,
        int $page,
        string $path,
    ): array {
        $paginator = $this->paginateTherapistSessionsFiltered(
            $therapistId,
            $startDate,
            $endDate,
            $statusFilter,
            $childId,
            $serviceId,
            $perPage,
            $page,
            $path,
        );

        $hasDateFilter = $startDate !== null || $endDate !== null;

        return [
            'data' => collect($paginator->items())
                ->map(fn(array $row): array => $this->serializeTherapistSessionRowForApi($row))
                ->values()
                ->all(),
            'meta' => $this->apiPaginationMeta($paginator),
            'default_range' => $hasDateFilter ? null : [
                'from' => now()->subWeeks(self::SESSIONS_DEFAULT_PAST_WEEKS)->toDateString(),
                'to'   => now()->addWeeks(self::SESSIONS_DEFAULT_FUTURE_WEEKS)->toDateString(),
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    public function serializeAssignedChildRowForApi(array $row): array
    {
        $child = $row['child'];
        $next = $row['next_session'];
        $nextDate = $next?->session_date;

        return [
            'id'                    => $child->id,
            'full_name'             => $child->full_name,
            'age'                   => $child->age,
            'gender'                => $child->gender,
            'present_complaints'    => $child->disabilities->map(fn($d) => [
                'id'   => $d->id,
                'name' => $d->name,
            ])->values()->all(),
            'branch_name'           => $row['branch_name'],
            'last_assessment_date'  => $row['last_assessment']?->date?->format('Y-m-d'),
            'last_session_date'     => $row['last_session_date'],
            'next_session'          => $next ? [
                'enrollment_schedule_id' => $next->id,
                'session_date'           => $nextDate instanceof Carbon
                    ? $nextDate->format('Y-m-d')
                    : (is_string($nextDate) ? $nextDate : null),
                'day'                    => $next->day,
                'time_slot'              => $next->time_slot,
            ] : null,
            'enrollment_status'     => $row['enrollment_status'],
            'services_label'        => $row['services_label'],
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    public function serializeTherapistSessionRowForApi(array $row): array
    {
        $sch = $row['schedule'];
        $occ = $row['effective_date'];

        return [
            'enrollment_schedule_id'      => $sch->id,
            'enrollment_id'               => $sch->enrollment_id,
            'session_date'                => $occ->toDateString(),
            'status'                      => (string) ($row['status'] ?? $sch->status),
            'time_slot'                   => (string) ($row['time_slot'] ?? $sch->time_slot),
            'child_id'                    => $sch->enrollment?->child_id,
            'child_name'                  => $row['child_name'] ?? ($sch->enrollment?->child?->full_name ?? '—'),
            'service_name'                => $row['service_name'] ?? ($sch->enrollment?->service?->name ?? '—'),
            'branch_name'                 => $row['branch_name'] ?? ($sch->branch?->name ?? $sch->enrollment?->branch?->name ?? '—'),
            'can_complete_session_now'       => (bool) ($row['can_complete_session_now'] ?? false),
            'session_action_window_passed' => (bool) ($row['session_action_window_passed'] ?? false),
            'occurrence_starts_at'        => isset($row['occurrence_starts_at'])
                ? $row['occurrence_starts_at']->toIso8601String()
                : null,
            'occurrence_ends_at'          => isset($row['occurrence_ends_at'])
                ? $row['occurrence_ends_at']->toIso8601String()
                : null,
        ];
    }

    /**
     * Sort therapist session rows by occurrence start (date + parsed time slot).
     *
     * @param  SupportCollection<int, array<string, mixed>>  $rows
     * @return SupportCollection<int, array<string, mixed>>
     */
    private function sortSessionRowsChronologically(SupportCollection $rows): SupportCollection
    {
        return $rows->sort(function (array $a, array $b): int {
            $cmp = $this->sessionRowStartTimestamp($a) <=> $this->sessionRowStartTimestamp($b);
            if ($cmp !== 0) {
                return $cmp;
            }

            return ((int) ($a['schedule']->id ?? 0)) <=> ((int) ($b['schedule']->id ?? 0));
        })->values();
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function sessionRowStartTimestamp(array $row): int
    {
        $sessionDate = $row['effective_date'] ?? null;
        if (! $sessionDate instanceof Carbon) {
            return 0;
        }

        $slot = (string) ($row['time_slot'] ?? '');
        if ($slot === '') {
            return $sessionDate->timestamp;
        }

        return SessionTimeSlotParser::occurrenceStart($sessionDate->copy()->startOfDay(), $slot)->timestamp;
    }

    /**
     * @return array{current_page: int, last_page: int, per_page: int, total: int, has_more: bool}
     */
    private function apiPaginationMeta(LengthAwarePaginator $paginator): array
    {
        return [
            'current_page' => $paginator->currentPage(),
            'last_page'      => $paginator->lastPage(),
            'per_page'       => $paginator->perPage(),
            'total'          => $paginator->total(),
            'has_more'       => $paginator->hasMorePages(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function buildDashboardPage(User $therapist): array
    {
        $tid = (int) $therapist->id;
        $todayAssessments = $this->assessmentService->getTherapistTodayAssessments($tid);
        $todaySessions = $this->schedulesForCalendarDay($tid, now());
        $assessmentCounts = $this->assessmentService->getTherapistDashboardAssessmentCounts($tid);
        $previewLimit = self::DASHBOARD_PREVIEW_LIMIT;

        return [
            'stats' => $this->dashboardStats($tid, [
                'today_assessments_count' => $todayAssessments->count(),
                'today_sessions_count'    => $todaySessions->count(),
                'assessment_counts'       => $assessmentCounts,
            ]),
            'today_assessments_preview' => $todayAssessments->take($previewLimit),
            'today_assessments_total'   => $todayAssessments->count(),
            'today_sessions_preview'    => $todaySessions->take($previewLimit),
            'today_sessions_total'      => $todaySessions->count(),
        ];
    }
}
