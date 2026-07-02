<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\QuarterlyProgressReportRequest;
use App\Models\Enrollment;
use App\Models\EnrollmentSchedule;
use App\Models\EnrollmentScheduleOccurrence;
use App\Models\QuarterlyProgressReport;
use App\Models\Service;
use App\Models\User;
use App\Services\TherapistPortalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TherapistQuarterlyProgressReportController extends Controller
{
    private const ENROLLMENT_STATUSES = ['approved', 'active', 'completed'];

    public function __construct(private readonly TherapistPortalService $portal) {}

    public function index(Request $request): View
    {
        $therapist = $this->therapist($request);

        $reports = QuarterlyProgressReport::query()
            ->with(['child', 'service'])
            ->where('therapist_id', $therapist->id)
            ->orderByDesc('report_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('therapist.quarterly-progress-reports.index', compact('reports'));
    }

    public function create(Request $request): View
    {
        $therapist = $this->therapist($request);
        [$children, $serviceOptionsByChild] = $this->formOptions($therapist);
        $report = new QuarterlyProgressReport([
            'report_date' => now()->toDateString(),
        ]);

        return view('therapist.quarterly-progress-reports.create', compact(
            'report',
            'children',
            'serviceOptionsByChild',
            'therapist',
        ));
    }

    public function store(QuarterlyProgressReportRequest $request): RedirectResponse
    {
        $therapist = $this->therapist($request);
        $data = $request->validated();
        $totalSessions = $this->totalSessionsForSelection($therapist, (int) $data['child_id'], (int) $data['service_id']);

        $report = QuarterlyProgressReport::query()->create([
            'child_id'           => (int) $data['child_id'],
            'service_id'         => (int) $data['service_id'],
            'therapist_id'       => $therapist->id,
            'total_sessions'     => $totalSessions,
            'report_date'        => $data['report_date'],
            'progress_overview'  => trim((string) $data['progress_overview']),
            'key_areas'          => array_values((array) $data['key_areas']),
            'overall_rating'     => (string) $data['overall_rating'],
            'recommendations'    => trim((string) $data['recommendations']),
        ]);

        return redirect()
            ->route('therapist.quarterly-progress-reports.show', $report)
            ->with('success', 'Quarterly progress report saved successfully.');
    }

    public function show(Request $request, QuarterlyProgressReport $report): View
    {
        $this->authorizeReport($request, $report);
        $report->loadMissing(['child', 'service', 'therapist']);

        return view('therapist.quarterly-progress-reports.show', compact('report'));
    }

    public function edit(Request $request, QuarterlyProgressReport $report): View
    {
        $therapist = $this->therapist($request);
        $this->authorizeReport($request, $report);
        $report->loadMissing(['child', 'service', 'therapist']);
        [$children, $serviceOptionsByChild] = $this->formOptions($therapist, $report);

        return view('therapist.quarterly-progress-reports.edit', compact(
            'report',
            'children',
            'serviceOptionsByChild',
            'therapist',
        ));
    }

    public function update(QuarterlyProgressReportRequest $request, QuarterlyProgressReport $report): RedirectResponse
    {
        $therapist = $this->therapist($request);
        $this->authorizeReport($request, $report);
        $data = $request->validated();
        $totalSessions = $this->totalSessionsForSelection($therapist, (int) $data['child_id'], (int) $data['service_id'], $report);

        $report->update([
            'child_id'           => (int) $data['child_id'],
            'service_id'         => (int) $data['service_id'],
            'total_sessions'     => $totalSessions,
            'report_date'        => $data['report_date'],
            'progress_overview'  => trim((string) $data['progress_overview']),
            'key_areas'          => array_values((array) $data['key_areas']),
            'overall_rating'     => (string) $data['overall_rating'],
            'recommendations'    => trim((string) $data['recommendations']),
        ]);

        return redirect()
            ->route('therapist.quarterly-progress-reports.show', $report)
            ->with('success', 'Quarterly progress report updated successfully.');
    }

    public function destroy(Request $request, QuarterlyProgressReport $report): RedirectResponse
    {
        $this->authorizeReport($request, $report);
        $report->delete();

        return redirect()
            ->route('therapist.quarterly-progress-reports.index')
            ->with('success', 'Quarterly progress report deleted.');
    }

    private function therapist(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->isTherapist(), 403);

        return $user;
    }

    private function authorizeReport(Request $request, QuarterlyProgressReport $report): void
    {
        $therapist = $this->therapist($request);
        abort_unless((int) $report->therapist_id === (int) $therapist->id, 403);
    }

    /**
     * @return array{0: SupportCollection<int, User>, 1: array<int, array<int, array{id:int,name:string,total_sessions:int}>>}
     */
    private function formOptions(User $therapist, ?QuarterlyProgressReport $report = null): array
    {
        $childIds = $this->portal->getAssignedChildIds((int) $therapist->id);
        if ($report) {
            $childIds = $childIds->push((int) $report->child_id)->unique()->values();
        }

        $children = $childIds->isEmpty()
            ? collect()
            : User::query()
                ->children()
                ->whereIn('id', $childIds)
                ->orderBy('full_name')
                ->get(['id', 'full_name', 'gr_number']);

        $serviceOptionsByChild = $this->serviceOptionsByChild($therapist, $childIds);

        if ($report && ! isset($serviceOptionsByChild[(int) $report->child_id][(int) $report->service_id])) {
            $report->loadMissing('service');
            $serviceOptionsByChild[(int) $report->child_id][(int) $report->service_id] = [
                'id'             => (int) $report->service_id,
                'name'           => (string) ($report->service?->name ?? 'Selected service'),
                'total_sessions' => (int) $report->total_sessions,
            ];
        }

        return [$children, $serviceOptionsByChild];
    }

    /**
     * @param  SupportCollection<int, int>  $childIds
     * @return array<int, array<int, array{id:int,name:string,total_sessions:int}>>
     */
    private function serviceOptionsByChild(User $therapist, SupportCollection $childIds): array
    {
        if ($childIds->isEmpty()) {
            return [];
        }

        $rows = Enrollment::query()
            ->with('service:id,name')
            ->where('therapist_id', $therapist->id)
            ->whereIn('child_id', $childIds)
            ->whereIn('status', self::ENROLLMENT_STATUSES)
            ->get(['id', 'child_id', 'service_id', 'total_sessions']);

        $out = [];
        foreach ($rows->groupBy('child_id') as $childId => $childRows) {
            foreach ($childRows->groupBy('service_id') as $serviceId => $serviceRows) {
                $first = $serviceRows->first();
                $out[(int) $childId][(int) $serviceId] = [
                    'id'             => (int) $serviceId,
                    'name'           => (string) ($first?->service?->name ?? 'Service'),
                    'total_sessions' => $this->completedSessionCountForSelection($therapist, (int) $childId, (int) $serviceId),
                ];
            }
        }

        return $out;
    }

    private function totalSessionsForSelection(User $therapist, int $childId, int $serviceId, ?QuarterlyProgressReport $existing = null): int
    {
        $isAssigned = Enrollment::query()
            ->where('therapist_id', $therapist->id)
            ->where('child_id', $childId)
            ->where('service_id', $serviceId)
            ->whereIn('status', self::ENROLLMENT_STATUSES)
            ->exists();

        if ($isAssigned) {
            return $this->completedSessionCountForSelection($therapist, $childId, $serviceId);
        }

        if ($existing
            && (int) $existing->child_id === $childId
            && (int) $existing->service_id === $serviceId
        ) {
            return (int) $existing->total_sessions;
        }

        $serviceName = Service::query()->whereKey($serviceId)->value('name') ?: 'selected service';

        throw ValidationException::withMessages([
            'service_id' => ["This child is not assigned to you for {$serviceName}."],
        ]);
    }

    private function completedSessionCountForSelection(User $therapist, int $childId, int $serviceId): int
    {
        $fixedSessions = EnrollmentSchedule::query()
            ->where('therapist_id', $therapist->id)
            ->whereNotNull('session_date')
            ->where('status', 'completed')
            ->whereHas('enrollment', function ($query) use ($childId, $serviceId): void {
                $query->where('child_id', $childId)
                    ->where('service_id', $serviceId)
                    ->whereIn('status', self::ENROLLMENT_STATUSES);
            })
            ->count();

        $legacyTemplateCompletions = EnrollmentSchedule::query()
            ->where('therapist_id', $therapist->id)
            ->whereNull('session_date')
            ->where('status', 'completed')
            ->whereNotNull('completed_at')
            ->whereHas('enrollment', function ($query) use ($childId, $serviceId): void {
                $query->where('child_id', $childId)
                    ->where('service_id', $serviceId)
                    ->whereIn('status', self::ENROLLMENT_STATUSES);
            })
            ->whereDoesntHave('occurrences', function ($query): void {
                $query->where('status', 'completed')
                    ->whereRaw('DATE(enrollment_schedule_occurrences.occurrence_date) = DATE(enrollment_schedules.completed_at)');
            })
            ->count();

        $recurringOccurrences = EnrollmentScheduleOccurrence::query()
            ->where('status', 'completed')
            ->whereHas('schedule', function ($query) use ($therapist, $childId, $serviceId): void {
                $query->where('therapist_id', $therapist->id)
                    ->whereHas('enrollment', function ($enrollmentQuery) use ($childId, $serviceId): void {
                        $enrollmentQuery->where('child_id', $childId)
                            ->where('service_id', $serviceId)
                            ->whereIn('status', self::ENROLLMENT_STATUSES);
                    });
            })
            ->count();

        return (int) $fixedSessions + (int) $legacyTemplateCompletions + (int) $recurringOccurrences;
    }
}
