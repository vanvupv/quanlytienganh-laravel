<?php

namespace App\Models\Grammar;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GrammarPeriodicAssessment extends Model
{
    use HasFactory;

    protected $table = 'grammar_periodic_assessments';

    protected $fillable = [
        'title',
        'period_type',
        'period_label',
        'scope_type',
        'lesson_ids',
        'total_questions',
        'correct_questions',
        'score',
        'passing_score',
        'passed',
        'duration_seconds',
        'details',
        'weak_lesson_ids',
        'notes',
        'completed_at',
    ];

    protected $casts = [
        'lesson_ids' => 'array',
        'details' => 'array',
        'weak_lesson_ids' => 'array',
        'passed' => 'boolean',
        'completed_at' => 'datetime',
    ];
}
