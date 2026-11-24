<?php

namespace App\Models\Vocabulary;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VocabLessonVersion extends Model
{
    use HasFactory;

    protected $table = 'vocab_lesson_versions';

    protected $fillable = [
        'word_id',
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

    public function word()
    {
        return $this->belongsTo(VocabWord::class, 'word_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
