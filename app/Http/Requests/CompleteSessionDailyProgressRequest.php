<?php

namespace App\Http\Requests;

use App\Models\SessionDailyProgressNote;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CompleteSessionDailyProgressRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'session_date'      => ['required', 'date'],
            'daily_progress'    => ['required', 'string', 'max:5000'],
            'child_behaviours'   => ['required', 'array', 'min:1'],
            'child_behaviours.*' => ['string', Rule::in(array_keys(SessionDailyProgressNote::BEHAVIOURS))],
            'support_level'     => ['required', 'string', Rule::in(array_keys(SessionDailyProgressNote::SUPPORT_LEVELS))],
            'completion_note'   => ['nullable', 'string', 'max:5000'],
            'session_notes'     => ['nullable', 'string', 'max:5000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'child_behaviours.required' => 'Select at least one behaviour for this session.',
            'child_behaviours.min'      => 'Select at least one behaviour for this session.',
        ];
    }

    /**
     * @return array{daily_progress:string, child_behaviours:array<int,string>, support_level:string}
     */
    public function progressNoteData(): array
    {
        $validated = $this->validated();

        return [
            'daily_progress'   => trim((string) $validated['daily_progress']),
            'child_behaviours' => array_values((array) ($validated['child_behaviours'] ?? [])),
            'support_level'    => (string) $validated['support_level'],
        ];
    }
}
