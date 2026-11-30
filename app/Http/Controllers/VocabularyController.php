<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Vocabulary\VocabWord;
use App\Models\Vocabulary\VocabStage;
use App\Models\Vocabulary\VocabProperty;
use App\Models\Vocabulary\VocabStudyLog;
use App\Models\Vocabulary\VocabStudySession;
use App\Models\Vocabulary\VocabReview;
use App\Models\Vocabulary\VocabAudio;
use App\Models\Vocabulary\VocabLessonVersion;
use App\Services\VocabularyExcelService;
use Illuminate\Support\Facades\Storage;

class VocabularyController extends Controller
{
    /**
     * Display the dynamic vocabulary growth tree and storage table.
     */
    public function index(Request $request)
    {
        $user = \Illuminate\Support\Facades\Auth::user() ?: \App\Models\User::first();
        $userId = $user ? $user->id : 1;

        // 1. Collect all learned word IDs for this user using lightweight raw DB queries (low memory)
        $logWordIds = \Illuminate\Support\Facades\DB::table('vocab_study_logs')
            ->where('user_id', $userId)
            ->pluck('word_id')
            ->all();
        $reviewWordIds = \Illuminate\Support\Facades\DB::table('vocab_reviews')
            ->where('user_id', $userId)
            ->distinct()
            ->pluck('word_id')
            ->all();

        $learnedWordIds = array_values(array_unique(array_merge($logWordIds, $reviewWordIds)));
        $totalLearned = count($learnedWordIds);

        // 2. Compute mastered / failed / unreviewed counts using lightweight SQL
        $latestReviewPassedMap = [];
        if ($totalLearned > 0) {
            $latestReviewRows = \Illuminate\Support\Facades\DB::table('vocab_reviews as r')
                ->select('r.word_id', 'r.passed')
                ->where('r.user_id', $userId)
                ->orderBy('r.created_at', 'desc')
                ->orderBy('r.id', 'desc')
                ->get();

            foreach ($latestReviewRows as $rr) {
                if (!array_key_exists($rr->word_id, $latestReviewPassedMap)) {
                    $latestReviewPassedMap[$rr->word_id] = (bool) $rr->passed;
                }
            }
        }

        $masteredWordIds = [];
        $failedWordIds = [];
        $unreviewedWordIds = [];
        foreach ($learnedWordIds as $wid) {
            if (array_key_exists($wid, $latestReviewPassedMap)) {
                if ($latestReviewPassedMap[$wid]) {
                    $masteredWordIds[] = $wid;
                } else {
                    $failedWordIds[] = $wid;
                }
            } else {
                $unreviewedWordIds[] = $wid;
            }
        }
        $masteredCount = count($masteredWordIds);
        $needsReviewCount = $totalLearned - $masteredCount;

        // 3. Compute study/review minutes & monthly breakdown using lightweight DB cursor
        $totalStudyMinutes = 0;
        $totalStudyOnlyMinutes = 0;
        $totalReviewOnlyMinutes = 0;
        $monthlyTimeMap = [];

        $logsForTime = \Illuminate\Support\Facades\DB::table('vocab_study_logs')
            ->select('study_time_minutes', 'review_time_minutes', 'updated_at', 'created_at')
            ->where('user_id', $userId)
            ->where(function ($q) {
                $q->where('study_time_minutes', '>', 0)->orWhere('review_time_minutes', '>', 0);
            })
            ->get();

        foreach ($logsForTime as $log) {
            $studyMin = (int) $log->study_time_minutes;
            $reviewMin = (int) $log->review_time_minutes;
            $totalStudyOnlyMinutes += $studyMin;
            $totalReviewOnlyMinutes += $reviewMin;
            $totalStudyMinutes += $studyMin + $reviewMin;

            $logDate = $log->updated_at ?: ($log->created_at ?: \Carbon\Carbon::now());
            $logCarbon = \Carbon\Carbon::parse($logDate);
            $monthKey = $logCarbon->format('Y-m');

            if (!isset($monthlyTimeMap[$monthKey])) {
                $monthlyTimeMap[$monthKey] = [
                    'month_key' => $monthKey,
                    'label' => 'Tháng ' . $logCarbon->format('m/Y'),
                    'year' => $logCarbon->format('Y'),
                    'study_minutes' => 0,
                    'review_minutes' => 0,
                    'total_minutes' => 0,
                ];
            }
            $monthlyTimeMap[$monthKey]['study_minutes'] += $studyMin;
            $monthlyTimeMap[$monthKey]['review_minutes'] += $reviewMin;
            $monthlyTimeMap[$monthKey]['total_minutes'] += $studyMin + $reviewMin;
        }

        krsort($monthlyTimeMap);
        $monthlyTimeBreakdown = array_values($monthlyTimeMap);
        $availableTimeYears = collect($monthlyTimeBreakdown)->pluck('year')->unique()->values()->all();

        // 4. Compute level breakdown & filter dropdown options via lightweight DB query
        $levelBreakdown = [
            'tacb' => [
                'key' => 'tacb',
                'label' => 'TACB',
                'full_label' => 'Tiếng Anh Cơ Bản',
                'color' => '#2563eb',
                'bg' => 'rgba(37, 99, 235, 0.1)',
                'count' => 0,
            ],
            'toeic' => [
                'key' => 'toeic',
                'label' => 'TOEIC',
                'full_label' => 'Luyện thi TOEIC',
                'color' => '#059669',
                'bg' => 'rgba(16, 185, 129, 0.12)',
                'count' => 0,
            ],
            'ielts' => [
                'key' => 'ielts',
                'label' => 'IELTS',
                'full_label' => 'Luyện thi IELTS',
                'color' => '#d97706',
                'bg' => 'rgba(245, 158, 11, 0.12)',
                'count' => 0,
            ],
            'specialized' => [
                'key' => 'specialized',
                'label' => 'TA Chuyên ngành',
                'full_label' => 'Tiếng Anh Chuyên ngành',
                'color' => '#7c3aed',
                'bg' => 'rgba(139, 92, 246, 0.12)',
                'count' => 0,
            ],
        ];

        $wordLevelsMap = [];
        $topicsSet = [];
        $referencesSet = [];
        $posSet = [];

        if ($totalLearned > 0) {
            $learnedLookup = array_flip($learnedWordIds);
            foreach (\Illuminate\Support\Facades\DB::table('vocab_properties')->select('word_id', 'part_of_speech', 'topic', 'reference')->cursor() as $pRow) {
                if (!isset($learnedLookup[$pRow->word_id])) continue;

                if (!empty($pRow->part_of_speech)) $posSet[$pRow->part_of_speech] = true;
                if (!empty($pRow->topic)) $topicsSet[$pRow->topic] = true;
                if (!empty($pRow->reference)) {
                    $referencesSet[$pRow->reference] = true;
                    $refLower = mb_strtolower(trim($pRow->reference), 'UTF-8');
                    if (str_contains($refLower, 'tacb') || str_contains($refLower, 'cơ bản') || str_contains($refLower, 'co ban')) {
                        $wordLevelsMap[$pRow->word_id]['tacb'] = true;
                    }
                    if (str_contains($refLower, 'toeic')) {
                        $wordLevelsMap[$pRow->word_id]['toeic'] = true;
                    }
                    if (str_contains($refLower, 'ielts')) {
                        $wordLevelsMap[$pRow->word_id]['ielts'] = true;
                    }
                    if (str_contains($refLower, 'chuyên ngành') || str_contains($refLower, 'chuyen nganh') || str_contains($refLower, 'specialized') || preg_match('/\besp\b/u', $refLower)) {
                        $wordLevelsMap[$pRow->word_id]['specialized'] = true;
                    }
                }
            }
        }

        $otherLevelCount = 0;
        $levelWordIdSets = ['tacb' => [], 'toeic' => [], 'ielts' => [], 'specialized' => [], 'other' => []];
        foreach ($learnedWordIds as $wid) {
            if (empty($wordLevelsMap[$wid])) {
                $otherLevelCount++;
                $levelWordIdSets['other'][] = $wid;
            } else {
                foreach (array_keys($wordLevelsMap[$wid]) as $lvKey) {
                    $levelBreakdown[$lvKey]['count']++;
                    $levelWordIdSets[$lvKey][] = $wid;
                }
            }
        }

        $myVocabStats = [
            'totalLearned' => $totalLearned,
            'masteredCount' => $masteredCount,
            'needsReviewCount' => $needsReviewCount,
            'totalStudyMinutes' => $totalStudyMinutes,
            'totalStudyOnlyMinutes' => $totalStudyOnlyMinutes,
            'totalReviewOnlyMinutes' => $totalReviewOnlyMinutes,
            'monthlyTimeBreakdown' => $monthlyTimeBreakdown,
            'availableTimeYears' => $availableTimeYears,
            'levelBreakdown' => array_values($levelBreakdown),
            'otherLevelCount' => $otherLevelCount,
        ];

        $topicsList = array_keys($topicsSet);
        sort($topicsList);
        $refsList = array_keys($referencesSet);
        sort($refsList);
        $posList = array_keys($posSet);
        sort($posList);

        $filterOptions = [
            'topics' => collect($topicsList),
            'references' => collect($refsList),
            'partsOfSpeech' => collect($posList),
        ];

        // 5. Build server-side filtered & paginated query (loads only 50/100/200 words per page!)
        $qSearch = trim((string) $request->input('q', ''));
        $qFreq = trim((string) $request->input('frequency', ''));
        $qStatus = trim((string) $request->input('status', ''));
        $qPos = trim((string) $request->input('pos', ''));
        $qTopic = trim((string) $request->input('topic', ''));
        $qRef = trim((string) $request->input('ref', ''));
        $qLevel = trim((string) $request->input('level', ''));
        $perPage = (int) $request->input('per_page', 50);
        if (!in_array($perPage, [25, 50, 100, 200, 500, 1000], true)) {
            $perPage = 50;
        }

        $wordsQuery = VocabWord::query()->where(function ($query) use ($userId) {
            $query->whereHas('studyLogs', fn ($q) => $q->where('user_id', $userId))
                ->orWhereHas('reviews', fn ($q) => $q->where('user_id', $userId));
        });

        if ($qSearch !== '') {
            $like = '%' . $qSearch . '%';
            $wordsQuery->where(function ($q) use ($like) {
                $q->where('word', 'like', $like)
                    ->orWhere('uk_phonetic', 'like', $like)
                    ->orWhere('us_phonetic', 'like', $like)
                    ->orWhereHas('properties', function ($pq) use ($like) {
                        $pq->where('meaning', 'like', $like)
                            ->orWhere('example_sentence', 'like', $like)
                            ->orWhere('example_translation', 'like', $like)
                            ->orWhere('topic', 'like', $like)
                            ->orWhere('reference', 'like', $like);
                    });
            });
        }

        if ($qFreq !== '') {
            if ($qFreq === 'unset') {
                $wordsQuery->whereNull('frequency_level');
            } else {
                $wordsQuery->where('frequency_level', $qFreq);
            }
        }

        if ($qStatus === 'mastered') {
            $wordsQuery->whereIn('id', !empty($masteredWordIds) ? $masteredWordIds : [-1]);
        } elseif ($qStatus === 'failed') {
            $wordsQuery->whereIn('id', !empty($failedWordIds) ? $failedWordIds : [-1]);
        } elseif ($qStatus === 'unreviewed') {
            $wordsQuery->whereIn('id', !empty($unreviewedWordIds) ? $unreviewedWordIds : [-1]);
        }

        if ($qPos !== '') {
            $wordsQuery->whereHas('properties', fn ($pq) => $pq->where('part_of_speech', $qPos));
        }

        if ($qTopic !== '') {
            $wordsQuery->whereHas('properties', fn ($pq) => $pq->where('topic', $qTopic));
        }

        if ($qRef !== '') {
            $wordsQuery->whereHas('properties', fn ($pq) => $pq->where('reference', $qRef));
        }

        if ($qLevel !== '' && isset($levelWordIdSets[$qLevel])) {
            $lvIds = $levelWordIdSets[$qLevel];
            $wordsQuery->whereIn('id', !empty($lvIds) ? $lvIds : [-1]);
        }

        $myWords = $wordsQuery->with([
            'properties.stage',
            'studyLogs' => fn ($query) => $query->where('user_id', $userId),
            'reviews' => fn ($query) => $query->where('user_id', $userId)->orderBy('created_at', 'desc'),
        ])->orderByRaw('CASE WHEN sort_order IS NULL THEN 1 ELSE 0 END ASC')
          ->orderBy('sort_order', 'asc')
          ->orderBy('id', 'asc')
          ->paginate($perPage)
          ->withQueryString();

        // Compute tracking metadata ONLY for the current page's words (50 rows!)
        $nowDay = \Carbon\Carbon::now()->startOfDay();
        foreach ($myWords as $w) {
            $latestReview = $w->reviews->first();
            $w->total_reviews_count = $w->reviews->count();

            $candidateDates = collect([
                $w->studyLogs->min('created_at'),
                $w->reviews->min('created_at'),
            ])->filter()->map(fn ($d) => \Carbon\Carbon::parse($d));

            $firstLearnedAt = $candidateDates->isNotEmpty()
                ? $candidateDates->sort()->first()
                : ($w->created_at ? \Carbon\Carbon::parse($w->created_at) : null);
            $w->first_learned_at = $firstLearnedAt;

            $lastReviewedAt = $latestReview && $latestReview->created_at
                ? \Carbon\Carbon::parse($latestReview->created_at)
                : null;
            $w->last_reviewed_at = $lastReviewedAt;

            if ($lastReviewedAt) {
                $days = max(0, (int) $lastReviewedAt->copy()->startOfDay()->diffInDays($nowDay, false));
                $w->days_since_last_review = $days;
                if ($days === 0) {
                    $w->review_warning_level = 'ok';
                    $w->review_warning_text = 'Đã ôn hôm nay';
                } elseif ($days <= 3) {
                    $w->review_warning_level = 'info';
                    $w->review_warning_text = $days . ' ngày chưa ôn';
                } elseif ($days <= 6) {
                    $w->review_warning_level = 'warning';
                    $w->review_warning_text = $days . ' ngày chưa ôn';
                } else {
                    $w->review_warning_level = 'danger';
                    $w->review_warning_text = $days . ' ngày chưa ôn';
                }
            } else {
                $days = $firstLearnedAt
                    ? max(0, (int) $firstLearnedAt->copy()->startOfDay()->diffInDays($nowDay, false))
                    : 0;
                $w->days_since_last_review = $days;
                if ($days === 0) {
                    $w->review_warning_level = 'warning';
                    $w->review_warning_text = 'Chưa ôn (học hôm nay)';
                } else {
                    $w->review_warning_level = 'danger';
                    $w->review_warning_text = 'Chưa ôn (' . $days . ' ngày)';
                }
            }

            $w->vocab_levels = !empty($wordLevelsMap[$w->id])
                ? array_keys($wordLevelsMap[$w->id])
                : ['other'];
        }

        // Gắn trạng thái đã vào vòng lặp Spaced Repetition (SRS) cho các từ trên trang hiện tại
        $pageWordIds = $myWords->pluck('id')->all();
        $srsCountsByWord = !empty($pageWordIds)
            ? \Illuminate\Support\Facades\DB::table('vocab_batch_session_items as i')
                ->join('vocab_batch_sessions as s', 's.id', '=', 'i.batch_session_id')
                ->where('s.user_id', $userId)
                ->whereIn('i.word_id', $pageWordIds)
                ->where('i.result', '!=', 'pending')
                ->groupBy('i.word_id')
                ->selectRaw('i.word_id, COUNT(*) as cnt')
                ->pluck('cnt', 'word_id')
            : collect();

        foreach ($myWords as $w) {
            $w->srs_attempts_count = (int) ($srsCountsByWord[$w->id] ?? 0);
        }

        $activeFilters = [
            'q' => $qSearch,
            'frequency' => $qFreq,
            'status' => $qStatus,
            'pos' => $qPos,
            'topic' => $qTopic,
            'ref' => $qRef,
            'level' => $qLevel,
            'per_page' => $perPage,
        ];

        $words = $myWords;

        return view('vocabularies.voca', compact(
            'words',
            'myWords',
            'myVocabStats',
            'filterOptions',
            'activeFilters'
        ));
    }

    /**
     * Export the active user's learned vocabulary ("Từ vựng của tôi") to Excel (.xlsx).
     */
    public function exportExcel(VocabularyExcelService $excelService)
    {
        $user = \Illuminate\Support\Facades\Auth::user() ?: \App\Models\User::first();
        $userId = $user ? $user->id : 1;

        $myWords = VocabWord::where(function ($query) use ($userId) {
            $query->whereHas('studyLogs', function ($q) use ($userId) {
                $q->where('user_id', $userId);
            })->orWhereHas('reviews', function ($q) use ($userId) {
                $q->where('user_id', $userId);
            });
        })->with([
            'properties.stage',
            'studyLogs' => function ($query) use ($userId) {
                $query->where('user_id', $userId);
            },
            'studySessions' => function ($query) use ($userId) {
                $query->where('user_id', $userId)->orderBy('created_at', 'desc');
            },
            'reviews' => function ($query) use ($userId) {
                $query->where('user_id', $userId)->orderBy('created_at', 'desc');
            }
        ])->orderBy('word', 'asc')->get();

        $nowDay = \Carbon\Carbon::now()->startOfDay();

        $headers = [
            'Word',
            'UK Phonetic',
            'US Phonetic',
            'POS',
            'Meaning',
            'Example',
            'Example Translation',
            'Topic',
            'Reference',
            'Stage',
            'Độ thông dụng',
            'Tổng số lần ôn',
            'Ngày bắt đầu học',
            'Ngày ôn cuối',
            'Cảnh báo chưa ôn',
        ];

        $rows = [];
        foreach ($myWords as $w) {
            $latestReview = $w->reviews->first();
            $totalReviews = $w->reviews->count();

            $candidateDates = collect([
                $w->studyLogs->min('created_at'),
                $w->reviews->min('created_at'),
            ])->filter()->map(fn ($d) => \Carbon\Carbon::parse($d));

            $firstLearnedAt = $candidateDates->isNotEmpty()
                ? $candidateDates->sort()->first()
                : ($w->created_at ? \Carbon\Carbon::parse($w->created_at) : null);

            $lastReviewedAt = $latestReview && $latestReview->created_at
                ? \Carbon\Carbon::parse($latestReview->created_at)
                : null;

            if ($lastReviewedAt) {
                $days = max(0, (int) $lastReviewedAt->copy()->startOfDay()->diffInDays($nowDay, false));
                $warningText = $days === 0 ? 'Đã ôn hôm nay' : ($days . ' ngày chưa ôn');
            } else {
                $days = $firstLearnedAt
                    ? max(0, (int) $firstLearnedAt->copy()->startOfDay()->diffInDays($nowDay, false))
                    : 0;
                $warningText = $days === 0 ? 'Chưa ôn (học hôm nay)' : ('Chưa ôn (' . $days . ' ngày)');
            }

            $firstLearnedStr = $firstLearnedAt ? $firstLearnedAt->format('d/m/Y') : '';
            $lastReviewedStr = $lastReviewedAt ? $lastReviewedAt->format('d/m/Y') : 'Chưa ôn';
            $freqMeta = $w->frequency_meta;
            $freqLabel = $freqMeta ? $freqMeta['label'] : '';

            if ($w->properties->isEmpty()) {
                $rows[] = [
                    $w->word,
                    $w->uk_phonetic ?? '',
                    $w->us_phonetic ?? '',
                    '',
                    '',
                    '',
                    '',
                    '',
                    '',
                    '',
                    $freqLabel,
                    $totalReviews . ' lần',
                    $firstLearnedStr,
                    $lastReviewedStr,
                    $warningText,
                ];
            } else {
                foreach ($w->properties as $prop) {
                    $rows[] = [
                        $w->word,
                        $w->uk_phonetic ?? '',
                        $w->us_phonetic ?? '',
                        $prop->part_of_speech ?? '',
                        $prop->meaning ?? '',
                        $prop->example_sentence ?? '',
                        $prop->example_translation ?? '',
                        $prop->topic ?? '',
                        $prop->reference ?? '',
                        $prop->stage ? $prop->stage->name : '',
                        $freqLabel,
                        $totalReviews . ' lần',
                        $firstLearnedStr,
                        $lastReviewedStr,
                        $warningText,
                    ];
                }
            }
        }

        $tmpFile = $excelService->buildXlsx($headers, $rows, 'TuVungCuaToi');
        $filename = 'tu-vung-cua-toi-' . date('Y-m-d') . '.xlsx';

        return response()->download($tmpFile, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    /**
     * Download a sample Excel (.xlsx) template for importing vocabulary.
     */
    public function downloadTemplate(VocabularyExcelService $excelService)
    {
        $headers = [
            'Word',
            'UK Phonetic',
            'US Phonetic',
            'POS',
            'Meaning',
            'Example',
            'Example Translation',
            'Topic',
            'Reference',
            'Stage',
        ];

        $sampleRows = [
            [
                'Achieve',
                '/əˈtʃiːv/',
                '/əˈtʃiːv/',
                'Verb',
                'Đạt được, giành được',
                'She worked hard to achieve her goals.',
                'Cô ấy đã làm việc chăm chỉ để đạt được mục tiêu của mình.',
                'Công việc',
                'Oxford 3000',
                'Giai đoạn 1',
            ],
            [
                'Focus',
                '/ˈfəʊ.kəs/',
                '/ˈfoʊ.kəs/',
                'Verb',
                'Tập trung vào',
                'Please focus on the main point.',
                'Vui lòng tập trung vào ý chính.',
                'Học tập',
                'Oxford 3000',
                'Giai đoạn 1',
            ],
            [
                '',
                '',
                '',
                'Noun',
                'Trọng tâm, tiêu điểm',
                'The main focus of the meeting is budget.',
                'Trọng tâm chính của cuộc họp là ngân sách.',
                'Kinh doanh',
                'Oxford 3000',
                'Giai đoạn 2',
            ],
        ];

        $tmpFile = $excelService->buildXlsx($headers, $sampleRows, 'MauNhapTuVung');

        return response()->download($tmpFile, 'mau-nhap-tu-vung.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    /**
     * Import vocabulary words & properties from an uploaded .xlsx or .csv file.
     */
    public function importExcel(Request $request, VocabularyExcelService $excelService)
    {
        $request->validate([
            'excel_file' => 'required|file|max:5120',
        ], [
            'excel_file.required' => 'Vui lòng chọn file Excel (.xlsx) hoặc CSV (.csv) để nhập.',
            'excel_file.max' => 'Dung lượng file không được vượt quá 5MB.',
        ]);

        $file = $request->file('excel_file');
        $ext = strtolower($file->getClientOriginalExtension());
        if (!in_array($ext, ['xlsx', 'csv', 'txt'], true)) {
            return redirect()->route('vocabulary.index')
                ->with('error', 'Định dạng file không hỗ trợ. Vui lòng chọn file .xlsx hoặc .csv.');
        }

        $user = \Illuminate\Support\Facades\Auth::user() ?: \App\Models\User::first();
        $userId = $user ? $user->id : 1;

        try {
            $rawRows = $excelService->parseFile($file->getRealPath(), $ext);
        } catch (\Throwable $e) {
            return redirect()->route('vocabulary.index')
                ->with('error', 'Không thể đọc file tải lên: ' . $e->getMessage());
        }

        if (count($rawRows) < 2) {
            return redirect()->route('vocabulary.index')
                ->with('error', 'File không có dữ liệu từ vựng (cần ít nhất 1 dòng tiêu đề và 1 dòng dữ liệu).');
        }

        // Map column headers flexibly (supports English & Vietnamese headers)
        $headerRow = array_map(fn ($h) => mb_strtolower(trim((string) $h), 'UTF-8'), $rawRows[0]);
        $colMap = [
            'word' => null,
            'uk_phonetic' => null,
            'us_phonetic' => null,
            'pos' => null,
            'meaning' => null,
            'example' => null,
            'example_translation' => null,
            'topic' => null,
            'reference' => null,
            'stage' => null,
        ];

        foreach ($headerRow as $idx => $h) {
            if ($colMap['word'] === null && in_array($h, ['word', 'từ', 'từ vựng', 'tu', 'tu vung'], true)) {
                $colMap['word'] = $idx;
            } elseif ($colMap['uk_phonetic'] === null && in_array($h, ['uk phonetic', 'uk', 'phiên âm anh', 'phien am anh'], true)) {
                $colMap['uk_phonetic'] = $idx;
            } elseif ($colMap['us_phonetic'] === null && in_array($h, ['us phonetic', 'us', 'phiên âm mỹ', 'phien am my'], true)) {
                $colMap['us_phonetic'] = $idx;
            } elseif ($colMap['pos'] === null && in_array($h, ['pos', 'part of speech', 'part_of_speech', 'loại từ', 'loai tu'], true)) {
                $colMap['pos'] = $idx;
            } elseif ($colMap['meaning'] === null && in_array($h, ['meaning', 'nghĩa', 'nghia'], true)) {
                $colMap['meaning'] = $idx;
            } elseif ($colMap['example'] === null && in_array($h, ['example', 'example sentence', 'example_sentence', 'ví dụ', 'vi du'], true)) {
                $colMap['example'] = $idx;
            } elseif ($colMap['example_translation'] === null && in_array($h, ['example translation', 'example_translation', 'dịch ví dụ', 'dich vi du', 'nghĩa ví dụ'], true)) {
                $colMap['example_translation'] = $idx;
            } elseif ($colMap['topic'] === null && in_array($h, ['topic', 'chủ đề', 'chu de'], true)) {
                $colMap['topic'] = $idx;
            } elseif ($colMap['reference'] === null && in_array($h, ['reference', 'tài liệu', 'tai lieu', 'nguồn'], true)) {
                $colMap['reference'] = $idx;
            } elseif ($colMap['stage'] === null && in_array($h, ['stage', 'giai đoạn', 'giai doan'], true)) {
                $colMap['stage'] = $idx;
            } elseif (!isset($colMap['frequency']) && in_array($h, ['frequency', 'frequency_level', 'độ thông dụng', 'do thong dung', 'tần suất', 'tan suat'], true)) {
                $colMap['frequency'] = $idx;
            }
        }

        if ($colMap['word'] === null) {
            return redirect()->route('vocabulary.index')
                ->with('error', 'Không tìm thấy cột "Word" (hoặc "Từ") ở dòng tiêu đề. Hãy tải File mẫu để xem đúng định dạng.');
        }

        // Load stages for resolving Stage column
        $stages = VocabStage::orderBy('order', 'asc')->get();
        $defaultStage = $stages->first();
        if (!$defaultStage) {
            $defaultStage = VocabStage::create([
                'name' => 'Giai đoạn 1',
                'description' => 'Nền tảng',
                'order' => 1,
            ]);
            $stages = collect([$defaultStage]);
        }

        $newWordsCount = 0;
        $newPropsCount = 0;
        $skippedRows = 0;
        $lastWordModel = null;

        $getVal = function (array $row, ?int $idx): string {
            if ($idx === null || !array_key_exists($idx, $row)) {
                return '';
            }
            return trim((string) $row[$idx]);
        };

        for ($r = 1; $r < count($rawRows); $r++) {
            $row = $rawRows[$r];

            // Skip completely empty rows
            $nonEmpty = array_filter($row, fn ($v) => trim((string) $v) !== '');
            if (empty($nonEmpty)) {
                continue;
            }

            $wordText = $getVal($row, $colMap['word']);
            $ukPhonetic = $getVal($row, $colMap['uk_phonetic']);
            $usPhonetic = $getVal($row, $colMap['us_phonetic']);
            $pos = $getVal($row, $colMap['pos']);
            $meaning = $getVal($row, $colMap['meaning']);
            $example = $getVal($row, $colMap['example']);
            $exampleTrans = $getVal($row, $colMap['example_translation']);
            $topic = $getVal($row, $colMap['topic']);
            $reference = $getVal($row, $colMap['reference']);
            $stageVal = $getVal($row, $colMap['stage']);
            $freqRaw = $getVal($row, $colMap['frequency'] ?? null);
            $freqResolved = null;
            if ($freqRaw !== '') {
                $fl = mb_strtolower($freqRaw, 'UTF-8');
                if (in_array($fl, ['very_common', 'rất thông dụng', 'rat thong dung', 'cốt lõi', 'cot loi', 'top 3000'], true)) {
                    $freqResolved = 'very_common';
                } elseif (in_array($fl, ['common', 'thông dụng', 'thong dung', 'top 5000'], true)) {
                    $freqResolved = 'common';
                } elseif (in_array($fl, ['specialized', 'chuyên ngành', 'chuyen nganh', 'chuyên ngành / tb', 'trung bình', 'trung binh'], true)) {
                    $freqResolved = 'specialized';
                } elseif (in_array($fl, ['rare', 'ít gặp', 'it gap', 'ít gặp / chỉ cần biết', 'hiếm gặp', 'hiem gap', 'chỉ cần biết'], true)) {
                    $freqResolved = 'rare';
                }
            }

            // Resolve or carry-forward word
            if ($wordText !== '') {
                $wordModel = VocabWord::whereRaw('LOWER(word) = ?', [mb_strtolower($wordText, 'UTF-8')])->first();
                if (!$wordModel) {
                    $wordModel = VocabWord::create([
                        'word' => $wordText,
                        'uk_phonetic' => $ukPhonetic !== '' ? $ukPhonetic : null,
                        'us_phonetic' => $usPhonetic !== '' ? $usPhonetic : null,
                        'frequency_level' => $freqResolved,
                    ]);
                    $newWordsCount++;
                } else {
                    $updated = false;
                    if (empty($wordModel->uk_phonetic) && $ukPhonetic !== '') {
                        $wordModel->uk_phonetic = $ukPhonetic;
                        $updated = true;
                    }
                    if (empty($wordModel->us_phonetic) && $usPhonetic !== '') {
                        $wordModel->us_phonetic = $usPhonetic;
                        $updated = true;
                    }
                    if (empty($wordModel->frequency_level) && $freqResolved !== null) {
                        $wordModel->frequency_level = $freqResolved;
                        $updated = true;
                    }
                    if ($updated) {
                        $wordModel->save();
                    }
                }
                $lastWordModel = $wordModel;
            } elseif ($lastWordModel !== null) {
                $wordModel = $lastWordModel;
            } else {
                $skippedRows++;
                continue;
            }

            // Ensure word is registered in the user's learned vocabulary ("Từ vựng của tôi")
            VocabStudyLog::firstOrCreate(
                ['user_id' => $userId, 'word_id' => $wordModel->id],
                ['sessions_count' => 1, 'study_time_minutes' => 0, 'review_time_minutes' => 0]
            );

            // Resolve stage by name or order number
            $stageModel = $defaultStage;
            if ($stageVal !== '') {
                $stageLower = mb_strtolower($stageVal, 'UTF-8');
                $matched = $stages->first(function ($s) use ($stageLower, $stageVal) {
                    if (mb_strtolower($s->name, 'UTF-8') === $stageLower) {
                        return true;
                    }
                    if (is_numeric($stageVal) && (int) $s->order === (int) $stageVal) {
                        return true;
                    }
                    return false;
                });
                if ($matched) {
                    $stageModel = $matched;
                }
            }

            // Add lexical property if meaning is provided and not duplicated
            if ($meaning !== '') {
                $posFinal = $pos !== '' ? $pos : 'Other';
                $existsProp = VocabProperty::where('word_id', $wordModel->id)
                    ->whereRaw('LOWER(part_of_speech) = ?', [mb_strtolower($posFinal, 'UTF-8')])
                    ->whereRaw('LOWER(meaning) = ?', [mb_strtolower($meaning, 'UTF-8')])
                    ->exists();

                if (!$existsProp) {
                    VocabProperty::create([
                        'word_id' => $wordModel->id,
                        'stage_id' => $stageModel->id,
                        'part_of_speech' => $posFinal,
                        'meaning' => $meaning,
                        'example_sentence' => $example !== '' ? $example : null,
                        'example_translation' => $exampleTrans !== '' ? $exampleTrans : null,
                        'topic' => $topic !== '' ? $topic : null,
                        'reference' => $reference !== '' ? $reference : null,
                    ]);
                    $newPropsCount++;
                } else {
                    $skippedRows++;
                }
            }
        }

        return redirect()->route('vocabulary.index')->with(
            'success',
            "Nhập Excel hoàn tất: +{$newWordsCount} từ mới, +{$newPropsCount} nét nghĩa mới" . ($skippedRows > 0 ? " (bỏ qua {$skippedRows} dòng trùng/không hợp lệ)." : '.')
        );
    }

    /**
     * Store a new vocabulary word.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'word' => 'required|string|max:255|unique:vocab_words,word',
            'uk_phonetic' => 'nullable|string',
            'us_phonetic' => 'nullable|string',
        ]);

        $word = VocabWord::create($data);
        return response()->json($word, 201);
    }

    /**
     * Show detailed view (or JSON) for a single vocabulary word:
     * Growth Tree, Review Stats/History, and per-word Stage Timeline.
     */
    public function show(Request $request, $id)
    {
        $user = \Illuminate\Support\Facades\Auth::user() ?: \App\Models\User::first();
        $userId = $user ? $user->id : 1;

        $activeWord = VocabWord::with([
            'properties.stage',
            'audios',
            'studyLogs' => function ($query) use ($userId) {
                $query->where('user_id', $userId);
            },
            'studySessions' => function ($query) use ($userId) {
                $query->where('user_id', $userId)->orderBy('created_at', 'desc');
            },
            'reviews' => function ($query) use ($userId) {
                $query->where('user_id', $userId)->orderBy('created_at', 'desc');
            }
        ])->findOrFail($id);

        if ($request->wantsJson()) {
            return response()->json($activeWord);
        }

        // Fetch all growth stages ordered chronologically, loading ONLY this word's properties for the timeline
        $stages = VocabStage::with([
            'properties' => function ($query) use ($activeWord) {
                $query->where('word_id', $activeWord->id)->with('word');
            }
        ])->orderBy('order', 'asc')->get();

        // Construct the progressive Growth Tree for this word
        $growthTree = [];
        foreach ($stages as $stage) {
            $accumulated = VocabProperty::where('word_id', $activeWord->id)
                ->whereHas('stage', function ($query) use ($stage) {
                    $query->where('order', '<=', $stage->order);
                })
                ->with('stage')
                ->get()
                ->map(function ($prop) use ($stage) {
                    $prop->status = ($prop->stage_id == $stage->id) ? 'new' : 'old';
                    return $prop;
                });

            $growthTree[$stage->id] = [
                'stage' => $stage,
                'properties' => $accumulated
            ];
        }

        $isAdminUser = $user && method_exists($user, 'isAdmin') && $user->isAdmin();

        // Admin base lesson content (built by Admin, or auto-generated from word properties if not authored yet)
        $adminBaseContent = !empty(trim(strip_tags((string) ($activeWord->lesson_content ?? ''))))
            ? $activeWord->lesson_content
            : $this->generateDefaultLessonHtml($activeWord);

        // User's personal edit versions for this word
        $userVersions = VocabLessonVersion::where('word_id', $activeWord->id)
            ->where('role_type', 'user')
            ->where('user_id', $userId)
            ->with('user')
            ->orderByDesc('version_number')
            ->get();

        // Admin base revision history for this word
        $adminVersions = VocabLessonVersion::where('word_id', $activeWord->id)
            ->where('role_type', 'admin')
            ->with('user')
            ->orderByDesc('version_number')
            ->get();

        $currentUserVersion = $userVersions->firstWhere('is_current', true) ?? $userVersions->first();
        $activeLessonContent = $currentUserVersion ? $currentUserVersion->content : $adminBaseContent;

        // Primary (default) meaning displayed prominently in the Word Header
        $primaryProperty = $activeWord->properties->firstWhere('is_primary', true)
            ?? $activeWord->properties->first();

        // Spaced Repetition (SRS) & Batch Session history for this word
        $wordSrsProfile = (new VocabBatchSessionController())->computeWordSrsProfile($userId, $activeWord->id);

        return view('vocabularies.show', compact(
            'activeWord',
            'stages',
            'growthTree',
            'activeLessonContent',
            'adminBaseContent',
            'userVersions',
            'adminVersions',
            'currentUserVersion',
            'isAdminUser',
            'primaryProperty',
            'wordSrsProfile'
        ));
    }

    /**
     * Mark a specific VocabProperty as the default primary meaning of the word.
     */
    public function setPrimaryMeaning($wordId, $propertyId)
    {
        $word = VocabWord::findOrFail($wordId);
        $property = VocabProperty::where('word_id', $word->id)->findOrFail($propertyId);

        VocabProperty::where('word_id', $word->id)->update(['is_primary' => false]);
        $property->update(['is_primary' => true]);

        return redirect()->route('vocabulary.show', $word->id)
            ->with('success', 'Đã đặt nghĩa chính mặc định cho "' . $word->word . '" là: ' . $property->meaning);
    }

    /**
     * Update the word's frequency / priority level ("Độ thông dụng của từ").
     */
    public function updateFrequency(Request $request, $id)
    {
        $word = VocabWord::findOrFail($id);

        $validated = $request->validate([
            'frequency_level' => 'nullable|in:very_common,common,specialized,rare',
        ]);

        $level = !empty($validated['frequency_level']) ? $validated['frequency_level'] : null;
        $word->update(['frequency_level' => $level]);

        $options = VocabWord::frequencyOptions();
        $label = $level && isset($options[$level])
            ? ($options[$level]['icon'] . ' ' . $options[$level]['label'])
            : 'Chưa phân loại';

        return redirect()->route('vocabulary.show', $word->id)
            ->with('success', 'Đã cập nhật độ thông dụng cho "' . $word->word . '" thành: ' . $label . '.');
    }

    /**
     * Update or reset the estimated study time (minutes) for a vocabulary word.
     */
    public function updateEstimatedStudyTime(Request $request, $id)
    {
        $word = VocabWord::with('properties')->findOrFail($id);

        $validated = $request->validate([
            'estimated_study_minutes' => 'nullable|integer|min:1|max:300',
        ], [
            'estimated_study_minutes.integer' => 'Thời gian học dự kiến phải là số nguyên (phút).',
            'estimated_study_minutes.min' => 'Thời gian học dự kiến tối thiểu là 1 phút.',
            'estimated_study_minutes.max' => 'Thời gian học dự kiến tối đa là 300 phút.',
        ]);

        $customMin = !empty($validated['estimated_study_minutes'])
            ? (int) $validated['estimated_study_minutes']
            : null;

        $word->update(['estimated_study_minutes' => $customMin]);

        $effective = $word->effective_study_minutes;
        $msg = $customMin === null
            ? "Đã đặt lại thời gian học dự kiến cho \"{$word->word}\" theo tự động ước tính ({$effective} phút)."
            : "Đã cập nhật thời gian học dự kiến cho \"{$word->word}\" thành {$effective} phút.";

        return redirect()->route('vocabulary.show', $word->id)->with('success', $msg);
    }

    /**
     * Log a real study session duration (strictly separated from review_time_minutes),
     * and optionally append the user's personal example sentence as a new lesson version.
     */
    public function logStudySession(Request $request, $id)
    {
        $word = VocabWord::with('properties.stage')->findOrFail($id);
        $user = \Illuminate\Support\Facades\Auth::user() ?: \App\Models\User::first();
        $userId = $user ? $user->id : 1;

        $validated = $request->validate([
            'duration_seconds' => 'required|integer|min:1|max:36000',
            'completed_steps' => 'nullable|integer|min:0|max:5',
            'total_steps' => 'nullable|integer|min:1|max:5',
            'study_mode' => 'nullable|in:guided,quick,manual',
            'completed_step_keys' => 'nullable|string|max:50',
            'personal_example' => 'nullable|string|max:600',
            'save_example_to_lesson' => 'nullable|boolean',
            'session_details' => 'nullable|string|max:2000',
        ]);

        $seconds = (int) $validated['duration_seconds'];
        $addedMinutes = max(1, (int) round($seconds / 60));
        $completedSteps = (int) ($validated['completed_steps'] ?? 0);
        $totalSteps = (int) ($validated['total_steps'] ?? 5);
        $studyMode = $validated['study_mode'] ?? ($completedSteps > 0 ? 'guided' : 'manual');
        $stepKeys = array_values(array_filter(
            array_map('intval', explode(',', (string) ($validated['completed_step_keys'] ?? ''))),
            fn ($v) => $v >= 1 && $v <= 5
        ));
        $personalExample = trim((string) ($validated['personal_example'] ?? ''));

        $studyLog = VocabStudyLog::firstOrCreate(
            ['user_id' => $userId, 'word_id' => $word->id],
            ['sessions_count' => 0, 'study_time_minutes' => 0, 'review_time_minutes' => 0]
        );

        $studyLog->sessions_count = (int) $studyLog->sessions_count + 1;
        $studyLog->study_time_minutes = (int) $studyLog->study_time_minutes + $addedMinutes;
        $studyLog->save();

        $decodedDetails = null;
        if (!empty($validated['session_details'])) {
            $parsed = json_decode($validated['session_details'], true);
            if (is_array($parsed)) {
                $decodedDetails = [
                    'listen_count' => isset($parsed['listen_count']) ? (int) $parsed['listen_count'] : 0,
                    'spelling_answer' => isset($parsed['spelling_answer']) ? mb_substr(trim((string) $parsed['spelling_answer']), 0, 120) : null,
                    'spelling_correct' => isset($parsed['spelling_correct']) ? (bool) $parsed['spelling_correct'] : null,
                    'recall_answer' => isset($parsed['recall_answer']) ? mb_substr(trim((string) $parsed['recall_answer']), 0, 120) : null,
                    'recall_correct' => isset($parsed['recall_correct']) ? (bool) $parsed['recall_correct'] : null,
                ];
            }
        }

        // Record individual study session entry for Lịch sử học
        VocabStudySession::create([
            'user_id' => $userId,
            'word_id' => $word->id,
            'duration_seconds' => $seconds,
            'duration_minutes' => $addedMinutes,
            'study_mode' => $studyMode,
            'completed_steps' => $completedSteps,
            'total_steps' => $totalSteps,
            'completed_step_keys' => !empty($stepKeys) ? $stepKeys : null,
            'personal_example' => $personalExample !== '' ? $personalExample : null,
            'details' => $decodedDetails,
        ]);

        // Optionally append user's personal example sentence into a new personal lesson version
        $savedExampleNote = '';
        if ($personalExample !== '' && $request->boolean('save_example_to_lesson')) {
            $latestUserVer = VocabLessonVersion::where('word_id', $word->id)
                ->where('role_type', 'user')
                ->where('user_id', $userId)
                ->orderByDesc('version_number')
                ->first();

            $baseHtml = $latestUserVer
                ? $latestUserVer->content
                : (!empty(trim(strip_tags((string) ($word->lesson_content ?? ''))))
                    ? $word->lesson_content
                    : $this->generateDefaultLessonHtml($word));

            $dateStr = \Carbon\Carbon::now()->format('d/m/Y');
            $appendedBlock = '<blockquote><strong>💬 Ví dụ tự đặt (' . $dateStr . '):</strong> ' . e($personalExample) . '</blockquote>';
            $newContent = $baseHtml . "\n" . $appendedBlock;

            VocabLessonVersion::where('word_id', $word->id)
                ->where('role_type', 'user')
                ->where('user_id', $userId)
                ->update(['is_current' => false]);

            $nextUserVer = ($latestUserVer ? (int) $latestUserVer->version_number : 0) + 1;

            VocabLessonVersion::create([
                'word_id' => $word->id,
                'user_id' => $userId,
                'version_number' => $nextUserVer,
                'role_type' => 'user',
                'content' => $newContent,
                'change_note' => 'Bổ sung ví dụ tự đặt từ phiên học',
                'is_current' => true,
            ]);

            $savedExampleNote = " và đã lưu câu ví dụ vào Nội dung bài học (Phiên bản v{$nextUserVer})";
        }

        $stepsMsg = $completedSteps > 0 ? " ({$completedSteps}/5 bước)" : '';

        return redirect()->route('vocabulary.show', $word->id)
            ->with('success', "Đã hoàn thành phiên học{$stepsMsg}: +{$addedMinutes} phút vào Thời gian học của từ \"{$word->word}\"{$savedExampleNote}.");
    }

    /**
     * Upload an image, GIF, or short video to embed directly inside the Lesson Content editor.
     */
    public function uploadLessonMedia(Request $request, $id)
    {
        $word = VocabWord::findOrFail($id);

        $request->validate([
            'media_file' => 'required|file|max:30720', // max 30MB
        ], [
            'media_file.required' => 'Vui lòng chọn tệp hình ảnh, GIF hoặc video.',
            'media_file.max' => 'Dung lượng tệp tối đa là 30MB.',
        ]);

        $file = $request->file('media_file');
        $ext = strtolower($file->getClientOriginalExtension() ?: '');
        $mime = strtolower($file->getMimeType() ?: '');

        $imageExts = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
        $videoExts = ['mp4', 'webm', 'ogg', 'mov'];

        if (in_array($ext, $imageExts, true) || str_starts_with($mime, 'image/')) {
            $mediaType = 'image';
            if ($ext === '' || !in_array($ext, $imageExts, true)) {
                $ext = str_contains($mime, 'gif') ? 'gif' : (str_contains($mime, 'png') ? 'png' : (str_contains($mime, 'webp') ? 'webp' : 'jpg'));
            }
        } elseif (in_array($ext, $videoExts, true) || str_starts_with($mime, 'video/')) {
            $mediaType = 'video';
            if ($ext === '' || !in_array($ext, $videoExts, true)) {
                $ext = str_contains($mime, 'webm') ? 'webm' : 'mp4';
            }
        } else {
            return response()->json([
                'message' => 'Định dạng không được hỗ trợ. Chỉ hỗ trợ ảnh (JPG, PNG, WEBP, GIF) hoặc video ngắn (MP4, WEBM, OGG, MOV).',
            ], 422);
        }

        $filename = $mediaType . '-' . time() . '-' . \Illuminate\Support\Str::random(6) . '.' . $ext;
        $path = $file->storeAs('vocab-lesson-media/word-' . $word->id, $filename, 'public');

        return response()->json([
            'url' => asset('storage/' . $path),
            'type' => $mediaType,
            'name' => $file->getClientOriginalName(),
        ]);
    }

    /**
     * Build a structured default HTML lesson document from the word's properties
     * when Admin has not authored a custom HTML lesson yet.
     */
    protected function generateDefaultLessonHtml(VocabWord $word): string
    {
        $propsByPos = ($word->properties ?? collect())->groupBy('part_of_speech');
        if ($propsByPos->isEmpty()) {
            return '<p>Chưa có nội dung bài học mẫu cho từ <strong>' . e($word->word) . '</strong>. Bạn có thể bấm <em>Chỉnh sửa bài học</em> để tự xây dựng nội dung.</p>';
        }

        $html = '<h4>1. Ý nghĩa &amp; Cách dùng chính</h4>';
        foreach ($propsByPos as $pos => $props) {
            $html .= '<p><strong>[' . e($pos) . ']</strong></p><ul>';
            foreach ($props as $prop) {
                $html .= '<li><strong>' . e($prop->meaning) . '</strong>';
                $meta = array_filter([
                    $prop->stage ? $prop->stage->name : null,
                    $prop->topic,
                    $prop->reference,
                ]);
                if (!empty($meta)) {
                    $html .= ' <span style="color: #64748b; font-size: 12.5px;">(' . e(implode(' · ', $meta)) . ')</span>';
                }
                if (!empty($prop->example_sentence)) {
                    $html .= '<br><em>"' . e($prop->example_sentence) . '"</em>';
                    if (!empty($prop->example_translation)) {
                        $html .= '<br><span style="color: #475569;">→ ' . e($prop->example_translation) . '</span>';
                    }
                }
                $html .= '</li>';
            }
            $html .= '</ul>';
        }

        $html .= '<h4>2. Ghi chú mở rộng &amp; Ví dụ bổ sung</h4>';
        $html .= '<p><em>(Bạn có thể bổ sung thêm nghĩa, cụm từ đi kèm (collocations), từ đồng nghĩa/trái nghĩa hoặc ví dụ thực tế của riêng mình tại đây...)</em></p>';

        return $html;
    }

    /**
     * Save a new version of the full lesson content (Admin base version OR User personal revision).
     */
    public function saveLessonContent(Request $request, $id)
    {
        $word = VocabWord::with('properties.stage')->findOrFail($id);
        $user = \Illuminate\Support\Facades\Auth::user() ?: \App\Models\User::first();
        $userId = $user ? $user->id : 1;
        $isAdminUser = $user && method_exists($user, 'isAdmin') && $user->isAdmin();

        $validated = $request->validate([
            'lesson_content' => 'required|string',
            'change_note' => 'nullable|string|max:255',
            'save_as_admin' => 'nullable|boolean',
        ], [
            'lesson_content.required' => 'Nội dung bài học không được để trống.',
        ]);

        $rawContent = trim((string) $validated['lesson_content']);
        // Strip dangerous <script> tags while keeping rich formatting HTML
        $cleanContent = preg_replace('/<script\b[^>]*>(.*?)<\/script>/is', '', $rawContent);

        if (trim(strip_tags($cleanContent)) === '') {
            return redirect()->back()->withErrors(['lesson_content' => 'Nội dung bài học không được để trống.']);
        }

        $saveAsAdmin = $isAdminUser && $request->boolean('save_as_admin');
        $changeNote = trim((string) ($validated['change_note'] ?? ''));

        if ($saveAsAdmin) {
            // Update Admin base lesson on vocab_words and log an admin version
            $word->update(['lesson_content' => $cleanContent]);

            VocabLessonVersion::where('word_id', $word->id)
                ->where('role_type', 'admin')
                ->update(['is_current' => false]);

            $nextAdminVer = (int) VocabLessonVersion::where('word_id', $word->id)
                ->where('role_type', 'admin')
                ->max('version_number') + 1;

            VocabLessonVersion::create([
                'word_id' => $word->id,
                'user_id' => $userId,
                'version_number' => $nextAdminVer,
                'role_type' => 'admin',
                'content' => $cleanContent,
                'change_note' => $changeNote !== '' ? $changeNote : 'Admin cập nhật bản gốc bài học',
                'is_current' => true,
            ]);

            return redirect()->route('vocabulary.show', $word->id)
                ->with('success', "Đã cập nhật Bản gốc Admin (v{$nextAdminVer}) cho bài học từ \"{$word->word}\".");
        }

        // Save as a new personal revision for the current user (keeping all previous versions)
        VocabLessonVersion::where('word_id', $word->id)
            ->where('role_type', 'user')
            ->where('user_id', $userId)
            ->update(['is_current' => false]);

        $nextUserVer = (int) VocabLessonVersion::where('word_id', $word->id)
            ->where('role_type', 'user')
            ->where('user_id', $userId)
            ->max('version_number') + 1;

        VocabLessonVersion::create([
            'word_id' => $word->id,
            'user_id' => $userId,
            'version_number' => $nextUserVer,
            'role_type' => 'user',
            'content' => $cleanContent,
            'change_note' => $changeNote !== '' ? $changeNote : 'Chỉnh sửa & bổ sung nội dung bài học',
            'is_current' => true,
        ]);

        return redirect()->route('vocabulary.show', $word->id)
            ->with('success', "Đã lưu Phiên bản v{$nextUserVer} cho bài học từ \"{$word->word}\".");
    }

    /**
     * Restore a previous version (user or admin) as a new current personal version without losing history.
     */
    public function restoreLessonVersion($wordId, $versionId)
    {
        $word = VocabWord::findOrFail($wordId);
        $user = \Illuminate\Support\Facades\Auth::user() ?: \App\Models\User::first();
        $userId = $user ? $user->id : 1;

        $targetVersion = VocabLessonVersion::where('word_id', $word->id)
            ->where(function ($q) use ($userId) {
                $q->where('role_type', 'admin')
                  ->orWhere('user_id', $userId);
            })
            ->findOrFail($versionId);

        VocabLessonVersion::where('word_id', $word->id)
            ->where('role_type', 'user')
            ->where('user_id', $userId)
            ->update(['is_current' => false]);

        $nextUserVer = (int) VocabLessonVersion::where('word_id', $word->id)
            ->where('role_type', 'user')
            ->where('user_id', $userId)
            ->max('version_number') + 1;

        $sourceLabel = $targetVersion->role_type === 'admin'
            ? "Bản gốc Admin v{$targetVersion->version_number}"
            : "Phiên bản v{$targetVersion->version_number}";

        VocabLessonVersion::create([
            'word_id' => $word->id,
            'user_id' => $userId,
            'version_number' => $nextUserVer,
            'role_type' => 'user',
            'content' => $targetVersion->content,
            'change_note' => "Khôi phục từ {$sourceLabel}",
            'is_current' => true,
        ]);

        return redirect()->route('vocabulary.show', $word->id)
            ->with('success', "Đã khôi phục nội dung từ {$sourceLabel} (tạo thành Phiên bản v{$nextUserVer}).");
    }

    /**
     * Reset user's active lesson content back to the latest Admin base version (creating a new revision in history).
     */
    public function resetLessonToAdminBase($wordId)
    {
        $word = VocabWord::with('properties.stage')->findOrFail($wordId);
        $user = \Illuminate\Support\Facades\Auth::user() ?: \App\Models\User::first();
        $userId = $user ? $user->id : 1;

        $adminBaseContent = !empty(trim(strip_tags((string) ($word->lesson_content ?? ''))))
            ? $word->lesson_content
            : $this->generateDefaultLessonHtml($word);

        VocabLessonVersion::where('word_id', $word->id)
            ->where('role_type', 'user')
            ->where('user_id', $userId)
            ->update(['is_current' => false]);

        $nextUserVer = (int) VocabLessonVersion::where('word_id', $word->id)
            ->where('role_type', 'user')
            ->where('user_id', $userId)
            ->max('version_number') + 1;

        VocabLessonVersion::create([
            'word_id' => $word->id,
            'user_id' => $userId,
            'version_number' => $nextUserVer,
            'role_type' => 'user',
            'content' => $adminBaseContent,
            'change_note' => 'Khôi phục về Bản gốc của Admin',
            'is_current' => true,
        ]);

        return redirect()->route('vocabulary.show', $word->id)
            ->with('success', "Đã khôi phục về Bản gốc của Admin (lưu thành Phiên bản v{$nextUserVer}).");
    }

    /**
     * Store a new pronunciation audio entry (upload, direct mic recording, or external URL) for a word.
     */
    public function storeAudio(Request $request, $id)
    {
        $word = VocabWord::findOrFail($id);
        $user = \Illuminate\Support\Facades\Auth::user() ?: \App\Models\User::first();
        $userId = $user ? $user->id : null;

        $sourceType = $request->input('source_type', 'upload');

        $rules = [
            'label' => 'required|string|max:120',
            'accent' => 'nullable|string|max:40',
            'speaker_gender' => 'nullable|in:male,female,other',
            'source_type' => 'required|in:upload,record,url',
            'note' => 'nullable|string|max:500',
            'is_default' => 'nullable|boolean',
        ];

        if ($sourceType === 'url') {
            $rules['audio_url'] = 'required|url|max:1000';
        } else {
            $rules['audio_file'] = 'required|file|max:15360';
        }

        $validated = $request->validate($rules, [
            'label.required' => 'Vui lòng nhập nhãn hoặc tên người nói cho âm thanh.',
            'audio_url.required' => 'Vui lòng nhập đường dẫn URL âm thanh.',
            'audio_url.url' => 'Đường dẫn URL âm thanh không hợp lệ.',
            'audio_file.required' => $sourceType === 'record'
                ? 'Vui lòng ghi âm trước khi lưu.'
                : 'Vui lòng chọn tệp âm thanh để tải lên.',
            'audio_file.max' => 'Dung lượng tệp âm thanh tối đa 15MB.',
        ]);

        $audioPath = null;
        $audioUrl = null;

        if ($sourceType === 'url') {
            $audioUrl = trim($validated['audio_url']);
        } else {
            $file = $request->file('audio_file');
            $ext = strtolower($file->getClientOriginalExtension() ?: '');
            $mime = strtolower($file->getMimeType() ?: '');
            $allowedExts = ['mp3', 'wav', 'm4a', 'ogg', 'oga', 'webm', 'aac', 'mp4', 'flac', 'opus'];

            if ($ext === '' || !in_array($ext, $allowedExts, true)) {
                // Infer from mime type (useful for MediaRecorder blobs)
                if (str_contains($mime, 'webm')) {
                    $ext = 'webm';
                } elseif (str_contains($mime, 'ogg') || str_contains($mime, 'opus')) {
                    $ext = 'ogg';
                } elseif (str_contains($mime, 'wav')) {
                    $ext = 'wav';
                } elseif (str_contains($mime, 'mpeg') || str_contains($mime, 'mp3')) {
                    $ext = 'mp3';
                } elseif (str_contains($mime, 'mp4') || str_contains($mime, 'm4a') || str_contains($mime, 'aac')) {
                    $ext = 'm4a';
                } else {
                    return redirect()->back()
                        ->withErrors(['audio_file' => 'Định dạng tệp âm thanh không được hỗ trợ (hỗ trợ mp3, wav, m4a, ogg, webm, aac).'])
                        ->withInput();
                }
            }

            $filename = 'audio-' . time() . '-' . \Illuminate\Support\Str::random(6) . '.' . $ext;
            $audioPath = $file->storeAs('vocab-audios/word-' . $word->id, $filename, 'public');
        }

        $hasExisting = VocabAudio::where('word_id', $word->id)->exists();
        $isDefault = $request->boolean('is_default') || !$hasExisting;

        if ($isDefault) {
            VocabAudio::where('word_id', $word->id)->update(['is_default' => false]);
        }

        VocabAudio::create([
            'word_id' => $word->id,
            'user_id' => $userId,
            'label' => trim($validated['label']),
            'accent' => !empty($validated['accent']) ? trim($validated['accent']) : null,
            'speaker_gender' => !empty($validated['speaker_gender']) ? $validated['speaker_gender'] : null,
            'source_type' => $sourceType,
            'audio_path' => $audioPath,
            'audio_url' => $audioUrl,
            'note' => !empty($validated['note']) ? trim($validated['note']) : null,
            'is_default' => $isDefault,
        ]);

        return redirect()->route('vocabulary.show', $word->id)
            ->with('success', 'Đã thêm âm thanh "' . trim($validated['label']) . '" cho từ "' . $word->word . '".');
    }

    /**
     * Update metadata of an existing vocabulary audio entry.
     */
    public function updateAudio(Request $request, $wordId, $audioId)
    {
        $audio = VocabAudio::where('word_id', $wordId)->findOrFail($audioId);

        $rules = [
            'label' => 'required|string|max:120',
            'accent' => 'nullable|string|max:40',
            'speaker_gender' => 'nullable|in:male,female,other',
            'note' => 'nullable|string|max:500',
            'is_default' => 'nullable|boolean',
        ];

        if ($audio->source_type === 'url') {
            $rules['audio_url'] = 'required|url|max:1000';
        }

        $validated = $request->validate($rules);

        $isDefault = $request->boolean('is_default');
        if ($isDefault) {
            VocabAudio::where('word_id', $wordId)
                ->where('id', '!=', $audio->id)
                ->update(['is_default' => false]);
        }

        $updateData = [
            'label' => trim($validated['label']),
            'accent' => !empty($validated['accent']) ? trim($validated['accent']) : null,
            'speaker_gender' => !empty($validated['speaker_gender']) ? $validated['speaker_gender'] : null,
            'note' => !empty($validated['note']) ? trim($validated['note']) : null,
            'is_default' => $isDefault,
        ];

        if ($audio->source_type === 'url' && isset($validated['audio_url'])) {
            $updateData['audio_url'] = trim($validated['audio_url']);
        }

        $audio->update($updateData);

        return redirect()->route('vocabulary.show', $wordId)
            ->with('success', 'Đã cập nhật thông tin âm thanh "' . $audio->label . '".');
    }

    /**
     * Mark a specific audio entry as the default pronunciation for this word.
     */
    public function setDefaultAudio($wordId, $audioId)
    {
        $audio = VocabAudio::where('word_id', $wordId)->findOrFail($audioId);

        VocabAudio::where('word_id', $wordId)->update(['is_default' => false]);
        $audio->update(['is_default' => true]);

        return redirect()->route('vocabulary.show', $wordId)
            ->with('success', 'Đã đặt "' . $audio->label . '" làm âm thanh phát mặc định.');
    }

    /**
     * Delete a pronunciation audio entry and its stored file if present.
     */
    public function destroyAudio($wordId, $audioId)
    {
        $audio = VocabAudio::where('word_id', $wordId)->findOrFail($audioId);
        $wasDefault = $audio->is_default;
        $label = $audio->label;

        if (!empty($audio->audio_path) && Storage::disk('public')->exists($audio->audio_path)) {
            Storage::disk('public')->delete($audio->audio_path);
        }

        $audio->delete();

        if ($wasDefault) {
            $nextAudio = VocabAudio::where('word_id', $wordId)->orderByDesc('created_at')->first();
            if ($nextAudio) {
                $nextAudio->update(['is_default' => true]);
            }
        }

        return redirect()->route('vocabulary.show', $wordId)
            ->with('success', 'Đã xóa âm thanh "' . $label . '".');
    }

    /**
     * Update a vocabulary word.
     */
    public function update(Request $request, $id)
    {
        $word = VocabWord::findOrFail($id);
        $data = $request->validate([
            'word' => 'sometimes|required|string|max:255|unique:vocab_words,word,' . $word->id,
            'uk_phonetic' => 'nullable|string',
            'us_phonetic' => 'nullable|string',
        ]);

        $word->update($data);
        return response()->json($word);
    }

    /**
     * Delete a word.
     */
    public function destroy($id)
    {
        $word = VocabWord::findOrFail($id);
        $word->delete();
        return response()->json(null, 24);
    }

    /**
     * Display the student vocabulary multi-level active recall quiz view
     * (4 modes: Modular, Outline Form, Blank-Sheet Compare, and Flashcard).
     */
    public function review($id)
    {
        $user = \Illuminate\Support\Facades\Auth::user() ?: \App\Models\User::first();
        $userId = $user ? $user->id : 1;

        $word = VocabWord::with(['properties.stage', 'audios'])->findOrFail($id);

        // Fetch the user's latest personal lesson content or Admin base lesson for Blank-Sheet comparison
        $latestUserVer = VocabLessonVersion::where('word_id', $word->id)
            ->where('role_type', 'user')
            ->where('user_id', $userId)
            ->orderByDesc('version_number')
            ->first();

        $activeLessonContent = $latestUserVer
            ? $latestUserVer->content
            : (!empty(trim(strip_tags((string) ($word->lesson_content ?? ''))))
                ? $word->lesson_content
                : $this->generateDefaultLessonHtml($word));

        // Extract key concepts/keywords for automatic coverage scoring in Blank-Sheet mode
        $referenceKeywords = collect([$word->word]);
        foreach ($word->properties as $prop) {
            if (!empty($prop->part_of_speech)) $referenceKeywords->push($prop->part_of_speech);
            if (!empty($prop->meaning)) $referenceKeywords->push($prop->meaning);
            if (!empty($prop->example_sentence)) $referenceKeywords->push($prop->example_sentence);
        }
        $referenceKeywords = $referenceKeywords->filter()->unique()->values()->all();

        $primaryProperty = $word->properties->firstWhere('is_primary', true) ?? $word->properties->first();

        return view('vocabularies.review', compact(
            'word',
            'activeLessonContent',
            'referenceKeywords',
            'primaryProperty'
        ));
    }

    /**
     * Submit and grade the vocabulary active recall quiz across all 4 review modes.
     */
    public function submitReview(Request $request, $id)
    {
        $activeWord = VocabWord::with('properties.stage')->findOrFail($id);

        $user = \Illuminate\Support\Facades\Auth::user() ?: \App\Models\User::first();
        if (!$user) {
            return redirect()->back()->with('error', 'Học viên cần đăng nhập để làm bài ôn tập.');
        }

        $oldUnlockedIds = $user->achievements()->pluck('achievements.id')->toArray();
        $durationSeconds = max(1, intval($request->input('duration_seconds', 1)));
        $reviewMode = $request->input('review_mode', 'outline_form');
        if (!in_array($reviewMode, ['modular', 'outline_form', 'blank_sheet', 'flashcard'], true)) {
            $reviewMode = 'outline_form';
        }

        $normalize = function ($s) {
            $s = mb_strtolower((string) $s, 'UTF-8');
            $s = preg_replace('/[.,?!;:+\-_\/*()\'"“”`~<>?@#$%^&|\\\]/', '', $s);
            $s = preg_replace('/\s+/', '', $s);
            return trim($s);
        };

        $totalScore = 0.0;
        $answersPayload = ['mode' => $reviewMode];

        if ($reviewMode === 'blank_sheet') {
            // Mode 3 (Highest): Full blank-sheet recall compared against current lesson document
            $recalledText = trim((string) $request->input('blank_sheet_text', ''));
            $selfScore = $request->input('blank_sheet_score');
            $matchedKeywords = json_decode((string) $request->input('blank_sheet_matched', '[]'), true) ?: [];
            $missedKeywords = json_decode((string) $request->input('blank_sheet_missed', '[]'), true) ?: [];
            $autoCoverage = (int) $request->input('blank_sheet_coverage', 0);

            $totalScore = is_numeric($selfScore)
                ? max(0, min(100, (float) $selfScore))
                : max(0, min(100, (float) $autoCoverage));

            $latestUserVer = VocabLessonVersion::where('word_id', $activeWord->id)
                ->where('role_type', 'user')
                ->where('user_id', $user->id)
                ->orderByDesc('version_number')
                ->first();

            $referenceLessonHtml = $latestUserVer
                ? $latestUserVer->content
                : (!empty(trim(strip_tags((string) ($activeWord->lesson_content ?? ''))))
                    ? $activeWord->lesson_content
                    : $this->generateDefaultLessonHtml($activeWord));

            $answersPayload['blank_sheet'] = [
                'student_text' => $recalledText,
                'reference_html' => $referenceLessonHtml,
                'auto_coverage' => $autoCoverage,
                'matched_keywords' => $matchedKeywords,
                'missed_keywords' => $missedKeywords,
            ];
        } elseif ($reviewMode === 'flashcard') {
            // Mode 4 (Bonus): Quick Flashcard self-rating
            $ratings = json_decode((string) $request->input('flashcard_results', '[]'), true) ?: [];
            $sum = 0;
            foreach ($ratings as $r) {
                $sum += (int) ($r['score'] ?? 0);
            }
            $totalScore = count($ratings) > 0 ? ($sum / count($ratings)) : 0;
            $answersPayload['flashcard'] = [
                'cards' => $ratings,
            ];
        } else {
            // Mode 1 (Modular) or Mode 2 (Outline Form)
            $selectedParts = $reviewMode === 'modular'
                ? (array) $request->input('parts', ['spelling', 'meanings'])
                : ['spelling', 'meanings', 'examples'];

            if (empty($selectedParts)) {
                $selectedParts = ['spelling', 'meanings'];
            }

            $props = $activeWord->properties;
            $propsWithExamples = $props->filter(fn ($p) => !empty($p->example_sentence) && !empty($p->example_translation));

            $activeParts = [];
            if (in_array('spelling', $selectedParts, true)) $activeParts[] = 'spelling';
            if (in_array('meanings', $selectedParts, true) && $props->isNotEmpty()) $activeParts[] = 'meanings';
            if (in_array('examples', $selectedParts, true) && $propsWithExamples->isNotEmpty()) $activeParts[] = 'examples';
            if (in_array('listening', $selectedParts, true)) $activeParts[] = 'listening';

            if (empty($activeParts)) {
                $activeParts = ['spelling'];
            }

            // Compute proportional weights summing to 100
            $weightMap = [
                'spelling' => 30,
                'meanings' => 40,
                'examples' => 30,
                'listening' => 30,
            ];
            $totalWeight = 0;
            foreach ($activeParts as $pKey) {
                $totalWeight += $weightMap[$pKey];
            }

            $answersPayload['selected_parts'] = $activeParts;

            // 1. Spelling
            if (in_array('spelling', $activeParts, true)) {
                $spellingAnswer = trim((string) $request->input('spelling', ''));
                $isSpellingCorrect = (strtolower($spellingAnswer) === strtolower(trim($activeWord->word)));
                $partMax = ($weightMap['spelling'] / $totalWeight) * 100;
                $totalScore += $isSpellingCorrect ? $partMax : 0;
                $answersPayload['spelling'] = [
                    'student' => $spellingAnswer,
                    'actual' => $activeWord->word,
                    'is_correct' => $isSpellingCorrect,
                ];
            }

            // 2. Meanings
            if (in_array('meanings', $activeParts, true)) {
                $meaningResults = [];
                $correctCount = 0;
                foreach ($props as $prop) {
                    $studentAns = trim((string) $request->input('meanings.' . $prop->id, ''));
                    $isCorrect = ($studentAns !== '' && $normalize($studentAns) === $normalize($prop->meaning));
                    if ($isCorrect) $correctCount++;
                    $meaningResults[] = [
                        'stage' => $prop->stage ? $prop->stage->name : 'Giai đoạn 1',
                        'pos' => $prop->part_of_speech,
                        'student' => $studentAns,
                        'actual' => $prop->meaning,
                        'is_correct' => $isCorrect,
                    ];
                }
                $partMax = ($weightMap['meanings'] / $totalWeight) * 100;
                $totalScore += $props->count() > 0 ? ($correctCount / $props->count()) * $partMax : $partMax;
                $answersPayload['meanings'] = $meaningResults;
            }

            // 3. Examples
            if (in_array('examples', $activeParts, true)) {
                $exampleResults = [];
                $correctEx = 0;
                foreach ($propsWithExamples as $prop) {
                    $studentAns = trim((string) $request->input('examples.' . $prop->id, ''));
                    $isCorrect = ($studentAns !== '' && $normalize($studentAns) === $normalize($prop->example_sentence));
                    if ($isCorrect) $correctEx++;
                    $exampleResults[] = [
                        'vietnamese' => $prop->example_translation,
                        'student' => $studentAns,
                        'actual' => $prop->example_sentence,
                        'is_correct' => $isCorrect,
                    ];
                }
                $partMax = ($weightMap['examples'] / $totalWeight) * 100;
                $totalScore += $propsWithExamples->count() > 0 ? ($correctEx / $propsWithExamples->count()) * $partMax : $partMax;
                $answersPayload['examples'] = $exampleResults;
            }

            // 4. Listening (Multi-Accent Audio Dictation)
            if (in_array('listening', $activeParts, true)) {
                $listenAns = trim((string) $request->input('listening_answer', ''));
                $listenAudioLabel = trim((string) $request->input('listening_audio_label', 'Phát âm chuẩn'));
                $isListenCorrect = (strtolower($listenAns) === strtolower(trim($activeWord->word)));
                $partMax = ($weightMap['listening'] / $totalWeight) * 100;
                $totalScore += $isListenCorrect ? $partMax : 0;
                $answersPayload['listening'] = [
                    'audio_label' => $listenAudioLabel,
                    'student' => $listenAns,
                    'actual' => $activeWord->word,
                    'is_correct' => $isListenCorrect,
                ];
            }

            // Optional extra outline notes in Outline Form mode
            if ($reviewMode === 'outline_form') {
                $outlineNotes = trim((string) $request->input('outline_extra_notes', ''));
                if ($outlineNotes !== '') {
                    $answersPayload['outline_extra_notes'] = $outlineNotes;
                }
            }
        }

        // Save review record
        $review = VocabReview::create([
            'user_id' => $user->id,
            'word_id' => $activeWord->id,
            'score' => round($totalScore),
            'duration_seconds' => $durationSeconds,
            'passed' => round($totalScore) >= 80,
            'answers' => $answersPayload,
        ]);

        // 6. Update student active study stats log
        $studyLog = VocabStudyLog::firstOrCreate([
            'user_id' => $user->id,
            'word_id' => $activeWord->id
        ]);
        $studyLog->sessions_count++;
        // Add duration in minutes (round up to at least 1 min)
        $reviewMinutes = max(1, round($durationSeconds / 60));
        $studyLog->review_time_minutes += $reviewMinutes;
        $studyLog->save();

        // 7. Check for new dynamic achievements unlocked
        \App\Services\AchievementService::checkAndUnlock($user);
        $newUnlocked = $user->achievements()->whereNotIn('achievements.id', $oldUnlockedIds)->get();
        if ($newUnlocked->isNotEmpty()) {
            session()->flash('newly_unlocked_achievements', $newUnlocked);
        }

        return redirect()->route('vocabulary.reviews.show', $review->id)
            ->with('success', 'Nộp bài thi ôn tập thành công! Dưới đây là kết quả của bạn.');
    }

    /**
     * Display detailed active recall comparative results.
     */
    public function showReview($id)
    {
        $review = VocabReview::with('word.properties.stage')->findOrFail($id);
        return view('vocabularies.review-detail', compact('review'));
    }

    /**
     * Vocabulary Administration Dashboard
     */
    public function adminIndex()
    {
        $stages = VocabStage::orderBy('order', 'asc')->get();
        $words = VocabWord::with('properties.stage')->get();
        $properties = VocabProperty::with(['word', 'stage'])->get();
        return view('vocabularies.admin.index', compact('stages', 'words', 'properties'));
    }

    // ==========================================
    // STAGES CRUD
    // ==========================================
    public function storeStage(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'order' => 'required|integer',
        ]);
        VocabStage::create($data);
        return redirect()->back()->with('success', 'Thêm mới giai đoạn thành công!');
    }

    public function updateStage(Request $request, $id)
    {
        $stage = VocabStage::findOrFail($id);
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'order' => 'required|integer',
        ]);
        $stage->update($data);
        return redirect()->back()->with('success', 'Cập nhật giai đoạn thành công!');
    }

    public function destroyStage($id)
    {
        $stage = VocabStage::findOrFail($id);
        $stage->delete();
        return redirect()->back()->with('success', 'Xóa giai đoạn thành công!');
    }

    // ==========================================
    // WORDS CRUD
    // ==========================================
    public function storeWord(Request $request)
    {
        $data = $request->validate([
            'word' => 'required|string|max:255|unique:vocab_words,word',
            'uk_phonetic' => 'nullable|string',
            'us_phonetic' => 'nullable|string',
        ]);
        VocabWord::create($data);
        return redirect()->back()->with('success', 'Thêm từ gốc mới thành công!');
    }

    public function updateWord(Request $request, $id)
    {
        $word = VocabWord::findOrFail($id);
        $data = $request->validate([
            'word' => 'required|string|max:255|unique:vocab_words,word,' . $word->id,
            'uk_phonetic' => 'nullable|string',
            'us_phonetic' => 'nullable|string',
        ]);
        $word->update($data);
        return redirect()->back()->with('success', 'Cập nhật từ gốc thành công!');
    }

    public function destroyWord($id)
    {
        $word = VocabWord::findOrFail($id);
        $word->delete();
        return redirect()->back()->with('success', 'Xóa từ gốc thành công!');
    }

    // ==========================================
    // PROPERTIES CRUD
    // ==========================================
    public function storeProperty(Request $request)
    {
        $data = $request->validate([
            'word_id' => 'required|exists:vocab_words,id',
            'stage_id' => 'required|exists:vocab_stages,id',
            'part_of_speech' => 'required|string|max:255',
            'meaning' => 'required|string',
            'example_sentence' => 'nullable|string',
            'example_translation' => 'nullable|string',
            'topic' => 'nullable|string',
            'reference' => 'nullable|string',
        ]);
        VocabProperty::create($data);
        return redirect()->back()->with('success', 'Thêm nét nghĩa/thuộc tính mới thành công!');
    }

    public function updateProperty(Request $request, $id)
    {
        $property = VocabProperty::findOrFail($id);
        $data = $request->validate([
            'word_id' => 'required|exists:vocab_words,id',
            'stage_id' => 'required|exists:vocab_stages,id',
            'part_of_speech' => 'required|string|max:255',
            'meaning' => 'required|string',
            'example_sentence' => 'nullable|string',
            'example_translation' => 'nullable|string',
            'topic' => 'nullable|string',
            'reference' => 'nullable|string',
        ]);
        $property->update($data);
        return redirect()->back()->with('success', 'Cập nhật nét nghĩa/thuộc tính thành công!');
    }

    public function destroyProperty($id)
    {
        $property = VocabProperty::findOrFail($id);
        $property->delete();
        return redirect()->back()->with('success', 'Xóa nét nghĩa/thuộc tính thành công!');
    }
}
