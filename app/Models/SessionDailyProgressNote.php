<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SessionDailyProgressNote extends Model
{
    public const BEHAVIOURS = [
        'cooperative'    => 'Cooperative',
        'cranky'         => 'Cranky',
        'restless'       => 'Restless',
        'irritable'      => 'Irritable',
        'distracted'     => 'Distracted',
        'engaged'        => 'Engaged',
        'hyperactive'    => 'Hyperactive',
        'non_compliant'  => 'Non-Compliant',
        'attentive'      => 'Attentive',
        'calm'           => 'Calm',
    ];

    public const SUPPORT_LEVELS = [
        'independent'    => 'Independent',
        'partial_support' => 'Partial Support',
        'full_support'   => 'Full Support',
    ];

    protected $fillable = [
        'enrollment_schedule_id',
        'occurrence_date',
        'session_number',
        'daily_progress',
        'child_behaviours',
        'support_level',
        'completed_by',
    ];

    protected $casts = [
        'occurrence_date'  => 'date',
        'child_behaviours' => 'array',
        'session_number'   => 'integer',
    ];

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(EnrollmentSchedule::class, 'enrollment_schedule_id');
    }

    public function completedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by');
    }

    public static function labelForBehaviour(string $key): string
    {
        return self::BEHAVIOURS[$key] ?? ucfirst(str_replace('_', ' ', $key));
    }

    public static function labelForSupportLevel(?string $level): string
    {
        return self::SUPPORT_LEVELS[$level] ?? ($level ? ucfirst(str_replace('_', ' ', $level)) : '—');
    }
}
