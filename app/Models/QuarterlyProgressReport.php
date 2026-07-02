<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class QuarterlyProgressReport extends Model
{
    use SoftDeletes;

    public const KEY_AREAS = [
        'communication_skills'        => 'Communication Skills',
        'behavior_social_interaction' => 'Behavior & Social Interaction',
        'learning_school_readiness'   => 'Learning / School Readiness',
        'functional_independence'     => 'Functional Independence',
        'sensory_motor_development'   => 'Sensory / Motor Development',
    ];

    public const RATINGS = [
        'excellent'     => 'Excellent',
        'good'          => 'Good',
        'satisfactory'  => 'Satisfactory',
        'needs_support' => 'Needs Support',
    ];

    protected $fillable = [
        'child_id',
        'service_id',
        'therapist_id',
        'total_sessions',
        'report_date',
        'progress_overview',
        'key_areas',
        'overall_rating',
        'recommendations',
    ];

    protected $casts = [
        'report_date'    => 'date',
        'key_areas'      => 'array',
        'total_sessions' => 'integer',
    ];

    public function child(): BelongsTo
    {
        return $this->belongsTo(User::class, 'child_id');
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function therapist(): BelongsTo
    {
        return $this->belongsTo(User::class, 'therapist_id');
    }

    public function ratingLabel(): string
    {
        return self::RATINGS[$this->overall_rating] ?? ucfirst(str_replace('_', ' ', (string) $this->overall_rating));
    }
}
