<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreServiceRequest;
use App\Models\Service;
use App\Services\ServiceManagementService;
use App\Support\AssessmentFormTemplateRegistry;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ServiceController extends Controller
{
    public function __construct(private readonly ServiceManagementService $service) {}

    public function index(Request $request): View
    {
        $services = $this->service->getAll($request->only(['status', 'search']));

        return view('services.index', compact('services'));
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
                fputcsv($out, ['Services Full Directory Export', '', 'Generated', now()->format('d M Y, h:i A'), 'Total', count($rows)]);
                fputcsv($out, ['#', 'ID', 'Name', 'Assessment Form', 'Status', 'Created By', 'Created At', 'Updated By', 'Updated At']);

                foreach ($rows as $r) {
                    fputcsv($out, [
                        $r['seq'],
                        $r['id'],
                        $r['name'],
                        $r['assessment_form'],
                        $r['status'],
                        $r['created_by'],
                        $r['created_at'],
                        $r['updated_by'],
                        $r['updated_at'],
                    ]);
                }
                fclose($out);
            }, "services-export-{$dateSuffix}.csv", [
                'Content-Type' => 'text/csv; charset=UTF-8',
            ]);
        }

        $pdf = Pdf::loadView('services.export-pdf', compact('rows'))
            ->setPaper('a4', 'landscape')
            ->setOption('isRemoteEnabled', false);

        return $pdf->stream("services-export-{$dateSuffix}.pdf");
    }

    public function print(Request $request): View
    {
        $rows = $this->service->getExportRows($request->only(['status', 'search']));

        return view('services.print', compact('rows'));
    }

    public function create(): View
    {
        $formTemplateOptions = AssessmentFormTemplateRegistry::options();

        return view('services.create', compact('formTemplateOptions'));
    }

    public function store(StoreServiceRequest $request): RedirectResponse
    {
        $this->service->create($request->validated(), $request->user()->id);

        return redirect()->route('services.index')->with('success', 'Service created successfully.');
    }

    public function edit(Service $service): View
    {
        $service->load('assessmentFormTemplate');
        $formTemplateOptions = AssessmentFormTemplateRegistry::options();

        return view('services.edit', compact('service', 'formTemplateOptions'));
    }

    public function update(StoreServiceRequest $request, Service $service): RedirectResponse
    {
        $this->service->update($service, $request->validated(), $request->user()->id);

        return redirect()->route('services.index')->with('success', 'Service updated successfully.');
    }

    public function destroy(Service $service): RedirectResponse
    {
        $this->service->delete($service);

        return redirect()->route('services.index')->with('success', 'Service permanently deleted.');
    }
}
