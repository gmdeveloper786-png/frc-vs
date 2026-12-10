@extends('layouts.app')
@section('title', 'Children')
@section('page-title', 'Children')

@push('styles')
<style>
.children-index-pagination {
    margin-top: 0;
    padding: 1rem 1rem 1.25rem;
    width: 100%;
    overflow-x: auto;
    border-top: 1px solid var(--border-soft, #e5eaf0);
}
.children-index-pagination > nav {
    width: 100%;
    max-width: 100%;
}
.children-index-pagination .d-none.flex-sm-fill.d-sm-flex.align-items-sm-center.justify-content-sm-between {
    width: 100%;
    gap: 1rem 2rem;
    flex-wrap: wrap;
    align-items: center !important;
}
.children-index-pagination .d-none.flex-sm-fill.d-sm-flex > div:first-child {
    flex: 1 1 auto;
    min-width: 0;
}
.children-index-pagination .d-none.flex-sm-fill.d-sm-flex > div:first-child p.small {
    margin-bottom: 0;
    line-height: 1.5;
}
.children-index-pagination .d-none.flex-sm-fill.d-sm-flex > div:last-child {
    flex: 0 0 auto;
    margin-left: auto;
}
.children-index-pagination div.d-flex.flex-fill.d-sm-none {
    justify-content: center;
    width: 100%;
}
.children-index-pagination .pagination {
    flex-wrap: wrap;
    justify-content: center;
    gap: 0.25rem;
    margin-bottom: 0;
}
.children-index-pagination .page-link {
    border-radius: 8px;
    min-width: 2.25rem;
    text-align: center;
    color: var(--navy, #11517c);
}
.children-index-pagination .page-item.active .page-link {
    background-color: var(--teal, #008080);
    border-color: var(--teal, #008080);
    color: #fff;
}
.children-index-filters .filter-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
}
.children-index-filters .filter-actions .btn-teal,
.children-index-filters .filter-actions .btn-outline-teal {
    flex: 1 1 calc(50% - 5px);
    justify-content: center;
    min-width: 0;
    text-align: center;
}
@media (min-width: 576px) and (max-width: 991.98px) {
    .children-index-filters .filter-actions .btn-teal,
    .children-index-filters .filter-actions .btn-outline-teal {
        flex: 1 1 auto;
        min-width: 7.5rem;
    }
}
@media (min-width: 992px) {
    .children-index-filters .filter-actions-label {
        visibility: hidden;
        display: block;
        height: 1.25rem;
        margin-bottom: 0.25rem;
    }
    .children-index-filters .filter-actions {
        flex-wrap: nowrap;
    }
    .children-index-filters .filter-actions .btn-teal,
    .children-index-filters .filter-actions .btn-outline-teal {
        flex: 0 0 auto;
        width: auto;
        padding: 8px 16px;
        font-size: 13px;
        white-space: nowrap;
    }
}
</style>
@endpush

@section('content')
{{-- Filters --}}
<div class="card-frc card-frc--list-page mb-3">
    <form method="GET" class="list-filters children-index-filters">
        <div class="row g-2 align-items-end form-frc">
            <div class="col-12 col-lg-4">
                <label class="form-label small text-muted mb-1">Search</label>
                <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="GR number, name, NIC, email, phone...">
            </div>
            <div class="col-12 col-sm-6 col-lg-2">
                <label class="form-label small text-muted mb-1">Status</label>
                <select name="status" class="form-control">
                    <option value="">All Statuses</option>
                    @foreach(['pending','approved','rejected','active','inactive'] as $s)
                        <option value="{{ $s }}" {{ request('status') == $s ? 'selected' : '' }}>{{ ucfirst($s) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-sm-6 col-lg-2">
                <label class="form-label small text-muted mb-1">Assessments</label>
                <select name="has_assessments" class="form-control">
                    <option value="">All</option>
                    <option value="yes" @selected(request('has_assessments') === 'yes')>With assessments</option>
                    <option value="no" @selected(request('has_assessments') === 'no')>Without assessments</option>
                </select>
            </div>
            <div class="col-12 col-sm-6 col-lg-2">
                <label class="form-label small text-muted mb-1">Enrollments</label>
                <select name="has_enrollments" class="form-control">
                    <option value="">All</option>
                    <option value="yes" @selected(request('has_enrollments') === 'yes')>With enrollments</option>
                    <option value="no" @selected(request('has_enrollments') === 'no')>Without enrollments</option>
                </select>
            </div>
            <div class="col-12 col-sm-6 col-lg-2">
                <label class="form-label small text-muted mb-1 filter-actions-label" aria-hidden="true">&nbsp;</label>
                <div class="filter-actions">
                    <button type="submit" class="btn-teal">Filter</button>
                    @if(request()->hasAny(['search', 'status', 'has_assessments', 'has_enrollments']))
                        <a href="{{ route('children.index') }}" class="btn-outline-teal">Clear</a>
                    @endif
                </div>
            </div>
        </div>
    </form>
</div>

@php
    $exportQuery = http_build_query(array_filter(request()->only(['search', 'status', 'has_assessments', 'has_enrollments']), fn ($v) => $v !== null && $v !== ''));
@endphp
<div class="card-frc card-frc--list-page">
    <div class="card-header-frc flex-wrap gap-2">
        <h6 class="card-title-frc"><i class="fa-solid fa-children me-2" style="color:var(--teal);"></i>All Children ({{ $children->total() }})</h6>
        <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
            <a href="{{ route('children.export', ['format' => 'csv']) }}{{ $exportQuery ? '?' . $exportQuery : '' }}" class="btn-outline-teal" style="font-size:12px;padding:6px 12px;">
                <i class="fa-solid fa-file-csv me-1"></i> CSV
            </a>
            <a href="{{ route('children.export', ['format' => 'pdf']) }}{{ $exportQuery ? '?' . $exportQuery : '' }}" target="_blank" rel="noopener" class="btn-outline-teal" style="font-size:12px;padding:6px 12px;">
                <i class="fa-solid fa-file-pdf me-1"></i> PDF
            </a>
            <a href="{{ route('children.print') }}{{ $exportQuery ? '?' . $exportQuery : '' }}" target="_blank" rel="noopener" class="btn-outline-teal" style="font-size:12px;padding:6px 12px;">
                <i class="fa-solid fa-print me-1"></i> Print
            </a>
            @if(auth()->user()?->hasPermission('register_children'))
                <a href="{{ route('children.create') }}" class="btn-teal btn-view-all" style="font-size:13px;white-space:nowrap;">
                    <i class="fa-solid fa-user-plus"></i> Register Child
                </a>
            @endif
            @if(auth()->user()?->hasPermission('approve_children'))
                <a href="{{ route('children.pending') }}" class="btn-outline-teal btn-view-all" style="font-size:13px;white-space:nowrap;">
                    <i class="fa-solid fa-user-clock"></i> Pending Approvals
                </a>
            @endif
        </div>
    </div>

    @if($children->isEmpty())
        <div class="empty-state">
            <i class="fa-solid fa-children empty-icon"></i>
            <h5>No Children Found</h5>
            <p>No children match your current filters.</p>
        </div>
    @else
        <div class="frc-table-wrap frc-table-wrap--wide table-scroll">
            <table class="table-frc mb-0">
                <thead>
                    <tr>
                        <th>GR No.</th><th>Name</th><th>NIC</th><th>Branch</th><th>Email</th><th>Phone</th><th>Age</th><th>Gender</th><th>Status</th>
                        @if(auth()->user()?->hasPermission('manage_assessments') || auth()->user()?->hasPermission('view_enrollments') || auth()->user()?->hasPermission('manage_enrollments'))
                            <th class="text-center">Assessments</th><th class="text-center">Enrollments</th>
                        @endif
                        <th>Registered</th><th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($children as $child)
                        <tr>
                            <td style="font-size:13px;font-family:monospace;white-space:nowrap;">{{ $child->gr_number ?? '—' }}</td>
                            <td style="font-weight:600;color:var(--navy); white-space:nowrap;">
                                {{ $child->full_name ?? '—' }}
                            </td>
                            <td style="font-size:13px;font-family:monospace;white-space:nowrap;">{{ $child->nic ?? '—' }}</td>
                            <td style="font-size:13px; white-space:nowrap;">{{ $child->branch?->displayLabel() ?? '—' }}</td>
                            <td style="font-size:13px; white-space:nowrap;">{{ $child->email ?? '—' }}</td>
                            <td style="font-size:13px; white-space:nowrap;">{{ $child->phone_number ?? '—' }}</td>
                            <td style="font-size:13px; white-space:nowrap;">{{ $child->age ? $child->age.'y' : '—' }}</td>
                            <td style="font-size:13px; white-space:nowrap;">{{ ucfirst($child->gender ?? '—') }}</td>
                            <td style="white-space:nowrap;"><span class="badge-status badge-{{ $child->status }}">{{ ucfirst(str_replace('_',' ', $child->status)) }}</span></td>
                            @if(auth()->user()?->hasPermission('manage_assessments') || auth()->user()?->hasPermission('view_enrollments') || auth()->user()?->hasPermission('manage_enrollments'))
                                <td class="text-center" style="font-size:13px;">
                                    @php $assessmentCount = (int) ($child->child_assessments_count ?? 0); @endphp
                                    @if($assessmentCount > 0 && auth()->user()?->hasPermission('manage_assessments'))
                                        <a href="{{ route('assessments.index', ['child_id' => $child->id]) }}" class="text-decoration-none" style="color:var(--navy);font-weight:600;" title="View assessments">{{ $assessmentCount }}</a>
                                    @else
                                        <span class="text-muted">{{ $assessmentCount }}</span>
                                    @endif
                                </td>
                                <td class="text-center" style="font-size:13px;">
                                    @php $enrollmentCount = (int) ($child->enrollments_count ?? 0); @endphp
                                    @if($enrollmentCount > 0 && (auth()->user()?->hasPermission('view_enrollments') || auth()->user()?->hasPermission('manage_enrollments')))
                                        <a href="{{ route('enrollments.index', ['child_id' => $child->id]) }}" class="text-decoration-none" style="color:var(--navy);font-weight:600;" title="View enrollments">{{ $enrollmentCount }}</a>
                                    @else
                                        <span class="text-muted">{{ $enrollmentCount }}</span>
                                    @endif
                                </td>
                            @endif
                            <td style="font-size:13px;color:var(--text-muted); white-space:nowrap;">{{ $child->created_at?->format('d M Y') ?? '—' }}</td>
                            <td style="white-space:nowrap;">
                                <div style="display:flex;gap:6px;">
                                    <a href="{{ route('children.show', $child->id) }}" class="btn-outline-teal" style="font-size:12px;padding:4px 10px;" title="View"><i class="fa-solid fa-eye"></i></a>
                                    @can('updateChild', $child)
                                        <a href="{{ route('children.edit', $child->id) }}" class="btn-outline-teal" style="font-size:12px;padding:4px 10px;" title="Edit"><i class="fa-solid fa-pen"></i></a>
                                    @endcan
                                    @can('deleteChild', $child)
                                        <form action="{{ route('children.destroy', $child->id) }}" method="POST" style="display:inline;">
                                        @csrf @method('DELETE')
                                        <button type="submit" title="Delete" style="background:none;border:1.5px solid var(--danger);color:var(--danger);border-radius:var(--radius-btn);padding:4px 10px;cursor:pointer;font-size:12px;"
                                            data-confirm="Permanently delete {{ $child->full_name }}? This cannot be undone."><i class="fa-solid fa-trash"></i></button>
                                    </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if($children->hasPages())
            <div class="children-index-pagination" aria-label="Children list pages">
                {{ $children->onEachSide(1)->links() }}
            </div>
        @endif
    @endif
</div>
@endsection
