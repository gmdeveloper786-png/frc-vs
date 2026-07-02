<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\ParentFeedbackFormRequest;
use App\Models\Enrollment;
use App\Models\ParentFeedbackForm;
use App\Models\Service;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ChildParentFeedbackFormController extends Controller
{
    public function index(Request $request): View
    {
        $child = $this->child($request);

        $feedbackForms = ParentFeedbackForm::query()
            ->with('service:id,name')
            ->where('child_id', $child->id)
            ->orderByDesc('feedback_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('child.parent-feedback.index', compact('feedbackForms'));
    }

    public function create(Request $request): View
    {
        $child = $this->child($request);
        $serviceOptions = $this->serviceOptions($child);
        $feedback = new ParentFeedbackForm([
            'feedback_date' => now()->toDateString(),
        ]);

        return view('child.parent-feedback.create', compact('feedback', 'child', 'serviceOptions'));
    }

    public function store(ParentFeedbackFormRequest $request): RedirectResponse
    {
        $child = $this->child($request);
        $data = $request->validated();
        $this->ensureServiceIsEnrolled($child, (int) $data['service_id']);

        $feedback = ParentFeedbackForm::query()->create($this->payload($child, $data));

        return redirect()
            ->route('child.parent-feedback.show', $feedback)
            ->with('success', ParentFeedbackForm::THANK_YOU_MESSAGE);
    }

    public function show(Request $request, ParentFeedbackForm $feedback): View
    {
        $this->authorizeFeedback($request, $feedback);
        $feedback->loadMissing('service:id,name');

        return view('child.parent-feedback.show', compact('feedback'));
    }

    public function edit(Request $request, ParentFeedbackForm $feedback): View
    {
        $child = $this->child($request);
        $this->authorizeFeedback($request, $feedback);
        $serviceOptions = $this->serviceOptions($child, $feedback);

        return view('child.parent-feedback.edit', compact('feedback', 'child', 'serviceOptions'));
    }

    public function update(ParentFeedbackFormRequest $request, ParentFeedbackForm $feedback): RedirectResponse
    {
        $child = $this->child($request);
        $this->authorizeFeedback($request, $feedback);
        $data = $request->validated();
        $this->ensureServiceIsEnrolled($child, (int) $data['service_id'], $feedback);

        $feedback->update($this->payload($child, $data));

        return redirect()
            ->route('child.parent-feedback.show', $feedback)
            ->with('success', ParentFeedbackForm::THANK_YOU_MESSAGE);
    }

    public function destroy(Request $request, ParentFeedbackForm $feedback): RedirectResponse
    {
        $this->authorizeFeedback($request, $feedback);
        $feedback->delete();

        return redirect()
            ->route('child.parent-feedback.index')
            ->with('success', 'Parent feedback form deleted.');
    }

    private function child(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->isChild(), 403);

        return $user;
    }

    private function authorizeFeedback(Request $request, ParentFeedbackForm $feedback): void
    {
        $child = $this->child($request);
        abort_unless((int) $feedback->child_id === (int) $child->id, 403);
    }

    /**
     * @return Collection<int, Service>
     */
    private function serviceOptions(User $child, ?ParentFeedbackForm $feedback = null): Collection
    {
        $serviceIds = Enrollment::query()
            ->visibleToChild()
            ->where('child_id', $child->id)
            ->pluck('service_id')
            ->filter()
            ->unique()
            ->values();

        if ($feedback) {
            $serviceIds = $serviceIds->push((int) $feedback->service_id)->unique()->values();
        }

        if ($serviceIds->isEmpty()) {
            return collect();
        }

        return Service::query()
            ->whereIn('id', $serviceIds)
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    private function ensureServiceIsEnrolled(User $child, int $serviceId, ?ParentFeedbackForm $existing = null): void
    {
        $exists = Enrollment::query()
            ->visibleToChild()
            ->where('child_id', $child->id)
            ->where('service_id', $serviceId)
            ->exists();

        if ($exists) {
            return;
        }

        if ($existing && (int) $existing->service_id === $serviceId) {
            return;
        }

        $serviceName = Service::query()->whereKey($serviceId)->value('name') ?: 'selected service';

        throw ValidationException::withMessages([
            'service_id' => ["You are not enrolled in {$serviceName}."],
        ]);
    }

    private function payload(User $child, array $data): array
    {
        return [
            'child_id' => $child->id,
            'service_id' => (int) $data['service_id'],
            'child_name' => (string) $child->full_name,
            'parent_name' => $child->father_name ? (string) $child->father_name : null,
            'feedback_date' => $data['feedback_date'],
            'progress_evaluation' => collect(ParentFeedbackForm::DEVELOPMENT_AREAS)
                ->keys()
                ->mapWithKeys(fn (string $area): array => [$area => $data['progress_evaluation'][$area]])
                ->all(),
            'satisfaction_level' => (string) $data['satisfaction_level'],
            'therapy_needs_met' => (string) $data['therapy_needs_met'],
            'recommend_services' => (string) $data['recommend_services'],
            'positive_changes' => trim((string) $data['positive_changes']),
            'concerns_recommendations' => filled($data['concerns_recommendations'] ?? null)
                ? trim((string) $data['concerns_recommendations'])
                : null,
            'overall_rating' => (string) $data['overall_rating'],
        ];
    }
}
