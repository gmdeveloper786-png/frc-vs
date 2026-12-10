<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBranchRequest;
use App\Models\Branch;
use App\Services\BranchService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BranchController extends Controller
{
    public function __construct(private readonly BranchService $service) {}

    public function index(Request $request): View
    {
        $branches = $this->service->getAll($request->only(['status', 'search']));

        return view('branches.index', compact('branches'));
    }

    public function export(Request $request, string $format): StreamedResponse|Response
    {
        $rows = $this->service->getExportRows($request->only(['status', 'search']));
        $dateSuffix = now()->format('Y-m-d');

        if ($format === 'csv') {
            return response()->streamDownload(function () use ($rows): void {
                $out = fopen('php://output', 'w');
                fwrite($out, "\xEF\xBB\xBF");
                fputcsv($out, ['sep=,']);
                fputcsv($out, ['Branches Full Directory Export', '', 'Generated', now()->format('d M Y, h:i A'), 'Total', count($rows)]);
                fputcsv($out, ['#', 'ID', 'Name', 'City', 'Phone', 'Address', 'Status', 'Created By', 'Created At', 'Updated By', 'Updated At']);

                foreach ($rows as $r) {
                    fputcsv($out, [
                        $r['seq'],
                        $r['id'],
                        $r['name'],
                        $r['city'],
                        $r['phone'],
                        $r['address'],
                        $r['status'],
                        $r['created_by'],
                        $r['created_at'],
                        $r['updated_by'],
                        $r['updated_at'],
                    ]);
                }
                fclose($out);
            }, "branches-export-{$dateSuffix}.csv", [
                'Content-Type' => 'text/csv; charset=UTF-8',
            ]);
        }

        $pdf = Pdf::loadView('branches.export-pdf', compact('rows'))
            ->setPaper('a4', 'landscape')
            ->setOption('isRemoteEnabled', false);

        return $pdf->stream("branches-export-{$dateSuffix}.pdf");
    }

    public function print(Request $request): View
    {
        $rows = $this->service->getExportRows($request->only(['status', 'search']));

        return view('branches.print', compact('rows'));
    }

    public function create(): View
    {
        return view('branches.create');
    }

    public function store(StoreBranchRequest $request): RedirectResponse
    {
        $this->service->create($request->validated(), $request->user()->id);

        return redirect()->route('branches.index')->with('success', 'Branch created successfully.');
    }

    public function edit(Branch $branch): View
    {
        return view('branches.edit', compact('branch'));
    }

    public function update(StoreBranchRequest $request, Branch $branch): RedirectResponse
    {
        $this->service->update($branch, $request->validated(), $request->user()->id);

        return redirect()->route('branches.index')->with('success', 'Branch updated successfully.');
    }

    public function destroy(Branch $branch): RedirectResponse
    {
        $this->service->delete($branch);

        return redirect()->route('branches.index')->with('success', 'Branch permanently deleted.');
    }
}
