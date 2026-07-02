<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AssessmentResource;
use App\Models\Assessment;
use App\Http\Requests\CompleteSessionDailyProgressRequest;
use App\Models\EnrollmentSchedule;
use App\Services\AssessmentService;
use App\Services\TherapistPortalService;
use App\Services\TherapistSessionService;
use App\Services\UserNotificationService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TherapistPortalApiController extends Controller
{
    public function __construct(
        private readonly TherapistPortalService $portal,
        private readonly AssessmentService $assessmentService,
        private readonly TherapistSessionService $sessionService,
        private readonly UserNotificationService $userNotifications,
    ) {}

    public function dashboard(Request $request): JsonResponse
    {
        $user = $request->user();
        $tid = (int) $user->id;

        return response()->json([
            'stats' => $this->portal->dashboardStats($tid),
            'notifications_preview' => $this->userNotifications->getLatestNotifications($user, 8)->map(fn ($n) => [
                'id'      => $n->id,
                'read_at' => $n->read_at?->toDateTimeString(),
                'is_read' => $n->is_read,
                'title'   => $n->title,
                'message' => $n->message,
                'data'    => ['title' => $n->title, 'message' => $n->message],
            ]),
        ]);
    }

    public function myAssessments(Request $request): AnonymousResourceCollection
    {
        $tid = (int) $request->user()->id;
        $perPage = min(50, max(1, (int) $request->query('per_page', 15)));

        return AssessmentResource::collection(
            $this->assessmentService->getTherapistAssessmentsPaginated(
                $tid,
                $this->assessmentFiltersFromRequest($request),
                $perPage,
            ),
        );
    }

    public function assessmentsToday(Request $request): AnonymousResourceCollection
    {
        $list = $this->assessmentService->getTherapistTodayAssessments((int) $request->user()->id);

        return AssessmentResource::collection($list->loadMissing(['branch', 'services', 'children']));
    }

    public function assessmentsUpcoming(Request $request): AnonymousResourceCollection
    {
        $filterKey = match ((string) $request->query('filter', 'all')) {
            'today' => 'today',
            'week' => 'week',
            'month' => 'month',
            default => 'all',
        };
        $list = $this->portal->upcomingAssessmentBucketsFiltered((int) $request->user()->id, $filterKey);

        return AssessmentResource::collection($list->loadMissing(['branch', 'services', 'children']));
    }

    public function assessmentsCompleted(Request $request): AnonymousResourceCollection
    {
        $tid = (int) $request->user()->id;
        $perPage = min(50, max(1, (int) $request->query('per_page', 15)));
        $filters = array_merge($this->assessmentFiltersFromRequest($request), ['status' => 'completed']);

        return AssessmentResource::collection(
            $this->assessmentService->getTherapistAssessmentsPaginated($tid, $filters, $perPage),
        );
    }

    public function myChildren(Request $request): JsonResponse
    {
        $perPage = min(100, max(1, (int) $request->query('per_page', 50)));
        $page = max(1, (int) $request->query('page', 1));

        return response()->json(
            $this->portal->assignedChildrenApiResponse((int) $request->user()->id, $perPage, $page),
        );
    }

    public function mySchedule(Request $request): JsonResponse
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

        $perPage = min(50, max(1, (int) $request->query('per_page', 15)));
        $page = max(1, (int) $request->query('page', 1));
        $statusFilter = $status !== 'all' ? (string) $status : null;

        return response()->json(
            $this->portal->therapistScheduleApiResponse(
                (int) $request->user()->id,
                $startDate,
                $endDate,
                $statusFilter,
                $filterChildId,
                $filterServiceId,
                $perPage,
                $page,
                $request->url(),
            ),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function assessmentFiltersFromRequest(Request $request): array
    {
        return array_filter([
            'status'     => $request->filled('status') ? (string) $request->query('status') : null,
            'start_date' => $request->filled('start_date') ? (string) $request->query('start_date') : null,
            'end_date'   => $request->filled('end_date') ? (string) $request->query('end_date') : null,
            'child_id'   => $request->filled('child_id') ? (int) $request->query('child_id') : null,
            'search'     => $request->filled('search') ? trim((string) $request->query('search')) : null,
        ], fn ($value) => $value !== null && $value !== '');
    }

    public function mySessions(Request $request): JsonResponse
    {
        return $this->mySchedule($request);
    }

    public function sessionComplete(CompleteSessionDailyProgressRequest $request, EnrollmentSchedule $schedule): JsonResponse
    {
        $iso = Carbon::parse($request->validated('session_date'))->toDateString();
        $this->sessionService->completeSession($request->user(), $schedule, $iso, $request->progressNoteData());

        return response()->json(['message' => 'Completed']);
    }

    public function sessionCancel(Request $request, EnrollmentSchedule $schedule): JsonResponse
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
                    $fail('Cancellation reason is required.');
                }
            }],
        ]);
        $iso = Carbon::parse($data['session_date'])->toDateString();
        $this->sessionService->cancelSession(
            $request->user(),
            $schedule,
            $iso,
            trim($data['cancellation_reason']),
        );

        return response()->json(['message' => 'Cancelled']);
    }

    public function sessionNoShow(Request $request, EnrollmentSchedule $schedule): JsonResponse
    {
        $data = $request->validate([
            'session_date'  => ['required', 'date'],
            'session_notes' => ['nullable', 'string'],
        ]);
        $iso = Carbon::parse($data['session_date'])->toDateString();
        $this->sessionService->markNoShow($request->user(), $schedule, $iso, $data['session_notes'] ?? null);

        return response()->json(['message' => 'No-show recorded']);
    }

    public function profile(Request $request): JsonResponse
    {
        $user = $request->user()->load(['therapistProfile.branch', 'therapistServices']);

        return response()->json([
            'full_name'      => $user->full_name,
            'email'          => $user->email,
            'phone_number'   => $user->phone_number,
            'whatsapp_number'=> $user->whatsapp_number,
            'branch'         => $user->therapistProfile?->branch?->name,
            'profile'        => $user->therapistProfile,
            'services'       => $user->therapistServices->pluck('name'),
        ]);
    }
}
