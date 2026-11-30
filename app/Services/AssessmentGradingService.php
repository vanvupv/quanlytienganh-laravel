<?php

namespace App\Services;

use App\Models\AssessmentDetail;
use App\Models\Result;
use App\Models\UserAssessment;

class AssessmentGradingService
{
    /**
     * Grade a single question answer.
     *
     * @param  mixed $rawUserAnswer
     * @return array{
     *     serialized_answer: ?string,
     *     is_correct: bool,
     *     earned_point: float,
     *     is_graded: bool,
     *     is_blank: bool
     * }
     */
    public function gradeQuestion(AssessmentDetail $detail, mixed $rawUserAnswer): array
    {
        $maxPoint = (float) ($detail->point ?: 1);
        $type = $detail->question_type ?: AssessmentDetail::TYPE_FILL_BLANK;

        // 1. Essay (self-graded)
        if ($type === AssessmentDetail::TYPE_ESSAY) {
            $text = is_string($rawUserAnswer) ? trim($rawUserAnswer) : '';
            return [
                'serialized_answer' => $text !== '' ? $text : null,
                'is_correct' => false,
                'earned_point' => 0.0,
                'is_graded' => false,
                'is_blank' => $text === '',
            ];
        }

        // 2. Multiple choice (array of keys)
        if ($type === AssessmentDetail::TYPE_MULTIPLE_CHOICE) {
            $selected = is_array($rawUserAnswer) ? $rawUserAnswer : [];
            $selected = array_values(array_unique(array_filter(array_map(
                fn ($v) => strtoupper(trim((string) $v)),
                $selected
            ))));
            sort($selected);

            if (empty($selected)) {
                return [
                    'serialized_answer' => null,
                    'is_correct' => false,
                    'earned_point' => 0.0,
                    'is_graded' => true,
                    'is_blank' => true,
                ];
            }

            $expected = array_values(array_unique(array_filter(array_map(
                fn ($v) => strtoupper(trim($v)),
                preg_split('/[,;|]+/', (string) $detail->answer) ?: []
            ))));
            sort($expected);

            $isCorrect = ($selected === $expected);

            return [
                'serialized_answer' => implode(',', $selected),
                'is_correct' => $isCorrect,
                'earned_point' => $isCorrect ? $maxPoint : 0.0,
                'is_graded' => true,
                'is_blank' => false,
            ];
        }

        // 3. Matching (associative array leftKey => rightKey)
        if ($type === AssessmentDetail::TYPE_MATCHING) {
            $userMap = [];
            if (is_array($rawUserAnswer)) {
                foreach ($rawUserAnswer as $k => $v) {
                    $val = strtoupper(trim((string) $v));
                    if ($val !== '') {
                        $userMap[strtoupper(trim((string) $k))] = $val;
                    }
                }
            }

            if (empty($userMap)) {
                return [
                    'serialized_answer' => null,
                    'is_correct' => false,
                    'earned_point' => 0.0,
                    'is_graded' => true,
                    'is_blank' => true,
                ];
            }

            $expectedMap = $this->parseMatchingAnswer((string) $detail->answer);
            $totalPairs = count($expectedMap);
            $matched = 0;

            foreach ($expectedMap as $leftKey => $rightKey) {
                if (isset($userMap[$leftKey]) && $userMap[$leftKey] === $rightKey) {
                    $matched++;
                }
            }

            $isCorrect = ($totalPairs > 0 && $matched === $totalPairs);
            $earned = $totalPairs > 0 ? round($maxPoint * ($matched / $totalPairs), 2) : 0.0;

            return [
                'serialized_answer' => json_encode($userMap, JSON_UNESCAPED_UNICODE),
                'is_correct' => $isCorrect,
                'earned_point' => $earned,
                'is_graded' => true,
                'is_blank' => false,
            ];
        }

        // 4. Single choice / True-False / Fill-blank / Reading group
        $userStr = is_array($rawUserAnswer)
            ? trim((string) ($rawUserAnswer[0] ?? ''))
            : trim((string) ($rawUserAnswer ?? ''));

        if ($userStr === '') {
            return [
                'serialized_answer' => null,
                'is_correct' => false,
                'earned_point' => 0.0,
                'is_graded' => true,
                'is_blank' => true,
            ];
        }

        $isCorrect = false;
        $expectedRaw = trim((string) $detail->answer);

        if ($type === AssessmentDetail::TYPE_SINGLE_CHOICE || ($type === AssessmentDetail::TYPE_READING_GROUP && !empty($detail->options))) {
            $isCorrect = $this->compareSingleChoice($userStr, $expectedRaw, $detail->options ?? []);
        } elseif ($type === AssessmentDetail::TYPE_TRUE_FALSE) {
            $isCorrect = $this->normalizeTrueFalse($userStr) === $this->normalizeTrueFalse($expectedRaw);
        } else {
            // fill_blank or reading_group without options: support multiple accepted answers separated by '|'
            $accepted = array_filter(array_map(
                fn ($v) => $this->normalizeText($v),
                explode('|', $expectedRaw)
            ));
            $isCorrect = in_array($this->normalizeText($userStr), $accepted, true);
        }

        return [
            'serialized_answer' => $userStr,
            'is_correct' => $isCorrect,
            'earned_point' => $isCorrect ? $maxPoint : 0.0,
            'is_graded' => true,
            'is_blank' => false,
        ];
    }

    /**
     * Recalculate summary statistics on a UserAssessment attempt from its Result rows.
     */
    public function recalculateAttempt(UserAssessment $attempt): UserAssessment
    {
        $attempt->load(['assessment', 'results.detail']);

        $results = $attempt->results;
        $totalQuestions = $results->count();
        $correctCount = 0;
        $wrongCount = 0;
        $blankCount = 0;
        $earnedPoints = 0.0;
        $maxPoints = 0.0;

        foreach ($results as $res) {
            $qPoint = (float) ($res->detail->point ?? 1);
            $maxPoints += $qPoint;
            $earnedPoints += (float) $res->earned_point;

            $isBlank = $res->user_answer === null || trim((string) $res->user_answer) === '';
            if ($isBlank) {
                $blankCount++;
            } elseif ($res->is_correct) {
                $correctCount++;
            } else {
                // Only count as wrong if already graded
                if ($res->is_graded) {
                    $wrongCount++;
                }
            }
        }

        $percentage = $maxPoints > 0 ? round(($earnedPoints / $maxPoints) * 100, 2) : 0.0;
        $passingScore = (float) ($attempt->assessment->passing_score ?? 50);
        if ($passingScore <= 0 && ($attempt->assessment->min_performance ?? 0) > 0) {
            $passingScore = (float) $attempt->assessment->min_performance;
        }

        $attempt->update([
            'score' => $correctCount,
            'total_questions' => $totalQuestions,
            'correct_count' => $correctCount,
            'wrong_count' => $wrongCount,
            'blank_count' => $blankCount,
            'earned_points' => round($earnedPoints, 2),
            'max_points' => round($maxPoints, 2),
            'percentage' => $percentage,
            'is_passed' => $percentage >= $passingScore,
        ]);

        return $attempt->fresh();
    }

    /**
     * @param  array<int, array{key?: string, text?: string}> $options
     */
    private function compareSingleChoice(string $userStr, string $expectedRaw, array $options): bool
    {
        $uNorm = $this->normalizeText($userStr);
        $eNorm = $this->normalizeText($expectedRaw);

        if ($uNorm === $eNorm) {
            return true;
        }

        // Allow matching by key or option text interchangeably
        foreach ($options as $opt) {
            $kNorm = $this->normalizeText((string) ($opt['key'] ?? ''));
            $tNorm = $this->normalizeText((string) ($opt['text'] ?? ''));
            if (($uNorm === $kNorm && $eNorm === $tNorm) || ($uNorm === $tNorm && $eNorm === $kNorm)) {
                return true;
            }
        }

        return false;
    }

    private function normalizeTrueFalse(string $val): string
    {
        $v = $this->normalizeText($val);
        return match ($v) {
            't', 'true', 'đúng', 'dung', 'yes', 'y' => 'true',
            'f', 'false', 'sai', 'no', 'n' => 'false',
            'ng', 'not given', 'not_given', 'không có thông tin' => 'not_given',
            default => $v,
        };
    }

    private function normalizeText(string $val): string
    {
        $val = mb_strtolower(trim($val), 'UTF-8');
        return preg_replace('/\s+/', ' ', $val) ?? $val;
    }

    /**
     * Parse "1-B, 2-C, 3-A" into ['1' => 'B', '2' => 'C', '3' => 'A'].
     *
     * @return array<string, string>
     */
    public function parseMatchingAnswer(string $raw): array
    {
        $map = [];
        $pairs = preg_split('/[,;\n]+/', $raw) ?: [];
        foreach ($pairs as $pair) {
            $pair = trim($pair);
            if ($pair === '') {
                continue;
            }
            if (preg_match('/^([^:\-=]+)\s*[:\-=]\s*(.+)$/', $pair, $m)) {
                $map[strtoupper(trim($m[1]))] = strtoupper(trim($m[2]));
            }
        }
        return $map;
    }
}
