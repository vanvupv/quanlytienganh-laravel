<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Vocabulary\VocabStudyLog;
use App\Models\Vocabulary\VocabReview;
use App\Models\Grammar\GrammarStudyLog;
use App\Models\Grammar\GrammarReview;
use App\Models\Grammar\GrammarCategory;
use App\Models\Grammar\GrammarSectionReview;
use App\Models\Vocabulary\VocabWord;
use App\Models\UserAssessment;
use App\Services\VocabularyExcelService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Collection;

class ProfileController extends Controller
{
    /**
     * Display the student personal profile & learning analytics dashboard.
     */
    public function index()
    {
        // Get the active student (for demo/standalone durability, fallback to first user if none authenticated)
        $user = auth()->user() ?? User::first();

        if (!$user) {
            // Create a default user if database is completely fresh
            $user = User::create([
                'name' => 'Học Viên Anh Ngữ',
                'email' => 'student@englishhub.edu.vn',
                'password' => bcrypt('123456'),
                'english_level' => 'B1',
                'target_goal' => 'IELTS 7.0 & Giao tiếp trôi chảy',
                'learning_speed' => 'Trung bình',
                'retention_rate' => 75
            ]);
        }

        // Auto-fix any section reviews that are actually passed but stuck in 'Chưa đạt' status due to legacy min_review_time condition
        $allSectionRevs = GrammarSectionReview::with('lesson')->get();
        foreach ($allSectionRevs as $sec) {
            $passingScore = optional($sec->lesson)->passing_score ?? 80;
            if ($sec->review_score >= $passingScore && $sec->status !== 'Đạt') {
                $sec->status = 'Đạt';
                $sec->save();
            }
        }

            // 1. Dynamic Vocabulary Stats
            $vocabWordsCount = VocabStudyLog::where('user_id', $user->id)->count();
            $vocabReviewsCount = VocabReview::where('user_id', $user->id)->count();
            $passedVocabReviews = VocabReview::where('user_id', $user->id)->where('passed', true)->count();
            $avgVocabScore = VocabReview::where('user_id', $user->id)->avg('score') ?? 0;
            $avgVocabDuration = VocabReview::where('user_id', $user->id)->avg('duration_seconds') ?? 0;

            // 2. Dynamic Grammar Stats
            $grammarLessonsCount = GrammarStudyLog::count();
            $grammarReviewsCount = GrammarReview::count();

            // 3. Dynamic Assessments Stats
            $assessmentsTaken = UserAssessment::where('user_id', $user->id)->count();
            $avgAssessmentScore = UserAssessment::where('user_id', $user->id)->avg('score') ?? 0;

            // 4. Computed Smart Analytics
            // A. Actual Memory Retention Percentage (based on passed vocabulary reviews)
            $actualRetentionRate = $vocabReviewsCount > 0
                ? round(($passedVocabReviews / $vocabReviewsCount) * 100)
                : $user->retention_rate;

            // B. Actual Learning Speed (computed from average active recall response time per word)
            $actualLearningSpeed = 'Trung bình';
            if ($avgVocabDuration > 0) {
                if ($avgVocabDuration <= 45) {
                    $actualLearningSpeed = 'Nhanh (Thao tác phản xạ tốt)';
                } elseif ($avgVocabDuration <= 85) {
                    $actualLearningSpeed = 'Trung bình (Đầy đủ suy nghĩ)';
                } else {
                    $actualLearningSpeed = 'Chậm (Cần nhiều thời gian suy ngẫm)';
                }
            } else {
                $actualLearningSpeed = $user->learning_speed . ' (Dựa trên tự đánh giá)';
            }

            // C. Study Consistency Streak (calculated mock baseline or logs frequency)
            $streakDays = $vocabReviewsCount > 0 ? min(15, $vocabReviewsCount * 2) : 3;

            // 5. Full Review History Timeline (merged vocab + grammar, sorted by date desc)
            $vocabReviewHistory = VocabReview::where('user_id', $user->id)
                ->with('word')
                ->latest()
                ->get()
                ->map(function ($review) {
                    return [
                        'type' => 'vocab',
                        'icon' => '📘',
                        'label' => '🔤 Ôn Tập Từ Vựng',
                        'subject' => optional($review->word)->word ?? 'Từ vựng',
                        'score' => $review->score,
                        'passed' => $review->passed,
                        'duration' => $review->duration_seconds,
                        'created_at' => $review->created_at,
                        'detail_url' => null, // vocab review detail không có riêng url
                    ];
                });

            $grammarReviewHistory = GrammarReview::with('lesson')
                ->latest()
                ->get()
                ->map(function ($review) {
                    return [
                        'type' => 'grammar',
                        'icon' => '📖',
                        'label' => '📝 Ôn Tập Ngữ Pháp',
                        'subject' => optional($review->lesson)->title ?? 'Bài học ngữ pháp',
                        'score' => $review->score,
                        'passed' => $review->passed,
                        'duration' => $review->duration_seconds,
                        'created_at' => $review->created_at,
                        'detail_url' => $review->id ? route('grammar.reviews.show', $review->id) : null,
                    ];
                });

            // Merge & sort by created_at descending — latest activity first
            $reviewTimeline = $vocabReviewHistory->toBase()
                ->merge($grammarReviewHistory->toBase())
                ->sortByDesc('created_at')
                ->values();

            // Monthly stats for sparkline (last 6 months)
            $monthlyStats = $reviewTimeline->groupBy(function ($item) {
                return \Carbon\Carbon::parse($item['created_at'])->format('Y-m');
            })->map(fn($group) => $group->count())->take(6);

            // -----------------------------------------------------------------------
            // 6. KNOWLEDGE PROGRESS — Danh sách kiến thức đã học & hoàn thành
            // -----------------------------------------------------------------------

            // 6A. Grammar: Category → Topic → Lessons với trạng thái hoàn thành từng bài
            $grammarCategories = GrammarCategory::with([
                'topics.lessons.sectionReviews',
                'topics.lessons.studyLogs',
            ])->orderBy('order')->get()->map(function ($category) {
                $totalLessons = 0;
                $doneLessons = 0;
                $inProgressLessons = 0;

                $topics = $category->topics->sortBy('order')->map(
                    function ($topic) use (&$totalLessons, &$doneLessons, &$inProgressLessons) {
                        $lessons = $topic->lessons->sortBy('order')->map(
                            function ($lesson) use (&$totalLessons, &$doneLessons, &$inProgressLessons) {
                                $totalLessons++;

                                $sections = $lesson->sectionReviews;
                                $formulaPassed = $sections->where('section_name', 'Công Thức (Formula)')->where('status', 'Đạt')->isNotEmpty();
                                $usagePassed = $sections->where('section_name', 'Cách Dùng (Usage)')->where('status', 'Đạt')->isNotEmpty();
                                $examplePassed = $sections->where('section_name', 'Ví Dụ (Examples)')->where('status', 'Đạt')->isNotEmpty();

                                $passedSections = 0;
                                if ($formulaPassed)
                                    $passedSections++;
                                if ($usagePassed)
                                    $passedSections++;
                                if ($examplePassed)
                                    $passedSections++;

                                $hasStudied = $lesson->studyLogs->isNotEmpty();

                                if ($passedSections >= 3) {
                                    $status = 'completed';
                                    $doneLessons++;
                                } elseif ($passedSections > 0 || $hasStudied) {
                                    $status = 'in_progress';
                                    $inProgressLessons++;
                                } else {
                                    $status = 'not_started';
                                }

                                return [
                                    'id' => $lesson->id,
                                    'title' => $lesson->title,
                                    'status' => $status,
                                    'passed_sections' => $passedSections,
                                    'sections_status' => [
                                        'formula' => $formulaPassed,
                                        'usage' => $usagePassed,
                                        'example' => $examplePassed,
                                    ],
                                    'pct' => round(($passedSections / 3) * 100),
                                ];
                            }
                        )->values();

                        return [
                            'id' => $topic->id,
                            'title' => $topic->title,
                            'lessons' => $lessons,
                            'total' => $lessons->count(),
                            'done' => $lessons->where('status', 'completed')->count(),
                        ];
                    }
                )->values();

                return [
                    'id' => $category->id,
                    'name' => $category->name,
                    'topics' => $topics,
                    'total' => $totalLessons,
                    'done' => $doneLessons,
                    'in_progress' => $inProgressLessons,
                    'pct' => $totalLessons > 0 ? round(($doneLessons / $totalLessons) * 100) : 0,
                ];
            });

            // 6B. Vocabulary: Từ đã học & trạng thái thành thạo
            $studiedWordIds = VocabStudyLog::where('user_id', $user->id)->pluck('word_id');
            $masteredWordIds = VocabReview::where('user_id', $user->id)
                ->where('passed', true)->pluck('word_id')->unique();

            $studiedWords = VocabWord::with('properties.stage')
                ->whereIn('id', $studiedWordIds)
                ->orderBy('word')
                ->get()
                ->map(function ($word) use ($masteredWordIds) {
                    $maxStage = $word->properties->max(fn($p) => optional($p->stage)->order ?? 0);
                    return [
                        'id' => $word->id,
                        'word' => $word->word,
                        'phonetic' => $word->uk_phonetic,
                        'mastered' => $masteredWordIds->contains($word->id),
                        'max_stage' => $maxStage,
                        'stage_label' => match (true) {
                            $maxStage >= 3 => 'Nâng cao',
                            $maxStage == 2 => 'Phát triển',
                            default => 'Nền tảng',
                        },
                    ];
                });

            $totalVocabStudied = $studiedWords->count();
            $totalVocabMastered = $studiedWords->where('mastered', true)->count();

            // -----------------------------------------------------------------------
            // 7. ACHIEVEMENTS — Thành tựu học tập (computed dynamically from DB achievements table)
            // -----------------------------------------------------------------------
            // Run real-time check & unlock sync
            \App\Services\AchievementService::checkAndUnlock($user);

            $grammarDoneTotal = $grammarCategories->sum('done');
            $totalReviewsAll = $vocabReviewsCount + $grammarReviewsCount;

            // Fetch user unlocked achievement pivot metadata
            $unlockedAchievements = $user->achievements()->withPivot('unlocked_at')->get()->keyBy('id');

            $achievements = \App\Models\Achievement::all()->map(function ($ach) use ($unlockedAchievements, $totalVocabStudied, $totalVocabMastered, $grammarLessonsCount, $grammarDoneTotal, $totalReviewsAll, $actualRetentionRate, $streakDays) {
                $unlocked = $unlockedAchievements->has($ach->id);
                $unlockedRecord = $unlocked ? $unlockedAchievements->get($ach->id) : null;

                $currentVal = 0;
                switch ($ach->condition_type) {
                    case 'vocab_studied':
                        $currentVal = $totalVocabStudied;
                        break;
                    case 'vocab_mastered':
                        $currentVal = $totalVocabMastered;
                        break;
                    case 'grammar_lessons_done':
                        $currentVal = $grammarDoneTotal;
                        break;
                    case 'reviews_done':
                        $currentVal = $totalReviewsAll;
                        break;
                    case 'retention_rate':
                        $currentVal = $actualRetentionRate;
                        break;
                    case 'streak_days':
                        $currentVal = $streakDays;
                        break;
                }

                $pct = $ach->target_value > 0 ? min(100, round(($currentVal / $ach->target_value) * 100)) : 0;

                return [
                    'id' => $ach->id,
                    'cat' => $ach->category,
                    'icon' => $ach->icon,
                    'title' => $ach->title,
                    'desc' => $ach->description,
                    'earned' => $unlocked,
                    'progress' => $pct,
                    'target' => $ach->target_value,
                    'current' => $currentVal,
                    'unlocked_at' => $unlockedRecord ? $unlockedRecord->pivot->unlocked_at : null,
                ];
            });

            $earnedCount = $achievements->where('earned', true)->count();
            $totalAchievements = $achievements->count();

            // -----------------------------------------------------------------------
            // 8. PERSONALIZED RECOMMENDATIONS — Gợi ý học tập cá nhân hóa
            // -----------------------------------------------------------------------
            // 8A. Vocabulary: 3 từ yếu nhất (hoặc đã học mà chưa ôn) để ôn lại gấp
            $weakestWords = VocabReview::where('user_id', $user->id)
                ->with('word')
                ->orderBy('score', 'asc')
                ->get()
                ->unique('word_id')
                ->take(3)
                ->map(function ($rev) {
                    return [
                        'id' => $rev->word_id,
                        'word' => optional($rev->word)->word,
                        'score' => $rev->score,
                        'phonetic' => optional($rev->word)->uk_phonetic,
                    ];
                });

            if ($weakestWords->count() < 3) {
                $reviewedWordIds = VocabReview::where('user_id', $user->id)->pluck('word_id')->unique()->toArray();
                $unreviewedWords = VocabWord::whereIn('id', $studiedWordIds)
                    ->whereNotIn('id', $reviewedWordIds)
                    ->take(3 - $weakestWords->count())
                    ->get()
                    ->map(function ($word) {
                        return [
                            'id' => $word->id,
                            'word' => $word->word,
                            'score' => null, // Chưa ôn tập
                            'phonetic' => $word->uk_phonetic,
                        ];
                    });
                $weakestWords = $weakestWords->concat($unreviewedWords);
            }

            // 8B. Grammar: Tìm bài học ngữ pháp dở dang (in_progress) hoặc bài kế tiếp (not_started)
            $suggestedGrammarLesson = null;
            foreach ($grammarCategories as $cat) {
                foreach ($cat['topics'] as $topic) {
                    foreach ($topic['lessons'] as $les) {
                        if ($les['status'] === 'in_progress') {
                            $suggestedGrammarLesson = $les;
                            break 3;
                        }
                    }
                }
            }
            if (!$suggestedGrammarLesson) {
                foreach ($grammarCategories as $cat) {
                    foreach ($cat['topics'] as $topic) {
                        foreach ($topic['lessons'] as $les) {
                            if ($les['status'] === 'not_started') {
                                $suggestedGrammarLesson = $les;
                                break 3;
                            }
                        }
                    }
                }
            }

            // -----------------------------------------------------------------------
            // 9. CUSTOM LEARNING ROADMAP — Lộ trình học tự xây dựng
            // -----------------------------------------------------------------------
            $defaultRoadmap = [
                [
                    'id' => 'step_1',
                    'title' => 'Chinh phục 50 từ vựng Giai đoạn 1 (Nền tảng)',
                    'category' => 'vocab',
                    'category_label' => '📘 Từ vựng',
                    'target_date' => date('Y-m-d', strtotime('+7 days')),
                    'status' => 'completed',
                    'notes' => 'Tập trung ôn Active Recall hàng ngày.'
                ],
                [
                    'id' => 'step_2',
                    'title' => 'Nắm vững 12 thì tiếng Anh cơ bản & Công thức',
                    'category' => 'grammar',
                    'category_label' => '📖 Ngữ pháp',
                    'target_date' => date('Y-m-d', strtotime('+14 days')),
                    'status' => 'in_progress',
                    'notes' => 'Hoàn thành đủ 3/3 phần (Công thức, Cách dùng, Ví dụ).'
                ],
                [
                    'id' => 'step_3',
                    'title' => 'Hoàn thành 5 bài Luyện nghe chép chính tả (Dictation)',
                    'category' => 'listening',
                    'category_label' => '🎧 Luyện nghe',
                    'target_date' => date('Y-m-d', strtotime('+21 days')),
                    'status' => 'in_progress',
                    'notes' => 'Đạt hiệu suất 80%+ trong bài nộp đầu tiên.'
                ],
                [
                    'id' => 'step_4',
                    'title' => 'Làm bài kiểm tra Đánh giá tổng hợp (Assessment)',
                    'category' => 'assessment',
                    'category_label' => '📝 Đề thi',
                    'target_date' => date('Y-m-d', strtotime('+30 days')),
                    'status' => 'not_started',
                    'notes' => 'Đạt điểm min_score 80+.'
                ]
            ];

            $customRoadmap = is_array($user->custom_roadmap) && count($user->custom_roadmap) > 0 
                ? $user->custom_roadmap 
                : $defaultRoadmap;

            $totalRoadmapSteps = count($customRoadmap);
            $completedRoadmapSteps = collect($customRoadmap)->where('status', 'completed')->count();
            $roadmapProgressPct = $totalRoadmapSteps > 0 ? round(($completedRoadmapSteps / $totalRoadmapSteps) * 100) : 0;

            return view('profile.index', compact(
                'user',
                'vocabWordsCount',
                'vocabReviewsCount',
                'grammarLessonsCount',
                'grammarReviewsCount',
                'assessmentsTaken',
                'avgAssessmentScore',
                'actualRetentionRate',
                'actualLearningSpeed',
                'streakDays',
                'avgVocabScore',
                'avgVocabDuration',
                'reviewTimeline',
                'monthlyStats',
                'grammarCategories',
                'grammarDoneTotal',
                'studiedWords',
                'totalVocabStudied',
                'totalVocabMastered',
                'achievements',
                'earnedCount',
                'totalAchievements',
                'weakestWords',
                'suggestedGrammarLesson',
                'customRoadmap',
                'totalRoadmapSteps',
                'completedRoadmapSteps',
                'roadmapProgressPct'
            ));
    }

    /**
     * Update the student personal details and self-assessed parameters.
     */
    public function update(Request $request)
    {
        $user = auth()->user() ?? User::first();

        if (!$user) {
            return redirect()->back()->with('error', 'Không tìm thấy người dùng!');
        }

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'bio' => 'nullable|string|max:500',
            'english_level' => 'required|in:A1,A2,B1,B2,C1,C2',
            'target_goal' => 'nullable|string|max:255',
            'learning_speed' => 'required|in:Nhanh,Trung bình,Chậm',
            'retention_rate' => 'required|integer|between:10,100',
            'avatar' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048'
        ]);

        // Handle Custom Roadmap json payload if submitted
        if ($request->has('custom_roadmap_json')) {
            $decoded = json_decode($request->input('custom_roadmap_json'), true);
            if (is_array($decoded)) {
                $data['custom_roadmap'] = $decoded;
            }
        }

        // Handle Avatar File Upload
        if ($request->hasFile('avatar')) {
            $file = $request->file('avatar');
            $filename = 'avatar_' . $user->id . '.' . $file->getClientOriginalExtension();
            // Store directly in public/uploads for easy immediate rendering without storage:link issues
            $file->move(public_path('uploads/avatars'), $filename);
            $data['avatar'] = 'uploads/avatars/' . $filename;
        }

        $user->update($data);

        return redirect()->route('profile.index')->with('success', 'Hồ sơ cá nhân và lộ trình học tập đã được cập nhật thành công!');
    }

    /**
     * AJAX Toggle completion status of a roadmap step.
     */
    public function toggleRoadmapStep(Request $request)
    {
        $user = auth()->user() ?? User::first();
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Người dùng không tồn tại'], 404);
        }

        $stepId = $request->input('step_id');
        $newStatus = $request->input('status'); // 'completed', 'in_progress', 'not_started'

        $roadmap = is_array($user->custom_roadmap) && count($user->custom_roadmap) > 0 
            ? $user->custom_roadmap 
            : [
                [
                    'id' => 'step_1',
                    'title' => 'Chinh phục 50 từ vựng Giai đoạn 1 (Nền tảng)',
                    'category' => 'vocab',
                    'category_label' => '📘 Từ vựng',
                    'target_date' => date('Y-m-d', strtotime('+7 days')),
                    'status' => 'completed',
                    'notes' => 'Tập trung ôn Active Recall hàng ngày.'
                ],
                [
                    'id' => 'step_2',
                    'title' => 'Nắm vững 12 thì tiếng Anh cơ bản & Công thức',
                    'category' => 'grammar',
                    'category_label' => '📖 Ngữ pháp',
                    'target_date' => date('Y-m-d', strtotime('+14 days')),
                    'status' => 'in_progress',
                    'notes' => 'Hoàn thành đủ 3/3 phần (Công thức, Cách dùng, Ví dụ).'
                ],
                [
                    'id' => 'step_3',
                    'title' => 'Hoàn thành 5 bài Luyện nghe chép chính tả (Dictation)',
                    'category' => 'listening',
                    'category_label' => '🎧 Luyện nghe',
                    'target_date' => date('Y-m-d', strtotime('+21 days')),
                    'status' => 'in_progress',
                    'notes' => 'Đạt hiệu suất 80%+ trong bài nộp đầu tiên.'
                ],
                [
                    'id' => 'step_4',
                    'title' => 'Làm bài kiểm tra Đánh giá tổng hợp (Assessment)',
                    'category' => 'assessment',
                    'category_label' => '📝 Đề thi',
                    'target_date' => date('Y-m-d', strtotime('+30 days')),
                    'status' => 'not_started',
                    'notes' => 'Đạt điểm min_score 80+.'
                ]
            ];

        foreach ($roadmap as &$step) {
            if (($step['id'] ?? '') === $stepId) {
                $step['status'] = $newStatus;
                break;
            }
        }

        $user->custom_roadmap = $roadmap;
        $user->save();

        $totalSteps = count($roadmap);
        $completedSteps = collect($roadmap)->where('status', 'completed')->count();
        $progressPct = $totalSteps > 0 ? round(($completedSteps / $totalSteps) * 100) : 0;

        return response()->json([
            'success' => true,
            'message' => 'Đã cập nhật mốc lộ trình!',
            'completed' => $completedSteps,
            'total' => $totalSteps,
            'pct' => $progressPct,
        ]);
    }
    /**
     * Display the dedicated Custom Learning Roadmap dashboard (/roadmap).
     */
    public function showRoadmap()
    {
        $user = auth()->user() ?? User::first();

        if (!$user) {
            $user = User::create([
                'name' => 'Học Viên Anh Ngữ',
                'email' => 'student@englishhub.edu.vn',
                'password' => bcrypt('123456'),
                'english_level' => 'B1',
                'target_goal' => 'IELTS 7.0 & Giao tiếp trôi chảy',
                'learning_speed' => 'Trung bình',
                'retention_rate' => 75
            ]);
        }

        $defaultRoadmap = [
            [
                'id' => 'step_1',
                'title' => 'Từ hỏi cơ bản',
                'description' => 'What, Who, Where, When, Why, Which, How... → nắm toàn bộ cách dùng',
                'icon' => '❓',
                'category' => 'grammar',
                'category_label' => '📖 Ngữ pháp',
                'pages' => '6 – 8 trang',
                'material' => 'Gốc ngữ pháp Tiếng Anh – Basic',
                'estimated_time' => '1 – 1,5 giờ',
                'target_date' => date('Y-m-d', strtotime('+7 days')),
                'status' => 'not_started',
                'notes' => ''
            ],
            [
                'id' => 'step_2',
                'title' => 'Động từ / Trợ động từ',
                'description' => 'do, does, did; cách đặt câu hỏi & phủ định',
                'icon' => '📗',
                'category' => 'grammar',
                'category_label' => '📖 Ngữ pháp',
                'pages' => '8 – 10 trang',
                'material' => 'Gốc ngữ pháp Tiếng Anh – Basic',
                'estimated_time' => '1,5 – 2 giờ',
                'target_date' => date('Y-m-d', strtotime('+10 days')),
                'status' => 'not_started',
                'notes' => ''
            ],
            [
                'id' => 'step_3',
                'title' => 'Câu điều kiện',
                'description' => 'loại 0, 1, 2, 3 và cách nhận biết',
                'icon' => '🔀',
                'category' => 'grammar',
                'category_label' => '📖 Ngữ pháp',
                'pages' => '8 – 10 trang',
                'material' => 'Gốc ngữ pháp Tiếng Anh – Basic',
                'estimated_time' => '2 – 2,5 giờ',
                'target_date' => date('Y-m-d', strtotime('+14 days')),
                'status' => 'not_started',
                'notes' => ''
            ],
            [
                'id' => 'step_4',
                'title' => 'Wish',
                'description' => 'Wish hiện tại, quá khứ, tương lai',
                'icon' => '⭐',
                'category' => 'grammar',
                'category_label' => '📖 Ngữ pháp',
                'pages' => '5 – 6 trang',
                'material' => 'Gốc ngữ pháp Tiếng Anh – Basic',
                'estimated_time' => '1 – 1,5 giờ',
                'target_date' => date('Y-m-d', strtotime('+17 days')),
                'status' => 'not_started',
                'notes' => ''
            ],
            [
                'id' => 'step_5',
                'title' => 'Câu trực tiếp → câu gián tiếp',
                'description' => 'lùi thì, đổi đại từ, đổi trạng từ thời gian/nơi chốn',
                'icon' => '🔄',
                'category' => 'grammar',
                'category_label' => '📖 Ngữ pháp',
                'pages' => '10 – 12 trang',
                'material' => 'Gốc ngữ pháp Tiếng Anh – Basic',
                'estimated_time' => '2,5 – 3 giờ',
                'target_date' => date('Y-m-d', strtotime('+21 days')),
                'status' => 'not_started',
                'notes' => ''
            ],
            [
                'id' => 'step_6',
                'title' => 'So sánh',
                'description' => 'tính từ ngắn, tính từ dài; so sánh hơn, nhất, bằng',
                'icon' => '📊',
                'category' => 'grammar',
                'category_label' => '📖 Ngữ pháp',
                'pages' => '8 – 10 trang',
                'material' => 'Gốc ngữ pháp Tiếng Anh – Basic',
                'estimated_time' => '2 giờ',
                'target_date' => date('Y-m-d', strtotime('+24 days')),
                'status' => 'not_started',
                'notes' => ''
            ],
            [
                'id' => 'step_7',
                'title' => 'So / Such / Too / Enough',
                'description' => 'cấu trúc và cách phân biệt',
                'icon' => '🔤',
                'category' => 'grammar',
                'category_label' => '📖 Ngữ pháp',
                'pages' => '6 – 8 trang',
                'material' => 'Gốc ngữ pháp Tiếng Anh – Basic',
                'estimated_time' => '1,5 – 2 giờ',
                'target_date' => date('Y-m-d', strtotime('+27 days')),
                'status' => 'not_started',
                'notes' => ''
            ],
            [
                'id' => 'step_8',
                'title' => 'Đại từ quan hệ',
                'description' => 'Who – Whom – Which',
                'icon' => '🔗',
                'category' => 'grammar',
                'category_label' => '📖 Ngữ pháp',
                'pages' => '6 – 8 trang',
                'material' => 'Gốc ngữ pháp Tiếng Anh – Basic',
                'estimated_time' => '1,5 – 2 giờ',
                'target_date' => date('Y-m-d', strtotime('+30 days')),
                'status' => 'not_started',
                'notes' => ''
            ],
            [
                'id' => 'step_9',
                'title' => 'Where',
                'description' => 'cách sử dụng Where trong mệnh đề / câu',
                'icon' => '📍',
                'category' => 'grammar',
                'category_label' => '📖 Ngữ pháp',
                'pages' => '4 – 5 trang',
                'material' => 'Gốc ngữ pháp Tiếng Anh – Basic',
                'estimated_time' => '45 – 60 phút',
                'target_date' => date('Y-m-d', strtotime('+33 days')),
                'status' => 'not_started',
                'notes' => ''
            ],
            [
                'id' => 'step_10',
                'title' => 'When – That',
                'description' => 'cách dùng trong câu và mệnh đề quan hệ',
                'icon' => '⏰',
                'category' => 'grammar',
                'category_label' => '📖 Ngữ pháp',
                'pages' => '5 – 6 trang',
                'material' => 'Gốc ngữ pháp Tiếng Anh – Basic',
                'estimated_time' => '1 – 1,5 giờ',
                'target_date' => date('Y-m-d', strtotime('+36 days')),
                'status' => 'not_started',
                'notes' => ''
            ],
            [
                'id' => 'step_11',
                'title' => 'Though – Although – Even though – Despite – In spite of',
                'description' => 'nhượng bộ',
                'icon' => '🔃',
                'category' => 'grammar',
                'category_label' => '📖 Ngữ pháp',
                'pages' => '6 – 8 trang',
                'material' => 'Gốc ngữ pháp Tiếng Anh – Basic',
                'estimated_time' => '1,5 – 2 giờ',
                'target_date' => date('Y-m-d', strtotime('+40 days')),
                'status' => 'not_started',
                'notes' => ''
            ]
        ];

        $customRoadmap = is_array($user->custom_roadmap) && count($user->custom_roadmap) > 0 
            ? $user->custom_roadmap 
            : $defaultRoadmap;

        $totalRoadmapSteps = count($customRoadmap);
        $completedRoadmapSteps = collect($customRoadmap)->where('status', 'completed')->count();
        $inProgressRoadmapSteps = collect($customRoadmap)->where('status', 'in_progress')->count();
        $notStartedRoadmapSteps = collect($customRoadmap)->where('status', 'not_started')->count();
        $roadmapProgressPct = $totalRoadmapSteps > 0 ? round(($completedRoadmapSteps / $totalRoadmapSteps) * 100) : 0;

        // ─── GIAI ĐOẠN 1: Lịch trình chi tiết 24 buổi (12 tuần — 84 ngày) ───
        $savedPhase1 = is_array($user->study_goal_config) && isset($user->study_goal_config['phase1_sessions']) && is_array($user->study_goal_config['phase1_sessions'])
            ? $user->study_goal_config['phase1_sessions']
            : [];

        $phase1Sessions = collect($this->getPhase1ScheduleTemplate())->map(function ($item) use ($savedPhase1) {
            $saved = $savedPhase1[$item['id']] ?? [];
            $item['status'] = $saved['status'] ?? 'not_started';
            $item['notes'] = $saved['notes'] ?? '';
            return $item;
        })->values()->all();

        $phase1Stats = $this->computePhase1Stats($phase1Sessions);
        $phase1StartDate = is_array($user->study_goal_config) && !empty($user->study_goal_config['phase1_start_date'])
            ? $user->study_goal_config['phase1_start_date']
            : date('Y-m-d');

        // ─── LỘ TRÌNH THỰC TẾ (Import từ Excel) ───
        $actualRoadmapLogs = is_array($user->study_goal_config) && isset($user->study_goal_config['phase1_actual_logs']) && is_array($user->study_goal_config['phase1_actual_logs'])
            ? $user->study_goal_config['phase1_actual_logs']
            : [];
        $actualRoadmapMeta = [
            'updated_at' => is_array($user->study_goal_config) ? ($user->study_goal_config['phase1_actual_updated_at'] ?? null) : null,
            'filename' => is_array($user->study_goal_config) ? ($user->study_goal_config['phase1_actual_filename'] ?? null) : null,
        ];
        $actualRoadmapStats = $this->computeActualRoadmapStats($actualRoadmapLogs);

        // ─── ĐỀ THI ĐI KÈM TỪNG CHẶNG LỘ TRÌNH ───
        $allAssessmentsForRoadmap = \App\Models\Assessment::withCount('details')
            ->orderByDesc('created_at')
            ->get();

        $userCompletedAttempts = \App\Models\UserAssessment::where('user_id', $user->id)
            ->where('status', 'completed')
            ->orderByDesc('attempt_number')
            ->get()
            ->groupBy('assessment_id');

        $roadmapStepLinks = \App\Models\RoadmapStepAssessment::with(['assessment' => fn ($q) => $q->withCount('details')])
            ->where('user_id', $user->id)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->groupBy('roadmap_step_id');

        $stepAssessmentsMap = [];
        foreach ($roadmapStepLinks as $sId => $links) {
            $stepAssessmentsMap[$sId] = $links->filter(fn ($l) => $l->assessment !== null)->map(function ($l) use ($userCompletedAttempts) {
                $exam = $l->assessment;
                $attempts = $userCompletedAttempts->get($exam->id, collect());
                $attemptCount = $attempts->count();
                $bestPct = $attemptCount > 0 ? round((float) $attempts->max('percentage'), 1) : null;
                $passing = (float) ($exam->passing_score ?: 50);
                $isPassed = $bestPct !== null && $bestPct >= $passing;

                return [
                    'assessment_id' => $exam->id,
                    'title' => $exam->title,
                    'details_count' => $exam->details_count,
                    'duration' => $exam->duration,
                    'passing_score' => $passing,
                    'attempt_count' => $attemptCount,
                    'best_percent' => $bestPct,
                    'is_passed' => $isPassed,
                    'latest_attempt_id' => $attempts->first()?->id,
                ];
            })->values()->all();
        }

        return view('roadmap.index', compact(
            'user',
            'customRoadmap',
            'totalRoadmapSteps',
            'completedRoadmapSteps',
            'inProgressRoadmapSteps',
            'notStartedRoadmapSteps',
            'roadmapProgressPct',
            'phase1Sessions',
            'phase1Stats',
            'phase1StartDate',
            'actualRoadmapLogs',
            'actualRoadmapMeta',
            'actualRoadmapStats',
            'allAssessmentsForRoadmap',
            'stepAssessmentsMap'
        ));
    }

    /**
     * AJAX Save Phase 1 start date on /roadmap.
     */
    public function updatePhase1StartDate(Request $request)
    {
        $user = auth()->user() ?? User::first();
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Người dùng không tồn tại'], 404);
        }

        $validated = $request->validate([
            'start_date' => 'required|date',
        ]);

        $config = is_array($user->study_goal_config) ? $user->study_goal_config : [];
        $config['phase1_start_date'] = $validated['start_date'];
        $user->study_goal_config = $config;
        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'Đã lưu ngày bắt đầu & cập nhật ngày kết thúc dự kiến!',
            'start_date' => $validated['start_date'],
        ]);
    }

    /**
     * AJAX Update status or notes of a Phase 1 session on /roadmap.
     */
    public function updatePhase1Session(Request $request)
    {
        $user = auth()->user() ?? User::first();
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Người dùng không tồn tại'], 404);
        }

        $validated = $request->validate([
            'session_id' => 'required|string|max:50',
            'status' => 'nullable|in:not_started,in_progress,completed',
            'notes' => 'nullable|string|max:500',
        ]);

        $config = is_array($user->study_goal_config) ? $user->study_goal_config : [];
        $savedPhase1 = isset($config['phase1_sessions']) && is_array($config['phase1_sessions'])
            ? $config['phase1_sessions']
            : [];

        $sessionId = $validated['session_id'];
        $current = $savedPhase1[$sessionId] ?? ['status' => 'not_started', 'notes' => ''];

        if ($request->has('status') && $validated['status'] !== null) {
            $current['status'] = $validated['status'];
        }
        if ($request->has('notes')) {
            $current['notes'] = (string) ($validated['notes'] ?? '');
        }

        $savedPhase1[$sessionId] = $current;
        $config['phase1_sessions'] = $savedPhase1;

        $user->study_goal_config = $config;
        $user->save();

        $phase1Sessions = collect($this->getPhase1ScheduleTemplate())->map(function ($item) use ($savedPhase1) {
            $saved = $savedPhase1[$item['id']] ?? [];
            $item['status'] = $saved['status'] ?? 'not_started';
            $item['notes'] = $saved['notes'] ?? '';
            return $item;
        })->values()->all();

        $stats = $this->computePhase1Stats($phase1Sessions);

        return response()->json([
            'success' => true,
            'message' => 'Đã lưu tiến độ buổi học!',
            'stats' => $stats,
        ]);
    }

    /**
     * Compute aggregate progress stats for Phase 1 sessions.
     */
    private function computePhase1Stats(array $sessions): array
    {
        $col = collect($sessions);
        $total = $col->count();
        $completed = $col->where('status', 'completed')->count();
        $inProgress = $col->where('status', 'in_progress')->count();
        $notStarted = $col->where('status', 'not_started')->count();
        $completedHours = $col->where('status', 'completed')->sum('hours');
        $completedExams = $col->where('status', 'completed')->sum('exams_count');
        $pct = $total > 0 ? (int) round(($completed / $total) * 100) : 0;

        return [
            'total' => $total,
            'completed' => $completed,
            'in_progress' => $inProgress,
            'not_started' => $notStarted,
            'completed_hours' => $completedHours,
            'total_hours' => $col->sum('hours'),
            'completed_exams' => $completedExams,
            'total_exams' => 100,
            'pct' => $pct,
        ];
    }

    /**
     * Official 24-session (12-week) schedule for Phase 1:
     * 2000 Vocabulary + 11 Grammar Topics + 100 TACB Exams (10+11+12).
     */
    private function getPhase1ScheduleTemplate(): array
    {
        return [
            ['id' => 'p1_s1',  'week' => 1,  'session' => 1,  'stage' => 1, 'stage_label' => 'Chặng 1', 'hours' => 6, 'vocab' => '2h: V1 — Từ 1–300',                    'grammar' => '2h: Lượt 1 — CĐ 1–7',             'exam' => '2h: Đề 1–2',    'exams_count' => 2, 'cumulative_exams' => 2,   'milestone' => 'Khởi động Giai đoạn 1'],
            ['id' => 'p1_s2',  'week' => 1,  'session' => 2,  'stage' => 1, 'stage_label' => 'Chặng 1', 'hours' => 6, 'vocab' => '2h: V1 — Từ 301–600',                  'grammar' => '2h: L1 CĐ 8–11 + L2 CĐ 1–4',      'exam' => '2h: Đề 3–4',    'exams_count' => 2, 'cumulative_exams' => 4,   'milestone' => 'Xong Ngữ pháp Lượt 1'],
            ['id' => 'p1_s3',  'week' => 2,  'session' => 3,  'stage' => 1, 'stage_label' => 'Chặng 1', 'hours' => 6, 'vocab' => '2h: V1 — Từ 601–900',                  'grammar' => '2h: Lượt 2 — CĐ 5–11',            'exam' => '2h: Đề 5–6',    'exams_count' => 2, 'cumulative_exams' => 6,   'milestone' => 'Xong Ngữ pháp Lượt 2'],
            ['id' => 'p1_s4',  'week' => 2,  'session' => 4,  'stage' => 1, 'stage_label' => 'Chặng 1', 'hours' => 6, 'vocab' => '2h: V1 — Từ 901–1200',                 'grammar' => '2h: Lượt 3 — CĐ 1–7',             'exam' => '2h: Đề 7–8',    'exams_count' => 2, 'cumulative_exams' => 8,   'milestone' => ''],
            ['id' => 'p1_s5',  'week' => 3,  'session' => 5,  'stage' => 1, 'stage_label' => 'Chặng 1', 'hours' => 6, 'vocab' => '2h: V1 — Từ 1201–1500',                'grammar' => '1h: Lượt 3 — CĐ 8–11',            'exam' => '3h: Đề 9–11',   'exams_count' => 3, 'cumulative_exams' => 11,  'milestone' => 'Hoàn thành 100% Ngữ pháp (3 lượt)'],
            ['id' => 'p1_s6',  'week' => 3,  'session' => 6,  'stage' => 1, 'stage_label' => 'Chặng 1', 'hours' => 6, 'vocab' => '2h: V1 — Từ 1501–1800',                'grammar' => 'Ôn qua chữa đề',                  'exam' => '4h: Đề 12–15',  'exams_count' => 4, 'cumulative_exams' => 15,  'milestone' => 'Bắt đầu dồn giờ sang Đề'],
            ['id' => 'p1_s7',  'week' => 4,  'session' => 7,  'stage' => 2, 'stage_label' => 'Chặng 2', 'hours' => 6, 'vocab' => '2h: V1 — Từ 1801–2000 + lọc sai',      'grammar' => 'Ôn qua chữa đề',                  'exam' => '4h: Đề 16–19',  'exams_count' => 4, 'cumulative_exams' => 19,  'milestone' => 'Xong Từ vựng Vòng 1 (2000 từ)'],
            ['id' => 'p1_s8',  'week' => 4,  'session' => 8,  'stage' => 2, 'stage_label' => 'Chặng 2', 'hours' => 6, 'vocab' => '2h: V2 — Lọc sai (~300 từ)',           'grammar' => 'Ôn qua chữa đề',                  'exam' => '4h: Đề 20–23',  'exams_count' => 4, 'cumulative_exams' => 23,  'milestone' => ''],
            ['id' => 'p1_s9',  'week' => 5,  'session' => 9,  'stage' => 2, 'stage_label' => 'Chặng 2', 'hours' => 6, 'vocab' => '2h: V2 — Lọc sai (~300 từ)',           'grammar' => 'Ôn qua chữa đề',                  'exam' => '4h: Đề 24–27',  'exams_count' => 4, 'cumulative_exams' => 27,  'milestone' => ''],
            ['id' => 'p1_s10', 'week' => 5,  'session' => 10, 'stage' => 2, 'stage_label' => 'Chặng 2', 'hours' => 6, 'vocab' => '2h: V2 — Lọc sai (~300–400 từ)',       'grammar' => 'Ôn qua chữa đề',                  'exam' => '4h: Đề 28–31',  'exams_count' => 4, 'cumulative_exams' => 31,  'milestone' => 'Xong Từ vựng Vòng 2'],
            ['id' => 'p1_s11', 'week' => 6,  'session' => 11, 'stage' => 2, 'stage_label' => 'Chặng 2', 'hours' => 6, 'vocab' => '1h: V3 — Lọc sai (~200 từ)',           'grammar' => 'Ôn qua chữa đề',                  'exam' => '5h: Đề 32–36',  'exams_count' => 5, 'cumulative_exams' => 36,  'milestone' => ''],
            ['id' => 'p1_s12', 'week' => 6,  'session' => 12, 'stage' => 2, 'stage_label' => 'Chặng 2', 'hours' => 6, 'vocab' => '1h: V3 — Lọc sai (~200 từ)',           'grammar' => 'Ôn qua chữa đề',                  'exam' => '5h: Đề 37–41',  'exams_count' => 5, 'cumulative_exams' => 41,  'milestone' => 'Hoàn thành 100% Từ vựng (3 vòng)'],
            ['id' => 'p1_s13', 'week' => 7,  'session' => 13, 'stage' => 3, 'stage_label' => 'Chặng 3', 'hours' => 6, 'vocab' => '30p: Ôn nhanh 100 từ hay quên',        'grammar' => 'Ôn qua chữa đề',                  'exam' => '5h30: Đề 42–46','exams_count' => 5, 'cumulative_exams' => 46,  'milestone' => 'Chặng nước rút Luyện đề'],
            ['id' => 'p1_s14', 'week' => 7,  'session' => 14, 'stage' => 3, 'stage_label' => 'Chặng 3', 'hours' => 6, 'vocab' => '30p: Ôn nhanh 100 từ hay quên',        'grammar' => 'Ôn qua chữa đề',                  'exam' => '5h30: Đề 47–51','exams_count' => 5, 'cumulative_exams' => 51,  'milestone' => 'Vượt mốc 50% kho đề'],
            ['id' => 'p1_s15', 'week' => 8,  'session' => 15, 'stage' => 3, 'stage_label' => 'Chặng 3', 'hours' => 6, 'vocab' => '30p: Ôn nhanh 100 từ hay quên',        'grammar' => 'Ôn qua chữa đề',                  'exam' => '5h30: Đề 52–56','exams_count' => 5, 'cumulative_exams' => 56,  'milestone' => ''],
            ['id' => 'p1_s16', 'week' => 8,  'session' => 16, 'stage' => 3, 'stage_label' => 'Chặng 3', 'hours' => 6, 'vocab' => '30p: Ôn nhanh 100 từ hay quên',        'grammar' => 'Ôn qua chữa đề',                  'exam' => '5h30: Đề 57–61','exams_count' => 5, 'cumulative_exams' => 61,  'milestone' => ''],
            ['id' => 'p1_s17', 'week' => 9,  'session' => 17, 'stage' => 3, 'stage_label' => 'Chặng 3', 'hours' => 6, 'vocab' => '30p: Ôn nhanh 100 từ hay quên',        'grammar' => 'Ôn qua chữa đề',                  'exam' => '5h30: Đề 62–66','exams_count' => 5, 'cumulative_exams' => 66,  'milestone' => ''],
            ['id' => 'p1_s18', 'week' => 9,  'session' => 18, 'stage' => 3, 'stage_label' => 'Chặng 3', 'hours' => 6, 'vocab' => '30p: Ôn nhanh 100 từ hay quên',        'grammar' => 'Ôn qua chữa đề',                  'exam' => '5h30: Đề 67–71','exams_count' => 5, 'cumulative_exams' => 71,  'milestone' => ''],
            ['id' => 'p1_s19', 'week' => 10, 'session' => 19, 'stage' => 3, 'stage_label' => 'Chặng 3', 'hours' => 6, 'vocab' => '30p: Ôn nhanh 100 từ hay quên',        'grammar' => 'Ôn qua chữa đề',                  'exam' => '5h30: Đề 72–76','exams_count' => 5, 'cumulative_exams' => 76,  'milestone' => 'Vượt mốc 75% kho đề'],
            ['id' => 'p1_s20', 'week' => 10, 'session' => 20, 'stage' => 3, 'stage_label' => 'Chặng 3', 'hours' => 6, 'vocab' => '30p: Ôn nhanh 100 từ hay quên',        'grammar' => 'Ôn qua chữa đề',                  'exam' => '5h30: Đề 77–81','exams_count' => 5, 'cumulative_exams' => 81,  'milestone' => ''],
            ['id' => 'p1_s21', 'week' => 11, 'session' => 21, 'stage' => 3, 'stage_label' => 'Chặng 3', 'hours' => 6, 'vocab' => '30p: Ôn nhanh 100 từ hay quên',        'grammar' => 'Ôn qua chữa đề',                  'exam' => '5h30: Đề 82–86','exams_count' => 5, 'cumulative_exams' => 86,  'milestone' => ''],
            ['id' => 'p1_s22', 'week' => 11, 'session' => 22, 'stage' => 3, 'stage_label' => 'Chặng 3', 'hours' => 6, 'vocab' => '30p: Ôn nhanh 100 từ hay quên',        'grammar' => 'Ôn qua chữa đề',                  'exam' => '5h30: Đề 87–91','exams_count' => 5, 'cumulative_exams' => 91,  'milestone' => ''],
            ['id' => 'p1_s23', 'week' => 12, 'session' => 23, 'stage' => 3, 'stage_label' => 'Chặng 3', 'hours' => 6, 'vocab' => '30p: Ôn nhanh 100 từ hay quên',        'grammar' => 'Ôn qua chữa đề',                  'exam' => '5h30: Đề 92–96','exams_count' => 5, 'cumulative_exams' => 96,  'milestone' => ''],
            ['id' => 'p1_s24', 'week' => 12, 'session' => 24, 'stage' => 3, 'stage_label' => 'Chặng 3', 'hours' => 6, 'vocab' => '2h: Tổng kết từ vựng & lỗi sai GĐ1',   'grammar' => 'Tổng kết lỗi ngữ pháp cùng TV',   'exam' => '4h: Đề 97–100', 'exams_count' => 4, 'cumulative_exams' => 100, 'milestone' => 'HOÀN THÀNH GIAI ĐOẠN 1'],
        ];
    }

    /**
     * Download Excel (.xlsx) template for Actual Learning Roadmap (Lộ trình Thực tế).
     */
    public function downloadActualRoadmapTemplate(VocabularyExcelService $excelService)
    {
        $headers = [
            'Ngày học',
            'Buổi / Tuần',
            'Số giờ học',
            'Số từ vựng đã ôn',
            'Chi tiết từ vựng',
            'Ngữ pháp đã học',
            'Số đề đã làm',
            'Chi tiết đề thi',
            'Trạng thái',
            'Ghi chú',
        ];

        $sampleRows = [
            [
                '24/11/2026',
                'Buổi 1 - Tuần 1',
                6,
                300,
                'V1: Từ 1-300 (ghi từ và nghĩa, 30p/100 từ)',
                'Lượt 1: CĐ 1-7 (chép lý thuyết trừ ví dụ)',
                2,
                'Đề 1 (8.0), Đề 2 (8.5)',
                'Hoàn thành',
                'Tập trung tốt, cần ôn lại câu điều kiện loại 3',
            ],
            [
                '28/11/2026',
                'Buổi 2 - Tuần 1',
                5.5,
                300,
                'V1: Từ 301-600',
                'Lượt 1: CĐ 8-11 + Lượt 2: CĐ 1-4',
                2,
                'Đề 3 (8.2), Đề 4 (8.8)',
                'Hoàn thành',
                'Làm đề nhanh hơn dự kiến ~10 phút',
            ],
        ];

        $tmpFile = $excelService->buildXlsx($headers, $sampleRows, 'LoTrinhThucTe');
        $filename = 'mau_lo_trinh_thuc_te_giai_doan_1.xlsx';

        return response()->download($tmpFile, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    /**
     * Export current Actual Learning Roadmap logs to Excel (.xlsx).
     */
    public function exportActualRoadmap(VocabularyExcelService $excelService)
    {
        $user = auth()->user() ?? User::first();
        $logs = ($user && is_array($user->study_goal_config) && isset($user->study_goal_config['phase1_actual_logs']))
            ? $user->study_goal_config['phase1_actual_logs']
            : [];

        $headers = [
            'Ngày học',
            'Buổi / Tuần',
            'Số giờ học',
            'Số từ vựng đã ôn',
            'Chi tiết từ vựng',
            'Ngữ pháp đã học',
            'Số đề đã làm',
            'Chi tiết đề thi',
            'Trạng thái',
            'Ghi chú',
        ];

        $rows = [];
        foreach ($logs as $log) {
            $rows[] = [
                $log['study_date_display'] ?? ($log['study_date'] ?? ''),
                $log['session_label'] ?? '',
                $log['hours'] ?? 0,
                $log['vocab_count'] ?? 0,
                $log['vocab_detail'] ?? '',
                $log['grammar_detail'] ?? '',
                $log['exams_count'] ?? 0,
                $log['exam_detail'] ?? '',
                $log['status_label'] ?? 'Hoàn thành',
                $log['notes'] ?? '',
            ];
        }

        $tmpFile = $excelService->buildXlsx($headers, $rows, 'LoTrinhThucTe');
        $filename = 'lo_trinh_thuc_te_' . date('Ymd_His') . '.xlsx';

        return response()->download($tmpFile, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    /**
     * Import Actual Learning Roadmap logs from uploaded Excel (.xlsx) or CSV (.csv).
     */
    public function importActualRoadmap(Request $request, VocabularyExcelService $excelService)
    {
        $user = auth()->user() ?? User::first();
        if (!$user) {
            return redirect()->route('roadmap.index', ['tab' => 'actual'])
                ->with('actual_error', 'Không tìm thấy tài khoản người dùng.');
        }

        $request->validate([
            'actual_excel_file' => 'required|file|max:5120',
            'import_mode' => 'nullable|in:replace,append',
        ], [
            'actual_excel_file.required' => 'Vui lòng chọn file Excel (.xlsx) hoặc CSV (.csv) để tải lên.',
            'actual_excel_file.max' => 'Dung lượng file không được vượt quá 5MB.',
        ]);

        $file = $request->file('actual_excel_file');
        $ext = strtolower($file->getClientOriginalExtension());
        if (!in_array($ext, ['xlsx', 'csv', 'txt'], true)) {
            return redirect()->route('roadmap.index', ['tab' => 'actual'])
                ->with('actual_error', 'Định dạng file không hỗ trợ. Vui lòng dùng file .xlsx hoặc .csv.');
        }

        try {
            $rawRows = $excelService->parseFile($file->getRealPath(), $ext);
        } catch (\Throwable $e) {
            return redirect()->route('roadmap.index', ['tab' => 'actual'])
                ->with('actual_error', 'Không thể đọc file Excel: ' . $e->getMessage());
        }

        if (count($rawRows) < 2) {
            return redirect()->route('roadmap.index', ['tab' => 'actual'])
                ->with('actual_error', 'File không có dữ liệu (cần ít nhất 1 dòng tiêu đề và 1 dòng dữ liệu).');
        }

        // Map headers flexibly (Vietnamese & English)
        $headerRow = array_map(fn ($h) => mb_strtolower(trim((string) $h), 'UTF-8'), $rawRows[0]);
        $colMap = [
            'study_date'     => null,
            'session_label'  => null,
            'hours'          => null,
            'vocab_count'    => null,
            'vocab_detail'   => null,
            'grammar_detail' => null,
            'exams_count'    => null,
            'exam_detail'    => null,
            'status'         => null,
            'notes'          => null,
        ];

        foreach ($headerRow as $idx => $h) {
            if ($colMap['study_date'] === null && (str_contains($h, 'ngày') || str_contains($h, 'ngay') || str_contains($h, 'date'))) {
                $colMap['study_date'] = $idx;
            } elseif ($colMap['session_label'] === null && (str_contains($h, 'buổi') || str_contains($h, 'buoi') || str_contains($h, 'tuần') || str_contains($h, 'session'))) {
                $colMap['session_label'] = $idx;
            } elseif ($colMap['hours'] === null && (str_contains($h, 'giờ') || str_contains($h, 'gio') || str_contains($h, 'hour') || str_contains($h, 'thời lượng'))) {
                $colMap['hours'] = $idx;
            } elseif ($colMap['vocab_count'] === null && (str_contains($h, 'số từ') || str_contains($h, 'so tu') || str_contains($h, 'vocab_count'))) {
                $colMap['vocab_count'] = $idx;
            } elseif ($colMap['vocab_detail'] === null && (str_contains($h, 'từ vựng') || str_contains($h, 'tu vung') || str_contains($h, 'vocab'))) {
                $colMap['vocab_detail'] = $idx;
            } elseif ($colMap['grammar_detail'] === null && (str_contains($h, 'ngữ pháp') || str_contains($h, 'ngu phap') || str_contains($h, 'grammar'))) {
                $colMap['grammar_detail'] = $idx;
            } elseif ($colMap['exams_count'] === null && (str_contains($h, 'số đề') || str_contains($h, 'so de') || str_contains($h, 'exam_count'))) {
                $colMap['exams_count'] = $idx;
            } elseif ($colMap['exam_detail'] === null && (str_contains($h, 'đề thi') || str_contains($h, 'de thi') || str_contains($h, 'exam') || str_contains($h, 'chi tiết đề'))) {
                $colMap['exam_detail'] = $idx;
            } elseif ($colMap['status'] === null && (str_contains($h, 'trạng thái') || str_contains($h, 'trang thai') || str_contains($h, 'status'))) {
                $colMap['status'] = $idx;
            } elseif ($colMap['notes'] === null && (str_contains($h, 'ghi chú') || str_contains($h, 'ghi chu') || str_contains($h, 'note'))) {
                $colMap['notes'] = $idx;
            }
        }

        // Fallback to standard template column positions if headers weren't matched
        $defaults = [
            'study_date' => 0, 'session_label' => 1, 'hours' => 2,
            'vocab_count' => 3, 'vocab_detail' => 4, 'grammar_detail' => 5,
            'exams_count' => 6, 'exam_detail' => 7, 'status' => 8, 'notes' => 9,
        ];
        foreach ($defaults as $k => $pos) {
            if ($colMap[$k] === null && isset($headerRow[$pos])) {
                $colMap[$k] = $pos;
            }
        }

        $parsedLogs = [];
        for ($r = 1; $r < count($rawRows); $r++) {
            $row = $rawRows[$r];
            // Skip completely empty rows
            $nonEmpty = array_filter($row, fn ($v) => trim((string) $v) !== '');
            if (count($nonEmpty) === 0) {
                continue;
            }

            $get = fn (string $key) => ($colMap[$key] !== null && isset($row[$colMap[$key]])) ? trim((string) $row[$colMap[$key]]) : '';

            $rawDate = $get('study_date');
            $normalizedDate = $this->normalizeExcelDate($rawDate);

            $hoursRaw = str_replace(',', '.', $get('hours'));
            $hours = is_numeric($hoursRaw) ? round((float) $hoursRaw, 2) : 0;

            $vocabCountRaw = preg_replace('/[^\d]/', '', $get('vocab_count'));
            $vocabCount = $vocabCountRaw !== '' ? (int) $vocabCountRaw : 0;

            $examsCountRaw = preg_replace('/[^\d]/', '', $get('exams_count'));
            $examsCount = $examsCountRaw !== '' ? (int) $examsCountRaw : 0;

            $rawStatus = mb_strtolower($get('status'), 'UTF-8');
            if (str_contains($rawStatus, 'đang') || str_contains($rawStatus, 'dang') || str_contains($rawStatus, 'progress')) {
                $statusKey = 'in_progress';
                $statusLabel = 'Đang học';
            } elseif (str_contains($rawStatus, 'chưa') || str_contains($rawStatus, 'chua') || str_contains($rawStatus, 'not') || str_contains($rawStatus, 'hủy')) {
                $statusKey = 'not_started';
                $statusLabel = $get('status') ?: 'Chưa đạt';
            } else {
                $statusKey = 'completed';
                $statusLabel = $get('status') ?: 'Hoàn thành';
            }

            $parsedLogs[] = [
                'study_date'         => $normalizedDate['iso'],
                'study_date_display' => $normalizedDate['display'],
                'session_label'      => $get('session_label') ?: ('Buổi ' . (count($parsedLogs) + 1)),
                'hours'              => $hours,
                'vocab_count'        => $vocabCount,
                'vocab_detail'       => $get('vocab_detail'),
                'grammar_detail'     => $get('grammar_detail'),
                'exams_count'        => $examsCount,
                'exam_detail'        => $get('exam_detail'),
                'status'             => $statusKey,
                'status_label'       => $statusLabel,
                'notes'              => $get('notes'),
            ];
        }

        if (count($parsedLogs) === 0) {
            return redirect()->route('roadmap.index', ['tab' => 'actual'])
                ->with('actual_error', 'Không tìm thấy dòng dữ liệu hợp lệ nào trong file Excel.');
        }

        $config = is_array($user->study_goal_config) ? $user->study_goal_config : [];
        $mode = $request->input('import_mode', 'replace');

        if ($mode === 'append' && isset($config['phase1_actual_logs']) && is_array($config['phase1_actual_logs'])) {
            $finalLogs = array_merge($config['phase1_actual_logs'], $parsedLogs);
        } else {
            $finalLogs = $parsedLogs;
        }

        $config['phase1_actual_logs'] = $finalLogs;
        $config['phase1_actual_updated_at'] = Carbon::now()->format('d/m/Y H:i');
        $config['phase1_actual_filename'] = $file->getClientOriginalName();

        $user->study_goal_config = $config;
        $user->save();

        return redirect()->route('roadmap.index', ['tab' => 'actual'])
            ->with('actual_success', 'Đã nhập thành công ' . count($parsedLogs) . ' buổi vào Lộ trình Thực tế từ file "' . $file->getClientOriginalName() . '"!');
    }

    /**
     * Clear all imported Actual Learning Roadmap logs.
     */
    public function clearActualRoadmap()
    {
        $user = auth()->user() ?? User::first();
        if ($user && is_array($user->study_goal_config)) {
            $config = $user->study_goal_config;
            unset($config['phase1_actual_logs'], $config['phase1_actual_updated_at'], $config['phase1_actual_filename']);
            $user->study_goal_config = $config;
            $user->save();
        }

        return redirect()->route('roadmap.index', ['tab' => 'actual'])
            ->with('actual_success', 'Đã xóa dữ liệu Lộ trình Thực tế.');
    }

    /**
     * Compute aggregate statistics comparing Actual Logs vs. Planned Phase 1.
     */
    private function computeActualRoadmapStats(array $logs): array
    {
        $col = collect($logs);
        $totalSessions = $col->count();
        $completedSessions = $col->where('status', 'completed')->count();
        $totalHours = round((float) $col->sum('hours'), 1);
        $totalVocab = (int) $col->sum('vocab_count');
        $totalExams = (int) $col->sum('exams_count');

        $avgHoursPerSession = $totalSessions > 0 ? round($totalHours / $totalSessions, 1) : 0;
        $avgExamsPerSession = $totalSessions > 0 ? round($totalExams / $totalSessions, 1) : 0;

        $hoursPct = min(100, (int) round(($totalHours / 144) * 100));
        $examsPct = min(100, (int) round(($totalExams / 100) * 100));
        $sessionsPct = min(100, (int) round(($totalSessions / 24) * 100));

        // Compare actual hours/session & exams vs planned baseline (6h/session, 100 exams/24 sessions)
        $paceStatus = 'Chưa có dữ liệu';
        if ($totalSessions > 0) {
            if ($avgHoursPerSession >= 6) {
                $paceStatus = 'Đúng / Vượt định mức giờ (' . $avgHoursPerSession . 'h/buổi)';
            } elseif ($avgHoursPerSession >= 4.5) {
                $paceStatus = 'Ổn định (' . $avgHoursPerSession . 'h/buổi)';
            } else {
                $paceStatus = 'Cần tăng thời lượng (' . $avgHoursPerSession . 'h/buổi < 6h)';
            }
        }

        return [
            'total_sessions'       => $totalSessions,
            'completed_sessions'   => $completedSessions,
            'total_hours'          => $totalHours,
            'total_vocab'          => $totalVocab,
            'total_exams'          => $totalExams,
            'avg_hours_session'    => $avgHoursPerSession,
            'avg_exams_session'    => $avgExamsPerSession,
            'hours_pct'            => $hoursPct,
            'exams_pct'            => $examsPct,
            'sessions_pct'         => $sessionsPct,
            'pace_status'          => $paceStatus,
        ];
    }

    /**
     * Normalize Excel serial numbers or text dates (dd/mm/yyyy, yyyy-mm-dd) to display + ISO.
     */
    private function normalizeExcelDate(string $raw): array
    {
        $raw = trim($raw);
        if ($raw === '') {
            return ['iso' => '', 'display' => '—'];
        }

        // Excel serial date (e.g. 46350)
        if (is_numeric($raw) && (float) $raw > 25000 && (float) $raw < 70000) {
            $dt = Carbon::create(1899, 12, 30)->addDays((int) round((float) $raw));
            return ['iso' => $dt->format('Y-m-d'), 'display' => $dt->format('d/m/Y')];
        }

        // dd/mm/yyyy or dd-mm-yyyy
        if (preg_match('/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})$/', $raw, $m)) {
            try {
                $dt = Carbon::createFromDate((int) $m[3], (int) $m[2], (int) $m[1]);
                return ['iso' => $dt->format('Y-m-d'), 'display' => $dt->format('d/m/Y')];
            } catch (\Throwable $e) {
            }
        }

        // yyyy-mm-dd
        try {
            $dt = Carbon::parse($raw);
            return ['iso' => $dt->format('Y-m-d'), 'display' => $dt->format('d/m/Y')];
        } catch (\Throwable $e) {
            return ['iso' => '', 'display' => $raw];
        }
    }
}
