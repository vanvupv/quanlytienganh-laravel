<?php

namespace Tests\Feature;

use App\Models\Assessment;
use App\Models\AssessmentDetail;
use App\Models\QuestionCategory;
use App\Models\Result;
use App\Models\User;
use App\Models\UserAssessment;
use App\Services\AssessmentDocumentService;
use App\Services\AssessmentExcelService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class AssessmentExamFlowTest extends TestCase
{
    use RefreshDatabase;
    public function test_full_exam_excel_import_grading_retake_and_history_flow(): void
    {
        $user = User::first() ?? User::factory()->create();
        $this->actingAs($user);

        // 1. Trang Kho đề & Danh mục câu hỏi & Form Import hoạt động
        $this->get(route('assessments.index'))->assertStatus(200);
        $this->get(route('assessments.import.form'))->assertStatus(200);
        $this->get(route('assessments.categories.index'))->assertStatus(200);
        $this->get(route('assessments.history.all'))->assertStatus(200);

        // 2. Tạo file Excel mẫu và gọi Import Preview
        $excelService = app(AssessmentExcelService::class);
        $tmpXlsx = $excelService->buildTemplateXlsx();
        $this->assertFileExists($tmpXlsx);

        $uploaded = new UploadedFile(
            $tmpXlsx,
            'mau-nhap-de-thi.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );

        $previewRes = $this->post(route('assessments.import.preview'), [
            'title' => 'Đề kiểm thử tự động 7 dạng câu hỏi',
            'duration' => 30,
            'passing_score' => 50,
            'description' => 'Đề kiểm thử end-to-end',
            'allow_retake' => 1,
            'excel_file' => $uploaded,
        ]);
        $previewRes->assertStatus(200);
        $previewRes->assertSee('Xem trước 8 câu hỏi');

        // Lấy preview_token từ session
        $tokens = array_keys(session('assessment_import_preview', []));
        $this->assertNotEmpty($tokens);
        $token = end($tokens);

        // 3. Xác nhận lưu đề thi
        $confirmRes = $this->post(route('assessments.import.confirm'), [
            'preview_token' => $token,
            'after_save' => 'list',
        ]);
        $confirmRes->assertRedirect(route('assessments.index'));

        $exam = Assessment::where('title', 'Đề kiểm thử tự động 7 dạng câu hỏi')->latest('id')->first();
        $this->assertNotNull($exam);
        $this->assertSame('excel', $exam->source);
        $this->assertCount(8, $exam->details);

        // 4. Mở giao diện làm bài Lần #1
        $doRes = $this->get(route('assessments.do', ['id' => $exam->id, 'retake' => 1]));
        $doRes->assertStatus(200);
        $doRes->assertSee('Lần thi #1');
        $doRes->assertSee('Reading Passage');

        $attempt1 = UserAssessment::where('assessment_id', $exam->id)
            ->where('user_id', $user->id)
            ->where('attempt_number', 1)
            ->first();
        $this->assertNotNull($attempt1);

        // Chuẩn bị đáp án cho cả 8 câu (cố tình làm sai 1 câu single_choice để test chế độ wrong_only)
        $answers = [];
        foreach ($exam->details as $d) {
            switch ($d->question_type) {
                case AssessmentDetail::TYPE_SINGLE_CHOICE:
                    $answers[$d->id] = 'A'; // Đáp án đúng là B -> cố tình sai
                    break;
                case AssessmentDetail::TYPE_MULTIPLE_CHOICE:
                    $answers[$d->id] = ['A', 'C']; // Đúng
                    break;
                case AssessmentDetail::TYPE_TRUE_FALSE:
                    $answers[$d->id] = 'True'; // Đúng
                    break;
                case AssessmentDetail::TYPE_FILL_BLANK:
                    $answers[$d->id] = 'had left'; // Đúng
                    break;
                case AssessmentDetail::TYPE_MATCHING:
                    $answers[$d->id] = ['1' => 'B', '2' => 'C', '3' => 'A']; // Đúng 3/3
                    break;
                case AssessmentDetail::TYPE_READING_GROUP:
                    $answers[$d->id] = !empty($d->options) ? 'B' : 'irreplaceable'; // Đúng cả 2 câu đọc hiểu
                    break;
                case AssessmentDetail::TYPE_ESSAY:
                    $answers[$d->id] = 'I study English every morning by reading news and listening to podcasts.';
                    break;
            }
        }

        // 5. Nộp bài Lần #1
        $submitRes = $this->post(route('assessments.submit', $exam->id), [
            'attempt_id' => $attempt1->id,
            'answers' => $answers,
        ]);
        $submitRes->assertRedirect(route('assessments.result', ['id' => $exam->id, 'attempt' => $attempt1->id]));

        $attempt1->refresh();
        $this->assertSame('completed', $attempt1->status);
        $this->assertSame(6, $attempt1->correct_count); // 6 câu đúng, 1 câu sai, 1 câu essay chờ tự chấm
        $this->assertSame(1, $attempt1->wrong_count);
        $this->assertEquals(9.0, $attempt1->earned_points); // 2+1+1+3+1+1 = 9 / 12

        // Xem trang kết quả Lần #1
        $this->get(route('assessments.result', ['id' => $exam->id, 'attempt' => $attempt1->id]))
            ->assertStatus(200)
            ->assertSee('Chờ tự chấm');

        // 6. Tự chấm câu tự luận (+2 điểm -> 11 / 12)
        $essayResult = Result::where('user_assessment_id', $attempt1->id)
            ->where('is_graded', false)
            ->first();
        $this->assertNotNull($essayResult);

        $gradeRes = $this->post(route('assessments.attempts.self-grade', $attempt1->id), [
            'grades' => [$essayResult->id => 2],
            'notes' => [$essayResult->id => 'Viết rõ ràng, đúng ngữ pháp'],
        ]);
        $gradeRes->assertRedirect(route('assessments.result', ['id' => $exam->id, 'attempt' => $attempt1->id]));

        $attempt1->refresh();
        $this->assertSame(7, $attempt1->correct_count);
        $this->assertEquals(11.0, $attempt1->earned_points);
        $this->assertTrue($attempt1->is_passed);

        // 7. Làm lại CHỈ CÁC CÂU SAI (Lần #2 -> chỉ còn 1 câu single_choice bị sai)
        $wrongOnlyRes = $this->get(route('assessments.do', [
            'id' => $exam->id,
            'retake' => 1,
            'mode' => 'wrong_only',
        ]));
        $wrongOnlyRes->assertStatus(200);
        $wrongOnlyRes->assertSee('Lần thi #2');
        $wrongOnlyRes->assertSee('Ôn tập câu sai');

        $attempt2 = UserAssessment::where('assessment_id', $exam->id)
            ->where('user_id', $user->id)
            ->where('attempt_number', 2)
            ->first();
        $this->assertNotNull($attempt2);
        $this->assertSame('wrong_only', $attempt2->mode);
        $this->assertCount(1, $attempt2->question_ids);

        // Nộp bài Lần #2 với đáp án đúng 'B' -> đạt 100%
        $wrongQId = $attempt2->question_ids[0];
        $this->post(route('assessments.submit', $exam->id), [
            'attempt_id' => $attempt2->id,
            'answers' => [$wrongQId => 'B'],
        ])->assertRedirect(route('assessments.result', ['id' => $exam->id, 'attempt' => $attempt2->id]));

        $attempt2->refresh();
        $this->assertEquals(100.0, $attempt2->percentage);

        // 8. Kiểm tra trang Lịch sử theo đề thi & Lịch sử tổng hợp
        $this->get(route('assessments.history.exam', $exam->id))
            ->assertStatus(200)
            ->assertSee('Lần #1')
            ->assertSee('Lần #2');

        $this->get(route('assessments.history.all'))
            ->assertStatus(200)
            ->assertSee('Đề kiểm thử tự động 7 dạng câu hỏi');

        // Dọn dẹp dữ liệu kiểm thử
        $exam->delete();
        @unlink($tmpXlsx);
    }

    public function test_word_docx_and_pdf_import_export_roundtrip(): void
    {
        $user = User::first() ?? User::factory()->create();
        $this->actingAs($user);

        $docService = app(AssessmentDocumentService::class);

        // 1. Tạo file Word mẫu (.docx) và Import Preview -> Confirm
        $sampleDocx = $docService->buildSampleDocx();
        $this->assertFileExists($sampleDocx);

        $uploadedDocx = new UploadedFile(
            $sampleDocx,
            'mau-nhap-de-thi.docx',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            null,
            true
        );

        $previewDocx = $this->post(route('assessments.import.preview'), [
            'title' => 'Đề thi Import từ Word DOCX',
            'duration' => 25,
            'passing_score' => 60,
            'excel_file' => $uploadedDocx,
        ]);
        $previewDocx->assertStatus(200);
        $previewDocx->assertSee('Xem trước 7 câu hỏi');

        $tokens = array_keys(session('assessment_import_preview', []));
        $token = end($tokens);

        $this->post(route('assessments.import.confirm'), [
            'preview_token' => $token,
            'after_save' => 'list',
        ])->assertRedirect(route('assessments.index'));

        $exam = Assessment::where('title', 'Đề thi Import từ Word DOCX')->latest('id')->first();
        $this->assertNotNull($exam);
        $this->assertSame('word', $exam->source);
        $this->assertCount(7, $exam->details);

        // 2. Export Word (.docx) cả 2 chế độ: đề thi & có đáp án
        $this->get(route('assessments.export.docx', $exam->id))
            ->assertStatus(200)
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');

        $this->get(route('assessments.export.docx', ['id' => $exam->id, 'answers' => 1]))
            ->assertStatus(200)
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');

        // 3. Export PDF cả 2 chế độ: đề thi & có đáp án
        $this->get(route('assessments.export.pdf', $exam->id))
            ->assertStatus(200)
            ->assertHeader('content-type', 'application/pdf');

        $pdfWithAnswersRes = $this->get(route('assessments.export.pdf', ['id' => $exam->id, 'answers' => 1]));
        $pdfWithAnswersRes->assertStatus(200);
        $pdfWithAnswersRes->assertHeader('content-type', 'application/pdf');

        // 4. Import ngược file PDF vừa xuất để kiểm chứng PDF parser end-to-end
        $tmpPdf = tempnam(sys_get_temp_dir(), 'test_exam_') . '.pdf';
        file_put_contents($tmpPdf, $pdfWithAnswersRes->getContent());

        $uploadedPdf = new UploadedFile(
            $tmpPdf,
            'de-thi-tu-pdf.pdf',
            'application/pdf',
            null,
            true
        );

        $previewPdf = $this->post(route('assessments.import.preview'), [
            'title' => 'Đề thi Import từ PDF',
            'duration' => 25,
            'passing_score' => 60,
            'excel_file' => $uploadedPdf,
        ]);
        $previewPdf->assertStatus(200);
        $previewPdf->assertSee('Xem trước 7 câu hỏi');

        $exam->delete();
        @unlink($sampleDocx);
        @unlink($tmpPdf);
    }

    public function test_roadmap_assessment_linking_flow(): void
    {
        $user = User::first() ?? User::factory()->create();
        $this->actingAs($user);

        $exam = Assessment::create([
            'title' => 'Đề kiểm tra Chặng 1 Lộ trình',
            'type' => 'exam',
            'source' => 'excel',
            'duration' => 15,
            'passing_score' => 70,
            'total_points' => 10,
            'created_by' => $user->id,
        ]);

        // 1. Gắn đề thi vào chặng step_1
        $this->post(route('assessments.roadmap.attach'), [
            'roadmap_step_id' => 'step_1',
            'assessment_id' => $exam->id,
        ])->assertRedirect();

        // 2. Trang /roadmap hiển thị đề thi đã gắn
        $this->get(route('roadmap.index'))
            ->assertStatus(200)
            ->assertSee('Đề kiểm tra Chặng 1 Lộ trình')
            ->assertSee('Tiến độ đề thi:');

        // 3. Trang /assessments lọc theo roadmap_step_id=step_1 trả về đúng đề thi
        $this->get(route('assessments.index', ['roadmap_step_id' => 'step_1']))
            ->assertStatus(200)
            ->assertSee('Đề kiểm tra Chặng 1 Lộ trình');

        // 4. Gỡ đề thi khỏi chặng step_1
        $this->delete(route('assessments.roadmap.detach'), [
            'roadmap_step_id' => 'step_1',
            'assessment_id' => $exam->id,
        ])->assertRedirect();

        $this->assertDatabaseMissing('roadmap_step_assessments', [
            'user_id' => $user->id,
            'roadmap_step_id' => 'step_1',
            'assessment_id' => $exam->id,
        ]);

        $exam->delete();
    }
}
