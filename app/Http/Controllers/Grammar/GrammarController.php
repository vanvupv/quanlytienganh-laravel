<?php

namespace App\Http\Controllers\Grammar;

use App\Http\Controllers\Controller;
use App\Models\Grammar\GrammarCategory;
use App\Models\Grammar\GrammarTopic;
use App\Models\Grammar\GrammarLesson;
use App\Models\Grammar\GrammarPeriodicAssessment;
use App\Models\Grammar\GrammarStudyLog;
use Carbon\Carbon;
use Illuminate\Http\Request;

class GrammarController extends Controller
{
    /**
     * Display Grammar Hub: "Ngữ pháp của tôi" (default) or "Lộ trình / Giai đoạn".
     */
    public function index(Request $request)
    {
        $viewMode = $request->query('view', 'my');
        if (!in_array($viewMode, ['my', 'roadmap'], true)) {
            $viewMode = 'my';
        }

        $categories = GrammarCategory::with([
            'topics' => function ($query) {
                $query->orderBy('order', 'asc');
            },
            'topics.lessons' => function ($query) {
                $query->orderBy('order', 'asc');
            },
            'topics.lessons.reviews.customMethod',
            'topics.lessons.progress',
            'topics.lessons.studyLogs',
        ])->orderBy('order', 'asc')->get();

        $dueLessons = collect();
        $periodicDueLessons = collect();
        $allLessons = collect();

        // Preload latest periodic assessment per lesson (single query)
        $periodicMap = [];
        try {
            $periodicRecords = GrammarPeriodicAssessment::orderByDesc('completed_at')->orderByDesc('id')->get();
            foreach ($periodicRecords as $pa) {
                $paDetails = collect($pa->details ?? [])->keyBy('lesson_id');
                foreach (($pa->lesson_ids ?? []) as $lid) {
                    $lidInt = (int) $lid;
                    if (!isset($periodicMap[$lidInt])) {
                        $detailRow = $paDetails->get($lidInt);
                        $periodicMap[$lidInt] = [
                            'assessment_id' => $pa->id,
                            'completed_at' => $pa->completed_at ?: $pa->created_at,
                            'period_type' => $pa->period_type,
                            'score' => is_array($detailRow) ? (int) ($detailRow['score'] ?? $pa->score) : (int) $pa->score,
                            'passed' => is_array($detailRow) ? (bool) ($detailRow['passed'] ?? $pa->passed) : (bool) $pa->passed,
                        ];
                    }
                }
            }
        } catch (\Throwable $e) {
            $periodicMap = [];
        }

        $totalTopics = 0;
        $totalLessons = 0;
        $completedCount = 0;
        $inProgressCount = 0;
        $notStartedCount = 0;
        $studiedCount = 0;
        $masteredCount = 0;
        $overdueCount = 0;
        $fadingCount = 0;
        $totalStudyOnlyMinutes = 0;
        $totalReviewOnlyMinutes = 0;
        $totalSessions = 0;
        $categoryBreakdown = [];

        // Calculate SRS status & study metrics for each category, topic, and lesson
        foreach ($categories as $catIndex => $cat) {
            $catTopicsCount = $cat->topics->count();
            $catLessonsCount = 0;
            $catCompletedCount = 0;
            $catInProgressCount = 0;
            $catDueCount = 0;
            $catTotalMinutes = 0;

            $totalTopics += $catTopicsCount;

            // Map category to difficulty level (Cơ bản / Trung bình / Nâng cao)
            $catNameLower = mb_strtolower($cat->name ?? '');
            if (str_contains($catNameLower, 'nâng cao') || str_contains($catNameLower, 'giai đoạn 3') || $catIndex >= 2) {
                $levelKey = 'advanced';
                $levelLabel = 'Nâng cao';
            } elseif (str_contains($catNameLower, 'phát triển') || str_contains($catNameLower, 'trung bình') || str_contains($catNameLower, 'giai đoạn 2') || $catIndex === 1) {
                $levelKey = 'intermediate';
                $levelLabel = 'Trung bình';
            } else {
                $levelKey = 'basic';
                $levelLabel = 'Cơ bản';
            }

            $cat->level_key = $levelKey;
            $cat->level_label = $levelLabel;

            foreach ($cat->topics as $topic) {
                $topicLessonsCount = $topic->lessons->count();
                $topicCompletedCount = 0;
                $topicInProgressCount = 0;
                $topicDueCount = 0;

                foreach ($topic->lessons as $lesson) {
                    $totalLessons++;
                    $catLessonsCount++;

                    $lesson->category_id = $cat->id;
                    $lesson->category_name = $cat->name;
                    $lesson->category_order = $catIndex + 1;
                    $lesson->topic_id = $topic->id;
                    $lesson->topic_title = $topic->title;
                    $lesson->level_key = $levelKey;
                    $lesson->level_label = $levelLabel;

                    // SRS & Periodic Assessment defaults
                    $lesson->srs_status = null;
                    $lesson->memory_strength = 100;
                    $lesson->next_review_at = null;
                    $lesson->periodic_status = null;
                    $lesson->periodic_label = null;
                    $lesson->periodic_tooltip = null;
                    $lesson->periodic_score = null;
                    $lesson->periodic_next_at = null;
                    $lesson->periodic_days_left = null;

                    $studyMinutes = (int) $lesson->studyLogs->sum('study_time');
                    $reviewMinutes = (int) $lesson->studyLogs->sum('review_time');
                    $sessionsCount = (int) $lesson->studyLogs->sum('sessions_count');

                    $lesson->study_minutes = $studyMinutes;
                    $lesson->review_minutes = $reviewMinutes;
                    $lesson->total_minutes = $studyMinutes + $reviewMinutes;
                    $lesson->sessions_count = $sessionsCount;

                    $totalStudyOnlyMinutes += $studyMinutes;
                    $totalReviewOnlyMinutes += $reviewMinutes;
                    $totalSessions += $sessionsCount;
                    $catTotalMinutes += $lesson->total_minutes;

                    $reviews = $lesson->reviews->sortByDesc('created_at');
                    $latestReview = $reviews->first();
                    $lesson->reviews_count = $reviews->count();
                    $lesson->latest_score = $latestReview ? (int) $latestReview->score : null;

                    // Evaluate 2-of-3 completion criteria
                    $criteria = $lesson->evaluateCompletionCriteria();
                    $lesson->completion_criteria = $criteria;
                    $lesson->met_criteria_count = $criteria['met_count'];
                    $isCompleted = $criteria['is_passed'];
                    $lesson->is_completed = $isCompleted;

                    if (!$isCompleted) {
                        $hasActivity = $criteria['met_count'] > 0
                            || $lesson->progress->isNotEmpty()
                            || $lesson->reviews_count > 0
                            || $lesson->total_minutes > 0;

                        if ($hasActivity) {
                            $lesson->status_key = 'in_progress';
                            $lesson->status_label = 'Đang học';
                            $lesson->is_studied = true;
                            $inProgressCount++;
                            $studiedCount++;
                            $catInProgressCount++;
                            $topicInProgressCount++;
                        } else {
                            $lesson->status_key = 'not_started';
                            $lesson->status_label = 'Chưa học';
                            $lesson->is_studied = false;
                            $notStartedCount++;
                        }
                        $allLessons->push($lesson);
                        continue;
                    }

                    $lesson->is_studied = true;
                    $studiedCount++;
                    $completedCount++;
                    $catCompletedCount++;
                    $topicCompletedCount++;

                    // Count consecutive passed reviews (score >= 80)
                    $consecutivePasses = 0;
                    foreach ($reviews as $rev) {
                        if ($rev->score >= 80) {
                            $consecutivePasses++;
                        } else {
                            break;
                        }
                    }

                    // SRS interval calculation
                    if ($latestReview && $latestReview->score < 80) {
                        $intervalDays = 1;
                    } else {
                        switch ($consecutivePasses) {
                            case 0:
                            case 1:
                                $intervalDays = 1;
                                break;
                            case 2:
                                $intervalDays = 3;
                                break;
                            case 3:
                                $intervalDays = 7;
                                break;
                            case 4:
                                $intervalDays = 14;
                                break;
                            default:
                                $intervalDays = 30;
                                break;
                        }
                    }

                    $lastActivityDate = $latestReview
                        ? $latestReview->created_at
                        : ($criteria['completed_at'] ?: now());

                    $nextReviewDate = $lastActivityDate->copy()->addDays($intervalDays);
                    $lesson->next_review_at = $nextReviewDate;

                    $daysPastDue = now()->diffInDays($nextReviewDate, false);

                    if ($daysPastDue < 0) {
                        $lesson->srs_status = 'Cần ôn tập';
                        $lesson->status_key = 'overdue';
                        $lesson->status_label = 'Cần ôn tập';
                        $lesson->memory_strength = max(10, 100 - (abs($daysPastDue) * 10));
                        $overdueCount++;
                        $catDueCount++;
                        $topicDueCount++;
                        $dueLessons->push($lesson);
                    } elseif ($daysPastDue <= 1) {
                        $lesson->srs_status = 'Đang phai nhạt';
                        $lesson->status_key = 'fading';
                        $lesson->status_label = 'Đang phai nhạt';
                        $lesson->memory_strength = 75;
                        $fadingCount++;
                        $catDueCount++;
                        $topicDueCount++;
                        $dueLessons->push($lesson);
                    } else {
                        $lesson->srs_status = 'Đã thuộc';
                        $lesson->status_key = 'mastered';
                        $lesson->status_label = 'Đã thuộc';
                        $lesson->memory_strength = 100;
                        $masteredCount++;
                    }

                    // Periodic Assessment (Weekly 7-day cycle) reminder for completed lessons
                    $lastPeriodic = $periodicMap[$lesson->id] ?? null;
                    if ($lastPeriodic && $lastPeriodic['completed_at']) {
                        $cycleDays = ($lastPeriodic['period_type'] === 'monthly') ? 30 : 7;
                        $nextPeriodicAt = $lastPeriodic['completed_at']->copy()->addDays($cycleDays);
                        $daysLeft = (int) now()->startOfDay()->diffInDays($nextPeriodicAt->copy()->startOfDay(), false);

                        $lesson->periodic_score = $lastPeriodic['score'];
                        $lesson->periodic_next_at = $nextPeriodicAt;
                        $lesson->periodic_days_left = $daysLeft;

                        if ($daysLeft <= 0) {
                            $lesson->periodic_status = 'due';
                            $lesson->periodic_label = 'Đến hạn ĐG';
                            $lesson->periodic_tooltip = 'Đã đến/quá hạn đánh giá định kỳ (lần trước: ' . $lastPeriodic['completed_at']->format('d/m/Y') . ' · ' . $lastPeriodic['score'] . 'đ)';
                            $periodicDueLessons->push($lesson);
                        } elseif ($daysLeft <= 2) {
                            $lesson->periodic_status = 'soon';
                            $lesson->periodic_label = 'Sắp ĐG (' . $daysLeft . 'n)';
                            $lesson->periodic_tooltip = 'Sắp đến hạn đánh giá định kỳ vào ' . $nextPeriodicAt->format('d/m/Y') . ' (lần trước: ' . $lastPeriodic['score'] . 'đ)';
                            $periodicDueLessons->push($lesson);
                        } else {
                            $lesson->periodic_status = 'ok';
                            $lesson->periodic_label = 'ĐG: ' . $lastPeriodic['score'] . 'đ';
                            $lesson->periodic_tooltip = 'Đã đánh giá ' . $lastPeriodic['completed_at']->format('d/m/Y') . ' (' . $lastPeriodic['score'] . 'đ) · Hạn tới: ' . $nextPeriodicAt->format('d/m/Y');
                        }
                    } else {
                        $completedAt = $criteria['completed_at'] ?: now();
                        $nextPeriodicAt = $completedAt->copy()->addDays(7);
                        $daysLeft = (int) now()->startOfDay()->diffInDays($nextPeriodicAt->copy()->startOfDay(), false);
                        $lesson->periodic_next_at = $nextPeriodicAt;
                        $lesson->periodic_days_left = $daysLeft;

                        if ($daysLeft <= 0) {
                            $lesson->periodic_status = 'due';
                            $lesson->periodic_label = 'Đến hạn ĐG';
                            $lesson->periodic_tooltip = 'Đã hoàn thành hơn 7 ngày nhưng chưa có buổi đánh giá định kỳ nào';
                            $periodicDueLessons->push($lesson);
                        } elseif ($daysLeft <= 2) {
                            $lesson->periodic_status = 'soon';
                            $lesson->periodic_label = 'Sắp ĐG (' . $daysLeft . 'n)';
                            $lesson->periodic_tooltip = 'Sắp đến lịch đánh giá định kỳ đầu tiên vào ' . $nextPeriodicAt->format('d/m/Y');
                            $periodicDueLessons->push($lesson);
                        } else {
                            $lesson->periodic_status = 'pending';
                            $lesson->periodic_label = 'Chưa ĐG';
                            $lesson->periodic_tooltip = 'Chưa đánh giá định kỳ · Gợi ý đánh giá vào ' . $nextPeriodicAt->format('d/m/Y') . ' (còn ' . $daysLeft . ' ngày)';
                        }
                    }

                    $allLessons->push($lesson);
                }

                $topic->lessons_count = $topicLessonsCount;
                $topic->completed_count = $topicCompletedCount;
                $topic->in_progress_count = $topicInProgressCount;
                $topic->studied_count = $topicCompletedCount + $topicInProgressCount;
                $topic->due_count = $topicDueCount;
                $topic->progress_percent = $topicLessonsCount > 0
                    ? (int) round(($topicCompletedCount / $topicLessonsCount) * 100)
                    : 0;
                $topic->in_progress_percent = $topicLessonsCount > 0
                    ? (int) round(($topicInProgressCount / $topicLessonsCount) * 100)
                    : 0;
            }

            $cat->topics_count = $catTopicsCount;
            $cat->lessons_count = $catLessonsCount;
            $cat->completed_count = $catCompletedCount;
            $cat->in_progress_count = $catInProgressCount;
            $cat->studied_count = $catCompletedCount + $catInProgressCount;
            $cat->due_count = $catDueCount;
            $cat->total_minutes = $catTotalMinutes;
            $cat->progress_percent = $catLessonsCount > 0
                ? (int) round(($catCompletedCount / $catLessonsCount) * 100)
                : 0;
            $cat->in_progress_percent = $catLessonsCount > 0
                ? (int) round(($catInProgressCount / $catLessonsCount) * 100)
                : 0;

            $categoryBreakdown[] = [
                'id' => $cat->id,
                'name' => $cat->name,
                'level_key' => $levelKey,
                'level_label' => $levelLabel,
                'topics_count' => $catTopicsCount,
                'total' => $catLessonsCount,
                'completed' => $catCompletedCount,
                'in_progress' => $catInProgressCount,
                'studied' => $catCompletedCount + $catInProgressCount,
                'due' => $catDueCount,
                'progress_percent' => $cat->progress_percent,
                'total_minutes' => $catTotalMinutes,
            ];
        }

        // Monthly study/review time breakdown
        $monthlyMap = [];
        $studyLogs = GrammarStudyLog::all(['session_date', 'study_time', 'review_time', 'created_at']);
        foreach ($studyLogs as $log) {
            $rawDate = $log->session_date ?: $log->created_at;
            if (!$rawDate) {
                continue;
            }
            try {
                $dt = Carbon::parse($rawDate);
            } catch (\Throwable $e) {
                continue;
            }
            $ymKey = $dt->format('Y-m');
            if (!isset($monthlyMap[$ymKey])) {
                $monthlyMap[$ymKey] = [
                    'key' => $ymKey,
                    'year' => (int) $dt->format('Y'),
                    'month' => (int) $dt->format('m'),
                    'label' => 'Tháng ' . $dt->format('m/Y'),
                    'study_minutes' => 0,
                    'review_minutes' => 0,
                    'total_minutes' => 0,
                ];
            }
            $sMin = (int) ($log->study_time ?? 0);
            $rMin = (int) ($log->review_time ?? 0);
            $monthlyMap[$ymKey]['study_minutes'] += $sMin;
            $monthlyMap[$ymKey]['review_minutes'] += $rMin;
            $monthlyMap[$ymKey]['total_minutes'] += ($sMin + $rMin);
        }

        krsort($monthlyMap);
        $monthlyTimeBreakdown = array_values($monthlyMap);
        $availableTimeYears = collect($monthlyTimeBreakdown)->pluck('year')->unique()->sortDesc()->values()->all();

        $grammarStats = [
            'totalCategories' => $categories->count(),
            'totalTopics' => $totalTopics,
            'totalLessons' => $totalLessons,
            'studiedCount' => $studiedCount,
            'unstudiedCount' => $notStartedCount,
            'completedCount' => $completedCount,
            'inProgressCount' => $inProgressCount,
            'notStartedCount' => $notStartedCount,
            'completionRate' => $totalLessons > 0 ? (int) round(($completedCount / $totalLessons) * 100) : 0,
            'masteredCount' => $masteredCount,
            'overdueCount' => $overdueCount,
            'fadingCount' => $fadingCount,
            'dueCount' => $overdueCount + $fadingCount,
            'totalStudyOnlyMinutes' => $totalStudyOnlyMinutes,
            'totalReviewOnlyMinutes' => $totalReviewOnlyMinutes,
            'totalStudyMinutes' => $totalStudyOnlyMinutes + $totalReviewOnlyMinutes,
            'totalSessions' => $totalSessions,
            'categoryBreakdown' => $categoryBreakdown,
            'monthlyTimeBreakdown' => $monthlyTimeBreakdown,
            'availableTimeYears' => $availableTimeYears,
        ];

        return view('grammars.gram', compact('categories', 'allLessons', 'dueLessons', 'periodicDueLessons', 'grammarStats', 'viewMode'));
    }

    /**
     * Admin Panel Dashboard for Grammar Management.
     */
    public function adminIndex()
    {
        $categoriesCount = GrammarCategory::count();
        $topicsCount = GrammarTopic::count();
        $lessonsCount = GrammarLesson::count();

        $categories = GrammarCategory::withCount('topics')->orderBy('order', 'asc')->get();
        $topics = GrammarTopic::withCount('lessons')->with('category')->orderBy('order', 'asc')->get();
        $lessons = GrammarLesson::with('topic.category')->orderBy('order', 'asc')->paginate(10);

        // --- STUDY ANALYTICS (TỔNG KẾT HỌC TẬP GIAI ĐOẠN 1) ---
        $stage1 = GrammarCategory::where('order', 1)->first();
        $totalStage1Time = 0;
        $totalStage1Sessions = 0;
        $lessonsStats = collect();
        $overallScore = 0;
        $reviewedLessonsCount = 0;
        $totalLessonsInStage1 = 0;

        if ($stage1) {
            $stage1LessonIds = GrammarLesson::whereHas('topic', function ($query) use ($stage1) {
                $query->where('category_id', $stage1->id);
            })->pluck('id');

            $totalLessonsInStage1 = $stage1LessonIds->count();

            // Total study and review times in Giai đoạn 1 (in minutes)
            $stage1StudyTime = \App\Models\Grammar\GrammarStudyLog::whereIn('lesson_id', $stage1LessonIds)->sum('study_time');
            $stage1ReviewTime = \App\Models\Grammar\GrammarStudyLog::whereIn('lesson_id', $stage1LessonIds)->sum('review_time');
            $totalStage1Time = $stage1StudyTime + $stage1ReviewTime;

            // Total sessions in Giai đoạn 1
            $totalStage1Sessions = \App\Models\Grammar\GrammarStudyLog::whereIn('lesson_id', $stage1LessonIds)->sum('sessions_count');

            // Lessons study/review statistics
            $lessonsStats = GrammarLesson::whereHas('topic', function ($query) use ($stage1) {
                $query->where('category_id', $stage1->id);
            })->with(['studyLogs', 'sectionReviews'])
              ->orderBy('order', 'asc')
              ->get()
              ->map(function ($lesson) {
                  $learnTime = $lesson->studyLogs->sum('study_time');
                  $revTime = $lesson->studyLogs->sum('review_time');
                  $sessions = $lesson->studyLogs->sum('sessions_count');
                  
                  $sections = $lesson->sectionReviews;
                  $passedSections = $sections->where('status', 'Đạt')->count();
                  $totalSections = $sections->count();
                  
                  $averageScore = $totalSections > 0 ? round($sections->avg('review_score')) : 0;

                  return [
                      'id' => $lesson->id,
                      'title' => $lesson->title,
                      'study_time' => $learnTime,
                      'review_time' => $revTime,
                      'sessions_count' => $sessions,
                      'sections' => $sections,
                      'passed_sections' => $passedSections,
                      'total_sections' => $totalSections,
                      'average_score' => $averageScore,
                  ];
              });

            // Count lessons reviewed (review_time > 0)
            $reviewedLessonsCount = $lessonsStats->where('review_time', '>', 0)->count();

            // Calculate overall average grammar score for active lessons
            $reviewedLessons = $lessonsStats->where('sessions_count', '>', 0);
            $overallScore = $reviewedLessons->count() > 0 ? round($reviewedLessons->avg('average_score')) : 0;
        }

        return view('grammars.admin.index', compact(
            'categoriesCount', 
            'topicsCount', 
            'lessonsCount',
            'categories',
            'topics',
            'lessons',
            'totalStage1Time',
            'totalStage1Sessions',
            'lessonsStats',
            'overallScore',
            'reviewedLessonsCount',
            'totalLessonsInStage1'
        ));
    }
}
