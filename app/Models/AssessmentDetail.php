<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AssessmentDetail extends Model
{
    use HasFactory;

    public const TYPE_SINGLE_CHOICE = 'single_choice';
    public const TYPE_MULTIPLE_CHOICE = 'multiple_choice';
    public const TYPE_TRUE_FALSE = 'true_false';
    public const TYPE_FILL_BLANK = 'fill_blank';
    public const TYPE_MATCHING = 'matching';
    public const TYPE_READING_GROUP = 'reading_group';
    public const TYPE_ESSAY = 'essay';

    public const QUESTION_TYPES = [
        self::TYPE_SINGLE_CHOICE => [
            'label' => 'Trắc nghiệm 1 đáp án',
            'badge' => 'primary',
            'icon' => 'bi-ui-radios',
            'auto_grade' => true,
        ],
        self::TYPE_MULTIPLE_CHOICE => [
            'label' => 'Trắc nghiệm nhiều đáp án',
            'badge' => 'indigo',
            'icon' => 'bi-ui-checks',
            'auto_grade' => true,
        ],
        self::TYPE_TRUE_FALSE => [
            'label' => 'Đúng / Sai (T/F/NG)',
            'badge' => 'info',
            'icon' => 'bi-check2-circle',
            'auto_grade' => true,
        ],
        self::TYPE_FILL_BLANK => [
            'label' => 'Điền vào chỗ trống',
            'badge' => 'warning',
            'icon' => 'bi-input-cursor-text',
            'auto_grade' => true,
        ],
        self::TYPE_MATCHING => [
            'label' => 'Nối cặp (Matching)',
            'badge' => 'success',
            'icon' => 'bi-arrows-angle-contract',
            'auto_grade' => true,
        ],
        self::TYPE_READING_GROUP => [
            'label' => 'Đọc hiểu theo đoạn văn',
            'badge' => 'teal',
            'icon' => 'bi-file-earmark-text',
            'auto_grade' => true,
        ],
        self::TYPE_ESSAY => [
            'label' => 'Tự luận / Viết câu',
            'badge' => 'secondary',
            'icon' => 'bi-pencil-square',
            'auto_grade' => false,
        ],
    ];

    protected $fillable = [
        'assessment_id',
        'question_type',
        'category_id',
        'section_title',
        'passage_group',
        'passage_content',
        'vocabulary_id',
        'grammar_id',
        'question',
        'options',
        'answer',
        'explanation',
        'skill',
        'point',
        'sort_order',
    ];

    protected $casts = [
        'options' => 'array',
        'point' => 'float',
    ];

    public function assessment()
    {
        return $this->belongsTo(Assessment::class);
    }

    public function category()
    {
        return $this->belongsTo(QuestionCategory::class, 'category_id');
    }

    public function grammar()
    {
        return $this->belongsTo(Grammar::class);
    }

    public function results()
    {
        return $this->hasMany(Result::class, 'assessment_detail_id');
    }

    public function getTypeMetaAttribute(): array
    {
        return self::QUESTION_TYPES[$this->question_type] ?? [
            'label' => $this->question_type ?: 'Câu hỏi',
            'badge' => 'secondary',
            'icon' => 'bi-question-circle',
            'auto_grade' => true,
        ];
    }
}
