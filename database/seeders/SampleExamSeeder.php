<?php

namespace Database\Seeders;

use App\Models\Assessment;
use App\Models\AssessmentDetail;
use App\Models\QuestionCategory;
use App\Models\User;
use App\Services\AssessmentExcelService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SampleExamSeeder extends Seeder
{
    public function run(): void
    {
        $title = 'Đề thi Đánh giá Năng lực Tiếng Anh Tổng hợp — B1–B2 (Mẫu #01)';

        // Tránh tạo trùng nếu đã seed trước đó
        if (Assessment::where('title', $title)->exists()) {
            $this->command?->info('Đề thi mẫu B1-B2 đã tồn tại trong CSDL, bỏ qua seed.');
            return;
        }

        $excelPath = base_path('docs-quanlytienganh/tailieu-tienganh/de-thi-mau-b1-b2-20-cau.xlsx');
        if (!file_exists($excelPath)) {
            $this->command?->error("Không tìm thấy file đề thi mẫu tại: {$excelPath}");
            return;
        }

        $excelService = app(AssessmentExcelService::class);
        $parsed = $excelService->parseExamFile($excelPath, 'xlsx');

        if (empty($parsed['questions'])) {
            $this->command?->error('Không đọc được câu hỏi nào từ file Excel mẫu.');
            return;
        }

        $generalCategory = QuestionCategory::where('slug', 'general')->first();
        $creatorId = User::query()->value('id');

        $allCategories = QuestionCategory::all();
        $categoryLookup = [];
        foreach ($allCategories as $cat) {
            $categoryLookup[mb_strtolower(trim($cat->name), 'UTF-8')] = $cat->id;
            $categoryLookup[mb_strtolower(trim($cat->slug), 'UTF-8')] = $cat->id;
        }

        DB::transaction(function () use ($title, $parsed, $generalCategory, $creatorId, &$categoryLookup) {
            $assessment = Assessment::create([
                'title' => $title,
                'description' => 'Đề thi mẫu chuẩn B1–B2 gồm 20 câu hỏi chia thành 5 phần, bao phủ đầy đủ 7 dạng câu hỏi (Trắc nghiệm 1 đáp án, Nhiều đáp án, Đúng/Sai/Not Given, Điền từ, Nối cặp, Đọc hiểu 2 cột, Tự luận).',
                'type' => 'exam',
                'source' => 'excel',
                'category_id' => $generalCategory?->id,
                'method' => 'Import Excel (Seeder)',
                'quantity' => $parsed['summary']['total_questions'],
                'start_time' => null,
                'end_time' => null,
                'duration' => 30,
                'allow_retake' => true,
                'location' => 'Online',
                'note' => 'Seeded từ file de-thi-mau-b1-b2-20-cau.xlsx',
                'min_score' => 0,
                'min_performance' => 70,
                'passing_score' => 70,
                'total_points' => $parsed['summary']['total_points'],
                'created_by' => $creatorId,
            ]);

            foreach ($parsed['questions'] as $idx => $q) {
                $catName = trim((string) ($q['category'] ?? ''));
                $qCatId = $generalCategory?->id;

                if ($catName !== '') {
                    $key = mb_strtolower($catName, 'UTF-8');
                    if (isset($categoryLookup[$key])) {
                        $qCatId = $categoryLookup[$key];
                    } else {
                        $slug = Str::slug($catName) ?: ('cat-' . Str::random(5));
                        $newCat = QuestionCategory::create([
                            'name' => $catName,
                            'slug' => $slug,
                            'color' => '#2563eb',
                            'icon' => 'bi-tag',
                            'sort_order' => 99,
                        ]);
                        $categoryLookup[$key] = $newCat->id;
                        $qCatId = $newCat->id;
                    }
                }

                AssessmentDetail::create([
                    'assessment_id' => $assessment->id,
                    'question_type' => $q['question_type'],
                    'category_id' => $qCatId,
                    'section_title' => $q['section_title'] ?? null,
                    'passage_group' => $q['passage_group'] ?? null,
                    'passage_content' => $q['passage_content'] ?? null,
                    'question' => $q['question'],
                    'options' => $q['options'] ?? null,
                    'answer' => $q['answer'] ?? '',
                    'explanation' => $q['explanation'] ?? null,
                    'skill' => $catName ?: 'general',
                    'point' => (float) ($q['point'] ?? 1),
                    'sort_order' => $idx + 1,
                ]);
            }
        });

        $this->command?->info("Đã seed thành công đề thi mẫu: {$title} ({$parsed['summary']['total_questions']} câu / {$parsed['summary']['total_points']} điểm).");
    }
}
