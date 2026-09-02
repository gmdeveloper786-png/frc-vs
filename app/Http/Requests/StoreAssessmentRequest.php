<?php

namespace App\Http\Requests;

use App\Models\Assessment;
use App\Models\Role;
use App\Models\User;
use App\Services\TherapistService;
use App\Support\StaffBranchScope;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreAssessmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('manage_assessments') ?? false;
    }

    protected function prepareForValidation(): void
    {
        foreach (['service_ids', 'child_ids'] as $key) {
            $raw = $this->input($key);
            if ($raw !== null && ! is_array($raw)) {
                $this->merge([$key => [$raw]]);
            }
        }

        if ($this->input('child_ids') === null) {
            $this->merge(['child_ids' => []]);
        }

        if ($this->has('service_id')) {
            $serviceId = (int) $this->input('service_id', 0);
            $this->merge(['service_ids' => $serviceId > 0 ? [$serviceId] : []]);
        }

        $user = $this->user();
        if ($user && ($locked = StaffBranchScope::lockedBranchId($user))) {
            $this->merge(['branch_id' => $locked]);

            $extraAssessments = $this->input('extra_assessments', []);
            if (is_array($extraAssessments)) {
                foreach ($extraAssessments as $index => $assessment) {
                    if (is_array($assessment)) {
                        $extraAssessments[$index]['branch_id'] = $locked;
                    }
                }
                $this->merge(['extra_assessments' => $extraAssessments]);
            }
        }
    }

    public function rules(): array
    {
        return [
            'date'          => ['required', 'date', $this->notPastAssessmentDateRule()],
            'time'          => ['required', 'date_format:H:i,H:i:s,h:i A,g:i A'],
            'branch_id'     => [
                'required',
                'integer',
                Rule::exists('branches', 'id')->where(fn ($q) => $q->where('status', 'publish')),
            ],
            'therapist_id'  => [
                Rule::requiredIf(fn () => $this->input('status') === 'publish'),
                'nullable',
                'integer',
                'exists:users,id',
            ],
            'service_id'    => [
                Rule::requiredIf(fn () => $this->input('status') === 'publish'),
                'nullable',
                'integer',
                Rule::exists('services', 'id')->where(fn ($q) => $q->where('status', 'publish')),
            ],
            'service_ids'   => ['sometimes', 'nullable', 'array'],
            'service_ids.*' => ['integer', Rule::exists('services', 'id')->where('status', 'publish')],
            'child_ids'     => ['required_if:status,publish', 'array'],
            'child_ids.*'   => [
                'integer',
                Rule::exists('users', 'id')->where(function ($q): void {
                    $q->whereIn('status', ['approved', 'active'])
                        ->whereIn(
                            'role_id',
                            DB::table('roles')->where('name', Role::CHILD)->select('id'),
                        );
                }),
            ],
            'status'        => ['required', Rule::in(['draft', 'publish'])],
            'extra_assessments' => ['sometimes', 'array'],
            'extra_assessments.*.date' => ['required', 'date', $this->notPastAssessmentDateRule()],
            'extra_assessments.*.time' => ['required', 'date_format:H:i,H:i:s,h:i A,g:i A'],
            'extra_assessments.*.branch_id' => [
                'required',
                'integer',
                Rule::exists('branches', 'id')->where(fn ($q) => $q->where('status', 'publish')),
            ],
            'extra_assessments.*.therapist_id' => ['nullable', 'integer', 'exists:users,id'],
            'extra_assessments.*.service_id' => [
                'nullable',
                'integer',
                Rule::exists('services', 'id')->where(fn ($q) => $q->where('status', 'publish')),
            ],
            'extra_assessments.*.status' => ['required', Rule::in(['draft', 'publish'])],
        ];
    }

    public function messages(): array
    {
        return [
            'date' => 'Assessment date cannot be in the past.',
            'time' => 'For today\'s date, assessment time cannot be in the past.',
        ];
    }

    /**
     * @return \Closure(string, mixed, \Closure): void
     */
    private function notPastAssessmentDateRule(): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail): void {
            if (! is_string($value) || $value === '') {
                return;
            }

            $selected = Carbon::parse($value)->startOfDay();
            $today    = now()->startOfDay();

            if ($selected->gte($today)) {
                return;
            }

            $assessment = $this->route('assessment');
            if ($assessment instanceof Assessment
                && $assessment->date->format('Y-m-d') === $selected->format('Y-m-d')) {
                return;
            }

            $fail('Assessment date cannot be in the past.');
        };
    }

    private function parseAssessmentDateTime(string $date, string $time): ?Carbon
    {
        foreach (['H:i', 'H:i:s', 'g:i A', 'h:i A'] as $format) {
            try {
                return Carbon::createFromFormat('Y-m-d ' . $format, $date . ' ' . $time);
            } catch (\Throwable) {
            }
        }

        try {
            return Carbon::parse($date . ' ' . $time);
        } catch (\Throwable) {
            return null;
        }
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $status = $this->input('status');

            if ($status === 'publish') {
                $childIds = array_filter(array_map('intval', (array) $this->input('child_ids', [])));
                if ($childIds === []) {
                    $validator->errors()->add('child_ids', 'At least one approved child is required when publishing.');
                }

                $serviceId = (int) $this->input('service_id', 0);
                if ($serviceId < 1) {
                    $validator->errors()->add('service_id', 'Service is required when scheduling an assessment.');
                }
            }

            $branchId = (int) $this->input('branch_id', 0);
            $user     = $this->user();
            if ($user && $branchId > 0) {
                StaffBranchScope::assertBranchAssignable($user, $branchId);
            }

            $childIds = array_filter(array_map('intval', (array) $this->input('child_ids', [])));
            if ($childIds !== [] && $branchId > 0) {
                $allowedCount = User::children()
                    ->approved()
                    ->whereIn('id', $childIds)
                    ->where('branch_id', $branchId)
                    ->count();
                if ($allowedCount !== count($childIds)) {
                    $validator->errors()->add('child_ids', 'One or more selected children do not belong to this branch.');
                }
            }

            $dateStr = $this->input('date');
            $timeStr = $this->input('time');
            if (is_string($dateStr) && $dateStr !== '' && is_string($timeStr) && trim($timeStr) !== '') {
                $selectedDay = Carbon::parse($dateStr)->startOfDay();
                if ($selectedDay->equalTo(now()->startOfDay())) {
                    $scheduled = $this->parseAssessmentDateTime($dateStr, trim($timeStr));
                    if ($scheduled !== null && $scheduled->lt(now())) {
                        $validator->errors()->add('time', 'For today\'s date, assessment time cannot be in the past.');
                    }
                }
            }

            $therapistId = (int) ($this->input('therapist_id') ?: 0);
            $branchId    = (int) $this->input('branch_id', 0);
            $serviceIds  = array_values(array_unique(array_filter(array_map('intval', (array) $this->input('service_ids', [])))));

            if ($status !== 'publish' || $therapistId < 1) {
                $this->validateExtraAssessments($validator, $childIds);

                return;
            }

            $therapist = User::with(['therapistProfile', 'therapistServices'])->find($therapistId);
            if (! $therapist || ! $therapist->isTherapist()) {
                $validator->errors()->add('therapist_id', 'Invalid therapist selected.');

                $this->validateExtraAssessments($validator, $childIds);

                return;
            }

            if ($branchId > 0 && ! app(TherapistService::class)->therapistQualifiesForFilters($therapist, $branchId, $serviceIds, 'any')) {
                $validator->errors()->add('therapist_id', 'Selected therapist does not belong to the selected branch.');
            }

            $this->validateExtraAssessments($validator, $childIds);
        });
    }

    /** @param array<int, int> $childIds */
    private function validateExtraAssessments(Validator $validator, array $childIds): void
    {
        $extraAssessments = $this->input('extra_assessments', []);
        if (! is_array($extraAssessments)) {
            return;
        }

        foreach ($extraAssessments as $index => $assessment) {
            if (! is_array($assessment)) {
                continue;
            }

            $prefix = "extra_assessments.{$index}.";
            $status = $assessment['status'] ?? null;
            $branchId = (int) ($assessment['branch_id'] ?? 0);
            $serviceId = (int) ($assessment['service_id'] ?? 0);
            $therapistId = (int) ($assessment['therapist_id'] ?? 0);

            if ($status === 'publish') {
                if ($childIds === []) {
                    $validator->errors()->add('child_ids', 'At least one approved child is required when publishing.');
                }
                if ($serviceId < 1) {
                    $validator->errors()->add($prefix . 'service_id', 'Service is required when scheduling an assessment.');
                }
                if ($therapistId < 1) {
                    $validator->errors()->add($prefix . 'therapist_id', 'Therapist is required when scheduling an assessment.');
                }
            }

            $user = $this->user();
            if ($user && $branchId > 0) {
                StaffBranchScope::assertBranchAssignable($user, $branchId);
            }

            if ($childIds !== [] && $branchId > 0) {
                $allowedCount = User::children()
                    ->approved()
                    ->whereIn('id', $childIds)
                    ->where('branch_id', $branchId)
                    ->count();
                if ($allowedCount !== count($childIds)) {
                    $validator->errors()->add($prefix . 'branch_id', 'One or more selected children do not belong to this branch.');
                }
            }

            $date = $assessment['date'] ?? null;
            $time = $assessment['time'] ?? null;
            if (is_string($date) && $date !== '' && is_string($time) && trim($time) !== '') {
                $selectedDay = Carbon::parse($date)->startOfDay();
                if ($selectedDay->equalTo(now()->startOfDay())) {
                    $scheduled = $this->parseAssessmentDateTime($date, trim($time));
                    if ($scheduled !== null && $scheduled->lt(now())) {
                        $validator->errors()->add($prefix . 'time', 'For today\'s date, assessment time cannot be in the past.');
                    }
                }
            }

            if ($status !== 'publish' || $therapistId < 1) {
                continue;
            }

            $therapist = User::with(['therapistProfile', 'therapistServices'])->find($therapistId);
            if (! $therapist || ! $therapist->isTherapist()) {
                $validator->errors()->add($prefix . 'therapist_id', 'Invalid therapist selected.');
                continue;
            }

            $serviceIds = $serviceId > 0 ? [$serviceId] : [];
            if ($branchId > 0 && ! app(TherapistService::class)->therapistQualifiesForFilters($therapist, $branchId, $serviceIds, 'any')) {
                $validator->errors()->add($prefix . 'therapist_id', 'Selected therapist does not belong to the selected branch or offer this service.');
            }
        }
    }
}
