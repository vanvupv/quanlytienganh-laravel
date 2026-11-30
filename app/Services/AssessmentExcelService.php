<?php

namespace App\Services;

use App\Models\AssessmentDetail;

class AssessmentExcelService
{
    public const TEMPLATE_HEADERS = [
        'section_title',
        'category',
        'question_type',
        'passage_group',
        'passage_content',
        'question',
        'option_a',
        'option_b',
        'option_c',
        'option_d',
        'correct_answer',
        'point',
        'explanation',
    ];

    public const VALID_TYPES = [
        AssessmentDetail::TYPE_SINGLE_CHOICE,
        AssessmentDetail::TYPE_MULTIPLE_CHOICE,
        AssessmentDetail::TYPE_TRUE_FALSE,
        AssessmentDetail::TYPE_FILL_BLANK,
        AssessmentDetail::TYPE_MATCHING,
        AssessmentDetail::TYPE_READING_GROUP,
        AssessmentDetail::TYPE_ESSAY,
    ];

    public function __construct(private readonly VocabularyExcelService $excelService)
    {
    }

    /**
     * Build a sample .xlsx template showcasing all 7 question types.
     */
    public function buildTemplateXlsx(): string
    {
        $readingPassage = "Artificial Intelligence (AI) is transforming modern education by enabling personalized learning paths. "
            . "Students can receive instant feedback on their exercises, while teachers save time on grading routine assignments. "
            . "However, experts emphasize that human mentorship remains irreplaceable for developing critical thinking and empathy.";

        $sampleRows = [
            [
                'Part 1: Từ vựng & Ngữ pháp',
                'Từ vựng',
                'single_choice',
                '',
                '',
                'Choose the closest synonym of the word "abundant":',
                'Scarce',
                'Plentiful',
                'Tiny',
                'Fragile',
                'B',
                '1',
                '"Abundant" có nghĩa là dồi dào, phong phú — đồng nghĩa với "Plentiful".',
            ],
            [
                'Part 1: Từ vựng & Ngữ pháp',
                'Ngữ pháp',
                'multiple_choice',
                '',
                '',
                'Which of the following sentences are grammatically CORRECT? (Select all that apply)',
                'She has lived in Hanoi since 2020.',
                'He don\'t like drinking coffee.',
                'If it rains tomorrow, we will stay at home.',
                'They was playing football yesterday.',
                'A,C',
                '2',
                'Câu A dùng hiện tại hoàn thành đúng với "since"; câu C dùng câu điều kiện loại 1 đúng cấu trúc.',
            ],
            [
                'Part 1: Từ vựng & Ngữ pháp',
                'Ngữ pháp',
                'true_false',
                '',
                '',
                'Statement: The verb "enjoy" is followed by a gerund (V-ing) rather than a to-infinitive.',
                'True',
                'False',
                '',
                '',
                'True',
                '1',
                'Động từ "enjoy" luôn đi kèm V-ing (VD: enjoy reading).',
            ],
            [
                'Part 1: Từ vựng & Ngữ pháp',
                'Ngữ pháp',
                'fill_blank',
                '',
                '',
                'By the time we arrived at the station, the train ___ (leave).',
                '',
                '',
                '',
                '',
                'had left|left',
                '1',
                'Hành động xảy ra trước một mốc thời điểm trong quá khứ dùng thì Quá khứ hoàn thành: "had left".',
            ],
            [
                'Part 2: Nối cặp từ vựng (Matching)',
                'Từ vựng',
                'matching',
                '',
                '',
                'Match each English word on the left with its correct Vietnamese meaning on the right:',
                '1:Negotiate; 2:Deadline; 3:Colleague',
                'A:Đồng nghiệp; B:Đàm phán; C:Hạn chót',
                '',
                '',
                '1-B, 2-C, 3-A',
                '3',
                'Negotiate = Đàm phán (1-B), Deadline = Hạn chót (2-C), Colleague = Đồng nghiệp (3-A).',
            ],
            [
                'Part 3: Đọc hiểu (Reading Comprehension)',
                'Đọc hiểu',
                'reading_group',
                'PASSAGE_1',
                $readingPassage,
                'According to the passage, how does AI help teachers?',
                'It replaces teachers completely.',
                'It saves time on grading routine assignments.',
                'It teaches empathy better than humans.',
                'It eliminates the need for exercises.',
                'B',
                '1',
                'Đoạn văn nêu rõ: "teachers save time on grading routine assignments."',
            ],
            [
                'Part 3: Đọc hiểu (Reading Comprehension)',
                'Đọc hiểu',
                'reading_group',
                'PASSAGE_1',
                '',
                'Fill in ONE word from the passage: Human mentorship remains ___ for developing critical thinking.',
                '',
                '',
                '',
                '',
                'irreplaceable',
                '1',
                'Câu cuối đoạn văn: "human mentorship remains irreplaceable for developing critical thinking and empathy."',
            ],
            [
                'Part 4: Viết / Tự luận',
                'Viết / Tự luận',
                'essay',
                '',
                '',
                'Write 2-3 sentences describing how you practice English every day.',
                '',
                '',
                '',
                '',
                'Gợi ý: Nêu ít nhất 2 kỹ năng (VD: học 20 từ vựng mỗi sáng, nghe podcast 15 phút), dùng đúng thì Hiện tại đơn, rõ ràng và không lỗi chính tả.',
                '2',
                'Câu tự luận sẽ hiển thị đáp án gợi ý để bạn tự đối chiếu và chấm điểm sau khi nộp bài.',
            ],
        ];

        return $this->excelService->buildXlsx(self::TEMPLATE_HEADERS, $sampleRows, 'MauDeThi');
    }

    /**
     * Parse an uploaded .xlsx or .csv exam file and validate every question row.
     *
     * @return array{
     *     questions: array<int, array<string, mixed>>,
     *     errors: array<int, string>,
     *     warnings: array<int, string>,
     *     summary: array<string, mixed>
     * }
     */
    public function parseExamFile(string $filePath, string $extension): array
    {
        $rawRows = $this->excelService->parseFile($filePath, $extension);

        $errors = [];
        $warnings = [];
        $questions = [];

        if (count($rawRows) < 2) {
            return [
                'questions' => [],
                'errors' => ['File Excel trống hoặc chưa có dòng câu hỏi nào (cần tối thiểu 1 dòng tiêu đề và 1 dòng câu hỏi).'],
                'warnings' => [],
                'summary' => ['total_questions' => 0, 'total_points' => 0, 'by_type' => [], 'by_category' => []],
            ];
        }

        // Map header names flexibly
        $headerRow = array_map(fn ($h) => $this->normalizeHeader((string) $h), $rawRows[0]);
        $colMap = $this->buildColumnMap($headerRow);

        if ($colMap['question'] === null) {
            $errors[] = 'Không tìm thấy cột "question" (Nội dung câu hỏi) ở dòng tiêu đề.';
            return [
                'questions' => [],
                'errors' => $errors,
                'warnings' => [],
                'summary' => ['total_questions' => 0, 'total_points' => 0, 'by_type' => [], 'by_category' => []],
            ];
        }

        $passageRegistry = [];
        $currentSection = 'Phần chung';

        for ($i = 1; $i < count($rawRows); $i++) {
            $row = $rawRows[$i];
            $rowNum = $i + 1;

            // Skip completely empty rows
            $nonEmpty = array_filter($row, fn ($v) => trim((string) $v) !== '');
            if (empty($nonEmpty)) {
                continue;
            }

            $sectionTitle = $this->getCell($row, $colMap['section_title']);
            if ($sectionTitle !== '') {
                $currentSection = $sectionTitle;
            }

            $category = $this->getCell($row, $colMap['category']) ?: 'Tổng hợp';
            $rawType = strtolower(trim($this->getCell($row, $colMap['question_type'])));
            $questionType = $this->normalizeQuestionType($rawType);
            $passageGroup = $this->getCell($row, $colMap['passage_group']);
            $passageContent = $this->getCell($row, $colMap['passage_content']);
            $questionText = $this->getCell($row, $colMap['question']);
            $optA = $this->getCell($row, $colMap['option_a']);
            $optB = $this->getCell($row, $colMap['option_b']);
            $optC = $this->getCell($row, $colMap['option_c']);
            $optD = $this->getCell($row, $colMap['option_d']);
            $correctAnswer = $this->getCell($row, $colMap['correct_answer']);
            $pointRaw = $this->getCell($row, $colMap['point']);
            $explanation = $this->getCell($row, $colMap['explanation']);

            if ($questionText === '') {
                $errors[] = "Dòng {$rowNum}: Thiếu nội dung câu hỏi (cột question).";
                continue;
            }

            if (!in_array($questionType, self::VALID_TYPES, true)) {
                $errors[] = "Dòng {$rowNum}: Loại câu hỏi '{$rawType}' không hợp lệ. Các giá trị hỗ trợ: " . implode(', ', self::VALID_TYPES) . '.';
                continue;
            }

            $point = is_numeric($pointRaw) && (float) $pointRaw > 0 ? (float) $pointRaw : 1.0;

            // Build options by type
            $options = null;
            if (in_array($questionType, [AssessmentDetail::TYPE_SINGLE_CHOICE, AssessmentDetail::TYPE_MULTIPLE_CHOICE], true)) {
                $options = $this->buildChoiceOptions($optA, $optB, $optC, $optD);
                if (count($options) < 2) {
                    $errors[] = "Dòng {$rowNum}: Câu hỏi trắc nghiệm phải có ít nhất 2 lựa chọn (option_a, option_b).";
                    continue;
                }
                if ($correctAnswer === '') {
                    $errors[] = "Dòng {$rowNum}: Thiếu đáp án đúng (correct_answer).";
                    continue;
                }
            } elseif ($questionType === AssessmentDetail::TYPE_TRUE_FALSE) {
                $tfOptions = [];
                if ($optA !== '') {
                    $tfOptions[] = $optA;
                }
                if ($optB !== '') {
                    $tfOptions[] = $optB;
                }
                if ($optC !== '') {
                    $tfOptions[] = $optC;
                }
                if (empty($tfOptions)) {
                    $tfOptions = ['True', 'False'];
                    if (stripos($correctAnswer, 'not given') !== false || strtolower($correctAnswer) === 'ng') {
                        $tfOptions[] = 'Not Given';
                    }
                }
                $options = $tfOptions;
                if ($correctAnswer === '') {
                    $errors[] = "Dòng {$rowNum}: Câu Đúng/Sai thiếu đáp án đúng (correct_answer).";
                    continue;
                }
            } elseif ($questionType === AssessmentDetail::TYPE_MATCHING) {
                $left = $this->parseMatchingPairs($optA);
                $right = $this->parseMatchingPairs($optB);
                if (empty($left) || empty($right)) {
                    $errors[] = "Dòng {$rowNum}: Câu Matching cần nhập cột trái ở option_a (VD: 1:Apple; 2:Book) và cột phải ở option_b (VD: A:Quả táo; B:Quyển sách).";
                    continue;
                }
                if ($correctAnswer === '') {
                    $errors[] = "Dòng {$rowNum}: Câu Matching thiếu đáp án đúng dạng '1-A, 2-B'.";
                    continue;
                }
                $options = ['left' => $left, 'right' => $right];
            } elseif ($questionType === AssessmentDetail::TYPE_READING_GROUP) {
                if ($passageGroup === '') {
                    $passageGroup = 'PASSAGE_' . $rowNum;
                    $warnings[] = "Dòng {$rowNum}: Thiếu mã passage_group, hệ thống tự gán '{$passageGroup}'.";
                }
                if ($passageContent !== '') {
                    $passageRegistry[$passageGroup] = $passageContent;
                } elseif (isset($passageRegistry[$passageGroup])) {
                    $passageContent = $passageRegistry[$passageGroup];
                } else {
                    $warnings[] = "Dòng {$rowNum}: Nhóm '{$passageGroup}' chưa có nội dung đoạn văn (passage_content).";
                }

                $choiceOpts = $this->buildChoiceOptions($optA, $optB, $optC, $optD);
                if (count($choiceOpts) >= 2) {
                    $options = $choiceOpts;
                }
                if ($correctAnswer === '') {
                    $errors[] = "Dòng {$rowNum}: Câu đọc hiểu thiếu đáp án đúng (correct_answer).";
                    continue;
                }
            } elseif ($questionType === AssessmentDetail::TYPE_FILL_BLANK) {
                if ($correctAnswer === '') {
                    $errors[] = "Dòng {$rowNum}: Câu điền chỗ trống thiếu đáp án đúng (correct_answer).";
                    continue;
                }
            } elseif ($questionType === AssessmentDetail::TYPE_ESSAY) {
                if ($correctAnswer === '') {
                    $warnings[] = "Dòng {$rowNum}: Câu tự luận chưa có đáp án gợi ý (correct_answer) để đối chiếu khi tự chấm.";
                }
            }

            $questions[] = [
                'row_number' => $rowNum,
                'section_title' => $currentSection,
                'category' => $category,
                'question_type' => $questionType,
                'passage_group' => $passageGroup !== '' ? $passageGroup : null,
                'passage_content' => $passageContent !== '' ? $passageContent : null,
                'question' => $questionText,
                'options' => $options,
                'answer' => $correctAnswer,
                'point' => $point,
                'explanation' => $explanation !== '' ? $explanation : null,
                'sort_order' => count($questions) + 1,
            ];
        }

        // Backfill passage_content if defined in a later row of the same passage_group
        foreach ($questions as &$q) {
            if ($q['question_type'] === AssessmentDetail::TYPE_READING_GROUP && empty($q['passage_content']) && !empty($q['passage_group'])) {
                if (isset($passageRegistry[$q['passage_group']])) {
                    $q['passage_content'] = $passageRegistry[$q['passage_group']];
                }
            }
        }
        unset($q);

        // Compute summary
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

    private function normalizeHeader(string $header): string
    {
        $h = mb_strtolower(trim($header), 'UTF-8');
        $h = preg_replace('/[\s\-]+/', '_', $h);
        return $h;
    }

    /**
     * @param  array<int, string> $headers
     * @return array<string, int|null>
     */
    private function buildColumnMap(array $headers): array
    {
        $aliases = [
            'section_title' => ['section_title', 'section', 'part', 'phan', 'phần'],
            'category' => ['category', 'danh_muc', 'danh_mục', 'skill', 'chu_de', 'chủ_đề'],
            'question_type' => ['question_type', 'type', 'loai_cau_hoi', 'loại_câu_hỏi', 'dang_cau_hoi'],
            'passage_group' => ['passage_group', 'group', 'ma_doan_van', 'nhom_doan_van'],
            'passage_content' => ['passage_content', 'passage', 'doan_van', 'đoạn_văn'],
            'question' => ['question', 'cau_hoi', 'câu_hỏi', 'noi_dung', 'nội_dung'],
            'option_a' => ['option_a', 'a', 'dap_an_a', 'lua_chon_a', 'left_items'],
            'option_b' => ['option_b', 'b', 'dap_an_b', 'lua_chon_b', 'right_items'],
            'option_c' => ['option_c', 'c', 'dap_an_c', 'lua_chon_c'],
            'option_d' => ['option_d', 'd', 'dap_an_d', 'lua_chon_d'],
            'correct_answer' => ['correct_answer', 'answer', 'dap_an', 'đáp_án', 'dap_an_dung', 'đáp_án_đúng'],
            'point' => ['point', 'points', 'diem', 'điểm'],
            'explanation' => ['explanation', 'giai_thich', 'giải_thích', 'loi_giai', 'lời_giải'],
        ];

        $map = [];
        foreach ($aliases as $field => $candidates) {
            $found = null;
            foreach ($headers as $idx => $h) {
                if (in_array($h, $candidates, true)) {
                    $found = $idx;
                    break;
                }
            }
            $map[$field] = $found;
        }

        return $map;
    }

    private function getCell(array $row, ?int $idx): string
    {
        if ($idx === null) {
            return '';
        }
        return trim((string) ($row[$idx] ?? ''));
    }

    private function normalizeQuestionType(string $raw): string
    {
        if ($raw === '') {
            return AssessmentDetail::TYPE_SINGLE_CHOICE;
        }

        $aliases = [
            'single' => AssessmentDetail::TYPE_SINGLE_CHOICE,
            'mcq' => AssessmentDetail::TYPE_SINGLE_CHOICE,
            'trac_nghiem' => AssessmentDetail::TYPE_SINGLE_CHOICE,
            'multi' => AssessmentDetail::TYPE_MULTIPLE_CHOICE,
            'multiple' => AssessmentDetail::TYPE_MULTIPLE_CHOICE,
            'checkbox' => AssessmentDetail::TYPE_MULTIPLE_CHOICE,
            'tf' => AssessmentDetail::TYPE_TRUE_FALSE,
            'tfng' => AssessmentDetail::TYPE_TRUE_FALSE,
            'dung_sai' => AssessmentDetail::TYPE_TRUE_FALSE,
            'fill' => AssessmentDetail::TYPE_FILL_BLANK,
            'blank' => AssessmentDetail::TYPE_FILL_BLANK,
            'dien_tu' => AssessmentDetail::TYPE_FILL_BLANK,
            'match' => AssessmentDetail::TYPE_MATCHING,
            'noi_cap' => AssessmentDetail::TYPE_MATCHING,
            'reading' => AssessmentDetail::TYPE_READING_GROUP,
            'doc_hieu' => AssessmentDetail::TYPE_READING_GROUP,
            'writing' => AssessmentDetail::TYPE_ESSAY,
            'tu_luan' => AssessmentDetail::TYPE_ESSAY,
        ];

        return $aliases[$raw] ?? $raw;
    }

    /**
     * @return array<int, array{key: string, text: string}>
     */
    private function buildChoiceOptions(string $a, string $b, string $c, string $d): array
    {
        $opts = [];
        foreach (['A' => $a, 'B' => $b, 'C' => $c, 'D' => $d] as $key => $text) {
            if ($text !== '') {
                $opts[] = ['key' => $key, 'text' => $text];
            }
        }
        return $opts;
    }

    /**
     * Parse strings like "1:Apple; 2:Book; 3:Pen" into [['key' => '1', 'text' => 'Apple'], ...].
     *
     * @return array<int, array{key: string, text: string}>
     */
    private function parseMatchingPairs(string $raw): array
    {
        if ($raw === '') {
            return [];
        }

        $parts = preg_split('/[;\n]+/', $raw) ?: [];
        $items = [];
        $autoIdx = 1;

        foreach ($parts as $part) {
            $part = trim($part);
            if ($part === '') {
                continue;
            }
            if (str_contains($part, ':')) {
                [$k, $v] = explode(':', $part, 2);
                $items[] = ['key' => trim($k), 'text' => trim($v)];
            } else {
                $items[] = ['key' => (string) $autoIdx, 'text' => $part];
            }
            $autoIdx++;
        }

        return $items;
    }
}
