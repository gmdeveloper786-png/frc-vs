<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ParentFeedbackForm extends Model
{
    use SoftDeletes;

    public const DEVELOPMENT_AREAS = [
        'communication_skills' => 'Communication Skills',
        'attention_learning_skills' => 'Attention & Learning Skills',
        'social_interaction' => 'Social Interaction',
        'daily_living_independence_skills' => 'Daily Living & Independence Skills',
        'behavior_emotional_regulation' => 'Behavior & Emotional Regulation',
        'motor_physical_skills' => 'Motor/Physical Skills',
    ];

    public const PROGRESS_RATINGS = [
        'excellent' => 'Excellent',
        'good' => 'Good',
        'satisfactory' => 'Satisfactory',
        'needs_improvement' => 'Needs Improvement',
    ];

    public const SATISFACTION_LEVELS = [
        'very_satisfied' => 'Very Satisfied',
        'satisfied' => 'Satisfied',
        'neutral' => 'Neutral',
        'dissatisfied' => 'Dissatisfied',
    ];

    public const THERAPY_NEEDS_OPTIONS = [
        'yes' => 'Yes',
        'partially' => 'Partially',
        'no' => 'No',
    ];

    public const YES_NO_OPTIONS = [
        'yes' => 'Yes',
        'no' => 'No',
    ];

    public const THANK_YOU_MESSAGE = 'Thank you for your valuable feedback. Your observations help us monitor progress and enhance the quality of services provided to your child.';

    protected $fillable = [
        'child_id',
        'service_id',
        'child_name',
        'parent_name',
        'feedback_date',
        'progress_evaluation',
        'satisfaction_level',
        'therapy_needs_met',
        'recommend_services',
        'positive_changes',
        'concerns_recommendations',
        'overall_rating',
    ];

    protected $casts = [
        'feedback_date' => 'date',
        'progress_evaluation' => 'array',
    ];

    public function child(): BelongsTo
    {
        return $this->belongsTo(User::class, 'child_id');
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function satisfactionLabel(): string
    {
        return self::SATISFACTION_LEVELS[$this->satisfaction_level] ?? ucfirst(str_replace('_', ' ', (string) $this->satisfaction_level));
    }

    public function therapyNeedsLabel(): string
    {
        return self::THERAPY_NEEDS_OPTIONS[$this->therapy_needs_met] ?? ucfirst((string) $this->therapy_needs_met);
    }

    public function recommendServicesLabel(): string
    {
        return self::YES_NO_OPTIONS[$this->recommend_services] ?? ucfirst((string) $this->recommend_services);
    }

    public function overallRatingLabel(): string
    {
        return self::PROGRESS_RATINGS[$this->overall_rating] ?? ucfirst(str_replace('_', ' ', (string) $this->overall_rating));
    }
}
