<?php

namespace App\Http\Controllers\Api\Integration;

use App\Http\Controllers\Controller;
use App\Http\Resources\Integration\AccountingEnrollmentResource;
use App\Http\Resources\Integration\AccountingPaymentResource;
use App\Models\Enrollment;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

/**
 * Read-only fee data for the FRC Accounting software. Records are returned in
 * (updated_at, id) order with a cursor, soft-deleted rows included, and only the
 * fields listed in the API resources; no personal data is exposed.
 */
class AccountingFinanceController extends Controller
{
    public function enrollments(Request $request): JsonResponse
    {
        $this->validateCursor($request);

        return $this->page($request, Enrollment::withTrashed(), AccountingEnrollmentResource::class);
    }

    public function payments(Request $request): JsonResponse
    {
        $validated = $this->validateCursor($request, [
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
        ]);

        $query = Payment::withTrashed()
            ->with(['enrollment' => fn ($enrollment) => $enrollment->withTrashed()])
            ->when($validated['date_from'] ?? null, fn (Builder $payments, string $from) => $payments->whereDate('payment_date', '>=', $from))
            ->when($validated['date_to'] ?? null, fn (Builder $payments, string $to) => $payments->whereDate('payment_date', '<=', $to));

        return $this->page($request, $query, AccountingPaymentResource::class);
    }

    /**
     * @param  array<string, array<int, string>>  $extra
     * @return array<string, mixed>
     */
    private function validateCursor(Request $request, array $extra = []): array
    {
        return $request->validate([
            'updated_since' => ['nullable', 'date', 'required_with:after_id'],
            'after_id' => ['nullable', 'integer', 'min:0'],
            'per_page' => ['nullable', 'integer'],
            ...$extra,
        ]);
    }

    /**
     * @param  Builder<\Illuminate\Database\Eloquent\Model>  $query
     * @param  class-string<JsonResource>  $resource
     */
    private function page(Request $request, Builder $query, string $resource): JsonResponse
    {
        $perPage = max(1, min(100, $request->integer('per_page', 50)));
        $table = $query->getModel()->getTable();
        $since = $request->filled('updated_since')
            ? Carbon::parse($request->string('updated_since')->toString())->setTimezone(config('app.timezone'))
            : null;
        $afterId = $request->integer('after_id');

        if ($since !== null) {
            $query->where(fn (Builder $cursor) => $cursor
                ->where($table.'.updated_at', '>', $since)
                ->orWhere(fn (Builder $sameSecond) => $sameSecond
                    ->where($table.'.updated_at', '=', $since)
                    ->where($table.'.id', '>', $afterId)));
        }

        $rows = $query->orderBy($table.'.updated_at')->orderBy($table.'.id')->limit($perPage + 1)->get();
        $hasMore = $rows->count() > $perPage;
        $rows = $rows->take($perPage)->values();
        $last = $rows->last();

        return response()->json([
            'data' => $resource::collection($rows)->resolve($request),
            'meta' => [
                'per_page' => $perPage,
                'has_more' => $hasMore,
                'next_updated_since' => $last?->updated_at?->toIso8601String() ?? $since?->toIso8601String(),
                'next_after_id' => $last?->id ?? ($since !== null ? $afterId : null),
                'server_time' => now()->toIso8601String(),
            ],
        ]);
    }
}
