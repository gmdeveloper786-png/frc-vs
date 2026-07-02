<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Assessment;
use App\Models\AssessmentFormResponse;
use App\Models\Service;
use App\Services\AssessmentFormService;
use App\Support\StaffBranchScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AssessmentFormController extends Controller
{
    public function __construct(private readonly AssessmentFormService $forms) {}

    public function show(Request $request, Assessment $assessment, AssessmentFormResponse $response): View
    {
        $user = $request->user();
        abort_unless($user !== null, 403);

        $this->forms->assertCanView($user, $assessment);
        StaffBranchScope::enforceAssessmentBranch($user, $assessment);
        abort_unless((int) $response->assessment_id === (int) $assessment->id, 404);

        $assessment->loadMissing(['branch', 'services', 'children.disabilities', 'therapist']);
        $response->loadMissing(['service.assessmentFormTemplate', 'template', 'therapist']);

        $snapshot = (array) ($response->template_snapshot ?? []);
        $templateKey = (string) data_get($snapshot, 'template_key', $response->template?->template_key ?? '');
        $schema = (array) data_get($snapshot, 'schema', $response->template?->schema ?? []);
        if (in_array($templateKey, ['speech_therapy', 'behavioral_therapy', 'school_readiness', 'remedial_therapy', 'occupational_therapy', 'pediatric_physiotherapy'], true) && $response->template?->schema) {
            $schema = (array) $response->template->schema;
        }
        $values = array_replace(
            $this->defaultValuesForTemplate($assessment, $templateKey),
            (array) $response->data,
        );
        $formTitle = (string) data_get($snapshot, 'name', $response->template?->name ?? $response->service?->name ?? 'Assessment Form');
        $canManageAssessmentForms = $this->forms->canManage($user, $assessment);

        return view('assessment-forms.show', compact(
            'assessment',
            'response',
            'schema',
            'values',
            'formTitle',
            'canManageAssessmentForms',
        ));
    }

    public function edit(Request $request, Assessment $assessment, Service $service): View
    {
        $user = $request->user();
        abort_unless($user !== null, 403);

        $this->forms->assertCanManage($user, $assessment);
        $assessment->loadMissing(['branch', 'services.assessmentFormTemplate', 'children.disabilities', 'therapist']);
        $this->forms->assertServiceBelongsToAssessment($assessment, $service);

        $service->loadMissing('assessmentFormTemplate');
        $template = $service->assessmentFormTemplate;
        abort_if(! $template || $template->status !== 'publish', 404);

        $response = AssessmentFormResponse::query()
            ->where('assessment_id', $assessment->id)
            ->where('service_id', $service->id)
            ->first();
        $schema = (array) $template->schema;
        $formTitle = $template->name;
        $defaultValues = $this->defaultValuesForTemplate($assessment, (string) $template->template_key);

        return view('assessment-forms.edit', compact(
            'assessment',
            'service',
            'template',
            'response',
            'schema',
            'formTitle',
            'defaultValues',
        ));
    }

    public function update(Request $request, Assessment $assessment, Service $service): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null, 403);

        $this->forms->assertCanManage($user, $assessment);
        $assessment->loadMissing(['services.assessmentFormTemplate', 'children.disabilities', 'therapist']);
        $this->forms->assertServiceBelongsToAssessment($assessment, $service);

        $service->loadMissing('assessmentFormTemplate');
        $template = $service->assessmentFormTemplate;
        abort_if(! $template || $template->status !== 'publish', 404);

        $data = $this->forms->validateResponseData($request, $template);
        $defaultValues = $this->defaultValuesForTemplate($assessment, (string) $template->template_key);
        if ($defaultValues !== []) {
            $data = array_diff_key($data, $defaultValues);
            $data = array_replace($data, array_filter($defaultValues, fn ($value) => filled($value)));
        }
        $this->forms->saveResponse($assessment, $service, $template, $user, $data);

        return redirect()
            ->route('therapist.assessments.show', $assessment)
            ->with('success', 'Assessment form saved successfully.');
    }

    public function destroy(Request $request, Assessment $assessment, AssessmentFormResponse $response): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null, 403);

        $this->forms->assertCanManage($user, $assessment);
        $this->forms->deleteResponse($assessment, $response);

        return redirect()
            ->route('therapist.assessments.show', $assessment)
            ->with('success', 'Assessment form deleted.');
    }

    private function defaultValuesForTemplate(Assessment $assessment, ?string $templateKey): array
    {
        if (! in_array($templateKey, ['speech_therapy', 'behavioral_therapy', 'school_readiness', 'remedial_therapy', 'occupational_therapy', 'pediatric_physiotherapy'], true)) {
            return [];
        }

        $children = $assessment->children;
        $presentComplaints = $children
            ->flatMap(fn ($child) => $child->disabilities->map(fn ($disability) => $child->disabilityLabel($disability)))
            ->filter()
            ->unique()
            ->values()
            ->join(', ');

        $defaults = [
            'child_name'          => $children
                ->pluck('full_name')
                ->filter(fn ($name) => filled($name))
                ->join(', '),
            'child_age'          => $children
                ->pluck('age')
                ->filter(fn ($age) => filled($age))
                ->unique()
                ->map(fn ($age) => $age . 'y')
                ->join(', '),
            'child_gender'       => $children
                ->pluck('gender')
                ->filter(fn ($gender) => filled($gender))
                ->map(fn ($gender) => ucfirst((string) $gender))
                ->unique()
                ->join(', '),
        ];

        if (in_array($templateKey, ['school_readiness', 'remedial_therapy'], true)) {
            $defaults['present_complaints'] = $presentComplaints;
        }

        if ($templateKey === 'occupational_therapy') {
            $defaults['therapist_name'] = $assessment->therapist?->full_name ?? '';
        }

        return $defaults;
    }
}
