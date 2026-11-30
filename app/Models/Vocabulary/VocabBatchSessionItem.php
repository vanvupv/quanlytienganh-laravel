<?php

namespace App\Models\Vocabulary;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VocabBatchSessionItem extends Model
{
    use HasFactory;

    protected $table = 'vocab_batch_session_items';

    protected $fillable = [
        'batch_session_id',
        'word_id',
        'item_order',
        'expected_word',
        'expected_meaning',
        'typed_word',
        'typed_meaning',
        'result',
        'is_flagged',
        'time_spent_seconds',
    ];

    protected $casts = [
        'item_order' => 'integer',
        'is_flagged' => 'boolean',
        'time_spent_seconds' => 'integer',
    ];

    public function session()
    {
        return $this->belongsTo(VocabBatchSession::class, 'batch_session_id');
    }

    public function word()
    {
        return $this->belongsTo(VocabWord::class, 'word_id');
    }
}
