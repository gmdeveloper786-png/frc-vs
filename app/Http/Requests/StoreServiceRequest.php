<?php

namespace App\Http\Requests;

use App\Support\AssessmentFormTemplateRegistry;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreServiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('manage_services') ?? false;
    }

    public function rules(): array
    {
        $id = $this->route('service')?->id;

        return [
            'name'                         => ['required', 'string', 'max:255', 'unique:services,name' . ($id ? ",{$id}" : '')],
            'status'                       => ['required', 'in:draft,publish'],
            'assessment_form_template_key' => ['nullable', 'string', Rule::in(array_keys(AssessmentFormTemplateRegistry::options()))],
        ];
    }
}
