<?php

namespace App\Services;

use App\Models\EnrollmentSchedule;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TherapistSessionService
{
    public function __construct(
        private readonly TherapistPortalService $portal,
        private readonly NotificationService $notificationService,
        private readonly SessionOccurrenceStateService $occurrenceState,
        private readonly SessionDailyProgressNoteService $progressNotes,
    ) {}

    public function authorize(User $therapist, EnrollmentSchedule $schedule): void
    {
        abort_unless($therapist->isTherapist(), 403);
        abort_unless((int) $schedule->therapist_id === (int) $therapist->id, 403);
        $schedule->loadMissing('enrollment');
        abort_unless(
            $schedule->enrollment && in_array($schedule->enrollment->status, ['approved', 'active'], true),
            403,
        );
    }

    /**
     * Complete all scheduled group members for this occurrence (shared completion note).
     */
    /**
     * @param  array{daily_progress:string, child_behaviours?:array<int,string>|null, support_level:string}|null  $progressNoteData
     */
    public function completeGroupSessions(
        User $therapist,
        EnrollmentSchedule $anchor,
        string $sessionDateIso,
        ?array $progressNoteData = null,
    ): int {
        return DB::transaction(function () use ($therapist, $anchor, $sessionDateIso, $progressNoteData): int {
            $sessionDay = Carbon::parse($sessionDateIso)->startOfDay();
            $schedules  = $this->portal->groupSchedulesMatchingAnchorSlot($anchor);

            foreach ($schedules as $schedule) {
                $lockedSchedule = EnrollmentSchedule::query()
                    ->whereKey($schedule->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if (! $this->occurrenceState->canCompleteStatus(
                    $this->occurrenceState->rawEffectiveStatus($lockedSchedule, $sessionDay),
                )) {
                    throw ValidationException::withMessages([
                        'session_date' => ['Every child in this group must be “scheduled” to complete together.'],
                    ]);
                }
            }

            $count = 0;
            foreach ($schedules as $schedule) {
                $this->completeSession($therapist, $schedule, $sessionDateIso, $progressNoteData);
                $count++;
            }

            return $count;
        });
    }

    /**
     * Cancel every scheduled group member for this occurrence (shared reason).
     */
    public function cancelGroupSessions(User $therapist, EnrollmentSchedule $anchor, string $sessionDateIso, string $cancellationReason): int
    {
        return DB::transaction(function () use ($therapist, $anchor, $sessionDateIso, $cancellationReason): int {
            $sessionDay = Carbon::parse($sessionDateIso)->startOfDay();
            $schedules  = $this->portal->groupSchedulesMatchingAnchorSlot($anchor);

            foreach ($schedules as $schedule) {
                $lockedSchedule = EnrollmentSchedule::query()
                    ->whereKey($schedule->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $st = $this->occurrenceState->rawEffectiveStatus($lockedSchedule, $sessionDay);
                if (! $this->occurrenceState->canCompleteStatus($st)) {
                    throw ValidationException::withMessages([
                        'session_date' => ['One or more children in this group are not in a state that can be rescheduled together.'],
                    ]);
                }
            }

            $count = 0;
            foreach ($schedules as $schedule) {
                $this->cancelSession($therapist, $schedule, $sessionDateIso, $cancellationReason);
                $count++;
            }

            return $count;
        });
    }

    /**
     * @param  array{daily_progress:string, child_behaviours?:array<int,string>|null, support_level:string}|null  $progressNoteData
     */
    public function completeSession(
        User $therapist,
        EnrollmentSchedule $schedule,
        string $sessionDateIso,
        ?array $progressNoteData = null,
    ): EnrollmentSchedule {
        $this->authorize($therapist, $schedule);

        $sessionDay = Carbon::parse($sessionDateIso)->startOfDay();

        if (! $this->portal->therapistOwnsScheduleOccurrence((int) $therapist->id, $schedule, $sessionDay->toDateString())) {
            throw ValidationException::withMessages([
                'session_date' => ['This session date does not match this appointment.'],
            ]);
        }

        $completionNote = $progressNoteData !== null
            ? trim((string) ($progressNoteData['daily_progress'] ?? ''))
            : null;
        $completionNote = $completionNote !== '' ? $completionNote : null;

        DB::transaction(function () use ($schedule, $therapist, $sessionDay, $completionNote, $progressNoteData): void {
            $lockedSchedule = EnrollmentSchedule::query()
                ->whereKey($schedule->id)
                ->lockForUpdate()
                ->firstOrFail();

            $currentStatus = $this->occurrenceState->rawEffectiveStatus($lockedSchedule, $sessionDay);
            abort_unless(
                $this->occurrenceState->canCompleteStatus($currentStatus),
                403,
                'Only scheduled sessions can be completed.',
            );

            if ($this->occurrenceState->isRecurringTemplate($lockedSchedule)) {
                $this->occurrenceState->completeOccurrence($therapist, $lockedSchedule, $sessionDay, $completionNote);
                if ($progressNoteData !== null) {
                    $this->progressNotes->saveForOccurrence($therapist, $lockedSchedule, $sessionDay, $progressNoteData);
                }
            } else {
                $lockedSchedule->update([
                    'status'          => 'completed',
                    'completed_at'    => now(),
                    'completed_by'    => $therapist->id,
                    'completion_note' => $completionNote,
                ]);
                if ($progressNoteData !== null) {
                    $this->progressNotes->saveForOccurrence($therapist, $lockedSchedule, $sessionDay, $progressNoteData);
                }
            }
        });

        DB::afterCommit(function () use ($schedule): void {
            $fresh = $schedule->fresh(['enrollment.child', 'startedBy', 'completedBy', 'cancelledBy']);
            if ($fresh && $fresh->enrollment?->child) {
                $this->notificationService->notifySessionCompleted($fresh, $fresh->enrollment->child);
            }
        });

        return $schedule->fresh(['startedBy', 'completedBy', 'cancelledBy']);
    }

    public function cancelSession(
        User $therapist,
        EnrollmentSchedule $schedule,
        string $sessionDateIso,
        string $cancellationReason,
    ): EnrollmentSchedule {
        $this->authorize($therapist, $schedule);

        $sessionDay = Carbon::parse($sessionDateIso)->startOfDay();

        if (! $this->portal->therapistOwnsScheduleOccurrence((int) $therapist->id, $schedule, $sessionDay->toDateString())) {
            throw ValidationException::withMessages([
                'session_date' => ['This session date does not match this appointment.'],
            ]);
        }

        DB::transaction(function () use ($schedule, $therapist, $sessionDay, $cancellationReason): void {
            $lockedSchedule = EnrollmentSchedule::query()
                ->whereKey($schedule->id)
                ->lockForUpdate()
                ->firstOrFail();

            $currentStatus = $this->occurrenceState->rawEffectiveStatus($lockedSchedule, $sessionDay);
            abort_unless(
                $this->occurrenceState->canCompleteStatus($currentStatus),
                403,
                'Only scheduled sessions can be rescheduled.',
            );

            if ($this->occurrenceState->isRecurringTemplate($lockedSchedule)) {
                $this->occurrenceState->cancelOccurrence($therapist, $lockedSchedule, $sessionDay, $cancellationReason);
                $this->resetRecurringTemplateLifecycleFields($lockedSchedule);
            } else {
                if ($lockedSchedule->session_date !== null) {
                    abort_unless(
                        Carbon::parse($lockedSchedule->session_date)->startOfDay()->isSameDay($sessionDay),
                        403,
                        'This session date does not match this appointment.',
                    );
                }

                $lockedSchedule->update([
                    'status'              => 'cancelled',
                    'cancelled_at'        => now(),
                    'cancelled_by'        => $therapist->id,
                    'cancellation_reason' => $cancellationReason,
                ]);
            }
        });

        DB::afterCommit(function () use ($schedule): void {
            $fresh = $schedule->fresh(['enrollment.child', 'startedBy', 'completedBy', 'cancelledBy']);
            if ($fresh && $fresh->enrollment?->child) {
                $this->notificationService->notifySessionCancelled($fresh, $fresh->enrollment->child);
            }
        });

        return $schedule->fresh(['startedBy', 'completedBy', 'cancelledBy']);
    }

    /** Recurring weekly rows must stay "scheduled"; lifecycle lives on occurrence rows. */
    private function resetRecurringTemplateLifecycleFields(EnrollmentSchedule $schedule): void
    {
        if (! $this->occurrenceState->isRecurringTemplate($schedule)) {
            return;
        }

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

    public function markNoShow(
        User $therapist,
        EnrollmentSchedule $schedule,
        string $sessionDateIso,
        ?string $notes = null,
    ): EnrollmentSchedule {
        $this->authorize($therapist, $schedule);

        $sessionDay = Carbon::parse($sessionDateIso)->startOfDay();

        if (! $this->portal->therapistOwnsScheduleOccurrence((int) $therapist->id, $schedule, $sessionDay->toDateString())) {
            throw ValidationException::withMessages([
                'session_date' => ['This session date does not match this appointment.'],
            ]);
        }

        $currentStatus = $this->occurrenceState->rawEffectiveStatus($schedule, $sessionDay);
        abort_unless(
            $this->occurrenceState->canCompleteStatus($currentStatus),
            403,
            'Only scheduled sessions can be marked no-show.',
        );

        if ($this->occurrenceState->isRecurringTemplate($schedule)) {
            DB::transaction(function () use ($schedule, $sessionDay, $notes): void {
                $this->occurrenceState->markNoShowOccurrence($schedule, $sessionDay, $notes);
                $this->resetRecurringTemplateLifecycleFields($schedule);
            });
        } else {
            if ($schedule->session_date !== null) {
                abort_unless(
                    Carbon::parse($schedule->session_date)->startOfDay()->isSameDay($sessionDay),
                    403,
                );
            }

            DB::transaction(function () use ($schedule, $notes): void {
                $schedule->update([
                    'status'        => 'no_show',
                    'session_notes' => $notes ?? $schedule->session_notes,
                ]);
            });
        }

        return $schedule->fresh();
    }

    public function updateSessionNotes(User $therapist, EnrollmentSchedule $schedule, string $notes): EnrollmentSchedule
    {
        $this->authorize($therapist, $schedule);
        $schedule->update(['session_notes' => $notes]);

        return $schedule->fresh();
    }
}
