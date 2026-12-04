<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Enrollment;
use App\Models\EnrollmentSchedule;
use App\Models\User;
use App\Repositories\Interfaces\EnrollmentRepositoryInterface;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MakeupSessionService
{
    public function __construct(
        private readonly EnrollmentRepositoryInterface $enrollmentRepository,
        private readonly TherapistService $therapistService,
        private readonly SessionOccurrenceStateService $occurrenceState,
    ) {}

    /**
     * Therapists assigned to the enrollment's branch who provide the enrollment's service.
     *
     * @return Collection<int, User>
     */
    public function eligibleTherapistsForEnrollment(Enrollment $enrollment): Collection
    {
        return $this->therapistService->getByBranch(
            (int) $enrollment->branch_id,
            [(int) $enrollment->service_id],
            'all',
        );
    }

    public function existingMakeupFor(int $sourceScheduleId, string $sourceDateIso): ?EnrollmentSchedule
    {
        return EnrollmentSchedule::query()
            ->with(['therapist', 'branch'])
            ->where('is_makeup', true)
            ->where('makeup_for_schedule_id', $sourceScheduleId)
            ->whereDate('makeup_for_date', $sourceDateIso)
            ->where('status', '!=', 'cancelled')
            ->first();
    }

    /**
     * Schedule a one-off dated makeup session for a cancelled or no-show occurrence.
     * Does not alter enrollment fees, payments, or total_sessions.
     *
     * @param  array{therapist_id:int|string, session_date:string, time_slot:string, notes?:?string}  $data
     */
    public function scheduleMakeup(
        Enrollment $enrollment,
        EnrollmentSchedule $sourceSchedule,
        string $sourceDateIso,
        array $data,
        User $staff,
    ): EnrollmentSchedule {
        $therapistId = (int) $data['therapist_id'];
        $sessionDay  = Carbon::parse($data['session_date'])->startOfDay();
        $sessionIso  = $sessionDay->toDateString();
        $dayName     = $sessionDay->format('l');
        $timeSlot    = trim((string) $data['time_slot']);
        $sourceDay   = Carbon::parse($sourceDateIso)->startOfDay();
        $sourceIso   = $sourceDay->toDateString();

        return DB::transaction(function () use (
            $enrollment,
            $sourceSchedule,
            $sourceDay,
            $sourceIso,
            $therapistId,
            $sessionIso,
            $dayName,
            $timeSlot,
            $data,
        ): EnrollmentSchedule {
            $lockedEnrollment = Enrollment::query()
                ->whereKey($enrollment->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $sourceSchedule->enrollment_id !== (int) $lockedEnrollment->id) {
                throw ValidationException::withMessages([
                    'source_date' => ['This session does not belong to the selected enrollment.'],
                ]);
            }

            if (! in_array($lockedEnrollment->status, ['approved', 'active'], true)) {
                throw ValidationException::withMessages([
                    'enrollment' => ['Makeup sessions can only be scheduled for active or approved enrollments.'],
                ]);
            }

            $sourceStatus = $this->occurrenceState->rawEffectiveStatus($sourceSchedule, $sourceDay);
            if (! in_array($sourceStatus, ['cancelled', 'no_show'], true)) {
                throw ValidationException::withMessages([
                    'source_date' => ['Makeup sessions can only be scheduled for rescheduled or no-show sessions.'],
                ]);
            }

            $alreadyExists = EnrollmentSchedule::query()
                ->where('is_makeup', true)
                ->where('makeup_for_schedule_id', $sourceSchedule->id)
                ->whereDate('makeup_for_date', $sourceIso)
                ->where('status', '!=', 'cancelled')
                ->exists();

            if ($alreadyExists) {
                throw ValidationException::withMessages([
                    'source_date' => ['A makeup session is already scheduled for this missed session.'],
                ]);
            }

            $therapist = User::query()
                ->with(['therapistProfile', 'therapistServices'])
                ->whereKey($therapistId)
                ->lockForUpdate()
                ->first();

            User::query()->whereKey($lockedEnrollment->child_id)->lockForUpdate()->first();

            if (! $therapist || ! $therapist->isTherapist() || $therapist->status !== 'active') {
                throw ValidationException::withMessages([
                    'therapist_id' => ['Selected therapist is not active.'],
                ]);
            }

            if ((int) $therapist->therapistProfile?->branch_id !== (int) $lockedEnrollment->branch_id) {
                throw ValidationException::withMessages([
                    'therapist_id' => ['Selected therapist does not belong to this enrollment’s branch.'],
                ]);
            }

            $offersService = $therapist->therapistServices
                ->contains(fn ($svc): bool => (int) $svc->id === (int) $lockedEnrollment->service_id);

            if (! $offersService) {
                throw ValidationException::withMessages([
                    'therapist_id' => ['Selected therapist does not offer this enrollment’s service.'],
                ]);
            }

            $availableDays = array_map(
                fn (string $d): string => strtolower(trim($d)),
                $this->therapistService->getAvailableDays($therapist),
            );
            if (! in_array(strtolower($dayName), $availableDays, true)) {
                throw ValidationException::withMessages([
                    'session_date' => ["Selected therapist is not available on {$dayName}."],
                ]);
            }

            $availableSlots = collect($this->therapistService->getAvailableSlots($therapist))
                ->filter(fn (array $s): bool => ! ($s['disabled'] ?? false))
                ->map(fn (array $s): string => trim((string) ($s['slot'] ?? '')))
                ->filter()
                ->values()
                ->all();
            if (! in_array($timeSlot, $availableSlots, true)) {
                throw ValidationException::withMessages([
                    'time_slot' => ['Selected time slot is not in this therapist’s available schedule (or falls in break time).'],
                ]);
            }

            if ($this->enrollmentRepository->therapistSlotOccupiedOnDate($therapistId, $sessionIso, $timeSlot)) {
                throw ValidationException::withMessages([
                    'time_slot' => ["This therapist is already booked on {$sessionIso} ({$timeSlot}). Choose another slot."],
                ]);
            }

            if ($this->enrollmentRepository->childSlotOccupiedOnDate((int) $lockedEnrollment->child_id, $sessionIso, $timeSlot)) {
                throw ValidationException::withMessages([
                    'time_slot' => ["This child already has another session on {$sessionIso} ({$timeSlot}). Choose another slot."],
                ]);
            }

            return EnrollmentSchedule::query()->create([
                'enrollment_id'          => $lockedEnrollment->id,
                'therapist_id'           => $therapistId,
                'branch_id'              => $lockedEnrollment->branch_id,
                'day'                    => $dayName,
                'time_slot'              => $timeSlot,
                'session_date'           => $sessionIso,
                'status'                 => 'scheduled',
                'is_makeup'              => true,
                'makeup_for_schedule_id' => $sourceSchedule->id,
                'makeup_for_date'        => $sourceIso,
                'session_notes'          => filled($data['notes'] ?? null) ? trim((string) $data['notes']) : null,
            ]);
        });
    }
}
