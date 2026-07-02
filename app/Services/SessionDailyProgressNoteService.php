<?php

namespace App\Services;

use App\Models\EnrollmentSchedule;
use App\Models\SessionDailyProgressNote;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class SessionDailyProgressNoteService
{
    public function __construct(
        private readonly ChildScheduleService $childScheduleService,
    ) {}

    /**
     * Ordinal session number within the enrolment programme (1-based, by date then time slot).
     */
    public function resolveSessionNumber(EnrollmentSchedule $schedule, Carbon $sessionDate): int
    {
        $schedule->loadMissing('enrollment');
        $enrollmentId = (int) ($schedule->enrollment_id ?? 0);
        if ($enrollmentId === 0) {
            return 1;
        }

        $sorted = $this->childScheduleService
            ->getExpandedOccurrencesForEnrollmentId($enrollmentId)
            ->sort(function (array $a, array $b): int {
                $cmp = $this->occurrenceStartTimestamp($a) <=> $this->occurrenceStartTimestamp($b);
                if ($cmp !== 0) {
                    return $cmp;
                }

                return ((int) ($a['schedule_id'] ?? 0)) <=> ((int) ($b['schedule_id'] ?? 0));
            })
            ->values();

        foreach ($sorted as $index => $row) {
            if ((int) ($row['schedule_id'] ?? 0) === (int) $schedule->id
                && $row['session_date']->isSameDay($sessionDate)) {
                return $index + 1;
            }
        }

        return max(1, $sorted->count());
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function occurrenceStartTimestamp(array $row): int
    {
        $sessionDate = $row['session_date'] ?? null;
        if (! $sessionDate instanceof Carbon) {
            return 0;
        }

        $slot = (string) ($row['time_slot'] ?? '');
        if ($slot === '') {
            return $sessionDate->timestamp;
        }

        return SessionTimeSlotParser::occurrenceStart($sessionDate, $slot)->timestamp;
    }

    public function findForOccurrence(EnrollmentSchedule $schedule, Carbon $sessionDate): ?SessionDailyProgressNote
    {
        return SessionDailyProgressNote::query()
            ->where('enrollment_schedule_id', $schedule->id)
            ->whereDate('occurrence_date', $sessionDate->toDateString())
            ->first();
    }

    /**
     * @param  array{daily_progress:string, child_behaviours?:array<int,string>|null, support_level:string}  $data
     */
    public function saveForOccurrence(
        User $therapist,
        EnrollmentSchedule $schedule,
        Carbon $sessionDate,
        array $data,
    ): SessionDailyProgressNote {
        $behaviours = collect($data['child_behaviours'] ?? [])
            ->map(fn (mixed $v): string => (string) $v)
            ->filter(fn (string $v): bool => array_key_exists($v, SessionDailyProgressNote::BEHAVIOURS))
            ->unique()
            ->values()
            ->all();

        $sessionNumber = $this->resolveSessionNumber($schedule, $sessionDate);

        return SessionDailyProgressNote::query()->updateOrCreate(
            [
                'enrollment_schedule_id' => $schedule->id,
                'occurrence_date'        => $sessionDate->toDateString(),
            ],
            [
                'session_number'   => $sessionNumber,
                'daily_progress'   => trim($data['daily_progress']),
                'child_behaviours' => $behaviours !== [] ? $behaviours : null,
                'support_level'    => $data['support_level'],
                'completed_by'     => $therapist->id,
            ],
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public function buildDisplayPayload(
        EnrollmentSchedule $schedule,
        Carbon $sessionDate,
        ?string $childName = null,
    ): ?array {
        $note = $this->findForOccurrence($schedule, $sessionDate);
        if ($note === null) {
            return null;
        }

        $schedule->loadMissing('enrollment.child');
        $childName ??= $schedule->enrollment?->child?->full_name ?? '—';

        $behaviourLabels = collect($note->child_behaviours ?? [])
            ->map(fn (string $key): string => SessionDailyProgressNote::labelForBehaviour($key))
            ->values()
            ->all();

        return [
            'child_name'        => $childName,
            'session_date'      => $sessionDate->format('d M Y'),
            'session_number'    => $note->session_number,
            'daily_progress'    => $note->daily_progress,
            'child_behaviours'  => $note->child_behaviours ?? [],
            'behaviour_labels'  => $behaviourLabels,
            'support_level'     => $note->support_level,
            'support_level_label' => SessionDailyProgressNote::labelForSupportLevel($note->support_level),
            'completed_at'      => $note->updated_at?->toIso8601String(),
        ];
    }

    /**
     * @return Collection<int, string>
     */
    public static function allowedBehaviourKeys(): Collection
    {
        return collect(array_keys(SessionDailyProgressNote::BEHAVIOURS));
    }

    /**
     * @return Collection<int, string>
     */
    public static function allowedSupportLevels(): Collection
    {
        return collect(array_keys(SessionDailyProgressNote::SUPPORT_LEVELS));
    }
}
