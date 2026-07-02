<?php

namespace App\Http\Requests;

use App\Models\ParentFeedbackForm;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ParentFeedbackFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isChild() ?? false;
    }

    public function rules(): array
    {
        $rules = [
            'service_id' => ['required', 'integer', 'exists:services,id'],
            'feedback_date' => ['required', 'date'],
            'progress_evaluation' => ['required', 'array'],
            'satisfaction_level' => ['required', 'string', Rule::in(array_keys(ParentFeedbackForm::SATISFACTION_LEVELS))],
            'therapy_needs_met' => ['required', 'string', Rule::in(array_keys(ParentFeedbackForm::THERAPY_NEEDS_OPTIONS))],
            'recommend_services' => ['required', 'string', Rule::in(array_keys(ParentFeedbackForm::YES_NO_OPTIONS))],
            'positive_changes' => ['required', 'string', 'max:5000'],
            'concerns_recommendations' => ['nullable', 'string', 'max:5000'],
            'overall_rating' => ['required', 'string', Rule::in(array_keys(ParentFeedbackForm::PROGRESS_RATINGS))],
        ];

        foreach (array_keys(ParentFeedbackForm::DEVELOPMENT_AREAS) as $area) {
            $rules["progress_evaluation.{$area}"] = ['required', 'string', Rule::in(array_keys(ParentFeedbackForm::PROGRESS_RATINGS))];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'progress_evaluation.required' => 'Please rate each progress area.',
            'progress_evaluation.*.required' => 'Please rate each progress area.',
            'positive_changes.required' => 'Please write the positive changes you observed.',
        ];
    }
}
