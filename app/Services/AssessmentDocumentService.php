<?php

namespace App\Services;

use App\Models\Assessment;
use App\Models\AssessmentDetail;
use PhpOffice\PhpWord\Element\AbstractContainer;
use PhpOffice\PhpWord\Element\Table;
use PhpOffice\PhpWord\Element\Text;
use PhpOffice\PhpWord\Element\TextBreak;
use PhpOffice\PhpWord\Element\TextRun;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\Settings as PhpWordSettings;
use RuntimeException;
use Smalot\PdfParser\Parser as PdfParser;

class AssessmentDocumentService
{
    /**
     * Export an Assessment into a Word (.docx) file and return the temporary file path.
     */
    public function exportDocx(Assessment $assessment, bool $includeAnswers = false): string
    {
        $assessment->loadMissing(['category', 'details.category']);

        PhpWordSettings::setOutputEscapingEnabled(true);
        $phpWord = new PhpWord();
        $phpWord->setDefaultFontName('DejaVu Sans');
        $phpWord->setDefaultFontSize(11);

        $section = $phpWord->addSection([
            'marginTop' => 900,
            'marginBottom' => 900,
            'marginLeft' => 1000,
            'marginRight' => 1000,
        ]);

        // Title & Metadata
        $section->addText(
            $assessment->title,
            ['bold' => true, 'size' => 16, 'color' => '1E3A8A'],
            ['alignment' => 'center', 'spaceAfter' => 120]
        );

        $modeLabel = $includeAnswers ? 'BẢN CÓ ĐÁP ÁN & LỜI GIẢI' : 'BẢN ĐỀ THI (HỌC VIÊN)';
        $metaLine = sprintf(
            '%s  |  Tổng số câu: %d  |  Thời gian: %d phút  |  Tổng điểm: %s  |  Đạt ≥ %d%%',
            $modeLabel,
            $assessment->details->count(),
            (int) ($assessment->duration ?: 30),
            (float) ($assessment->total_points ?: $assessment->details->sum('point')),
            (int) ($assessment->passing_score ?: 50)
        );
        $section->addText(
            $metaLine,
            ['italic' => true, 'size' => 9.5, 'color' => '475569'],
            ['alignment' => 'center', 'spaceAfter' => 180]
        );

        if ($assessment->description) {
            $section->addText($assessment->description, ['size' => 10, 'color' => '334155'], ['spaceAfter' => 180]);
        }

        if (!$includeAnswers) {
            $section->addText(
                'Họ và tên: ........................................................   Ngày thi: ....../....../20......',
                ['size' => 10.5],
                ['spaceAfter' => 220]
            );
        }

        $currentSection = null;
        $printedPassages = [];
        $qNum = 1;

        foreach ($assessment->details as $detail) {
            $secTitle = trim((string) ($detail->section_title ?: 'Phần chung'));
            if ($secTitle !== $currentSection) {
                $currentSection = $secTitle;
                $section->addText(
                    $secTitle,
                    ['bold' => true, 'size' => 12.5, 'color' => '1D4ED8'],
                    ['spaceBefore' => 220, 'spaceAfter' => 100]
                );
            }

            // Print Reading passage once per passage_group
            if ($detail->question_type === AssessmentDetail::TYPE_READING_GROUP && !empty($detail->passage_group)) {
                if (!isset($printedPassages[$detail->passage_group]) && !empty($detail->passage_content)) {
                    $printedPassages[$detail->passage_group] = true;
                    $section->addText(
                        'Passage [' . $detail->passage_group . ']:',
                        ['bold' => true, 'size' => 10.5, 'color' => '0F766E'],
                        ['spaceBefore' => 100, 'spaceAfter' => 60]
                    );
                    $section->addText(
                        $detail->passage_content,
                        ['size' => 10.5, 'color' => '1E293B'],
                        ['spaceAfter' => 140]
                    );
                }
            }

            $qType = $detail->question_type ?: AssessmentDetail::TYPE_FILL_BLANK;
            $pointStr = rtrim(rtrim(number_format((float) ($detail->point ?: 1), 2, '.', ''), '0'), '.');

            // Question line
            $qRun = $section->addTextRun(['spaceBefore' => 120, 'spaceAfter' => 60]);
            $qRun->addText("Câu {$qNum} ", ['bold' => true, 'color' => '0F172A']);
            $qRun->addText("[{$qType}] [{$pointStr}đ]: ", ['size' => 9.5, 'color' => '64748B']);
            $qRun->addText((string) $detail->question, ['bold' => true, 'color' => '0F172A']);

            // Render options by type
            if (in_array($qType, [AssessmentDetail::TYPE_SINGLE_CHOICE, AssessmentDetail::TYPE_MULTIPLE_CHOICE, AssessmentDetail::TYPE_READING_GROUP], true)
                && is_array($detail->options) && !empty($detail->options)
            ) {
                foreach ($detail->options as $opt) {
                    $section->addText(
                        '    ' . ($opt['key'] ?? '') . '. ' . ($opt['text'] ?? ''),
                        ['size' => 10.5],
                        ['spaceAfter' => 30]
                    );
                }
            } elseif ($qType === AssessmentDetail::TYPE_TRUE_FALSE) {
                $tfOpts = is_array($detail->options) && !empty($detail->options) ? $detail->options : ['True', 'False'];
                $section->addText(
                    '    ' . implode('     ', array_map(fn ($o) => "[ ] {$o}", $tfOpts)),
                    ['size' => 10.5],
                    ['spaceAfter' => 40]
                );
            } elseif ($qType === AssessmentDetail::TYPE_MATCHING && is_array($detail->options)) {
                $left = $detail->options['left'] ?? [];
                $right = $detail->options['right'] ?? [];
                $leftStr = implode('; ', array_map(fn ($i) => ($i['key'] ?? '') . ':' . ($i['text'] ?? ''), $left));
                $rightStr = implode('; ', array_map(fn ($i) => ($i['key'] ?? '') . ':' . ($i['text'] ?? ''), $right));
                $section->addText('    Left: ' . $leftStr, ['size' => 10], ['spaceAfter' => 30]);
                $section->addText('    Right: ' . $rightStr, ['size' => 10], ['spaceAfter' => 50]);
            } elseif ($qType === AssessmentDetail::TYPE_ESSAY && !$includeAnswers) {
                $section->addText('    ................................................................................................................', ['color' => '94A3B8'], ['spaceAfter' => 40]);
                $section->addText('    ................................................................................................................', ['color' => '94A3B8'], ['spaceAfter' => 40]);
                $section->addText('    ................................................................................................................', ['color' => '94A3B8'], ['spaceAfter' => 60]);
            } elseif ($qType === AssessmentDetail::TYPE_FILL_BLANK && !$includeAnswers) {
                $section->addText('    Trả lời: ............................................................', ['color' => '64748B'], ['spaceAfter' => 40]);
            }

            if ($includeAnswers) {
                if (!empty($detail->answer)) {
                    $section->addText(
                        '    Đáp án: ' . $detail->answer,
                        ['bold' => true, 'size' => 10, 'color' => '15803D'],
                        ['spaceAfter' => 25]
                    );
                }
                if (!empty($detail->explanation)) {
                    $section->addText(
                        '    Giải thích: ' . $detail->explanation,
                        ['italic' => true, 'size' => 9.5, 'color' => '475569'],
                        ['spaceAfter' => 60]
                    );
                }
            }

            $qNum++;
        }

        $tmpFile = tempnam(sys_get_temp_dir(), 'exam_docx_') . '.docx';
        $writer = IOFactory::createWriter($phpWord, 'Word2007');
        $writer->save($tmpFile);

        return $tmpFile;
    }

    /**
     * Generate a sample Word (.docx) template that can be edited and imported directly back.
     */
    public function buildSampleDocx(): string
    {
        PhpWordSettings::setOutputEscapingEnabled(true);
        $phpWord = new PhpWord();
        $phpWord->setDefaultFontName('DejaVu Sans');
        $phpWord->setDefaultFontSize(11);

        $section = $phpWord->addSection();
        $section->addText('MẪU IMPORT ĐỀ THI TỪ WORD (.DOCX) / PDF', ['bold' => true, 'size' => 15, 'color' => '1E3A8A'], ['spaceAfter' => 120]);
        $section->addText('Hướng dẫn: Giữ cấu trúc Part / Câu N / A. B. C. D. / Đáp án: / Giải thích: để hệ thống tự bóc tách chính xác.', ['italic' => true, 'size' => 9.5, 'color' => '64748B'], ['spaceAfter' => 200]);

        $lines = [
            ['Part 1: Từ vựng & Ngữ pháp', ['bold' => true, 'size' => 12, 'color' => '1D4ED8']],
            ['Câu 1 [single_choice] [1đ]: Choose the closest synonym of the word "abundant":', ['bold' => true]],
            ['A. Scarce', []],
            ['B. Plentiful', []],
            ['C. Tiny', []],
            ['D. Fragile', []],
            ['Đáp án: B', ['color' => '15803D']],
            ['Giải thích: "Abundant" (dồi dào) đồng nghĩa với "Plentiful".', ['italic' => true, 'color' => '475569']],
            ['', []],
            ['Câu 2 [multiple_choice] [2đ]: Select ALL sentences that are grammatically CORRECT:', ['bold' => true]],
            ['A. She has lived in Hanoi since 2020.', []],
            ['B. He don\'t like drinking coffee.', []],
            ['C. If it rains tomorrow, we will stay at home.', []],
            ['D. They was playing football yesterday.', []],
            ['Đáp án: A,C', ['color' => '15803D']],
            ['Giải thích: Câu A dùng Hiện tại hoàn thành đúng; câu C dùng Điều kiện loại 1 đúng.', ['italic' => true, 'color' => '475569']],
            ['', []],
            ['Câu 3 [true_false] [1đ]: Statement: The verb "enjoy" is followed by V-ing rather than to-V.', ['bold' => true]],
            ['Đáp án: True', ['color' => '15803D']],
            ['Giải thích: "Enjoy" luôn đi kèm danh động từ V-ing.', ['italic' => true, 'color' => '475569']],
            ['', []],
            ['Câu 4 [fill_blank] [1đ]: By the time we arrived at the station, the train ___ (leave).', ['bold' => true]],
            ['Đáp án: had left|left', ['color' => '15803D']],
            ['Giải thích: Dùng Quá khứ hoàn thành "had left".', ['italic' => true, 'color' => '475569']],
            ['', []],
            ['Part 2: Nối cặp (Matching)', ['bold' => true, 'size' => 12, 'color' => '1D4ED8']],
            ['Câu 5 [matching] [3đ]: Match each English word with its Vietnamese meaning:', ['bold' => true]],
            ['Left: 1:Negotiate; 2:Deadline; 3:Colleague', []],
            ['Right: A:Đồng nghiệp; B:Đàm phán; C:Hạn chót', []],
            ['Đáp án: 1-B, 2-C, 3-A', ['color' => '15803D']],
            ['Giải thích: Negotiate = Đàm phán, Deadline = Hạn chót, Colleague = Đồng nghiệp.', ['italic' => true, 'color' => '475569']],
            ['', []],
            ['Part 3: Đọc hiểu (Reading Comprehension)', ['bold' => true, 'size' => 12, 'color' => '1D4ED8']],
            ['Passage [PASSAGE_1]:', ['bold' => true, 'color' => '0F766E']],
            ['Artificial Intelligence (AI) is transforming modern education by enabling personalized learning paths. Teachers save time on grading routine assignments, while human mentorship remains irreplaceable for developing critical thinking.', []],
            ['Câu 6 [reading_group] [1đ]: According to the passage, how does AI help teachers?', ['bold' => true]],
            ['A. It replaces teachers completely.', []],
            ['B. It saves time on grading routine assignments.', []],
            ['C. It eliminates homework.', []],
            ['D. It teaches empathy.', []],
            ['Đáp án: B', ['color' => '15803D']],
            ['Giải thích: Đoạn văn nêu rõ "Teachers save time on grading routine assignments."', ['italic' => true, 'color' => '475569']],
            ['', []],
            ['Part 4: Tự luận (Writing)', ['bold' => true, 'size' => 12, 'color' => '1D4ED8']],
            ['Câu 7 [essay] [2đ]: Write 2-3 sentences describing how you practice English every day.', ['bold' => true]],
            ['Đáp án: Gợi ý: Nêu ít nhất 2 kỹ năng (từ vựng, nghe/đọc), dùng đúng thì Hiện tại đơn và không lỗi chính tả.', ['color' => '15803D']],
        ];

        foreach ($lines as [$text, $style]) {
            if ($text === '') {
                $section->addTextBreak(1);
            } else {
                $section->addText($text, $style, ['spaceAfter' => 45]);
            }
        }

        $tmpFile = tempnam(sys_get_temp_dir(), 'sample_exam_docx_') . '.docx';
        IOFactory::createWriter($phpWord, 'Word2007')->save($tmpFile);
        return $tmpFile;
    }

    /**
     * Parse an uploaded .docx or .pdf exam document into the same structure as AssessmentExcelService.
     *
     * @return array{
     *     questions: array<int, array<string, mixed>>,
     *     errors: array<int, string>,
     *     warnings: array<int, string>,
     *     summary: array<string, mixed>
     * }
     */
    public function parseDocumentFile(string $filePath, string $extension): array
    {
        $ext = strtolower($extension);
        if ($ext === 'docx') {
            $rawText = $this->extractTextFromDocx($filePath);
        } elseif ($ext === 'pdf') {
            $rawText = $this->extractTextFromPdf($filePath);
        } else {
            throw new RuntimeException('Định dạng tài liệu không hỗ trợ. Vui lòng dùng .docx hoặc .pdf.');
        }

        return $this->parseRawExamText($rawText);
    }

    private function extractTextFromDocx(string $filePath): string
    {
        $phpWord = IOFactory::load($filePath, 'Word2007');
        $lines = [];

        foreach ($phpWord->getSections() as $sec) {
            foreach ($sec->getElements() as $el) {
                $this->collectPhpWordElementText($el, $lines);
            }
        }

        return implode("\n", $lines);
    }

    private function collectPhpWordElementText(object $element, array &$lines): void
    {
        if ($element instanceof Text) {
            $t = trim((string) $element->getText());
            if ($t !== '') {
                $lines[] = $t;
            }
        } elseif ($element instanceof TextRun) {
            $buf = '';
            foreach ($element->getElements() as $child) {
                if ($child instanceof Text) {
                    $buf .= (string) $child->getText();
                } elseif ($child instanceof TextBreak) {
                    $buf .= "\n";
                }
            }
            foreach (preg_split('/\r\n|\r|\n/', $buf) ?: [] as $part) {
                $part = trim($part);
                if ($part !== '') {
                    $lines[] = $part;
                }
            }
        } elseif ($element instanceof Table) {
            foreach ($element->getRows() as $row) {
                $cellTexts = [];
                foreach ($row->getCells() as $cell) {
                    $sub = [];
                    foreach ($cell->getElements() as $child) {
                        $this->collectPhpWordElementText($child, $sub);
                    }
                    $cellTexts[] = trim(implode(' ', $sub));
                }
                $joined = trim(implode(' | ', array_filter($cellTexts)));
                if ($joined !== '') {
                    $lines[] = $joined;
                }
            }
        } elseif ($element instanceof AbstractContainer) {
            foreach ($element->getElements() as $child) {
                $this->collectPhpWordElementText($child, $lines);
            }
        }
    }

    private function extractTextFromPdf(string $filePath): string
    {
        $parser = new PdfParser();
        $pdf = $parser->parseFile($filePath);
        $text = trim((string) $pdf->getText());

        if ($text === '') {
            throw new RuntimeException('Không trích xuất được chữ từ file PDF (có thể đây là PDF dạng ảnh scan chưa OCR).');
        }

        return $text;
    }

    /**
     * Parse structured plain text extracted from Word/PDF into normalized exam questions.
     */
    private function parseRawExamText(string $rawText): array
    {
        $rawLines = preg_split('/\r\n|\r|\n/', $rawText) ?: [];
        $lines = array_values(array_filter(array_map('trim', $rawLines), fn ($l) => $l !== ''));

        $questions = [];
        $errors = [];
        $warnings = [];

        $currentSection = 'Phần chung';
        $currentPassageGroup = null;
        $currentPassageContent = null;
        $inPassageCapture = false;
        $current = null;

        $flushQuestion = function () use (&$current, &$questions, &$errors, &$warnings) {
            if ($current === null) {
                return;
            }

            $q = $this->finalizeParsedQuestion($current, count($questions) + 1, $errors, $warnings);
            if ($q !== null) {
                $questions[] = $q;
            }
            $current = null;
        };

        foreach ($lines as $line) {
            // 1. Detect Section / Part header
            if (preg_match('/^(?:Part|Phần|Section)\s+\d+\s*[:\-\.].+$/iu', $line)) {
                $flushQuestion();
                $currentSection = $line;
                $currentPassageGroup = null;
                $currentPassageContent = null;
                $inPassageCapture = false;
                continue;
            }

            // 2. Detect Passage header: "Passage [PASSAGE_1]:" or "Đoạn văn [P1]:"
            if (preg_match('/^(?:Passage|Đoạn văn)\s*(?:\[([^\]]+)\]|([A-Za-z0-9_\-]+))?\s*:\s*(.*)$/iu', $line, $pm)) {
                $flushQuestion();
                $code = trim($pm[1] ?: ($pm[2] ?: ('PASSAGE_' . (count($questions) + 1))));
                $currentPassageGroup = $code;
                $currentPassageContent = trim($pm[3] ?? '');
                $inPassageCapture = true;
                continue;
            }

            // 3. Detect Question start: "Câu 1 ...:", "Question 1 ...:", "Q1:", "1. ..."
            if (preg_match('/^(?:Câu|Question|Q)\s*(\d+)\s*((?:\[[^\]]+\]\s*)*)[:\.\-]\s*(.+)$/iu', $line, $qm)
                || preg_match('/^(\d+)\.\s+(.+)$/u', $line, $qmNum)
            ) {
                $flushQuestion();
                $inPassageCapture = false;

                if (!empty($qm)) {
                    $num = (int) $qm[1];
                    $tagsRaw = (string) $qm[2];
                    $qBody = trim($qm[3]);
                } else {
                    $num = (int) $qmNum[1];
                    $tagsRaw = '';
                    $qBody = trim($qmNum[2]);
                }

                // Extract optional inline tags: [single_choice], [2đ], [2 points]
                $explicitType = null;
                $point = 1.0;
                if (preg_match_all('/\[([^\]]+)\]/u', $tagsRaw, $tagMatches)) {
                    foreach ($tagMatches[1] as $tag) {
                        $tClean = mb_strtolower(trim($tag), 'UTF-8');
                        if (in_array($tClean, AssessmentExcelService::VALID_TYPES, true)) {
                            $explicitType = $tClean;
                        } elseif (preg_match('/^([\d\.]+)\s*(?:đ|d|pt|pts|point|points|điểm)?$/iu', $tClean, $ptm)) {
                            $point = max(0.25, (float) $ptm[1]);
                        }
                    }
                }

                $current = [
                    'row_number' => $num,
                    'section_title' => $currentSection,
                    'category' => $this->guessCategoryFromSection($currentSection),
                    'question_type' => $explicitType,
                    'passage_group' => $currentPassageGroup,
                    'passage_content' => $currentPassageContent,
                    'question' => $qBody,
                    'options' => [],
                    'left_raw' => '',
                    'right_raw' => '',
                    'answer' => '',
                    'point' => $point,
                    'explanation' => '',
                ];
                continue;
            }

            // If currently capturing passage content (before first question of that passage)
            if ($inPassageCapture && $current === null) {
                $currentPassageContent = trim(($currentPassageContent ? $currentPassageContent . "\n" : '') . $line);
                continue;
            }

            // Lines belonging to the active question
            if ($current !== null) {
                // Option lines: A. ..., B. ..., C. ..., D. ... (supports multiple options on same line)
                if (preg_match('/^([A-D])[\.\)]\s+(.+)$/u', $line, $om)) {
                    // Check if multiple options exist on the same line (e.g., "A. Foo   B. Bar")
                    if (preg_match_all('/(?:^|\s)([A-D])[\.\)]\s+(.+?)(?=(?:\s+[A-D][\.\)]\s+)|$)/u', $line, $multiOpts, PREG_SET_ORDER)) {
                        foreach ($multiOpts as $mo) {
                            $current['options'][] = ['key' => strtoupper($mo[1]), 'text' => trim($mo[2])];
                        }
                    } else {
                        $current['options'][] = ['key' => strtoupper($om[1]), 'text' => trim($om[2])];
                    }
                    continue;
                }

                // Matching Left / Right
                if (preg_match('/^(?:Left|Cột trái)\s*:\s*(.+)$/iu', $line, $lm)) {
                    $current['left_raw'] = trim($lm[1]);
                    continue;
                }
                if (preg_match('/^(?:Right|Cột phải)\s*:\s*(.+)$/iu', $line, $rm)) {
                    $current['right_raw'] = trim($rm[1]);
                    continue;
                }

                // Answer line
                if (preg_match('/^(?:Đáp án|Answer|Ans|Key)\s*:\s*(.+)$/iu', $line, $am)) {
                    $current['answer'] = trim($am[1]);
                    continue;
                }

                // Explanation line
                if (preg_match('/^(?:Giải thích|Lời giải|Explanation)\s*:\s*(.+)$/iu', $line, $em)) {
                    $current['explanation'] = trim($em[1]);
                    continue;
                }

                // Point line
                if (preg_match('/^(?:Điểm|Point|Points)\s*:\s*([\d\.]+)/iu', $line, $pm2)) {
                    $current['point'] = max(0.25, (float) $pm2[1]);
                    continue;
                }

                // Category line
                if (preg_match('/^(?:Danh mục|Category|Skill)\s*:\s*(.+)$/iu', $line, $cm)) {
                    $current['category'] = trim($cm[1]);
                    continue;
                }

                // Ignore checkbox preview line like "[ ] True   [ ] False"
                if (preg_match('/^\[\s*\]\s*(?:True|False|Not Given)/iu', $line)) {
                    continue;
                }

                // Otherwise append to explanation if already past answer, else append to question text
                if ($current['explanation'] !== '') {
                    $current['explanation'] .= ' ' . $line;
                } elseif ($current['answer'] === '' && empty($current['options'])) {
                    $current['question'] .= "\n" . $line;
                }
            }
        }

        $flushQuestion();

        if (empty($questions) && empty($errors)) {
            $errors[] = 'Không nhận diện được câu hỏi nào trong file. Vui lòng định dạng mỗi câu bắt đầu bằng "Câu 1:", "Question 1:" hoặc "1." (có thể tải file Word mẫu để tham khảo).';
        }

        $byType = [];
        $byCategory = [];
        $totalPoints = 0;
        foreach ($questions as $q) {
            $t = $q['question_type'];
            $byType[$t] = ($byType[$t] ?? 0) + 1;
            $c = $q['category'];
            $byCategory[$c] = ($byCategory[$c] ?? 0) + 1;
            $totalPoints += $q['point'];
        }

        return [
            'questions' => $questions,
            'errors' => $errors,
            'warnings' => $warnings,
            'summary' => [
                'total_questions' => count($questions),
                'total_points' => round($totalPoints, 2),
                'by_type' => $byType,
                'by_category' => $byCategory,
            ],
        ];
    }

    private function finalizeParsedQuestion(array $cur, int $sortOrder, array &$errors, array &$warnings): ?array
    {
        $type = $cur['question_type'];
        $options = $cur['options'];
        $answer = trim((string) $cur['answer']);

        // Auto-detect question_type when omitted
        if ($type === null) {
            if ($cur['left_raw'] !== '' && $cur['right_raw'] !== '') {
                $type = AssessmentDetail::TYPE_MATCHING;
            } elseif (!empty($cur['passage_group'])) {
                $type = AssessmentDetail::TYPE_READING_GROUP;
            } elseif (count($options) >= 2) {
                $type = str_contains($answer, ',') ? AssessmentDetail::TYPE_MULTIPLE_CHOICE : AssessmentDetail::TYPE_SINGLE_CHOICE;
            } elseif (in_array(mb_strtolower($answer, 'UTF-8'), ['true', 'false', 'not given', 'đúng', 'sai'], true)) {
                $type = AssessmentDetail::TYPE_TRUE_FALSE;
            } elseif ($answer === '' || mb_strlen($answer, 'UTF-8') > 60 || stripos($answer, 'gợi ý') !== false || stripos($answer, 'rubric') !== false) {
                $type = AssessmentDetail::TYPE_ESSAY;
            } else {
                $type = AssessmentDetail::TYPE_FILL_BLANK;
            }
        }

        $finalOptions = null;
        if (in_array($type, [AssessmentDetail::TYPE_SINGLE_CHOICE, AssessmentDetail::TYPE_MULTIPLE_CHOICE], true)) {
            $finalOptions = $options;
            if (count($finalOptions) < 2) {
                $errors[] = "Câu {$cur['row_number']}: Câu trắc nghiệm cần tối thiểu 2 lựa chọn (A., B.).";
                return null;
            }
        } elseif ($type === AssessmentDetail::TYPE_TRUE_FALSE) {
            $finalOptions = ['True', 'False'];
            if (stripos($answer, 'not given') !== false) {
                $finalOptions[] = 'Not Given';
            }
        } elseif ($type === AssessmentDetail::TYPE_MATCHING) {
            $left = $this->parsePairs($cur['left_raw']);
            $right = $this->parsePairs($cur['right_raw']);
            if (empty($left) || empty($right)) {
                $errors[] = "Câu {$cur['row_number']}: Câu Matching thiếu dòng 'Left:' hoặc 'Right:'.";
                return null;
            }
            $finalOptions = ['left' => $left, 'right' => $right];
        } elseif ($type === AssessmentDetail::TYPE_READING_GROUP) {
            $finalOptions = count($options) >= 2 ? $options : null;
        }

        if ($type !== AssessmentDetail::TYPE_ESSAY && $answer === '') {
            $warnings[] = "Câu {$cur['row_number']}: Chưa có dòng 'Đáp án:' — hệ thống tạm để trống (bạn có thể bổ sung trước khi lưu).";
        }

        return [
            'row_number' => $cur['row_number'],
            'section_title' => $cur['section_title'],
            'category' => $cur['category'] ?: 'Tổng hợp',
            'question_type' => $type,
            'passage_group' => $type === AssessmentDetail::TYPE_READING_GROUP ? $cur['passage_group'] : null,
            'passage_content' => $type === AssessmentDetail::TYPE_READING_GROUP ? $cur['passage_content'] : null,
            'question' => trim($cur['question']),
            'options' => $finalOptions,
            'answer' => $answer,
            'point' => (float) ($cur['point'] ?: 1),
            'explanation' => trim((string) $cur['explanation']) ?: null,
            'sort_order' => $sortOrder,
        ];
    }

    private function parsePairs(string $raw): array
    {
        $parts = preg_split('/[;\n]+/', $raw) ?: [];
        $items = [];
        $idx = 1;
        foreach ($parts as $p) {
            $p = trim($p);
            if ($p === '') {
                continue;
            }
            if (str_contains($p, ':')) {
                [$k, $v] = explode(':', $p, 2);
                $items[] = ['key' => trim($k), 'text' => trim($v)];
            } else {
                $items[] = ['key' => (string) $idx, 'text' => $p];
            }
            $idx++;
        }
        return $items;
    }

    private function guessCategoryFromSection(string $sectionTitle): string
    {
        $lower = mb_strtolower($sectionTitle, 'UTF-8');
        if (str_contains($lower, 'từ vựng') || str_contains($lower, 'vocab')) {
            return 'Từ vựng';
        }
        if (str_contains($lower, 'ngữ pháp') || str_contains($lower, 'grammar')) {
            return 'Ngữ pháp';
        }
        if (str_contains($lower, 'đọc') || str_contains($lower, 'reading')) {
            return 'Đọc hiểu';
        }
        if (str_contains($lower, 'nghe') || str_contains($lower, 'listening')) {
            return 'Nghe hiểu';
        }
        if (str_contains($lower, 'viết') || str_contains($lower, 'tự luận') || str_contains($lower, 'writing')) {
            return 'Viết / Tự luận';
        }
        return 'Tổng hợp';
    }
}
