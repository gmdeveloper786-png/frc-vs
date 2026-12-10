<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\RejectEnrollmentRequest;
use App\Http\Requests\StoreEnrollmentRequest;
use App\Http\Requests\StoreMakeupSessionRequest;
use App\Http\Requests\UpdateEnrollmentRequest;
use App\Models\Enrollment;
use App\Models\Role;
use App\Services\MakeupSessionService;
use App\Services\SettingService;
use App\Support\CitySessionPricing;
use App\Support\StaffBranchScope;
use App\Models\EnrollmentSchedule;
use App\Models\Service;
use App\Repositories\Interfaces\UserRepositoryInterface;
use App\Services\ChildScheduleService;
use App\Services\EnrollmentService;
use App\Services\SessionOccurrenceDetailService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EnrollmentController extends Controller
{
    public function __construct(
        private readonly EnrollmentService $service,
        private readonly UserRepositoryInterface $userRepository,
        private readonly ChildScheduleService $scheduleService,
        private readonly SessionOccurrenceDetailService $occurrenceDetailService,
        private readonly MakeupSessionService $makeupService,
    ) {}

    public function index(Request $request): View
    {
        $filters = $this->validatedFilters($request);

        $enrollments = $this->service->getAll($filters);
        $branches    = StaffBranchScope::publishedBranchesFor($request->user());
        $services    = Service::published()->orderBy('name')->get();

        return view('enrollments.index', compact('enrollments', 'branches', 'services'));
    }

    public function export(Request $request, string $format): StreamedResponse|Response
    {
        $rows = $this->service->getExportRows($this->validatedFilters($request));
        $dateSuffix = now()->format('Y-m-d');

        if ($format === 'csv') {
            return response()->streamDownload(function () use ($rows): void {
                $out = fopen('php://output', 'w');
                fwrite($out, "\xEF\xBB\xBF");
                fputcsv($out, ['sep=,']);
                fputcsv($out, ['Enrollments Full Directory Export', '', 'Generated', now()->format('d M Y, h:i A'), 'Total', count($rows)]);
                fputcsv($out, [
                    '#',
                    'Enrollment ID',
                    'Start Date',
                    'Child Name',
                    'GR Number',
                    'Child NIC',
                    'Child Phone',
                    'Branch',
                    'Therapist',
                    'Service',
                    'Group ID',
                    'Duration',
                    'Repeat Weekly',
                    'Schedules',
                    'Total Sessions',
                    'Price / Session',
                    'Subtotal',
                    'Discount %',
                    'Discount Amount',
                    'Discount Reason',
                    'Final Total',
                    'Paid Amount',
                    'Remaining Amount',
                    'Payment Status',
                    'Zakat Eligibility',
                    'Status',
                    'Approved By',
                    'Approved At',
                    'Rejected By',
                    'Rejected At',
                    'Rejection Reason',
                    'Created By',
                    'Created At',
                    'Updated By',
                    'Updated At',
                ]);

                foreach ($rows as $r) {
                    fputcsv($out, [
                        $r['seq'],
                        $r['id'],
                        $r['start_date'],
                        $r['child_name'],
                        $r['gr_number'],
                        $r['child_cnic'],
                        $r['child_phone'],
                        $r['branch'],
                        $r['therapist'],
                        $r['service'],
                        $r['group_id'],
                        $r['duration'],
                        $r['repeat_weekly'],
                        $r['schedules'],
                        $r['total_sessions'],
                        $r['price_per_session'],
                        $r['subtotal'],
                        $r['discount_percentage'],
                        $r['discount_amount'],
                        $r['discount_reason'],
                        $r['final_total'],
                        $r['paid_amount'],
                        $r['remaining_amount'],
                        $r['payment_status'],
                        $r['zakat_eligibility'],
                        $r['status'],
                        $r['approved_by'],
                        $r['approved_at'],
                        $r['rejected_by'],
                        $r['rejected_at'],
                        $r['rejection_reason'],
                        $r['created_by'],
                        $r['created_at'],
                        $r['updated_by'],
                        $r['updated_at'],
                    ]);
                }
                fclose($out);
            }, "enrollments-export-{$dateSuffix}.csv", [
                'Content-Type' => 'text/csv; charset=UTF-8',
            ]);
        }

        $pdf = Pdf::loadView('enrollments.export-pdf', compact('rows'))
            ->setPaper('a4', 'landscape')
            ->setOption('isRemoteEnabled', false);

        return $pdf->stream("enrollments-export-{$dateSuffix}.pdf");
    }

    public function print(Request $request): View
    {
        $rows = $this->service->getExportRows($this->validatedFilters($request));

        return view('enrollments.print', compact('rows'));
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedFilters(Request $request): array
    {
        $filters = $request->validate([
            'status'         => ['nullable', 'string', 'max:50'],
            'branch_id'      => ['nullable', 'integer', 'min:1'],
            'service_id'     => ['nullable', 'integer', 'min:1'],
            'child_id'       => ['nullable', 'integer', 'min:1'],
            'payment_status' => ['nullable', 'string', 'max:30'],
            'search'         => ['nullable', 'string', 'max:120'],
            'date_from'      => ['nullable', 'date'],
            'date_to'        => ['nullable', 'date'],
        ]);
        if ($lockedBranch = StaffBranchScope::lockedBranchId($request->user())) {
            $filters['branch_id'] = $lockedBranch;
        }

        return $filters;
    }

    public function pendingHighDiscount(Request $request): View
    {
        $branchId    = StaffBranchScope::lockedBranchId($request->user());
        $enrollments = $this->service->getPendingHighDiscount(15, $branchId);

        return view('enrollments.high-discount', compact('enrollments'));
    }

    public function create(Request $request): View
    {
        $branches = StaffBranchScope::publishedBranchesFor($request->user());
        $services = Service::published()->orderBy('name')->get();
        $childIds = array_map('intval', (array) old('child_ids', []));
        if ($childIds === [] && request()->filled('child_id')) {
            $childIds = [(int) request()->query('child_id')];
        }
        $initialChildren = $this->userRepository->getApprovedChildrenByIds(
            array_filter($childIds),
            $request->user(),
        );

        $enrollmentPricing = $this->enrollmentPricingContext($branches);

        return view('enrollments.create', compact('branches', 'services', 'initialChildren', 'enrollmentPricing'));
    }

    public function store(StoreEnrollmentRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $childIds = $validated['child_ids'];

        $created = DB::transaction(function () use ($request, $validated, $childIds): array {
            $created = $this->service->createEnrollments(
                $this->primaryEnrollmentPayload($validated),
                $request->user()->id,
                $request->file('discount_file'),
            );

            foreach ($validated['extra_enrollments'] ?? [] as $extraKey => $extra) {
                $created = array_merge(
                    $created,
                    $this->service->createEnrollments(
                        array_merge($extra, ['child_ids' => $childIds]),
                        $request->user()->id,
                        $request->file("extra_enrollments.{$extraKey}.discount_file"),
                    ),
                );
            }

            return $created;
        });

        $blockCount = 1 + count($validated['extra_enrollments'] ?? []);

        if (count($created) === 1) {
            return redirect()->route('enrollments.show', $created[0])
                ->with('success', 'Enrollment created successfully.');
        }

        if ($blockCount > 1) {
            return redirect()->route('enrollments.index')
                ->with('success', count($created) . ' enrollments created successfully.');
        }

        return redirect()->route('enrollments.index')
            ->with('success', 'Group enrollment created for ' . count($created) . ' children.');
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function primaryEnrollmentPayload(array $validated): array
    {
        unset($validated['extra_enrollments']);

        return $validated;
    }

    public function edit(Request $request, int $id): View
    {
        $enrollment = $this->service->findById($id);
        StaffBranchScope::enforceEnrollmentBranch($request->user(), $enrollment);
        $this->authorize('update', $enrollment);
        $branches   = StaffBranchScope::publishedBranchesFor($request->user());
        $services   = Service::published()->orderBy('name')->get();

        $enrollmentPricing = $this->enrollmentPricingContext($branches);

        return view('enrollments.edit', compact('enrollment', 'branches', 'services', 'enrollmentPricing'));
    }

    public function update(UpdateEnrollmentRequest $request, int $id): RedirectResponse
    {
        $enrollment = $this->service->findById($id);
        StaffBranchScope::enforceEnrollmentBranch($request->user(), $enrollment);
        $this->authorize('update', $enrollment);
        $this->service->update(
            $enrollment,
            $request->validated(),
            $request->user()->id,
            $request->file('discount_file'),
        );

        return redirect()->route('enrollments.show', $enrollment->id)
            ->with('success', 'Enrollment updated successfully.');
    }

    public function show(Request $request, int $id): View
    {
        $enrollment = $this->service->findById($id);
        StaffBranchScope::enforceEnrollmentBranch($request->user(), $enrollment);
        $this->authorize('view', $enrollment);

        return view('enrollments.show', compact('enrollment'));
    }

    /**
     * Expanded dated sessions for one enrolment (staff / assigned therapist / owning child).
     */
    public function fullSchedule(Request $request, Enrollment $enrollment): View
    {
        $this->authorize('viewFullSchedule', $enrollment);
        StaffBranchScope::enforceEnrollmentBranch($request->user(), $enrollment);

        $enrollment->loadMissing(['child', 'branch', 'service', 'therapist']);

        $schedulePage = $this->scheduleService->getEnrollmentFullSchedulePageData($enrollment, $request);

        return view('enrollments.schedule', [
            'enrollment'    => $enrollment,
            'paginator'     => $schedulePage['paginator'],
            'filterOptions' => $schedulePage['filterOptions'],
            'stats'         => $schedulePage['stats'],
        ]);
    }

    /**
     * Single occurrence detail for {@see fullSchedule} (matches child portal fields).
     */
    public function fullScheduleOccurrence(Request $request, Enrollment $enrollment, EnrollmentSchedule $schedule): View
    {
        $this->authorize('viewFullSchedule', $enrollment);
        StaffBranchScope::enforceEnrollmentBranch($request->user(), $enrollment);

        abort_unless((int) $schedule->enrollment_id === (int) $enrollment->id, 404);

        $sessionDate = (string) $request->query('session_date', '');
        abort_if($sessionDate === '', 404);

        $detail = $this->scheduleService->getOccurrenceDetailForEnrollment($enrollment, $schedule->id, $sessionDate);
        abort_if($detail === null, 404);

        $enrollment->loadMissing('child');

        $schedule->loadMissing(['startedBy:id,full_name', 'completedBy:id,full_name', 'cancelledBy:id,full_name']);

        $occurrenceDetail = $this->occurrenceDetailService->buildTherapistOccurrenceDetail($schedule, $sessionDate);
        return view('enrollments.schedule-show', compact('enrollment', 'detail', 'occurrenceDetail'));
    }

    public function createMakeup(Request $request, Enrollment $enrollment, EnrollmentSchedule $schedule): View|RedirectResponse
    {
        abort_unless(
            $request->user()->hasAnyRole([Role::SUPER_ADMIN, Role::ADMIN]) && $request->user()->hasPermission('manage_enrollments'),
            403,
        );
        StaffBranchScope::enforceEnrollmentBranch($request->user(), $enrollment);
        abort_unless((int) $schedule->enrollment_id === (int) $enrollment->id, 404);

        $sourceDate = trim((string) $request->query('session_date', ''));
        abort_if($sourceDate === '', 404);

        $detail = $this->scheduleService->getOccurrenceDetailForEnrollment($enrollment, $schedule->id, $sourceDate);
        abort_if($detail === null, 404);

        if (! in_array($detail['status'] ?? '', ['cancelled', 'no_show'], true)) {
            return redirect()
                ->route('enrollments.schedule', $enrollment)
                ->with('error', 'Makeup sessions can only be scheduled for rescheduled or no-show sessions.');
        }

        if ($existing = $this->makeupService->existingMakeupFor($schedule->id, $sourceDate)) {
            return redirect()
                ->route('enrollments.schedule', $enrollment)
                ->with('warning', 'A makeup session is already scheduled for ' . $existing->session_date?->format('d M Y') . '.');
        }

        $enrollment->loadMissing(['child', 'branch', 'service', 'therapist']);
        $therapists = $this->makeupService->eligibleTherapistsForEnrollment($enrollment);
        $occurrenceDetail = $this->occurrenceDetailService->buildTherapistOccurrenceDetail($schedule, $sourceDate);

        return view('enrollments.makeup-create', compact(
            'enrollment',
            'schedule',
            'sourceDate',
            'detail',
            'occurrenceDetail',
            'therapists',
        ));
    }

    public function storeMakeup(StoreMakeupSessionRequest $request, Enrollment $enrollment, EnrollmentSchedule $schedule): RedirectResponse
    {
        StaffBranchScope::enforceEnrollmentBranch($request->user(), $enrollment);
        abort_unless((int) $schedule->enrollment_id === (int) $enrollment->id, 404);

        $validated = $request->validated();
        $makeup = $this->makeupService->scheduleMakeup(
            $enrollment,
            $schedule,
            (string) $validated['source_date'],
            $validated,
            $request->user(),
        );

        return redirect()
            ->route('enrollments.schedule', $enrollment)
            ->with('success', 'Makeup session scheduled for ' . $makeup->session_date?->format('d M Y') . ' (' . $makeup->time_slot . ').');
    }

    public function approve(Request $request, int $id): RedirectResponse
    {
        $enrollment = $this->service->findById($id);
        StaffBranchScope::enforceEnrollmentBranch($request->user(), $enrollment);

        $this->authorize('approve', $enrollment);

        $this->service->approve($enrollment, $request->user());

        return redirect()->back()->with('success', 'Enrollment approved successfully.');
    }

    public function reject(RejectEnrollmentRequest $request, int $id): RedirectResponse
    {
        $enrollment = $this->service->findById($id);
        StaffBranchScope::enforceEnrollmentBranch($request->user(), $enrollment);
        $this->authorize('reject', $enrollment);
        $this->service->reject($enrollment, $request->user(), $request->validated('rejection_reason'));

        return redirect()->back()->with('success', 'Enrollment rejected.');
    }

    public function destroy(Request $request, int $id): RedirectResponse
    {
        $enrollment = $this->service->findById($id);
        StaffBranchScope::enforceEnrollmentBranch($request->user(), $enrollment);
        $this->authorize('delete', $enrollment);
        $this->service->delete($enrollment);

        return redirect()->route('enrollments.index')->with('success', 'Enrollment permanently deleted.');
    }

    /**
     * @param  \Illuminate\Support\Collection<int, \App\Models\Branch>|\Illuminate\Database\Eloquent\Collection  $branches
     * @return array{branch_city_map: array<int, string>, city_session_prices: array<string, float>}
     */
    private function enrollmentPricingContext($branches): array
    {
        $pricing = app(CitySessionPricing::class);

        return [
            'branch_city_map'     => $pricing->branchCityMap($branches),
            'city_session_prices' => app(SettingService::class)->citySessionPrices(),
        ];
    }
}
