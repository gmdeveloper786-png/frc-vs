<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\RejectPaymentRequest;
use App\Http\Requests\StoreChildPaymentSlipRequest;
use App\Http\Requests\StoreManualPaymentRequest;
use App\Http\Requests\VerifyPaymentRequest;
use App\Models\Branch;
use App\Models\Enrollment;
use App\Models\Payment;
use App\Repositories\Interfaces\UserRepositoryInterface;
use App\Services\ChildPortalService;
use App\Services\PaymentService;
use App\Services\ReceiptService;
use App\Support\StaffBranchScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PaymentController extends Controller
{
    public function __construct(
        private readonly PaymentService $paymentService,
        private readonly ReceiptService $receiptService,
        private readonly UserRepositoryInterface $userRepository,
        private readonly ChildPortalService $childPortalService,
    ) {}

    public function index(Request $request): View
    {
        $filters = $this->validatedPaymentFilters($request);
        $payments = $this->paymentService->getAll($filters);
        $branches = StaffBranchScope::publishedBranchesFor($request->user());

        return view('payments.index', compact('payments', 'branches'));
    }

    public function export(Request $request, string $format): StreamedResponse|Response
    {
        $rows = $this->paymentService->getExportRows($this->validatedPaymentFilters($request));
        $dateSuffix = now()->format('Y-m-d');

        if ($format === 'csv') {
            return response()->streamDownload(function () use ($rows): void {
                $out = fopen('php://output', 'w');
                fwrite($out, "\xEF\xBB\xBF");
                fputcsv($out, ['sep=,']);
                fputcsv($out, ['Payments Full Directory Export', '', 'Generated', now()->format('d M Y, h:i A'), 'Total', count($rows)]);
                fputcsv($out, [
                    '#',
                    'Payment ID',
                    'Receipt #',
                    'Enrollment #',
                    'Child Name',
                    'GR Number',
                    'Child NIC',
                    'Child Phone',
                    'Branch',
                    'Service',
                    'Therapist',
                    'Enrollment Total Fee',
                    'Enrollment Paid',
                    'Enrollment Remaining',
                    'Enrollment Payment Status',
                    'Payment Amount',
                    'Payment Method',
                    'Transaction Reference',
                    'Payment Date',
                    'Verification Status',
                    'Submitted By Role',
                    'Received By',
                    'Verified By',
                    'Verified At',
                    'Notes',
                    'Rejection Reason',
                    'Slip Uploaded',
                    'Recorded At',
                ]);

                foreach ($rows as $r) {
                    fputcsv($out, [
                        $r['seq'],
                        $r['id'],
                        $r['receipt_number'],
                        $r['enrollment_id'],
                        $r['child_name'],
                        $r['gr_number'],
                        $r['child_nic'],
                        $r['child_phone'],
                        $r['branch'],
                        $r['service'],
                        $r['therapist'],
                        $r['enrollment_total'],
                        $r['enrollment_paid'],
                        $r['enrollment_remaining'],
                        $r['enrollment_payment_status'],
                        $r['amount'],
                        $r['payment_method'],
                        $r['transaction_reference'],
                        $r['payment_date'],
                        $r['verification_status'],
                        $r['submitted_by_role'],
                        $r['received_by'],
                        $r['verified_by'],
                        $r['verified_at'],
                        $r['notes'],
                        $r['rejection_reason'],
                        $r['has_slip'],
                        $r['created_at'],
                    ]);
                }
                fclose($out);
            }, "payments-export-{$dateSuffix}.csv", [
                'Content-Type' => 'text/csv; charset=UTF-8',
            ]);
        }

        $pdf = Pdf::loadView('payments.export-pdf', compact('rows'))
            ->setPaper('a4', 'landscape')
            ->setOption('isRemoteEnabled', false);

        return $pdf->stream("payments-export-{$dateSuffix}.pdf");
    }

    public function print(Request $request): View
    {
        $rows = $this->paymentService->getExportRows($this->validatedPaymentFilters($request));

        return view('payments.print', compact('rows'));
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedPaymentFilters(Request $request): array
    {
        $validated = $request->validate([
            'status'                    => ['nullable', 'string', 'max:50'],
            'verification_status'       => ['nullable', 'string', 'max:50'],
            'enrollment_payment_status' => ['nullable', 'string', 'max:30'],
            'child_id'                  => ['nullable', 'integer', 'min:1'],
            'payment_method'            => ['nullable', 'string', 'max:30'],
            'date_from'                 => ['nullable', 'date'],
            'date_to'                   => ['nullable', 'date'],
            'branch_id'                 => ['nullable', 'integer', 'min:1'],
            'search'                    => ['nullable', 'string', 'max:120'],
        ]);

        return StaffBranchScope::paymentFiltersForStaff($request->user(), $validated);
    }

    public function pendingVerification(Request $request): View
    {
        $filters = StaffBranchScope::paymentFiltersForStaff($request->user(), [
            'status' => 'pending_verification',
        ]);
        $payments = $this->paymentService->getAll($filters);

        return view('payments.pending', compact('payments'));
    }

    public function createManual(Request $request): View
    {
        $user = $request->user();
        $enrollments = $this->paymentService->getEnrollmentsForManualPaymentPicker($user, 500);

        $preselectId = $request->integer('enrollment_id');
        if ($preselectId > 0 && ! $enrollments->contains('id', $preselectId)) {
            $extra = Enrollment::query()
                ->select(['id', 'child_id', 'branch_id', 'final_total', 'paid_amount', 'remaining_amount'])
                ->with(['child:id,full_name'])
                ->active()
                ->where('remaining_amount', '>', 0)
                ->find($preselectId);
            if ($extra && $extra->outstandingForSlipUpload() > 0) {
                $lockedBranch = StaffBranchScope::lockedBranchId($user);
                if ($lockedBranch === null || (int) $extra->branch_id === $lockedBranch) {
                    $enrollments->prepend($extra);
                }
            }
        }

        $enrollmentLookup = $enrollments->mapWithKeys(static function (Enrollment $e): array {
            return [
                $e->id => [
                    'id'                    => $e->id,
                    'child_name'            => $e->child?->full_name ?? '—',
                    'final_total'           => (float) $e->getRawOriginal('final_total'),
                    'paid_amount'           => (float) $e->getRawOriginal('paid_amount'),
                    'pending_verification'  => $e->sumPendingVerificationAmount(),
                    'collectible_amount'    => $e->outstandingForSlipUpload(),
                    'remaining_amount'      => (float) $e->getRawOriginal('remaining_amount'),
                ],
            ];
        });

        return view('payments.manual-create', compact('enrollments', 'enrollmentLookup'));
    }

    public function storeManual(StoreManualPaymentRequest $request): RedirectResponse
    {
        $payment = $this->paymentService->addManualPayment($request->validated(), $request->user());

        $receiptRoute = $request->user()->isFinance() ? 'finance.payments.receipt' : 'payments.receipt';
        $listRoute     = $request->user()->isFinance() ? 'finance.payments' : 'payments.index';

        if ($payment->hasPrintableReceipt()) {
            return redirect()->route($receiptRoute, $payment->id)->with('success', 'Cash payment recorded.');
        }

        return redirect()->route($listRoute)->with('success', 'Payment recorded.');
    }

    public function childSlipCreate(Request $request): Response
    {
        $child = $request->user();
        $picker = $this->childPortalService->getEnrollmentsForSlipPicker($child);
        $eligible = $this->childPortalService->getEnrollmentsForFeeSlipUpload($child);
        $requestedId = $request->query('enrollment_id');

        $enrollment = null;
        if ($requestedId !== null && $requestedId !== '') {
            $enrollment = $picker->firstWhere('id', (int) $requestedId);
        }
        if (! $enrollment) {
            $enrollment = $eligible->first() ?? $picker->first();
        }

        $pendingSlipAmount = $enrollment instanceof Enrollment
            ? $enrollment->sumPendingVerificationAmount()
            : 0.0;
        $uploadableAmount = $enrollment instanceof Enrollment
            ? $enrollment->outstandingForSlipUpload()
            : 0.0;

        $canUpload = $enrollment instanceof Enrollment && $uploadableAmount > 0;
        $hasVisibleEnrollments = $this->childPortalService->childHasVisibleEnrollment($child);

        $pendingOnlyEnrollment = null;
        if ($eligible->isEmpty() && $hasVisibleEnrollments && $picker->isNotEmpty()) {
            $pendingOnlyEnrollment = $picker->first(
                fn(Enrollment $e): bool => $e->sumPendingVerificationAmount() > 0
                    && $e->outstandingForSlipUpload() <= 0
            );
        }

        return response()
            ->view('payments.upload-slip', compact(
                'enrollment',
                'canUpload',
                'eligible',
                'picker',
                'hasVisibleEnrollments',
                'pendingSlipAmount',
                'uploadableAmount',
                'pendingOnlyEnrollment',
            ))
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache');
    }

    public function childSlipStore(StoreChildPaymentSlipRequest $request): RedirectResponse
    {
        $payment = $this->paymentService->childUploadSlip(
            $request->validated(),
            $request->user(),
            $request->file('payment_slip'),
        );

        return redirect()
            ->route('child.upload-slip', ['enrollment_id' => $payment->enrollment_id])
            ->with(
                'success',
                'Payment slip submitted for verification (' . frc_pkr($payment->amount) . '). Finance will verify it soon.'
            )
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }

    public function verify(VerifyPaymentRequest $request, int $id): RedirectResponse
    {
        $payment = $this->paymentService->findById($id);
        StaffBranchScope::enforcePaymentBranch($request->user(), $payment);
        $this->paymentService->verify($payment, $request->user());

        return redirect()->back()->with('success', 'Payment verified successfully.');
    }

    public function reject(RejectPaymentRequest $request, int $id): RedirectResponse
    {
        $payment = $this->paymentService->findById($id);
        StaffBranchScope::enforcePaymentBranch($request->user(), $payment);
        $this->paymentService->reject($payment, $request->user(), $request->rejection_reason);

        return redirect()->back()->with('success', 'Payment rejected.');
    }

    public function show(int $id): View
    {
        $payment = $this->paymentService->findById($id);
        $this->authorizePaymentDetailAccess($payment);

        return view('payments.show', compact('payment'));
    }

    public function receipt(Request $request, int $id): View|\Illuminate\Http\Response
    {
        $payment = $this->paymentService->findById($id);
        $this->authorizeReceiptAccess($payment);
        abort_unless($payment->hasPrintableReceipt(), 404);

        $receipt = $this->receiptService->getReceiptData($payment);

        if ($request->boolean('pdf')) {
            $safeName = preg_replace('/[^A-Za-z0-9\-_]/', '_', (string) $payment->receipt_number) ?: 'receipt';
            $pdf = Pdf::loadView('payments.receipt-pdf', compact('payment', 'receipt'))
                ->setPaper('a4', 'portrait');

            return $request->boolean('inline')
                ? $pdf->stream($safeName . '.pdf')
                : $pdf->download($safeName . '.pdf');
        }

        return view('payments.receipt', compact('payment', 'receipt'));
    }

    private function authorizePaymentDetailAccess(Payment $payment): void
    {
        $this->authorize('view', $payment);
        StaffBranchScope::enforcePaymentBranch(auth()->user(), $payment);
    }

    private function authorizeReceiptAccess(Payment $payment): void
    {
        $this->authorize('viewReceipt', $payment);
        StaffBranchScope::enforcePaymentBranch(auth()->user(), $payment);
    }
}
