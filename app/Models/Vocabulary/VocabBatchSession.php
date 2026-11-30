<?php

namespace App\Models\Vocabulary;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VocabBatchSession extends Model
{
    use HasFactory;

    protected $table = 'vocab_batch_sessions';

    protected $fillable = [
        'user_id',
        'round_number',
        'session_number',
        'title',
        'word_range_start',
        'word_range_end',
        'total_words',
        'target_minutes',
        'correct_count',
        'wrong_count',
        'skipped_count',
        'accuracy_percent',
        'duration_seconds',
        'status',
        'started_at',
        'completed_at',
    ];

    protected $casts = [
        'round_number' => 'integer',
        'session_number' => 'integer',
        'word_range_start' => 'integer',
        'word_range_end' => 'integer',
        'total_words' => 'integer',
        'target_minutes' => 'integer',
        'correct_count' => 'integer',
        'wrong_count' => 'integer',
        'skipped_count' => 'integer',
        'accuracy_percent' => 'integer',
        'duration_seconds' => 'integer',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function items()
    {
        return $this->hasMany(VocabBatchSessionItem::class, 'batch_session_id')->orderBy('item_order');
    }

    public function recalculateStats(): void
    {
        $items = $this->items()->get();
        $total = $items->count();
        $correct = $items->where('result', 'correct')->count();
        $wrong = $items->where('result', 'wrong')->count();
        $skipped = $items->where('result', 'skipped')->count();
        $answered = $correct + $wrong + $skipped;

        $this->total_words = $total;
        $this->correct_count = $correct;
        $this->wrong_count = $wrong;
        $this->skipped_count = $skipped;
        $this->accuracy_percent = $total > 0 ? (int) round(($correct / $total) * 100) : 0;
        $this->save();
    }
}
