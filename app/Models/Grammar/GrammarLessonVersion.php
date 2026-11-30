<?php

namespace App\Models\Grammar;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GrammarLessonVersion extends Model
{
    use HasFactory;

    protected $table = 'grammar_lesson_versions';

    protected $fillable = [
        'lesson_id',
        'user_id',
        'version_number',
        'role_type',
        'content',
        'change_note',
        'is_current',
    ];

    protected $casts = [
        'version_number' => 'integer',
        'is_current' => 'boolean',
    ];

    public function lesson()
    {
        return $this->belongsTo(GrammarLesson::class, 'lesson_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
