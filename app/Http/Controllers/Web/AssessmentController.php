<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\CancelAssessmentRequest;
use App\Http\Requests\CompleteAssessmentRequest;
use App\Http\Requests\StoreAssessmentRequest;
use App\Http\Requests\UpdateAssessmentRequest;
use App\Models\Assessment;
use App\Models\Service;
use App\Repositories\Interfaces\UserRepositoryInterface;
use App\Support\StaffBranchScope;
use App\Services\AssessmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AssessmentController extends Controller
{
    public function __construct(
        private readonly AssessmentService $service,
        private readonly UserRepositoryInterface $userRepository,
    ) {}

    public function index(\Illuminate\Http\Request $request): View
    {
        $filters = $request->only(['status', 'branch_id', 'date_from', 'date_to', 'child_id', 'search']);
        if ($lockedBranch = StaffBranchScope::lockedBranchId($request->user())) {
            $filters['branch_id'] = $lockedBranch;
        }

        $assessments = $this->service->getAll($filters);
        $branches    = StaffBranchScope::publishedBranchesFor($request->user());

        return view('assessments.index', compact('assessments', 'branches'));
    }

    public function create(Request $request): View
    {
        $branches = StaffBranchScope::publishedBranchesFor($request->user());
        $services = Service::published()->orderBy('name')->get();
        $initialChildren = $this->userRepository->getApprovedChildrenByIds(
            array_map('intval', (array) old('child_ids', [])),
            $request->user(),
        );

        return view('assessments.create', compact('branches', 'services', 'initialChildren'));
    }

    public function store(StoreAssessmentRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $childIds = $validated['child_ids'];

        $created = DB::transaction(function () use ($request, $validated, $childIds): array {
            $primary = $validated;
            unset($primary['extra_assessments']);

            $created = [$this->service->create($primary, $request->user()->id)];

            foreach ($validated['extra_assessments'] ?? [] as $extra) {
                $serviceId = (int) ($extra['service_id'] ?? 0);
                $created[] = $this->service->create(
                    array_merge($extra, [
                        'child_ids' => $childIds,
                        'service_ids' => $serviceId > 0 ? [$serviceId] : [],
                    ]),
                    $request->user()->id,
                );
            }

            return $created;
        });

        if (count($created) > 1) {
            return redirect()->route('assessments.index')
                ->with('success', count($created) . ' assessments created successfully.');
        }

        return redirect()->route('assessments.index')->with('success', 'Assessment created successfully.');
    }

    public function show(Request $request, Assessment $assessment): View
    {
        $this->authorize('view', $assessment);
        StaffBranchScope::enforceAssessmentBranch($request->user(), $assessment);

        $assessment->load([
            'branch',
            'services.assessmentFormTemplate',
            'children.disabilities',
            'therapist',
            'completedBy',
            'cancelledBy',
            'formResponses.service',
            'formResponses.template',
            'formResponses.therapist',
        ]);

        return view('assessments.show', compact('assessment'));
    }

    public function edit(Request $request, Assessment $assessment): View
    {
        abort_if(in_array($assessment->status, ['completed', 'cancelled'], true), 403);
        StaffBranchScope::enforceAssessmentBranch($request->user(), $assessment);

        $branches = StaffBranchScope::publishedBranchesFor($request->user());
        $services = Service::published()->orderBy('name')->get();
        $assessment->load(['branch', 'services', 'children', 'therapist']);
        $initialChildren = $this->userRepository->getApprovedChildrenByIds(
            array_map('intval', (array) old('child_ids', $assessment->children->pluck('id')->all())),
            $request->user(),
        );

        return view('assessments.edit', compact('assessment', 'branches', 'services', 'initialChildren'));
    }

    public function update(UpdateAssessmentRequest $request, Assessment $assessment): RedirectResponse
    {
        abort_if(in_array($assessment->status, ['completed', 'cancelled'], true), 403);
        StaffBranchScope::enforceAssessmentBranch($request->user(), $assessment);

        $this->service->update($assessment, $request->validated(), $request->user()->id);

        return redirect()->route('assessments.index')->with('success', 'Assessment updated successfully.');
    }

    public function destroy(Request $request, Assessment $assessment): RedirectResponse
    {
        StaffBranchScope::enforceAssessmentBranch($request->user(), $assessment);
        $this->service->delete($assessment);

        return redirect()->route('assessments.index')->with('success', 'Assessment permanently deleted.');
    }

    public function complete(CompleteAssessmentRequest $request, Assessment $assessment): RedirectResponse
    {
        $this->authorize('complete', $assessment);
        StaffBranchScope::enforceAssessmentBranch($request->user(), $assessment);

        $this->service->complete($assessment, $request->user(), $request->validated());

        return redirect()->back()->with('success', 'Assessment marked as completed.');
    }

    public function cancel(CancelAssessmentRequest $request, Assessment $assessment): RedirectResponse
    {
        StaffBranchScope::enforceAssessmentBranch($request->user(), $assessment);

        $this->service->cancel($assessment, $request->user(), $request->validated()['cancellation_reason']);

        return redirect()->route('assessments.show', $assessment)->with('success', 'Assessment cancelled.');
    }
}
