<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreStaffUserRequest;
use App\Http\Requests\UpdateStaffUserRequest;
use App\Models\Branch;
use App\Models\User;
use App\Services\StaffUserService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StaffUserController extends Controller
{
    public function __construct(private readonly StaffUserService $staffUsers) {}

    public function index(Request $request): View
    {
        abort_unless(
            $request->user()?->isSuperAdmin() || $request->user()?->hasPermission('view_staff_users'),
            403,
        );

        $users = $this->staffUsers->getStaffUsers($request->only(['search', 'role', 'status']));

        return view('super-admin.staff-users.index', compact('users'));
    }

    public function export(Request $request, string $format): StreamedResponse|Response
    {
        abort_unless(
            $request->user()?->isSuperAdmin() || $request->user()?->hasPermission('view_staff_users'),
            403,
        );

        $format = strtolower($format);
        abort_unless(in_array($format, ['csv', 'pdf'], true), 404);

        $rows  = $this->staffUsers->getExportRows($request->only(['search', 'role', 'status']));
        $stamp = now()->format('Y-m-d_His');

        return match ($format) {
            'csv' => $this->csvExportResponse($rows, $stamp),
            'pdf' => $this->pdfExportResponse($rows, $stamp),
        };
    }

    public function print(Request $request): View
    {
        abort_unless(
            $request->user()?->isSuperAdmin() || $request->user()?->hasPermission('view_staff_users'),
            403,
        );

        $rows = $this->staffUsers->getExportRows($request->only(['search', 'role', 'status']));

        return view('super-admin.staff-users.print', compact('rows'));
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     */
    private function csvExportResponse(array $rows, string $stamp): StreamedResponse
    {
        $filename = 'staff-users_' . $stamp . '.csv';

        return response()->streamDownload(function () use ($rows, $filename): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['sep=,']);
            fputcsv($out, ['Faizan Rehabilitation Centre — Staff Users Export']);
            fputcsv($out, ['Generated', frc_datetime()]);
            fputcsv($out, ['Export file', $filename]);
            fputcsv($out, ['Total Staff Users', (string) count($rows)]);
            fputcsv($out, []);

            fputcsv($out, [
                '#',
                'ID',
                'Full Name',
                'Father Name',
                'Email',
                'Phone',
                'WhatsApp',
                'Gender',
                'Date of Birth',
                'Address',
                'Role',
                'Branch',
                'City',
                'Status',
                'Created By',
                'Updated By',
                'Created At',
                'Updated At',
            ]);

            foreach ($rows as $r) {
                fputcsv($out, [
                    $r['seq'],
                    $r['id'],
                    $r['full_name'],
                    $r['father_name'],
                    $r['email'],
                    $r['phone_number'],
                    $r['whatsapp_number'],
                    $r['gender'],
                    $r['date_of_birth'],
                    $r['address'],
                    $r['role'],
                    $r['branch'],
                    $r['city'],
                    $r['status'],
                    $r['created_by'],
                    $r['updated_by'],
                    $r['created_at'],
                    $r['updated_at'],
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

        $pdf = Pdf::loadView('super-admin.staff-users.export-pdf', compact('rows'))
            ->setPaper('a4', 'landscape')
            ->setOption('isRemoteEnabled', false);

        return $pdf->stream('staff-users_' . $stamp . '.pdf');
    }

    public function create(Request $request): View
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $branches = Branch::published()->forDropdown()->orderedForDropdown()->get();

        return view('super-admin.staff-users.create', compact('branches'));
    }

    public function store(StoreStaffUserRequest $request): RedirectResponse
    {
        $this->staffUsers->createStaffUser($request->validated(), $request->user());

        return redirect()->route('super-admin.staff-users.index')->with('success', 'Staff user created successfully.');
    }

    public function edit(Request $request, User $user): View
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);
        $this->staffUsers->ensureStaffUser($user);
        $user->load(['role', 'branch']);
        $branches = Branch::published()->forDropdown()->orderedForDropdown()->get();

        return view('super-admin.staff-users.edit', compact('user', 'branches'));
    }

    public function update(UpdateStaffUserRequest $request, User $user): RedirectResponse
    {
        $this->staffUsers->ensureStaffUser($user);
        $this->staffUsers->updateStaffUser($user, $request->validated(), $request->user());

        return redirect()->route('super-admin.staff-users.index')->with('success', 'Staff user updated successfully.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);
        $this->staffUsers->ensureStaffUser($user);
        $this->staffUsers->deleteStaffUser($user, $request->user());

        return redirect()->route('super-admin.staff-users.index')->with('success', 'Staff user permanently deleted.');
    }

    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);
        $this->staffUsers->ensureStaffUser($user);
        $this->staffUsers->toggleUserStatus($user, $request->user());

        return redirect()->route('super-admin.staff-users.index')->with('success', 'Status updated.');
    }
}
