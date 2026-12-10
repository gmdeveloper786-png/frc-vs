<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\ApproveChildRequest;
use App\Http\Requests\ChildListFilterRequest;
use App\Http\Requests\RejectChildRequest;
use App\Http\Requests\StoreStaffChildRequest;
use App\Http\Requests\UpdateChildRequest;
use App\Models\Disability;
use App\Models\Role;
use App\Repositories\Interfaces\UserRepositoryInterface;
use App\Services\ChildApprovalService;
use App\Services\ChildRegistrationService;
use App\Services\SecureFileStorageService;
use App\Support\StaffBranchScope;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Staff-facing CRUD & approvals for child accounts (`/children/...`, routes `children.*`).
 *
 * Do not mix authenticated child portal features here — use dedicated controllers
 * (e.g. ChildEnrollmentController, ChildScheduleController, ChildPaymentController)
 * under `/my-*` routes so admin tooling stays isolated from the child's own login UX.
 */
class ChildController extends Controller
{
    public function __construct(
        private readonly UserRepositoryInterface $userRepository,
        private readonly ChildApprovalService $approvalService,
        private readonly ChildRegistrationService $registrationService,
        private readonly SecureFileStorageService $secureFiles,
    ) {}

    public function index(ChildListFilterRequest $request): View
    {
        $children = $this->userRepository->getChildren($request->validated(), 15, $request->user());

        return view('children.index', compact('children'));
    }

    public function export(ChildListFilterRequest $request, string $format): StreamedResponse|Response
    {
        $format = strtolower($format);
        abort_unless(in_array($format, ['csv', 'pdf'], true), 404);

        $rows  = $this->buildExportRows($request);
        $stamp = now()->format('Y-m-d_His');

        return match ($format) {
            'csv' => $this->csvExportResponse($rows, $stamp),
            'pdf' => $this->pdfExportResponse($rows, $stamp),
        };
    }

    public function print(ChildListFilterRequest $request): View
    {
        $rows = $this->buildExportRows($request);

        return view('children.print', compact('rows'));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function buildExportRows(ChildListFilterRequest $request): array
    {
        return $this->userRepository->getChildrenForExport($request->validated(), $request->user())
            ->values()
            ->map(function (\App\Models\User $c, int $index): array {
                $docCount = is_array($c->documents)
                    ? count(array_filter($c->documents, fn ($d): bool => is_string($d) && $d !== ''))
                    : 0;

                return [
                    'seq'               => $index + 1,
                    'id'                => $c->id,
                    'gr_number'         => $c->gr_number ?? '',
                    'full_name'         => $c->full_name ?? '',
                    'father_name'       => $c->father_name ?? '',
                    'nic'               => $c->nic ?? '',
                    'email'             => $c->email ?? '',
                    'phone_number'      => $c->phone_number ?? '',
                    'whatsapp_number'   => $c->whatsapp_number ?? '',
                    'gender'            => $c->gender ? ucfirst((string) $c->gender) : '',
                    'date_of_birth'     => $c->date_of_birth?->format('d M Y') ?? '',
                    'age'               => $c->age !== null ? (string) $c->age : '',
                    'address'           => $c->address ?? '',
                    'branch'            => $c->branch?->displayLabel() ?? $c->branch?->name ?? '',
                    'complaints'        => $c->disabilities->map(fn ($d) => $c->disabilityLabel($d))->implode(', '),
                    'parent_notes'      => $c->parent_notes ?? '',
                    'documents_count'   => (string) $docCount,
                    'assessments_count' => (string) ($c->child_assessments_count ?? 0),
                    'enrollments_count' => (string) ($c->enrollments_count ?? 0),
                    'status'            => $c->status ? ucfirst(str_replace('_', ' ', (string) $c->status)) : '',
                    'approved_by'       => $c->approvedBy?->full_name ?? '',
                    'approved_at'       => $c->approved_at?->format('d M Y, h:i A') ?? '',
                    'rejected_by'       => $c->rejectedBy?->full_name ?? '',
                    'rejected_at'       => $c->rejected_at?->format('d M Y, h:i A') ?? '',
                    'rejection_reason'  => $c->rejection_reason ?? '',
                    'created_at'        => $c->created_at?->format('d M Y, h:i A') ?? '',
                ];
            })
            ->all();
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     */
    private function csvExportResponse(array $rows, string $stamp): StreamedResponse
    {
        $filename = 'children_' . $stamp . '.csv';

        return response()->streamDownload(function () use ($rows, $filename): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['sep=,']);
            fputcsv($out, ['Faizan Rehabilitation Centre — Children Export']);
            fputcsv($out, ['Generated', frc_datetime()]);
            fputcsv($out, ['Export file', $filename]);
            fputcsv($out, ['Total Children', (string) count($rows)]);
            fputcsv($out, []);

            fputcsv($out, [
                '#',
                'ID',
                'GR Number',
                'Full Name',
                'Father Name',
                'NIC',
                'Email',
                'Phone',
                'WhatsApp',
                'Gender',
                'Date of Birth',
                'Age',
                'Address',
                'Branch',
                'Present Complaints',
                'Parent Notes',
                'Documents Count',
                'Assessments Count',
                'Enrollments Count',
                'Status',
                'Approved By',
                'Approved At',
                'Rejected By',
                'Rejected At',
                'Rejection Reason',
                'Registered At',
            ]);

            foreach ($rows as $r) {
                fputcsv($out, [
                    $r['seq'],
                    $r['id'],
                    $r['gr_number'],
                    $r['full_name'],
                    $r['father_name'],
                    $r['nic'],
                    $r['email'],
                    $r['phone_number'],
                    $r['whatsapp_number'],
                    $r['gender'],
                    $r['date_of_birth'],
                    $r['age'],
                    $r['address'],
                    $r['branch'],
                    $r['complaints'],
                    $r['parent_notes'],
                    $r['documents_count'],
                    $r['assessments_count'],
                    $r['enrollments_count'],
                    $r['status'],
                    $r['approved_by'],
                    $r['approved_at'],
                    $r['rejected_by'],
                    $r['rejected_at'],
                    $r['rejection_reason'],
                    $r['created_at'],
                ]);
            }
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     */
    private function pdfExportResponse(array $rows, string $stamp): Response
    {
        @ini_set('memory_limit', '512M');

        $pdf = Pdf::loadView('children.export-pdf', compact('rows'))
            ->setPaper('a4', 'landscape')
            ->setOption('isRemoteEnabled', false);

        return $pdf->stream('children_' . $stamp . '.pdf');
    }

    public function pendingApprovals(Request $request): View
    {
        $children = $this->userRepository->getPendingChildren(15, $request->user());

        return view('children.pending', compact('children'));
    }

    public function create(Request $request): View
    {
        $disabilities  = Disability::published()->orderedForPicker()->get();
        $branches      = StaffBranchScope::publishedBranchesFor($request->user());
        $lockedBranch  = StaffBranchScope::lockedBranchId($request->user());

        return view('children.create', compact('disabilities', 'branches', 'lockedBranch'));
    }

    public function store(StoreStaffChildRequest $request): RedirectResponse
    {
        $data = $request->validated();
        unset($data['documents']);

        $child = $this->registrationService->registerByStaff(
            $data,
            $request->user(),
            $request->file('documents', []),
        );

        $message = "{$child->full_name} has been registered and approved.";
        if (filled($child->gr_number)) {
            $message .= " GR Number: {$child->gr_number}.";
        }

        return redirect()
            ->route('children.show', $child->id)
            ->with('success', $message);
    }

    public function show(Request $request, int $id): View
    {
        $child = $this->userRepository->findById($id);
        abort_if(! $child || ! $child->isChild(), 404);
        $this->authorize('viewChild', $child);
        $enrollmentsCount = $child->enrollments()->count();
        $assessmentsCount = $child->assessments()->count();

        $child->load([
            'disabilities',
            'branch',
            'enrollments' => fn ($q) => $q
                ->with(['branch', 'service', 'therapist'])
                ->latest('id')
                ->limit(5),
            'assessments' => fn ($q) => $q
                ->with(['branch', 'services'])
                ->orderByDesc('date')
                ->orderByDesc('time')
                ->limit(5),
        ]);

        return view('children.show', compact('child', 'enrollmentsCount', 'assessmentsCount'));
    }

    public function edit(Request $request, int $id): View
    {
        $child = $this->userRepository->findById($id);
        abort_if(! $child || ! $child->isChild(), 404);
        $this->authorize('updateChild', $child);
        $child->load('disabilities');
        $disabilities = Disability::published()->orderedForPicker()->get();

        return view('children.edit', compact('child', 'disabilities'));
    }

    public function update(UpdateChildRequest $request, int $id): RedirectResponse
    {
        $child = $this->userRepository->findById($id);
        abort_if(! $child || ! $child->isChild(), 404);
        $this->authorize('updateChild', $child);

        $data           = $request->validated();
        $disabilityIds  = array_map('intval', $data['disability_ids'] ?? []);
        unset($data['disability_ids'], $data['other_disability'], $data['remove_documents']);

        $otherId = Disability::otherId();
        $hasOther = $otherId !== null && in_array((int) $otherId, $disabilityIds, true);
        $data['other_disability'] = $hasOther && filled($request->input('other_disability'))
            ? trim((string) $request->input('other_disability'))
            : null;

        if (empty($data['password'])) {
            unset($data['password']);
        }

        if ($request->user()->hasAnyRole([Role::SUPER_ADMIN, Role::ADMIN])) {
            $documents = is_array($child->documents) ? $child->documents : [];

            $toRemove = array_values(array_filter(
                (array) $request->input('remove_documents', []),
                fn ($path) => is_string($path) && $path !== '',
            ));

            if ($toRemove !== []) {
                $validRemovals = array_values(array_intersect($documents, $toRemove));
                foreach ($validRemovals as $path) {
                    $this->secureFiles->delete($path);
                }
                $documents = array_values(array_diff($documents, $validRemovals));
            }

            $newDocumentPaths = $this->secureFiles->storeMany(
                $request->file('documents', []),
                'children/documents',
            );

            if ($newDocumentPaths !== []) {
                $documents = array_values(array_merge($documents, $newDocumentPaths));
            }

            if ($toRemove !== [] || $newDocumentPaths !== []) {
                $data['documents'] = $documents;
            }
        }

        $this->userRepository->update($child, $data);
        $child->disabilities()->sync($disabilityIds);

        return redirect()->route('children.show', $child->id)->with('success', 'Child profile updated successfully.');
    }

    public function destroy(Request $request, int $id): RedirectResponse
    {
        $child = $this->userRepository->findById($id);
        abort_if(! $child || ! $child->isChild(), 404);
        $this->authorize('deleteChild', $child);

        $name = $child->full_name;
        $this->registrationService->delete($child);

        return redirect()->route('children.index')->with('success', "{$name} has been permanently removed from the system.");
    }

    public function approve(ApproveChildRequest $request, int $id): RedirectResponse
    {
        $child = $this->userRepository->findById($id);
        abort_if(! $child || ! $child->isChild(), 404);
        $this->authorize('approveChild', $child);

        $outcome = $this->approvalService->approve($child, $request->user());

        return redirect()->back()->with('success', $outcome->successMessage());
    }

    public function reject(RejectChildRequest $request, int $id): RedirectResponse
    {
        $child = $this->userRepository->findById($id);
        abort_if(! $child || ! $child->isChild(), 404);
        $this->authorize('approveChild', $child);

        $this->approvalService->reject($child, $request->user(), $request->rejection_reason);

        return redirect()->back()->with('success', "{$child->full_name}'s registration has been rejected.");
    }
}
