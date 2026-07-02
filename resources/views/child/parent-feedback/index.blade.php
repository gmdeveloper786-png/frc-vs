@extends('layouts.app')
@section('title', 'Parent Feedback')
@section('page-title', 'Parent Feedback')

@push('styles')
<style>
.parent-feedback-index .parent-feedback-actions {
    display: flex;
    gap: 7px;
    align-items: center;
    flex-wrap: wrap;
}
.parent-feedback-index .parent-feedback-delete {
    border-color: var(--danger);
    color: var(--danger);
}
.parent-feedback-index .parent-feedback-delete:hover {
    background: var(--danger);
    color: #fff;
}
@media (max-width: 575.98px) {
    .parent-feedback-index .card-header-frc {
        align-items: stretch;
        gap: 10px;
    }
    .parent-feedback-index .btn-view-all {
        justify-content: center;
        width: 100%;
    }
}
</style>
@endpush

@section('content')
<div class="card-frc card-frc--list-page mb-4 parent-feedback-index">
    <div class="card-header-frc">
        <h6 class="card-title-frc mb-0">
            <i class="fa-solid fa-message me-2" style="color:var(--teal);"></i>
            Parent Feedback ({{ $feedbackForms->total() }})
        </h6>
        <a href="{{ route('child.parent-feedback.create') }}" class="btn-teal btn-view-all" style="white-space:nowrap;">
            <i class="fa-solid fa-plus"></i> Add Feedback
        </a>
    </div>

    @if($feedbackForms->isEmpty())
        <div class="empty-state py-5">
            <i class="fa-solid fa-message empty-icon" style="font-size:28px;"></i>
            <h5>No feedback submitted yet</h5>
            <p class="text-muted mb-0">Submit parent feedback for your enrolled programme.</p>
            <a href="{{ route('child.parent-feedback.create') }}" class="btn-teal mt-3">Add Feedback</a>
        </div>
    @else
        <div class="table-responsive">
            <table class="table-frc mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Date</th>
                        <th>Program</th>
                        <th>Parent Name</th>
                        <th>Overall Rating</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($feedbackForms as $feedback)
                        <tr>
                            <td style="color:var(--text-muted);white-space:nowrap;">{{ $feedbackForms->firstItem() + $loop->index }}</td>
                            <td style="font-weight:500;white-space:nowrap;">{{ $feedback->feedback_date?->format('d M Y') ?? '-' }}</td>
                            <td style="white-space:nowrap;">{{ $feedback->service?->name ?? '-' }}</td>
                            <td style="white-space:nowrap;">{{ $feedback->parent_name ?: '-' }}</td>
                            <td style="white-space:nowrap;"><span class="badge-status badge-publish">{{ $feedback->overallRatingLabel() }}</span></td>
                            <td>
                                <div class="parent-feedback-actions">
                                    <a href="{{ route('child.parent-feedback.show', $feedback) }}" class="btn-outline-teal btn-sm-frc">
                                        <i class="fa-solid fa-eye"></i> View
                                    </a>
                                    <a href="{{ route('child.parent-feedback.edit', $feedback) }}" class="btn-outline-teal btn-sm-frc">
                                        <i class="fa-solid fa-pen"></i> Edit
                                    </a>
                                    <form action="{{ route('child.parent-feedback.destroy', $feedback) }}" method="POST" class="m-0">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-outline-teal btn-sm-frc parent-feedback-delete" data-confirm="Delete this feedback form?">
                                            <i class="fa-solid fa-trash"></i> Delete
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if($feedbackForms->hasPages())
            <div class="frc-list-pagination" aria-label="Parent feedback pages">
                {{ $feedbackForms->onEachSide(1)->links() }}
            </div>
        @endif
    @endif
</div>
@endsection
