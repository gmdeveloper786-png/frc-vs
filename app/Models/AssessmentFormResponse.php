<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssessmentFormResponse extends Model
{
    protected $fillable = [
        'assessment_id',
        'service_id',
        'assessment_form_template_id',
        'therapist_id',
        'branch_id',
        'template_snapshot',
        'data',
        'status',
        'submitted_at',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'template_snapshot' => 'array',
        'data'              => 'array',
        'submitted_at'      => 'datetime',
    ];

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(AssessmentFormTemplate::class, 'assessment_form_template_id');
    }

    public function therapist(): BelongsTo
    {
        return $this->belongsTo(User::class, 'therapist_id');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
