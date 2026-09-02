<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Assessment;
use App\Models\Service;
use App\Models\TherapistProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsAuthorizationCatalog;
use Tests\TestCase;

class AssessmentMultiCreateTest extends TestCase
{
    use RefreshDatabase;
    use SeedsAuthorizationCatalog;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAuthorizationCatalog();
    }

    public function test_create_page_has_add_another_assessment_control(): void
    {
        $branch = $this->makeBranch();
        $admin = $this->makeBranchAdmin($branch);

        $this->actingAs($admin)
            ->get(route('assessments.create'))
            ->assertOk()
            ->assertSee('Add Another Assessment')
            ->assertSee('extraAssessmentBlockTemplate', escape: false);
    }

    public function test_multiple_assessments_are_created_for_the_same_children_in_one_submission(): void
    {
        $branch = $this->makeBranch();
        $admin = $this->makeBranchAdmin($branch);
        $child = $this->makeChild($branch);
        $speech = $this->makeService();
        $occupational = Service::query()->create([
            'name' => 'Occupational Therapy',
            'status' => 'publish',
        ]);
        $therapist = $this->makeTherapist();

        TherapistProfile::query()->create([
            'user_id' => $therapist->id,
            'branch_id' => $branch->id,
            'status' => 'active',
        ]);
        $therapist->therapistServices()->sync([$speech->id, $occupational->id]);

        $date = now()->addDay()->toDateString();

        $this->actingAs($admin)
            ->post(route('assessments.store'), [
                'child_ids' => [$child->id],
                'date' => $date,
                'time' => '10:00',
                'branch_id' => $branch->id,
                'service_id' => $speech->id,
                'status' => 'publish',
                'therapist_id' => $therapist->id,
                'extra_assessments' => [
                    [
                        'date' => $date,
                        'time' => '11:00',
                        'branch_id' => $branch->id,
                        'service_id' => $occupational->id,
                        'status' => 'publish',
                        'therapist_id' => $therapist->id,
                    ],
                ],
            ])
            ->assertRedirect(route('assessments.index'))
            ->assertSessionHas('success', '2 assessments created successfully.');

        $assessments = Assessment::query()->with(['children', 'services'])->orderBy('time')->get();

        $this->assertCount(2, $assessments);
        $this->assertSame([$child->id], $assessments[0]->children->pluck('id')->all());
        $this->assertSame([$child->id], $assessments[1]->children->pluck('id')->all());
        $this->assertSame([$speech->id], $assessments[0]->services->pluck('id')->all());
        $this->assertSame([$occupational->id], $assessments[1]->services->pluck('id')->all());
    }

    public function test_each_scheduled_extra_assessment_requires_a_therapist(): void
    {
        $branch = $this->makeBranch();
        $admin = $this->makeBranchAdmin($branch);
        $child = $this->makeChild($branch);
        $service = $this->makeService();
        $therapist = $this->makeTherapist();

        TherapistProfile::query()->create([
            'user_id' => $therapist->id,
            'branch_id' => $branch->id,
            'status' => 'active',
        ]);
        $therapist->therapistServices()->sync([$service->id]);

        $date = now()->addDay()->toDateString();

        $this->actingAs($admin)
            ->from(route('assessments.create'))
            ->post(route('assessments.store'), [
                'child_ids' => [$child->id],
                'date' => $date,
                'time' => '10:00',
                'branch_id' => $branch->id,
                'service_id' => $service->id,
                'status' => 'publish',
                'therapist_id' => $therapist->id,
                'extra_assessments' => [
                    [
                        'date' => $date,
                        'time' => '11:00',
                        'branch_id' => $branch->id,
                        'service_id' => $service->id,
                        'status' => 'publish',
                        'therapist_id' => '',
                    ],
                ],
            ])
            ->assertRedirect(route('assessments.create'))
            ->assertSessionHasErrors('extra_assessments.0.therapist_id');

        $this->assertDatabaseCount('assessments', 0);
    }
}
