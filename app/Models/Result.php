<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Result extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'user_assessment_id',
        'assessment_id',
        'assessment_detail_id',
        'user_answer',
        'is_correct',
        'earned_point',
        'is_graded',
        'self_note',
    ];

    protected $casts = [
        'is_correct' => 'boolean',
        'earned_point' => 'float',
        'is_graded' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function userAssessment()
    {
        return $this->belongsTo(UserAssessment::class, 'user_assessment_id');
    }

    public function assessment()
    {
        return $this->belongsTo(Assessment::class);
    }

    public function detail()
    {
        return $this->belongsTo(AssessmentDetail::class, 'assessment_detail_id');
    }
}
