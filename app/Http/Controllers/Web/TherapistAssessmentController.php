<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\CompleteAssessmentRequest;
use App\Models\Assessment;
use App\Models\Branch;
use App\Models\User;
use App\Services\AssessmentService;
use App\Services\TherapistPortalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TherapistAssessmentController extends Controller
{
    public function __construct(
        private readonly AssessmentService $assessmentService,
        private readonly TherapistPortalService $portal,
    ) {}

    public function index(Request $request): View
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);
        $allowedStatuses = ['publish', 'completed', 'cancelled'];

        $status = $request->filled('status') ? (string) $request->query('status') : null;
        if ($status !== null && ! in_array($status, $allowedStatuses, true)) {
            $status = null;
        }

        $filters = array_filter([
            'status'      => $status,
            'branch_id'   => $request->filled('branch_id') ? (int) $request->query('branch_id') : null,
            'start_date'  => $request->filled('start_date') ? (string) $request->query('start_date') : null,
            'end_date'    => $request->filled('end_date') ? (string) $request->query('end_date') : null,
            'search'      => $request->filled('search') ? trim((string) $request->query('search')) : null,
        ], fn($value) => $value !== null && $value !== '');

        $assessments = $this->assessmentService->getTherapistAssessmentsPaginated((int) $user->id, $filters, 15);
        $branches = Branch::published()->forDropdown()->orderedForDropdown()->get();

        $hasActiveFilters = $request->hasAny(['status', 'branch_id', 'start_date', 'end_date', 'search']);

        return view('therapist.assessments.index', compact(
            'assessments',
            'branches',
            'status',
            'hasActiveFilters',
        ));
    }

    public function show(Assessment $assessment): View
    {
        $this->authorizeTherapist($assessment);

        $assessment->load([
            'branch',
            'services.assessmentFormTemplate',
            'children.disabilities',
            'completedBy',
            'cancelledBy',
            'formResponses.service',
            'formResponses.template',
            'formResponses.therapist',
        ]);

        return view('therapist.assessments.show', compact('assessment'));
    }

    public function complete(CompleteAssessmentRequest $request, Assessment $assessment): RedirectResponse
    {
        $this->authorizeTherapist($assessment);

        $this->assessmentService->complete($assessment, auth()->user(), $request->validated());

        return redirect()->route('therapist.assessments.show', $assessment)->with('success', 'Assessment marked as completed.');
    }

    private function authorizeTherapist(Assessment $assessment): void
    {
        $user = auth()->user();
        abort_unless($user instanceof User && $user->isTherapist(), 403);
        abort_unless((int) $assessment->therapist_id === $user->id, 403);
        abort_if($assessment->status === 'draft', 403);
        abort_if($assessment->status === 'cancelled' && ! $assessment->isVisibleAsCancelledToAssignees(), 403);
    }
}
