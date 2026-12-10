<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Disability;
use App\Models\User;
use App\Services\TherapistPortalService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TherapistChildController extends Controller
{
    public function __construct(
        private readonly TherapistPortalService $portal,
    ) {}

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search'            => ['nullable', 'string', 'max:120'],
            'enrollment_status' => ['nullable', 'string', 'in:active,completed,approved,none'],
            'disability_id'     => ['nullable', 'integer', 'min:1'],
            'gender'            => ['nullable', 'string', 'in:male,female,other'],
            'next_session'      => ['nullable', 'string', 'in:has_upcoming,no_upcoming'],
        ]);

        $perPage = 15;
        $currentPage = max(1, (int) $request->query('page', 1));
        $rows = $this->portal->paginateAssignedChildren(
            (int) auth()->id(),
            $perPage,
            $currentPage,
            route('therapist.children.index'),
            $filters,
        );
        $rows->appends($request->query());

        $disabilities = Disability::published()->orderedForPicker()->get();

        return view('therapist.children.index', compact('rows', 'disabilities'));
    }

    public function show(User $child): View
    {
        abort_unless($child->isChild(), 404);

        $tid = auth()->id();
        abort_unless($this->portal->therapistHasAccessToChild((int) $tid, (int) $child->id), 403);

        $child->load(['disabilities', 'enrollments' => fn($q) => $q->where('therapist_id', $tid)->with(['branch', 'service'])]);

        return view('therapist.children.show', compact('child'));
    }
}
