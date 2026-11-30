<?php

namespace App\Services\Grammar;

use App\Models\Grammar\GrammarReview;

/**
 * Rule-based local evaluator (Laravel / PHP) comparing student's grammar review
 * against the reference lesson/sample answers across 4 rubric criteria.
 */
class GrammarEvaluationService
{
    public function __construct(private GrammarDiffService $diffService)
    {
    }

    /**
     * Extract normalized (referenceText, studentText, mode) pairs from any GrammarReview.
     */
    public function extractComparisonPairs(GrammarReview $review): array
    {
        $answers = $review->answers ?? [];
        $mode = $review->review_mode ?? ($answers['mode'] ?? 'structured_recall');
        $pairs = [];

        if ($mode === 'copy_diff' && !empty($answers['sections'])) {
            foreach ($answers['sections'] as $sec) {
                $pairs[] = [
                    'title' => (string) ($sec['title'] ?? 'Nội dung bài học'),
                    'reference' => (string) ($sec['reference_text'] ?? ''),
                    'student' => (string) ($sec['student_text'] ?? ''),
                ];
            }
        } elseif ($mode === 'custom' && !empty($answers['items'])) {
            foreach ($answers['items'] as $idx => $item) {
                $pairs[] = [
                    'title' => 'Mục ' . ($idx + 1) . ': ' . ($item['prompt'] ?? ''),
                    'reference' => (string) ($item['expected'] ?? ''),
                    'student' => (string) ($item['student'] ?? ''),
                ];
            }
        } else {
            // Structured recall (HTML or Legacy JSON)
            if (!empty($answers['is_html_format']) && !empty($answers['sections'])) {
                foreach ($answers['sections'] as $sec) {
                    $refLines = [];
                    $stuLines = [];
                    foreach (($sec['formulas'] ?? []) as $f) {
                        $refLines[] = ($f['name'] ?? 'Công thức') . ': ' . ($f['actual'] ?? '');
                        $stuLines[] = ($f['name'] ?? 'Công thức') . ': ' . ($f['student'] ?? '');
                    }
                    foreach (($sec['usages'] ?? []) as $u) {
                        $refLines[] = (string) ($u['actual'] ?? '');
                        $stuLines[] = (string) ($u['student'] ?? '');
                    }
                    foreach (($sec['examples'] ?? []) as $ex) {
                        $refLines[] = (string) ($ex['actual'] ?? '');
                        $stuLines[] = (string) ($ex['student'] ?? '');
                    }
                    $pairs[] = [
                        'title' => (string) ($sec['title'] ?? 'Phần nội dung'),
                        'reference' => implode("\n", $refLines),
                        'student' => implode("\n", $stuLines),
                    ];
                }
            } else {
                $refLines = [];
                $stuLines = [];
                foreach (($answers['formulas'] ?? []) as $f) {
                    $refLines[] = ($f['name'] ?? 'Công thức') . ': ' . ($f['actual'] ?? '');
                    $stuLines[] = ($f['name'] ?? 'Công thức') . ': ' . ($f['student'] ?? '');
                }
                foreach (($answers['usages'] ?? []) as $u) {
                    $refLines[] = (string) ($u['actual'] ?? '');
                    $stuLines[] = (string) ($u['student'] ?? '');
                }
                foreach (($answers['examples'] ?? []) as $ex) {
                    $refLines[] = (string) ($ex['actual'] ?? '');
                    $stuLines[] = (string) ($ex['student'] ?? '');
                }
                if (!empty($refLines)) {
                    $pairs[] = [
                        'title' => $review->lesson->title ?? 'Bài học ngữ pháp',
                        'reference' => implode("\n", $refLines),
                        'student' => implode("\n", $stuLines),
                    ];
                }
            }
        }

        return $pairs;
    }

    /**
     * Run local multi-criteria evaluation (Rubric 100 points) comparing student's review vs. sample.
     */
    public function evaluateLocal(GrammarReview $review): array
    {
        $pairs = $this->extractComparisonPairs($review);

        $fullReference = implode("\n", array_filter(array_map(fn($p) => trim($p['reference']), $pairs)));
        $fullStudent = implode("\n", array_filter(array_map(fn($p) => trim($p['student']), $pairs)));

        if ($fullReference === '') {
            return [
                'engine' => 'local',
                'engine_label' => 'Đánh giá tự động (Laravel)',
                'evaluated_at' => now()->format('H:i · d/m/Y'),
                'overall_score' => (int) $review->score,
                'grade' => $this->scoreToGrade((int) $review->score),
                'summary' => 'Bài ôn này không có văn bản bài mẫu đối chiếu; điểm số được lấy trực tiếp từ kết quả chấm mục tiêu.',
                'criteria' => [],
                'strengths' => ['Đã hoàn thành lượt ôn tập.'],
                'mistakes_and_gaps' => [],
                'study_advice' => 'Bổ sung đáp án mẫu đầy đủ để hệ thống có thể phân tích sâu hơn.',
            ];
        }

        $diff = $this->diffService->computeWordDiff($fullReference, $fullStudent);
        $refCount = max(1, $diff['reference_words']);
        $stuCount = max(1, $diff['student_words']);

        // 1. Completeness (Recall): % of reference words covered
        $completeness = $diff['student_words'] === 0 ? 0 : (int) round(($diff['matched_words'] / $refCount) * 100);

        // 2. Cleanliness / Precision: avoids extra/wrong filler words
        $precision = $diff['student_words'] === 0 ? 0 : (int) round(($diff['matched_words'] / $stuCount) * 100);

        // 3. Expression & Phrase Order (Bigram Jaccard + F1 blend)
        $bigramScore = $this->computeBigramSimilarity($fullReference, $fullStudent);
        $expressionScore = (int) round(($diff['accuracy'] * 0.6) + ($bigramScore * 0.4));

        // 4. Formula & Core Structure Accuracy (lines containing +, -, ?, S +, V...)
        $formulaAnalysis = $this->analyzeLines($fullReference, $fullStudent);
        $formulaScore = $formulaAnalysis['formula_score'];

        // Weighted overall score
        $overall = (int) round(
            ($completeness * 0.35) +
            ($formulaScore * 0.25) +
            ($expressionScore * 0.25) +
            ($precision * 0.15)
        );
        $overall = max(0, min(100, $overall));

        $grade = $this->scoreToGrade($overall);

        // Build actionable strengths & gaps
        $strengths = [];
        $gaps = [];

        if ($completeness >= 85) {
            $strengths[] = "Bao phủ rất tốt kiến thức bài mẫu ({$diff['matched_words']}/{$diff['reference_words']} từ khóa chính, đạt {$completeness}%).";
        } elseif ($completeness >= 65) {
            $strengths[] = "Nắm được khung ý chính của bài ({$completeness}% nội dung bài mẫu).";
        }

        if ($formulaScore >= 85) {
            $strengths[] = "Ghi nhớ chính xác phần công thức & cấu trúc trọng tâm ({$formulaScore}%).";
        } elseif ($formulaScore < 75) {
            $gaps[] = "Phần công thức/cấu trúc còn sai lệch hoặc thiếu chi tiết ({$formulaScore}%) — cần viết lại rõ từng thể (+ / − / ?).";
        }

        if ($precision >= 90 && $diff['student_words'] > 0) {
            $strengths[] = "Diễn đạt gọn gàng, rất ít từ dư thừa hoặc sai lệch ({$precision}% độ chuẩn xác).";
        } elseif ($diff['extra_words'] > 5) {
            $gaps[] = "Có {$diff['extra_words']} từ dư/sai khác so với bài mẫu — nên rà lại chính tả và thuật ngữ.";
        }

        foreach (array_slice($formulaAnalysis['weak_lines'], 0, 4) as $wl) {
            $gaps[] = "Dòng chưa đầy đủ ({$wl['match_pct']}%): \"{$wl['line']}\"";
        }

        if (empty($strengths)) {
            $strengths[] = 'Bạn đã chủ động thực hiện lượt ôn tập để kiểm tra trí nhớ.';
        }

        if ($overall >= 90) {
            $summary = "Xuất sắc! Bài ôn của bạn đạt độ tương đồng rất cao ({$overall}/100) so với bài mẫu, nắm chắc cả công thức lẫn quy tắc cách dùng.";
            $advice = 'Bạn đã sẵn sàng chuyển sang luyện đề thực chiến hoặc ôn lặp lại sau 3–7 ngày (SRS) mà không cần nhìn tài liệu.';
        } elseif ($overall >= 80) {
            $summary = "Tốt! Bạn đạt {$overall}/100 điểm, đã nắm vững phần lớn kiến thức cốt lõi của bài học.";
            $advice = 'Xem nhanh lại các dòng bị thiếu màu vàng bên trên, sau đó thử chép lại nhanh 1 lượt nữa (ẩn tài liệu gốc) để chạm mốc 95%+.';
        } elseif ($overall >= 60) {
            $summary = "Khá ({$overall}/100). Bạn nhớ được khung chính nhưng vẫn còn thiếu một số ý quan trọng hoặc nhầm chi tiết công thức.";
            $advice = 'Tập trung đọc kỹ các mục liệt kê ở phần "Điểm hổng cần bổ sung", ghi chú lại ý hay quên rồi ôn lại sau 15–30 phút.';
        } else {
            $summary = "Cần củng cố thêm ({$overall}/100). Bài ôn còn thiếu nhiều nội dung so với bài mẫu.";
            $advice = 'Hãy mở lại tài liệu gốc, đọc chậm từng mục (Công thức → Cách dùng → Ngoại lệ), chép có đối chiếu 1 lượt rồi gấp tài liệu tự viết lại.';
        }

        return [
            'engine' => 'local',
            'engine_label' => 'Đánh giá tự động (Laravel)',
            'evaluated_at' => now()->format('H:i · d/m/Y'),
            'overall_score' => $overall,
            'grade' => $grade,
            'summary' => $summary,
            'criteria' => [
                ['label' => 'Độ đầy đủ kiến thức', 'score' => $completeness, 'weight' => '35%'],
                ['label' => 'Chính xác công thức & cấu trúc', 'score' => $formulaScore, 'weight' => '25%'],
                ['label' => 'Độ khớp diễn đạt & trật tự ý', 'score' => $expressionScore, 'weight' => '25%'],
                ['label' => 'Độ gọn gàng (ít từ dư/sai)', 'score' => $precision, 'weight' => '15%'],
            ],
            'strengths' => $strengths,
            'mistakes_and_gaps' => $gaps,
            'study_advice' => $advice,
        ];
    }

    private function computeBigramSimilarity(string $refText, string $stuText): int
    {
        $toBigrams = function (string $txt): array {
            $words = preg_split('/\s+/u', trim($txt), -1, PREG_SPLIT_NO_EMPTY) ?: [];
            $norms = [];
            foreach ($words as $w) {
                $n = $this->diffService->normalizeWord($w);
                if ($n !== '') {
                    $norms[] = $n;
                }
            }
            if (count($norms) < 2) {
                return $norms;
            }
            $bg = [];
            for ($i = 0; $i < count($norms) - 1; $i++) {
                $bg[] = $norms[$i] . ' ' . $norms[$i + 1];
            }
            return array_values(array_unique($bg));
        };

        $b1 = $toBigrams($refText);
        $b2 = $toBigrams($stuText);
        if (empty($b1)) {
            return 100;
        }
        if (empty($b2)) {
            return 0;
        }
        $inter = count(array_intersect($b1, $b2));
        $union = count(array_unique(array_merge($b1, $b2)));
        return $union > 0 ? (int) round(($inter / $union) * 100) : 0;
    }

    private function analyzeLines(string $refText, string $stuText): array
    {
        $stuNormWords = [];
        foreach ((preg_split('/\s+/u', trim($stuText), -1, PREG_SPLIT_NO_EMPTY) ?: []) as $w) {
            $n = $this->diffService->normalizeWord($w);
            if ($n !== '') {
                $stuNormWords[$n] = true;
            }
        }

        $refLines = preg_split('/\r\n|\r|\n/', trim($refText)) ?: [];
        $formulaScores = [];
        $weakLines = [];

        foreach ($refLines as $line) {
            $line = trim($line);
            if ($line === '' || mb_strlen($line, 'UTF-8') < 6) {
                continue;
            }
            $words = preg_split('/\s+/u', $line, -1, PREG_SPLIT_NO_EMPTY) ?: [];
            $normWords = [];
            foreach ($words as $w) {
                $n = $this->diffService->normalizeWord($w);
                if ($n !== '') {
                    $normWords[] = $n;
                }
            }
            if (empty($normWords)) {
                continue;
            }
            $hit = 0;
            foreach ($normWords as $nw) {
                if (isset($stuNormWords[$nw])) {
                    $hit++;
                }
            }
            $pct = (int) round(($hit / count($normWords)) * 100);

            $isFormulaLine = (bool) preg_match('/(s\s*\+|\(\+\)|\(-\)|\(\?\)|công thức|v\(s\/es\)|v-ing|v3\/ed|have\/has|will\s*\+|am\/is\/are)/iu', $line);
            if ($isFormulaLine) {
                $formulaScores[] = $pct;
            }

            if ($pct < 75) {
                $weakLines[] = [
                    'line' => mb_strimwidth($line, 0, 110, '...'),
                    'match_pct' => $pct,
                ];
            }
        }

        usort($weakLines, fn($a, $b) => $a['match_pct'] <=> $b['match_pct']);

        if (!empty($formulaScores)) {
            $formulaScore = (int) round(array_sum($formulaScores) / count($formulaScores));
        } else {
            // Fallback to word overlap if lesson has no explicit formula markers
            $diff = $this->diffService->computeWordDiff($refText, $stuText);
            $formulaScore = $diff['accuracy'];
        }

        return [
            'formula_score' => $formulaScore,
            'weak_lines' => $weakLines,
        ];
    }

    private function scoreToGrade(int $score): string
    {
        if ($score >= 95) return 'A+ (Xuất sắc)';
        if ($score >= 85) return 'A (Giỏi)';
        if ($score >= 75) return 'B (Khá)';
        if ($score >= 60) return 'C (Trung bình)';
        return 'D (Cần ôn lại)';
    }
}
