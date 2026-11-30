<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Assessment extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'description',
        'type',
        'source',
        'category_id',
        'method',
        'quantity',
        'start_time',
        'end_time',
        'duration',
        'allow_retake',
        'location',
        'note',
        'min_score',
        'min_performance',
        'passing_score',
        'total_points',
        'created_by',
    ];

    protected $casts = [
        'start_time' => 'datetime',
        'end_time' => 'datetime',
        'allow_retake' => 'boolean',
        'passing_score' => 'float',
        'total_points' => 'float',
    ];

    public function category()
    {
        return $this->belongsTo(QuestionCategory::class, 'category_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // Chi tiết câu hỏi của đề thi
    public function details()
    {
        return $this->hasMany(AssessmentDetail::class)->orderBy('sort_order')->orderBy('id');
    }

    // Kết quả từng câu
    public function results()
    {
        return $this->hasMany(Result::class);
    }

    // Danh sách các lượt thi (attempts)
    public function userAssessments()
    {
        return $this->hasMany(UserAssessment::class)->orderByDesc('attempt_number')->orderByDesc('id');
    }
}
