<?php

namespace App\Http\Requests;

use App\Models\QuarterlyProgressReport;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class QuarterlyProgressReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isTherapist() ?? false;
    }

    public function rules(): array
    {
        return [
            'child_id'           => ['required', 'integer', 'exists:users,id'],
            'service_id'         => ['required', 'integer', 'exists:services,id'],
            'report_date'        => ['required', 'date'],
            'progress_overview'  => ['required', 'string', 'max:5000'],
            'key_areas'          => ['required', 'array', 'min:1'],
            'key_areas.*'        => ['string', Rule::in(array_keys(QuarterlyProgressReport::KEY_AREAS))],
            'overall_rating'     => ['required', 'string', Rule::in(array_keys(QuarterlyProgressReport::RATINGS))],
            'recommendations'    => ['required', 'string', 'max:5000'],
        ];
    }

    public function messages(): array
    {
        return [
            'key_areas.required' => 'Select at least one key area of progress.',
            'key_areas.min'      => 'Select at least one key area of progress.',
        ];
    }
}
