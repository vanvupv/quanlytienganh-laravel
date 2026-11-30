<?php

namespace App\Models\Grammar;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GrammarCustomReviewMethod extends Model
{
    use HasFactory;

    protected $table = 'grammar_custom_review_methods';

    protected $fillable = [
        'lesson_id',
        'user_id',
        'name',
        'description',
        'passing_score',
        'items',
    ];

    protected $casts = [
        'items' => 'array',
        'passing_score' => 'integer',
    ];

    public function lesson()
    {
        return $this->belongsTo(GrammarLesson::class, 'lesson_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function reviews()
    {
        return $this->hasMany(GrammarReview::class, 'custom_method_id');
    }
}
