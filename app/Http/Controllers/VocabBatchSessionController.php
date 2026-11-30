<?php

namespace App\Http\Controllers;

use App\Models\Vocabulary\VocabBatchSession;
use App\Models\Vocabulary\VocabBatchSessionItem;
use App\Models\Vocabulary\VocabWord;
use App\Services\VocabularyExcelService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class VocabBatchSessionController extends Controller
{
    private function currentUserId(): int
    {
        return Auth::id() ?? 1;
    }

    /**
     * Dashboard: 20 phiên Vòng 1 (2000 từ) + Vòng 2 lọc từ sai + Vòng 3 & Ôn nhanh 100 từ hay quên.
     */
    public function index()
    {
        $userId = $this->currentUserId();
        $totalVocabWords = VocabWord::count();

        // Lấy toàn bộ phiên của user
        $allSessions = VocabBatchSession::where('user_id', $userId)
            ->orderByDesc('id')
            ->get();

        // Map phiên mới nhất & tổng số lần ôn cho từng phiên Vòng 1 (1..20)
        $r1LatestByNum = [];
        $r1ReviewCountByNum = [];
        foreach ($allSessions->where('round_number', 1) as $s) {
            if (!isset($r1LatestByNum[$s->session_number])) {
                $r1LatestByNum[$s->session_number] = $s;
            }
            $r1ReviewCountByNum[$s->session_number] = ($r1ReviewCountByNum[$s->session_number] ?? 0) + 1;
        }

        // Xây dựng 20 phiên chuẩn Vòng 1 (2.000 từ / 100 từ mỗi phiên)
        $round1Slots = [];
        $r1CompletedCount = 0; // Chỉ tính là "Đã xong" khi đạt 10/10 (đúng 100/100 từ)
        $r1AttemptedCount = 0; // Số phiên đã từng làm
        $r1CompletedWords = 0; // Tổng số từ đã làm đúng trong Vòng 1

        for ($i = 1; $i <= 20; $i++) {
            $start = (($i - 1) * 100) + 1;
            $end = $i * 100;
            $latest = $r1LatestByNum[$i] ?? null;

            $correctCount = $latest ? (int) $latest->correct_count : 0;
            $score10 = round(($correctCount / 100) * 10, 1);
            $isMastered10 = $latest && $correctCount >= 100;
            $isPassed = $latest && $score10 >= 8.0;
            $remainingTo100 = max(0, 100 - $correctCount);

            if ($latest) {
                $r1AttemptedCount++;
                $r1CompletedWords += min(100, $correctCount);
            }
            if ($isMastered10) {
                $r1CompletedCount++;
            }

            $alertLevel = 'none';
            $alertText = '';
            if ($latest) {
                if ($isMastered10) {
                    $alertLevel = 'green';
                    $alertText = '🟢 Đạt 10/10 (100/100 từ) — Đã hoàn thành tuyệt đối!';
                } elseif ($score10 >= 8.0) {
                    $alertLevel = 'yellow';
                    $alertText = "🟡 Đã qua ({$score10}/10) nhưng còn {$remainingTo100} từ chưa đạt — ôn nốt để đạt 10/10!";
                } else {
                    $alertLevel = 'red';
                    $alertText = "🔴 Chưa qua ({$score10}/10 • {$correctCount}/100 từ) — cần ôn tập lại ngay để đạt ≥ 8/10!";
                }
            }

            $round1Slots[] = [
                'session_number' => $i,
                'start' => $start,
                'end' => $end,
                'latest' => $latest,
                'review_count' => $r1ReviewCountByNum[$i] ?? 0,
                'correct_count' => $correctCount,
                'score10' => $score10,
                'is_mastered_10' => $isMastered10,
                'is_passed' => $isPassed,
                'remaining_to_100' => $remainingTo100,
                'alert_level' => $alertLevel,
                'alert_text' => $alertText,
            ];
        }

        // Tính danh sách từ sai / chưa nhớ cho Vòng 2 (từ Vòng 1) và Vòng 3 (từ Vòng 2)
        $round2WordIds = $this->getFilteredWordIds($userId, 1, 2);
        $round3WordIds = $this->getFilteredWordIds($userId, 2, 3);
        $mostMissedWordIds = $this->getMostMissedWordIds($userId, 100);

        // Thống kê tổng quan
        $totalDurationSeconds = (int) $allSessions->sum('duration_seconds');
        $totalAnsweredItems = (int) $allSessions->sum(function ($s) {
            return $s->correct_count + $s->wrong_count + $s->skipped_count;
        });
        $avgSecondsPerWord = $totalAnsweredItems > 0
            ? round($totalDurationSeconds / $totalAnsweredItems, 1)
            : 0;

        // Tổng số từ hiện đang cần ôn lại (còn sai / gắn cờ ở lần gần nhất)
        $pendingWrongCount = count($round2WordIds);
        $r1ProgressPct = (int) round(($r1CompletedWords / 2000) * 100);

        $recentSessions = $allSessions->take(20);

        return view('vocabularies.sessions.index', compact(
            'totalVocabWords',
            'round1Slots',
            'r1CompletedCount',
            'r1AttemptedCount',
            'r1CompletedWords',
            'r1ProgressPct',
            'round2WordIds',
            'round3WordIds',
            'mostMissedWordIds',
            'pendingWrongCount',
            'totalDurationSeconds',
            'avgSecondsPerWord',
            'recentSessions'
        ));
    }

    /**
     * Bắt đầu hoặc tiếp tục một phiên ôn tập (Vòng 1 / Vòng 2 / Vòng 3 / Ôn lại từ sai / Tùy chỉnh).
     */
    public function start(Request $request)
    {
        $userId = $this->currentUserId();
        $roundNumber = (int) $request->input('round_number', 1);
        $sessionNumber = max(1, (int) $request->input('session_number', 1));
        $forceNew = (bool) $request->input('force_new', false);
        $retrySessionId = $request->input('retry_session_id');
        $quickMissed = (bool) $request->input('quick_missed', false);
        $srsDue = (bool) $request->input('srs_due', false);

        // Nếu đang làm dở phiên cùng round & session_number (Vòng 1) và không ép tạo mới -> mở tiếp luôn
        if (!$forceNew && !$retrySessionId && !$quickMissed && !$srsDue && $roundNumber === 1) {
            $existing = VocabBatchSession::where('user_id', $userId)
                ->where('round_number', 1)
                ->where('session_number', $sessionNumber)
                ->where('status', 'in_progress')
                ->latest('id')
                ->first();

            if ($existing) {
                return redirect()->route('vocabulary.sessions.practice', $existing->id);
            }
        }

        $words = collect();
        $title = '';
        $rangeStart = null;
        $rangeEnd = null;

        if ($retrySessionId) {
            // Ôn lại các từ sai / chưa làm / sai + chưa làm của 1 phiên cụ thể
            $sourceSession = VocabBatchSession::where('user_id', $userId)->findOrFail($retrySessionId);
            $retryMode = (string) $request->input('retry_mode', 'wrong');
            if (!in_array($retryMode, ['wrong', 'pending', 'wrong_and_pending'], true)) {
                $retryMode = 'wrong';
            }

            $itemsQuery = $sourceSession->items()->orderBy('item_order');
            if ($retryMode === 'pending') {
                $itemsQuery->where('result', 'pending');
            } elseif ($retryMode === 'wrong_and_pending') {
                $itemsQuery->where(function ($q) {
                    $q->whereIn('result', ['wrong', 'skipped', 'pending'])
                      ->orWhere('is_flagged', true);
                });
            } else {
                $itemsQuery->where(function ($q) {
                    $q->whereIn('result', ['wrong', 'skipped'])
                      ->orWhere('is_flagged', true);
                });
            }

            $selectedWordIds = $itemsQuery->pluck('word_id')->unique()->values();

            if ($selectedWordIds->isEmpty()) {
                $emptyMsg = match ($retryMode) {
                    'pending' => 'Phiên này không còn từ chưa làm nào!',
                    'wrong_and_pending' => 'Phiên này đã đúng toàn bộ, không còn từ sai hay chưa làm!',
                    default => 'Phiên này không còn từ sai nào cần ôn lại!',
                };
                return redirect()->route('vocabulary.sessions.summary', $sourceSession->id)
                    ->with('success', $emptyMsg);
            }

            $words = $this->loadWordsPreservingOrder($selectedWordIds->all());
            $roundNumber = min(3, max(2, $sourceSession->round_number + 1));
            $sessionNumber = (int) (VocabBatchSession::where('user_id', $userId)->where('round_number', $roundNumber)->max('session_number') ?? 0) + 1;
            $modeLabel = match ($retryMode) {
                'pending' => 'Ôn từ chưa làm',
                'wrong_and_pending' => 'Ôn từ sai & chưa làm',
                default => 'Ôn lại từ sai',
            };
            $title = "{$modeLabel} — {$sourceSession->title} ({$words->count()} từ)";
        } elseif ($srsDue) {
            // Ôn các từ ĐẾN HẠN theo Spaced Repetition (ưu tiên Box 1 / quá hạn lâu nhất, tối đa 100 từ/phiên)
            // Hỗ trợ lọc riêng theo Khối 100 từ nếu có tham số slot (1..20)
            $dueSlot = (int) $request->input('slot', 0);
            $allowedWordIds = null;
            if ($dueSlot >= 1 && $dueSlot <= 20) {
                $allowedWordIds = VocabWord::orderByRaw('COALESCE(sort_order, 9999999) ASC')
                    ->orderBy('id')
                    ->skip(($dueSlot - 1) * 100)
                    ->take(100)
                    ->pluck('id')
                    ->flip();
            }

            $srsMap = $this->computeSrsMapForUser($userId);
            $dueWordIds = collect($srsMap)
                ->filter(function ($info, $wid) use ($allowedWordIds) {
                    if (!$info['is_due']) {
                        return false;
                    }
                    return $allowedWordIds === null || $allowedWordIds->has((int) $wid);
                })
                ->sortBy([
                    ['box', 'asc'],
                    ['next_review_ts', 'asc'],
                ])
                ->keys()
                ->take(100)
                ->map(fn ($id) => (int) $id)
                ->values()
                ->all();

            if (empty($dueWordIds)) {
                return redirect()->route('vocabulary.sessions.master-review', $dueSlot > 0 ? ['slot' => $dueSlot] : [])
                    ->with('success', $dueSlot > 0
                        ? "Khối {$dueSlot} hiện chưa có từ nào đến hạn ôn SRS hôm nay!"
                        : 'Hiện chưa có từ nào đến hạn ôn SRS hôm nay!');
            }

            $words = $this->loadWordsPreservingOrder($dueWordIds);
            $roundNumber = 0;
            $sessionNumber = (int) (VocabBatchSession::where('user_id', $userId)->where('round_number', 0)->max('session_number') ?? 0) + 1;
            $slotPrefix = $dueSlot > 0 ? "Khối {$dueSlot} — " : '';
            $title = "Tổng ôn SRS đến hạn ({$slotPrefix}Phiên {$sessionNumber} — {$words->count()} từ)";
        } elseif ($quickMissed) {
            // Ôn nhanh 100 từ hay quên nhất (Chặng 3: Buổi 13-23)
            $wordIds = $this->getMostMissedWordIds($userId, 100);
            if (empty($wordIds)) {
                return redirect()->route('vocabulary.sessions.index')
                    ->with('error', 'Chưa có từ sai nào trong lịch sử. Hãy hoàn thành ít nhất 1 phiên Vòng 1 trước nhé!');
            }
            $words = $this->loadWordsPreservingOrder($wordIds);
            $roundNumber = 0;
            $sessionNumber = (int) (VocabBatchSession::where('user_id', $userId)->where('round_number', 0)->max('session_number') ?? 0) + 1;
            $title = "Ôn nhanh từ hay quên — Phiên {$sessionNumber} ({$words->count()} từ)";
        } elseif ($roundNumber === 2) {
            // Vòng 2: Lọc từ sai Vòng 1 (100 từ / phiên)
            $poolIds = $this->getFilteredWordIds($userId, 1, 2);
            if (empty($poolIds)) {
                return redirect()->route('vocabulary.sessions.index')
                    ->with('error', 'Hiện không còn từ sai nào từ Vòng 1 cần ôn ở Vòng 2!');
            }
            $chunk = array_slice($poolIds, ($sessionNumber - 1) * 100, 100);
            if (empty($chunk)) {
                $chunk = array_slice($poolIds, 0, 100);
                $sessionNumber = 1;
            }
            $words = $this->loadWordsPreservingOrder($chunk);
            $title = "Vòng 2 (Lọc sai V1) — Phiên {$sessionNumber} ({$words->count()} từ)";
        } elseif ($roundNumber === 3) {
            // Vòng 3: Lọc từ sai Vòng 2 (100 từ / phiên)
            $poolIds = $this->getFilteredWordIds($userId, 2, 3);
            if (empty($poolIds)) {
                return redirect()->route('vocabulary.sessions.index')
                    ->with('error', 'Hiện không còn từ sai nào từ Vòng 2 cần ôn ở Vòng 3!');
            }
            $chunk = array_slice($poolIds, ($sessionNumber - 1) * 100, 100);
            if (empty($chunk)) {
                $chunk = array_slice($poolIds, 0, 100);
                $sessionNumber = 1;
            }
            $words = $this->loadWordsPreservingOrder($chunk);
            $title = "Vòng 3 (Lọc sai V2) — Phiên {$sessionNumber} ({$words->count()} từ)";
        } elseif ($roundNumber === 0) {
            // Phiên tùy chỉnh theo khoảng STT (ví dụ từ 2001–2100 hoặc 50 từ bất kỳ)
            $rangeStart = max(1, (int) $request->input('range_start', 1));
            $rangeEnd = max($rangeStart, (int) $request->input('range_end', $rangeStart + 99));
            $limit = min(200, ($rangeEnd - $rangeStart) + 1);
            $rangeEnd = $rangeStart + $limit - 1;

            $words = VocabWord::with(['properties' => function ($q) {
                $q->orderByDesc('is_primary')->orderBy('id');
            }])
                ->orderByRaw('COALESCE(sort_order, 9999999) ASC')
                ->orderBy('id')
                ->skip($rangeStart - 1)
                ->take($limit)
                ->get();

            if ($words->isEmpty()) {
                return redirect()->route('vocabulary.sessions.index')
                    ->with('error', "Không tìm thấy từ vựng trong khoảng STT {$rangeStart}–{$rangeEnd}.");
            }

            $sessionNumber = (int) (VocabBatchSession::where('user_id', $userId)->where('round_number', 0)->max('session_number') ?? 0) + 1;
            $title = "Phiên tùy chỉnh — Từ {$rangeStart}–{$rangeEnd} ({$words->count()} từ)";
        } else {
            // Vòng 1 chuẩn: Phiên 1..20 (mỗi phiên 100 từ theo đúng thứ tự Excel sort_order)
            $sessionNumber = max(1, min(20, $sessionNumber));
            $rangeStart = (($sessionNumber - 1) * 100) + 1;
            $rangeEnd = $sessionNumber * 100;

            $words = VocabWord::with(['properties' => function ($q) {
                $q->orderByDesc('is_primary')->orderBy('id');
            }])
                ->orderByRaw('COALESCE(sort_order, 9999999) ASC')
                ->orderBy('id')
                ->skip($rangeStart - 1)
                ->take(100)
                ->get();

            if ($words->isEmpty()) {
                return redirect()->route('vocabulary.sessions.index')
                    ->with('error', "Kho từ vựng hiện chưa có dữ liệu ở khoảng {$rangeStart}–{$rangeEnd}.");
            }

            $title = "Vòng 1 — Phiên {$sessionNumber} (Từ {$rangeStart}–{$rangeEnd})";
        }

        $totalWords = $words->count();
        // Định mức chuẩn theo tài liệu: 30 phút / 100 từ (18 giây / từ)
        $targetMinutes = max(1, (int) ceil(($totalWords * 18) / 60));

        $session = DB::transaction(function () use (
            $userId,
            $roundNumber,
            $sessionNumber,
            $title,
            $rangeStart,
            $rangeEnd,
            $totalWords,
            $targetMinutes,
            $words
        ) {
            $session = VocabBatchSession::create([
                'user_id' => $userId,
                'round_number' => $roundNumber,
                'session_number' => $sessionNumber,
                'title' => $title,
                'word_range_start' => $rangeStart,
                'word_range_end' => $rangeEnd,
                'total_words' => $totalWords,
                'target_minutes' => $targetMinutes,
                'status' => 'in_progress',
                'started_at' => now(),
            ]);

            $now = now();
            $rows = [];
            foreach ($words->values() as $idx => $word) {
                $primaryProp = $word->properties->first();
                $allMeanings = $word->properties
                    ->pluck('meaning')
                    ->filter(fn ($m) => trim((string) $m) !== '' && trim((string) $m) !== '—')
                    ->unique()
                    ->values()
                    ->implode('; ');

                $expectedMeaning = $allMeanings !== ''
                    ? $allMeanings
                    : ($primaryProp->meaning ?? '');

                $rows[] = [
                    'batch_session_id' => $session->id,
                    'word_id' => $word->id,
                    'item_order' => $idx + 1,
                    'expected_word' => $word->word,
                    'expected_meaning' => $expectedMeaning,
                    'result' => 'pending',
                    'is_flagged' => false,
                    'time_spent_seconds' => 0,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            if (!empty($rows)) {
                VocabBatchSessionItem::insert($rows);
            }

            return $session;
        });

        return redirect()->route('vocabulary.sessions.practice', $session->id);
    }

    /**
     * Phòng ôn tập tương tác (Ghi từ + Nghĩa — 30 phút / 100 từ).
     */
    public function practice($id)
    {
        $userId = $this->currentUserId();
        $session = VocabBatchSession::where('user_id', $userId)
            ->with(['items.word.properties' => function ($q) {
                $q->orderByDesc('is_primary')->orderBy('id');
            }])
            ->findOrFail($id);

        $itemsPayload = $session->items->map(function ($item) {
            $word = $item->word;
            $firstProp = $word?->properties?->first();

            // Nếu lúc tạo phiên từ chưa có nghĩa, tự động lấy nghĩa mới nhất từ kho từ (nếu đã được cập nhật)
            $expectedMeaning = trim((string) ($item->expected_meaning ?? ''));
            if (($expectedMeaning === '' || $expectedMeaning === '—') && $word && $word->properties) {
                $liveMeanings = $word->properties
                    ->pluck('meaning')
                    ->filter(fn ($m) => trim((string) $m) !== '' && trim((string) $m) !== '—')
                    ->unique()
                    ->values()
                    ->implode('; ');
                if ($liveMeanings !== '') {
                    $expectedMeaning = $liveMeanings;
                }
            }

            return [
                'id' => $item->id,
                'word_id' => $item->word_id,
                'item_order' => $item->item_order,
                'expected_word' => $item->expected_word,
                'expected_meaning' => $expectedMeaning,
                'uk_phonetic' => $word?->uk_phonetic ?? '',
                'us_phonetic' => $word?->us_phonetic ?? '',
                'pos' => $firstProp?->part_of_speech ?? '',
                'example' => $firstProp?->example_sentence ?? '',
                'typed_word' => $item->typed_word ?? '',
                'typed_meaning' => $item->typed_meaning ?? '',
                'result' => $item->result,
                'is_flagged' => (bool) $item->is_flagged,
                'time_spent_seconds' => (int) $item->time_spent_seconds,
                'detail_url' => route('vocabulary.show', $item->word_id),
            ];
        })->values();

        return view('vocabularies.sessions.practice', compact('session', 'itemsPayload'));
    }

    /**
     * AJAX lưu kết quả từng từ trong phiên (auto-save realtime).
     */
    public function saveItem(Request $request, $id)
    {
        $userId = $this->currentUserId();
        $session = VocabBatchSession::where('user_id', $userId)->findOrFail($id);

        $validated = $request->validate([
            'item_id' => 'required|integer',
            'typed_word' => 'nullable|string|max:255',
            'typed_meaning' => 'nullable|string|max:1000',
            'result' => 'required|in:pending,correct,wrong,skipped',
            'is_flagged' => 'nullable|boolean',
            'time_spent_seconds' => 'nullable|integer|min:0|max:3600',
            'session_duration_seconds' => 'nullable|integer|min:0|max:86400',
        ]);

        $item = VocabBatchSessionItem::where('batch_session_id', $session->id)
            ->findOrFail($validated['item_id']);

        $isFlagged = array_key_exists('is_flagged', $validated) && $validated['is_flagged'] !== null
            ? (bool) $validated['is_flagged']
            : in_array($validated['result'], ['wrong', 'skipped'], true);

        $item->update([
            'typed_word' => $validated['typed_word'] ?? null,
            'typed_meaning' => $validated['typed_meaning'] ?? null,
            'result' => $validated['result'],
            'is_flagged' => $isFlagged,
            'time_spent_seconds' => (int) ($validated['time_spent_seconds'] ?? $item->time_spent_seconds),
        ]);

        if (isset($validated['session_duration_seconds'])) {
            $session->duration_seconds = max($session->duration_seconds, (int) $validated['session_duration_seconds']);
        }
        $session->recalculateStats();

        return response()->json([
            'ok' => true,
            'stats' => [
                'correct_count' => $session->correct_count,
                'wrong_count' => $session->wrong_count,
                'skipped_count' => $session->skipped_count,
                'accuracy_percent' => $session->accuracy_percent,
                'total_words' => $session->total_words,
                'duration_seconds' => $session->duration_seconds,
            ],
        ]);
    }

    /**
     * AJAX lưu hàng loạt kết quả nhiều từ trong phiên (dùng cho chế độ Bảng Excel).
     */
    public function saveItemsBulk(Request $request, $id)
    {
        $userId = $this->currentUserId();
        $session = VocabBatchSession::where('user_id', $userId)->findOrFail($id);

        $validated = $request->validate([
            'items' => 'required|array|min:1|max:250',
            'items.*.item_id' => 'required|integer',
            'items.*.typed_word' => 'nullable|string|max:255',
            'items.*.typed_meaning' => 'nullable|string|max:1000',
            'items.*.result' => 'required|in:pending,correct,wrong,skipped',
            'items.*.is_flagged' => 'nullable|boolean',
            'items.*.time_spent_seconds' => 'nullable|integer|min:0|max:3600',
            'session_duration_seconds' => 'nullable|integer|min:0|max:86400',
        ]);

        $savedCount = 0;

        DB::transaction(function () use ($session, $validated, &$savedCount) {
            $itemIds = collect($validated['items'])->pluck('item_id')->unique()->all();
            $existingItems = VocabBatchSessionItem::where('batch_session_id', $session->id)
                ->whereIn('id', $itemIds)
                ->get()
                ->keyBy('id');

            foreach ($validated['items'] as $row) {
                $item = $existingItems->get($row['item_id']);
                if (!$item) {
                    continue;
                }

                $isFlagged = array_key_exists('is_flagged', $row) && $row['is_flagged'] !== null
                    ? (bool) $row['is_flagged']
                    : in_array($row['result'], ['wrong', 'skipped'], true);

                $item->update([
                    'typed_word' => $row['typed_word'] ?? $item->typed_word,
                    'typed_meaning' => $row['typed_meaning'] ?? $item->typed_meaning,
                    'result' => $row['result'],
                    'is_flagged' => $isFlagged,
                    'time_spent_seconds' => isset($row['time_spent_seconds'])
                        ? (int) $row['time_spent_seconds']
                        : $item->time_spent_seconds,
                ]);
                $savedCount++;
            }

            if (isset($validated['session_duration_seconds'])) {
                $session->duration_seconds = max($session->duration_seconds, (int) $validated['session_duration_seconds']);
            }
            $session->recalculateStats();
        });

        return response()->json([
            'ok' => true,
            'saved_count' => $savedCount,
            'stats' => [
                'correct_count' => $session->correct_count,
                'wrong_count' => $session->wrong_count,
                'skipped_count' => $session->skipped_count,
                'accuracy_percent' => $session->accuracy_percent,
                'total_words' => $session->total_words,
                'duration_seconds' => $session->duration_seconds,
            ],
        ]);
    }

    /**
     * Hoàn tất phiên ôn tập & chuyển sang trang Tổng kết.
     */
    public function complete(Request $request, $id)
    {
        $userId = $this->currentUserId();
        $session = VocabBatchSession::where('user_id', $userId)->findOrFail($id);

        if ($request->filled('duration_seconds')) {
            $session->duration_seconds = max($session->duration_seconds, (int) $request->input('duration_seconds'));
        }

        $session->status = 'completed';
        $session->completed_at = $session->completed_at ?? now();
        $session->recalculateStats();

        if ($request->wantsJson()) {
            return response()->json([
                'ok' => true,
                'redirect' => route('vocabulary.sessions.summary', $session->id),
            ]);
        }

        return redirect()->route('vocabulary.sessions.summary', $session->id)
            ->with('success', 'Đã hoàn thành phiên ôn tập! Hãy xem lại các từ chưa nhớ bên dưới.');
    }

    /**
     * Trang Tổng kết phiên ôn tập & danh sách từ chưa nhớ / viết sai chính tả.
     */
    public function summary($id)
    {
        $userId = $this->currentUserId();
        $session = VocabBatchSession::where('user_id', $userId)
            ->with(['items.word'])
            ->findOrFail($id);

        $items = $session->items;
        $wrongItems = $items->filter(function ($item) {
            return in_array($item->result, ['wrong', 'skipped'], true) || $item->is_flagged;
        })->values();

        $answeredCount = $session->correct_count + $session->wrong_count + $session->skipped_count;
        $expectedAccuracy = $session->total_words > 0
            ? (int) round(($session->correct_count / $session->total_words) * 100)
            : 0;
        if ((int) $session->accuracy_percent !== $expectedAccuracy) {
            $session->accuracy_percent = $expectedAccuracy;
            $session->save();
        }
        $avgSecondsPerWord = $answeredCount > 0
            ? round($session->duration_seconds / $answeredCount, 1)
            : 0;

        $nextSessionNumber = ($session->round_number === 1 && $session->session_number < 20)
            ? $session->session_number + 1
            : null;

        $sessionPerf = $this->computeSessionPerformance($session, $items);

        return view('vocabularies.sessions.summary', compact(
            'session',
            'items',
            'wrongItems',
            'answeredCount',
            'avgSecondsPerWord',
            'nextSessionNumber',
            'sessionPerf'
        ));
    }

    /**
     * Bật / tắt đánh dấu ưu tiên ôn vòng sau cho 1 từ trong phiên.
     */
    public function toggleFlag($itemId)
    {
        $userId = $this->currentUserId();
        $item = VocabBatchSessionItem::whereHas('session', function ($q) use ($userId) {
            $q->where('user_id', $userId);
        })->findOrFail($itemId);

        $item->is_flagged = !$item->is_flagged;
        $item->save();

        return response()->json([
            'ok' => true,
            'is_flagged' => (bool) $item->is_flagged,
        ]);
    }

    /**
     * Bảng Tổng Ôn & Theo dõi Spaced Repetition (Lịch sử các lần ôn, Box 1–5, ngày ôn kế tiếp).
     */
    public function masterReview(Request $request)
    {
        $userId = $this->currentUserId();
        $search = trim((string) $request->query('q', ''));
        $srsFilter = (string) $request->query('srs', 'all'); // all, due, box1..box5, unreviewed
        $slotFilter = (int) $request->query('slot', 0); // 0 = all 2000, 1..20 = Phiên 1..20
        $perPage = in_array((int) $request->query('per_page', 50), [50, 100, 200], true)
            ? (int) $request->query('per_page', 50)
            : 50;

        // Lấy danh sách 2.000 từ Giai đoạn 1 theo đúng thứ tự sort_order
        $phase1Words = VocabWord::with(['properties' => function ($q) {
            $q->orderByDesc('is_primary')->orderBy('id');
        }])
            ->orderByRaw('COALESCE(sort_order, 9999999) ASC')
            ->orderBy('id')
            ->take(2000)
            ->get()
            ->values();

        // Tính toán Spaced Repetition cho toàn bộ từ user đã từng ôn
        $srsMap = $this->computeSrsMapForUser($userId);

        // Thống kê phân bổ SRS trên toàn bộ 2.000 từ & từng Khối 100 từ (Khối 1..20)
        $boxCounts = [0 => 0, 1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0];
        $dueCount = 0;
        $totalAttemptsAll = 0;

        $blockSummaries = [];
        for ($bIdx = 1; $bIdx <= 20; $bIdx++) {
            $blockSummaries[$bIdx] = [
                'slot_num' => $bIdx,
                'start' => (($bIdx - 1) * 100) + 1,
                'end' => $bIdx * 100,
                'total' => 0,
                'box_counts' => [0 => 0, 1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0],
                'reviewed_count' => 0,
                'mastered_count' => 0,
                'due_count' => 0,
                'total_attempts' => 0,
                'last_reviewed_at' => null,
                'next_due_days' => null,
            ];
        }

        $enriched = $phase1Words->map(function ($word, $idx) use ($srsMap, &$boxCounts, &$dueCount, &$totalAttemptsAll, &$blockSummaries) {
            $stt = $idx + 1;
            $slotNum = (int) ceil($stt / 100);
            $srs = $srsMap[$word->id] ?? [
                'box' => 0,
                'box_label' => 'Chưa ôn',
                'streak' => 0,
                'total_attempts' => 0,
                'correct_attempts' => 0,
                'wrong_attempts' => 0,
                'last_reviewed_at' => null,
                'next_review_at' => null,
                'next_review_ts' => PHP_INT_MAX,
                'is_due' => false,
                'days_until_due' => null,
                'history' => [],
                'round_status' => [1 => null, 2 => null, 3 => null],
            ];

            $boxCounts[$srs['box']] = ($boxCounts[$srs['box']] ?? 0) + 1;
            if ($srs['is_due']) {
                $dueCount++;
            }
            $totalAttemptsAll += $srs['total_attempts'];

            // Cộng dồn thống kê cho Khối 100 từ tương ứng
            if (isset($blockSummaries[$slotNum])) {
                $blk = &$blockSummaries[$slotNum];
                $blk['total']++;
                $blk['box_counts'][$srs['box']]++;
                if ($srs['box'] > 0) {
                    $blk['reviewed_count']++;
                }
                if ($srs['box'] >= 3) {
                    $blk['mastered_count']++;
                }
                if ($srs['is_due']) {
                    $blk['due_count']++;
                }
                $blk['total_attempts'] += $srs['total_attempts'];
                if ($srs['last_reviewed_at'] && ($blk['last_reviewed_at'] === null || $srs['last_reviewed_at']->gt($blk['last_reviewed_at']))) {
                    $blk['last_reviewed_at'] = $srs['last_reviewed_at'];
                }
                if ($srs['days_until_due'] !== null && $srs['days_until_due'] > 0) {
                    if ($blk['next_due_days'] === null || $srs['days_until_due'] < $blk['next_due_days']) {
                        $blk['next_due_days'] = $srs['days_until_due'];
                    }
                }
                unset($blk);
            }

            $primaryMeaning = $word->properties
                ->pluck('meaning')
                ->filter(fn ($m) => trim((string) $m) !== '' && trim((string) $m) !== '—')
                ->first() ?? '—';

            return [
                'stt' => $stt,
                'slot_num' => $slotNum,
                'word_id' => $word->id,
                'word' => $word->word,
                'phonetic' => $word->us_phonetic ?: ($word->uk_phonetic ?: ''),
                'meaning' => $primaryMeaning,
                'srs' => $srs,
            ];
        });

        // Nếu đang chọn xem riêng 1 Khối 100 từ -> hiển thị số liệu SRS của chính Khối đó trên thanh phân bố
        $activeBlock = ($slotFilter >= 1 && $slotFilter <= 20 && isset($blockSummaries[$slotFilter]))
            ? $blockSummaries[$slotFilter]
            : null;

        if ($activeBlock) {
            $boxCounts = $activeBlock['box_counts'];
            $dueCount = $activeBlock['due_count'];
            $reviewedTotal = $activeBlock['reviewed_count'];
            $masteredTotal = $activeBlock['mastered_count'];
            $totalAttemptsAll = $activeBlock['total_attempts'];
        } else {
            $reviewedTotal = $phase1Words->count() - $boxCounts[0];
            $masteredTotal = $boxCounts[3] + $boxCounts[4] + $boxCounts[5];
        }

        // Áp dụng bộ lọc
        $filtered = $enriched->filter(function ($row) use ($search, $srsFilter, $slotFilter) {
            if ($slotFilter >= 1 && $slotFilter <= 20 && $row['slot_num'] !== $slotFilter) {
                return false;
            }
            if ($search !== '') {
                $q = mb_strtolower($search, 'UTF-8');
                $haystack = mb_strtolower($row['word'] . ' ' . $row['meaning'], 'UTF-8');
                if (!str_contains($haystack, $q)) {
                    return false;
                }
            }
            if ($srsFilter === 'due') {
                return $row['srs']['is_due'];
            }
            if ($srsFilter === 'reviewed') {
                return $row['srs']['box'] > 0;
            }
            if ($srsFilter === 'unreviewed') {
                return $row['srs']['box'] === 0;
            }
            if (preg_match('/^box([1-5])$/', $srsFilter, $m)) {
                return $row['srs']['box'] === (int) $m[1];
            }
            return true;
        })->values();

        // Phân trang thủ công bằng LengthAwarePaginator
        $page = max(1, (int) $request->query('page', 1));
        $totalFiltered = $filtered->count();
        $slice = $filtered->slice(($page - 1) * $perPage, $perPage)->values();

        $rows = new \Illuminate\Pagination\LengthAwarePaginator(
            $slice,
            $totalFiltered,
            $perPage,
            $page,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );

        $performance = $this->computeOverallPerformance($userId, $blockSummaries, $enriched);

        return view('vocabularies.sessions.master-review', compact(
            'rows',
            'boxCounts',
            'blockSummaries',
            'activeBlock',
            'dueCount',
            'reviewedTotal',
            'masteredTotal',
            'totalAttemptsAll',
            'search',
            'srsFilter',
            'slotFilter',
            'perPage',
            'performance'
        ));
    }

    /**
     * Tính toán trạng thái Spaced Repetition (Box 1–5, streak, lịch sử từng lần ôn, ngày ôn tiếp theo)
     * cho tất cả các từ đã từng xuất hiện trong phiên ôn tập của user.
     */
    private function computeSrsMapForUser(int $userId): array
    {
        $items = DB::table('vocab_batch_session_items as i')
            ->join('vocab_batch_sessions as s', 's.id', '=', 'i.batch_session_id')
            ->where('s.user_id', $userId)
            ->where('i.result', '!=', 'pending')
            ->orderBy('i.updated_at')
            ->orderBy('i.id')
            ->select(
                'i.word_id',
                'i.result',
                'i.is_flagged',
                'i.typed_word',
                'i.time_spent_seconds',
                'i.updated_at',
                's.id as session_id',
                's.round_number',
                's.session_number',
                's.title as session_title'
            )
            ->get();

        $grouped = [];
        foreach ($items as $row) {
            $grouped[$row->word_id][] = $row;
        }

        // Khoảng lặp chuẩn Spaced Repetition theo Box (ngày)
        $intervals = [
            1 => 1,   // Box 1: Sai / Hay quên -> ôn lại sau 1 ngày (hoặc ngay)
            2 => 3,   // Box 2: Đúng 1 lần -> 3 ngày
            3 => 7,   // Box 3: Đúng 2 lần liên tiếp -> 7 ngày
            4 => 14,  // Box 4: Đúng 3 lần liên tiếp -> 14 ngày
            5 => 30,  // Box 5: Đúng >= 4 lần liên tiếp -> 30 ngày
        ];

        $boxLabels = [
            1 => 'Box 1 • Hay quên',
            2 => 'Box 2 • Mới nhớ',
            3 => 'Box 3 • Khá vững',
            4 => 'Box 4 • Nhớ chắc',
            5 => 'Box 5 • Thành thạo',
        ];

        $now = now();
        $resultMap = [];

        foreach ($grouped as $wordId => $attempts) {
            $streak = 0;
            $correctCount = 0;
            $wrongCount = 0;
            $history = [];
            $roundStatus = [1 => null, 2 => null, 3 => null];
            $lastAt = null;
            $lastFlagged = false;

            foreach ($attempts as $att) {
                $isOk = ($att->result === 'correct' && !(bool) $att->is_flagged);
                if ($isOk) {
                    $streak++;
                    $correctCount++;
                } else {
                    $streak = 0;
                    $wrongCount++;
                }

                $lastFlagged = (bool) $att->is_flagged;
                $ts = \Carbon\Carbon::parse($att->updated_at);
                $lastAt = $ts;

                if (in_array((int) $att->round_number, [1, 2, 3], true)) {
                    $roundStatus[(int) $att->round_number] = $isOk ? 'correct' : $att->result;
                }

                $history[] = [
                    'session_id' => (int) $att->session_id,
                    'round_number' => (int) $att->round_number,
                    'result' => $att->result,
                    'is_flagged' => (bool) $att->is_flagged,
                    'date_short' => $ts->format('d/m'),
                    'date_full' => $ts->format('d/m/Y H:i'),
                    'time_spent' => (int) $att->time_spent_seconds,
                    'typed_word' => $att->typed_word,
                ];
            }

            // Quy đổi streak sang Box 1..5
            if ($streak === 0 || $lastFlagged) {
                $box = 1;
            } elseif ($streak === 1) {
                $box = 2;
            } elseif ($streak === 2) {
                $box = 3;
            } elseif ($streak === 3) {
                $box = 4;
            } else {
                $box = 5;
            }

            $intervalDays = $intervals[$box];
            // Nếu Box 1 (vừa sai/gắn cờ) -> coi như đến hạn ôn ngay
            $nextReviewAt = $box === 1
                ? $lastAt->copy()
                : $lastAt->copy()->addDays($intervalDays);

            $isDue = ($box === 1) || $nextReviewAt->lessThanOrEqualTo($now);
            $daysUntilDue = $isDue
                ? 0
                : max(1, (int) ceil($now->diffInHours($nextReviewAt, false) / 24));

            $resultMap[(int) $wordId] = [
                'box' => $box,
                'box_label' => $boxLabels[$box],
                'interval_days' => $intervalDays,
                'streak' => $streak,
                'total_attempts' => count($attempts),
                'correct_attempts' => $correctCount,
                'wrong_attempts' => $wrongCount,
                'last_reviewed_at' => $lastAt,
                'next_review_at' => $nextReviewAt,
                'next_review_ts' => $nextReviewAt->timestamp,
                'is_due' => $isDue,
                'days_until_due' => $daysUntilDue,
                'history' => $history,
                'round_status' => $roundStatus,
            ];
        }

        return $resultMap;
    }

    /**
     * API JSON: Trả về hồ sơ & lịch sử ôn tập chi tiết từng lần của 1 từ vựng (SRS + Ôn chi tiết + Học 5 bước).
     */
    public function wordHistory($wordId)
    {
        $userId = $this->currentUserId();
        $profile = $this->computeWordSrsProfile($userId, (int) $wordId);

        return response()->json($profile);
    }

    /**
     * Tính toán hồ sơ Spaced Repetition & lịch sử chi tiết từng lần ôn của một từ vựng cụ thể.
     */
    public function computeWordSrsProfile(int $userId, int $wordId): array
    {
        $word = VocabWord::with(['properties' => function ($q) {
            $q->orderByDesc('is_primary')->orderBy('id');
        }])->findOrFail($wordId);

        $primaryMeaning = $word->properties
            ->pluck('meaning')
            ->filter(fn ($m) => trim((string) $m) !== '' && trim((string) $m) !== '—')
            ->implode('; ');

        $rawItems = DB::table('vocab_batch_session_items as i')
            ->join('vocab_batch_sessions as s', 's.id', '=', 'i.batch_session_id')
            ->where('s.user_id', $userId)
            ->where('i.word_id', $word->id)
            ->where('i.result', '!=', 'pending')
            ->orderBy('i.updated_at')
            ->orderBy('i.id')
            ->select(
                'i.id',
                'i.result',
                'i.is_flagged',
                'i.typed_word',
                'i.typed_meaning',
                'i.expected_word',
                'i.expected_meaning',
                'i.time_spent_seconds',
                'i.updated_at',
                's.id as session_id',
                's.round_number',
                's.session_number',
                's.title as session_title'
            )
            ->get();

        $intervals = [1 => 1, 2 => 3, 3 => 7, 4 => 14, 5 => 30];
        $boxLabels = [
            0 => 'Chưa ôn',
            1 => 'Box 1 • Hay quên',
            2 => 'Box 2 • Mới nhớ',
            3 => 'Box 3 • Khá vững',
            4 => 'Box 4 • Nhớ chắc',
            5 => 'Box 5 • Thành thạo',
        ];

        $streak = 0;
        $correctCount = 0;
        $wrongCount = 0;
        $totalTime = 0;
        $lastAt = null;
        $lastFlagged = false;
        $prevAt = null;
        $prevIdealInterval = null;
        $attempts = [];

        foreach ($rawItems as $idx => $att) {
            $isOk = ($att->result === 'correct' && !(bool) $att->is_flagged);
            if ($isOk) {
                $streak++;
                $correctCount++;
            } else {
                $streak = 0;
                $wrongCount++;
            }

            $boxAfter = ($streak === 0 || (bool) $att->is_flagged)
                ? 1
                : min(5, $streak + 1);

            $ts = \Carbon\Carbon::parse($att->updated_at);

            // Tính khoảng cách thực tế so với lần ôn trước đó (Spaced Repetition Interval)
            $gapDays = null;
            $gapLabel = 'Lần đầu';
            $spacingStatus = 'first'; // first, on_track, early, overdue
            if ($prevAt !== null) {
                $diffHours = max(0, $prevAt->diffInHours($ts));
                $gapDays = round($diffHours / 24, 1);
                if ($diffHours < 1) {
                    $gapLabel = 'Cùng phiên';
                } elseif ($diffHours < 24) {
                    $gapLabel = '+' . $diffHours . ' giờ';
                } else {
                    $wholeDays = (int) round($diffHours / 24);
                    $gapLabel = '+' . $wholeDays . ' ngày';
                }

                if ($prevIdealInterval !== null) {
                    if ($gapDays > $prevIdealInterval * 1.4) {
                        $spacingStatus = 'overdue';
                    } elseif ($gapDays < $prevIdealInterval * 0.6 && $prevIdealInterval > 1) {
                        $spacingStatus = 'early';
                    } else {
                        $spacingStatus = 'on_track';
                    }
                }
            }

            $idealNextDays = $intervals[$boxAfter];
            $prevAt = $ts;
            $prevIdealInterval = $idealNextDays;

            $lastAt = $ts;
            $lastFlagged = (bool) $att->is_flagged;
            $totalTime += (int) $att->time_spent_seconds;

            $roundLabel = match ((int) $att->round_number) {
                1 => 'Vòng 1',
                2 => 'Vòng 2',
                3 => 'Vòng 3',
                default => 'SRS / Tùy chọn',
            };

            $attempts[] = [
                'attempt_no' => $idx + 1,
                'source' => 'batch',
                'session_id' => (int) $att->session_id,
                'session_title' => $att->session_title,
                'round_number' => (int) $att->round_number,
                'round_label' => $roundLabel,
                'result' => $att->result,
                'is_ok' => $isOk,
                'is_flagged' => (bool) $att->is_flagged,
                'typed_word' => $att->typed_word ?? '',
                'typed_meaning' => $att->typed_meaning ?? '',
                'expected_word' => $att->expected_word,
                'expected_meaning' => $att->expected_meaning ?? '',
                'time_spent_seconds' => (int) $att->time_spent_seconds,
                'box_after' => $boxAfter,
                'gap_days' => $gapDays,
                'gap_label' => $gapLabel,
                'ideal_next_days' => $idealNextDays,
                'spacing_status' => $spacingStatus,
                'date_short' => $ts->format('d/m'),
                'date_full' => $ts->format('d/m/Y H:i'),
                'timestamp' => $ts->timestamp,
                'summary_url' => route('vocabulary.sessions.summary', $att->session_id),
            ];
        }

        $totalAttempts = count($attempts);
        $box = 0;
        $isDue = false;
        $daysUntilDue = null;
        $nextReviewText = 'Chưa bắt đầu';
        $nextReviewDateShort = null;
        $nextIntervalDays = 1;

        if ($totalAttempts > 0 && $lastAt) {
            $box = ($streak === 0 || $lastFlagged) ? 1 : min(5, $streak + 1);
            $nextIntervalDays = $intervals[$box];
            $nextReviewAt = $box === 1
                ? $lastAt->copy()
                : $lastAt->copy()->addDays($nextIntervalDays);
            $now = now();
            $isDue = ($box === 1) || $nextReviewAt->lessThanOrEqualTo($now);
            $daysUntilDue = $isDue
                ? 0
                : max(1, (int) ceil($now->diffInHours($nextReviewAt, false) / 24));
            $nextReviewDateShort = $nextReviewAt->format('d/m');
            $nextReviewText = $isDue
                ? 'Ôn ngay hôm nay'
                : ('Còn ' . $daysUntilDue . ' ngày (' . $nextReviewAt->format('d/m/Y') . ')');
        }

        // Kèm thêm lịch sử ôn chi tiết 4 cấp độ (vocab_reviews) & học 5 bước (vocab_study_sessions)
        $singleReviews = DB::table('vocab_reviews')
            ->where('user_id', $userId)
            ->where('word_id', $word->id)
            ->orderByDesc('created_at')
            ->limit(15)
            ->get()
            ->map(function ($r) {
                $ts = \Carbon\Carbon::parse($r->created_at);
                return [
                    'id' => (int) $r->id,
                    'score' => (int) $r->score,
                    'passed' => (bool) $r->passed,
                    'duration_seconds' => (int) $r->duration_seconds,
                    'date_full' => $ts->format('d/m/Y H:i'),
                    'detail_url' => route('vocabulary.reviews.show', $r->id),
                ];
            })->values()->all();

        $studySessions = DB::table('vocab_study_sessions')
            ->where('user_id', $userId)
            ->where('word_id', $word->id)
            ->orderByDesc('created_at')
            ->limit(15)
            ->get()
            ->map(function ($st) {
                $ts = \Carbon\Carbon::parse($st->created_at);
                return [
                    'id' => (int) $st->id,
                    'study_mode' => $st->study_mode,
                    'completed_steps' => (int) $st->completed_steps,
                    'total_steps' => (int) ($st->total_steps ?: 5),
                    'duration_seconds' => (int) $st->duration_seconds,
                    'date_full' => $ts->format('d/m/Y H:i'),
                ];
            })->values()->all();

        return [
            'word' => [
                'id' => $word->id,
                'word' => $word->word,
                'uk_phonetic' => $word->uk_phonetic ?? '',
                'us_phonetic' => $word->us_phonetic ?? '',
                'meaning' => $primaryMeaning ?: '—',
                'detail_url' => route('vocabulary.show', $word->id),
            ],
            'srs' => [
                'box' => $box,
                'box_label' => $boxLabels[$box],
                'streak' => $streak,
                'total_attempts' => $totalAttempts,
                'correct_attempts' => $correctCount,
                'wrong_attempts' => $wrongCount,
                'accuracy_pct' => $totalAttempts > 0 ? (int) round(($correctCount / $totalAttempts) * 100) : 0,
                'avg_seconds' => $totalAttempts > 0 ? round($totalTime / $totalAttempts, 1) : 0,
                'last_reviewed_text' => $lastAt ? $lastAt->format('d/m/Y H:i') : 'Chưa ôn',
                'is_due' => $isDue,
                'days_until_due' => $daysUntilDue,
                'next_interval_days' => $nextIntervalDays,
                'next_review_date_short' => $nextReviewDateShort,
                'next_review_text' => $nextReviewText,
            ],
            'attempts' => array_reverse($attempts), // mới nhất lên trên cho bảng chi tiết
            'progression' => $attempts, // theo thứ tự thời gian cho đường cong Box & Timeline
            'single_reviews' => $singleReviews,
            'study_sessions' => $studySessions,
        ];
    }

    /**
     * Đánh giá hiệu suất chi tiết cho 1 phiên ôn tập (Điểm 0-100, nửa đầu vs nửa cuối, phân loại lỗi, gợi ý).
     */
    private function computeSessionPerformance(VocabBatchSession $session, $items): array
    {
        $answered = $items->filter(fn ($i) => $i->result !== 'pending')->values();
        $answeredCount = $answered->count();

        if ($answeredCount === 0) {
            return [
                'has_data' => false,
                'score' => 0,
                'grade' => 'Chưa có dữ liệu',
                'grade_color' => '#64748b',
                'accuracy_pct' => 0,
                'avg_sec' => 0,
                'pace_score' => 0,
                'spelling_errors' => 0,
                'meaning_errors' => 0,
                'blank_errors' => 0,
                'first_half' => ['count' => 0, 'avg_sec' => 0, 'acc' => 0],
                'second_half' => ['count' => 0, 'avg_sec' => 0, 'acc' => 0],
                'fatigue_detected' => false,
                'fatigue_note' => 'Chưa đủ dữ liệu để so sánh nửa đầu và nửa cuối phiên.',
                'tips' => ['Hãy hoàn thành ít nhất một vài từ để hệ thống đánh giá hiệu suất.'],
            ];
        }

        $totalCount = max(1, $items->count());
        $correctCount = $answered->filter(fn ($i) => $i->result === 'correct' && !$i->is_flagged)->count();
        $accuracyPct = (int) round(($correctCount / $totalCount) * 100);
        $avgSec = round($session->duration_seconds / $answeredCount, 1);

        // Điểm tốc độ so với chuẩn 18 giây/từ (100đ nếu <= 18s, giảm dần nếu chậm hơn)
        $paceScore = $avgSec <= 18
            ? 100
            : max(20, (int) round(100 - (($avgSec - 18) * 3.2)));

        // Điểm hiệu suất phiên: 60% Chính xác + 40% Tốc độ chuẩn 18s
        $score = (int) round(($accuracyPct * 0.6) + ($paceScore * 0.4));

        if ($score >= 85) {
            $grade = 'Xuất sắc';
            $gradeColor = '#059669';
        } elseif ($score >= 70) {
            $grade = 'Tốt';
            $gradeColor = '#2563eb';
        } elseif ($score >= 50) {
            $grade = 'Đang lên nhịp';
            $gradeColor = '#d97706';
        } else {
            $grade = 'Cần ôn kỹ lại';
            $gradeColor = '#dc2626';
        }

        // Phân loại lỗi: Sai chính tả vs Sai nghĩa vs Bỏ qua/trống
        $spellingErrors = 0;
        $meaningErrors = 0;
        $blankErrors = 0;

        foreach ($answered as $item) {
            if ($item->result === 'correct' && !$item->is_flagged) {
                continue;
            }
            $tw = mb_strtolower(trim((string) $item->typed_word), 'UTF-8');
            $ew = mb_strtolower(trim((string) $item->expected_word), 'UTF-8');
            if ($item->result === 'skipped' || $tw === '') {
                $blankErrors++;
            } elseif ($tw !== $ew) {
                $spellingErrors++;
            } else {
                $meaningErrors++;
            }
        }

        // So sánh nửa đầu vs nửa cuối phiên (phát hiện mỏi tay / giảm tập trung)
        $mid = (int) ceil($answeredCount / 2);
        $h1 = $answered->slice(0, $mid);
        $h2 = $answered->slice($mid);

        $h1Avg = $h1->count() > 0 ? round($h1->avg('time_spent_seconds'), 1) : 0;
        $h2Avg = $h2->count() > 0 ? round($h2->avg('time_spent_seconds'), 1) : 0;
        $h1Acc = $h1->count() > 0 ? (int) round(($h1->where('result', 'correct')->count() / $h1->count()) * 100) : 0;
        $h2Acc = $h2->count() > 0 ? (int) round(($h2->where('result', 'correct')->count() / $h2->count()) * 100) : 0;

        $fatigueDetected = ($h2->count() >= 5) && (
            ($h1Avg > 0 && $h2Avg > $h1Avg * 1.25) ||
            ($h1Acc - $h2Acc >= 15)
        );

        $fatigueNote = $h2->count() < 5
            ? 'Cần làm từ 10 từ trở lên để phân tích độ bền tập trung nửa đầu vs nửa cuối.'
            : ($fatigueDetected
                ? "Nửa cuối phiên có dấu hiệu chậm/tụt chính xác hơn nửa đầu ({$h1Avg}s → {$h2Avg}s, {$h1Acc}% → {$h2Acc}%). Nên nghỉ 5–10 phút trước khi làm phiên kế tiếp!"
                : "Phong độ ổn định xuyên suốt phiên (Nửa đầu {$h1Avg}s / {$h1Acc}% → Nửa cuối {$h2Avg}s / {$h2Acc}%).");

        // Sinh gợi ý hành động
        $tips = [];
        if ($avgSec > 22) {
            $tips[] = "Tốc độ trung bình {$avgSec}s/từ đang chậm hơn chuẩn 18s/từ — nếu đây là nhóm từ mới, hãy ưu tiên đọc lướt trước rồi mới bấm giờ 30 phút.";
        } else {
            $tips[] = "Nhịp độ {$avgSec}s/từ đạt chuẩn tốc độ Giai đoạn 1 (≤ 18–22s/từ).";
        }
        if ($spellingErrors >= $meaningErrors && $spellingErrors > 0) {
            $tips[] = "Lỗi chính tả chiếm đa số ({$spellingErrors} từ) — khi viết hãy kết hợp đọc nhẩm từng âm tiết (🔊) để nhớ mặt chữ.";
        } elseif ($meaningErrors > 0) {
            $tips[] = "Bạn nhớ mặt chữ tốt nhưng còn nhầm nghĩa ({$meaningErrors} từ) — hãy ôn lại các từ này bằng chiều Nhìn Từ → Gõ Nghĩa.";
        }
        if ($blankErrors > 0) {
            $tips[] = "Có {$blankErrors} từ bỏ qua / chưa nhớ hẳn — đã tự động đánh dấu 🚩 để gom vào Vòng lọc từ sai.";
        }

        return [
            'has_data' => true,
            'score' => $score,
            'grade' => $grade,
            'grade_color' => $gradeColor,
            'accuracy_pct' => $accuracyPct,
            'avg_sec' => $avgSec,
            'pace_score' => $paceScore,
            'spelling_errors' => $spellingErrors,
            'meaning_errors' => $meaningErrors,
            'blank_errors' => $blankErrors,
            'first_half' => ['count' => $h1->count(), 'avg_sec' => $h1Avg, 'acc' => $h1Acc],
            'second_half' => ['count' => $h2->count(), 'avg_sec' => $h2Avg, 'acc' => $h2Acc],
            'fatigue_detected' => $fatigueDetected,
            'fatigue_note' => $fatigueNote,
            'tips' => $tips,
        ];
    }

    /**
     * Đánh giá hiệu suất tổng thể Giai đoạn 1 (2.000 từ) cho trang Bảng Tổng Ôn (SRS).
     */
    private function computeOverallPerformance(int $userId, array $blockSummaries, $enriched): array
    {
        $rawItems = DB::table('vocab_batch_session_items as i')
            ->join('vocab_batch_sessions as s', 's.id', '=', 'i.batch_session_id')
            ->where('s.user_id', $userId)
            ->where('i.result', '!=', 'pending')
            ->select('i.word_id', 'i.result', 'i.is_flagged', 'i.typed_word', 'i.expected_word', 'i.time_spent_seconds', 's.round_number')
            ->get();

        $totalAttempts = $rawItems->count();
        $totalCorrect = $rawItems->filter(fn ($i) => $i->result === 'correct' && !(bool) $i->is_flagged)->count();
        $accuracyPct = $totalAttempts > 0 ? (int) round(($totalCorrect / $totalAttempts) * 100) : 0;

        $totalTimeSec = (int) $rawItems->sum('time_spent_seconds');
        $avgSec = $totalAttempts > 0 ? round($totalTimeSec / $totalAttempts, 1) : 0;
        $paceScore = $totalAttempts === 0
            ? 0
            : ($avgSec <= 18 ? 100 : max(20, (int) round(100 - (($avgSec - 18) * 3.2))));

        $reviewedWords = $enriched->filter(fn ($r) => $r['srs']['box'] > 0);
        $reviewedCount = $reviewedWords->count();
        $masteredCount = $enriched->filter(fn ($r) => $r['srs']['box'] >= 3)->count();
        $retentionPct = $reviewedCount > 0 ? (int) round(($masteredCount / $reviewedCount) * 100) : 0;

        // Điểm hiệu suất tổng hợp: 45% Chính xác + 30% Tốc độ + 25% Tỷ lệ nhớ vững (Box 3-5)
        $overallScore = $totalAttempts > 0
            ? (int) round(($accuracyPct * 0.45) + ($paceScore * 0.30) + ($retentionPct * 0.25))
            : 0;

        if ($totalAttempts === 0) {
            $grade = 'Chưa bắt đầu';
            $gradeColor = '#64748b';
        } elseif ($overallScore >= 85) {
            $grade = 'Xuất sắc';
            $gradeColor = '#059669';
        } elseif ($overallScore >= 70) {
            $grade = 'Tốt';
            $gradeColor = '#2563eb';
        } elseif ($overallScore >= 50) {
            $grade = 'Đang tăng tốc';
            $gradeColor = '#d97706';
        } else {
            $grade = 'Cần tối ưu lại';
            $gradeColor = '#dc2626';
        }

        // Phân loại lỗi toàn cục
        $spellingErrors = 0;
        $meaningErrors = 0;
        $blankErrors = 0;
        foreach ($rawItems as $it) {
            if ($it->result === 'correct' && !(bool) $it->is_flagged) {
                continue;
            }
            $tw = mb_strtolower(trim((string) $it->typed_word), 'UTF-8');
            $ew = mb_strtolower(trim((string) $it->expected_word), 'UTF-8');
            if ($it->result === 'skipped' || $tw === '') {
                $blankErrors++;
            } elseif ($tw !== $ew) {
                $spellingErrors++;
            } else {
                $meaningErrors++;
            }
        }

        // Top 3 Khối yếu nhất (trong các khối đã từng ôn)
        $weakestBlocks = collect($blockSummaries)
            ->filter(fn ($b) => $b['reviewed_count'] > 0)
            ->sortByDesc(fn ($b) => $b['due_count'] * 1000 - $b['mastered_count'])
            ->take(3)
            ->values()
            ->all();

        // Top từ "cứng đầu" (Leech words: sai >= 2 lần)
        $leechWords = $enriched
            ->filter(fn ($r) => ($r['srs']['wrong_attempts'] ?? 0) >= 2)
            ->sortByDesc(fn ($r) => $r['srs']['wrong_attempts'])
            ->take(8)
            ->values()
            ->all();

        // Dự báo hoàn thành 2.000 từ Vòng 1
        $remainingR1Words = max(0, 2000 - $reviewedCount);
        $effectiveSecPerWord = $avgSec > 0 ? $avgSec : 18;
        $remainingHours = round(($remainingR1Words * $effectiveSecPerWord) / 3600, 1);
        $remainingSessions100 = (int) ceil($remainingR1Words / 100);
        // Theo lịch 2 buổi/tuần (2h TV = 3 phiên/buổi)
        $remainingStudyDays = (int) ceil($remainingSessions100 / 3);

        // Gợi ý hành động tự động
        $recommendations = [];
        if ($totalAttempts === 0) {
            $recommendations[] = 'Bắt đầu ngay Phiên 1 (Từ 1–100, 30 phút) để hệ thống ghi nhận tốc độ và chấm điểm hiệu suất thực tế của bạn.';
        } else {
            if ($avgSec > 20) {
                $recommendations[] = "Tốc độ trung bình hiện tại là {$avgSec}s/từ (chuẩn tài liệu 18s/từ). Hãy dùng phím Enter liên tiếp hoặc chuyển sang Paper Mode khi viết tay để tăng nhịp.";
            } else {
                $recommendations[] = "Tốc độ {$avgSec}s/từ đạt chuẩn mục tiêu 30 phút / 100 từ — giữ vững nhịp độ này!";
            }
            if ($spellingErrors > $meaningErrors && $spellingErrors >= 3) {
                $recommendations[] = "Bạn đang mất điểm nhiều nhất ở Chính tả ({$spellingErrors} lỗi) — nên bật 🔊 Tự đọc phát âm và luyện chiều Nhìn Nghĩa → Gõ Từ.";
            } elseif ($meaningErrors >= 3) {
                $recommendations[] = "Bạn nhớ chính tả khá tốt nhưng hay quên nghĩa ({$meaningErrors} lỗi) — nên luyện chiều Nhìn Từ → Gõ Nghĩa.";
            }
            if (!empty($weakestBlocks)) {
                $wb = $weakestBlocks[0];
                $recommendations[] = "Khối cần ưu tiên nhất hiện tại: Khối {$wb['slot_num']} (Từ {$wb['start']}–{$wb['end']}) còn {$wb['due_count']} từ đến hạn ôn.";
            }
        }

        return [
            'has_data' => $totalAttempts > 0,
            'score' => $overallScore,
            'grade' => $grade,
            'grade_color' => $gradeColor,
            'accuracy_pct' => $accuracyPct,
            'avg_sec' => $avgSec,
            'pace_score' => $paceScore,
            'retention_pct' => $retentionPct,
            'spelling_errors' => $spellingErrors,
            'meaning_errors' => $meaningErrors,
            'blank_errors' => $blankErrors,
            'weakest_blocks' => $weakestBlocks,
            'leech_words' => $leechWords,
            'remaining_r1_words' => $remainingR1Words,
            'remaining_hours' => $remainingHours,
            'remaining_sessions_100' => $remainingSessions100,
            'remaining_study_days' => $remainingStudyDays,
            'recommendations' => $recommendations,
        ];
    }

    /**
     * Xuất Bảng Tổng Ôn & Spaced Repetition (2.000 từ hoặc theo bộ lọc hiện tại) ra file Excel (.xlsx).
     */
    public function exportSrsExcel(Request $request, VocabularyExcelService $excelService)
    {
        $userId = $this->currentUserId();
        $search = trim((string) $request->query('q', ''));
        $srsFilter = (string) $request->query('srs', 'all');
        $slotFilter = (int) $request->query('slot', 0);

        $phase1Words = VocabWord::with(['properties' => function ($q) {
            $q->orderByDesc('is_primary')->orderBy('id');
        }])
            ->orderByRaw('COALESCE(sort_order, 9999999) ASC')
            ->orderBy('id')
            ->take(2000)
            ->get()
            ->values();

        $srsMap = $this->computeSrsMapForUser($userId);

        $headers = [
            'STT',
            'Khối (100 từ)',
            'Word',
            'Phiên âm',
            'Nghĩa tiếng Việt',
            'Vòng 1',
            'Vòng 2',
            'Vòng 3',
            'Cấp độ SRS',
            'Chuỗi đúng liên tiếp',
            'Tổng lần ôn',
            'Lần đúng',
            'Lần sai',
            'Ôn gần nhất',
            'Lịch ôn tiếp theo',
            'Trạng thái đến hạn',
            'Hành trình ôn (Timeline)',
        ];

        $rows = [];
        foreach ($phase1Words as $idx => $word) {
            $stt = $idx + 1;
            $slotNum = (int) ceil($stt / 100);
            if ($slotFilter >= 1 && $slotFilter <= 20 && $slotNum !== $slotFilter) {
                continue;
            }

            $srs = $srsMap[$word->id] ?? [
                'box' => 0,
                'box_label' => 'Chưa ôn',
                'streak' => 0,
                'total_attempts' => 0,
                'correct_attempts' => 0,
                'wrong_attempts' => 0,
                'last_reviewed_at' => null,
                'next_review_at' => null,
                'is_due' => false,
                'days_until_due' => null,
                'history' => [],
                'round_status' => [1 => null, 2 => null, 3 => null],
            ];

            $meaning = $word->properties
                ->pluck('meaning')
                ->filter(fn ($m) => trim((string) $m) !== '' && trim((string) $m) !== '—')
                ->first() ?? '—';

            if ($search !== '') {
                $q = mb_strtolower($search, 'UTF-8');
                if (!str_contains(mb_strtolower($word->word . ' ' . $meaning, 'UTF-8'), $q)) {
                    continue;
                }
            }
            if ($srsFilter === 'due' && !$srs['is_due']) {
                continue;
            }
            if ($srsFilter === 'reviewed' && $srs['box'] === 0) {
                continue;
            }
            if ($srsFilter === 'unreviewed' && $srs['box'] !== 0) {
                continue;
            }
            if (preg_match('/^box([1-5])$/', $srsFilter, $m) && $srs['box'] !== (int) $m[1]) {
                continue;
            }

            $fmtRound = function ($st) {
                if ($st === 'correct') return 'Đúng';
                if ($st === 'wrong') return 'Sai';
                if ($st === 'skipped') return 'Bỏ qua';
                return '';
            };

            $timeline = collect($srs['history'])->map(function ($h) {
                $r = $h['round_number'] > 0 ? 'V' . $h['round_number'] : 'SRS';
                $ok = ($h['result'] === 'correct' && !$h['is_flagged']) ? 'OK' : 'X';
                return "{$r}:{$ok}({$h['date_short']})";
            })->implode(' -> ');

            $dueText = $srs['box'] === 0
                ? 'Chưa ôn'
                : ($srs['is_due'] ? 'Đến hạn hôm nay' : 'Còn ' . $srs['days_until_due'] . ' ngày');

            $rows[] = [
                $stt,
                'Khối ' . $slotNum,
                $word->word,
                $word->us_phonetic ?: ($word->uk_phonetic ?: ''),
                $meaning,
                $fmtRound($srs['round_status'][1] ?? null),
                $fmtRound($srs['round_status'][2] ?? null),
                $fmtRound($srs['round_status'][3] ?? null),
                $srs['box_label'],
                $srs['streak'],
                $srs['total_attempts'],
                $srs['correct_attempts'],
                $srs['wrong_attempts'],
                $srs['last_reviewed_at'] ? $srs['last_reviewed_at']->format('Y-m-d H:i') : '',
                $srs['next_review_at'] ? $srs['next_review_at']->format('Y-m-d') : '',
                $dueText,
                $timeline,
            ];
        }

        $suffix = $slotFilter > 0 ? "-khoi-{$slotFilter}" : '';
        $tmpFile = $excelService->buildXlsx($headers, $rows, 'TongOnSRS');
        $filename = 'bang-tong-on-srs' . $suffix . '-' . date('Y-m-d') . '.xlsx';

        return response()->download($tmpFile, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    /**
     * Xuất toàn bộ Nhật ký chi tiết từng lần ôn (Log) ra Excel (.xlsx) — có thể chỉnh sửa và nhập ngược lại.
     */
    public function exportHistoryExcel(VocabularyExcelService $excelService)
    {
        $userId = $this->currentUserId();

        $items = DB::table('vocab_batch_session_items as i')
            ->join('vocab_batch_sessions as s', 's.id', '=', 'i.batch_session_id')
            ->where('s.user_id', $userId)
            ->where('i.result', '!=', 'pending')
            ->orderBy('i.updated_at')
            ->orderBy('i.id')
            ->select(
                'i.expected_word',
                's.round_number',
                's.session_number',
                's.title as session_title',
                'i.result',
                'i.is_flagged',
                'i.typed_word',
                'i.typed_meaning',
                'i.time_spent_seconds',
                'i.updated_at'
            )
            ->get();

        $headers = [
            'Word',
            'Round',
            'Session_Number',
            'Session_Title',
            'Result',
            'Is_Flagged',
            'Typed_Word',
            'Typed_Meaning',
            'Time_Seconds',
            'Reviewed_At',
        ];

        $rows = [];
        foreach ($items as $it) {
            $rows[] = [
                $it->expected_word,
                (int) $it->round_number,
                (int) $it->session_number,
                $it->session_title,
                $it->result,
                (int) ((bool) $it->is_flagged),
                $it->typed_word ?? '',
                $it->typed_meaning ?? '',
                (int) $it->time_spent_seconds,
                $it->updated_at ? \Carbon\Carbon::parse($it->updated_at)->format('Y-m-d H:i') : '',
            ];
        }

        $tmpFile = $excelService->buildXlsx($headers, $rows, 'LichSuOnTap');
        $filename = 'lich-su-on-tap-tu-vung-' . date('Y-m-d') . '.xlsx';

        return response()->download($tmpFile, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    /**
     * Tải file mẫu Excel (.xlsx) để nhập lịch sử ôn tập & Spaced Repetition.
     */
    public function downloadImportTemplate(VocabularyExcelService $excelService)
    {
        $headers = [
            'Word',
            'Round',
            'Session_Number',
            'Session_Title',
            'Result',
            'Is_Flagged',
            'Typed_Word',
            'Typed_Meaning',
            'Time_Seconds',
            'Reviewed_At',
        ];

        $now = now()->format('Y-m-d H:i');
        $sampleRows = [
            ['I', 1, 1, 'Vòng 1 — Phiên 1 (Từ 1–100)', 'correct', 0, 'I', 'Tôi', 12, $now],
            ['We', 1, 1, 'Vòng 1 — Phiên 1 (Từ 1–100)', 'correct', 0, 'We', 'Chúng tôi', 15, $now],
            ['You', 1, 1, 'Vòng 1 — Phiên 1 (Từ 1–100)', 'wrong', 1, 'Yuo', 'Bạn', 22, $now],
            ['You', 2, 1, 'Vòng 2 (Lọc sai V1) — Phiên 1', 'correct', 0, 'You', 'Bạn', 14, $now],
            ['He', 1, 1, 'Vòng 1 — Phiên 1 (Từ 1–100)', 'skipped', 1, '', '', 18, $now],
        ];

        $tmpFile = $excelService->buildXlsx($headers, $sampleRows, 'MauLichSuOnTap');

        return response()->download($tmpFile, 'mau-nhap-lich-su-on-tap-srs.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    /**
     * Nhập lịch sử ôn tập & Spaced Repetition từ file Excel (.xlsx hoặc .csv).
     */
    public function importHistoryExcel(Request $request, VocabularyExcelService $excelService)
    {
        $request->validate([
            'excel_file' => 'required|file|max:10240',
            'import_mode' => 'nullable|in:append,replace',
        ], [
            'excel_file.required' => 'Vui lòng chọn file Excel (.xlsx) hoặc CSV (.csv) để nhập.',
            'excel_file.max' => 'Dung lượng file không được vượt quá 10MB.',
        ]);

        $file = $request->file('excel_file');
        $ext = strtolower($file->getClientOriginalExtension());
        if (!in_array($ext, ['xlsx', 'csv', 'txt'], true)) {
            return back()->with('error', 'Định dạng không hỗ trợ. Vui lòng chọn file .xlsx hoặc .csv.');
        }

        try {
            $parsed = $excelService->parseFile($file->getRealPath(), $ext);
        } catch (\Throwable $e) {
            return back()->with('error', 'Không đọc được file Excel: ' . $e->getMessage());
        }

        if (count($parsed) < 2) {
            return back()->with('error', 'File Excel không có dòng dữ liệu nào (cần ít nhất 1 dòng tiêu đề và 1 dòng dữ liệu).');
        }

        // Map cột linh hoạt theo tên header (tiếng Anh & tiếng Việt)
        $headerRow = array_map(fn ($h) => mb_strtolower(trim((string) $h), 'UTF-8'), $parsed[0]);
        $findCol = function (array $aliases) use ($headerRow): ?int {
            foreach ($headerRow as $i => $h) {
                foreach ($aliases as $a) {
                    if ($h === $a || str_contains($h, $a)) {
                        return $i;
                    }
                }
            }
            return null;
        };

        $colWord = $findCol(['word', 'từ vựng', 'tu vung', 'từ']);
        $colRound = $findCol(['round', 'vòng', 'vong']);
        $colSessNum = $findCol(['session_number', 'session_num', 'số phiên', 'phiên số', 'phien']);
        $colSessTitle = $findCol(['session_title', 'tên phiên', 'ten phien', 'title']);
        $colResult = $findCol(['result', 'kết quả', 'ket qua', 'trạng thái']);
        $colFlag = $findCol(['is_flagged', 'flagged', 'gắn cờ', 'gan co', 'ưu tiên']);
        $colTypedWord = $findCol(['typed_word', 'từ đã gõ', 'tu da go']);
        $colTypedMeaning = $findCol(['typed_meaning', 'nghĩa đã gõ', 'nghia da go']);
        $colTime = $findCol(['time_seconds', 'time', 'thời gian', 'giây', 'seconds']);
        $colDate = $findCol(['reviewed_at', 'ngày ôn', 'ngay on', 'date', 'thời điểm']);

        if ($colWord === null) {
            return back()->with('error', 'Không tìm thấy cột "Word" (hoặc "Từ") trong dòng tiêu đề của file Excel.');
        }

        $userId = $this->currentUserId();
        $mode = $request->input('import_mode', 'append');

        // Nạp map toàn bộ từ vựng trong DB (lowercase -> VocabWord) để tra cực nhanh O(1)
        $wordLookup = [];
        $allWords = VocabWord::with(['properties' => function ($q) {
            $q->orderByDesc('is_primary')->orderBy('id');
        }])->get();
        foreach ($allWords as $w) {
            $key = mb_strtolower(trim((string) $w->word), 'UTF-8');
            if ($key !== '' && !isset($wordLookup[$key])) {
                $wordLookup[$key] = $w;
            }
        }

        // Gom các dòng theo nhóm phiên (round + session_number + session_title + ngày)
        $groupedSessions = [];
        $notFoundWords = 0;
        $importedItemsCount = 0;

        for ($r = 1; $r < count($parsed); $r++) {
            $row = $parsed[$r];
            $wordRaw = trim((string) ($row[$colWord] ?? ''));
            if ($wordRaw === '') {
                continue;
            }

            $wordKey = mb_strtolower($wordRaw, 'UTF-8');
            if (!isset($wordLookup[$wordKey])) {
                $notFoundWords++;
                continue;
            }
            $wordModel = $wordLookup[$wordKey];

            $roundNum = $colRound !== null ? (int) preg_replace('/[^0-9]/', '', (string) ($row[$colRound] ?? '1')) : 1;
            if (!in_array($roundNum, [0, 1, 2, 3], true)) {
                $roundNum = 1;
            }
            $sessNum = $colSessNum !== null ? max(1, (int) preg_replace('/[^0-9]/', '', (string) ($row[$colSessNum] ?? '1'))) : 1;
            $sessTitle = $colSessTitle !== null ? trim((string) ($row[$colSessTitle] ?? '')) : '';
            if ($sessTitle === '') {
                $sessTitle = $roundNum > 0
                    ? "Vòng {$roundNum} — Phiên {$sessNum} (Nhập Excel)"
                    : "Phiên ôn SRS {$sessNum} (Nhập Excel)";
            }

            // Chuẩn hóa kết quả (hỗ trợ cả Anh & Việt)
            $resRaw = mb_strtolower(trim((string) ($colResult !== null ? ($row[$colResult] ?? 'correct') : 'correct')), 'UTF-8');
            if (in_array($resRaw, ['correct', 'ok', 'true', '1', 'đúng', 'dung', 'đạt', 'dat', 'thuộc', 'thuoc', '✓', '✅'], true)) {
                $result = 'correct';
            } elseif (in_array($resRaw, ['skipped', 'skip', 'bỏ qua', 'bo qua', 'trống'], true)) {
                $result = 'skipped';
            } else {
                $result = 'wrong';
            }

            $flagRaw = mb_strtolower(trim((string) ($colFlag !== null ? ($row[$colFlag] ?? '') : '')), 'UTF-8');
            if ($flagRaw === '') {
                $isFlagged = ($result !== 'correct');
            } else {
                $isFlagged = in_array($flagRaw, ['1', 'true', 'yes', 'có', 'co', 'x', '🚩'], true);
            }

            $typedWord = $colTypedWord !== null ? trim((string) ($row[$colTypedWord] ?? '')) : ($result === 'correct' ? $wordModel->word : '');
            $typedMeaning = $colTypedMeaning !== null ? trim((string) ($row[$colTypedMeaning] ?? '')) : '';
            $timeSec = $colTime !== null ? max(0, min(3600, (int) preg_replace('/[^0-9]/', '', (string) ($row[$colTime] ?? '18')))) : 18;

            // Parse ngày ôn (hỗ trợ YYYY-MM-DD, dd/mm/yyyy, và Excel serial date)
            $reviewedAt = $this->parseExcelDate($colDate !== null ? trim((string) ($row[$colDate] ?? '')) : '');

            $groupKey = $roundNum . '|' . $sessNum . '|' . $sessTitle . '|' . $reviewedAt->format('Y-m-d');
            if (!isset($groupedSessions[$groupKey])) {
                $groupedSessions[$groupKey] = [
                    'round_number' => $roundNum,
                    'session_number' => $sessNum,
                    'title' => $sessTitle,
                    'reviewed_at' => $reviewedAt,
                    'items' => [],
                ];
            }

            $expectedMeaning = $wordModel->properties
                ->pluck('meaning')
                ->filter(fn ($m) => trim((string) $m) !== '' && trim((string) $m) !== '—')
                ->unique()
                ->implode('; ');

            $groupedSessions[$groupKey]['items'][] = [
                'word_id' => $wordModel->id,
                'expected_word' => $wordModel->word,
                'expected_meaning' => $expectedMeaning,
                'typed_word' => $typedWord !== '' ? $typedWord : null,
                'typed_meaning' => $typedMeaning !== '' ? $typedMeaning : null,
                'result' => $result,
                'is_flagged' => $isFlagged,
                'time_spent_seconds' => $timeSec,
                'reviewed_at' => $reviewedAt,
            ];
            $importedItemsCount++;
        }

        if ($importedItemsCount === 0) {
            return back()->with('error', "Không có dòng hợp lệ nào được nhập (có {$notFoundWords} từ không tồn tại trong kho từ điển).");
        }

        DB::transaction(function () use ($userId, $mode, $groupedSessions) {
            if ($mode === 'replace') {
                VocabBatchSession::where('user_id', $userId)->delete();
            }

            foreach ($groupedSessions as $grp) {
                $itemsList = $grp['items'];
                $total = count($itemsList);
                $correct = collect($itemsList)->where('result', 'correct')->count();
                $wrong = collect($itemsList)->where('result', 'wrong')->count();
                $skipped = collect($itemsList)->where('result', 'skipped')->count();
                $totalDuration = (int) collect($itemsList)->sum('time_spent_seconds');
                $accPct = $total > 0 ? (int) round(($correct / $total) * 100) : 0;
                $ts = $grp['reviewed_at'];

                $session = VocabBatchSession::create([
                    'user_id' => $userId,
                    'round_number' => $grp['round_number'],
                    'session_number' => $grp['session_number'],
                    'title' => $grp['title'],
                    'word_range_start' => $grp['round_number'] === 1 ? ((($grp['session_number'] - 1) * 100) + 1) : null,
                    'word_range_end' => $grp['round_number'] === 1 ? ($grp['session_number'] * 100) : null,
                    'total_words' => $total,
                    'target_minutes' => max(1, (int) ceil(($total * 18) / 60)),
                    'correct_count' => $correct,
                    'wrong_count' => $wrong,
                    'skipped_count' => $skipped,
                    'accuracy_percent' => $accPct,
                    'duration_seconds' => $totalDuration,
                    'status' => 'completed',
                    'started_at' => $ts,
                    'completed_at' => $ts,
                    'created_at' => $ts,
                    'updated_at' => $ts,
                ]);

                $insertRows = [];
                foreach ($itemsList as $idx => $it) {
                    $insertRows[] = [
                        'batch_session_id' => $session->id,
                        'word_id' => $it['word_id'],
                        'item_order' => $idx + 1,
                        'expected_word' => $it['expected_word'],
                        'expected_meaning' => $it['expected_meaning'],
                        'typed_word' => $it['typed_word'],
                        'typed_meaning' => $it['typed_meaning'],
                        'result' => $it['result'],
                        'is_flagged' => $it['is_flagged'],
                        'time_spent_seconds' => $it['time_spent_seconds'],
                        'created_at' => $it['reviewed_at'],
                        'updated_at' => $it['reviewed_at'],
                    ];
                }

                VocabBatchSessionItem::insert($insertRows);
            }
        });

        $sessionCount = count($groupedSessions);
        $extra = $notFoundWords > 0 ? " (bỏ qua {$notFoundWords} từ chưa có trong kho từ điển)" : '';

        return redirect()->route('vocabulary.sessions.master-review')
            ->with('success', "Đã nhập thành công {$importedItemsCount} lượt ôn vào {$sessionCount} phiên{$extra}! Bảng Spaced Repetition & Hiệu suất đã tự động cập nhật.");
    }

    /**
     * Parse các định dạng ngày phổ biến từ Excel (serial number, dd/mm/yyyy, yyyy-mm-dd).
     */
    private function parseExcelDate(string $raw): \Carbon\Carbon
    {
        if ($raw === '') {
            return now();
        }
        // Excel serial date number (e.g. 46350 or 46350.45)
        if (is_numeric($raw) && (float) $raw > 20000 && (float) $raw < 100000) {
            $unix = (int) round(((float) $raw - 25569) * 86400);
            return \Carbon\Carbon::createFromTimestamp($unix);
        }
        // dd/mm/yyyy [HH:ii]
        if (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})(?:\s+(\d{1,2}):(\d{2}))?/', $raw, $m)) {
            $h = isset($m[4]) ? (int) $m[4] : 9;
            $i = isset($m[5]) ? (int) $m[5] : 0;
            return \Carbon\Carbon::create((int) $m[3], (int) $m[2], (int) $m[1], $h, $i, 0);
        }
        try {
            return \Carbon\Carbon::parse($raw);
        } catch (\Throwable $e) {
            return now();
        }
    }

    /**
     * Xóa 1 phiên ôn tập khỏi lịch sử.
     */
    public function destroy($id)
    {
        $userId = $this->currentUserId();
        $session = VocabBatchSession::where('user_id', $userId)->findOrFail($id);
        $session->delete();

        return redirect()->route('vocabulary.sessions.index')
            ->with('success', 'Đã xóa phiên ôn tập khỏi lịch sử.');
    }

    /**
     * Lấy danh sách word_id bị sai / bỏ qua / gắn cờ ở $sourceRound mà chưa được vượt qua ở $targetRound.
     */
    private function getFilteredWordIds(int $userId, int $sourceRound, int $targetRound): array
    {
        // Lấy tất cả item thuộc sourceRound (ưu tiên bản mới nhất cho mỗi word_id)
        $sourceItems = DB::table('vocab_batch_session_items as i')
            ->join('vocab_batch_sessions as s', 's.id', '=', 'i.batch_session_id')
            ->where('s.user_id', $userId)
            ->where('s.round_number', $sourceRound)
            ->where('i.result', '!=', 'pending')
            ->orderByDesc('i.id')
            ->select('i.word_id', 'i.result', 'i.is_flagged')
            ->get();

        $latestSourceByWord = [];
        foreach ($sourceItems as $row) {
            if (!isset($latestSourceByWord[$row->word_id])) {
                $latestSourceByWord[$row->word_id] = $row;
            }
        }

        $needReviewIds = [];
        foreach ($latestSourceByWord as $wordId => $row) {
            if (in_array($row->result, ['wrong', 'skipped'], true) || (bool) $row->is_flagged) {
                $needReviewIds[] = (int) $wordId;
            }
        }

        if (empty($needReviewIds)) {
            return [];
        }

        // Loại bỏ các từ đã làm ĐÚNG (và không gắn cờ) ở lần gần nhất của targetRound
        $targetItems = DB::table('vocab_batch_session_items as i')
            ->join('vocab_batch_sessions as s', 's.id', '=', 'i.batch_session_id')
            ->where('s.user_id', $userId)
            ->where('s.round_number', $targetRound)
            ->whereIn('i.word_id', $needReviewIds)
            ->where('i.result', '!=', 'pending')
            ->orderByDesc('i.id')
            ->select('i.word_id', 'i.result', 'i.is_flagged')
            ->get();

        $masteredInTarget = [];
        $seenTarget = [];
        foreach ($targetItems as $row) {
            if (isset($seenTarget[$row->word_id])) {
                continue;
            }
            $seenTarget[$row->word_id] = true;
            if ($row->result === 'correct' && !(bool) $row->is_flagged) {
                $masteredInTarget[$row->word_id] = true;
            }
        }

        $remaining = array_values(array_filter($needReviewIds, fn ($wid) => !isset($masteredInTarget[$wid])));

        if (empty($remaining)) {
            return [];
        }

        // Sắp xếp lại theo đúng thứ tự sort_order gốc của từ điển
        return VocabWord::whereIn('id', $remaining)
            ->orderByRaw('COALESCE(sort_order, 9999999) ASC')
            ->orderBy('id')
            ->pluck('id')
            ->all();
    }

    /**
     * Lấy top N từ bị sai / gắn cờ nhiều lần nhất (dùng cho "Ôn nhanh 100 từ hay quên").
     */
    private function getMostMissedWordIds(int $userId, int $limit = 100): array
    {
        return DB::table('vocab_batch_session_items as i')
            ->join('vocab_batch_sessions as s', 's.id', '=', 'i.batch_session_id')
            ->where('s.user_id', $userId)
            ->where(function ($q) {
                $q->whereIn('i.result', ['wrong', 'skipped'])
                  ->orWhere('i.is_flagged', true);
            })
            ->groupBy('i.word_id')
            ->orderByRaw('COUNT(*) DESC')
            ->limit($limit)
            ->pluck('i.word_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * Tải danh sách VocabWord kèm properties giữ đúng thứ tự mảng $wordIds.
     */
    private function loadWordsPreservingOrder(array $wordIds)
    {
        if (empty($wordIds)) {
            return collect();
        }

        $map = VocabWord::with(['properties' => function ($q) {
            $q->orderByDesc('is_primary')->orderBy('id');
        }])
            ->whereIn('id', $wordIds)
            ->get()
            ->keyBy('id');

        return collect($wordIds)
            ->map(fn ($id) => $map->get($id))
            ->filter()
            ->values();
    }

    /**
     * Xem lịch sử ôn tập dạng cuốn Sổ tay (Notebook) nhiều trang A5 có thể lật từng trang.
     */
    public function historyNotebook(Request $request)
    {
        $data = $this->buildHistoryNotebookData($this->currentUserId(), $request);

        return view('vocabularies.sessions.history-notebook', $data);
    }

    /**
     * Xuất lịch sử ôn tập dạng file PDF nhiều trang A5 kiểu sổ tay (DomPDF).
     */
    public function exportHistoryPdf(Request $request)
    {
        $data = $this->buildHistoryNotebookData($this->currentUserId(), $request);

        $pdf = Pdf::loadView('vocabularies.sessions.history-pdf', $data)
            ->setPaper('a5', 'portrait')
            ->setOption('isHtml5ParserEnabled', true)
            ->setOption('isRemoteEnabled', false)
            ->setOption('defaultFont', 'DejaVu Sans');

        $filename = 'so-tay-lich-su-on-tap-a5-' . now()->format('Ymd-His') . '.pdf';

        if ($request->boolean('preview')) {
            return $pdf->stream($filename);
        }

        return $pdf->download($filename);
    }

    /**
     * Tổng hợp dữ liệu & chia thành các trang A5 cho cả giao diện Sổ tay lật trang và file PDF A5.
     */
    private function buildHistoryNotebookData(int $userId, Request $request): array
    {
        $sessionIdFilter = (int) $request->query('session_id', 0);
        $resultFilter = (string) $request->query('result', 'all');
        if (!in_array($resultFilter, ['all', 'wrong', 'correct'], true)) {
            $resultFilter = 'all';
        }

        $allSessions = VocabBatchSession::where('user_id', $userId)
            ->orderByDesc('id')
            ->get();

        $filteredSessions = $sessionIdFilter > 0
            ? $allSessions->where('id', $sessionIdFilter)->values()
            : $allSessions;

        $sessionIds = $filteredSessions->pluck('id')->all();

        $itemsQuery = DB::table('vocab_batch_session_items as i')
            ->join('vocab_batch_sessions as s', 's.id', '=', 'i.batch_session_id')
            ->where('s.user_id', $userId)
            ->where('i.result', '!=', 'pending');

        if ($sessionIdFilter > 0) {
            $itemsQuery->where('s.id', $sessionIdFilter);
        } elseif (!empty($sessionIds)) {
            $itemsQuery->whereIn('s.id', $sessionIds);
        }

        if ($resultFilter === 'wrong') {
            $itemsQuery->where(function ($q) {
                $q->whereIn('i.result', ['wrong', 'skipped'])
                  ->orWhere('i.is_flagged', true);
            });
        } elseif ($resultFilter === 'correct') {
            $itemsQuery->where('i.result', 'correct');
        }

        $rawItems = $itemsQuery
            ->orderByDesc('s.id')
            ->orderBy('i.item_order')
            ->select(
                'i.id',
                'i.item_order',
                'i.expected_word',
                'i.expected_meaning',
                'i.typed_word',
                'i.typed_meaning',
                'i.result',
                'i.is_flagged',
                'i.time_spent_seconds',
                'i.updated_at',
                's.id as session_id',
                's.title as session_title',
                's.round_number',
                's.session_number',
                's.started_at'
            )
            ->get();

        $totalAttempts = $rawItems->count();
        $correctAttempts = $rawItems->where('result', 'correct')->count();
        $wrongAttempts = $rawItems->whereIn('result', ['wrong', 'skipped'])->count();
        $accuracyPct = $totalAttempts > 0 ? (int) round(($correctAttempts / $totalAttempts) * 100) : 0;
        $totalDurationSeconds = (int) $filteredSessions->sum('duration_seconds');

        // Chia thành mảng các trang A5 (Page 1: Bìa, Page 2+: Danh sách phiên, Tiếp theo: Chi tiết từ đã ôn)
        $pages = [];

        // Trang 1: Bìa sổ tay
        $pages[] = [
            'type' => 'cover',
            'title' => 'Sổ tay Lịch sử Ôn tập Từ vựng',
            'subtitle' => $sessionIdFilter > 0
                ? ($filteredSessions->first()->title ?? 'Chi tiết phiên ôn tập')
                : 'Toàn bộ lịch sử ôn tập theo phiên — Giai đoạn 1',
        ];

        // Trang 2+: Danh sách các phiên ôn (mỗi trang A5 tối đa 8 phiên)
        if ($filteredSessions->isNotEmpty()) {
            $sessionChunks = $filteredSessions->chunk(8);
            foreach ($sessionChunks as $chunkIdx => $chunk) {
                $pages[] = [
                    'type' => 'sessions',
                    'title' => 'Mục lục Phiên ôn tập' . ($sessionChunks->count() > 1 ? ' (Trang ' . ($chunkIdx + 1) . ')' : ''),
                    'sessions' => $chunk->values(),
                ];
            }
        }

        // Các trang tiếp theo: Nhật ký chi tiết từng từ đã ôn (mỗi trang A5 tối đa 10 từ)
        if ($rawItems->isNotEmpty()) {
            $groupedBySession = $rawItems->groupBy('session_id');
            foreach ($groupedBySession as $sessId => $sessItems) {
                $sessTitle = $sessItems->first()->session_title ?? ('Phiên #' . $sessId);
                $sessDate = $sessItems->first()->started_at
                    ? \Carbon\Carbon::parse($sessItems->first()->started_at)->format('d/m/Y H:i')
                    : '';
                $wordChunks = $sessItems->chunk(10);
                foreach ($wordChunks as $wIdx => $wChunk) {
                    $pages[] = [
                        'type' => 'words',
                        'session_title' => $sessTitle,
                        'session_date' => $sessDate,
                        'part_label' => $wordChunks->count() > 1
                            ? ('Phần ' . ($wIdx + 1) . '/' . $wordChunks->count())
                            : 'Đầy đủ',
                        'items' => $wChunk->values(),
                    ];
                }
            }
        } else {
            $pages[] = [
                'type' => 'empty',
                'title' => 'Chưa có dữ liệu từ đã ôn',
            ];
        }

        $totalPages = count($pages);
        $userName = Auth::user()->name ?? 'Học viên';

        return [
            'allSessions' => $allSessions,
            'sessionIdFilter' => $sessionIdFilter,
            'resultFilter' => $resultFilter,
            'pages' => $pages,
            'totalPages' => $totalPages,
            'stats' => [
                'session_count' => $filteredSessions->count(),
                'total_attempts' => $totalAttempts,
                'correct_attempts' => $correctAttempts,
                'wrong_attempts' => $wrongAttempts,
                'accuracy_pct' => $accuracyPct,
                'total_minutes' => intdiv($totalDurationSeconds, 60),
                'total_seconds_rem' => $totalDurationSeconds % 60,
            ],
            'userName' => $userName,
            'generatedAt' => now()->format('d/m/Y H:i'),
        ];
    }
}
