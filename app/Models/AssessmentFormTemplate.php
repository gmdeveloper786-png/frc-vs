<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssessmentFormTemplate extends Model
{
    protected $fillable = [
        'service_id',
        'template_key',
        'name',
        'status',
        'schema',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'schema' => 'array',
    ];

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function responses(): HasMany
    {
        return $this->hasMany(AssessmentFormResponse::class);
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
