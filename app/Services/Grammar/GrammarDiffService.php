<?php

namespace App\Services\Grammar;

use App\Models\Grammar\GrammarLesson;

class GrammarDiffService
{
    /**
     * Normalize lesson content into sections array (supports HTML, Hybrid JSON-HTML, and Legacy JSON).
     */
    public function getNormalizedSections(GrammarLesson $lesson): ?array
    {
        $content = $lesson->content;
        if (!$this->isJson($content)) {
            return [
                [
                    'id' => 'sec_default',
                    'title' => '1. Nội dung bài học',
                    'html' => $content,
                    'study_time_target' => $lesson->formula_study_time + $lesson->usage_study_time + $lesson->example_study_time,
                    'min_review_time_target' => $lesson->formula_min_review_time + $lesson->usage_min_review_time + $lesson->example_min_review_time,
                ]
            ];
        }

        $decoded = json_decode($content, true);
        if (!is_array($decoded)) {
            return null;
        }

        if (isset($decoded[0]['html'])) {
            return $decoded;
        }

        // Legacy JSON -> convert to clean HTML section
        $html = '';
        if (isset($decoded['formula'])) {
            $html .= '<h4 class="fw-bold text-dark mt-3 mb-2" style="font-size: 15.5px;">📋 Công thức cấu trúc tổng quát:</h4>';
            $html .= '<ul style="padding-left: 20px; list-style-type: disc;">';
            if (!empty($decoded['formula']['affirmative'])) {
                $html .= '<li class="mb-2">Thể khẳng định (+): <span class="grammar-highlight hl-red" data-category="red" data-name="Thể khẳng định (+)">' . e($decoded['formula']['affirmative']) . '</span></li>';
            }
            if (!empty($decoded['formula']['negative'])) {
                $html .= '<li class="mb-2">Thể phủ định (-): <span class="grammar-highlight hl-red" data-category="red" data-name="Thể phủ định (-)">' . e($decoded['formula']['negative']) . '</span></li>';
            }
            if (!empty($decoded['formula']['question'])) {
                $html .= '<li class="mb-2">Thể nghi vấn (?): <span class="grammar-highlight hl-red" data-category="red" data-name="Thể nghi vấn (?)">' . e($decoded['formula']['question']) . '</span></li>';
            }
            $html .= '</ul>';
        }

        if (!empty($decoded['usage'])) {
            $html .= '<h4 class="fw-bold text-dark mt-4 mb-2" style="font-size: 15.5px;">📘 Hướng dẫn cách dùng cốt lõi:</h4>';
            $html .= '<ol style="padding-left: 20px; list-style-type: decimal;">';
            foreach ($decoded['usage'] as $idx => $use) {
                $html .= '<li class="mb-2"><span class="grammar-highlight hl-blue" data-category="blue" data-name="Cách dùng ' . ($idx + 1) . '">' . e($use) . '</span></li>';
            }
            $html .= '</ol>';
        }

        $examplesDecoded = json_decode($lesson->example, true) ?? [];
        if (!empty($examplesDecoded)) {
            $html .= '<h4 class="fw-bold text-dark mt-4 mb-2" style="font-size: 15.5px;">✏️ Ví dụ minh họa học tập:</h4>';
            $html .= '<ul style="padding-left: 20px; list-style-type: circle;">';
            foreach ($examplesDecoded as $ex) {
                $note = !empty($ex['note']) ? $ex['note'] : 'Ví dụ';
                $html .= '<li class="mb-2">' . e($note) . ': <span class="grammar-highlight hl-green" data-category="green" data-name="' . e($note) . '">' . e($ex['sentence']) . '</span></li>';
            }
            $html .= '</ul>';
        }

        return [
            [
                'id' => 'sec_default',
                'title' => '1. Nội dung bài học',
                'html' => $html,
                'study_time_target' => $lesson->formula_study_time + $lesson->usage_study_time + $lesson->example_study_time,
                'min_review_time_target' => $lesson->formula_min_review_time + $lesson->usage_min_review_time + $lesson->example_min_review_time,
            ]
        ];
    }

    /**
     * Build clean reference text documents per section for Copy & Diff mode.
     */
    public function buildCopyDocuments(GrammarLesson $lesson, ?array $sections, $content = null, array $examples = []): array
    {
        $docs = [];
        if (is_array($sections) && count($sections) > 0) {
            foreach ($sections as $sec) {
                $html = (string) ($sec['html'] ?? '');
                $fullText = $this->htmlToPlainText($html, false);
                $noExampleText = $this->htmlToPlainText($html, true);
                if (trim($fullText) === '') {
                    continue;
                }
                $cleanNoEx = trim($noExampleText) !== '' ? $noExampleText : $fullText;
                $docs[] = [
                    'id' => (string) ($sec['id'] ?? 'sec_default'),
                    'title' => (string) ($sec['title'] ?? $lesson->title),
                    'full_text' => $fullText,
                    'no_example_text' => $cleanNoEx,
                    'full_word_count' => $this->countWords($fullText),
                    'no_example_word_count' => $this->countWords($cleanNoEx),
                ];
            }
        } else {
            $linesFull = [];
            $linesNoEx = [];
            if (!empty($content['formula'])) {
                $linesFull[] = 'Công thức:';
                $linesNoEx[] = 'Công thức:';
                foreach (['affirmative' => 'Khẳng định (+)', 'negative' => 'Phủ định (-)', 'question' => 'Nghi vấn (?)'] as $k => $label) {
                    if (!empty($content['formula'][$k])) {
                        $line = $label . ': ' . $content['formula'][$k];
                        $linesFull[] = $line;
                        $linesNoEx[] = $line;
                    }
                }
            }
            if (!empty($content['usage'])) {
                $linesFull[] = 'Cách dùng:';
                $linesNoEx[] = 'Cách dùng:';
                foreach ($content['usage'] as $u) {
                    $linesFull[] = '- ' . $u;
                    $linesNoEx[] = '- ' . $u;
                }
            }
            if (!empty($examples)) {
                $linesFull[] = 'Ví dụ:';
                foreach ($examples as $ex) {
                    $sentence = $ex['sentence'] ?? '';
                    $note = $ex['note'] ?? '';
                    $linesFull[] = '- ' . $sentence . ($note ? ' (' . $note . ')' : '');
                }
            }
            $fullText = implode("\n", $linesFull);
            $noExText = trim(implode("\n", $linesNoEx)) !== '' ? implode("\n", $linesNoEx) : $fullText;
            $docs[] = [
                'id' => 'sec_default',
                'title' => $lesson->title,
                'full_text' => $fullText,
                'no_example_text' => $noExText,
                'full_word_count' => $this->countWords($fullText),
                'no_example_word_count' => $this->countWords($noExText),
            ];
        }

        return $docs;
    }

    /**
     * Convert lesson HTML into clean line-preserved plain text, optionally removing examples.
     */
    public function htmlToPlainText(string $html, bool $excludeExamples = false): string
    {
        if (trim($html) === '') {
            return '';
        }

        $dom = new \DOMDocument();
        @$dom->loadHTML('<?xml encoding="utf-8" ?><div>' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        $xpath = new \DOMXPath($dom);

        if ($excludeExamples) {
            $exNodes = $xpath->query("//span[contains(@class, 'hl-green') or @data-category='green' or @data-category='example']");
            $toRemove = [];
            foreach ($exNodes as $node) {
                $parent = $node->parentNode;
                if ($parent && strtolower($parent->nodeName) === 'li') {
                    $toRemove[] = $parent;
                } else {
                    $toRemove[] = $node;
                }
            }

            $headings = $xpath->query('//h1|//h2|//h3|//h4|//h5|//h6|//p|//strong');
            foreach ($headings as $h) {
                $txt = mb_strtolower(trim($h->textContent), 'UTF-8');
                if (preg_match('/^(✏️\s*)?(ví dụ|example|examples)\b/u', $txt)) {
                    $block = (strtolower($h->nodeName) === 'strong' && $h->parentNode && strtolower($h->parentNode->nodeName) === 'p')
                        ? $h->parentNode
                        : $h;
                    $next = $block->nextSibling;
                    while ($next && $next->nodeType === XML_TEXT_NODE && trim($next->textContent) === '') {
                        $next = $next->nextSibling;
                    }
                    $toRemove[] = $block;
                    if ($next && in_array(strtolower($next->nodeName), ['ul', 'ol', 'div'], true)) {
                        $toRemove[] = $next;
                    }
                }
            }

            foreach ($toRemove as $node) {
                if ($node->parentNode) {
                    $node->parentNode->removeChild($node);
                }
            }
        }

        $cleanHtml = $dom->saveHTML();
        $cleanHtml = preg_replace('/<\?xml[^>]*\?>/i', '', $cleanHtml);
        $cleanHtml = preg_replace('/<br\s*\/?>/i', "\n", $cleanHtml);
        $cleanHtml = preg_replace('/<\/(p|div|li|h[1-6]|tr)>/i', "\n", $cleanHtml);
        $cleanHtml = preg_replace('/<(td|th)[^>]*>/i', ' ', $cleanHtml);
        $text = html_entity_decode(strip_tags($cleanHtml), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        $lines = preg_split('/\r\n|\r|\n/', $text);
        $cleanLines = [];
        foreach ($lines as $line) {
            $line = trim(preg_replace('/\s+/u', ' ', $line));
            if ($line !== '') {
                $cleanLines[] = $line;
            }
        }

        return implode("\n", $cleanLines);
    }

    /**
     * Compute line-preserving word-level diff (LCS) and F1 accuracy score.
     * Preserves original reference line breaks via newline tokens so UI renders clean lines instead of a flat wall of pills.
     */
    public function computeWordDiff(string $referenceText, string $studentText): array
    {
        $refLines = preg_split('/\r\n|\r|\n/', trim($referenceText));
        $refTokens = [];
        $lineBreakAfterRefIdx = [];

        $idx = 0;
        foreach ($refLines as $lineIdx => $line) {
            $words = preg_split('/\s+/u', trim($line), -1, PREG_SPLIT_NO_EMPTY);
            if (!is_array($words) || count($words) === 0) {
                continue;
            }
            $lineHadWord = false;
            foreach ($words as $w) {
                $norm = $this->normalizeWord($w);
                if ($norm === '') {
                    continue;
                }
                $refTokens[] = ['raw' => $w, 'norm' => $norm, 'line' => $lineIdx];
                $idx++;
                $lineHadWord = true;
            }
            if ($lineHadWord) {
                $lineBreakAfterRefIdx[$idx - 1] = true;
            }
        }

        $stuWords = preg_split('/\s+/u', trim($studentText), -1, PREG_SPLIT_NO_EMPTY);
        $stuTokens = [];
        if (is_array($stuWords)) {
            foreach ($stuWords as $w) {
                $norm = $this->normalizeWord($w);
                if ($norm === '') {
                    continue;
                }
                $stuTokens[] = ['raw' => $w, 'norm' => $norm];
            }
        }

        $n = count($refTokens);
        $m = count($stuTokens);

        if ($n === 0) {
            return [
                'accuracy' => $m === 0 ? 100 : 0,
                'matched_words' => 0,
                'reference_words' => 0,
                'student_words' => $m,
                'missing_words' => 0,
                'extra_words' => $m,
                'tokens' => [],
            ];
        }

        if ($m === 0) {
            $tokens = [];
            foreach ($refTokens as $rIdx => $t) {
                $tokens[] = ['type' => 'missing', 'text' => $t['raw']];
                if (!empty($lineBreakAfterRefIdx[$rIdx])) {
                    $tokens[] = ['type' => 'newline', 'text' => "\n"];
                }
            }
            return [
                'accuracy' => 0,
                'matched_words' => 0,
                'reference_words' => $n,
                'student_words' => 0,
                'missing_words' => $n,
                'extra_words' => 0,
                'tokens' => $this->mergeConsecutiveTokens($tokens),
            ];
        }

        $rawTokens = $this->lcsDiffTokens($refTokens, $stuTokens, $lineBreakAfterRefIdx);

        $matched = 0;
        $missing = 0;
        $extra = 0;
        foreach ($rawTokens as $tok) {
            if ($tok['type'] === 'match') {
                $matched++;
            } elseif ($tok['type'] === 'missing') {
                $missing++;
            } elseif ($tok['type'] === 'extra') {
                $extra++;
            }
        }

        $recall = $matched / $n;
        $precision = $matched / $m;
        $f1 = ($recall + $precision) > 0 ? (2 * $recall * $precision) / ($recall + $precision) : 0;

        return [
            'accuracy' => (int) round($f1 * 100),
            'matched_words' => $matched,
            'reference_words' => $n,
            'student_words' => $m,
            'missing_words' => $missing,
            'extra_words' => $extra,
            'tokens' => $this->mergeConsecutiveTokens($rawTokens),
        ];
    }

    /**
     * Merge consecutive tokens of the same type (match/missing/extra) into readable phrases.
     */
    private function mergeConsecutiveTokens(array $tokens): array
    {
        $merged = [];
        foreach ($tokens as $tok) {
            if ($tok['type'] === 'newline') {
                $merged[] = $tok;
                continue;
            }
            $lastIdx = count($merged) - 1;
            if ($lastIdx >= 0 && $merged[$lastIdx]['type'] === $tok['type']) {
                $merged[$lastIdx]['text'] .= ' ' . $tok['text'];
            } else {
                $merged[] = $tok;
            }
        }
        return $merged;
    }

    private function lcsDiffTokens(array $ref, array $stu, array $lineBreakAfterRefIdx = [], int $refOffset = 0): array
    {
        $n = count($ref);
        $m = count($stu);

        if ($n * $m > 120000) {
            $chunkSize = 200;
            $chunks = (int) ceil($n / $chunkSize);
            $stuChunkSize = max(1, (int) ceil($m / $chunks));
            $merged = [];
            for ($c = 0; $c < $chunks; $c++) {
                $rStart = $c * $chunkSize;
                $rSlice = array_slice($ref, $rStart, $chunkSize);
                $sSlice = array_slice($stu, $c * $stuChunkSize, $stuChunkSize);
                if (empty($rSlice) && empty($sSlice)) {
                    continue;
                }
                foreach ($this->lcsDiffTokens($rSlice, $sSlice, $lineBreakAfterRefIdx, $refOffset + $rStart) as $tok) {
                    $merged[] = $tok;
                }
            }
            return $merged;
        }

        $dp = array_fill(0, $n + 1, array_fill(0, $m + 1, 0));
        for ($i = $n - 1; $i >= 0; $i--) {
            for ($j = $m - 1; $j >= 0; $j--) {
                if ($ref[$i]['norm'] === $stu[$j]['norm']) {
                    $dp[$i][$j] = $dp[$i + 1][$j + 1] + 1;
                } else {
                    $dp[$i][$j] = max($dp[$i + 1][$j], $dp[$i][$j + 1]);
                }
            }
        }

        $tokens = [];
        $i = 0;
        $j = 0;
        while ($i < $n && $j < $m) {
            if ($ref[$i]['norm'] === $stu[$j]['norm']) {
                $tokens[] = ['type' => 'match', 'text' => $ref[$i]['raw']];
                if (!empty($lineBreakAfterRefIdx[$refOffset + $i])) {
                    $tokens[] = ['type' => 'newline', 'text' => "\n"];
                }
                $i++;
                $j++;
            } elseif ($dp[$i + 1][$j] >= $dp[$i][$j + 1]) {
                $tokens[] = ['type' => 'missing', 'text' => $ref[$i]['raw']];
                if (!empty($lineBreakAfterRefIdx[$refOffset + $i])) {
                    $tokens[] = ['type' => 'newline', 'text' => "\n"];
                }
                $i++;
            } else {
                $tokens[] = ['type' => 'extra', 'text' => $stu[$j]['raw']];
                $j++;
            }
        }
        while ($i < $n) {
            $tokens[] = ['type' => 'missing', 'text' => $ref[$i]['raw']];
            if (!empty($lineBreakAfterRefIdx[$refOffset + $i])) {
                $tokens[] = ['type' => 'newline', 'text' => "\n"];
            }
            $i++;
        }
        while ($j < $m) {
            $tokens[] = ['type' => 'extra', 'text' => $stu[$j]['raw']];
            $j++;
        }

        return $tokens;
    }

    public function countWords(string $text): int
    {
        $words = preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY);
        return is_array($words) ? count($words) : 0;
    }

    public function normalizeWord(string $w): string
    {
        $norm = mb_strtolower($w, 'UTF-8');
        return (string) preg_replace('/[^\p{L}\p{N}+?\/-]+/u', '', $norm);
    }

    public function isFuzzyMatch(string $str1, string $str2): bool
    {
        $normalize = function ($s) {
            $s = mb_strtolower($s, 'UTF-8');
            $s = preg_replace('/[.,?!;:+\-_\/*()\'"“”`~<>?@#$%^&|\\\]/', '', $s);
            $s = preg_replace('/\s+/', '', $s);
            return trim($s);
        };
        return $normalize($str1) === $normalize($str2);
    }

    public function parseQuestionsFromSections(array $sections): array
    {
        $questionsBySection = [];
        foreach ($sections as $sec) {
            $parsed = $this->parseQuestionsFromHtml((string) ($sec['html'] ?? ''));
            $questionsBySection[$sec['id']] = [
                'title' => $sec['title'],
                'formulas' => $parsed['formulas'],
                'usages' => $parsed['usages'],
                'examples' => $parsed['examples'],
            ];
        }
        return $questionsBySection;
    }

    public function parseQuestionsFromHtml(string $htmlContent): array
    {
        $formulas = [];
        $usages = [];
        $examples = [];

        if (empty($htmlContent)) {
            return compact('formulas', 'usages', 'examples');
        }

        $dom = new \DOMDocument();
        @$dom->loadHTML('<?xml encoding="utf-8" ?>' . $htmlContent, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        $xpath = new \DOMXPath($dom);

        $nodes = $xpath->query("//span[contains(@class, 'grammar-highlight')]");
        $formulaCount = 0;

        foreach ($nodes as $node) {
            $text = trim($node->textContent);
            $category = $node->getAttribute('data-category');
            $name = $node->getAttribute('data-name') ?: $text;

            if ($category === 'red' || $category === 'formula') {
                if ($formulaCount === 0) {
                    $formulas['affirmative'] = $text;
                } elseif ($formulaCount === 1) {
                    $formulas['negative'] = $text;
                } else {
                    $formulas['question'] = $text;
                }
                $formulaCount++;
            } elseif ($category === 'blue' || $category === 'usage') {
                $usages[] = $text;
            } elseif ($category === 'green' || $category === 'example') {
                $examples[] = [
                    'sentence' => $text,
                    'note' => $name,
                ];
            }
        }

        return compact('formulas', 'usages', 'examples');
    }

    public function buildSeedCustomItems(?array $sections, array $questionsBySection, $content = null, array $examples = []): array
    {
        $seed = [];
        if (is_array($sections) && !empty($questionsBySection)) {
            foreach ($sections as $sec) {
                $parsed = $questionsBySection[$sec['id']] ?? null;
                if (!$parsed) {
                    continue;
                }
                foreach (['affirmative' => 'Công thức khẳng định (+)', 'negative' => 'Công thức phủ định (-)', 'question' => 'Công thức nghi vấn (?)'] as $k => $label) {
                    if (!empty($parsed['formulas'][$k])) {
                        $seed[] = [
                            'type' => 'short_answer',
                            'prompt' => '[' . $sec['title'] . '] Viết ' . $label,
                            'expected_answer' => $parsed['formulas'][$k],
                            'hint' => '',
                            'weight' => 10,
                        ];
                    }
                }
                foreach (($parsed['usages'] ?? []) as $idx => $u) {
                    $seed[] = [
                        'type' => 'essay',
                        'prompt' => '[' . $sec['title'] . '] Trình bày cách dùng ' . ($idx + 1),
                        'expected_answer' => $u,
                        'hint' => '',
                        'weight' => 15,
                    ];
                }
                foreach (($parsed['examples'] ?? []) as $ex) {
                    $seed[] = [
                        'type' => 'translation',
                        'prompt' => 'Dịch sang tiếng Anh: ' . ($ex['note'] ?: 'Câu ví dụ'),
                        'expected_answer' => $ex['sentence'] ?? '',
                        'hint' => '',
                        'weight' => 10,
                    ];
                }
            }
        } else {
            if (!empty($content['formula'])) {
                foreach (['affirmative' => 'Công thức khẳng định (+)', 'negative' => 'Công thức phủ định (-)', 'question' => 'Công thức nghi vấn (?)'] as $k => $label) {
                    if (!empty($content['formula'][$k])) {
                        $seed[] = [
                            'type' => 'short_answer',
                            'prompt' => 'Viết ' . $label,
                            'expected_answer' => $content['formula'][$k],
                            'hint' => '',
                            'weight' => 10,
                        ];
                    }
                }
            }
            foreach (($content['usage'] ?? []) as $idx => $u) {
                $seed[] = [
                    'type' => 'essay',
                    'prompt' => 'Trình bày cách dùng ' . ($idx + 1),
                    'expected_answer' => $u,
                    'hint' => '',
                    'weight' => 15,
                ];
            }
            foreach (($examples ?? []) as $ex) {
                $seed[] = [
                    'type' => 'translation',
                    'prompt' => 'Dịch sang tiếng Anh: ' . ($ex['note'] ?: 'Câu ví dụ'),
                    'expected_answer' => $ex['sentence'] ?? '',
                    'hint' => '',
                    'weight' => 10,
                ];
            }
        }

        return array_slice($seed, 0, 12);
    }

    private function isJson($string): bool
    {
        if (!is_string($string)) {
            return false;
        }
        json_decode($string);
        return json_last_error() === JSON_ERROR_NONE;
    }
}
