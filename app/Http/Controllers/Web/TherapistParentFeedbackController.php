<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\ParentFeedbackForm;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TherapistParentFeedbackController extends Controller
{
    public function index(Request $request): View
    {
        $feedbackForms = $this->accessibleFeedback($request)
            ->with([
                'child:id,full_name,gr_number',
                'service:id,name',
            ])
            ->orderByDesc('feedback_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('therapist.parent-feedback.index', compact('feedbackForms'));
    }

    public function show(Request $request, ParentFeedbackForm $feedback): View
    {
        abort_unless(
            $this->accessibleFeedback($request)->whereKey($feedback->id)->exists(),
            403
        );

        $feedback->loadMissing(['child:id,full_name,gr_number', 'service:id,name']);

        return view('child.parent-feedback.show', [
            'feedback' => $feedback,
            'readOnly' => true,
            'indexRoute' => route('therapist.parent-feedback.index'),
        ]);
    }

    private function accessibleFeedback(Request $request): Builder
    {
        $therapistId = (int) $request->user()->id;

        return ParentFeedbackForm::query()
            ->whereHas('child.enrollments', function (Builder $query) use ($therapistId): void {
                $query
                    ->visibleToChild()
                    ->where('therapist_id', $therapistId)
                    ->whereColumn('enrollments.service_id', 'parent_feedback_forms.service_id');
            });
    }
}
