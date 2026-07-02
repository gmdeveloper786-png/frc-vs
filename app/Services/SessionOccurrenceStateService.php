<?php

namespace App\Services;

use App\Models\Enrollment;
use App\Models\EnrollmentSchedule;
use App\Models\EnrollmentScheduleOccurrence;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection as SupportCollection;

/**
 * Per-calendar-date session state for recurring weekly schedule templates.
 */
class SessionOccurrenceStateService
{
    public function isRecurringTemplate(EnrollmentSchedule $schedule): bool
    {
        $schedule->loadMissing('enrollment');

        return $schedule->session_date === null
            && $schedule->enrollment instanceof Enrollment
            && (bool) $schedule->enrollment->repeat_weekly;
    }

    public function effectiveStatus(EnrollmentSchedule $schedule, Carbon $occurrenceDate): string
    {
        return $this->normalizeDisplayStatus($this->rawEffectiveStatus($schedule, $occurrenceDate));
    }

    public function rawEffectiveStatus(EnrollmentSchedule $schedule, Carbon $occurrenceDate): string
    {
        if ($this->isRecurringTemplate($schedule)) {
            $occurrence = $this->findOccurrence($schedule, $occurrenceDate);

            return $this->resolveRecurringOccurrenceStatus($schedule, $occurrenceDate, $occurrence);
        }

        if ($schedule->session_date !== null) {
            $slotDay = Carbon::parse($schedule->session_date)->startOfDay();
            if (! $occurrenceDate->isSameDay($slotDay)) {
                return 'scheduled';
            }
        }

        return (string) $schedule->status;
    }

    public function normalizeDisplayStatus(string $status): string
    {
        return $status === 'in_progress' ? 'scheduled' : $status;
    }

    public function canCompleteStatus(string $status): bool
    {
        return in_array($status, ['scheduled', 'in_progress'], true);
    }

    public function findOccurrence(EnrollmentSchedule $schedule, Carbon $occurrenceDate): ?EnrollmentScheduleOccurrence
    {
        return EnrollmentScheduleOccurrence::query()
            ->where('enrollment_schedule_id', $schedule->id)
            ->whereDate('occurrence_date', $occurrenceDate->toDateString())
            ->first();
    }

    /**
     * @param  SupportCollection<int, array<string, mixed>>  $rows
     * @return SupportCollection<int, array<string, mixed>>
     */
    public function attachEffectiveStatuses(SupportCollection $rows): SupportCollection
    {
        if ($rows->isEmpty()) {
            return $rows;
        }

        $recurringScheduleIds = $rows
            ->filter(fn (array $row): bool => $this->isRecurringTemplate($row['schedule']))
            ->pluck('schedule.id')
            ->unique()
            ->values();

        $occurrencesBySchedule = $recurringScheduleIds->isEmpty()
            ? collect()
            : EnrollmentScheduleOccurrence::query()
                ->whereIn('enrollment_schedule_id', $recurringScheduleIds->all())
                ->get()
                ->groupBy('enrollment_schedule_id');

        return $rows->map(function (array $row) use ($occurrencesBySchedule): array {
            /** @var EnrollmentSchedule $schedule */
            $schedule = $row['schedule'];
            /** @var Carbon $effectiveDate */
            $effectiveDate = $row['effective_date'];

            if ($this->isRecurringTemplate($schedule)) {
                $occurrence = $occurrencesBySchedule
                    ->get($schedule->id, collect())
                    ->first(fn (EnrollmentScheduleOccurrence $o): bool => $o->occurrence_date->isSameDay($effectiveDate));

                $row['status'] = $this->normalizeDisplayStatus(
                    $this->resolveRecurringOccurrenceStatus($schedule, $effectiveDate, $occurrence),
                );
                $row['occurrence'] = $occurrence;
            } else {
                $row['status'] = $this->effectiveStatus($schedule, $effectiveDate);
                $row['occurrence'] = null;
            }

            return $row;
        });
    }

    public function completeOccurrence(
        User $therapist,
        EnrollmentSchedule $schedule,
        Carbon $occurrenceDate,
        ?string $completionNote = null,
    ): EnrollmentScheduleOccurrence {
        $occurrence = $this->findOccurrence($schedule, $occurrenceDate);

        if ($occurrence === null) {
            return EnrollmentScheduleOccurrence::query()->create([
                'enrollment_schedule_id' => $schedule->id,
                'occurrence_date'        => $occurrenceDate->toDateString(),
                'status'                 => 'completed',
                'completed_at'           => now(),
                'completed_by'           => $therapist->id,
                'completion_note'        => $completionNote,
            ]);
        }

        abort_unless(
            $this->canCompleteStatus((string) $occurrence->status),
            403,
            'Only scheduled sessions can be completed.',
        );

        $occurrence->update([
            'status'          => 'completed',
            'completed_at'    => now(),
            'completed_by'    => $therapist->id,
            'completion_note' => $completionNote,
        ]);

        return $occurrence->fresh();
    }

    /**
     * Move a mistaken template-level cancel onto the correct occurrence row (one-time repair).
     */
    public function repairLegacyTemplateOccurrence(EnrollmentSchedule $schedule, Carbon $occurrenceDate): void
    {
        if (! $this->isRecurringTemplate($schedule)) {
            return;
        }

        if ($this->findOccurrence($schedule, $occurrenceDate) !== null) {
            return;
        }

        if ($schedule->status !== 'cancelled' || $schedule->cancelled_at === null) {
            return;
        }

        if (! Carbon::parse($schedule->cancelled_at)->startOfDay()->isSameDay($occurrenceDate)) {
            return;
        }

        EnrollmentScheduleOccurrence::query()->updateOrCreate(
            [
                'enrollment_schedule_id' => $schedule->id,
                'occurrence_date'        => $occurrenceDate->toDateString(),
            ],
            [
                'status'              => 'cancelled',
                'cancelled_at'        => $schedule->cancelled_at,
                'cancelled_by'        => $schedule->cancelled_by,
                'cancellation_reason' => $schedule->cancellation_reason,
            ],
        );

        $schedule->update([
            'status'              => 'scheduled',
            'started_at'          => null,
            'started_by'          => null,
            'completed_at'        => null,
            'completed_by'        => null,
            'completion_note'     => null,
            'cancelled_at'        => null,
            'cancelled_by'        => null,
            'cancellation_reason' => null,
            'session_notes'       => null,
        ]);
    }

    public function cancelOccurrence(
        User $therapist,
        EnrollmentSchedule $schedule,
        Carbon $occurrenceDate,
        string $cancellationReason,
    ): EnrollmentScheduleOccurrence {
        return EnrollmentScheduleOccurrence::query()->updateOrCreate(
            [
                'enrollment_schedule_id' => $schedule->id,
                'occurrence_date'        => $occurrenceDate->toDateString(),
            ],
            [
                'status'              => 'cancelled',
                'cancelled_at'        => now(),
                'cancelled_by'        => $therapist->id,
                'cancellation_reason' => $cancellationReason,
            ],
        );
    }

    public function markNoShowOccurrence(
        EnrollmentSchedule $schedule,
        Carbon $occurrenceDate,
        ?string $notes = null,
    ): EnrollmentScheduleOccurrence {
        return EnrollmentScheduleOccurrence::query()->updateOrCreate(
            [
                'enrollment_schedule_id' => $schedule->id,
                'occurrence_date'        => $occurrenceDate->toDateString(),
            ],
            [
                'status'        => 'no_show',
                'session_notes' => $notes,
            ],
        );
    }

    /**
     * Status for one calendar date on a recurring template (occurrence row or legacy template fallback).
     */
    public function resolveRecurringOccurrenceStatus(
        EnrollmentSchedule $schedule,
        Carbon $occurrenceDate,
        ?EnrollmentScheduleOccurrence $occurrence = null,
    ): string {
        if ($occurrence !== null) {
            return (string) $occurrence->status;
        }

        if ($schedule->cancelled_at !== null
            && Carbon::parse($schedule->cancelled_at)->startOfDay()->isSameDay($occurrenceDate)) {
            return 'cancelled';
        }

        if ($schedule->status === 'in_progress'
            && $schedule->started_at !== null
            && Carbon::parse($schedule->started_at)->startOfDay()->isSameDay($occurrenceDate)) {
            return 'in_progress';
        }

        if ($schedule->status === 'completed'
            && $schedule->completed_at !== null
            && Carbon::parse($schedule->completed_at)->startOfDay()->isSameDay($occurrenceDate)) {
            return 'completed';
        }

        if ($schedule->status === 'no_show') {
            return 'no_show';
        }

        return 'scheduled';
    }

    /** Reset recurring templates that incorrectly stored series-wide status on the template row. */
    public function normalizeRecurringTemplateRows(): void
    {
        EnrollmentSchedule::query()
            ->whereNull('session_date')
            ->whereIn('status', ['in_progress', 'completed', 'cancelled', 'no_show'])
            ->whereHas('enrollment', fn ($q) => $q->where('repeat_weekly', true))
            ->update([
                'status'              => 'scheduled',
                'started_at'          => null,
                'started_by'          => null,
                'completed_at'        => null,
                'completed_by'        => null,
                'completion_note'     => null,
                'cancelled_at'        => null,
                'cancelled_by'        => null,
                'cancellation_reason' => null,
            ]);
    }
}
