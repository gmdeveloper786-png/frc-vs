@extends('layouts.app')
@section('title', 'Staff Users')
@section('page-title', 'Staff Users')

@push('styles')
<style>
.staff-users-pagination {
    margin-top: 0;
    padding: 1rem 1rem 1.25rem;
    width: 100%;
    overflow-x: auto;
    border-top: 1px solid var(--border-soft, #e5eaf0);
}
.staff-users-pagination > nav {
    width: 100%;
    max-width: 100%;
}
.staff-users-pagination .d-none.flex-sm-fill.d-sm-flex.align-items-sm-center.justify-content-sm-between {
    width: 100%;
    gap: 1rem 2rem;
    flex-wrap: wrap;
    align-items: center !important;
}
.staff-users-pagination .d-none.flex-sm-fill.d-sm-flex > div:first-child {
    flex: 1 1 auto;
    min-width: 0;
}
.staff-users-pagination .d-none.flex-sm-fill.d-sm-flex > div:first-child p.small {
    margin-bottom: 0;
    line-height: 1.5;
}
.staff-users-pagination .d-none.flex-sm-fill.d-sm-flex > div:last-child {
    flex: 0 0 auto;
    margin-left: auto;
}
.staff-users-pagination div.d-flex.flex-fill.d-sm-none {
    justify-content: center;
    width: 100%;
}
.staff-users-pagination .pagination {
    flex-wrap: wrap;
    justify-content: center;
    gap: 0.25rem;
    margin-bottom: 0;
}
.staff-users-pagination .page-link {
    border-radius: 8px;
    min-width: 2.25rem;
    text-align: center;
    color: var(--navy, #11517c);
}
.staff-users-pagination .page-item.active .page-link {
    background-color: var(--teal, #008080);
    border-color: var(--teal, #008080);
    color: #fff;
}
.staff-users-filters .filter-actions {
    display: flex;
    flex-direction: row;
    flex-wrap: wrap;
    gap: 10px;
    align-items: stretch;
}
.staff-users-filters .filter-actions .btn-teal,
.staff-users-filters .filter-actions .btn-outline-teal {
    flex: 1 1 calc(50% - 5px);
    justify-content: center;
    min-width: 0;
    text-align: center;
}
@media (min-width: 992px) {
    .staff-users-filters .filter-actions-label {
        visibility: hidden;
        display: block;
        height: 1.25rem;
        margin-bottom: 0.25rem;
    }
    .staff-users-filters .filter-actions .btn-teal,
    .staff-users-filters .filter-actions .btn-outline-teal {
        flex: 1 1 0;
        padding: 8px 10px;
        font-size: 13px;
        white-space: nowrap;
    }
}
</style>
@endpush

@section('content')
@php
    $exportQuery = http_build_query(array_filter(request()->only(['search', 'role', 'status']), fn ($v) => $v !== null && $v !== ''));
@endphp
<div class="card-frc card-frc--list-page mb-3">
    <div class="card-header-frc flex-wrap gap-2">
        <h6 class="card-title-frc mb-0"><i class="fa-solid fa-user-tie me-2" style="color:var(--teal);"></i>Staff users</h6>
        <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;">
            <a href="{{ route('super-admin.staff-users.export', ['format' => 'csv']) }}{{ $exportQuery ? '?' . $exportQuery : '' }}" class="btn-outline-teal" style="font-size:12px;padding:6px 12px;">
                <i class="fa-solid fa-file-csv me-1"></i> CSV
            </a>
            <a href="{{ route('super-admin.staff-users.export', ['format' => 'pdf']) }}{{ $exportQuery ? '?' . $exportQuery : '' }}" target="_blank" rel="noopener" class="btn-outline-teal" style="font-size:12px;padding:6px 12px;">
                <i class="fa-solid fa-file-pdf me-1"></i> PDF
            </a>
            <a href="{{ route('super-admin.staff-users.print') }}{{ $exportQuery ? '?' . $exportQuery : '' }}" target="_blank" rel="noopener" class="btn-outline-teal" style="font-size:12px;padding:6px 12px;">
                <i class="fa-solid fa-print me-1"></i> Print
            </a>
            @if(auth()->user()?->isSuperAdmin())
                <a href="{{ route('super-admin.staff-users.create') }}" class="btn-teal" style="font-size:13px;white-space:nowrap;"><i class="fa-solid fa-plus"></i> Add staff user</a>
            @endif
        </div>
    </div>
    <form method="GET" class="p-3 border-bottom list-filters staff-users-filters" style="border-color:var(--border-soft)!important;">
        <div class="row g-2 align-items-end">
            <div class="col-12 col-lg-4">
                <label class="form-label small text-muted mb-1">Search</label>
                <input type="text" name="search" class="form-control" placeholder="Name, email, or phone" value="{{ request('search') }}">
            </div>
            <div class="col-12 col-sm-6 col-lg-3">
                <label class="form-label small text-muted mb-1">Role</label>
                <select name="role" class="form-select">
                    <option value="">All roles</option>
                    <option value="admin" @selected(request('role') === 'admin')>Admin</option>
                    <option value="finance" @selected(request('role') === 'finance')>Finance</option>
                    <option value="approval_discount" @selected(request('role') === 'approval_discount')>Approval Discount</option>
                </select>
            </div>
            <div class="col-12 col-sm-6 col-lg-3">
                <label class="form-label small text-muted mb-1">Status</label>
                <select name="status" class="form-select">
                    <option value="">All statuses</option>
                    <option value="active" @selected(request('status') === 'active')>Active</option>
                    <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
                </select>
            </div>
            <div class="col-12 col-lg-2">
                <label class="form-label small text-muted mb-1 filter-actions-label" aria-hidden="true">&nbsp;</label>
                <div class="filter-actions">
                    <button type="submit" class="btn-teal">Filter</button>
                    <a href="{{ route('super-admin.staff-users.index') }}" class="btn-outline-teal">Reset</a>
                </div>
            </div>
        </div>
    </form>

    @if($users->isEmpty())
        <div class="empty-state py-5"><p class="text-muted mb-0">No staff users match your filters.</p></div>
    @else
        <div class="frc-table-wrap frc-table-wrap--wide table-scroll">
            <table class="table-frc mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Full name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Role</th>
                        <th>Branch</th>
                        <th>City</th>
                        <th>Status</th>
                        <th>Created</th>
                        @if(auth()->user()?->isSuperAdmin())
                            <th>Actions</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @foreach($users as $row)
                        <tr>
                            <td class="text-muted">{{ $users->firstItem() + $loop->index }}</td>
                            <td style="font-weight:500;color:var(--navy); white-space:nowrap;">{{ $row->full_name ?? '—' }}</td>
                            <td style="white-space:nowrap;">{{ $row->email ?? '—' }}</td>
                            <td style="white-space:nowrap;">{{ $row->phone_number ?? '—' }}</td>
                            <td><span class="badge-status badge-publish">{{ $row->role?->display_name ?? '—' }}</span></td>
                            <td style="white-space:nowrap;">{{ $row->branch?->name ?? '—' }}</td>
                            <td style="white-space:nowrap;">{{ $row->branch?->city ?? '—' }}</td>
                            <td>
                                @if($row->status === 'active')
                                    <span class="badge-status badge-approved">Active</span>
                                @else
                                    <span class="badge-status badge-draft">Inactive</span>
                                @endif
                            </td>
                            <td style="white-space:nowrap;">{{ $row->created_at?->format('d M Y') ?? '—' }}</td>
                            @if(auth()->user()?->isSuperAdmin())
                                <td style="white-space:nowrap;">
                                    <a href="{{ route('super-admin.staff-users.edit', $row) }}" class="btn-outline-teal" style="font-size:11px;padding:4px 8px;"><i class="fa-solid fa-pen"></i> Edit</a>
                                    @if((int) $row->id !== (int) auth()->id())
                                        <button type="button" class="btn-outline-teal border-warning text-warning" style="font-size:11px;padding:4px 8px;"
                                            data-bs-toggle="modal" data-bs-target="#toggleStaffModal"
                                            data-action="{{ route('super-admin.staff-users.toggle-status', $row) }}"
                                            data-name="{{ $row->full_name }}"
                                            data-next="{{ $row->status === 'active' ? 'deactivate' : 'activate' }}">
                                            {{ $row->status === 'active' ? 'Deactivate' : 'Activate' }}
                                        </button>
                                        <button type="button" class="btn-outline-teal border-danger text-danger" style="font-size:11px;padding:4px 8px;"
                                            data-bs-toggle="modal" data-bs-target="#deleteStaffModal"
                                            data-action="{{ route('super-admin.staff-users.destroy', $row) }}"
                                            data-name="{{ $row->full_name }}">
                                            <i class="fa-solid fa-trash"></i> Delete
                                        </button>
                                    @endif
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if($users->hasPages())
            <div class="staff-users-pagination" aria-label="Staff users pages">
                {{ $users->onEachSide(1)->links() }}
            </div>
        @endif
    @endif
</div>

{{-- Toggle status --}}
<div class="modal fade" id="toggleStaffModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius:12px;">
            <div class="modal-header">
                <h6 class="modal-title">Confirm status change</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="toggleStaffForm" method="post">
                @csrf
                @method('PATCH')
                <div class="modal-body">
                    <p class="mb-0 small" id="toggleStaffMessage"></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-outline-teal" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn-teal">Confirm</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Delete --}}
<div class="modal fade" id="deleteStaffModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius:12px;">
            <div class="modal-header">
                <h6 class="modal-title">Permanently delete staff user</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="deleteStaffForm" method="post">
                @csrf
                @method('DELETE')
                <div class="modal-body">
                    <p class="mb-0 small" id="deleteStaffMessage"></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-outline-teal" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn-teal" style="background:var(--danger);border-color:var(--danger);">Permanently delete</button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script nonce="{{ $cspNonce }}">
document.addEventListener('DOMContentLoaded', function () {
    var toggleModal = document.getElementById('toggleStaffModal');
    if (toggleModal) {
        toggleModal.addEventListener('show.bs.modal', function (event) {
            var btn = event.relatedTarget;
            var form = document.getElementById('toggleStaffForm');
            var msg = document.getElementById('toggleStaffMessage');
            if (!btn || !form || !msg) return;
            form.action = btn.getAttribute('data-action') || '#';
            var name = btn.getAttribute('data-name') || '';
            var next = btn.getAttribute('data-next') || '';
            msg.textContent = next === 'deactivate'
                ? 'Deactivate ' + name + '? They will not be able to sign in until reactivated.'
                : 'Activate ' + name + '? They will be able to sign in again.';
        });
    }
    var delModal = document.getElementById('deleteStaffModal');
    if (delModal) {
        delModal.addEventListener('show.bs.modal', function (event) {
            var btn = event.relatedTarget;
            var form = document.getElementById('deleteStaffForm');
            var msg = document.getElementById('deleteStaffMessage');
            if (!btn || !form || !msg) return;
            form.action = btn.getAttribute('data-action') || '#';
            msg.textContent = 'Permanently delete ' + (btn.getAttribute('data-name') || 'this user') + '? This cannot be undone.';
        });
    }
});
</script>
@endpush
@endsection
