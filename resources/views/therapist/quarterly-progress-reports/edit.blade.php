@extends('layouts.app')
@section('title', 'Edit Quarterly Progress Report')
@section('page-title', 'Edit Quarterly Progress Report')

@section('content')
<div class="mt-3 mb-3">
    <a href="{{ route('therapist.quarterly-progress-reports.show', $report) }}" class="btn-outline-teal">
        <i class="fa-solid fa-arrow-left"></i> Back
    </a>
</div>

<div class="card-frc card-frc--panel">
    <div class="card-header-frc">
        <h6 class="card-title-frc mb-0">
            <i class="fa-solid fa-file-pen me-2" style="color:var(--teal);"></i>
            Quarterly Progress Report
        </h6>
    </div>

    @include('therapist.quarterly-progress-reports._form', [
        'action' => route('therapist.quarterly-progress-reports.update', $report),
        'method' => 'PUT',
    ])
</div>
@endsection
