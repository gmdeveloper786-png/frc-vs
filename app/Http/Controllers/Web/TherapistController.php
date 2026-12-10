<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTherapistRequest;
use App\Http\Requests\UpdateTherapistRequest;
use App\Models\Service;
use App\Support\StaffBranchScope;
use App\Services\TherapistService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TherapistController extends Controller
{
    public function __construct(private readonly TherapistService $service) {}

    public function index(Request $request): View
    {
        $filters = $request->only(['branch_id', 'status', 'search']);
        if ($lockedBranch = StaffBranchScope::lockedBranchId($request->user())) {
            $filters['branch_id'] = $lockedBranch;
        }

        $therapists = $this->service->getAll($filters);
        $branches   = StaffBranchScope::publishedBranchesFor($request->user());

        return view('therapists.index', compact('therapists', 'branches'));
    }

    public function export(Request $request, string $format): StreamedResponse|Response
    {
        $format = strtolower($format);
        abort_unless(in_array($format, ['csv', 'pdf'], true), 404);

        $filters = $this->resolvedListFilters($request);
        $rows    = $this->service->getExportRows($filters);
        $stamp   = now()->format('Y-m-d_His');

        return match ($format) {
            'csv' => $this->csvExportResponse($rows, $stamp),
            'pdf' => $this->pdfExportResponse($rows, $stamp),
        };
    }

    public function print(Request $request): View
    {
        $filters = $this->resolvedListFilters($request);
        $rows    = $this->service->getExportRows($filters);

        return view('therapists.print', compact('rows'));
    }

    /**
     * @return array<string, mixed>
     */
    private function resolvedListFilters(Request $request): array
    {
        $filters = $request->only(['branch_id', 'status', 'search']);
        if ($lockedBranch = StaffBranchScope::lockedBranchId($request->user())) {
            $filters['branch_id'] = $lockedBranch;
        }

        return $filters;
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     */
    private function csvExportResponse(array $rows, string $stamp): StreamedResponse
    {
        $filename = 'therapists_' . $stamp . '.csv';

        return response()->streamDownload(function () use ($rows, $filename): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['sep=,']);
            fputcsv($out, ['Faizan Rehabilitation Centre — Therapists Export']);
            fputcsv($out, ['Generated', frc_datetime()]);
            fputcsv($out, ['Export file', $filename]);
            fputcsv($out, ['Total Therapists', (string) count($rows)]);
            fputcsv($out, []);

            fputcsv($out, [
                '#',
                'ID',
                'Full Name',
                'Father Name',
                'Email',
                'CNIC',
                'Phone',
                'WhatsApp',
                'Gender',
                'Date of Birth',
                'Age',
                'Address',
                'Branch',
                'Qualification',
                'Services',
                'Working Days',
                'Schedule Time',
                'Break Time',
                'Documents Count',
                'Account Status',
                'Profile Status',
                'Registered At',
            ]);

            foreach ($rows as $r) {
                fputcsv($out, [
                    $r['seq'],
                    $r['id'],
                    $r['full_name'],
                    $r['father_name'],
                    $r['email'],
                    $r['cnic_number'],
                    $r['phone_number'],
                    $r['whatsapp_number'],
                    $r['gender'],
                    $r['date_of_birth'],
                    $r['age'],
                    $r['address'],
                    $r['branch'],
                    $r['qualification'],
                    $r['services'],
                    $r['working_days'],
                    $r['available_slots'],
                    $r['break_time'],
                    $r['documents_count'],
                    $r['account_status'],
                    $r['profile_status'],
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

        $pdf = Pdf::loadView('therapists.export-pdf', compact('rows'))
            ->setPaper('a4', 'landscape')
            ->setOption('isRemoteEnabled', false);

        return $pdf->stream('therapists_' . $stamp . '.pdf');
    }

    public function create(Request $request): View
    {
        $branches = StaffBranchScope::publishedBranchesFor($request->user());
        $services = Service::published()->orderBy('name')->get();

        return view('therapists.create', compact('branches', 'services'));
    }

    public function store(StoreTherapistRequest $request): RedirectResponse
    {
        $data = $request->safe()->except(['documents']);
        $this->service->create($data, $request->file('documents', []));

        return redirect()->route('therapists.index')->with('success', 'Therapist created successfully.');
    }

    public function show(Request $request, int $id): View
    {
        $therapist = $this->service->findById($id);
        StaffBranchScope::enforceTherapistBranch($request->user(), $therapist);

        return view('therapists.show', compact('therapist'));
    }

    public function edit(Request $request, int $id): View
    {
        $therapist = $this->service->findById($id);
        StaffBranchScope::enforceTherapistBranch($request->user(), $therapist);
        $branches  = StaffBranchScope::publishedBranchesFor($request->user());
        $services  = Service::published()->orderBy('name')->get();

        return view('therapists.edit', compact('therapist', 'branches', 'services'));
    }

    public function update(UpdateTherapistRequest $request, int $id): RedirectResponse
    {
        $therapist = $this->service->findById($id);
        StaffBranchScope::enforceTherapistBranch($request->user(), $therapist);
        $data = $request->safe()->except(['documents']);
        $this->service->update($therapist, $data, $request->file('documents', []));

        return redirect()->route('therapists.index')->with('success', 'Therapist updated successfully.');
    }

    public function destroy(Request $request, int $id): RedirectResponse
    {
        $therapist = $this->service->findById($id);
        StaffBranchScope::enforceTherapistBranch($request->user(), $therapist);
        $this->service->delete($therapist);

        return redirect()->route('therapists.index')->with('success', 'Therapist permanently deleted.');
    }
}
