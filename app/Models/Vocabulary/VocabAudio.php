<?php

namespace App\Models\Vocabulary;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VocabAudio extends Model
{
    use HasFactory;

    protected $table = 'vocab_audios';

    protected $fillable = [
        'word_id',
        'user_id',
        'label',
        'accent',
        'speaker_gender',
        'source_type',
        'audio_path',
        'audio_url',
        'note',
        'is_default',
    ];

    protected $casts = [
        'is_default' => 'boolean',
    ];

    /**
     * Get the vocabulary word this audio belongs to.
     */
    public function word()
    {
        return $this->belongsTo(VocabWord::class, 'word_id');
    }

    /**
     * Get the user who uploaded/recorded this audio.
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Get the playable browser URL for this audio entry.
     */
    public function getPlayableUrlAttribute(): ?string
    {
        if ($this->source_type === 'url' && !empty($this->audio_url)) {
            return $this->audio_url;
        }

        if (!empty($this->audio_path)) {
            return asset('storage/' . ltrim($this->audio_path, '/'));
        }

        return null;
    }
}
