<?php

namespace App\Http\Controllers\Grammar;

use App\Http\Controllers\Controller;
use App\Models\Grammar\GrammarCustomReviewMethod;
use App\Models\Grammar\GrammarLesson;
use App\Models\Grammar\GrammarReview;
use App\Models\Grammar\GrammarSectionReview;
use App\Models\Grammar\GrammarStudyLog;
use App\Models\User;
use App\Services\AchievementService;
use App\Services\Grammar\GrammarDiffService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class GrammarReviewController extends Controller
{
    public function __construct(private GrammarDiffService $diffService)
    {
    }

    /**
     * Show the modular Review Hub for a grammar lesson.
     */
    public function index(Request $request, $id)
    {
        $lesson = GrammarLesson::with([
            'topic.category',
            'customReviewMethods',
            'reviews' => function ($q) {
                $q->with('customMethod')->orderByDesc('created_at');
            },
        ])->findOrFail($id);

        $sections = $this->diffService->getNormalizedSections($lesson);
        $isHtmlFormat = ($sections !== null);
        if ($isHtmlFormat) {
            $content = null;
            $examples = [];
            $questionsBySection = $this->diffService->parseQuestionsFromSections($sections);
        } else {
            $content = json_decode($lesson->content, true) ?? [];
            $examples = json_decode($lesson->example, true) ?? [];
            $questionsBySection = [];
        }

        $copyDocuments = $this->diffService->buildCopyDocuments($lesson, $sections, $content, $examples);
        $customMethods = $lesson->customReviewMethods;
        $seedCustomItems = $this->diffService->buildSeedCustomItems($sections, $questionsBySection, $content, $examples);

        $requestedMode = $request->query('mode', 'copy_diff');
        if (!in_array($requestedMode, ['copy_diff', 'structured_recall', 'custom'], true)) {
            $requestedMode = 'copy_diff';
        }

        $activeCustomMethod = null;
        if ($requestedMode === 'custom') {
            $methodId = $request->query('method');
            if ($methodId) {
                $activeCustomMethod = $customMethods->firstWhere('id', (int) $methodId);
            }
            if (!$activeCustomMethod && $customMethods->isNotEmpty()) {
                $activeCustomMethod = $customMethods->first();
            }
        }

        return view('grammars.reviews.index', compact(
            'lesson',
            'content',
            'examples',
            'isHtmlFormat',
            'sections',
            'questionsBySection',
            'copyDocuments',
            'customMethods',
            'activeCustomMethod',
            'seedCustomItems',
            'requestedMode'
        ));
    }

    /**
     * Process review submission across all 3 modes (copy_diff, custom, structured_recall).
     */
    public function submit(Request $request, $id)
    {
        $lesson = GrammarLesson::findOrFail($id);
        $reviewMode = $request->input('review_mode', 'structured_recall');

        $user = Auth::user() ?: User::first();
        $oldUnlockedIds = $user ? $user->achievements()->pluck('achievements.id')->toArray() : [];

        $durationSeconds = intval($request->input('duration_seconds', 0));
        $reviewMinutes = max(1, round($durationSeconds / 60));
        $logDate = date('Y-m-d');

        if ($reviewMode === 'copy_diff') {
            return $this->submitCopyDiff($request, $lesson, $user, $oldUnlockedIds, $durationSeconds, $reviewMinutes, $logDate);
        }

        if ($reviewMode === 'custom') {
            return $this->submitCustom($request, $lesson, $user, $oldUnlockedIds, $durationSeconds, $reviewMinutes, $logDate);
        }

        return $this->submitStructuredRecall($request, $lesson, $user, $oldUnlockedIds, $durationSeconds, $reviewMinutes, $logDate);
    }

    /**
     * Show detailed comparative report of a review attempt.
     */
    public function show($id)
    {
        $review = GrammarReview::with(['lesson.topic.category', 'customMethod'])->findOrFail($id);

        // Auto-compute fast local Laravel evaluation on first view if not yet saved
        $answers = is_array($review->answers) ? $review->answers : [];
        if (empty($answers['evaluations']['local'])) {
            $localEval = app(\App\Services\Grammar\GrammarEvaluationService::class)->evaluateLocal($review);
            $answers['evaluations']['local'] = $localEval;
            $review->answers = $answers;
            $review->save();
        }

        $aiConfig = [
            'has_gemini_key' => !empty(config('services.gemini.api_key')),
            'gemini_model' => config('services.gemini.model', 'gemini-2.5-flash'),
            'has_openai_key' => !empty(config('services.openai.api_key')),
            'openai_model' => config('services.openai.model', 'gpt-4o-mini'),
        ];

        return view('grammars.review-detail', compact('review', 'aiConfig'));
    }

    private function submitCopyDiff(Request $request, GrammarLesson $lesson, $user, array $oldUnlockedIds, int $durationSeconds, int $reviewMinutes, string $logDate)
    {
        $sections = $this->diffService->getNormalizedSections($lesson);
        $isHtmlFormat = ($sections !== null);
        $content = $isHtmlFormat ? null : (json_decode($lesson->content, true) ?? []);
        $examples = $isHtmlFormat ? [] : (json_decode($lesson->example, true) ?? []);
        $copyDocuments = $this->diffService->buildCopyDocuments($lesson, $sections, $content, $examples);

        $excludeExamples = (bool) $request->input('exclude_examples', false);
        $studentCopies = $request->input('copy_answers', []);

        $copyResults = [];
        $totalWeight = 0;
        $weightedScoreSum = 0;

        foreach ($copyDocuments as $doc) {
            $docId = $doc['id'];
            $refText = ($excludeExamples && trim($doc['no_example_text']) !== '')
                ? $doc['no_example_text']
                : $doc['full_text'];
            $studentText = trim((string) ($studentCopies[$docId] ?? ''));

            $diff = $this->diffService->computeWordDiff($refText, $studentText);
            $weight = max(1, $diff['reference_words']);
            $totalWeight += $weight;
            $weightedScoreSum += ($diff['accuracy'] * $weight);

            $copyResults[$docId] = [
                'title' => $doc['title'],
                'reference_text' => $refText,
                'student_text' => $studentText,
                'accuracy' => $diff['accuracy'],
                'matched_words' => $diff['matched_words'],
                'reference_words' => $diff['reference_words'],
                'student_words' => $diff['student_words'],
                'missing_words' => $diff['missing_words'],
                'extra_words' => $diff['extra_words'],
                'tokens' => $diff['tokens'],
            ];
        }

        $totalScore = $totalWeight > 0 ? (int) round($weightedScoreSum / $totalWeight) : 0;
        $passed = $totalScore >= $lesson->passing_score;

        $review = GrammarReview::create([
            'lesson_id' => $lesson->id,
            'review_mode' => 'copy_diff',
            'score' => $totalScore,
            'duration_seconds' => $durationSeconds,
            'passed' => $passed,
            'answers' => [
                'mode' => 'copy_diff',
                'exclude_examples' => $excludeExamples,
                'sections' => $copyResults,
            ],
        ]);

        $this->recordReviewStudyStats($lesson, $logDate, $reviewMinutes, 'Chép tài liệu & Đối chiếu', $totalScore, $lesson->passing_score);
        $this->checkAchievements($user, $oldUnlockedIds);

        return redirect()->route('grammar.reviews.show', $review->id)
            ->with('success', 'Nộp bài chép & đối chiếu thành công! Độ khớp đạt: ' . $totalScore . '%');
    }

    private function submitCustom(Request $request, GrammarLesson $lesson, $user, array $oldUnlockedIds, int $durationSeconds, int $reviewMinutes, string $logDate)
    {
        $customMethod = GrammarCustomReviewMethod::where('lesson_id', $lesson->id)
            ->findOrFail($request->input('custom_method_id'));

        $items = is_array($customMethod->items) ? $customMethod->items : [];
        $submittedAnswers = $request->input('custom_answers', []);

        $evaluatedItems = [];
        $totalWeight = 0;
        $earnedWeight = 0;

        foreach ($items as $idx => $item) {
            $itemId = $item['id'] ?? ('item_' . $idx);
            $type = $item['type'] ?? 'short_answer';
            $prompt = (string) ($item['prompt'] ?? '');
            $expected = (string) ($item['expected_answer'] ?? '');
            $weight = max(1, (int) ($item['weight'] ?? 10));
            $studentRaw = $submittedAnswers[$itemId] ?? '';

            $totalWeight += $weight;
            $itemScore = 0;
            $accuracy = 0;
            $isCorrect = false;
            $diffTokens = [];

            if ($type === 'checklist') {
                $checked = ($studentRaw === '1' || $studentRaw === 1 || $studentRaw === true || $studentRaw === 'on');
                $isCorrect = $checked;
                $accuracy = $checked ? 100 : 0;
                $itemScore = $checked ? $weight : 0;
                $studentDisplay = $checked ? 'Đã thuộc & tự xác nhận đạt' : 'Chưa thuộc';
            } elseif ($type === 'essay') {
                $studentDisplay = trim((string) $studentRaw);
                if (trim($expected) === '') {
                    $isCorrect = mb_strlen($studentDisplay, 'UTF-8') >= 5;
                    $accuracy = $isCorrect ? 100 : 0;
                    $itemScore = $isCorrect ? $weight : 0;
                } else {
                    $diff = $this->diffService->computeWordDiff($expected, $studentDisplay);
                    $accuracy = $diff['accuracy'];
                    $diffTokens = $diff['tokens'];
                    $isCorrect = $accuracy >= 75;
                    $itemScore = round($weight * ($accuracy / 100), 1);
                }
            } else {
                $studentDisplay = trim((string) $studentRaw);
                if (trim($expected) === '') {
                    $isCorrect = $studentDisplay !== '';
                    $accuracy = $isCorrect ? 100 : 0;
                    $itemScore = $isCorrect ? $weight : 0;
                } elseif ($this->diffService->isFuzzyMatch($studentDisplay, $expected)) {
                    $isCorrect = true;
                    $accuracy = 100;
                    $itemScore = $weight;
                } else {
                    $diff = $this->diffService->computeWordDiff($expected, $studentDisplay);
                    $accuracy = $diff['accuracy'];
                    $diffTokens = $diff['tokens'];
                    $isCorrect = $accuracy >= 85;
                    $itemScore = $isCorrect ? $weight : round($weight * ($accuracy / 100), 1);
                }
            }

            $earnedWeight += $itemScore;

            $evaluatedItems[] = [
                'id' => $itemId,
                'type' => $type,
                'prompt' => $prompt,
                'expected' => $expected,
                'student' => $studentDisplay,
                'weight' => $weight,
                'earned' => $itemScore,
                'accuracy' => $accuracy,
                'is_correct' => $isCorrect,
                'tokens' => $diffTokens,
            ];
        }

        $totalScore = $totalWeight > 0 ? (int) round(($earnedWeight / $totalWeight) * 100) : 0;
        $passingThreshold = (int) ($customMethod->passing_score ?: $lesson->passing_score);
        $passed = $totalScore >= $passingThreshold;

        $review = GrammarReview::create([
            'lesson_id' => $lesson->id,
            'review_mode' => 'custom',
            'custom_method_id' => $customMethod->id,
            'score' => $totalScore,
            'duration_seconds' => $durationSeconds,
            'passed' => $passed,
            'answers' => [
                'mode' => 'custom',
                'method_id' => $customMethod->id,
                'method_name' => $customMethod->name,
                'passing_score' => $passingThreshold,
                'items' => $evaluatedItems,
            ],
        ]);

        $this->recordReviewStudyStats($lesson, $logDate, $reviewMinutes, 'Tùy chỉnh: ' . $customMethod->name, $totalScore, $passingThreshold);
        $this->checkAchievements($user, $oldUnlockedIds);

        return redirect()->route('grammar.reviews.show', $review->id)
            ->with('success', 'Hoàn thành bài ôn tùy chỉnh "' . $customMethod->name . '"! Điểm số: ' . $totalScore . '/100');
    }

    private function submitStructuredRecall(Request $request, GrammarLesson $lesson, $user, array $oldUnlockedIds, int $durationSeconds, int $reviewMinutes, string $logDate)
    {
        $sections = $this->diffService->getNormalizedSections($lesson);
        $isHtmlFormat = ($sections !== null);

        if ($isHtmlFormat) {
            $questionsBySection = $this->diffService->parseQuestionsFromSections($sections);
            $totalPossibleQuestions = 0;
            $totalCorrectQuestions = 0;
            $sectionsScores = [];
            $allAnswersDetails = [];

            foreach ($sections as $sec) {
                $secId = $sec['id'];
                $parsed = $questionsBySection[$secId];
                $secPossible = 0;
                $secCorrect = 0;

                $secFormulaDetails = [];
                if (!empty($parsed['formulas'])) {
                    foreach (['affirmative', 'negative', 'question'] as $key) {
                        if (isset($parsed['formulas'][$key]) && trim($parsed['formulas'][$key]) !== '') {
                            $correctAnswer = $parsed['formulas'][$key];
                            $studentAnswer = (string) $request->input("answers_formula.{$secId}.{$key}", '');
                            $isCorrect = $this->diffService->isFuzzyMatch($studentAnswer, $correctAnswer);
                            $secPossible++;
                            if ($isCorrect) $secCorrect++;
                            $secFormulaDetails[$key] = [
                                'name' => $key === 'affirmative' ? 'Thể khẳng định (+)' : ($key === 'negative' ? 'Thể phủ định (-)' : 'Thể nghi vấn (?)'),
                                'student' => $studentAnswer,
                                'actual' => $correctAnswer,
                                'is_correct' => $isCorrect,
                                'score' => $isCorrect ? 10 : 0,
                            ];
                        }
                    }
                }

                $secUsageDetails = [];
                if (!empty($parsed['usages'])) {
                    $studentUsages = $request->input("answers_usage.{$secId}", []);
                    foreach ($parsed['usages'] as $idx => $correctAnswer) {
                        $studentAnswer = (string) ($studentUsages[$idx] ?? '');
                        $isCorrect = $this->diffService->isFuzzyMatch($studentAnswer, $correctAnswer);
                        $secPossible++;
                        if ($isCorrect) $secCorrect++;
                        $secUsageDetails[] = [
                            'name' => 'Cách dùng ' . ($idx + 1),
                            'student' => $studentAnswer,
                            'actual' => $correctAnswer,
                            'is_correct' => $isCorrect,
                            'score' => $isCorrect ? 10 : 0,
                        ];
                    }
                }

                $secExampleDetails = [];
                if (!empty($parsed['examples'])) {
                    $studentExamples = $request->input("answers_example.{$secId}", []);
                    foreach ($parsed['examples'] as $idx => $exData) {
                        $correctAnswer = (string) $exData['sentence'];
                        $studentAnswer = (string) ($studentExamples[$idx] ?? '');
                        $isCorrect = $this->diffService->isFuzzyMatch($studentAnswer, $correctAnswer);
                        $secPossible++;
                        if ($isCorrect) $secCorrect++;
                        $secExampleDetails[] = [
                            'vietnamese' => $exData['note'] ?? '',
                            'student' => $studentAnswer,
                            'actual' => $correctAnswer,
                            'is_correct' => $isCorrect,
                            'score' => $isCorrect ? 10 : 0,
                        ];
                    }
                }

                $secScore = $secPossible > 0 ? round(($secCorrect / $secPossible) * 100) : 100;
                $sectionsScores[$secId] = [
                    'title' => $sec['title'],
                    'score' => $secScore,
                    'study_time' => $sec['study_time_target'] ?? 15,
                    'min_review' => $sec['min_review_time_target'] ?? 10,
                ];
                $allAnswersDetails[$secId] = [
                    'title' => $sec['title'],
                    'formulas' => $secFormulaDetails,
                    'usages' => $secUsageDetails,
                    'examples' => $secExampleDetails,
                    'score' => $secScore,
                ];

                $totalPossibleQuestions += $secPossible;
                $totalCorrectQuestions += $secCorrect;
            }

            $totalScore = $totalPossibleQuestions > 0 ? round(($totalCorrectQuestions / $totalPossibleQuestions) * 100) : 100;
            $passed = $totalScore >= $lesson->passing_score;

            $review = GrammarReview::create([
                'lesson_id' => $lesson->id,
                'review_mode' => 'structured_recall',
                'score' => $totalScore,
                'duration_seconds' => $durationSeconds,
                'passed' => $passed,
                'answers' => [
                    'is_html_format' => true,
                    'sections' => $allAnswersDetails,
                ],
            ]);

            $studyLog = GrammarStudyLog::firstOrNew(['lesson_id' => $lesson->id, 'session_date' => $logDate]);
            $studyLog->review_time += $reviewMinutes;
            $studyLog->sessions_count += 1;
            $studyLog->save();

            $timePerSection = max(1, round($reviewMinutes / max(1, count($sectionsScores))));
            foreach ($sectionsScores as $secData) {
                $secRev = GrammarSectionReview::firstOrNew(['lesson_id' => $lesson->id, 'section_name' => $secData['title']]);
                $secRev->study_time = $secData['study_time'];
                $secRev->min_review_time = $secData['min_review'];
                $secRev->review_count += 1;
                $secRev->review_time += $timePerSection;
                $secRev->review_score = $secData['score'];
                $secRev->status = $secRev->review_score >= $lesson->passing_score ? 'Đạt' : 'Chưa đạt';
                $secRev->save();
            }
        } else {
            // Legacy JSON Format
            $correctContent = json_decode($lesson->content, true) ?? [];
            $correctExamples = json_decode($lesson->example, true) ?? [];

            $formulaAffCorrect = (string) ($correctContent['formula']['affirmative'] ?? '');
            $formulaNegCorrect = (string) ($correctContent['formula']['negative'] ?? '');
            $formulaQuesCorrect = (string) ($correctContent['formula']['question'] ?? '');

            $studentAff = (string) $request->input('answers_affirmative', '');
            $studentNeg = (string) $request->input('answers_negative', '');
            $studentQues = (string) $request->input('answers_question', '');

            $affCorrect = $this->diffService->isFuzzyMatch($studentAff, $formulaAffCorrect);
            $negCorrect = $this->diffService->isFuzzyMatch($studentNeg, $formulaNegCorrect);
            $quesCorrect = $this->diffService->isFuzzyMatch($studentQues, $formulaQuesCorrect);

            $formulaScore = ($affCorrect ? 10 : 0) + ($negCorrect ? 10 : 0) + ($quesCorrect ? 10 : 0);
            $formulasDetails = [
                'affirmative' => ['name' => 'Thể khẳng định (+)', 'student' => $studentAff, 'actual' => $formulaAffCorrect, 'is_correct' => $affCorrect, 'score' => $affCorrect ? 10 : 0],
                'negative' => ['name' => 'Thể phủ định (-)', 'student' => $studentNeg, 'actual' => $formulaNegCorrect, 'is_correct' => $negCorrect, 'score' => $negCorrect ? 10 : 0],
                'question' => ['name' => 'Thể nghi vấn (?)', 'student' => $studentQues, 'actual' => $formulaQuesCorrect, 'is_correct' => $quesCorrect, 'score' => $quesCorrect ? 10 : 0],
            ];

            $actualUsages = $correctContent['usage'] ?? [];
            $studentUsages = $request->input('answers_usage', []);
            $usagesDetails = [];
            $usageScore = 0;
            $usageWeight = count($actualUsages) > 0 ? (30 / count($actualUsages)) : 30;
            foreach ($actualUsages as $idx => $actualUsage) {
                $studentUsage = (string) ($studentUsages[$idx] ?? '');
                $isCorrect = $this->diffService->isFuzzyMatch($studentUsage, (string) $actualUsage);
                if ($isCorrect) $usageScore += $usageWeight;
                $usagesDetails[] = ['name' => 'Cách dùng ' . ($idx + 1), 'student' => $studentUsage, 'actual' => $actualUsage, 'is_correct' => $isCorrect, 'score' => $isCorrect ? round($usageWeight, 1) : 0];
            }
            $usageScore = min(30, round($usageScore));

            $examplesDetails = [];
            $exampleScore = 0;
            $exampleWeight = count($correctExamples) > 0 ? (40 / count($correctExamples)) : 40;
            $studentExamples = $request->input('answers_example', []);
            foreach ($correctExamples as $idx => $ex) {
                $actualEnglish = (string) ($ex['sentence'] ?? '');
                $studentEnglish = (string) ($studentExamples[$idx] ?? '');
                $isCorrect = $this->diffService->isFuzzyMatch($studentEnglish, $actualEnglish);
                if ($isCorrect) $exampleScore += $exampleWeight;
                $examplesDetails[] = ['vietnamese' => $ex['note'] ?? '', 'student' => $studentEnglish, 'actual' => $actualEnglish, 'is_correct' => $isCorrect, 'score' => $isCorrect ? round($exampleWeight, 1) : 0];
            }
            $exampleScore = min(40, round($exampleScore));

            $totalScore = $formulaScore + $usageScore + $exampleScore;
            $passed = $totalScore >= $lesson->passing_score;

            $review = GrammarReview::create([
                'lesson_id' => $lesson->id,
                'review_mode' => 'structured_recall',
                'score' => $totalScore,
                'duration_seconds' => $durationSeconds,
                'passed' => $passed,
                'answers' => [
                    'formulas' => $formulasDetails,
                    'usages' => $usagesDetails,
                    'examples' => $examplesDetails,
                ],
            ]);

            $this->recordReviewStudyStats($lesson, $logDate, $reviewMinutes, 'Công Thức (Formula)', round(($formulaScore / 30) * 100), $lesson->passing_score);
            $this->recordReviewStudyStats($lesson, $logDate, max(1, round($reviewMinutes / 3)), 'Cách Dùng (Usage)', round(($usageScore / 30) * 100), $lesson->passing_score);
            $this->recordReviewStudyStats($lesson, $logDate, max(1, round($reviewMinutes / 3)), 'Ví Dụ (Examples)', round(($exampleScore / 40) * 100), $lesson->passing_score);
        }

        $this->checkAchievements($user, $oldUnlockedIds);

        return redirect()->route('grammar.reviews.show', $review->id)
            ->with('success', 'Nộp bài ôn tập thành công! Điểm số đạt được: ' . $totalScore);
    }

    private function recordReviewStudyStats(GrammarLesson $lesson, string $logDate, int $reviewMinutes, string $sectionName, int $score, int $passingThreshold): void
    {
        $studyLog = GrammarStudyLog::firstOrNew([
            'lesson_id' => $lesson->id,
            'session_date' => $logDate,
        ]);
        $studyLog->review_time += $reviewMinutes;
        $studyLog->sessions_count += 1;
        $studyLog->save();

        $secRev = GrammarSectionReview::firstOrNew([
            'lesson_id' => $lesson->id,
            'section_name' => $sectionName,
        ]);
        $secRev->study_time = $secRev->study_time ?: 15;
        $secRev->min_review_time = $secRev->min_review_time ?: 10;
        $secRev->review_count += 1;
        $secRev->review_time += $reviewMinutes;
        $secRev->review_score = $score;
        $secRev->status = $score >= $passingThreshold ? 'Đạt' : 'Chưa đạt';
        $secRev->save();
    }

    private function checkAchievements($user, array $oldUnlockedIds): void
    {
        if ($user) {
            AchievementService::checkAndUnlock($user);
            $newUnlocked = $user->achievements()->whereNotIn('achievements.id', $oldUnlockedIds)->get();
            if ($newUnlocked->isNotEmpty()) {
                session()->flash('newly_unlocked_achievements', $newUnlocked);
            }
        }
    }
}
