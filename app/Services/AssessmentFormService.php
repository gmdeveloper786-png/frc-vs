<?php

namespace App\Services;

use App\Models\Assessment;
use App\Models\AssessmentFormResponse;
use App\Models\AssessmentFormTemplate;
use App\Models\Service;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AssessmentFormService
{
    public function canView(User $user, Assessment $assessment): bool
    {
        if ($user->hasPermission('manage_assessments')) {
            return true;
        }

        return $user->isTherapist()
            && (int) $assessment->therapist_id === (int) $user->id
            && $assessment->status !== 'draft'
            && $assessment->isVisibleAsCancelledToAssignees();
    }

    public function canManage(User $user, Assessment $assessment): bool
    {
        return $user->isTherapist()
            && (int) $assessment->therapist_id === (int) $user->id
            && in_array($assessment->status, ['publish', 'completed'], true);
    }

    public function assertCanView(User $user, Assessment $assessment): void
    {
        abort_unless($this->canView($user, $assessment), 403);
    }

    public function assertCanManage(User $user, Assessment $assessment): void
    {
        abort_unless($this->canManage($user, $assessment), 403);
    }

    public function assertServiceBelongsToAssessment(Assessment $assessment, Service $service): void
    {
        $serviceIds = $assessment->relationLoaded('services')
            ? $assessment->services->pluck('id')
            : $assessment->services()->pluck('services.id');

        abort_unless($serviceIds->contains((int) $service->id), 404);
    }

    public function validateResponseData(Request $request, AssessmentFormTemplate $template): array
    {
        $fields = $this->fieldsFromSchema((array) $template->schema);
        $rules = ['data' => ['nullable', 'array']];

        foreach ($fields as $field) {
            $name = (string) ($field['name'] ?? '');
            if ($name === '') {
                continue;
            }

            $type = (string) ($field['type'] ?? 'text');
            $required = (bool) ($field['required'] ?? false);
            $presenceRule = $required ? 'required' : 'nullable';

            if ($type === 'checkbox_group') {
                $rules["data.{$name}"] = [$presenceRule, 'array'];
                $rules["data.{$name}.*"] = ['string', Rule::in(array_keys((array) ($field['options'] ?? [])))];
                continue;
            }

            if (in_array($type, ['radio', 'select'], true)) {
                $rules["data.{$name}"] = [$presenceRule, 'string', Rule::in(array_keys((array) ($field['options'] ?? [])))];
                continue;
            }

            $rules["data.{$name}"] = [$presenceRule, 'string', 'max:' . (int) ($field['max'] ?? 5000)];
        }

        Validator::make($request->all(), $rules)->validate();
        $this->validateConditionalFields((array) $request->input('data', []), $fields);

        $normalized = $this->normalizeData((array) $request->input('data', []), $fields);
        if (! $this->hasAnyAnswer($normalized)) {
            throw ValidationException::withMessages([
                'data' => ['Fill at least one field before saving the assessment form.'],
            ]);
        }

        return $normalized;
    }

    public function saveResponse(
        Assessment $assessment,
        Service $service,
        AssessmentFormTemplate $template,
        User $therapist,
        array $data,
    ): AssessmentFormResponse {
        $response = AssessmentFormResponse::query()
            ->where('assessment_id', $assessment->id)
            ->where('service_id', $service->id)
            ->first() ?? new AssessmentFormResponse([
                'assessment_id' => $assessment->id,
                'service_id'    => $service->id,
                'created_by'    => $therapist->id,
            ]);

        $response->fill([
            'assessment_form_template_id' => $template->id,
            'therapist_id'                 => $therapist->id,
            'branch_id'                    => $assessment->branch_id,
            'template_snapshot'            => [
                'template_key' => $template->template_key,
                'name'         => $template->name,
                'schema'       => $template->schema,
            ],
            'data'         => $data,
            'status'       => 'submitted',
            'submitted_at' => now(),
            'updated_by'   => $therapist->id,
        ]);
        $response->save();

        return $response->fresh(['service', 'template', 'therapist']) ?? $response;
    }

    public function deleteResponse(Assessment $assessment, AssessmentFormResponse $response): void
    {
        abort_unless((int) $response->assessment_id === (int) $assessment->id, 404);

        $response->delete();
    }

    public function fieldsFromSchema(array $schema): array
    {
        $fields = [];

        foreach ((array) ($schema['sections'] ?? []) as $section) {
            foreach ((array) ($section['fields'] ?? []) as $field) {
                if (is_array($field) && isset($field['name'])) {
                    $fields[] = $field;
                }
            }
        }

        return $fields;
    }

    private function normalizeData(array $input, array $fields): array
    {
        $data = [];

        foreach ($fields as $field) {
            $name = (string) ($field['name'] ?? '');
            if ($name === '') {
                continue;
            }

            $type = (string) ($field['type'] ?? 'text');
            $value = $input[$name] ?? null;

            if (isset($field['show_when']) && ! $this->showWhenMatches($input, (array) $field['show_when'])) {
                continue;
            }

            if ($type === 'checkbox_group') {
                $selected = array_values(array_unique(array_intersect(
                    array_map('strval', (array) $value),
                    array_keys((array) ($field['options'] ?? [])),
                )));

                if ($selected !== []) {
                    $data[$name] = $selected;
                }
                continue;
            }

            if (in_array($type, ['radio', 'select'], true)) {
                $value = is_scalar($value) ? trim((string) $value) : '';
                if ($value !== '' && array_key_exists($value, (array) ($field['options'] ?? []))) {
                    $data[$name] = $value;
                }
                continue;
            }

            $value = is_scalar($value) ? trim((string) $value) : '';
            if ($value !== '') {
                $data[$name] = $value;
            }
        }

        return $data;
    }

    private function hasAnyAnswer(array $data): bool
    {
        foreach ($data as $value) {
            if (is_array($value) && $value !== []) {
                return true;
            }

            if (is_scalar($value) && trim((string) $value) !== '') {
                return true;
            }
        }

        return false;
    }

    private function validateConditionalFields(array $input, array $fields): void
    {
        $messages = [];

        foreach ($fields as $field) {
            $name = (string) ($field['name'] ?? '');
            if ($name === '' || ! isset($field['show_when'])) {
                continue;
            }

            if (! $this->showWhenMatches($input, (array) $field['show_when'])) {
                continue;
            }

            $value = $input[$name] ?? null;
            $hasValue = is_array($value)
                ? $value !== []
                : (is_scalar($value) && trim((string) $value) !== '');

            if (! $hasValue) {
                $messages["data.{$name}"] = ['This detail is required when Other is selected.'];
            }
        }

        if ($messages !== []) {
            throw ValidationException::withMessages($messages);
        }
    }

    private function showWhenMatches(array $input, array $condition): bool
    {
        $field = (string) ($condition['field'] ?? '');
        if ($field === '') {
            return true;
        }

        $value = $input[$field] ?? null;

        if (array_key_exists('contains', $condition)) {
            return in_array((string) $condition['contains'], array_map('strval', (array) $value), true);
        }

        if (array_key_exists('equals', $condition)) {
            return (string) $value === (string) $condition['equals'];
        }

        return filled($value);
    }
}
