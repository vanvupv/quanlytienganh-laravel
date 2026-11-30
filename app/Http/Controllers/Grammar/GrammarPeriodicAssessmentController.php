<?php

namespace App\Http\Controllers\Grammar;

use App\Http\Controllers\Controller;
use App\Models\Grammar\GrammarCategory;
use App\Models\Grammar\GrammarLesson;
use App\Models\Grammar\GrammarPeriodicAssessment;
use Carbon\Carbon;
use Illuminate\Http\Request;

class GrammarPeriodicAssessmentController extends Controller
{
    /**
     * Display the Periodic Assessment Hub (Weekly / Monthly).
     */
    public function index(Request $request)
    {
        $periodFilter = $request->query('period', 'all');
        if (!in_array($periodFilter, ['all', 'weekly', 'monthly'], true)) {
            $periodFilter = 'all';
        }

        $categories = GrammarCategory::with([
            'topics' => fn ($q) => $q->orderBy('order', 'asc'),
            'topics.lessons' => fn ($q) => $q->orderBy('order', 'asc'),
            'topics.lessons.progress',
            'topics.lessons.reviews',
            'topics.lessons.studyLogs',
        ])->orderBy('order', 'asc')->get();

        $allLessons = collect();
        $studiedLessonIds = [];

        foreach ($categories as $cat) {
            foreach ($cat->topics as $topic) {
                foreach ($topic->lessons as $lesson) {
                    $criteria = $lesson->evaluateCompletionCriteria();
                    $hasActivity = $criteria['met_count'] > 0
                        || $lesson->progress->isNotEmpty()
                        || $lesson->reviews->isNotEmpty()
                        || $lesson->studyLogs->sum('study_time') > 0
                        || $lesson->studyLogs->sum('review_time') > 0;

                    $lesson->category_id = $cat->id;
                    $lesson->category_name = $cat->name;
                    $lesson->topic_title = $topic->title;
                    $lesson->is_studied = $hasActivity;
                    $lesson->is_completed = $criteria['is_passed'];

                    if ($hasActivity) {
                        $studiedLessonIds[] = $lesson->id;
                    }
                    $allLessons->push($lesson);
                }
            }
        }

        $assessmentsQuery = GrammarPeriodicAssessment::orderByDesc('completed_at')->orderByDesc('id');
        if ($periodFilter !== 'all') {
            $assessmentsQuery->where('period_type', $periodFilter);
        }
        $assessments = $assessmentsQuery->get();

        $allAssessments = GrammarPeriodicAssessment::orderByDesc('completed_at')->orderByDesc('id')->get();
        $totalCount = $allAssessments->count();
        $weeklyCount = $allAssessments->where('period_type', 'weekly')->count();
        $monthlyCount = $allAssessments->where('period_type', 'monthly')->count();
        $passedCount = $allAssessments->where('passed', true)->count();
        $avgScore = $totalCount > 0 ? (int) round($allAssessments->avg('score')) : 0;
        $latestAssessment = $allAssessments->first();
        $daysSinceLast = ($latestAssessment && $latestAssessment->completed_at)
            ? $latestAssessment->completed_at->diffInDays(now())
            : null;

        $summary = [
            'totalCount' => $totalCount,
            'weeklyCount' => $weeklyCount,
            'monthlyCount' => $monthlyCount,
            'passedCount' => $passedCount,
            'passRate' => $totalCount > 0 ? (int) round(($passedCount / $totalCount) * 100) : 0,
            'avgScore' => $avgScore,
            'latestAssessment' => $latestAssessment,
            'daysSinceLast' => $daysSinceLast,
            'studiedCount' => count($studiedLessonIds),
        ];

        $now = Carbon::now();
        $defaultWeeklyTitle = 'Đánh giá Tuần ' . $now->isoWeek() . '/' . $now->year;
        $defaultMonthlyTitle = 'Đánh giá Tháng ' . $now->format('m/Y');

        return view('grammars.periodic.index', compact(
            'categories',
            'allLessons',
            'studiedLessonIds',
            'assessments',
            'summary',
            'periodFilter',
            'defaultWeeklyTitle',
            'defaultMonthlyTitle'
        ));
    }

    /**
     * Build and open a live Periodic Assessment session.
     */
    public function start(Request $request)
    {
        $request->validate([
            'period_type' => 'required|in:weekly,monthly',
            'scope_type' => 'required|in:studied,category,custom',
            'title' => 'nullable|string|max:180',
            'passing_score' => 'nullable|integer|min:50|max:100',
            'category_id' => 'nullable|integer',
            'lesson_ids' => 'nullable|array',
            'lesson_ids.*' => 'integer',
        ]);

        $periodType = $request->input('period_type', 'weekly');
        $scopeType = $request->input('scope_type', 'studied');
        $passingScore = (int) ($request->input('passing_score') ?: 80);

        $now = Carbon::now();
        $defaultTitle = $periodType === 'monthly'
            ? 'Đánh giá Tháng ' . $now->format('m/Y')
            : 'Đánh giá Tuần ' . $now->isoWeek() . '/' . $now->year;
        $title = trim((string) $request->input('title')) ?: $defaultTitle;
        $periodLabel = $periodType === 'monthly'
            ? 'Tháng ' . $now->format('m/Y')
            : 'Tuần ' . $now->isoWeek() . '/' . $now->year;

        // Resolve target lessons
        $lessons = collect();
        if ($scopeType === 'custom') {
            $ids = array_values(array_unique(array_map('intval', $request->input('lesson_ids', []))));
            if (!empty($ids)) {
                $lessons = GrammarLesson::with('topic.category')->whereIn('id', $ids)->orderBy('order')->get();
            }
        } elseif ($scopeType === 'category') {
            $catId = (int) $request->input('category_id');
            $lessons = GrammarLesson::with('topic.category')
                ->whereHas('topic', fn ($q) => $q->where('category_id', $catId))
                ->orderBy('order')
                ->get();
        } else {
            // All studied / in-progress lessons
            $candidates = GrammarLesson::with(['topic.category', 'progress', 'reviews', 'studyLogs'])
                ->orderBy('order')
                ->get();
            $lessons = $candidates->filter(function ($lesson) {
                $criteria = $lesson->evaluateCompletionCriteria();
                return $criteria['met_count'] > 0
                    || $lesson->progress->isNotEmpty()
                    || $lesson->reviews->isNotEmpty()
                    || $lesson->studyLogs->sum('study_time') > 0
                    || $lesson->studyLogs->sum('review_time') > 0;
            })->values();
        }

        if ($lessons->isEmpty()) {
            return redirect()->route('grammar.periodic.index')
                ->with('error', 'Không có bài ngữ pháp nào trong phạm vi bạn chọn. Hãy chọn lại phạm vi hoặc tự chọn bài học.');
        }

        // Extract recall questions for each selected lesson
        $lessonBlocks = [];
        $totalQuestions = 0;

        foreach ($lessons as $lesson) {
            $questions = $this->extractQuestionsForLesson($lesson);
            if (empty($questions)) {
                continue;
            }
            $totalQuestions += count($questions);
            $lessonBlocks[] = [
                'lesson' => $lesson,
                'questions' => $questions,
            ];
        }

        if ($totalQuestions === 0) {
            return redirect()->route('grammar.periodic.index')
                ->with('error', 'Các bài học được chọn chưa có dữ liệu công thức / cách dùng / ví dụ để tạo câu hỏi đánh giá.');
        }

        return view('grammars.periodic.take', compact(
            'title',
            'periodType',
            'periodLabel',
            'scopeType',
            'passingScore',
            'lessonBlocks',
            'totalQuestions'
        ));
    }

    /**
     * Grade and save a completed Periodic Assessment.
     */
    public function submit(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:180',
            'period_type' => 'required|in:weekly,monthly',
            'period_label' => 'nullable|string|max:60',
            'scope_type' => 'required|in:studied,category,custom',
            'passing_score' => 'required|integer|min:50|max:100',
            'duration_seconds' => 'nullable|integer|min:0',
            'lesson_ids' => 'required|array|min:1',
            'lesson_ids.*' => 'integer',
        ]);

        $lessonIds = array_values(array_unique(array_map('intval', $request->input('lesson_ids', []))));
        $lessons = GrammarLesson::with('topic.category')->whereIn('id', $lessonIds)->get()->keyBy('id');
        $answersInput = $request->input('answers', []);
        $passingScore = (int) $request->input('passing_score', 80);

        $totalQuestions = 0;
        $totalCorrect = 0;
        $details = [];
        $weakLessonIds = [];

        foreach ($lessonIds as $lid) {
            $lesson = $lessons->get($lid);
            if (!$lesson) {
                continue;
            }

            $questions = $this->extractQuestionsForLesson($lesson);
            $lessonTotal = count($questions);
            $lessonCorrect = 0;
            $itemResults = [];

            foreach ($questions as $q) {
                $qKey = $q['key'];
                $studentAnswer = trim((string) ($answersInput[$lid][$qKey] ?? ''));
                $isCorrect = $this->isFuzzyMatch($studentAnswer, $q['expected']);

                if ($isCorrect) {
                    $lessonCorrect++;
                    $totalCorrect++;
                }
                $totalQuestions++;

                $itemResults[] = [
                    'key' => $qKey,
                    'type' => $q['type'],
                    'label' => $q['label'],
                    'hint' => $q['hint'] ?? '',
                    'student' => $studentAnswer,
                    'expected' => $q['expected'],
                    'is_correct' => $isCorrect,
                ];
            }

            $lessonScore = $lessonTotal > 0 ? (int) round(($lessonCorrect / $lessonTotal) * 100) : 0;
            $lessonPassed = $lessonScore >= $passingScore;
            if (!$lessonPassed) {
                $weakLessonIds[] = $lid;
            }

            $details[] = [
                'lesson_id' => $lid,
                'lesson_title' => $lesson->title,
                'topic_title' => $lesson->topic->title ?? '',
                'total' => $lessonTotal,
                'correct' => $lessonCorrect,
                'score' => $lessonScore,
                'passed' => $lessonPassed,
                'items' => $itemResults,
            ];
        }

        $overallScore = $totalQuestions > 0 ? (int) round(($totalCorrect / $totalQuestions) * 100) : 0;
        $passed = $overallScore >= $passingScore;

        $assessment = GrammarPeriodicAssessment::create([
            'title' => $request->input('title'),
            'period_type' => $request->input('period_type'),
            'period_label' => $request->input('period_label'),
            'scope_type' => $request->input('scope_type'),
            'lesson_ids' => $lessonIds,
            'total_questions' => $totalQuestions,
            'correct_questions' => $totalCorrect,
            'score' => $overallScore,
            'passing_score' => $passingScore,
            'passed' => $passed,
            'duration_seconds' => max(0, (int) $request->input('duration_seconds', 0)),
            'details' => $details,
            'weak_lesson_ids' => $weakLessonIds,
            'notes' => $request->input('notes'),
            'completed_at' => now(),
        ]);

        return redirect()->route('grammar.periodic.show', $assessment->id)
            ->with('success', 'Đã hoàn thành buổi đánh giá định kỳ! Điểm tổng kết: ' . $overallScore . '/100.');
    }

    /**
     * Show detailed report for a completed Periodic Assessment.
     */
    public function show($id)
    {
        $assessment = GrammarPeriodicAssessment::findOrFail($id);
        return view('grammars.periodic.show', compact('assessment'));
    }

    /**
     * Update self-reflection note on a Periodic Assessment.
     */
    public function updateNote(Request $request, $id)
    {
        $assessment = GrammarPeriodicAssessment::findOrFail($id);
        $assessment->notes = $request->input('notes');
        $assessment->save();

        return redirect()->route('grammar.periodic.show', $assessment->id)
            ->with('success', 'Đã lưu ghi chú rút kinh nghiệm sau buổi đánh giá.');
    }

    /**
     * Delete a Periodic Assessment record.
     */
    public function destroy($id)
    {
        $assessment = GrammarPeriodicAssessment::findOrFail($id);
        $assessment->delete();

        return redirect()->route('grammar.periodic.index')
            ->with('success', 'Đã xóa buổi đánh giá định kỳ.');
    }

    /**
     * Extract recall questions (formulas, usages, examples) from a GrammarLesson.
     */
    private function extractQuestionsForLesson(GrammarLesson $lesson): array
    {
        $questions = [];
        $raw = $lesson->content;
        $decoded = is_string($raw) ? json_decode($raw, true) : null;

        if (is_array($decoded) && !isset($decoded[0]['html'])) {
            // Structured JSON format
            $formulaMap = [
                'affirmative' => 'Công thức khẳng định (+)',
                'negative' => 'Công thức phủ định (-)',
                'question' => 'Công thức nghi vấn (?)',
            ];
            foreach ($formulaMap as $fKey => $fLabel) {
                $val = trim((string) ($decoded['formula'][$fKey] ?? ''));
                if ($val !== '') {
                    $questions[] = [
                        'key' => 'formula_' . $fKey,
                        'type' => 'Công thức',
                        'label' => $fLabel,
                        'hint' => 'Viết lại công thức chuẩn',
                        'expected' => $val,
                    ];
                }
            }

            foreach (($decoded['usage'] ?? []) as $idx => $use) {
                $val = trim((string) $use);
                if ($val !== '') {
                    $questions[] = [
                        'key' => 'usage_' . $idx,
                        'type' => 'Cách dùng',
                        'label' => 'Cách dùng ' . ($idx + 1),
                        'hint' => 'Nêu lại cách dùng cốt lõi',
                        'expected' => $val,
                    ];
                }
            }

            $examples = json_decode((string) $lesson->example, true) ?? [];
            foreach ($examples as $idx => $ex) {
                $sentence = trim((string) ($ex['sentence'] ?? ''));
                if ($sentence !== '') {
                    $questions[] = [
                        'key' => 'example_' . $idx,
                        'type' => 'Ví dụ',
                        'label' => 'Ví dụ ' . ($idx + 1),
                        'hint' => trim((string) ($ex['note'] ?? 'Viết lại câu ví dụ minh họa')),
                        'expected' => $sentence,
                    ];
                }
            }

            return $questions;
        }

        // Hybrid JSON-HTML or legacy HTML format
        $htmlParts = [];
        if (is_array($decoded) && isset($decoded[0]['html'])) {
            foreach ($decoded as $sec) {
                if (!empty($sec['html'])) {
                    $htmlParts[] = $sec['html'];
                }
            }
        } elseif (is_string($raw) && trim($raw) !== '') {
            $htmlParts[] = $raw;
        }

        $qIndex = 0;
        foreach ($htmlParts as $html) {
            $dom = new \DOMDocument();
            @$dom->loadHTML('<?xml encoding="utf-8" ?>' . $html, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
            $xpath = new \DOMXPath($dom);
            $nodes = $xpath->query("//span[contains(@class, 'grammar-highlight')]");

            foreach ($nodes as $node) {
                $text = trim($node->textContent);
                if ($text === '') {
                    continue;
                }
                $cat = $node->getAttribute('data-category');
                $name = trim($node->getAttribute('data-name')) ?: ('Kiến thức ' . ($qIndex + 1));

                $type = 'Kiến thức';
                if ($cat === 'red' || $cat === 'formula') {
                    $type = 'Công thức';
                } elseif ($cat === 'blue' || $cat === 'usage') {
                    $type = 'Cách dùng';
                } elseif ($cat === 'green' || $cat === 'example') {
                    $type = 'Ví dụ';
                }

                $questions[] = [
                    'key' => 'hl_' . $qIndex,
                    'type' => $type,
                    'label' => $name,
                    'hint' => 'Viết lại nội dung phần ' . mb_strtolower($type),
                    'expected' => $text,
                ];
                $qIndex++;
            }
        }

        return $questions;
    }

    /**
     * Fuzzy text comparison (tolerant of spacing, punctuation, and minor typos >= 75%).
     */
    private function isFuzzyMatch(string $student, string $actual): bool
    {
        $norm = function (string $s): string {
            $s = mb_strtolower(trim($s), 'UTF-8');
            $s = preg_replace('/[^\p{L}\p{N}\s\+\-\/\(\)\?]/u', ' ', $s);
            $s = preg_replace('/\s+/', ' ', $s);
            return trim($s);
        };

        $a = $norm($student);
        $b = $norm($actual);

        if ($a === '' || $b === '') {
            return false;
        }
        if ($a === $b) {
            return true;
        }

        similar_text($a, $b, $pct);
        return $pct >= 75.0;
    }
}
