<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDisabilityRequest;
use App\Models\Disability;
use App\Services\DisabilityService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DisabilityController extends Controller
{
    public function __construct(private readonly DisabilityService $service) {}

    public function index(Request $request): View
    {
        $disabilities = $this->service->getAll($request->only(['status', 'search']));

        return view('disabilities.index', compact('disabilities'));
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
                fputcsv($out, ['Present Complaints Full Directory Export', '', 'Generated', now()->format('d M Y, h:i A'), 'Total', count($rows)]);
                fputcsv($out, ['#', 'ID', 'Name', 'Status', 'Created By', 'Created At', 'Updated By', 'Updated At']);

                foreach ($rows as $r) {
                    fputcsv($out, [
                        $r['seq'],
                        $r['id'],
                        $r['name'],
                        $r['status'],
                        $r['created_by'],
                        $r['created_at'],
                        $r['updated_by'],
                        $r['updated_at'],
                    ]);
                }
                fclose($out);
            }, "present-complaints-export-{$dateSuffix}.csv", [
                'Content-Type' => 'text/csv; charset=UTF-8',
            ]);
        }

        $pdf = Pdf::loadView('disabilities.export-pdf', compact('rows'))
            ->setPaper('a4', 'landscape')
            ->setOption('isRemoteEnabled', false);

        return $pdf->stream("present-complaints-export-{$dateSuffix}.pdf");
    }

    public function print(Request $request): View
    {
        $rows = $this->service->getExportRows($request->only(['status', 'search']));

        return view('disabilities.print', compact('rows'));
    }

    public function create(): View
    {
        return view('disabilities.create');
    }

    public function store(StoreDisabilityRequest $request): RedirectResponse
    {
        $this->service->create($request->validated(), $request->user()->id);

        return redirect()->route('disabilities.index')->with('success', 'Present complaint created successfully.');
    }

    public function edit(Disability $disability): View
    {
        return view('disabilities.edit', compact('disability'));
    }

    public function update(StoreDisabilityRequest $request, Disability $disability): RedirectResponse
    {
        $this->service->update($disability, $request->validated(), $request->user()->id);

        return redirect()->route('disabilities.index')->with('success', 'Present complaint updated successfully.');
    }

    public function destroy(Disability $disability): RedirectResponse
    {
        if (! $this->service->delete($disability)) {
            return redirect()
                ->route('disabilities.index')
                ->with('error', 'Present complaint could not be deleted. Please try again.');
        }

        return redirect()->route('disabilities.index')->with('success', 'Present complaint permanently deleted.');
    }
}
