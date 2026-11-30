<?php

namespace App\Http\Controllers\Grammar;

use App\Http\Controllers\Controller;
use App\Models\Grammar\GrammarLesson;
use App\Models\Grammar\GrammarLessonProgress;
use App\Models\Grammar\GrammarLessonVersion;
use App\Models\Grammar\GrammarReview;
use App\Models\Grammar\GrammarSectionReview;
use App\Models\Grammar\GrammarTopic;
use App\Services\Grammar\GrammarDiffService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class GrammarLessonController extends Controller
{
    public function __construct(private GrammarDiffService $diffService)
    {
    }

    /**
     * Check whether the current authenticated user is an Admin.
     */
    private function isCurrentUserAdmin(): bool
    {
        $user = Auth::user();
        if (!$user) {
            return false;
        }
        return (method_exists($user, 'isAdmin') && $user->isAdmin())
            || (($user->role ?? null) === 'admin');
    }

    /**
     * Show a detailed view of a lesson for students.
     */
    public function show($id)
    {
        $lesson = GrammarLesson::with(['topic.category', 'reviews', 'studyLogs', 'sectionReviews', 'progress', 'customReviewMethods'])->findOrFail($id);

        foreach ($lesson->sectionReviews as $sec) {
            if ($sec->review_score >= $lesson->passing_score && $sec->status !== 'Đạt') {
                $sec->status = 'Đạt';
                $sec->save();
            }
        }

        $prevLesson = GrammarLesson::where('topic_id', $lesson->topic_id)
            ->where('order', '<', $lesson->order)
            ->orderBy('order', 'desc')
            ->first();

        if (!$prevLesson) {
            $prevTopic = GrammarTopic::where('category_id', $lesson->topic->category_id)
                ->where('order', '<', $lesson->topic->order)
                ->orderBy('order', 'desc')
                ->first();
            if ($prevTopic) {
                $prevLesson = GrammarLesson::where('topic_id', $prevTopic->id)
                    ->orderBy('order', 'desc')
                    ->first();
            }
        }

        $nextLesson = GrammarLesson::where('topic_id', $lesson->topic_id)
            ->where('order', '>', $lesson->order)
            ->orderBy('order', 'asc')
            ->first();

        if (!$nextLesson) {
            $nextTopic = GrammarTopic::where('category_id', $lesson->topic->category_id)
                ->where('order', '>', $lesson->topic->order)
                ->orderBy('order', 'asc')
                ->first();
            if ($nextTopic) {
                $nextLesson = GrammarLesson::where('topic_id', $nextTopic->id)
                    ->orderBy('order', 'asc')
                    ->first();
            }
        }

        // --- Version Resolution & Strict Role-based History ---
        $user = Auth::user();
        $userId = $user ? $user->id : null;
        $isAdminUser = $this->isCurrentUserAdmin();

        $currentUserVersion = $userId
            ? GrammarLessonVersion::where('lesson_id', $lesson->id)
                ->where('role_type', 'user')
                ->where('user_id', $userId)
                ->where('is_current', true)
                ->latest('id')
                ->first()
            : null;

        $currentAdminVersion = GrammarLessonVersion::where('lesson_id', $lesson->id)
            ->where('role_type', 'admin')
            ->where('is_current', true)
            ->latest('id')
            ->first();

        // Only Admin can view Admin version history
        $adminVersions = $isAdminUser
            ? GrammarLessonVersion::with('user')
                ->where('lesson_id', $lesson->id)
                ->where('role_type', 'admin')
                ->orderByDesc('version_number')
                ->get()
            : collect();

        $userVersions = $userId
            ? GrammarLessonVersion::where('lesson_id', $lesson->id)
                ->where('role_type', 'user')
                ->where('user_id', $userId)
                ->orderByDesc('version_number')
                ->get()
            : collect();

        $effectiveLesson = clone $lesson;
        if ($currentUserVersion) {
            $effectiveLesson->content = $currentUserVersion->content;
            $activeVersionMeta = [
                'source' => 'user',
                'label' => 'Bản cá nhân v' . $currentUserVersion->version_number,
                'version_number' => $currentUserVersion->version_number,
                'updated_at' => $currentUserVersion->created_at,
                'change_note' => $currentUserVersion->change_note,
            ];
        } else {
            $adminVerNum = $currentAdminVersion ? $currentAdminVersion->version_number : 1;
            $activeVersionMeta = [
                'source' => 'admin',
                'label' => $isAdminUser ? ('Bản gốc Admin v' . $adminVerNum) : 'Bản chuẩn Admin',
                'version_number' => $adminVerNum,
                'updated_at' => $currentAdminVersion ? $currentAdminVersion->created_at : $lesson->updated_at,
                'change_note' => $currentAdminVersion ? $currentAdminVersion->change_note : null,
            ];
        }

        $sections = $this->diffService->getNormalizedSections($effectiveLesson);
        $isHtmlFormat = ($sections !== null);
        if ($isHtmlFormat) {
            $content = null;
            $examples = [];
        } else {
            $content = json_decode($effectiveLesson->content, true);
            $examples = json_decode($lesson->example, true) ?? [];
        }

        $completionCriteria = $lesson->evaluateCompletionCriteria();
        $isCompleted = $completionCriteria['is_passed'];

        return view('grammars.lesson-detail', compact(
            'lesson',
            'content',
            'examples',
            'prevLesson',
            'nextLesson',
            'isHtmlFormat',
            'sections',
            'isCompleted',
            'completionCriteria',
            'isAdminUser',
            'activeVersionMeta',
            'adminVersions',
            'userVersions'
        ));
    }

    /**
     * Show form to create a new lesson (Admin).
     */
    public function create()
    {
        $topics = GrammarTopic::with('category')->get();
        return view('grammars.admin.lessons.create', compact('topics'));
    }

    /**
     * Store a newly created lesson (Admin).
     */
    public function store(Request $request)
    {
        $request->validate([
            'topic_id' => 'required|exists:grammar_topics,id',
            'title' => 'required|string|max:255',
            'formula_affirmative' => 'required|string',
            'formula_negative' => 'required|string',
            'formula_question' => 'required|string',
            'usage_text' => 'required|string',
            'order' => 'nullable|integer',
            'formula_study_time' => 'nullable|integer|min:0',
            'formula_min_review_time' => 'nullable|integer|min:0',
            'usage_study_time' => 'nullable|integer|min:0',
            'usage_min_review_time' => 'nullable|integer|min:0',
            'example_study_time' => 'nullable|integer|min:0',
            'example_min_review_time' => 'nullable|integer|min:0',
            'passing_score' => 'nullable|integer|min:0|max:100',
        ]);

        $lesson = new GrammarLesson();
        $lesson->topic_id = $request->topic_id;
        $lesson->title = $request->title;
        $lesson->order = $request->order ?? 0;
        $lesson->formula_study_time = $request->formula_study_time ?? 15;
        $lesson->formula_min_review_time = $request->formula_min_review_time ?? 10;
        $lesson->usage_study_time = $request->usage_study_time ?? 20;
        $lesson->usage_min_review_time = $request->usage_min_review_time ?? 15;
        $lesson->example_study_time = $request->example_study_time ?? 10;
        $lesson->example_min_review_time = $request->example_min_review_time ?? 10;
        $lesson->passing_score = $request->passing_score ?? 80;

        $content = [
            'formula' => [
                'affirmative' => $request->formula_affirmative,
                'negative' => $request->formula_negative,
                'question' => $request->formula_question,
            ],
            'usage' => array_values(array_filter(array_map('trim', explode("\n", str_replace("\r", "", $request->usage_text)))))
        ];
        $lesson->content = json_encode($content, JSON_UNESCAPED_UNICODE);

        $examples = [];
        $sentences = $request->input('ex_sentence', []);
        $notes = $request->input('ex_note', []);
        foreach ($sentences as $index => $sentence) {
            if (!empty(trim($sentence))) {
                $examples[] = [
                    'sentence' => trim($sentence),
                    'note' => trim($notes[$index] ?? '')
                ];
            }
        }
        $lesson->example = json_encode($examples, JSON_UNESCAPED_UNICODE);

        $lesson->save();

        return redirect()->route('grammar.admin.index')->with('success', 'Bài học đã được thêm thành công!');
    }

    /**
     * Show form to edit an existing lesson (Admin).
     */
    public function edit($id)
    {
        $lesson = GrammarLesson::findOrFail($id);
        $topics = GrammarTopic::with('category')->get();
        $content = json_decode($lesson->content, true) ?? [];
        $examples = json_decode($lesson->example, true) ?? [];

        return view('grammars.admin.lessons.edit', compact('lesson', 'topics', 'content', 'examples'));
    }

    /**
     * Update the lesson in database (Admin).
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'topic_id' => 'required|exists:grammar_topics,id',
            'title' => 'required|string|max:255',
            'formula_affirmative' => 'required|string',
            'formula_negative' => 'required|string',
            'formula_question' => 'required|string',
            'usage_text' => 'required|string',
            'order' => 'nullable|integer',
            'formula_study_time' => 'nullable|integer|min:0',
            'formula_min_review_time' => 'nullable|integer|min:0',
            'usage_study_time' => 'nullable|integer|min:0',
            'usage_min_review_time' => 'nullable|integer|min:0',
            'example_study_time' => 'nullable|integer|min:0',
            'example_min_review_time' => 'nullable|integer|min:0',
            'passing_score' => 'nullable|integer|min:0|max:100',
        ]);

        $lesson = GrammarLesson::findOrFail($id);
        $lesson->topic_id = $request->topic_id;
        $lesson->title = $request->title;
        $lesson->order = $request->order ?? 0;
        $lesson->formula_study_time = $request->formula_study_time ?? 15;
        $lesson->formula_min_review_time = $request->formula_min_review_time ?? 10;
        $lesson->usage_study_time = $request->usage_study_time ?? 20;
        $lesson->usage_min_review_time = $request->usage_min_review_time ?? 15;
        $lesson->example_study_time = $request->example_study_time ?? 10;
        $lesson->example_min_review_time = $request->example_min_review_time ?? 10;
        $lesson->passing_score = $request->passing_score ?? 80;

        $content = [
            'formula' => [
                'affirmative' => $request->formula_affirmative,
                'negative' => $request->formula_negative,
                'question' => $request->formula_question,
            ],
            'usage' => array_values(array_filter(array_map('trim', explode("\n", str_replace("\r", "", $request->usage_text)))))
        ];
        $lesson->content = json_encode($content, JSON_UNESCAPED_UNICODE);

        $examples = [];
        $sentences = $request->input('ex_sentence', []);
        $notes = $request->input('ex_note', []);
        foreach ($sentences as $index => $sentence) {
            if (!empty(trim($sentence))) {
                $examples[] = [
                    'sentence' => trim($sentence),
                    'note' => trim($notes[$index] ?? '')
                ];
            }
        }
        $lesson->example = json_encode($examples, JSON_UNESCAPED_UNICODE);

        $lesson->save();

        return redirect()->route('grammar.admin.index')->with('success', 'Bài học đã được cập nhật thành công!');
    }

    /**
     * Delete the lesson (Admin).
     */
    public function destroy($id)
    {
        $lesson = GrammarLesson::findOrFail($id);
        $lesson->delete();

        return redirect()->route('grammar.admin.index')->with('success', 'Bài học đã được xóa thành công!');
    }

    /**
     * Save or update the learning progress for a specific knowledge key of a lesson.
     */
    public function saveProgress(Request $request, $id)
    {
        $request->validate([
            'knowledge_key' => 'required|string',
            'learned_date' => 'nullable|date',
            'note' => 'nullable|string',
        ]);

        $lesson = GrammarLesson::findOrFail($id);
        $learnedDate = $request->input('learned_date') ?: date('Y-m-d');

        $progress = GrammarLessonProgress::updateOrCreate(
            [
                'lesson_id' => $lesson->id,
                'knowledge_key' => $request->input('knowledge_key'),
            ],
            [
                'learned_date' => $learnedDate,
                'note' => $request->input('note'),
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Đã đánh dấu phần kiến thức này là đã học.',
            'progress' => [
                'knowledge_key' => $progress->knowledge_key,
                'learned_date' => $progress->learned_date->format('d/m/Y'),
                'note' => $progress->note,
            ]
        ]);
    }

    /**
     * Delete the learning progress for a specific knowledge key of a lesson.
     */
    public function deleteProgress(Request $request, $id)
    {
        $request->validate([
            'knowledge_key' => 'required|string',
        ]);

        $lesson = GrammarLesson::findOrFail($id);

        GrammarLessonProgress::where('lesson_id', $lesson->id)
            ->where('knowledge_key', $request->input('knowledge_key'))
            ->delete();

        return response()->json([
            'success' => true,
            'message' => 'Đã xóa tiến trình học của phần kiến thức này.'
        ]);
    }

    /**
     * Reset all learning progress and reviews for a lesson.
     */
    public function resetProgress($id)
    {
        $lesson = GrammarLesson::findOrFail($id);

        GrammarLessonProgress::where('lesson_id', $lesson->id)->delete();
        GrammarReview::where('lesson_id', $lesson->id)->delete();
        GrammarSectionReview::where('lesson_id', $lesson->id)->delete();

        return response()->json([
            'success' => true,
            'message' => 'Đã reset toàn bộ tiến trình và lịch sử ôn tập của bài học này về 0%.'
        ]);
    }

    /**
     * Save HTML/Sections content edited inline with version history & role-based permissions.
     * - Admin with save_as_admin=true: updates Admin base (grammar_lessons.content) and logs an 'admin' version.
     * - Student (or Admin saving personal copy): logs a 'user' version scoped to their user_id.
     */
    public function saveHtmlContent(Request $request, $id)
    {
        $request->validate([
            'html_content' => 'required|string',
            'change_note' => 'nullable|string|max:255',
            'save_as_admin' => 'nullable|boolean',
        ]);

        $lesson = GrammarLesson::findOrFail($id);
        $user = Auth::user();
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Vui lòng đăng nhập để lưu phiên bản chỉnh sửa giáo trình.',
            ], 401);
        }

        $isAdminUser = $this->isCurrentUserAdmin();
        $saveAsAdmin = $request->boolean('save_as_admin');

        if ($saveAsAdmin && !$isAdminUser) {
            return response()->json([
                'success' => false,
                'message' => 'Chỉ tài khoản Admin mới có quyền chỉnh sửa Bản gốc Admin.',
            ], 403);
        }

        $cleanContent = preg_replace('/<script\b[^>]*>(.*?)<\/script>/is', '', (string) $request->input('html_content'));
        $changeNote = trim((string) $request->input('change_note', ''));

        if ($saveAsAdmin) {
            // Ensure initial Admin v1 snapshot exists before overwriting base content
            $hasAdminHistory = GrammarLessonVersion::where('lesson_id', $lesson->id)
                ->where('role_type', 'admin')
                ->exists();

            if (!$hasAdminHistory && !empty($lesson->content)) {
                GrammarLessonVersion::create([
                    'lesson_id' => $lesson->id,
                    'user_id' => $user->id,
                    'version_number' => 1,
                    'role_type' => 'admin',
                    'content' => $lesson->content,
                    'change_note' => 'Bản gốc Admin ban đầu',
                    'is_current' => false,
                ]);
            }

            GrammarLessonVersion::where('lesson_id', $lesson->id)
                ->where('role_type', 'admin')
                ->update(['is_current' => false]);

            $nextAdminVer = (int) GrammarLessonVersion::where('lesson_id', $lesson->id)
                ->where('role_type', 'admin')
                ->max('version_number') + 1;

            $lesson->content = $cleanContent;
            $lesson->save();

            GrammarLessonVersion::create([
                'lesson_id' => $lesson->id,
                'user_id' => $user->id,
                'version_number' => $nextAdminVer,
                'role_type' => 'admin',
                'content' => $cleanContent,
                'change_note' => $changeNote ?: "Cập nhật Bản gốc Admin v{$nextAdminVer}",
                'is_current' => true,
            ]);

            return response()->json([
                'success' => true,
                'message' => "Đã cập nhật Bản gốc Admin (Phiên bản Admin v{$nextAdminVer})!",
            ]);
        }

        // Save personal version for the authenticated user
        GrammarLessonVersion::where('lesson_id', $lesson->id)
            ->where('role_type', 'user')
            ->where('user_id', $user->id)
            ->update(['is_current' => false]);

        $nextUserVer = (int) GrammarLessonVersion::where('lesson_id', $lesson->id)
            ->where('role_type', 'user')
            ->where('user_id', $user->id)
            ->max('version_number') + 1;

        GrammarLessonVersion::create([
            'lesson_id' => $lesson->id,
            'user_id' => $user->id,
            'version_number' => $nextUserVer,
            'role_type' => 'user',
            'content' => $cleanContent,
            'change_note' => $changeNote ?: "Tùy chỉnh cá nhân v{$nextUserVer}",
            'is_current' => true,
        ]);

        return response()->json([
            'success' => true,
            'message' => "Đã lưu phiên bản cá nhân v{$nextUserVer} thành công!",
        ]);
    }

    /**
     * Restore a previous version (strictly enforcing Admin vs Personal permissions).
     */
    public function restoreVersion(Request $request, $id, $versionId)
    {
        $lesson = GrammarLesson::findOrFail($id);
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('login')->with('error', 'Vui lòng đăng nhập để khôi phục phiên bản.');
        }

        $isAdminUser = $this->isCurrentUserAdmin();
        $target = GrammarLessonVersion::where('lesson_id', $lesson->id)->findOrFail($versionId);

        if ($target->role_type === 'admin') {
            if (!$isAdminUser) {
                abort(403, 'Chỉ Admin mới có quyền xem và khôi phục Bản gốc Admin.');
            }

            GrammarLessonVersion::where('lesson_id', $lesson->id)
                ->where('role_type', 'admin')
                ->update(['is_current' => false]);

            $nextAdminVer = (int) GrammarLessonVersion::where('lesson_id', $lesson->id)
                ->where('role_type', 'admin')
                ->max('version_number') + 1;

            $lesson->content = $target->content;
            $lesson->save();

            GrammarLessonVersion::create([
                'lesson_id' => $lesson->id,
                'user_id' => $user->id,
                'version_number' => $nextAdminVer,
                'role_type' => 'admin',
                'content' => $target->content,
                'change_note' => "Khôi phục Bản gốc Admin từ v{$target->version_number}",
                'is_current' => true,
            ]);

            return redirect()->route('grammar.lesson.show', $lesson->id)
                ->with('success', "Đã khôi phục Bản gốc Admin từ v{$target->version_number} (tạo thành Admin v{$nextAdminVer}).");
        }

        // Personal version restore — must belong to current user
        if ((int) $target->user_id !== (int) $user->id) {
            abort(403, 'Bạn không có quyền khôi phục phiên bản của người dùng khác.');
        }

        GrammarLessonVersion::where('lesson_id', $lesson->id)
            ->where('role_type', 'user')
            ->where('user_id', $user->id)
            ->update(['is_current' => false]);

        $nextUserVer = (int) GrammarLessonVersion::where('lesson_id', $lesson->id)
            ->where('role_type', 'user')
            ->where('user_id', $user->id)
            ->max('version_number') + 1;

        GrammarLessonVersion::create([
            'lesson_id' => $lesson->id,
            'user_id' => $user->id,
            'version_number' => $nextUserVer,
            'role_type' => 'user',
            'content' => $target->content,
            'change_note' => "Khôi phục từ Bản cá nhân v{$target->version_number}",
            'is_current' => true,
        ]);

        return redirect()->route('grammar.lesson.show', $lesson->id)
            ->with('success', "Đã khôi phục Bản cá nhân từ v{$target->version_number} (lưu thành v{$nextUserVer}).");
    }

    /**
     * Reset current user's personal lesson view back to Admin base (preserves user's old versions in history).
     */
    public function resetToAdminBase($id)
    {
        $lesson = GrammarLesson::findOrFail($id);
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('login');
        }

        GrammarLessonVersion::where('lesson_id', $lesson->id)
            ->where('role_type', 'user')
            ->where('user_id', $user->id)
            ->update(['is_current' => false]);

        return redirect()->route('grammar.lesson.show', $lesson->id)
            ->with('success', 'Đã chuyển về hiển thị Bản gốc chuẩn của Admin (các phiên bản cá nhân cũ vẫn được giữ trong lịch sử).');
    }
}
