<?php

namespace Database\Seeders;

use App\Models\Grammar\GrammarCustomReviewMethod;
use App\Models\Grammar\GrammarLesson;
use App\Models\Grammar\GrammarReview;
use App\Models\User;
use App\Services\Grammar\GrammarDiffService;
use Illuminate\Database\Seeder;

class GrammarReviewDemoSeeder extends Seeder
{
    public function run(): void
    {
        $diffService = app(GrammarDiffService::class);
        $user = User::first();

        $lessons = GrammarLesson::orderBy('id')->take(3)->get();
        if ($lessons->isEmpty()) {
            $this->command?->warn('Không tìm thấy bài học ngữ pháp nào trong bảng grammar_lessons.');
            return;
        }

        foreach ($lessons as $index => $lesson) {
            $sections = $diffService->getNormalizedSections($lesson);
            $isHtml = ($sections !== null);
            $content = $isHtml ? null : (json_decode($lesson->content, true) ?? []);
            $examples = $isHtml ? [] : (json_decode($lesson->example, true) ?? []);
            $questionsBySection = $isHtml ? $diffService->parseQuestionsFromSections($sections) : [];
            $copyDocs = $diffService->buildCopyDocuments($lesson, $sections, $content, $examples);

            // 1. Tạo 2 phương pháp ôn tập tùy chỉnh mẫu (idempotent theo lesson_id + name)
            $seedItems = $diffService->buildSeedCustomItems($sections, $questionsBySection, $content, $examples);

            $quickMethod = GrammarCustomReviewMethod::updateOrCreate(
                [
                    'lesson_id' => $lesson->id,
                    'name' => '⚡ Ôn nhanh Công thức & Dấu hiệu (5 phút)',
                ],
                [
                    'user_id' => $user?->id,
                    'description' => 'Tập trung kiểm tra nhanh cấu trúc khẳng định / phủ định / nghi vấn và các điểm dễ nhầm nhất của bài.',
                    'passing_score' => 80,
                    'items' => !empty($seedItems)
                        ? array_slice($seedItems, 0, 4)
                        : [
                            [
                                'id' => 'demo_f1',
                                'type' => 'short_answer',
                                'prompt' => 'Viết công thức thể khẳng định (+) của ' . $lesson->title,
                                'expected_answer' => 'S + V(s/es) / S + am/is/are + O',
                                'hint' => 'Nhớ chia s/es với ngôi thứ 3 số ít (He/She/It)',
                                'weight' => 25,
                            ],
                            [
                                'id' => 'demo_f2',
                                'type' => 'short_answer',
                                'prompt' => 'Viết công thức thể phủ định (-) của ' . $lesson->title,
                                'expected_answer' => 'S + do/does + not + V / S + am/is/are + not + O',
                                'hint' => 'Dùng trợ động từ do/does + động từ nguyên mẫu',
                                'weight' => 25,
                            ],
                            [
                                'id' => 'demo_c1',
                                'type' => 'checklist',
                                'prompt' => 'Đã phân biệt rõ khi nào dùng động từ thường và động từ to be',
                                'expected_answer' => 'Động từ thường mượn do/does; động từ to be (am/is/are) tự thêm not hoặc đảo lên đầu câu.',
                                'hint' => '',
                                'weight' => 25,
                            ],
                            [
                                'id' => 'demo_t1',
                                'type' => 'translation',
                                'prompt' => 'Dịch sang tiếng Anh: Nước sôi ở 100 độ C.',
                                'expected_answer' => 'Water boils at 100 degrees Celsius.',
                                'hint' => 'Chân lý khoa học dùng thì Hiện tại đơn',
                                'weight' => 25,
                            ],
                        ],
                ]
            );

            $deepMethod = GrammarCustomReviewMethod::updateOrCreate(
                [
                    'lesson_id' => $lesson->id,
                    'name' => '🎯 Luyện chép lý thuyết trọng tâm & Dịch câu bẫy',
                ],
                [
                    'user_id' => $user?->id,
                    'description' => 'Kết hợp tự luận đối chiếu từng dòng, dịch câu tiếng Việt sang tiếng Anh và checklist tự đánh giá.',
                    'passing_score' => 85,
                    'items' => [
                        [
                            'id' => 'deep_e1',
                            'type' => 'essay',
                            'prompt' => 'Trình bày các cách dùng cốt lõi của ' . $lesson->title,
                            'expected_answer' => !empty($copyDocs[0]['no_example_text'])
                                ? $copyDocs[0]['no_example_text']
                                : "Diễn tả một thói quen hoặc hành động lặp đi lặp lại ở hiện tại.\nDiễn tả một sự thật hiển nhiên, một chân lý khoa học.\nDiễn tả một lịch trình, thời gian biểu cố định.",
                            'hint' => 'Gồm thói quen lặp lại, chân lý hiển nhiên và lịch trình cố định',
                            'weight' => 40,
                        ],
                        [
                            'id' => 'deep_t1',
                            'type' => 'translation',
                            'prompt' => 'Dịch sang tiếng Anh: Anh ấy chơi bóng đá vào mỗi Chủ nhật.',
                            'expected_answer' => 'He plays football every Sunday.',
                            'hint' => 'Chú ý thêm "s" vào động từ play',
                            'weight' => 30,
                        ],
                        [
                            'id' => 'deep_t2',
                            'type' => 'translation',
                            'prompt' => 'Dịch sang tiếng Anh: Chuyến tàu rời đi lúc 8 giờ sáng mai.',
                            'expected_answer' => 'The train leaves at 8:00 AM tomorrow.',
                            'hint' => 'Lịch trình cố định dùng Hiện tại đơn',
                            'weight' => 20,
                        ],
                        [
                            'id' => 'deep_chk1',
                            'type' => 'checklist',
                            'prompt' => 'Đã ghi nhớ đầy đủ trạng từ tần suất (always, usually, often, sometimes, never)',
                            'expected_answer' => 'Trạng từ tần suất đứng trước động từ thường và sau động từ to be.',
                            'hint' => '',
                            'weight' => 10,
                        ],
                    ],
                ]
            );

            // Chỉ tạo bài ôn mẫu (GrammarReview) cho bài học đầu tiên để xem thử báo cáo ngay
            if ($index === 0 && !empty($copyDocs)) {
                $copyResults = [];
                $totalWeight = 0;
                $weightedSum = 0;

                foreach ($copyDocs as $doc) {
                    $refText = $doc['no_example_text'] ?: $doc['full_text'];
                    // Tạo bản chép mẫu giống ~82%: giữ hầu hết các dòng, cố tình thiếu vài từ và thêm 1-2 từ dư để thấy rõ 3 màu diff
                    $lines = preg_split('/\r\n|\r|\n/', $refText);
                    $simulatedLines = [];
                    foreach ($lines as $lIdx => $line) {
                        $words = preg_split('/\s+/u', trim($line), -1, PREG_SPLIT_NO_EMPTY);
                        if ($lIdx === count($lines) - 1 && count($words) > 4) {
                            // Bỏ bớt 2 từ cuối ở dòng cuối để thấy màu vàng (thiếu)
                            $words = array_slice($words, 0, count($words) - 2);
                        } elseif ($lIdx === 1 && count($words) > 3) {
                            // Chèn thêm 1 từ dư để thấy màu đỏ gạch ngang (dư/sai)
                            array_splice($words, 2, 0, ['(nhớ_kỹ)']);
                        }
                        $simulatedLines[] = implode(' ', $words);
                    }
                    $studentText = implode("\n", $simulatedLines);
                    $diff = $diffService->computeWordDiff($refText, $studentText);
                    $w = max(1, $diff['reference_words']);
                    $totalWeight += $w;
                    $weightedSum += ($diff['accuracy'] * $w);

                    $copyResults[$doc['id']] = [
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

                $copyScore = $totalWeight > 0 ? (int) round($weightedSum / $totalWeight) : 85;

                // Xóa demo cũ (nếu chạy lại seeder) bằng cách kiểm tra review_mode copy_diff gần nhất
                $existingCopyDemo = GrammarReview::where('lesson_id', $lesson->id)
                    ->where('review_mode', 'copy_diff')
                    ->first();

                if (!$existingCopyDemo) {
                    $copyReview = GrammarReview::create([
                        'lesson_id' => $lesson->id,
                        'review_mode' => 'copy_diff',
                        'score' => $copyScore,
                        'duration_seconds' => 425,
                        'passed' => $copyScore >= $lesson->passing_score,
                        'answers' => [
                            'mode' => 'copy_diff',
                            'exclude_examples' => true,
                            'sections' => $copyResults,
                        ],
                    ]);
                    $this->command?->info("Đã tạo bài ôn mẫu Chép & Đối chiếu (ID={$copyReview->id}, Điểm={$copyScore}%) cho bài #{$lesson->id} ({$lesson->title}).");
                } else {
                    $this->command?->info("Bài #{$lesson->id} đã có sẵn bài ôn Chép & Đối chiếu (ID={$existingCopyDemo->id}).");
                }
            }

            $this->command?->info("Đã tạo 2 phương pháp tùy chỉnh mẫu cho bài #{$lesson->id}: {$lesson->title} (IDs: {$quickMethod->id}, {$deepMethod->id}).");
        }
    }
}
