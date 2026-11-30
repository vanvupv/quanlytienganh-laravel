<?php

namespace App\Http\Controllers;

use App\Models\Grammar\GrammarLesson;
use App\Models\Grammar\GrammarStudyLog;
use App\Models\Listening\ListeningSession;
use App\Models\User;
use App\Models\UserAssessment;
use App\Models\Vocabulary\VocabReview;
use App\Models\Vocabulary\VocabStudyLog;
use Carbon\Carbon;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index()
    {
        $user = auth()->user() ?? User::first();

        $learnedVocabCount = 0;
        $weeklySessionsCount = 0;
        $studiedGrammarCount = 0;
        $completedListeningCount = 0;
        $userLevel = 'Chưa cập nhật';
        $userGoal = 'Chưa thiết lập';

        $totalGrammarLessons = max(1, GrammarLesson::count());

        $defaultGoalConfig = [
            'start_date' => Carbon::now()->startOfMonth()->toDateString(),
            'target_date' => Carbon::now()->addMonths(3)->toDateString(),
            'target_vocab' => 1000,
            'target_weekly_sessions' => 5,
            'target_grammar_lessons' => $totalGrammarLessons,
            'target_listening_sessions' => 15,
            'note' => 'Tập trung hoàn thành đều đặn từ vựng, ngữ pháp và luyện nghe mỗi tuần.',
        ];

        $goalConfig = $defaultGoalConfig;

        if ($user) {
            if (is_array($user->study_goal_config)) {
                $goalConfig = array_merge($defaultGoalConfig, $user->study_goal_config);
            }

            // 1. Tổng số từ vựng đã học
            $learnedVocabCount = VocabStudyLog::where('user_id', $user->id)
                ->distinct('word_id')
                ->count('word_id');

            // 2. Số buổi học trong tuần hiện tại (Thứ 2 -> Chủ nhật)
            $weekStart = Carbon::now()->startOfWeek();
            $weekEnd = Carbon::now()->endOfWeek();

            $grammarDates = GrammarStudyLog::whereBetween('session_date', [
                $weekStart->toDateString(),
                $weekEnd->toDateString(),
            ])->pluck('session_date')->map(fn ($d) => Carbon::parse($d)->toDateString());

            $vocabLogDates = VocabStudyLog::where('user_id', $user->id)
                ->whereBetween('updated_at', [$weekStart, $weekEnd])
                ->pluck('updated_at')->map(fn ($d) => Carbon::parse($d)->toDateString());

            $vocabReviewDates = VocabReview::where('user_id', $user->id)
                ->whereBetween('created_at', [$weekStart, $weekEnd])
                ->pluck('created_at')->map(fn ($d) => Carbon::parse($d)->toDateString());

            $listeningDates = ListeningSession::where('user_id', $user->id)
                ->whereBetween('listened_at', [$weekStart, $weekEnd])
                ->pluck('listened_at')->map(fn ($d) => Carbon::parse($d)->toDateString());

            $assessmentDates = UserAssessment::where('user_id', $user->id)
                ->whereBetween('created_at', [$weekStart, $weekEnd])
                ->pluck('created_at')->map(fn ($d) => Carbon::parse($d)->toDateString());

            $weeklySessionsCount = collect()
                ->merge($grammarDates)
                ->merge($vocabLogDates)
                ->merge($vocabReviewDates)
                ->merge($listeningDates)
                ->merge($assessmentDates)
                ->unique()
                ->count();

            // 3. Ngữ pháp đã học & Luyện nghe hoàn thành
            $studiedGrammarCount = GrammarStudyLog::distinct('lesson_id')->count('lesson_id');
            $completedListeningCount = ListeningSession::where('user_id', $user->id)->count();

            // 4. Trình độ bản thân & Mục tiêu
            if (!empty($user->english_level)) {
                $userLevel = $user->english_level;
            }
            if (!empty($user->target_goal)) {
                $userGoal = $user->target_goal;
            }
        }

        // Tính % tiến độ từng hạng mục (giới hạn 0 - 100%)
        $vocabTarget = max(1, (int) ($goalConfig['target_vocab'] ?? 1000));
        $weeklyTarget = max(1, (int) ($goalConfig['target_weekly_sessions'] ?? 5));
        $grammarTarget = max(1, (int) ($goalConfig['target_grammar_lessons'] ?? $totalGrammarLessons));
        $listeningTarget = max(1, (int) ($goalConfig['target_listening_sessions'] ?? 15));

        $vocabPercent = min(100, (int) round(($learnedVocabCount / $vocabTarget) * 100));
        $weeklyPercent = min(100, (int) round(($weeklySessionsCount / $weeklyTarget) * 100));
        $grammarPercent = min(100, (int) round(($studiedGrammarCount / $grammarTarget) * 100));
        $listeningPercent = min(100, (int) round(($completedListeningCount / $listeningTarget) * 100));

        // Tiến độ tổng thể hoàn thành mục tiêu lớn
        $overallProgress = (int) round(($vocabPercent + $weeklyPercent + $grammarPercent + $listeningPercent) / 4);

        // Đếm ngược ngày hoàn thành
        $daysRemaining = null;
        if (!empty($goalConfig['target_date'])) {
            $targetDate = Carbon::parse($goalConfig['target_date'])->startOfDay();
            $daysRemaining = Carbon::now()->startOfDay()->diffInDays($targetDate, false);
        }

        $goalProgress = [
            'overall_percent' => $overallProgress,
            'days_remaining' => $daysRemaining,
            'items' => [
                [
                    'label' => 'Từ vựng đã học',
                    'current' => $learnedVocabCount,
                    'target' => $vocabTarget,
                    'unit' => 'từ',
                    'percent' => $vocabPercent,
                    'color' => '#2563eb',
                    'bg' => 'rgba(37, 99, 235, 0.1)',
                    'icon' => '📚',
                ],
                [
                    'label' => 'Buổi học tuần này',
                    'current' => $weeklySessionsCount,
                    'target' => $weeklyTarget,
                    'unit' => 'buổi',
                    'percent' => $weeklyPercent,
                    'color' => '#10b981',
                    'bg' => 'rgba(16, 185, 129, 0.1)',
                    'icon' => '📅',
                ],
                [
                    'label' => 'Bài ngữ pháp đã học',
                    'current' => $studiedGrammarCount,
                    'target' => $grammarTarget,
                    'unit' => 'bài',
                    'percent' => $grammarPercent,
                    'color' => '#f59e0b',
                    'bg' => 'rgba(245, 158, 11, 0.1)',
                    'icon' => '📖',
                ],
                [
                    'label' => 'Buổi luyện nghe',
                    'current' => $completedListeningCount,
                    'target' => $listeningTarget,
                    'unit' => 'buổi',
                    'percent' => $listeningPercent,
                    'color' => '#8b5cf6',
                    'bg' => 'rgba(139, 92, 246, 0.1)',
                    'icon' => '🎧',
                ],
            ],
        ];

        return view('welcome', compact(
            'learnedVocabCount',
            'weeklySessionsCount',
            'userLevel',
            'userGoal',
            'goalConfig',
            'goalProgress'
        ));
    }

    public function updateGoal(Request $request)
    {
        $user = auth()->user() ?? User::first();
        if (!$user) {
            return redirect()->route('home')->with('error', 'Không tìm thấy tài khoản người dùng.');
        }

        $validated = $request->validate([
            'english_level' => 'nullable|string|max:100',
            'target_goal' => 'required|string|max:150',
            'start_date' => 'nullable|date',
            'target_date' => 'nullable|date',
            'target_vocab' => 'required|integer|min:1|max:50000',
            'target_weekly_sessions' => 'required|integer|min:1|max:7',
            'target_grammar_lessons' => 'required|integer|min:1|max:500',
            'target_listening_sessions' => 'required|integer|min:1|max:500',
            'note' => 'nullable|string|max:300',
        ]);

        if (!empty($validated['english_level'])) {
            $user->english_level = $validated['english_level'];
        }
        $user->target_goal = $validated['target_goal'];
        $existingConfig = is_array($user->study_goal_config) ? $user->study_goal_config : [];
        $user->study_goal_config = array_merge($existingConfig, [
            'start_date' => $validated['start_date'] ?? Carbon::now()->toDateString(),
            'target_date' => $validated['target_date'] ?? null,
            'target_vocab' => (int) $validated['target_vocab'],
            'target_weekly_sessions' => (int) $validated['target_weekly_sessions'],
            'target_grammar_lessons' => (int) $validated['target_grammar_lessons'],
            'target_listening_sessions' => (int) $validated['target_listening_sessions'],
            'note' => $validated['note'] ?? '',
        ]);
        $user->save();

        return redirect()->route('home')->with('goal_success', 'Đã cập nhật mục tiêu học tập thành công!');
    }
}
