<?php

namespace App\Http\Resources\Integration;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** A fee payment without personal data: no child, staff, slip, transaction reference, notes or rejection reason. */
class AccountingPaymentResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $enrollment = $this->enrollment;

        return [
            'id' => $this->id,
            'receipt_number' => $this->receipt_number,
            'enrollment_id' => $this->enrollment_id,
            'amount' => (string) $this->amount,
            'payment_method' => $this->payment_method,
            'status' => $this->status,
            'payment_date' => $this->payment_date?->format('Y-m-d'),
            'verified_at' => $this->verified_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'deleted_at' => $this->deleted_at?->toIso8601String(),
            'enrollment' => $enrollment === null ? null : [
                'id' => $enrollment->id,
                'branch_id' => $enrollment->branch_id,
                'service_id' => $enrollment->service_id,
                'status' => $enrollment->status,
                'updated_at' => $enrollment->updated_at?->toIso8601String(),
            ],
        ];
    }
}
