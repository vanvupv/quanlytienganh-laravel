<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserAssessment extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'assessment_id',
        'attempt_number',
        'mode',
        'question_ids',
        'score',
        'total_questions',
        'correct_count',
        'wrong_count',
        'blank_count',
        'earned_points',
        'max_points',
        'percentage',
        'is_passed',
        'status',
        'started_at',
        'finished_at',
        'duration_seconds',
    ];

    protected $casts = [
        'question_ids' => 'array',
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
        'earned_points' => 'float',
        'max_points' => 'float',
        'percentage' => 'float',
        'is_passed' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function assessment()
    {
        return $this->belongsTo(Assessment::class);
    }

    public function results()
    {
        return $this->hasMany(Result::class, 'user_assessment_id');
    }

    public static function formatSeconds(int $secs): string
    {
        $secs = max(0, $secs);
        $hours = intdiv($secs, 3600);
        $mins = intdiv($secs % 3600, 60);
        $rem = $secs % 60;

        if ($hours > 0) {
            return sprintf('%dg %02dp %02ds', $hours, $mins, $rem);
        }
        return sprintf('%02dp %02ds', $mins, $rem);
    }

    public function getDurationFormattedAttribute(): string
    {
        $secs = (int) $this->duration_seconds;
        if ($secs <= 0 && $this->started_at && $this->finished_at) {
            $secs = $this->finished_at->diffInSeconds($this->started_at);
        }

        return self::formatSeconds($secs);
    }
}
