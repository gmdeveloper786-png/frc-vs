@extends('layouts.app')
@section('title', 'Edit Parent Feedback')
@section('page-title', 'Edit Parent Feedback')

@section('content')
<div class="mt-3 mb-3">
    <a href="{{ route('child.parent-feedback.show', $feedback) }}" class="btn-outline-teal">
        <i class="fa-solid fa-arrow-left"></i> Back
    </a>
</div>

<div class="card-frc card-frc--panel">
    <div class="card-header-frc">
        <h6 class="card-title-frc mb-0">
            <i class="fa-solid fa-message me-2" style="color:var(--teal);"></i>
            Parent Feedback Form
        </h6>
    </div>

    @include('child.parent-feedback._form', [
        'action' => route('child.parent-feedback.update', $feedback),
        'method' => 'PUT',
    ])
</div>
@endsection
