<?php

namespace App\Http\Controllers;

use App\Models\Assessment;
use App\Models\AssessmentDetail;
use App\Models\Grammar;
use App\Models\QuestionCategory;
use App\Models\Result;
use App\Models\RoadmapStepAssessment;
use App\Models\User;
use App\Models\UserAssessment;
use App\Models\Vocabulary;
use App\Services\AssessmentDocumentService;
use App\Services\AssessmentExcelService;
use App\Services\AssessmentGradingService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AssessmentController extends Controller
{
    private function currentUserId(): int
    {
        return (int) (auth()->id() ?? 1);
    }

    /**
     * Lấy danh sách chặng lộ trình của user hiện tại (từ users.custom_roadmap).
     *
     * @return array<int, array{id: string, title: string, icon: string}>
     */
    public static function getUserRoadmapSteps(int $userId): array
    {
        $user = User::find($userId) ?? User::first();
        $raw = ($user && is_array($user->custom_roadmap) && count($user->custom_roadmap) > 0)
            ? $user->custom_roadmap
            : [
                ['id' => 'step_1', 'title' => 'Từ hỏi cơ bản', 'icon' => '❓'],
                ['id' => 'step_2', 'title' => 'Động từ / Trợ động từ', 'icon' => '📗'],
                ['id' => 'step_3', 'title' => '12 Thì Tiếng Anh', 'icon' => '⏱️'],
                ['id' => 'step_4', 'title' => 'Đánh giá tổng hợp (Assessment)', 'icon' => '📝'],
            ];

        $steps = [];
        foreach ($raw as $idx => $s) {
            $id = (string) ($s['id'] ?? ('step_' . ($idx + 1)));
            $steps[] = [
                'id' => $id,
                'title' => (string) ($s['title'] ?? ('Chặng ' . ($idx + 1))),
                'icon' => (string) ($s['icon'] ?? '📌'),
            ];
        }
        return $steps;
    }

    // =========================================================================
    // 1. KHO ĐỀ THI & TỔNG QUAN (INDEX)
    // =========================================================================
    public function index(Request $request)
    {
        $now = Carbon::now('Asia/Ho_Chi_Minh');
        $userId = $this->currentUserId();

        $categories = QuestionCategory::withCount(['assessments', 'questions'])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        // Bộ lọc kho đề thi
        $search = trim((string) $request->query('q', ''));
        $categoryId = $request->query('category_id');
        $sourceFilter = $request->query('source');
        $roadmapStepFilter = trim((string) $request->query('roadmap_step_id', ''));

        $roadmapSteps = self::getUserRoadmapSteps($userId);
        $roadmapStepMap = collect($roadmapSteps)->keyBy('id');

        $roadmapLinks = RoadmapStepAssessment::where('user_id', $userId)->get();
        $linksByExam = $roadmapLinks->groupBy('assessment_id');

        $examsQuery = Assessment::with(['category', 'details'])
            ->withCount('details');

        if ($search !== '') {
            $examsQuery->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('note', 'like', "%{$search}%");
            });
        }

        if (!empty($categoryId)) {
            $examsQuery->where('category_id', $categoryId);
        }

        if (in_array($sourceFilter, ['excel', 'word', 'pdf', 'manual'], true)) {
            $examsQuery->where('source', $sourceFilter);
        }

        if ($roadmapStepFilter !== '') {
            $examIdsInStep = $roadmapLinks
                ->where('roadmap_step_id', $roadmapStepFilter)
                ->pluck('assessment_id')
                ->all();
            $examsQuery->whereIn('id', $examIdsInStep ?: [-1]);
        }

        $allExams = $examsQuery->orderByDesc('created_at')->get();

        // Gắn thống kê lượt thi của user hiện tại cho từng đề
        $userAttemptsByExam = UserAssessment::where('user_id', $userId)
            ->orderByDesc('attempt_number')
            ->orderByDesc('id')
            ->get()
            ->groupBy('assessment_id');

        foreach ($allExams as $exam) {
            $attempts = $userAttemptsByExam->get($exam->id, collect());
            $completed = $attempts->where('status', 'completed');
            $inProgress = $attempts->firstWhere('status', 'in_progress');

            $exam->user_attempt_count = $completed->count();
            $exam->user_best_percent = $completed->max('percentage');
            $exam->user_latest_attempt = $completed->first();
            $exam->user_in_progress = $inProgress;
            $examDurationSecs = (int) $completed->sum('duration_seconds');
            $exam->user_total_duration_formatted = UserAssessment::formatSeconds($examDurationSecs);

            // Tóm tắt các loại câu hỏi trong đề
            $exam->question_type_counts = $exam->details
                ->groupBy('question_type')
                ->map(fn ($g) => $g->count())
                ->toArray();

            // Các chặng lộ trình đang gắn với đề này
            $exam->linked_roadmap_steps = $linksByExam->get($exam->id, collect())
                ->map(function ($lnk) use ($roadmapStepMap) {
                    $meta = $roadmapStepMap->get($lnk->roadmap_step_id);
                    return [
                        'id' => $lnk->roadmap_step_id,
                        'title' => $meta['title'] ?? $lnk->roadmap_step_id,
                        'icon' => $meta['icon'] ?? '📌',
                    ];
                })
                ->values()
                ->all();
        }

        // Thống kê tổng quan
        $totalExamsCount = Assessment::count();
        $excelExamsCount = Assessment::where('source', 'excel')->count();
        $completedUserAttempts = UserAssessment::where('user_id', $userId)
            ->where('status', 'completed')
            ->get();
        $totalAttemptsCount = $completedUserAttempts->count();
        $avgUserPercent = $totalAttemptsCount > 0
            ? round((float) $completedUserAttempts->avg('percentage'), 1)
            : 0;
        $passedAttemptsCount = $completedUserAttempts->where('is_passed', true)->count();
        $totalStudySeconds = (int) $completedUserAttempts->sum('duration_seconds');
        $totalStudyDurationFormatted = UserAssessment::formatSeconds($totalStudySeconds);
        $avgAttemptDurationFormatted = $totalAttemptsCount > 0
            ? UserAssessment::formatSeconds((int) round($totalStudySeconds / $totalAttemptsCount))
            : '00p 00s';

        // Giữ lại thống kê buổi đánh giá theo khung giờ (tương thích dữ liệu cũ)
        $upcomingCount = Assessment::whereNotNull('start_time')->where('start_time', '>', $now)->count();
        $ongoingCount = Assessment::whereNotNull('start_time')->whereNotNull('end_time')
            ->where('start_time', '<=', $now)->where('end_time', '>=', $now)->count();
        $finishedCount = Assessment::whereNotNull('end_time')->where('end_time', '<', $now)->count();

        $upcomingAssessments = Assessment::whereNotNull('start_time')
            ->where('start_time', '>', $now)
            ->withCount('userAssessments')
            ->orderBy('start_time', 'asc')
            ->get();

        $ongoingAssessments = Assessment::whereNotNull('start_time')
            ->whereNotNull('end_time')
            ->where('start_time', '<=', $now)
            ->where('end_time', '>=', $now)
            ->withCount('userAssessments')
            ->orderBy('start_time', 'asc')
            ->get();

        $recentAttempts = UserAssessment::with(['assessment.category'])
            ->where('user_id', $userId)
            ->where('status', 'completed')
            ->orderByDesc('finished_at')
            ->limit(6)
            ->get();

        return view('assessments.index', compact(
            'categories',
            'allExams',
            'search',
            'categoryId',
            'sourceFilter',
            'roadmapStepFilter',
            'roadmapSteps',
            'totalExamsCount',
            'excelExamsCount',
            'totalAttemptsCount',
            'avgUserPercent',
            'passedAttemptsCount',
            'totalStudyDurationFormatted',
            'avgAttemptDurationFormatted',
            'upcomingCount',
            'ongoingCount',
            'finishedCount',
            'upcomingAssessments',
            'ongoingAssessments',
            'recentAttempts'
        ));
    }

    // Admin Index (Management Panel — giữ nguyên tương thích)
    public function adminIndex()
    {
        $now = Carbon::now('Asia/Ho_Chi_Minh');

        $upcomingCount = Assessment::whereNotNull('start_time')->where('start_time', '>', $now)->count();
        $ongoingCount = Assessment::whereNotNull('start_time')->whereNotNull('end_time')
            ->where('start_time', '<=', $now)->where('end_time', '>=', $now)->count();
        $finishedCount = Assessment::whereNotNull('end_time')->where('end_time', '<', $now)->count();

        $upcomingAssessments = Assessment::whereNotNull('start_time')
            ->where('start_time', '>', $now)
            ->withCount('userAssessments')
            ->withAvg('userAssessments', 'score')
            ->orderBy('start_time', 'asc')
            ->get();

        $ongoingAssessments = Assessment::whereNotNull('start_time')
            ->whereNotNull('end_time')
            ->where('start_time', '<=', $now)
            ->where('end_time', '>=', $now)
            ->withCount('userAssessments')
            ->withAvg('userAssessments', 'score')
            ->orderBy('start_time', 'asc')
            ->get();

        $assessment_full = Assessment::with([
            'details.results',
            'results',
            'userAssessments.user',
        ])
            ->orderByDesc('created_at')
            ->get();

        return view('assessments.admin.index', compact(
            'upcomingCount',
            'ongoingCount',
            'finishedCount',
            'upcomingAssessments',
            'ongoingAssessments',
            'assessment_full'
        ));
    }

    // =========================================================================
    // 2. IMPORT EXCEL + TEMPLATE + PREVIEW + CONFIRM
    // =========================================================================
    public function downloadTemplate(AssessmentExcelService $excelService)
    {
        $tmpFile = $excelService->buildTemplateXlsx();

        return response()->download($tmpFile, 'mau-nhap-de-thi.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    public function downloadWordTemplate(AssessmentDocumentService $docService)
    {
        $tmpFile = $docService->buildSampleDocx();

        return response()->download($tmpFile, 'mau-nhap-de-thi.docx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ])->deleteFileAfterSend(true);
    }

    public function exportExamPdf(Request $request, $id)
    {
        $assessment = Assessment::with(['category', 'details.category'])->findOrFail($id);
        $includeAnswers = $request->boolean('answers', false);

        $pdf = Pdf::loadView('assessments.exam-pdf', compact('assessment', 'includeAnswers'))
            ->setPaper('a4', 'portrait');

        $slug = Str::slug($assessment->title) ?: ('de-thi-' . $assessment->id);
        $suffix = $includeAnswers ? '-co-dap-an' : '-de-thi';

        return $pdf->download($slug . $suffix . '.pdf');
    }

    public function exportExamDocx(Request $request, $id, AssessmentDocumentService $docService)
    {
        $assessment = Assessment::with(['category', 'details.category'])->findOrFail($id);
        $includeAnswers = $request->boolean('answers', false);

        $tmpFile = $docService->exportDocx($assessment, $includeAnswers);

        $slug = Str::slug($assessment->title) ?: ('de-thi-' . $assessment->id);
        $suffix = $includeAnswers ? '-co-dap-an' : '-de-thi';

        return response()->download($tmpFile, $slug . $suffix . '.docx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ])->deleteFileAfterSend(true);
    }

    public function importForm()
    {
        $categories = QuestionCategory::orderBy('sort_order')->orderBy('name')->get();
        $questionTypes = AssessmentDetail::QUESTION_TYPES;
        $roadmapSteps = self::getUserRoadmapSteps($this->currentUserId());

        return view('assessments.import', compact('categories', 'questionTypes', 'roadmapSteps'));
    }

    public function importPreview(Request $request, AssessmentExcelService $excelService, AssessmentDocumentService $docService)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'category_id' => 'nullable|exists:question_categories,id',
            'duration' => 'required|integer|min:1|max:360',
            'passing_score' => 'required|numeric|min:0|max:100',
            'description' => 'nullable|string|max:2000',
            'allow_retake' => 'nullable|boolean',
            'excel_file' => 'required|file|max:15360',
        ], [
            'title.required' => 'Vui lòng nhập tên đề thi.',
            'excel_file.required' => 'Vui lòng chọn file đề thi (.xlsx, .csv, .docx hoặc .pdf).',
        ]);

        $file = $request->file('excel_file');
        $ext = strtolower($file->getClientOriginalExtension());
        if (!in_array($ext, ['xlsx', 'csv', 'txt', 'docx', 'pdf'], true)) {
            $hint = $ext === 'doc'
                ? 'File .doc đời cũ (Word 97-2003) không hỗ trợ đọc trực tiếp. Vui lòng mở bằng Word và Save As sang .docx rồi tải lên lại.'
                : 'Định dạng file không hỗ trợ. Vui lòng tải lên file .xlsx, .csv, .docx hoặc .pdf.';
            return redirect()->back()->withInput()->with('error', $hint);
        }

        try {
            if (in_array($ext, ['docx', 'pdf'], true)) {
                $parsed = $docService->parseDocumentFile($file->getRealPath(), $ext);
                $sourceType = $ext === 'docx' ? 'word' : 'pdf';
            } else {
                $parsed = $excelService->parseExamFile($file->getRealPath(), $ext);
                $sourceType = 'excel';
            }
        } catch (\Throwable $e) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Không thể đọc file tải lên: ' . $e->getMessage());
        }

        $examMeta = [
            'title' => $validated['title'],
            'category_id' => $validated['category_id'] ?? null,
            'duration' => (int) $validated['duration'],
            'passing_score' => (float) $validated['passing_score'],
            'description' => $validated['description'] ?? null,
            'allow_retake' => $request->boolean('allow_retake', true),
            'original_filename' => $file->getClientOriginalName(),
            'source_type' => $sourceType,
            'roadmap_step_id' => trim((string) $request->input('roadmap_step_id', '')) ?: null,
        ];

        $previewToken = Str::uuid()->toString();
        session()->put("assessment_import_preview.{$previewToken}", [
            'meta' => $examMeta,
            'questions' => $parsed['questions'],
            'summary' => $parsed['summary'],
        ]);

        $categories = QuestionCategory::orderBy('sort_order')->orderBy('name')->get();
        $selectedCategory = $examMeta['category_id']
            ? $categories->firstWhere('id', (int) $examMeta['category_id'])
            : null;
        $questionTypes = AssessmentDetail::QUESTION_TYPES;

        return view('assessments.import-preview', [
            'previewToken' => $previewToken,
            'meta' => $examMeta,
            'selectedCategory' => $selectedCategory,
            'questions' => $parsed['questions'],
            'errorsList' => $parsed['errors'],
            'warningsList' => $parsed['warnings'],
            'summary' => $parsed['summary'],
            'questionTypes' => $questionTypes,
        ]);
    }

    public function importConfirm(Request $request)
    {
        $token = (string) $request->input('preview_token');
        $payload = session()->get("assessment_import_preview.{$token}");

        if (!$payload || empty($payload['questions'])) {
            return redirect()->route('assessments.import.form')
                ->with('error', 'Phiên xem trước đã hết hạn hoặc không có câu hỏi hợp lệ. Vui lòng tải lại file Excel.');
        }

        $meta = $payload['meta'];
        $questions = $payload['questions'];
        $totalPoints = (float) ($payload['summary']['total_points'] ?? count($questions));

        DB::beginTransaction();
        try {
            // Map tên/slug danh mục hiện có
            $allCategories = QuestionCategory::all();
            $categoryLookup = [];
            foreach ($allCategories as $cat) {
                $categoryLookup[mb_strtolower(trim($cat->name), 'UTF-8')] = $cat->id;
                $categoryLookup[mb_strtolower(trim($cat->slug), 'UTF-8')] = $cat->id;
            }

            $sourceType = $meta['source_type'] ?? 'excel';
            $methodLabel = match ($sourceType) {
                'word' => 'Import Word (.docx)',
                'pdf' => 'Import PDF',
                default => 'Import Excel',
            };

            $assessment = Assessment::create([
                'title' => $meta['title'],
                'description' => $meta['description'],
                'type' => 'exam',
                'source' => $sourceType,
                'category_id' => $meta['category_id'] ?: null,
                'method' => $methodLabel,
                'quantity' => count($questions),
                'start_time' => null,
                'end_time' => null,
                'duration' => $meta['duration'],
                'allow_retake' => $meta['allow_retake'] ?? true,
                'location' => 'Online',
                'note' => 'Imported from ' . ($meta['original_filename'] ?? 'Excel'),
                'min_score' => 0,
                'min_performance' => $meta['passing_score'],
                'passing_score' => $meta['passing_score'],
                'total_points' => $totalPoints,
                'created_by' => $this->currentUserId(),
            ]);

            foreach ($questions as $idx => $q) {
                $catName = trim((string) ($q['category'] ?? ''));
                $qCatId = $meta['category_id'] ?: null;

                if ($catName !== '') {
                    $key = mb_strtolower($catName, 'UTF-8');
                    if (isset($categoryLookup[$key])) {
                        $qCatId = $categoryLookup[$key];
                    } else {
                        // Tự tạo danh mục mới nếu file Excel có danh mục chưa tồn tại
                        $slugBase = Str::slug($catName) ?: ('cat-' . Str::random(5));
                        $slug = $slugBase;
                        $suffix = 1;
                        while (QuestionCategory::where('slug', $slug)->exists()) {
                            $slug = $slugBase . '-' . $suffix++;
                        }
                        $newCat = QuestionCategory::create([
                            'name' => $catName,
                            'slug' => $slug,
                            'color' => '#2563eb',
                            'icon' => 'bi-tag',
                            'sort_order' => 99,
                        ]);
                        $categoryLookup[$key] = $newCat->id;
                        $categoryLookup[$slug] = $newCat->id;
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

            // Tự động gắn đề thi vào chặng lộ trình nếu người dùng đã chọn lúc Import
            if (!empty($meta['roadmap_step_id'])) {
                RoadmapStepAssessment::firstOrCreate([
                    'user_id' => $this->currentUserId(),
                    'roadmap_step_id' => $meta['roadmap_step_id'],
                    'assessment_id' => $assessment->id,
                ]);
            }

            DB::commit();
            session()->forget("assessment_import_preview.{$token}");

            if ($request->input('after_save') === 'do_now') {
                return redirect()->route('assessments.do', ['id' => $assessment->id, 'retake' => 1])
                    ->with('success', 'Đã nhập đề thi thành công (' . count($questions) . ' câu hỏi). Bắt đầu làm bài!');
            }

            return redirect()->route('assessments.index')
                ->with('success', 'Đã nhập đề thi "' . $assessment->title . '" thành công với ' . count($questions) . ' câu hỏi!');
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Import exam confirm error: ' . $e->getMessage());
            return redirect()->route('assessments.import.form')
                ->with('error', 'Có lỗi khi lưu đề thi: ' . $e->getMessage());
        }
    }

    // =========================================================================
    // 3. QUẢN LÝ DANH MỤC CÂU HỎI (QUESTION CATEGORIES)
    // =========================================================================
    public function categoriesIndex()
    {
        $categories = QuestionCategory::withCount(['assessments', 'questions'])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $questionTypes = AssessmentDetail::QUESTION_TYPES;
        $typeStats = AssessmentDetail::select('question_type', DB::raw('COUNT(*) as total'))
            ->groupBy('question_type')
            ->pluck('total', 'question_type')
            ->toArray();

        return view('assessments.categories', compact('categories', 'questionTypes', 'typeStats'));
    }

    public function categoryStore(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'description' => 'nullable|string|max:500',
            'color' => 'nullable|string|max:30',
            'icon' => 'nullable|string|max:60',
            'sort_order' => 'nullable|integer|min:0|max:999',
        ]);

        $slugBase = Str::slug($data['name']) ?: ('cat-' . Str::random(5));
        $slug = $slugBase;
        $i = 1;
        while (QuestionCategory::where('slug', $slug)->exists()) {
            $slug = $slugBase . '-' . $i++;
        }

        QuestionCategory::create([
            'name' => $data['name'],
            'slug' => $slug,
            'description' => $data['description'] ?? null,
            'color' => $data['color'] ?: '#2563eb',
            'icon' => $data['icon'] ?: 'bi-bookmark-star',
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ]);

        return redirect()->route('assessments.categories.index')
            ->with('success', 'Đã thêm danh mục câu hỏi "' . $data['name'] . '".');
    }

    public function categoryUpdate(Request $request, $id)
    {
        $category = QuestionCategory::findOrFail($id);
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'description' => 'nullable|string|max:500',
            'color' => 'nullable|string|max:30',
            'icon' => 'nullable|string|max:60',
            'sort_order' => 'nullable|integer|min:0|max:999',
        ]);

        $category->update([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'color' => $data['color'] ?: $category->color,
            'icon' => $data['icon'] ?: $category->icon,
            'sort_order' => (int) ($data['sort_order'] ?? $category->sort_order),
        ]);

        return redirect()->route('assessments.categories.index')
            ->with('success', 'Đã cập nhật danh mục "' . $category->name . '".');
    }

    public function categoryDestroy($id)
    {
        $category = QuestionCategory::findOrFail($id);
        $name = $category->name;
        $category->delete();

        return redirect()->route('assessments.categories.index')
            ->with('success', 'Đã xóa danh mục "' . $name . '".');
    }

    // =========================================================================
    // 4. TẠO ĐỀ THỦ CÔNG (GIỮ TƯƠNG THÍCH) & XÓA ĐỀ
    // =========================================================================
    public function store(Request $request)
    {
        try {
            $data = $request->validate([
                'topic' => 'required|string|max:255',
                'quantity' => 'required|integer|min:1',
                'from' => 'nullable|integer|min:1',
                'to' => 'nullable|integer|min:1',
                'duration' => 'required|integer|min:1',
                'method' => 'required|string|max:255',
                'level' => 'nullable|string|max:50',
                'difficulty' => 'nullable|string|max:50',
                'require_completion' => 'nullable|integer|min:0|max:100',
                'require_score' => 'nullable|integer|min:0|max:100',
                'start_time' => 'required|date',
                'end_time' => 'required|date|after_or_equal:start_time',
                'note' => 'nullable|string|max:1000',
            ]);
        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->errors())->withInput();
        }

        DB::beginTransaction();
        try {
            $topicMap = [
                'Từ vựng' => 'vocabulary',
                'Ngữ pháp' => 'grammar',
                'Hỗn hợp' => 'mixed',
            ];
            $type = $topicMap[$data['topic']] ?? 'mixed';

            $assessment = Assessment::create([
                'title' => $request->input('title') ?? ($data['topic'] . ' - ' . $data['method']),
                'type' => $type,
                'source' => 'manual',
                'method' => $data['method'],
                'quantity' => $data['quantity'],
                'start_time' => $data['start_time'],
                'end_time' => $data['end_time'],
                'duration' => $data['duration'],
                'allow_retake' => true,
                'note' => $data['note'] ?? null,
                'location' => $request->input('location') ?? 'Online',
                'min_score' => $data['require_score'] ?? 0,
                'min_performance' => $data['require_completion'] ?? 50,
                'passing_score' => $data['require_completion'] ?? 50,
                'total_points' => $data['quantity'],
                'created_by' => $this->currentUserId(),
            ]);

            $sortOrder = 1;
            switch ($type) {
                case 'vocabulary':
                    $query = Vocabulary::query();
                    if (!empty($data['from']) && !empty($data['to'])) {
                        $words = $query->whereBetween('id', [$data['from'], $data['to']])->inRandomOrder()->limit($data['quantity'])->get();
                    } else {
                        $words = $query->inRandomOrder()->limit($data['quantity'])->get();
                    }
                    foreach ($words as $word) {
                        AssessmentDetail::create([
                            'assessment_id' => $assessment->id,
                            'question_type' => AssessmentDetail::TYPE_FILL_BLANK,
                            'vocabulary_id' => $word->id,
                            'question' => "Nghĩa của từ '{$word->word}' là gì?",
                            'answer' => $word->meaning,
                            'skill' => 'vocabulary',
                            'point' => 1,
                            'sort_order' => $sortOrder++,
                        ]);
                    }
                    break;

                case 'grammar':
                    $grammars = Grammar::inRandomOrder()->limit($data['quantity'])->get();
                    foreach ($grammars as $grammar) {
                        AssessmentDetail::create([
                            'assessment_id' => $assessment->id,
                            'question_type' => AssessmentDetail::TYPE_FILL_BLANK,
                            'grammar_id' => $grammar->id,
                            'question' => $grammar->question,
                            'answer' => $grammar->answer,
                            'skill' => 'grammar',
                            'point' => 1,
                            'sort_order' => $sortOrder++,
                        ]);
                    }
                    break;

                case 'mixed':
                    $qty = (int) ceil($data['quantity'] / 2);
                    $words = Vocabulary::inRandomOrder()->limit($qty)->get();
                    foreach ($words as $word) {
                        AssessmentDetail::create([
                            'assessment_id' => $assessment->id,
                            'question_type' => AssessmentDetail::TYPE_FILL_BLANK,
                            'vocabulary_id' => $word->id,
                            'question' => "Nghĩa của từ '{$word->word}' là gì?",
                            'answer' => $word->meaning,
                            'skill' => 'vocabulary',
                            'point' => 1,
                            'sort_order' => $sortOrder++,
                        ]);
                    }
                    $grammars = Grammar::inRandomOrder()->limit($qty)->get();
                    foreach ($grammars as $grammar) {
                        AssessmentDetail::create([
                            'assessment_id' => $assessment->id,
                            'question_type' => AssessmentDetail::TYPE_FILL_BLANK,
                            'grammar_id' => $grammar->id,
                            'question' => $grammar->question,
                            'answer' => $grammar->answer,
                            'skill' => 'grammar',
                            'point' => 1,
                            'sort_order' => $sortOrder++,
                        ]);
                    }
                    break;
            }

            DB::commit();
            return redirect()->route('assessments.do', $assessment->id)
                ->with('success', 'Tạo buổi đánh giá thành công.');
        } catch (\Throwable $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Có lỗi xảy ra khi tạo đề: ' . $e->getMessage());
        }
    }

    public function destroy($id)
    {
        $assessment = Assessment::findOrFail($id);
        $title = $assessment->title;
        $assessment->delete();

        return redirect()->route('assessments.index')
            ->with('success', 'Đã xóa đề thi "' . $title . '".');
    }

    public function show($id)
    {
        $assessment = Assessment::with(['category', 'details.category'])->findOrFail($id);

        return response()->json([
            'message' => 'Lấy đề thi thành công',
            'assessment' => [
                'id' => $assessment->id,
                'title' => $assessment->title,
                'type' => $assessment->type,
                'source' => $assessment->source,
                'duration' => $assessment->duration,
                'questions' => $assessment->details->map(function ($detail) {
                    return [
                        'id' => $detail->id,
                        'question_type' => $detail->question_type,
                        'section_title' => $detail->section_title,
                        'question' => $detail->question,
                        'options' => $detail->options,
                        'point' => $detail->point,
                        'skill' => $detail->skill,
                    ];
                }),
            ],
        ]);
    }

    // =========================================================================
    // 5. GIAO DIỆN LÀM BÀI THI & LÀM LẠI ĐỀ THI (FULL / WRONG_ONLY)
    // =========================================================================
    public function doExam(Request $request, $id)
    {
        $assessment = Assessment::with(['category', 'details.category'])->findOrFail($id);
        $userId = $this->currentUserId();

        if ($assessment->details->isEmpty()) {
            return redirect()->route('assessments.index')
                ->with('error', 'Đề thi này chưa có câu hỏi nào.');
        }

        $retake = $request->boolean('retake', false);
        $mode = $request->query('mode', 'full');
        if (!in_array($mode, ['full', 'wrong_only'], true)) {
            $mode = 'full';
        }

        // Tìm lượt thi đang dang dở (nếu không bấm làm lại mới)
        $attempt = null;
        if (!$retake && $mode === 'full') {
            $attempt = UserAssessment::where('user_id', $userId)
                ->where('assessment_id', $assessment->id)
                ->where('status', 'in_progress')
                ->orderByDesc('id')
                ->first();
        }

        if (!$attempt) {
            $questionIds = $assessment->details->pluck('id')->all();

            if ($mode === 'wrong_only') {
                $lastCompleted = UserAssessment::where('user_id', $userId)
                    ->where('assessment_id', $assessment->id)
                    ->where('status', 'completed')
                    ->orderByDesc('id')
                    ->first();

                if ($lastCompleted) {
                    $wrongIds = Result::where('user_assessment_id', $lastCompleted->id)
                        ->where('is_correct', false)
                        ->pluck('assessment_detail_id')
                        ->all();

                    if (!empty($wrongIds)) {
                        $questionIds = array_values(array_intersect($questionIds, $wrongIds));
                    } else {
                        return redirect()->route('assessments.result', ['id' => $assessment->id, 'attempt' => $lastCompleted->id])
                            ->with('success', 'Bạn đã làm đúng tất cả các câu ở lần thi trước!');
                    }
                } else {
                    $mode = 'full';
                }
            }

            $nextAttemptNumber = ((int) UserAssessment::where('user_id', $userId)
                ->where('assessment_id', $assessment->id)
                ->max('attempt_number')) + 1;

            $selectedDetails = $assessment->details->whereIn('id', $questionIds)->values();

            $attempt = UserAssessment::create([
                'user_id' => $userId,
                'assessment_id' => $assessment->id,
                'attempt_number' => $nextAttemptNumber,
                'mode' => $mode,
                'question_ids' => $questionIds,
                'total_questions' => $selectedDetails->count(),
                'max_points' => round((float) $selectedDetails->sum('point'), 2),
                'status' => 'in_progress',
                'started_at' => now(),
            ]);
        }

        // Lọc câu hỏi theo lượt thi hiện tại
        $activeIds = is_array($attempt->question_ids) && !empty($attempt->question_ids)
            ? $attempt->question_ids
            : $assessment->details->pluck('id')->all();

        $questions = $assessment->details->whereIn('id', $activeIds)->values();

        // Nhóm câu hỏi theo Section & Reading Passage
        $sections = $this->groupQuestionsForDisplay($questions);

        $durationMinutes = max(1, (int) ($assessment->duration ?: 30));
        $endTime = ($attempt->started_at ?? now())->copy()->addMinutes($durationMinutes);
        $remainingSeconds = max(0, $endTime->timestamp - now()->timestamp);
        if ($remainingSeconds === 0 && $attempt->status === 'in_progress') {
            // Nếu user quay lại sau thời gian dài của phiên cũ, cho đủ thời lượng
            $remainingSeconds = $durationMinutes * 60;
        }

        $questionTypes = AssessmentDetail::QUESTION_TYPES;

        return view('assessments.do', compact(
            'assessment',
            'attempt',
            'questions',
            'sections',
            'endTime',
            'remainingSeconds',
            'questionTypes'
        ));
    }

    /**
     * Group ordered questions into sections, and inside each section group consecutive
     * reading_group questions sharing the same passage_group into a 2-column block.
     */
    private function groupQuestionsForDisplay($questions): array
    {
        $sections = [];
        $globalIndex = 1;

        foreach ($questions as $q) {
            $secTitle = trim((string) ($q->section_title ?: 'Phần chung'));
            if (!isset($sections[$secTitle])) {
                $sections[$secTitle] = [
                    'title' => $secTitle,
                    'blocks' => [],
                ];
            }

            $q->display_index = $globalIndex++;

            if ($q->question_type === AssessmentDetail::TYPE_READING_GROUP && !empty($q->passage_group)) {
                $groupKey = 'reading_' . $q->passage_group;
                if (!isset($sections[$secTitle]['blocks'][$groupKey])) {
                    $sections[$secTitle]['blocks'][$groupKey] = [
                        'type' => 'reading_group',
                        'passage_group' => $q->passage_group,
                        'passage_content' => $q->passage_content,
                        'questions' => [],
                    ];
                }
                if (empty($sections[$secTitle]['blocks'][$groupKey]['passage_content']) && !empty($q->passage_content)) {
                    $sections[$secTitle]['blocks'][$groupKey]['passage_content'] = $q->passage_content;
                }
                $sections[$secTitle]['blocks'][$groupKey]['questions'][] = $q;
            } else {
                $sections[$secTitle]['blocks']['q_' . $q->id] = [
                    'type' => 'single',
                    'question' => $q,
                ];
            }
        }

        return array_values($sections);
    }

    // =========================================================================
    // 6. NỘP BÀI & CHẤM ĐIỂM TỰ ĐỘNG + TỰ CHẤM TỰ LUẬN
    // =========================================================================
    public function submit(Request $request, $id, AssessmentGradingService $gradingService)
    {
        $assessment = Assessment::with('details')->findOrFail($id);
        $userId = $this->currentUserId();
        $answers = $request->input('answers', []);
        $attemptId = $request->input('attempt_id');

        DB::beginTransaction();
        try {
            $attempt = null;
            if ($attemptId) {
                $attempt = UserAssessment::where('id', $attemptId)
                    ->where('user_id', $userId)
                    ->where('assessment_id', $assessment->id)
                    ->first();
            }

            if (!$attempt) {
                $nextNum = ((int) UserAssessment::where('user_id', $userId)
                    ->where('assessment_id', $assessment->id)
                    ->max('attempt_number')) + 1;

                $attempt = UserAssessment::create([
                    'user_id' => $userId,
                    'assessment_id' => $assessment->id,
                    'attempt_number' => $nextNum,
                    'mode' => 'full',
                    'question_ids' => $assessment->details->pluck('id')->all(),
                    'status' => 'in_progress',
                    'started_at' => now(),
                ]);
            }

            if ($attempt->status === 'completed') {
                DB::rollBack();
                return redirect()->route('assessments.result', ['id' => $assessment->id, 'attempt' => $attempt->id])
                    ->with('info', 'Lượt thi này đã được nộp trước đó.');
            }

            $activeIds = is_array($attempt->question_ids) && !empty($attempt->question_ids)
                ? $attempt->question_ids
                : $assessment->details->pluck('id')->all();

            $questions = $assessment->details->whereIn('id', $activeIds)->values();

            // Xóa kết quả cũ của riêng attempt này (nếu có)
            Result::where('user_assessment_id', $attempt->id)->delete();

            foreach ($questions as $detail) {
                $rawAnswer = $answers[$detail->id] ?? null;
                $graded = $gradingService->gradeQuestion($detail, $rawAnswer);

                Result::create([
                    'user_id' => $userId,
                    'user_assessment_id' => $attempt->id,
                    'assessment_id' => $assessment->id,
                    'assessment_detail_id' => $detail->id,
                    'user_answer' => $graded['serialized_answer'],
                    'is_correct' => $graded['is_correct'],
                    'earned_point' => $graded['earned_point'],
                    'is_graded' => $graded['is_graded'],
                ]);
            }

            $finishedAt = now();
            $startedAt = $attempt->started_at ?? $finishedAt;
            $durationSeconds = max(1, $finishedAt->diffInSeconds($startedAt));

            $attempt->update([
                'finished_at' => $finishedAt,
                'duration_seconds' => $durationSeconds,
                'status' => 'completed',
            ]);

            $gradingService->recalculateAttempt($attempt);

            DB::commit();

            return redirect()->route('assessments.result', ['id' => $assessment->id, 'attempt' => $attempt->id])
                ->with('success', 'Đã nộp bài và chấm điểm hoàn tất!');
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Submit assessment error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Có lỗi xảy ra khi nộp bài: ' . $e->getMessage());
        }
    }

    public function selfGrade(Request $request, $attemptId, AssessmentGradingService $gradingService)
    {
        $userId = $this->currentUserId();
        $attempt = UserAssessment::with(['assessment', 'results.detail'])
            ->where('id', $attemptId)
            ->where('user_id', $userId)
            ->firstOrFail();

        $grades = $request->input('grades', []);
        $notes = $request->input('notes', []);

        DB::beginTransaction();
        try {
            foreach ($attempt->results as $res) {
                if (($res->detail->question_type ?? '') !== AssessmentDetail::TYPE_ESSAY) {
                    continue;
                }
                if (!array_key_exists($res->id, $grades)) {
                    continue;
                }

                $maxPt = (float) ($res->detail->point ?? 1);
                $given = max(0.0, min($maxPt, (float) $grades[$res->id]));

                $res->update([
                    'earned_point' => round($given, 2),
                    'is_correct' => $given >= ($maxPt * 0.5),
                    'is_graded' => true,
                    'self_note' => trim((string) ($notes[$res->id] ?? '')) ?: null,
                ]);
            }

            $gradingService->recalculateAttempt($attempt);
            DB::commit();

            return redirect()->route('assessments.result', [
                'id' => $attempt->assessment_id,
                'attempt' => $attempt->id,
            ])->with('success', 'Đã lưu điểm tự chấm tự luận và cập nhật tổng điểm!');
        } catch (\Throwable $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Không thể lưu điểm tự chấm: ' . $e->getMessage());
        }
    }

    // =========================================================================
    // 7. XEM KẾT QUẢ CHI TIẾT & LỊCH SỬ CÁC LẦN THI
    // =========================================================================
    public function result(Request $request, $id)
    {
        $assessment = Assessment::with(['category', 'details.category'])->findOrFail($id);
        $userId = $this->currentUserId();

        $attemptId = $request->query('attempt');
        if ($attemptId) {
            $attempt = UserAssessment::with(['results.detail.category'])
                ->where('id', $attemptId)
                ->where('assessment_id', $assessment->id)
                ->where('user_id', $userId)
                ->firstOrFail();
        } else {
            $attempt = UserAssessment::with(['results.detail.category'])
                ->where('assessment_id', $assessment->id)
                ->where('user_id', $userId)
                ->where('status', 'completed')
                ->orderByDesc('attempt_number')
                ->orderByDesc('id')
                ->first();
        }

        if (!$attempt) {
            return redirect()->route('assessments.do', $assessment->id)
                ->with('info', 'Bạn chưa hoàn thành lượt thi nào cho đề này.');
        }

        // Các lượt thi khác của cùng đề này để chuyển nhanh
        $allAttempts = UserAssessment::where('assessment_id', $assessment->id)
            ->where('user_id', $userId)
            ->where('status', 'completed')
            ->orderByDesc('attempt_number')
            ->orderByDesc('id')
            ->get();

        // Map kết quả theo assessment_detail_id
        $resultsByDetail = $attempt->results->keyBy('assessment_detail_id');

        $activeIds = is_array($attempt->question_ids) && !empty($attempt->question_ids)
            ? $attempt->question_ids
            : $assessment->details->pluck('id')->all();

        $questions = $assessment->details->whereIn('id', $activeIds)->values();

        // Tính thống kê theo danh mục / kỹ năng
        $categoryBreakdown = [];
        $pendingEssayCount = 0;
        foreach ($questions as $q) {
            $res = $resultsByDetail->get($q->id);
            $catLabel = $q->category->name ?? ($q->skill ?: 'Tổng hợp');
            if (!isset($categoryBreakdown[$catLabel])) {
                $categoryBreakdown[$catLabel] = ['total' => 0, 'correct' => 0, 'wrong' => 0, 'blank' => 0];
            }
            $categoryBreakdown[$catLabel]['total']++;
            if (!$res || $res->user_answer === null || trim((string) $res->user_answer) === '') {
                $categoryBreakdown[$catLabel]['blank']++;
            } elseif ($res->is_correct) {
                $categoryBreakdown[$catLabel]['correct']++;
            } else {
                $categoryBreakdown[$catLabel]['wrong']++;
            }

            if ($q->question_type === AssessmentDetail::TYPE_ESSAY && $res && !$res->is_graded) {
                $pendingEssayCount++;
            }
        }

        $total = $questions->count();
        $correctCount = (int) $attempt->correct_count;
        $wrongCount = (int) $attempt->wrong_count;
        $blankCount = (int) $attempt->blank_count;
        $correctPercent = round((float) $attempt->percentage, 1);
        $score = $correctCount;
        $actualDuration = $attempt->duration_formatted;
        $questionTypes = AssessmentDetail::QUESTION_TYPES;

        return view('assessments.result', compact(
            'assessment',
            'attempt',
            'allAttempts',
            'questions',
            'resultsByDetail',
            'categoryBreakdown',
            'pendingEssayCount',
            'score',
            'total',
            'correctCount',
            'wrongCount',
            'blankCount',
            'correctPercent',
            'actualDuration',
            'questionTypes'
        ));
    }

    public function examHistory($id)
    {
        $assessment = Assessment::with(['category', 'details.category'])->findOrFail($id);
        $userId = $this->currentUserId();

        $attempts = UserAssessment::where('assessment_id', $assessment->id)
            ->where('user_id', $userId)
            ->where('status', 'completed')
            ->orderBy('attempt_number')
            ->orderBy('id')
            ->get();

        // Tính delta % so với lần thi ngay trước đó
        $prevPct = null;
        foreach ($attempts as $att) {
            $att->delta_percent = $prevPct !== null ? round((float) $att->percentage - $prevPct, 1) : null;
            $prevPct = (float) $att->percentage;
        }

        $attemptsDesc = $attempts->reverse()->values();

        // Thống kê các câu hay sai nhất của đề này
        $mostMissed = Result::select(
            'assessment_detail_id',
            DB::raw('COUNT(*) as total_tries'),
            DB::raw('SUM(CASE WHEN is_correct = 0 THEN 1 ELSE 0 END) as wrong_tries')
        )
            ->where('assessment_id', $assessment->id)
            ->where('user_id', $userId)
            ->whereNotNull('user_assessment_id')
            ->groupBy('assessment_detail_id')
            ->havingRaw('SUM(CASE WHEN is_correct = 0 THEN 1 ELSE 0 END) > 0')
            ->orderByDesc('wrong_tries')
            ->limit(10)
            ->get();

        $detailsMap = $assessment->details->keyBy('id');
        foreach ($mostMissed as $item) {
            $item->detail = $detailsMap->get($item->assessment_detail_id);
        }

        $totalSecs = (int) $attempts->sum('duration_seconds');
        $avgSecs = $attempts->count() > 0 ? (int) round($totalSecs / $attempts->count()) : 0;

        $stats = [
            'total_attempts' => $attempts->count(),
            'best_percent' => $attempts->count() > 0 ? round((float) $attempts->max('percentage'), 1) : 0,
            'avg_percent' => $attempts->count() > 0 ? round((float) $attempts->avg('percentage'), 1) : 0,
            'latest_percent' => $attempts->count() > 0 ? round((float) $attempts->last()->percentage, 1) : 0,
            'passed_count' => $attempts->where('is_passed', true)->count(),
            'total_duration_formatted' => UserAssessment::formatSeconds($totalSecs),
            'avg_duration_formatted' => UserAssessment::formatSeconds($avgSecs),
        ];

        return view('assessments.history', compact('assessment', 'attempts', 'attemptsDesc', 'mostMissed', 'stats'));
    }

    public function allHistory(Request $request)
    {
        $userId = $this->currentUserId();
        $assessmentId = $request->query('assessment_id');

        $query = UserAssessment::with(['assessment.category'])
            ->where('user_id', $userId)
            ->where('status', 'completed');

        if (!empty($assessmentId)) {
            $query->where('assessment_id', $assessmentId);
        }

        $attempts = $query->orderByDesc('finished_at')->orderByDesc('id')->get();
        $exams = Assessment::orderBy('title')->get(['id', 'title']);

        $totalSecs = (int) $attempts->sum('duration_seconds');
        $avgSecs = $attempts->count() > 0 ? (int) round($totalSecs / $attempts->count()) : 0;

        $stats = [
            'total_attempts' => $attempts->count(),
            'unique_exams' => $attempts->pluck('assessment_id')->unique()->count(),
            'avg_percent' => $attempts->count() > 0 ? round((float) $attempts->avg('percentage'), 1) : 0,
            'best_percent' => $attempts->count() > 0 ? round((float) $attempts->max('percentage'), 1) : 0,
            'passed_count' => $attempts->where('is_passed', true)->count(),
            'total_duration_formatted' => UserAssessment::formatSeconds($totalSecs),
            'avg_duration_formatted' => UserAssessment::formatSeconds($avgSecs),
        ];

        return view('assessments.all-history', compact('attempts', 'exams', 'assessmentId', 'stats'));
    }

    // =========================================================================
    // 8. SUMMARY & EXPORT PDF (GIỮ TƯƠNG THÍCH)
    // =========================================================================
    public function summary($id)
    {
        return redirect()->route('assessments.history.exam', $id);
    }

    public function exportResult($id)
    {
        $assessment = Assessment::with(['details.results'])->findOrFail($id);

        $pdf = Pdf::loadView('assessments.result-pdf', compact('assessment'))
            ->setPaper('a4', 'portrait');

        return $pdf->download('ket-qua-bai-thi-' . $assessment->id . '.pdf');
    }

    // =========================================================================
    // 9. LIÊN KẾT ĐỀ THI VỚI LỘ TRÌNH HỌC (/roadmap <-> /assessments)
    // =========================================================================
    public function attachToRoadmap(Request $request)
    {
        $data = $request->validate([
            'roadmap_step_id' => 'required|string|max:80',
            'assessment_id' => 'required|exists:assessments,id',
        ]);

        $userId = $this->currentUserId();

        RoadmapStepAssessment::firstOrCreate([
            'user_id' => $userId,
            'roadmap_step_id' => $data['roadmap_step_id'],
            'assessment_id' => (int) $data['assessment_id'],
        ]);

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => 'Đã gắn đề thi vào chặng lộ trình.']);
        }

        return redirect()->back()->with('success', 'Đã gắn đề thi vào chặng lộ trình!');
    }

    public function detachFromRoadmap(Request $request)
    {
        $data = $request->validate([
            'roadmap_step_id' => 'required|string|max:80',
            'assessment_id' => 'required|integer',
        ]);

        $userId = $this->currentUserId();

        RoadmapStepAssessment::where('user_id', $userId)
            ->where('roadmap_step_id', $data['roadmap_step_id'])
            ->where('assessment_id', (int) $data['assessment_id'])
            ->delete();

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => 'Đã gỡ đề thi khỏi chặng lộ trình.']);
        }

        return redirect()->back()->with('success', 'Đã gỡ đề thi khỏi chặng lộ trình.');
    }
}
