<?php

namespace App\Models\Vocabulary;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VocabWord extends Model
{
    use HasFactory;

    protected $table = 'vocab_words';

    protected $fillable = [
        'sort_order',
        'word',
        'uk_phonetic',
        'us_phonetic',
        'frequency_level',
        'estimated_study_minutes',
        'lesson_content',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'estimated_study_minutes' => 'integer',
    ];

    /**
     * Standardized word frequency / priority tiers.
     */
    public static function frequencyOptions(): array
    {
        return [
            'very_common' => [
                'key' => 'very_common',
                'icon' => '🔥',
                'label' => 'Rất thông dụng',
                'short' => 'Top 1k–3k',
                'advice' => 'Ưu tiên cao — học sâu, dùng chủ động cả Nghe – Nói – Đọc – Viết.',
                'bg' => '#fef2f2',
                'color' => '#dc2626',
                'border' => '#fecaca',
            ],
            'common' => [
                'key' => 'common',
                'icon' => '⭐',
                'label' => 'Thông dụng',
                'short' => 'Top 3k–5k',
                'advice' => 'Nên học kỹ — phổ biến trong công việc, báo chí và bài thi.',
                'bg' => '#fffbeb',
                'color' => '#d97706',
                'border' => '#fde68a',
            ],
            'specialized' => [
                'key' => 'specialized',
                'icon' => '📌',
                'label' => 'Chuyên ngành / TB',
                'short' => 'Theo lĩnh vực',
                'advice' => 'Học theo nhu cầu — ưu tiên nếu liên quan trực tiếp đến công việc.',
                'bg' => '#eff6ff',
                'color' => '#2563eb',
                'border' => '#bfdbfe',
            ],
            'rare' => [
                'key' => 'rare',
                'icon' => '👁️',
                'label' => 'Ít gặp / Chỉ cần biết',
                'short' => 'Hiếm dùng',
                'advice' => 'Chỉ cần nhận biết khi đọc hiểu theo ngữ cảnh, không cần ép học thuộc.',
                'bg' => '#f1f5f9',
                'color' => '#475569',
                'border' => '#cbd5e1',
            ],
        ];
    }

    /**
     * Get metadata for this word's frequency level (or null if unset).
     */
    public function getFrequencyMetaAttribute(): ?array
    {
        $options = self::frequencyOptions();
        return $this->frequency_level && isset($options[$this->frequency_level])
            ? $options[$this->frequency_level]
            : null;
    }

    /**
     * Auto-estimate study time (minutes) based on word length + number of meanings.
     */
    public function calculateAutoStudyMinutes(): int
    {
        $cleanWord = preg_replace('/\s+/u', '', (string) $this->word);
        $len = mb_strlen($cleanWord, 'UTF-8');

        if ($len <= 4) {
            $base = 3;
        } elseif ($len <= 7) {
            $base = 5;
        } elseif ($len <= 10) {
            $base = 7;
        } else {
            $base = 10;
        }

        $propsCount = $this->relationLoaded('properties')
            ? $this->properties->count()
            : $this->properties()->count();

        $extraMeanings = max(0, $propsCount - 1);

        return $base + ($extraMeanings * 2);
    }

    /**
     * Effective estimated study minutes (manual override if set, otherwise auto-calculated).
     */
    public function getEffectiveStudyMinutesAttribute(): int
    {
        if (!empty($this->estimated_study_minutes) && (int) $this->estimated_study_minutes > 0) {
            return (int) $this->estimated_study_minutes;
        }
        return $this->calculateAutoStudyMinutes();
    }

    /**
     * Get all lexical growth properties associated with this word.
     */
    public function properties()
    {
        return $this->hasMany(VocabProperty::class, 'word_id');
    }

    /**
     * Get the student study tracking logs for this word.
     */
    public function studyLogs()
    {
        return $this->hasMany(VocabStudyLog::class, 'word_id');
    }

    /**
     * Get individual recorded study sessions for this word.
     */
    public function studySessions()
    {
        return $this->hasMany(VocabStudySession::class, 'word_id')
            ->orderByDesc('created_at');
    }

    /**
     * Get all recall review attempts for this word.
     */
    public function reviews()
    {
        return $this->hasMany(VocabReview::class, 'word_id');
    }

    /**
     * Get all pronunciation audio recordings/links associated with this word.
     */
    public function audios()
    {
        return $this->hasMany(VocabAudio::class, 'word_id')
            ->orderByDesc('is_default')
            ->orderByDesc('created_at');
    }

    /**
     * Get all lesson content revisions (both Admin base versions and user personal versions).
     */
    public function lessonVersions()
    {
        return $this->hasMany(VocabLessonVersion::class, 'word_id')
            ->orderByDesc('version_number');
    }
}
