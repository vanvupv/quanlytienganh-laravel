<?php

namespace App\Models\Vocabulary;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VocabStudySession extends Model
{
    use HasFactory;

    protected $table = 'vocab_study_sessions';

    protected $fillable = [
        'user_id',
        'word_id',
        'duration_seconds',
        'duration_minutes',
        'study_mode',
        'completed_steps',
        'total_steps',
        'completed_step_keys',
        'personal_example',
        'details',
    ];

    protected $casts = [
        'duration_seconds' => 'integer',
        'duration_minutes' => 'integer',
        'completed_steps' => 'integer',
        'total_steps' => 'integer',
        'completed_step_keys' => 'array',
        'details' => 'array',
    ];

    public function word()
    {
        return $this->belongsTo(VocabWord::class, 'word_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
