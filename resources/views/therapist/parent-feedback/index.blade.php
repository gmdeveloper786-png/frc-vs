@extends('layouts.app')
@section('title', 'Parent Feedback')
@section('page-title', 'Parent Feedback')

@push('styles')
<style>
.therapist-parent-feedback .feedback-actions {
    display: flex;
    align-items: center;
    gap: 7px;
}
</style>
@endpush

@section('content')
<div class="card-frc card-frc--list-page mb-4 therapist-parent-feedback">
    <div class="card-header-frc">
        <h6 class="card-title-frc mb-0">
            <i class="fa-solid fa-message me-2" style="color:var(--teal);"></i>
            Parent Feedback ({{ $feedbackForms->total() }})
        </h6>
    </div>

    @if($feedbackForms->isEmpty())
        <div class="empty-state py-5">
            <i class="fa-solid fa-message empty-icon" style="font-size:28px;"></i>
            <h5>No feedback submitted yet</h5>
            <p class="text-muted mb-0">No parent feedback is available for your assigned children.</p>
        </div>
    @else
        <div class="table-responsive">
            <table class="table-frc mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Date</th>
                        <th>Child</th>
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
                            <td style="white-space:nowrap;">
                                <span style="font-weight:600;color:var(--navy);">{{ $feedback->child?->full_name ?? $feedback->child_name }}</span>
                                @if($feedback->child?->gr_number)
                                    <span style="display:block;font-size:11px;font-family:monospace;color:var(--text-muted);">GR No: {{ $feedback->child->gr_number }}</span>
                                @endif
                            </td>
                            <td style="white-space:nowrap;">{{ $feedback->service?->name ?? '-' }}</td>
                            <td style="white-space:nowrap;">{{ $feedback->parent_name ?: '-' }}</td>
                            <td style="white-space:nowrap;"><span class="badge-status badge-publish">{{ $feedback->overallRatingLabel() }}</span></td>
                            <td>
                                <div class="feedback-actions">
                                    <a href="{{ route('therapist.parent-feedback.show', $feedback) }}" class="btn-outline-teal btn-sm-frc">
                                        <i class="fa-solid fa-eye"></i> View
                                    </a>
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
