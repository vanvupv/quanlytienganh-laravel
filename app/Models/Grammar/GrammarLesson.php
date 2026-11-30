<?php

namespace App\Models\Grammar;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GrammarLesson extends Model
{
    use HasFactory;

    protected $table = 'grammar_lessons';

    protected $fillable = [
        'topic_id', 
        'title', 
        'content', 
        'example', 
        'order',
        'formula_study_time',
        'formula_min_review_time',
        'usage_study_time',
        'usage_min_review_time',
        'example_study_time',
        'example_min_review_time',
        'passing_score'
    ];

    public function topic()
    {
        return $this->belongsTo(GrammarTopic::class, 'topic_id');
    }

    // tiện lợi khi cần lấy category thông qua topic
    public function category()
    {
        return $this->hasOneThrough(
            GrammarCategory::class,
            GrammarTopic::class,
            'id',           // Foreign key on grammar_topics
            'id',           // Foreign key on grammar_categories
            'topic_id',     // Local key on grammar_lessons
            'category_id'   // Local key on grammar_topics
        );
    }

    /**
     * Relationship with overall study logs.
     */
    public function studyLogs()
    {
        return $this->hasMany(GrammarStudyLog::class, 'lesson_id');
    }

    /**
     * Relationship with detailed section reviews.
     */
    public function sectionReviews()
    {
        return $this->hasMany(GrammarSectionReview::class, 'lesson_id');
    }

    /**
     * Relationship with student review test history.
     */
    public function reviews()
    {
        return $this->hasMany(GrammarReview::class, 'lesson_id');
    }

    /**
     * Relationship with detailed learning progress per knowledge key.
     */
    public function progress()
    {
        return $this->hasMany(GrammarLessonProgress::class, 'lesson_id');
    }

    /**
     * Relationship with lesson content version history (Admin & Personal).
     */
    public function versions()
    {
        return $this->hasMany(GrammarLessonVersion::class, 'lesson_id');
    }

    /**
     * Relationship with custom review methods created for this lesson.
     */
    public function customReviewMethods()
    {
        return $this->hasMany(GrammarCustomReviewMethod::class, 'lesson_id')->orderByDesc('created_at');
    }

    /**
     * Evaluate the 2-of-3 completion criteria for this grammar lesson:
     * 1) Content knowledge completed (explicit confirmation or all content items marked learned)
     * 2) Written recall / review passed with score >= 80% (at least 1 passed attempt)
     * 3) Grammar exercises completed (optional explicit confirmation)
     * Passing 2 out of 3 criteria marks the lesson as passed/completed.
     */
    public function evaluateCompletionCriteria(): array
    {
        $progressCollection = $this->relationLoaded('progress') ? $this->progress : $this->progress()->get();
        $reviewsCollection = $this->relationLoaded('reviews') ? $this->reviews : $this->reviews()->get();

        // --- Condition 1: Content knowledge completed ---
        $explicitContentRecord = $progressCollection->firstWhere('knowledge_key', 'content_completed')
            ?: $progressCollection->firstWhere('knowledge_key', 'lesson_completed');

        $totalContentItems = $this->countContentKnowledgeItems();
        $metaKeys = ['content_completed', 'exercise_completed', 'lesson_completed'];
        $markedContentItems = $progressCollection->filter(function ($item) use ($metaKeys) {
            return !in_array($item->knowledge_key, $metaKeys, true);
        })->count();

        $allItemsMarked = ($totalContentItems > 0 && $markedContentItems >= $totalContentItems);
        $cond1Met = (bool) ($explicitContentRecord || $allItemsMarked);

        // --- Condition 2: Review / recall passed (>= passing_score or 80%) ---
        $threshold = max(80, (int) ($this->passing_score ?? 80));
        $passedReviews = $reviewsCollection->filter(function ($rev) use ($threshold) {
            return (int) $rev->score >= $threshold || (bool) $rev->passed;
        })->sortByDesc('created_at');

        $passedCount = $passedReviews->count();
        $bestScore = $reviewsCollection->max('score');
        $cond2Met = $passedCount >= 1;

        // --- Condition 3: Grammar exercises completed (optional) ---
        $exerciseRecord = $progressCollection->firstWhere('knowledge_key', 'exercise_completed');
        $cond3Met = (bool) $exerciseRecord;

        $metCount = ($cond1Met ? 1 : 0) + ($cond2Met ? 1 : 0) + ($cond3Met ? 1 : 0);
        $isPassed = $metCount >= 2;

        // Determine reference completion timestamp for SRS
        $timestamps = collect();
        if ($explicitContentRecord && $explicitContentRecord->created_at) {
            $timestamps->push($explicitContentRecord->created_at);
        }
        if ($passedReviews->isNotEmpty() && $passedReviews->first()->created_at) {
            $timestamps->push($passedReviews->first()->created_at);
        }
        if ($exerciseRecord && $exerciseRecord->created_at) {
            $timestamps->push($exerciseRecord->created_at);
        }

        return [
            'cond1_content' => $cond1Met,
            'cond1_explicit' => (bool) $explicitContentRecord,
            'cond1_marked_items' => $markedContentItems,
            'cond1_total_items' => $totalContentItems,
            'cond2_review' => $cond2Met,
            'cond2_passed_count' => $passedCount,
            'cond2_best_score' => is_null($bestScore) ? null : (int) $bestScore,
            'cond2_threshold' => $threshold,
            'cond3_exercise' => $cond3Met,
            'met_count' => $metCount,
            'required_count' => 2,
            'is_passed' => $isPassed,
            'completed_at' => $timestamps->sortDesc()->first(),
        ];
    }

    /**
     * Count total highlight/structured knowledge items in lesson content.
     */
    private function countContentKnowledgeItems(): int
    {
        $raw = $this->content;
        if (!is_string($raw) || trim($raw) === '') {
            return 0;
        }

        $decoded = json_decode($raw, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            if (isset($decoded[0]['html'])) {
                $total = 0;
                foreach ($decoded as $sec) {
                    $html = $sec['html'] ?? '';
                    if ($html !== '') {
                        $total += preg_match_all('/class=["\'][^"\']*grammar-highlight[^"\']*["\']/i', $html);
                    }
                }
                return $total;
            }

            // Legacy JSON structure
            $count = 0;
            if (!empty($decoded['formula']) && is_array($decoded['formula'])) {
                foreach (['affirmative', 'negative', 'question'] as $k) {
                    if (!empty($decoded['formula'][$k])) {
                        $count++;
                    }
                }
            }
            if (!empty($decoded['usage']) && is_array($decoded['usage'])) {
                $count += count($decoded['usage']);
            }
            $examples = json_decode($this->example ?? '', true);
            if (is_array($examples)) {
                $count += count($examples);
            }
            return $count;
        }

        // Legacy HTML string
        return (int) preg_match_all('/class=["\'][^"\']*grammar-highlight[^"\']*["\']/i', $raw);
    }
}





