<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\ParentFeedbackForm;
use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsAuthorizationCatalog;
use Tests\TestCase;

class TherapistParentFeedbackTest extends TestCase
{
    use RefreshDatabase;
    use SeedsAuthorizationCatalog;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAuthorizationCatalog();
    }

    public function test_therapist_sees_feedback_for_their_assigned_child_and_service(): void
    {
        $branch = $this->makeBranch();
        $service = $this->makeService();
        $therapist = $this->makeTherapist();
        $child = $this->makeChild($branch);

        $this->makeEnrollment($child, $branch, $service, ['therapist_id' => $therapist->id]);
        $feedback = $this->makeFeedback($child->id, $service->id, 'Assigned feedback');

        $this->actingAs($therapist)
            ->get(route('therapist.parent-feedback.index'))
            ->assertOk()
            ->assertSee('Parent Feedback (1)')
            ->assertSee($child->full_name)
            ->assertSee($service->name)
            ->assertSee(route('therapist.parent-feedback.show', $feedback), escape: false);
    }

    public function test_therapist_does_not_see_feedback_for_an_unassigned_service(): void
    {
        $branch = $this->makeBranch();
        $assignedService = $this->makeService();
        $otherService = Service::query()->create([
            'name' => 'Occupational Therapy',
            'status' => 'publish',
        ]);
        $therapist = $this->makeTherapist();
        $otherTherapist = $this->makeTherapist();
        $child = $this->makeChild($branch);

        $this->makeEnrollment($child, $branch, $assignedService, ['therapist_id' => $therapist->id]);
        $this->makeEnrollment($child, $branch, $otherService, ['therapist_id' => $otherTherapist->id]);
        $hiddenFeedback = $this->makeFeedback($child->id, $otherService->id, 'Private feedback');

        $this->actingAs($therapist)
            ->get(route('therapist.parent-feedback.index'))
            ->assertOk()
            ->assertSee('Parent Feedback (0)')
            ->assertDontSee('Private feedback');

        $this->actingAs($therapist)
            ->get(route('therapist.parent-feedback.show', $hiddenFeedback))
            ->assertForbidden();
    }

    public function test_therapist_feedback_detail_is_read_only(): void
    {
        $branch = $this->makeBranch();
        $service = $this->makeService();
        $therapist = $this->makeTherapist();
        $child = $this->makeChild($branch);

        $this->makeEnrollment($child, $branch, $service, ['therapist_id' => $therapist->id]);
        $feedback = $this->makeFeedback($child->id, $service->id, 'Read-only feedback');

        $this->actingAs($therapist)
            ->get(route('therapist.parent-feedback.show', $feedback))
            ->assertOk()
            ->assertSee('Read-only feedback')
            ->assertDontSee(route('child.parent-feedback.edit', $feedback), escape: false)
            ->assertDontSee(route('child.parent-feedback.destroy', $feedback), escape: false);
    }

    private function makeFeedback(int $childId, int $serviceId, string $positiveChanges): ParentFeedbackForm
    {
        return ParentFeedbackForm::query()->create([
            'child_id' => $childId,
            'service_id' => $serviceId,
            'child_name' => 'Test Child',
            'parent_name' => 'Test Parent',
            'feedback_date' => now()->toDateString(),
            'progress_evaluation' => [],
            'satisfaction_level' => 'satisfied',
            'therapy_needs_met' => 'yes',
            'recommend_services' => 'yes',
            'positive_changes' => $positiveChanges,
            'concerns_recommendations' => null,
            'overall_rating' => 'good',
        ]);
    }
}
