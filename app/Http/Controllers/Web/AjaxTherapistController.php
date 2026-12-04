<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Resources\TherapistResource;
use App\Models\User;
use App\Repositories\Interfaces\EnrollmentRepositoryInterface;
use App\Services\TherapistService;
use App\Support\StaffBranchScope;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class AjaxTherapistController extends Controller
{
    public function __construct(
        private readonly TherapistService $therapistService,
        private readonly EnrollmentRepositoryInterface $enrollmentRepository,
    ) {}

    public function therapistsByBranch(Request $request, int $branch): JsonResponse
    {
        StaffBranchScope::enforceBranchCatalogAccess($request->user(), $branch);

        $serviceIds = array_values(array_filter(array_map(
            'intval',
            (array) $request->query('service_ids', [])
        )));

        $match = $request->query('service_match', 'any');
        $serviceMatch = $match === 'all' ? 'all' : 'any';

        $therapists = $this->therapistService->getByBranch($branch, $serviceIds, $serviceMatch);

        return response()->json(['data' => TherapistResource::collection($therapists)]);
    }

    public function availableDays(Request $request, int $therapist): JsonResponse
    {
        $user = $this->therapistService->findById($therapist);
        StaffBranchScope::enforceTherapistBranch($request->user(), $user);

        return response()->json(['data' => $this->therapistService->getAvailableDays($user)]);
    }

    public function availableSlots(Request $request, int $therapist): JsonResponse
    {
        $user = $this->therapistService->findById($therapist);
        StaffBranchScope::enforceTherapistBranch($request->user(), $user);

        return response()->json(['data' => $this->therapistService->getAvailableSlots($user)]);
    }

    public function occupiedSlots(Request $request, int $therapist): JsonResponse
    {
        $user = $this->therapistService->findById($therapist);
        StaffBranchScope::enforceTherapistBranch($request->user(), $user);

        $raw  = $request->query('exclude_enrollment');
        $exId = ($raw !== null && $raw !== '') ? (int) $raw : null;
        $exId = $exId > 0 ? $exId : null;

        $therapistPairs = $this->enrollmentRepository->occupiedSlotPairsForTherapist($therapist, $exId);
        $merged         = Collection::make($therapistPairs);

        $childRaw = $request->query('child_id');
        $childId  = ($childRaw !== null && $childRaw !== '') ? (int) $childRaw : 0;
        if ($childId > 0) {
            $childUser = User::query()->children()->find($childId);
            abort_if(! $childUser, 404);
            StaffBranchScope::enforceChildBranch($request->user(), $childUser);

            $merged = $merged->concat(
                $this->enrollmentRepository->occupiedSlotPairsForChild($childId, $exId)
            );
        }

        $unique = $merged
            ->unique(fn (array $row): string => strtolower(trim((string) ($row['day'] ?? ''))) . '|' . trim((string) ($row['time_slot'] ?? '')))
            ->values()
            ->all();

        return response()->json(['data' => $unique]);
    }

    public function makeupSlotsForDate(Request $request, int $therapist): JsonResponse
    {
        $user = $this->therapistService->findById($therapist);
        StaffBranchScope::enforceTherapistBranch($request->user(), $user);

        $childId = (int) $request->query('child_id', 0);
        if ($childId > 0) {
            $childUser = User::query()->children()->find($childId);
            abort_if(! $childUser, 404);
            StaffBranchScope::enforceChildBranch($request->user(), $childUser);
        }

        $dateRaw = trim((string) $request->query('session_date', ''));
        $occupiedOnDate = [];
        $dayName = null;
        if ($dateRaw !== '') {
            try {
                $parsed = \Carbon\Carbon::parse($dateRaw)->startOfDay();
                $dayName = $parsed->format('l');
                $occupiedOnDate = $this->enrollmentRepository->occupiedTimeSlotsForDate(
                    $therapist,
                    $childId,
                    $parsed->toDateString(),
                );
            } catch (\Throwable) {
                $occupiedOnDate = [];
            }
        }

        return response()->json([
            'data' => [
                'available_days'   => $this->therapistService->getAvailableDays($user),
                'available_slots'  => $this->therapistService->getAvailableSlots($user),
                'day_name'         => $dayName,
                'occupied_slots'   => $occupiedOnDate,
            ],
        ]);
    }
}
