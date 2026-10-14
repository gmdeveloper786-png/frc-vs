<?php

namespace App\Http\Resources\Integration;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Fee figures of an enrollment only: no child, therapist, discount reason or file, notes or zakat data.
 * Amounts are the stored columns (the Finance Report's "Pending" uses the stored remaining amount),
 * not the model accessors that recalculate paid and remaining amounts from payments.
 */
class AccountingEnrollmentResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'branch_id' => $this->branch_id,
            'service_id' => $this->service_id,
            'status' => $this->status,
            'payment_status' => $this->payment_status,
            'final_total' => $this->storedAmount('final_total'),
            'discount_amount' => $this->storedAmount('discount_amount'),
            'paid_amount' => $this->storedAmount('paid_amount'),
            'remaining_amount' => $this->storedAmount('remaining_amount'),
            'approved_at' => $this->approved_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'deleted_at' => $this->deleted_at?->toIso8601String(),
        ];
    }

    private function storedAmount(string $column): string
    {
        return number_format((float) ($this->resource->getAttributes()[$column] ?? 0), 2, '.', '');
    }
}
