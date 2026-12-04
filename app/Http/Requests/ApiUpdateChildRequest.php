<?php

namespace App\Http\Requests;

use App\Support\PakistaniNic;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ApiUpdateChildRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('manage_children') ?? false;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('nic') && is_string($this->input('nic'))) {
            $this->merge(['nic' => PakistaniNic::normalize($this->input('nic'))]);
        }
    }

    public function rules(): array
    {
        $id = (int) $this->route('id');

        return [
            'full_name'       => ['sometimes', 'required', 'string', 'max:255'],
            'father_name'     => ['nullable', 'string', 'max:255'],
            'email'           => ['sometimes', 'nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($id)],
            'nic'             => ['sometimes', 'required', 'string', 'max:15', 'regex:' . PakistaniNic::REGEX, Rule::unique('users', 'nic')->ignore($id)],
            'age'             => ['nullable', 'integer', 'min:0', 'max:120'],
            'gender'          => ['nullable', 'in:male,female,other'],
            'date_of_birth'   => ['nullable', 'date', 'before:today'],
            'address'         => ['nullable', 'string', 'max:1000'],
            'phone_number'    => ['nullable', 'string', 'max:20'],
            'whatsapp_number' => ['nullable', 'string', 'max:20'],
            'parent_notes'    => ['nullable', 'string', 'max:2000'],
        ];
    }
}
