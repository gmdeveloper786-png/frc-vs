<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Role;
use Illuminate\Foundation\Http\FormRequest;

class StoreMakeupSessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && $user->hasAnyRole([Role::SUPER_ADMIN, Role::ADMIN])
            && $user->hasPermission('manage_enrollments');
    }

    public function rules(): array
    {
        return [
            'source_date'  => ['required', 'date'],
            'therapist_id' => ['required', 'integer', 'exists:users,id'],
            'session_date' => ['required', 'date', 'after_or_equal:today'],
            'time_slot'    => ['required', 'string', 'max:50'],
            'notes'        => ['nullable', 'string', 'max:1000'],
        ];
    }
}
