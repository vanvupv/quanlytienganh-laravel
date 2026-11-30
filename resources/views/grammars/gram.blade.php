@extends('grammars.grammar')

@section('title', ($viewMode ?? 'my') === 'roadmap' ? 'Lộ trình / Giai đoạn Ngữ pháp' : 'Ngữ pháp của tôi')

@section('content_grammar')
  <style>
    .grammar-page-wrap {
      font-family: 'Outfit', 'Inter', sans-serif;
      text-align: left;
    }
    .grammar-page-wrap h1,
    .grammar-page-wrap h2,
    .grammar-page-wrap h3,
    .grammar-page-wrap h4,
    .grammar-page-wrap h5 {
      text-align: left !important;
    }
    .grammar-page-wrap strong {
      color: inherit;
    }
    .stat-card-gear-btn {
      width: 30px;
      height: 30px;
      padding: 0 !important;
      border-radius: 8px;
      border: 1px solid #e2e8f0;
      background: #f8fafc;
      color: #475569;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      transition: all 0.2s ease;
      cursor: pointer;
    }
    .stat-card-gear-btn svg {
      width: 15px;
      height: 15px;
      min-width: 15px;
      min-height: 15px;
      flex-shrink: 0;
      display: block;
    }
    .stat-card-gear-btn:hover {
      background: #eff6ff;
      border-color: #bfdbfe;
      color: #2563eb;
      transform: rotate(45deg);
    }
    .breakdown-click-item {
      border: 1px solid #e2e8f0;
      border-radius: 12px;
      padding: 12px 14px;
      background: #ffffff;
      transition: all 0.18s ease;
      cursor: pointer;
    }
    .breakdown-click-item:hover {
      border-color: #93c5fd;
      background: #f8fafc;
      transform: translateY(-1px);
      box-shadow: 0 3px 10px rgba(15, 23, 42, 0.05);
    }
    .grammar-category-card {
      border: 1px solid #e2e8f0;
      border-radius: 16px;
      background: #ffffff;
      box-shadow: 0 2px 8px rgba(15, 23, 42, 0.03);
      overflow: hidden;
      scroll-margin-top: 92px;
    }
    .grammar-category-header {
      padding: 18px 22px;
      background: #ffffff;
      cursor: pointer;
      user-select: none;
      transition: background 0.15s ease;
    }
    .grammar-category-header:hover {
      background: #f8fafc;
    }
    .grammar-collapse-chevron {
      width: 28px;
      height: 28px;
      border-radius: 8px;
      border: 1px solid #e2e8f0;
      background: #f8fafc;
      color: #475569;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      transition: transform 0.2s ease, background 0.15s ease;
      flex-shrink: 0;
    }
    .grammar-category-card.is-collapsed .grammar-collapse-chevron {
      transform: rotate(-90deg);
    }
    .grammar-topic-box {
      border: 1px solid #e2e8f0;
      border-radius: 14px;
      background: #f8fafc;
      padding: 16px;
      height: 100%;
    }
    .grammar-lesson-row {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 10px;
      padding: 10px 12px;
      border-radius: 10px;
      background: #ffffff;
      border: 1px solid #e2e8f0;
      transition: all 0.16s ease;
    }
    .grammar-lesson-row:hover {
      border-color: #93c5fd;
      background: #eff6ff;
      transform: translateX(2px);
    }
    .grammar-lesson-num {
      width: 26px;
      height: 26px;
      border-radius: 8px;
      font-size: 11.5px;
      font-weight: 700;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      flex-shrink: 0;
    }
    .grammar-srs-card {
      border-radius: 16px;
      background: linear-gradient(135deg, #fffbeb 0%, #fff7ed 100%);
      border: 1px solid #fed7aa;
      border-left: 5px solid #f97316;
      scroll-margin-top: 92px;
    }
    .btn-orange {
      background-color: #f97316 !important;
      border-color: #f97316 !important;
      color: #ffffff !important;
    }
    .btn-orange:hover {
      background-color: #ea580c !important;
      border-color: #ea580c !important;
      color: #ffffff !important;
    }
    .btn-purple-assess {
      background-color: #7c3aed !important;
      border-color: #7c3aed !important;
      color: #ffffff !important;
    }
    .btn-purple-assess:hover {
      background-color: #6d28d9 !important;
      border-color: #6d28d9 !important;
      color: #ffffff !important;
    }
    .btn-outline-purple-assess {
      background-color: #f5f3ff !important;
      border: 1px solid #c4b5fd !important;
      color: #6d28d9 !important;
    }
    .btn-outline-purple-assess:hover {
      background-color: #7c3aed !important;
      border-color: #7c3aed !important;
      color: #ffffff !important;
    }
    .grammar-btn-ghost {
      background: #ffffff !important;
      border: 1px solid #cbd5e1 !important;
      color: #334155 !important;
      border-radius: 10px;
      font-size: 13px;
      font-weight: 600;
      padding: 7px 14px;
      transition: all 0.15s ease;
    }
    .grammar-btn-ghost:hover {
      background: #f8fafc !important;
      border-color: #93c5fd !important;
      color: #2563eb !important;
    }
    .grammar-filter-bar {
      border: 1px solid #e2e8f0;
      border-radius: 16px;
      background: #ffffff;
      box-shadow: 0 2px 6px rgba(15, 23, 42, 0.03);
    }
    .grammar-study-tab {
      border: 1px solid #e2e8f0;
      background: #f8fafc;
      color: #475569;
      border-radius: 10px;
      padding: 7px 14px;
      font-size: 13px;
      font-weight: 600;
      cursor: pointer;
      transition: all 0.16s ease;
      display: inline-flex;
      align-items: center;
      gap: 6px;
    }
    .grammar-study-tab:hover {
      border-color: #93c5fd;
      color: #2563eb;
      background: #eff6ff;
    }
    .grammar-study-tab.active {
      background: #2563eb;
      border-color: #2563eb;
      color: #ffffff;
    }
    .grammar-study-tab.active .tab-count-pill {
      background: rgba(255, 255, 255, 0.22);
      color: #ffffff;
    }
    .tab-count-pill {
      background: #e2e8f0;
      color: #334155;
      border-radius: 999px;
      padding: 1px 7px;
      font-size: 11px;
      font-weight: 700;
    }
    .grammar-group-section {
      border: 1px solid #e2e8f0;
      border-radius: 16px;
      background: #ffffff;
      box-shadow: 0 2px 8px rgba(15, 23, 42, 0.03);
      overflow: hidden;
    }
    .grammar-group-head {
      padding: 14px 20px;
      background: #f8fafc;
      border-bottom: 1px solid #e2e8f0;
      display: flex;
      justify-content: space-between;
      align-items: center;
      flex-wrap: wrap;
      gap: 10px;
    }
    .grammar-list-table {
      width: 100%;
      margin-bottom: 0;
      border-collapse: collapse;
    }
    .grammar-list-table thead th {
      background: #ffffff;
      color: #64748b;
      font-size: 11.5px;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.4px;
      padding: 11px 16px;
      border-bottom: 1px solid #e2e8f0;
      white-space: nowrap;
    }
    .grammar-list-table tbody td {
      padding: 12px 16px;
      border-bottom: 1px solid #f1f5f9;
      vertical-align: middle;
      font-size: 13.5px;
    }
    .grammar-list-table tbody tr:last-child td {
      border-bottom: none;
    }
    .grammar-list-table tbody tr:hover {
      background: #f8fafc;
    }
    @keyframes pulse-glow-red {
      0%, 100% {
        box-shadow: 0 0 2px rgba(239, 68, 68, 0.45);
        transform: scale(1);
      }
      50% {
        box-shadow: 0 0 8px rgba(239, 68, 68, 0.9);
        transform: scale(1.18);
      }
    }
    .animate-pulse-glow-red {
      animation: pulse-glow-red 1.5s infinite ease-in-out;
    }
  </style>

  @php
    $mode = $viewMode ?? 'my';
    $stats = $grammarStats ?? [];
    $totalLessons = (int) ($stats['totalLessons'] ?? 0);
    $totalCategories = (int) ($stats['totalCategories'] ?? 0);
    $totalTopics = (int) ($stats['totalTopics'] ?? 0);
    $studiedCount = (int) ($stats['studiedCount'] ?? 0);
    $unstudiedCount = (int) ($stats['unstudiedCount'] ?? 0);
    $completedCount = (int) ($stats['completedCount'] ?? 0);
    $inProgressCount = (int) ($stats['inProgressCount'] ?? 0);
    $notStartedCount = (int) ($stats['notStartedCount'] ?? 0);
    $completionRate = (int) ($stats['completionRate'] ?? 0);
    $masteredCount = (int) ($stats['masteredCount'] ?? 0);
    $overdueCount = (int) ($stats['overdueCount'] ?? 0);
    $fadingCount = (int) ($stats['fadingCount'] ?? 0);
    $dueCount = (int) ($stats['dueCount'] ?? 0);
    $totalTimeAll = max(0, (int) ($stats['totalStudyMinutes'] ?? 0));
    $totalStudyOnly = max(0, (int) ($stats['totalStudyOnlyMinutes'] ?? 0));
    $totalReviewOnly = max(0, (int) ($stats['totalReviewOnlyMinutes'] ?? 0));
    $studySharePct = $totalTimeAll > 0 ? round(($totalStudyOnly / $totalTimeAll) * 100) : 0;
    $reviewSharePct = $totalTimeAll > 0 ? max(0, 100 - $studySharePct) : 0;
    $categoryBreakdown = $stats['categoryBreakdown'] ?? [];
    $monthlyTimeList = $stats['monthlyTimeBreakdown'] ?? [];
    $availableTimeYears = $stats['availableTimeYears'] ?? [];
    $maxMonthlyTotal = collect($monthlyTimeList)->max('total_minutes') ?: 1;

    // Prepare JSON payload for instant client-side grouping in "Ngữ pháp của tôi"
    $lessonsPayload = ($allLessons ?? collect())->values()->map(function ($lesson, $idx) {
        $cc = $lesson->completion_criteria ?? [];
        $c1 = !empty($cc['cond1_content']) ? '✓' : '○';
        $c2 = !empty($cc['cond2_review']) ? '✓' : '○';
        $c3 = !empty($cc['cond3_exercise']) ? '✓' : '○';

        $reviewsHistory = $lesson->reviews->sortByDesc('created_at')->values()->map(function ($rev) {
            $mode = $rev->review_mode ?? ($rev->answers['mode'] ?? 'structured_recall');
            if ($mode === 'copy_diff') {
                $modeLabel = '✍️ Chép & Đối chiếu';
            } elseif ($mode === 'custom') {
                $mName = $rev->answers['method_name'] ?? ($rev->customMethod->name ?? 'Tùy chỉnh');
                $modeLabel = '🛠️ ' . $mName;
            } else {
                $modeLabel = '📋 Tái hiện theo khung';
            }
            $mins = floor(((int) $rev->duration_seconds) / 60);
            $secs = ((int) $rev->duration_seconds) % 60;
            return [
                'id' => $rev->id,
                'score' => (int) $rev->score,
                'passed' => (bool) $rev->passed,
                'mode' => $mode,
                'mode_label' => $modeLabel,
                'duration' => ($mins > 0 ? $mins . 'p ' : '') . $secs . 's',
                'created_at' => $rev->created_at ? $rev->created_at->format('H:i · d/m/Y') : '',
                'detail_url' => route('grammar.reviews.show', $rev->id),
            ];
        })->all();

        return [
            'index' => $idx + 1,
            'id' => $lesson->id,
            'title' => $lesson->title,
            'category_id' => (string) ($lesson->category_id ?? ''),
            'category_name' => $lesson->category_name ?? '',
            'topic_id' => (string) ($lesson->topic_id ?? ''),
            'topic_title' => $lesson->topic_title ?? '',
            'level_key' => $lesson->level_key ?? 'basic',
            'level_label' => $lesson->level_label ?? 'Cơ bản',
            'is_studied' => (bool) ($lesson->is_studied ?? false),
            'is_completed' => (bool) ($lesson->is_completed ?? false),
            'met_criteria' => (int) ($lesson->met_criteria_count ?? 0),
            'criteria_tip' => "Điều kiện qua bài (cần 2/3): {$c1} Học hết Content | {$c2} Ôn/chép ≥80% | {$c3} Làm bài tập",
            'status_key' => $lesson->status_key ?? 'not_started',
            'status_label' => $lesson->status_label ?? 'Chưa học',
            'reviews_count' => (int) ($lesson->reviews_count ?? 0),
            'latest_score' => $lesson->latest_score,
            'latest_review_url' => !empty($reviewsHistory) ? $reviewsHistory[0]['detail_url'] : null,
            'reviews_history' => $reviewsHistory,
            'total_minutes' => (int) ($lesson->total_minutes ?? 0),
            'periodic_status' => $lesson->periodic_status,
            'periodic_label' => $lesson->periodic_label,
            'periodic_tooltip' => $lesson->periodic_tooltip,
            'show_url' => route('grammar.lesson.show', $lesson->id),
            'review_url' => route('grammar.lessons.review', $lesson->id),
        ];
    })->all();
  @endphp

  <div class="p-0 grammar-page-wrap">
    <!-- Section 1: Header Banner -->
    <div class="mb-4 p-4 rounded-4 bg-white d-flex justify-content-between align-items-center flex-wrap gap-3"
         style="border: 1px solid #e2e8f0; box-shadow: 0 4px 6px -1px rgba(15, 23, 42, 0.04);">
      <div>
        <div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
          <span class="badge rounded-pill px-3 py-1 fw-semibold" style="background: #eff6ff; color: #2563eb; font-size: 12px;">
            {{ $mode === 'roadmap' ? 'LỘ TRÌNH NGỮ PHÁP THEO GIAI ĐOẠN' : 'DANH SÁCH NGỮ PHÁP CÁ NHÂN' }}
          </span>
          <span class="badge rounded-pill px-2.5 py-1 fw-semibold" style="background: #f1f5f9; color: #475569; font-size: 11.5px;">
            {{ $studiedCount }} đã học · {{ $unstudiedCount }} chưa học
          </span>
        </div>
        @if($mode === 'roadmap')
          <h1 class="fw-bold text-dark mb-1" style="font-size: 28px; letter-spacing: -0.5px;">🗺️ Lộ Trình / Giai Đoạn Ngữ Pháp</h1>
          <p class="text-muted mb-0" style="font-size: 14.5px;">
            Theo dõi toàn bộ hệ thống chủ đề và bài học ngữ pháp sắp xếp theo từng giai đoạn từ nền tảng đến nâng cao.
          </p>
        @else
          <h1 class="fw-bold text-dark mb-1" style="font-size: 28px; letter-spacing: -0.5px;">📖 Ngữ Pháp Của Tôi</h1>
          <p class="text-muted mb-0" style="font-size: 14.5px;">
            Quản lý danh sách bài học ngữ pháp đã học và chưa học, dễ dàng nhóm theo trạng thái, cấp độ hoặc chủ đề.
          </p>
        @endif
      </div>
      <div class="d-flex align-items-center gap-2 flex-wrap">
        @if($dueLessons && $dueLessons->isNotEmpty())
          <a href="#grammar-srs-box"
             class="btn btn-orange fw-semibold px-3 py-2 d-inline-flex align-items-center gap-2 shadow-sm text-decoration-none"
             style="border-radius: 10px; font-size: 13.5px;">
            🔄 Cần ôn ngay ({{ $dueLessons->count() }})
          </a>
        @endif
        @if($mode === 'roadmap')
          <a href="{{ route('grammar.index', ['view' => 'my']) }}"
             class="grammar-btn-ghost d-inline-flex align-items-center gap-2 text-decoration-none">
            📖 Ngữ pháp của tôi
          </a>
        @else
          <a href="{{ route('grammar.index', ['view' => 'roadmap']) }}"
             class="grammar-btn-ghost d-inline-flex align-items-center gap-2 text-decoration-none">
            🗺️ Lộ trình / Giai đoạn
          </a>
        @endif
      </div>
    </div>

    <!-- Alert Success -->
    @if(session('success'))
      <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-4" role="alert" style="border-radius: 12px; background-color: #ecfdf5; color: #065f46;">
        <strong>🎉 Thành công!</strong> {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>
    @endif

    <!-- Section 2: 4 Summary Cards (with ⚙️ Detail Modals) -->
    <div class="row g-3 mb-4">
      <!-- Card 1: Tổng số bài học -->
      <div class="col-6 col-lg-3">
        <div class="p-3 p-md-4 rounded-4 bg-white h-100 d-flex align-items-center gap-3 position-relative"
             style="border: 1px solid #e2e8f0; box-shadow: 0 2px 6px rgba(15, 23, 42, 0.03);">
          <button type="button"
                  class="stat-card-gear-btn position-absolute top-0 end-0 m-2"
                  data-bs-toggle="modal"
                  data-bs-target="#grammarCategoryBreakdownModal"
                  title="Xem phân bổ bài học theo từng giai đoạn"
                  aria-label="Xem phân bổ bài học theo từng giai đoạn">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <circle cx="12" cy="12" r="3"></circle>
              <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"></path>
            </svg>
          </button>
          <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
               style="width: 48px; height: 48px; background: rgba(37, 99, 235, 0.1); color: #2563eb; font-size: 20px;">
            📚
          </div>
          <div style="min-width: 0; padding-right: 22px;">
            <span class="text-muted small fw-semibold d-block">Tổng bài ngữ pháp</span>
            <h4 class="fw-bold mb-0 text-dark" style="font-size: 22px;">{{ number_format($totalLessons) }} bài</h4>
          </div>
        </div>
      </div>

      <!-- Card 2: Đã học / Hoàn thành -->
      <div class="col-6 col-lg-3">
        <div class="p-3 p-md-4 rounded-4 bg-white h-100 d-flex align-items-center gap-3 position-relative"
             style="border: 1px solid #e2e8f0; box-shadow: 0 2px 6px rgba(15, 23, 42, 0.03);">
          <button type="button"
                  class="stat-card-gear-btn position-absolute top-0 end-0 m-2"
                  data-bs-toggle="modal"
                  data-bs-target="#grammarCompletedBreakdownModal"
                  title="Xem chi tiết bài đã học & hoàn thành"
                  aria-label="Xem chi tiết bài đã học và hoàn thành">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <circle cx="12" cy="12" r="3"></circle>
              <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"></path>
            </svg>
          </button>
          <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
               style="width: 48px; height: 48px; background: rgba(16, 185, 129, 0.12); color: #059669; font-size: 20px;">
            ✅
          </div>
          <div style="min-width: 0; padding-right: 22px;">
            <span class="text-muted small fw-semibold d-block">Đã học / Hoàn thành</span>
            <h4 class="fw-bold mb-0 text-success" style="font-size: 22px;">
              {{ number_format($studiedCount) }} bài
              <span class="small fw-semibold text-muted" style="font-size: 12px;">({{ $completedCount }} xong)</span>
            </h4>
          </div>
        </div>
      </div>

      <!-- Card 3: Cần ôn lại (SRS) -->
      <div class="col-6 col-lg-3">
        <div class="p-3 p-md-4 rounded-4 bg-white h-100 d-flex align-items-center gap-3 position-relative"
             style="border: 1px solid #e2e8f0; box-shadow: 0 2px 6px rgba(15, 23, 42, 0.03);">
          <button type="button"
                  class="stat-card-gear-btn position-absolute top-0 end-0 m-2"
                  data-bs-toggle="modal"
                  data-bs-target="#grammarReviewBreakdownModal"
                  title="Xem phân loại bài cần ôn tập"
                  aria-label="Xem phân loại bài cần ôn tập">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <circle cx="12" cy="12" r="3"></circle>
              <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"></path>
            </svg>
          </button>
          <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
               style="width: 48px; height: 48px; background: rgba(245, 158, 11, 0.12); color: #d97706; font-size: 20px;">
            🔄
          </div>
          <div style="min-width: 0; padding-right: 22px;">
            <span class="text-muted small fw-semibold d-block">Cần ôn lại (SRS)</span>
            <h4 class="fw-bold mb-0 text-warning" style="font-size: 22px;">{{ number_format($dueCount) }} bài</h4>
          </div>
        </div>
      </div>

      <!-- Card 4: Thời gian học & ôn -->
      <div class="col-6 col-lg-3">
        <div class="p-3 p-md-4 rounded-4 bg-white h-100 d-flex align-items-center gap-3 position-relative"
             style="border: 1px solid #e2e8f0; box-shadow: 0 2px 6px rgba(15, 23, 42, 0.03);">
          <button type="button"
                  class="stat-card-gear-btn position-absolute top-0 end-0 m-2"
                  data-bs-toggle="modal"
                  data-bs-target="#grammarTimeBreakdownModal"
                  title="Xem chi tiết thời gian học & ôn theo từng tháng"
                  aria-label="Xem chi tiết thời gian học và ôn theo từng tháng">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <circle cx="12" cy="12" r="3"></circle>
              <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"></path>
            </svg>
          </button>
          <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
               style="width: 48px; height: 48px; background: rgba(139, 92, 246, 0.12); color: #7c3aed; font-size: 20px;">
            ⏱️
          </div>
          <div style="min-width: 0; padding-right: 22px;">
            <span class="text-muted small fw-semibold d-block">Thời gian học &amp; ôn</span>
            <h4 class="fw-bold mb-0 text-dark" style="font-size: 22px;">{{ number_format($totalTimeAll) }} phút</h4>
          </div>
        </div>
      </div>
    </div>

    <!-- Section 3: Hộp Ôn Tập Giãn Cách (SRS) -->
    @if($dueLessons && $dueLessons->isNotEmpty())
      <div id="grammar-srs-box" class="p-4 mb-4 grammar-srs-card shadow-sm">
        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
          <div>
            <h3 class="fw-bold mb-1 d-flex align-items-center gap-2" style="font-size: 18px; color: #ea580c;">
              🧠 Hộp Ôn Tập Giãn Cách (Spaced Repetition)
            </h3>
            <p class="text-muted small mb-0">
              Các bài học dưới đây đã đến hạn ôn tập hoặc đang phai nhạt dần trong trí nhớ của bạn.
            </p>
          </div>
          <span class="badge px-3 py-2 rounded-pill fw-bold" style="background-color: #ffedd5; color: #ea580c; font-size: 12.5px;">
            {{ $dueLessons->count() }} bài cần ôn
          </span>
        </div>

        <div class="row g-3">
          @foreach($dueLessons as $due)
            <div class="col-md-6 col-xl-4">
              <div class="p-3 bg-white border rounded-4 d-flex flex-column justify-content-between h-100 shadow-sm"
                   style="border-color: #fed7aa !important;">
                <div>
                  <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="badge px-2.5 py-1 rounded-pill"
                          style="font-size: 10.5px; font-weight: 700; background-color: {{ $due->srs_status === 'Cần ôn tập' ? '#fef2f2' : '#fffbeb' }}; color: {{ $due->srs_status === 'Cần ôn tập' ? '#dc2626' : '#d97706' }}; border: 1px solid {{ $due->srs_status === 'Cần ôn tập' ? '#fca5a5' : '#fde047' }};">
                      {{ $due->srs_status }}
                    </span>
                    <span class="text-muted font-monospace" style="font-size: 11px;">
                      Trí nhớ: <strong>{{ $due->memory_strength }}%</strong>
                    </span>
                  </div>
                  <h5 class="fw-bold text-dark mb-1" style="font-size: 14.5px;">{{ $due->title }}</h5>
                  <div class="text-muted mb-2" style="font-size: 12px;">
                    {{ $due->topic->title ?? '' }}
                  </div>
                  <div class="progress mb-3" style="height: 6px; border-radius: 999px; background-color: #f1f5f9;">
                    <div class="progress-bar {{ $due->srs_status === 'Cần ôn tập' ? 'bg-danger' : 'bg-warning' }}"
                         role="progressbar"
                         style="width: {{ $due->memory_strength }}%;"></div>
                  </div>
                </div>
                <div class="d-flex gap-2">
                  <a href="{{ route('grammar.lessons.review', $due->id) }}"
                     class="btn btn-sm btn-orange flex-grow-1 fw-bold py-2 text-decoration-none"
                     style="border-radius: 8px; font-size: 12.5px;">
                    🔄 Ôn Tập Ngay
                  </a>
                  <a href="{{ route('grammar.lesson.show', $due->id) }}"
                     class="grammar-btn-ghost py-1.5 px-2.5 text-decoration-none"
                     title="Xem lại lý thuyết">
                    📖
                  </a>
                </div>
              </div>
            </div>
          @endforeach
        </div>
      </div>
    @endif

    <!-- Section 3b: Thông báo Lịch Đánh Giá Định Kỳ (Khi đến hạn / sắp đến hạn) -->
    @if(isset($periodicDueLessons) && $periodicDueLessons->isNotEmpty())
      <div class="p-3 p-md-4 mb-4 rounded-4 shadow-sm d-flex justify-content-between align-items-center flex-wrap gap-3"
           style="background: linear-gradient(135deg, #f5f3ff 0%, #ede9fe 100%); border: 1px solid #c4b5fd; border-left: 5px solid #7c3aed;">
        <div class="d-flex align-items-start gap-3">
          <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
               style="width: 42px; height: 42px; background: #7c3aed; color: #ffffff; font-size: 18px;">
            🔔
          </div>
          <div>
            <div class="fw-bold mb-1" style="font-size: 15.5px; color: #5b21b6;">
              Nhắc lịch Đánh giá định kỳ ({{ $periodicDueLessons->count() }} bài đến hạn / sắp đến hạn)
            </div>
            <div class="small text-secondary">
              Các bài cần kiểm tra tổng hợp:
              @foreach($periodicDueLessons->take(4) as $pDue)
                <span class="badge rounded-pill px-2 py-0.5 fw-semibold me-1"
                      style="background: {{ $pDue->periodic_status === 'due' ? '#fef2f2' : '#fffbeb' }}; color: {{ $pDue->periodic_status === 'due' ? '#dc2626' : '#b45309' }}; border: 1px solid {{ $pDue->periodic_status === 'due' ? '#fca5a5' : '#fde68a' }}; font-size: 11px;">
                  {{ $pDue->title }} ({{ $pDue->periodic_label }})
                </span>
              @endforeach
              @if($periodicDueLessons->count() > 4)
                <span class="text-muted">+{{ $periodicDueLessons->count() - 4 }} bài khác</span>
              @endif
            </div>
          </div>
        </div>
        <a href="{{ route('grammar.periodic.index') }}"
           class="btn btn-sm btn-purple-assess fw-bold px-3.5 py-2 text-decoration-none shadow-sm"
           style="border-radius: 10px; font-size: 13px;">
          🎯 Vào Đánh Giá Định Kỳ
        </a>
      </div>
    @endif

    @if($mode === 'my')
      <!-- =============================================================== -->
      <!-- CHẾ ĐỘ 1: NGỮ PHÁP CỦA TÔI (Đã học / Chưa học + Nhóm linh hoạt) -->
      <!-- =============================================================== -->
      <div class="grammar-filter-bar p-3 p-md-4 mb-4">
        <!-- Row 1: Quick Studied/Unstudied Tabs + Group-by Switcher -->
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3 pb-3 border-bottom" style="border-color: #f1f5f9 !important;">
          <div class="d-flex align-items-center gap-2 flex-wrap" id="myGrammarStudyTabs">
            <button type="button" class="grammar-study-tab active" data-study-tab="all">
              <span>Tất cả</span>
              <span class="tab-count-pill">{{ $totalLessons }}</span>
            </button>
            <button type="button" class="grammar-study-tab" data-study-tab="studied">
              <span>✅ Đã học</span>
              <span class="tab-count-pill">{{ $studiedCount }}</span>
            </button>
            <button type="button" class="grammar-study-tab" data-study-tab="unstudied">
              <span>📝 Chưa học</span>
              <span class="tab-count-pill">{{ $unstudiedCount }}</span>
            </button>
          </div>

          <div class="d-flex align-items-center gap-2 flex-wrap">
            <label for="myGrammarGroupBy" class="small fw-semibold text-muted mb-0">Nhóm theo:</label>
            <select id="myGrammarGroupBy" class="form-select form-select-sm fw-semibold" style="width: auto; min-width: 220px; border-radius: 10px; border-color: #cbd5e1; font-size: 13px;">
              <option value="study_state">Trạng thái (Đã học / Chưa học)</option>
              <option value="level">Cấp độ (Cơ bản / Trung bình / Nâng cao)</option>
              <option value="topic">Chủ đề / Nhóm lộ trình</option>
            </select>
          </div>
        </div>

        <!-- Row 2: Search + Level + Status + Reset -->
        <div class="row g-2 align-items-center">
          <div class="col-12 col-md-5">
            <div class="input-group">
              <span class="input-group-text bg-white border-end-0 text-muted" style="border-radius: 10px 0 0 10px; border-color: #cbd5e1;">
                🔍
              </span>
              <input type="text"
                     id="myGrammarSearch"
                     class="form-control border-start-0"
                     placeholder="Tìm nhanh tên bài học, chủ đề ngữ pháp..."
                     style="border-radius: 0 10px 10px 0; border-color: #cbd5e1; font-size: 13.5px;">
            </div>
          </div>

          <div class="col-6 col-md-3">
            <select id="myGrammarLevelFilter" class="form-select" style="border-radius: 10px; border-color: #cbd5e1; font-size: 13.5px;">
              <option value="">Tất cả cấp độ</option>
              <option value="basic">Cơ bản (Giai đoạn 1)</option>
              <option value="intermediate">Trung bình (Giai đoạn 2)</option>
              <option value="advanced">Nâng cao (Giai đoạn 3)</option>
            </select>
          </div>

          <div class="col-6 col-md-3">
            <select id="myGrammarStatusFilter" class="form-select" style="border-radius: 10px; border-color: #cbd5e1; font-size: 13.5px;">
              <option value="">Mọi trạng thái chi tiết</option>
              <option value="due">Cần ôn (SRS)</option>
              <option value="overdue">Quá hạn ôn tập</option>
              <option value="fading">Đang phai nhạt</option>
              <option value="completed">Đã hoàn thành</option>
              <option value="mastered">Đã thuộc</option>
              <option value="in_progress">Đang học</option>
              <option value="not_started">Chưa học</option>
            </select>
          </div>

          <div class="col-12 col-md-1 d-flex justify-content-md-end">
            <button type="button"
                    id="btnResetMyGrammar"
                    class="grammar-btn-ghost w-100"
                    title="Đặt lại bộ lọc">
              ↺
            </button>
          </div>
        </div>

        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3 pt-2 border-top" style="border-color: #f1f5f9 !important;">
          <div class="small text-muted">
            Hiển thị <strong class="text-dark" id="myGrammarVisibleCount">{{ $totalLessons }}</strong> / {{ $totalLessons }} bài học
          </div>
          <div class="d-flex align-items-center gap-3 flex-wrap small text-muted" style="font-size: 12px;">
            <span class="d-inline-flex align-items-center gap-1"><span class="rounded-circle d-inline-block bg-success" style="width: 8px; height: 8px;"></span> Đã thuộc</span>
            <span class="d-inline-flex align-items-center gap-1"><span class="rounded-circle d-inline-block bg-primary" style="width: 8px; height: 8px;"></span> Đang học</span>
            <span class="d-inline-flex align-items-center gap-1"><span class="rounded-circle d-inline-block bg-warning" style="width: 8px; height: 8px;"></span> Đang phai nhạt</span>
            <span class="d-inline-flex align-items-center gap-1"><span class="rounded-circle d-inline-block bg-danger" style="width: 8px; height: 8px;"></span> Cần ôn tập</span>
          </div>
        </div>
      </div>

      <!-- Dynamic Grouped Lesson List Container -->
      <div id="myGrammarGroupsContainer" class="d-flex flex-column gap-4"></div>

      <!-- Empty Filter State -->
      <div id="myGrammarEmptyState" class="p-5 bg-white rounded-4 text-center d-none" style="border: 1px dashed #cbd5e1;">
        <div style="font-size: 32px;" class="mb-2">🔎</div>
        <h5 class="fw-bold text-dark mb-1 text-center" style="text-align: center !important;">Không tìm thấy bài ngữ pháp phù hợp</h5>
        <p class="text-muted small mb-3">Hãy thử thay đổi từ khóa tìm kiếm hoặc đặt lại bộ lọc.</p>
        <button type="button" class="btn btn-sm btn-primary px-3 fw-semibold" id="btnMyGrammarEmptyReset" style="border-radius: 8px;">
          ↺ Đặt lại bộ lọc
        </button>
      </div>
    @else
      <!-- =============================================================== -->
      <!-- CHẾ ĐỘ 2: LỘ TRÌNH / GIAI ĐOẠN (Theo từng giai đoạn học tập)    -->
      <!-- =============================================================== -->
      <div class="grammar-filter-bar p-3 p-md-4 mb-4">
        <div class="row g-2 align-items-center">
          <div class="col-12 col-md-5">
            <div class="input-group">
              <span class="input-group-text bg-white border-end-0 text-muted" style="border-radius: 10px 0 0 10px; border-color: #cbd5e1;">
                🔍
              </span>
              <input type="text"
                     id="grammarSearchInput"
                     class="form-control border-start-0"
                     placeholder="Tìm nhanh bài học hoặc chủ đề ngữ pháp..."
                     style="border-radius: 0 10px 10px 0; border-color: #cbd5e1; font-size: 13.5px;">
            </div>
          </div>

          <div class="col-6 col-md-3">
            <select id="grammarCategoryFilter" class="form-select" style="border-radius: 10px; border-color: #cbd5e1; font-size: 13.5px;">
              <option value="">Tất cả giai đoạn</option>
              @foreach($categories as $catOpt)
                <option value="{{ $catOpt->id }}">Giai đoạn {{ $loop->iteration }}: {{ $catOpt->name }}</option>
              @endforeach
            </select>
          </div>

          <div class="col-6 col-md-2">
            <select id="grammarStatusFilter" class="form-select" style="border-radius: 10px; border-color: #cbd5e1; font-size: 13.5px;">
              <option value="">Mọi trạng thái</option>
              <option value="due">Cần ôn (SRS)</option>
              <option value="overdue">Quá hạn ôn tập</option>
              <option value="fading">Đang phai nhạt</option>
              <option value="completed">Đã hoàn thành</option>
              <option value="mastered">Đã thuộc</option>
              <option value="in_progress">Đang học</option>
              <option value="not_started">Chưa học</option>
            </select>
          </div>

          <div class="col-12 col-md-2 d-flex gap-1 justify-content-md-end">
            <button type="button"
                    id="btnToggleAllCategories"
                    class="grammar-btn-ghost flex-grow-1 flex-md-grow-0"
                    style="white-space: nowrap;"
                    data-state="expanded">
              Thu gọn
            </button>
            <button type="button"
                    id="btnResetGrammarFilters"
                    class="grammar-btn-ghost"
                    title="Đặt lại bộ lọc">
              ↺
            </button>
          </div>
        </div>

        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3 pt-2 border-top" style="border-color: #f1f5f9 !important;">
          <div class="small text-muted">
            Hiển thị <strong class="text-dark" id="grammarVisibleCount">{{ $totalLessons }}</strong> / {{ $totalLessons }} bài học
          </div>
          <div class="d-flex align-items-center gap-3 flex-wrap small text-muted" style="font-size: 12px;">
            <span class="d-inline-flex align-items-center gap-1"><span class="rounded-circle d-inline-block bg-success" style="width: 8px; height: 8px;"></span> Đã thuộc</span>
            <span class="d-inline-flex align-items-center gap-1"><span class="rounded-circle d-inline-block bg-warning" style="width: 8px; height: 8px;"></span> Đang phai nhạt</span>
            <span class="d-inline-flex align-items-center gap-1"><span class="rounded-circle d-inline-block bg-danger" style="width: 8px; height: 8px;"></span> Cần ôn tập</span>
            <span class="d-inline-flex align-items-center gap-1"><span class="rounded-circle d-inline-block bg-primary" style="width: 8px; height: 8px;"></span> Đang học</span>
          </div>
        </div>
      </div>

      <!-- Danh sách Giai đoạn -> Chủ đề -> Bài học -->
      <div id="grammarCategoriesContainer" class="d-flex flex-column gap-4">
        @forelse($categories as $category)
          <section id="grammar-category-{{ $category->id }}"
                   class="grammar-category-card"
                   data-category-id="{{ $category->id }}">
            <!-- Category Header -->
            <div class="grammar-category-header d-flex justify-content-between align-items-center flex-wrap gap-3"
                 data-toggle-category="{{ $category->id }}">
              <div class="d-flex align-items-start gap-3 text-start" style="min-width: 0; flex: 1;">
                <span class="grammar-collapse-chevron mt-1" aria-hidden="true">
                  <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="6 9 12 15 18 9"></polyline>
                  </svg>
                </span>
                <div class="text-start" style="min-width: 0;">
                  <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                    <span class="badge rounded-pill px-2.5 py-1 fw-bold" style="background: #eff6ff; color: #1d4ed8; font-size: 11px;">
                      Giai đoạn {{ $loop->iteration }}
                    </span>
                    <span class="badge rounded-pill px-2 py-0.5 fw-semibold" style="background: #f1f5f9; color: #475569; font-size: 11px;">
                      {{ $category->level_label ?? 'Cơ bản' }}
                    </span>
                    <span class="text-muted small fw-semibold" style="font-size: 12px;">
                      {{ $category->topics_count ?? $category->topics->count() }} chủ đề · {{ $category->lessons_count ?? 0 }} bài học
                    </span>
                    @if(($category->due_count ?? 0) > 0)
                      <span class="badge rounded-pill px-2 py-0.5 fw-bold" style="background: #fff7ed; color: #ea580c; border: 1px solid #fed7aa; font-size: 11px;">
                        🔄 {{ $category->due_count }} cần ôn
                      </span>
                    @endif
                  </div>
                  <h2 class="fw-bold text-dark mb-1 text-start" style="font-size: 19px;">{{ $category->name }}</h2>
                  @if($category->description)
                    <p class="text-muted small mb-0 text-start">{{ $category->description }}</p>
                  @endif
                </div>
              </div>

              <!-- Category Progress -->
              <div style="min-width: 240px;">
                <div class="d-flex justify-content-between align-items-center mb-1 small gap-2">
                  <span class="text-muted fw-semibold" style="font-size: 12px;">Tiến độ</span>
                  <div class="d-flex align-items-center gap-1.5 flex-wrap justify-content-end" style="font-size: 12px;">
                    @if(($category->completed_count ?? 0) > 0)
                      <span class="badge rounded-pill px-2 py-0.5 fw-bold" style="background: #dcfce7; color: #15803d; border: 1px solid #86efac; font-size: 11px;">
                        {{ $category->completed_count }} đã hoàn thành
                      </span>
                    @endif
                    @if(($category->in_progress_count ?? 0) > 0)
                      <span class="badge rounded-pill px-2 py-0.5 fw-bold" style="background: #eff6ff; color: #2563eb; border: 1px solid #bfdbfe; font-size: 11px;">
                        {{ $category->in_progress_count }} đang học
                      </span>
                    @endif
                    <span class="fw-bold text-dark">
                      {{ $category->completed_count ?? 0 }}/{{ $category->lessons_count ?? 0 }} xong
                    </span>
                  </div>
                </div>
                <div class="progress" style="height: 7px; border-radius: 999px; background: #e2e8f0;">
                  <div class="progress-bar"
                       role="progressbar"
                       style="width: {{ $category->progress_percent ?? 0 }}%; background: #10b981;"
                       title="Đã hoàn thành: {{ $category->completed_count ?? 0 }} bài"></div>
                  <div class="progress-bar"
                       role="progressbar"
                       style="width: {{ $category->in_progress_percent ?? 0 }}%; background: #3b82f6;"
                       title="Đang học: {{ $category->in_progress_count ?? 0 }} bài"></div>
                </div>
              </div>
            </div>

            <!-- Category Body -->
            <div class="grammar-category-body px-4 pb-4 pt-2 border-top" style="border-color: #f1f5f9 !important;">
              <div class="row g-3 mt-1 align-items-stretch">
                @forelse($category->topics as $topic)
                  @php
                    $isLargeTopic = ($topic->lessons->count() >= 4);
                  @endphp
                  <div class="{{ $isLargeTopic ? 'col-12' : 'col-12 col-xl-6' }} grammar-topic-col" data-topic-title="{{ mb_strtolower($topic->title) }}">
                    <div class="grammar-topic-box d-flex flex-column">
                      <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                        <div class="text-start">
                          <h3 class="fw-bold text-dark mb-1" style="font-size: 15.5px;">
                            📌 {{ $topic->title }}
                          </h3>
                          @if($topic->description)
                            <p class="text-muted mb-0" style="font-size: 12.5px;">{{ $topic->description }}</p>
                          @endif
                        </div>
                        <div class="d-flex align-items-center gap-1.5 flex-wrap justify-content-end flex-shrink-0">
                          @if(($topic->completed_count ?? 0) > 0)
                            <span class="badge rounded-pill px-2.5 py-1 fw-bold"
                                  style="background: #dcfce7; color: #15803d; border: 1px solid #86efac; font-size: 11.5px;">
                              {{ $topic->completed_count }} đã hoàn thành
                            </span>
                          @endif
                          @if(($topic->in_progress_count ?? 0) > 0)
                            <span class="badge rounded-pill px-2.5 py-1 fw-bold"
                                  style="background: #eff6ff; color: #2563eb; border: 1px solid #bfdbfe; font-size: 11.5px;">
                              {{ $topic->in_progress_count }} đang học
                            </span>
                          @endif
                          <span class="badge rounded-pill px-2.5 py-1 fw-bold"
                                style="background: {{ ($topic->progress_percent ?? 0) >= 100 && ($topic->lessons_count ?? 0) > 0 ? '#dcfce7' : '#ffffff' }}; color: {{ ($topic->progress_percent ?? 0) >= 100 && ($topic->lessons_count ?? 0) > 0 ? '#15803d' : '#475569' }}; border: 1px solid #e2e8f0; font-size: 11.5px;">
                            {{ $topic->completed_count ?? 0 }}/{{ $topic->lessons_count ?? 0 }} xong
                          </span>
                        </div>
                      </div>

                      <div class="progress mb-3" style="height: 6px; border-radius: 999px; background: #e2e8f0;">
                        <div class="progress-bar"
                             role="progressbar"
                             style="width: {{ $topic->progress_percent ?? 0 }}%; background: #10b981;"
                             title="Đã hoàn thành: {{ $topic->completed_count ?? 0 }} bài"></div>
                        <div class="progress-bar"
                             role="progressbar"
                             style="width: {{ $topic->in_progress_percent ?? 0 }}%; background: #3b82f6;"
                             title="Đang học: {{ $topic->in_progress_count ?? 0 }} bài"></div>
                      </div>

                      <div class="row g-2">
                        @forelse($topic->lessons as $lesson)
                          @php
                            $statusKey = $lesson->status_key ?? 'not_started';
                            $statusLabel = $lesson->status_label ?? 'Chưa học';
                            $isCompleted = (bool) ($lesson->is_completed ?? false);
                            $badgeBg = '#f1f5f9';
                            $badgeColor = '#64748b';
                            if ($statusKey === 'mastered') {
                                $badgeBg = '#dcfce7'; $badgeColor = '#15803d';
                            } elseif ($statusKey === 'overdue') {
                                $badgeBg = '#fef2f2'; $badgeColor = '#dc2626';
                            } elseif ($statusKey === 'fading') {
                                $badgeBg = '#fffbeb'; $badgeColor = '#d97706';
                            } elseif ($statusKey === 'in_progress') {
                                $badgeBg = '#eff6ff'; $badgeColor = '#2563eb';
                            }
                            $metaItems = [];
                            if (($lesson->reviews_count ?? 0) > 0) {
                                $metaItems[] = '🔁 ' . $lesson->reviews_count . ' lượt ôn';
                            }
                            if (!is_null($lesson->latest_score)) {
                                $scoreCls = $lesson->latest_score >= 80 ? 'text-success' : 'text-danger';
                                $metaItems[] = 'Điểm gần nhất: <strong class="' . $scoreCls . '">' . $lesson->latest_score . 'đ</strong>';
                            }
                            if (($lesson->total_minutes ?? 0) > 0) {
                                $metaItems[] = '⏱️ ' . $lesson->total_minutes . 'p';
                            }
                          @endphp

                          <div class="{{ $isLargeTopic ? 'col-12 col-xl-6' : 'col-12' }}"
                               data-lesson-item
                               data-category-id="{{ $category->id }}"
                               data-status="{{ $statusKey }}"
                               data-completed="{{ $isCompleted ? '1' : '0' }}"
                               data-search="{{ mb_strtolower($lesson->title . ' ' . $topic->title . ' ' . $category->name) }}">
                            <div class="grammar-lesson-row h-100">
                              <a href="{{ route('grammar.lesson.show', $lesson->id) }}"
                                 class="d-flex align-items-center gap-2.5 text-decoration-none flex-grow-1"
                                 style="min-width: 0;">
                                <span class="grammar-lesson-num"
                                      style="background: {{ $isCompleted ? '#dcfce7' : '#eff6ff' }}; color: {{ $isCompleted ? '#15803d' : '#2563eb' }};">
                                  {{ $isCompleted ? '✓' : $loop->iteration }}
                                </span>
                                <div style="min-width: 0; flex: 1;">
                                  <div class="fw-semibold text-dark text-truncate" style="font-size: 13.5px;">
                                    {{ $lesson->title }}
                                  </div>
                                  @if(!empty($metaItems))
                                    <div class="d-flex align-items-center gap-2 flex-wrap mt-0.5" style="font-size: 11.5px; color: #64748b;">
                                      {!! implode(' <span>·</span> ', $metaItems) !!}
                                    </div>
                                  @endif
                                </div>
                              </a>

                              <div class="d-flex align-items-center gap-1.5 flex-shrink-0">
                                @if(($lesson->is_studied ?? false) || ($lesson->met_criteria_count ?? 0) > 0)
                                  @php
                                    $cc = $lesson->completion_criteria ?? [];
                                    $metCnt = (int) ($lesson->met_criteria_count ?? 0);
                                    $cTip = 'Điều kiện qua bài (cần 2/3): '
                                      . (!empty($cc['cond1_content']) ? '✓' : '○') . ' Học hết Content | '
                                      . (!empty($cc['cond2_review']) ? '✓' : '○') . ' Ôn/chép ≥80% | '
                                      . (!empty($cc['cond3_exercise']) ? '✓' : '○') . ' Làm bài tập';
                                  @endphp
                                  <span class="badge rounded-pill px-2 py-1 fw-semibold"
                                        style="background: {{ $metCnt >= 2 ? '#dcfce7' : '#f1f5f9' }}; color: {{ $metCnt >= 2 ? '#15803d' : '#475569' }}; font-size: 10.5px;"
                                        title="{{ $cTip }}">
                                    {{ $metCnt }}/3 ĐK
                                  </span>
                                @endif
                                <span class="badge rounded-pill px-2 py-1 fw-semibold d-inline-flex align-items-center gap-1"
                                      style="background: {{ $badgeBg }}; color: {{ $badgeColor }}; font-size: 11px;">
                                  @if($statusKey === 'overdue')
                                    <span class="rounded-circle bg-danger animate-pulse-glow-red d-inline-block" style="width: 6px; height: 6px;"></span>
                                  @endif
                                  {{ $statusLabel }}
                                </span>

                                @if($isCompleted || $statusKey === 'overdue' || $statusKey === 'fading')
                                  <a href="{{ route('grammar.lessons.review', $lesson->id) }}"
                                     class="btn btn-sm {{ ($statusKey === 'overdue' || $statusKey === 'fading') ? 'btn-orange' : 'btn-outline-primary' }} fw-semibold px-2 py-1 text-decoration-none"
                                     style="border-radius: 7px; font-size: 11px;"
                                     title="Ôn tập bài học này">
                                    Ôn
                                  </a>
                                @endif

                                @if($isCompleted)
                                  @php
                                    $pStatus = $lesson->periodic_status ?? 'pending';
                                    $pLabel = $lesson->periodic_label ?? 'ĐG';
                                    $pTip = $lesson->periodic_tooltip ?? 'Đánh giá định kỳ bài học này';
                                    $pBtnClass = $pStatus === 'due'
                                        ? 'btn-danger text-white'
                                        : ($pStatus === 'soon' ? 'btn-warning text-dark' : 'btn-outline-purple-assess');
                                  @endphp
                                  <button type="button"
                                          class="btn btn-sm {{ $pBtnClass }} fw-semibold px-2 py-1 d-inline-flex align-items-center gap-1 js-quick-periodic-btn"
                                          data-lesson-id="{{ $lesson->id }}"
                                          data-lesson-title="{{ $lesson->title }}"
                                          style="border-radius: 7px; font-size: 11px; line-height: 1.4; white-space: nowrap;"
                                          title="{{ $pTip }}">
                                    @if($pStatus === 'due')
                                      <span class="rounded-circle bg-white animate-pulse-glow-red d-inline-block" style="width: 6px; height: 6px;"></span>
                                    @elseif($pStatus === 'soon')
                                      <span>🔔</span>
                                    @else
                                      <span>🎯</span>
                                    @endif
                                    <span>{{ $pLabel }}</span>
                                  </button>
                                @endif
                              </div>
                            </div>
                          </div>
                        @empty
                          <div class="col-12">
                            <div class="text-muted small py-2 text-center bg-white rounded-3 border">
                              Chưa có bài học nào trong chủ đề này.
                            </div>
                          </div>
                        @endforelse
                      </div>
                    </div>
                  </div>
                @empty
                  <div class="col-12 py-3 text-center text-muted small">
                    Giai đoạn này chưa có chủ đề nào được khởi tạo.
                  </div>
                @endforelse
              </div>
            </div>
          </section>
        @empty
          <div class="p-5 bg-white rounded-4 text-center text-muted" style="border: 1px solid #e2e8f0;">
            Chưa có dữ liệu ngữ pháp nào được cập nhật.
          </div>
        @endforelse

        <!-- Empty Filter State -->
        <div id="grammarEmptyFilterState" class="p-5 bg-white rounded-4 text-center d-none" style="border: 1px dashed #cbd5e1;">
          <div style="font-size: 32px;" class="mb-2">🔎</div>
          <h5 class="fw-bold text-dark mb-1 text-center" style="text-align: center !important;">Không tìm thấy bài ngữ pháp phù hợp</h5>
          <p class="text-muted small mb-3">Hãy thử thay đổi từ khóa tìm kiếm hoặc đặt lại bộ lọc.</p>
          <button type="button" class="btn btn-sm btn-primary px-3 fw-semibold" id="btnEmptyResetFilter" style="border-radius: 8px;">
            ↺ Đặt lại bộ lọc
          </button>
        </div>
      </div>
    @endif
  </div>

  <!-- ========================================================= -->
  <!-- MODAL 1: Phân bổ bài học theo Giai đoạn (Card 1 ⚙️)       -->
  <!-- ========================================================= -->
  <div class="modal fade" id="grammarCategoryBreakdownModal" tabindex="-1" aria-labelledby="grammarCategoryBreakdownModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
      <div class="modal-content border-0 shadow-lg" style="border-radius: 18px; overflow: hidden;">
        <div class="modal-header border-bottom px-4 py-3" style="background: #f8fafc;">
          <div>
            <h5 class="modal-title fw-bold text-dark mb-0 d-flex align-items-center gap-2" id="grammarCategoryBreakdownModalLabel" style="font-size: 17px;">
              <span>📚</span>
              <span>Phân bổ bài ngữ pháp theo giai đoạn</span>
            </h5>
            <small class="text-muted">Tổng cộng: <strong class="text-dark">{{ number_format($totalLessons) }} bài</strong> ({{ $totalCategories }} giai đoạn · {{ $totalTopics }} chủ đề)</small>
          </div>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body px-4 py-3">
          <div class="d-flex flex-column gap-2">
            @forelse($categoryBreakdown as $cb)
              @php
                $sharePct = $totalLessons > 0 ? round(($cb['total'] / $totalLessons) * 100) : 0;
              @endphp
              <div class="breakdown-click-item"
                   data-quick-filter-category="{{ $cb['id'] }}"
                   data-quick-filter-level="{{ $cb['level_key'] ?? 'basic' }}">
                <div class="d-flex justify-content-between align-items-center mb-1">
                  <span class="fw-bold text-dark" style="font-size: 14px;">{{ $loop->iteration }}. {{ $cb['name'] }}</span>
                  <span class="badge rounded-pill fw-semibold" style="background: #eff6ff; color: #1d4ed8; font-size: 12px;">
                    {{ $cb['total'] }} bài ({{ $sharePct }}%)
                  </span>
                </div>
                <div class="d-flex justify-content-between small text-muted mb-2" style="font-size: 12px;">
                  <span>Cấp độ: {{ $cb['level_label'] ?? 'Cơ bản' }} · {{ $cb['topics_count'] }} chủ đề</span>
                  <span>Hoàn thành: <strong class="text-success">{{ $cb['completed'] }}/{{ $cb['total'] }}</strong></span>
                </div>
                <div class="progress" style="height: 6px; border-radius: 999px; background: #e2e8f0;">
                  <div class="progress-bar" role="progressbar" style="width: {{ $sharePct }}%; background: #2563eb;"></div>
                </div>
              </div>
            @empty
              <div class="text-center py-4 text-muted small">Chưa có dữ liệu giai đoạn.</div>
            @endforelse
          </div>
          <div class="mt-3 small text-muted text-center">
            💡 Nhấn vào một giai đoạn bất kỳ để lọc nhanh danh sách bên ngoài.
          </div>
        </div>
        <div class="modal-footer border-top px-4 py-2 d-flex justify-content-end" style="background: #f8fafc;">
          <button type="button" class="btn btn-sm btn-primary px-3 fw-semibold" data-bs-dismiss="modal" style="border-radius: 8px;">Đóng</button>
        </div>
      </div>
    </div>
  </div>

  <!-- ========================================================= -->
  <!-- MODAL 2: Chi tiết tiến độ hoàn thành (Card 2 ⚙️)          -->
  <!-- ========================================================= -->
  <div class="modal fade" id="grammarCompletedBreakdownModal" tabindex="-1" aria-labelledby="grammarCompletedBreakdownModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
      <div class="modal-content border-0 shadow-lg" style="border-radius: 18px; overflow: hidden;">
        <div class="modal-header border-bottom px-4 py-3" style="background: #f8fafc;">
          <div>
            <h5 class="modal-title fw-bold text-dark mb-0 d-flex align-items-center gap-2" id="grammarCompletedBreakdownModalLabel" style="font-size: 17px;">
              <span>✅</span>
              <span>Chi tiết tiến độ học &amp; hoàn thành</span>
            </h5>
            <small class="text-muted">Đã học <strong class="text-primary">{{ $studiedCount }}</strong> · Hoàn thành <strong class="text-success">{{ $completedCount }}/{{ $totalLessons }} bài</strong> ({{ $completionRate }}%)</small>
          </div>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body px-4 py-3">
          <div class="p-3 rounded-3 mb-3" style="background: #ecfdf5; border: 1px solid #a7f3d0;">
            <div class="d-flex justify-content-between align-items-center mb-1">
              <span class="small fw-semibold" style="color: #047857;">Tỷ lệ hoàn thành tổng thể</span>
              <span class="fw-bold" style="color: #065f46; font-size: 15px;">{{ $completionRate }}%</span>
            </div>
            <div class="progress" style="height: 8px; border-radius: 999px; background: #d1fae5;">
              <div class="progress-bar bg-success" role="progressbar" style="width: {{ $completionRate }}%;"></div>
            </div>
            <div class="d-flex justify-content-between mt-2 small flex-wrap gap-2" style="color: #065f46; font-size: 12px;">
              <span>Đang học: <strong>{{ $inProgressCount }}</strong></span>
              <span>Đã thuộc vững: <strong>{{ $masteredCount }}</strong></span>
              <span>Cần ôn SRS: <strong>{{ $dueCount }}</strong></span>
            </div>
          </div>

          <div class="d-flex flex-column gap-2">
            @foreach($categoryBreakdown as $cb)
              <div class="p-3 rounded-3" style="border: 1px solid #e2e8f0; background: #ffffff;">
                <div class="d-flex justify-content-between align-items-center mb-1">
                  <span class="fw-bold text-dark" style="font-size: 13.5px;">{{ $cb['name'] }}</span>
                  <span class="fw-bold text-success small">{{ $cb['completed'] }}/{{ $cb['total'] }} ({{ $cb['progress_percent'] }}%)</span>
                </div>
                <div class="progress" style="height: 6px; border-radius: 999px; background: #e2e8f0;">
                  <div class="progress-bar bg-success" role="progressbar" style="width: {{ $cb['progress_percent'] }}%;"></div>
                </div>
              </div>
            @endforeach
          </div>
        </div>
        <div class="modal-footer border-top px-4 py-2 d-flex justify-content-between" style="background: #f8fafc;">
          <button type="button" class="btn btn-sm btn-outline-success fw-semibold px-3" data-quick-filter-status="completed" style="border-radius: 8px;">
            Lọc bài đã hoàn thành
          </button>
          <button type="button" class="btn btn-sm btn-primary px-3 fw-semibold" data-bs-dismiss="modal" style="border-radius: 8px;">Đóng</button>
        </div>
      </div>
    </div>
  </div>

  <!-- ========================================================= -->
  <!-- MODAL 3: Phân loại trạng thái ôn tập (Card 3 ⚙️)          -->
  <!-- ========================================================= -->
  <div class="modal fade" id="grammarReviewBreakdownModal" tabindex="-1" aria-labelledby="grammarReviewBreakdownModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content border-0 shadow-lg" style="border-radius: 18px; overflow: hidden;">
        <div class="modal-header border-bottom px-4 py-3" style="background: #f8fafc;">
          <div>
            <h5 class="modal-title fw-bold text-dark mb-0 d-flex align-items-center gap-2" id="grammarReviewBreakdownModalLabel" style="font-size: 17px;">
              <span>🔄</span>
              <span>Phân loại bài cần ôn &amp; trạng thái học</span>
            </h5>
            <small class="text-muted">Nhấn vào từng nhóm để lọc nhanh danh sách bài học</small>
          </div>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body px-4 py-3">
          <div class="d-flex flex-column gap-2">
            <div class="breakdown-click-item d-flex justify-content-between align-items-center" data-quick-filter-status="overdue">
              <div>
                <div class="fw-bold text-danger" style="font-size: 14px;">🔴 Quá hạn ôn tập (Ưu tiên cao)</div>
                <small class="text-muted">Đã quá lịch nhắc SRS, cần ôn lại sớm</small>
              </div>
              <span class="badge rounded-pill px-3 py-1.5 fw-bold" style="background: #fef2f2; color: #dc2626; font-size: 13px;">{{ $overdueCount }} bài</span>
            </div>

            <div class="breakdown-click-item d-flex justify-content-between align-items-center" data-quick-filter-status="fading">
              <div>
                <div class="fw-bold text-warning" style="font-size: 14px;">🟡 Đang phai nhạt</div>
                <small class="text-muted">Sắp đến hạn ôn tập trong vòng 24 giờ</small>
              </div>
              <span class="badge rounded-pill px-3 py-1.5 fw-bold" style="background: #fffbeb; color: #d97706; font-size: 13px;">{{ $fadingCount }} bài</span>
            </div>

            <div class="breakdown-click-item d-flex justify-content-between align-items-center" data-quick-filter-status="in_progress">
              <div>
                <div class="fw-bold text-primary" style="font-size: 14px;">🔵 Đang học dở</div>
                <small class="text-muted">Đã có hoạt động học nhưng chưa hoàn thành bài</small>
              </div>
              <span class="badge rounded-pill px-3 py-1.5 fw-bold" style="background: #eff6ff; color: #2563eb; font-size: 13px;">{{ $inProgressCount }} bài</span>
            </div>

            <div class="breakdown-click-item d-flex justify-content-between align-items-center" data-quick-filter-status="not_started">
              <div>
                <div class="fw-bold text-secondary" style="font-size: 14px;">⚪ Chưa bắt đầu học</div>
                <small class="text-muted">Chưa mở học hoặc chưa ghi nhận tiến trình</small>
              </div>
              <span class="badge rounded-pill px-3 py-1.5 fw-bold" style="background: #f1f5f9; color: #475569; font-size: 13px;">{{ $notStartedCount }} bài</span>
            </div>
          </div>
        </div>
        <div class="modal-footer border-top px-4 py-2 d-flex justify-content-end" style="background: #f8fafc;">
          <button type="button" class="btn btn-sm btn-primary px-3 fw-semibold" data-bs-dismiss="modal" style="border-radius: 8px;">Đóng</button>
        </div>
      </div>
    </div>
  </div>

  <!-- ========================================================= -->
  <!-- MODAL 4: Chi tiết thời gian học & ôn theo tháng (Card 4 ⚙️) -->
  <!-- ========================================================= -->
  <div class="modal fade" id="grammarTimeBreakdownModal" tabindex="-1" aria-labelledby="grammarTimeBreakdownModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
      <div class="modal-content border-0 shadow-lg" style="border-radius: 18px; overflow: hidden;">
        <div class="modal-header border-bottom px-4 py-3" style="background: #f8fafc;">
          <div>
            <h5 class="modal-title fw-bold text-dark mb-0 d-flex align-items-center gap-2" id="grammarTimeBreakdownModalLabel" style="font-size: 17px;">
              <span>⏱️</span>
              <span>Chi tiết thời gian học &amp; ôn ngữ pháp</span>
            </h5>
            <small class="text-muted">Tổng thời lượng tích lũy: <strong class="text-dark">{{ number_format($totalTimeAll) }} phút</strong></small>
          </div>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body px-4 py-3">
          <div class="row g-2 mb-3">
            <div class="col-6">
              <div class="p-3 rounded-3 h-100" style="background: #eff6ff; border: 1px solid #bfdbfe;">
                <div class="d-flex align-items-center justify-content-between mb-1">
                  <span class="small fw-semibold" style="color: #1d4ed8;">📘 Thời gian học</span>
                  <span class="badge rounded-pill" style="background: #dbeafe; color: #1e40af; font-size: 11px;">{{ $studySharePct }}%</span>
                </div>
                <div class="fw-bold text-dark" style="font-size: 20px;">{{ number_format($totalStudyOnly) }} phút</div>
                <small class="text-muted" style="font-size: 11.5px;">Học lý thuyết &amp; chép công thức</small>
              </div>
            </div>
            <div class="col-6">
              <div class="p-3 rounded-3 h-100" style="background: #f5f3ff; border: 1px solid #ddd6fe;">
                <div class="d-flex align-items-center justify-content-between mb-1">
                  <span class="small fw-semibold" style="color: #6d28d9;">🔄 Thời gian ôn</span>
                  <span class="badge rounded-pill" style="background: #ede9fe; color: #5b21b6; font-size: 11px;">{{ $reviewSharePct }}%</span>
                </div>
                <div class="fw-bold text-dark" style="font-size: 20px;">{{ number_format($totalReviewOnly) }} phút</div>
                <small class="text-muted" style="font-size: 11.5px;">Ôn tập &amp; củng cố SRS</small>
              </div>
            </div>
          </div>

          @if($totalTimeAll > 0)
            <div class="mb-3">
              <div class="progress" style="height: 8px; border-radius: 999px; background: #e2e8f0;">
                <div class="progress-bar" role="progressbar" style="width: {{ $studySharePct }}%; background: #2563eb;"></div>
                <div class="progress-bar" role="progressbar" style="width: {{ $reviewSharePct }}%; background: #7c3aed;"></div>
              </div>
            </div>
          @endif

          <div class="d-flex justify-content-between align-items-center mb-2 pt-2 border-top">
            <span class="fw-bold text-dark small">📅 Chi tiết theo từng tháng</span>
            @if(count($availableTimeYears) > 1)
              <select id="grammarTimeYearFilter" class="form-select form-select-sm" style="width: auto; border-radius: 8px; font-size: 12px;">
                <option value="">Tất cả các năm</option>
                @foreach($availableTimeYears as $yr)
                  <option value="{{ $yr }}">Năm {{ $yr }}</option>
                @endforeach
              </select>
            @endif
          </div>

          @if(empty($monthlyTimeList))
            <div class="text-center py-4 text-muted small rounded-3" style="background: #f8fafc; border: 1px dashed #cbd5e1;">
              Chưa có dữ liệu thời gian học &amp; ôn theo tháng.
            </div>
          @else
            <div class="d-flex flex-column gap-2" id="grammarMonthlyTimeList">
              @foreach($monthlyTimeList as $m)
                @php
                  $mTotal = max(0, (int) $m['total_minutes']);
                  $mStudy = max(0, (int) $m['study_minutes']);
                  $mReview = max(0, (int) $m['review_minutes']);
                  $mStudyBar = $maxMonthlyTotal > 0 ? round(($mStudy / $maxMonthlyTotal) * 100) : 0;
                  $mReviewBar = $maxMonthlyTotal > 0 ? round(($mReview / $maxMonthlyTotal) * 100) : 0;
                @endphp
                <div class="p-3 rounded-3 grammar-month-time-row"
                     data-year="{{ $m['year'] }}"
                     style="border: 1px solid #e2e8f0; background: #ffffff;">
                  <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="fw-bold text-dark" style="font-size: 14px;">{{ $m['label'] }}</span>
                    <span class="badge rounded-pill fw-semibold" style="background: #f1f5f9; color: #0f172a; font-size: 12px;">
                      Tổng: {{ number_format($mTotal) }} phút
                    </span>
                  </div>
                  <div class="d-flex flex-wrap gap-3 mb-2 small">
                    <span style="color: #1d4ed8;">
                      <span class="d-inline-block rounded-circle me-1" style="width: 8px; height: 8px; background: #2563eb;"></span>
                      Học: <strong>{{ number_format($mStudy) }} phút</strong>
                    </span>
                    <span style="color: #6d28d9;">
                      <span class="d-inline-block rounded-circle me-1" style="width: 8px; height: 8px; background: #7c3aed;"></span>
                      Ôn: <strong>{{ number_format($mReview) }} phút</strong>
                    </span>
                  </div>
                  <div class="progress" style="height: 6px; border-radius: 999px; background: #e2e8f0;">
                    <div class="progress-bar" role="progressbar" style="width: {{ $mStudyBar }}%; background: #2563eb;"></div>
                    <div class="progress-bar" role="progressbar" style="width: {{ $mReviewBar }}%; background: #7c3aed;"></div>
                  </div>
                </div>
              @endforeach
            </div>
          @endif
        </div>
        <div class="modal-footer border-top px-4 py-2 d-flex justify-content-end" style="background: #f8fafc;">
          <button type="button" class="btn btn-sm btn-primary px-3 fw-semibold" data-bs-dismiss="modal" style="border-radius: 8px;">Đóng</button>
        </div>
      </div>
    </div>
  </div>

  <!-- Hidden Quick Periodic Assessment Form (1-click start for a single lesson) -->
  <form id="quickPeriodicStartForm" action="{{ route('grammar.periodic.start') }}" method="POST" class="d-none">
    @csrf
    <input type="hidden" name="period_type" value="weekly">
    <input type="hidden" name="scope_type" value="custom">
    <input type="hidden" name="passing_score" value="80">
    <input type="hidden" name="title" id="quickPeriodicTitle" value="">
    <input type="hidden" name="lesson_ids[]" id="quickPeriodicLessonId" value="">
  </form>

  <script>
    document.addEventListener('DOMContentLoaded', function () {
      const currentMode = @json($mode);

      // 1-click Periodic Assessment trigger from any lesson row
      document.addEventListener('click', function (e) {
        const btn = e.target.closest('.js-quick-periodic-btn');
        if (!btn) return;
        const lessonId = btn.getAttribute('data-lesson-id');
        const lessonTitle = btn.getAttribute('data-lesson-title') || '';
        const form = document.getElementById('quickPeriodicStartForm');
        if (form && lessonId) {
          document.getElementById('quickPeriodicLessonId').value = lessonId;
          document.getElementById('quickPeriodicTitle').value = 'Đánh giá định kỳ: ' + lessonTitle;
          form.submit();
        }
      });

      function closeOpenModals() {
        document.querySelectorAll('.modal.show').forEach(function (m) {
          const instance = bootstrap.Modal.getInstance(m);
          if (instance) instance.hide();
        });
      }

      // Year filter inside Time Breakdown modal
      const timeYearFilter = document.getElementById('grammarTimeYearFilter');
      if (timeYearFilter) {
        timeYearFilter.addEventListener('change', function () {
          const yr = timeYearFilter.value;
          document.querySelectorAll('.grammar-month-time-row').forEach(function (row) {
            row.classList.toggle('d-none', Boolean(yr && row.getAttribute('data-year') !== yr));
          });
        });
      }

      if (currentMode === 'my') {
        // =============================================================
        // MODE 1: NGỮ PHÁP CỦA TÔI (Dynamic Grouping + Filtering)
        // =============================================================
        const lessonsData = @json($lessonsPayload);
        const container = document.getElementById('myGrammarGroupsContainer');
        const emptyState = document.getElementById('myGrammarEmptyState');
        const visibleCountEl = document.getElementById('myGrammarVisibleCount');
        const searchInput = document.getElementById('myGrammarSearch');
        const levelFilter = document.getElementById('myGrammarLevelFilter');
        const statusFilter = document.getElementById('myGrammarStatusFilter');
        const groupBySelect = document.getElementById('myGrammarGroupBy');
        const studyTabs = Array.from(document.querySelectorAll('[data-study-tab]'));
        const btnReset = document.getElementById('btnResetMyGrammar');
        const btnEmptyReset = document.getElementById('btnMyGrammarEmptyReset');

        let activeStudyTab = 'all';

        function escapeHtml(str) {
          return String(str || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
        }

        function getStatusBadgeHtml(item) {
          let bg = '#f1f5f9', color = '#64748b', dot = '';
          if (item.status_key === 'mastered') { bg = '#dcfce7'; color = '#15803d'; }
          else if (item.status_key === 'overdue') {
            bg = '#fef2f2'; color = '#dc2626';
            dot = '<span class="rounded-circle bg-danger animate-pulse-glow-red d-inline-block" style="width:6px;height:6px;"></span>';
          }
          else if (item.status_key === 'fading') { bg = '#fffbeb'; color = '#d97706'; }
          else if (item.status_key === 'in_progress') { bg = '#eff6ff'; color = '#2563eb'; }

          return '<span class="badge rounded-pill px-2.5 py-1 fw-semibold d-inline-flex align-items-center gap-1" style="background:' + bg + ';color:' + color + ';font-size:11.5px;">' + dot + escapeHtml(item.status_label) + '</span>';
        }

        function getLevelBadgeHtml(item) {
          let bg = '#eff6ff', color = '#1d4ed8';
          if (item.level_key === 'intermediate') { bg = '#fef3c7'; color = '#b45309'; }
          else if (item.level_key === 'advanced') { bg = '#f3e8ff'; color = '#7e22ce'; }
          return '<span class="badge rounded-pill px-2 py-1 fw-semibold" style="background:' + bg + ';color:' + color + ';font-size:11px;">' + escapeHtml(item.level_label) + '</span>';
        }

        function buildGroups(filtered, groupMode) {
          const groups = [];

          if (groupMode === 'study_state') {
            const studied = filtered.filter(i => i.is_studied);
            const unstudied = filtered.filter(i => !i.is_studied);
            if (studied.length > 0) {
              groups.push({
                icon: '✅',
                title: 'Bài ngữ pháp đã học',
                subtitle: 'Bao gồm các bài đã hoàn thành và các bài bạn đang học / đã ôn tập',
                badgeBg: '#dcfce7',
                badgeColor: '#15803d',
                items: studied
              });
            }
            if (unstudied.length > 0) {
              groups.push({
                icon: '📝',
                title: 'Bài ngữ pháp chưa học',
                subtitle: 'Các chuyên đề chưa bắt đầu học — nhấn vào từng bài để bắt đầu',
                badgeBg: '#f1f5f9',
                badgeColor: '#475569',
                items: unstudied
              });
            }
          } else if (groupMode === 'level') {
            const levelOrder = [
              { key: 'basic', icon: '🟢', title: 'Cấp độ Cơ bản', subtitle: 'Kiến thức nền tảng (Giai đoạn 1)', badgeBg: '#dcfce7', badgeColor: '#15803d' },
              { key: 'intermediate', icon: '🟡', title: 'Cấp độ Trung bình', subtitle: 'Kiến thức phát triển (Giai đoạn 2)', badgeBg: '#fef3c7', badgeColor: '#b45309' },
              { key: 'advanced', icon: '🟣', title: 'Cấp độ Nâng cao', subtitle: 'Kiến thức chuyên sâu (Giai đoạn 3)', badgeBg: '#f3e8ff', badgeColor: '#7e22ce' }
            ];
            levelOrder.forEach(lvl => {
              const items = filtered.filter(i => i.level_key === lvl.key);
              if (items.length > 0) {
                groups.push(Object.assign({}, lvl, { items }));
              }
            });
          } else {
            // Group by topic / lộ trình
            const map = new Map();
            filtered.forEach(item => {
              const key = item.topic_id || 'other';
              if (!map.has(key)) {
                map.set(key, {
                  icon: '📌',
                  title: item.topic_title || 'Chủ đề khác',
                  subtitle: item.category_name || '',
                  badgeBg: '#eff6ff',
                  badgeColor: '#1d4ed8',
                  items: []
                });
              }
              map.get(key).items.push(item);
            });
            map.forEach(g => groups.push(g));
          }

          return groups;
        }

        function renderMyGrammar() {
          const keyword = (searchInput ? searchInput.value : '').trim().toLowerCase();
          const selectedLevel = levelFilter ? levelFilter.value : '';
          const selectedStatus = statusFilter ? statusFilter.value : '';
          const groupMode = groupBySelect ? groupBySelect.value : 'study_state';

          const filtered = lessonsData.filter(item => {
            if (activeStudyTab === 'studied' && !item.is_studied) return false;
            if (activeStudyTab === 'unstudied' && item.is_studied) return false;
            if (selectedLevel && item.level_key !== selectedLevel) return false;

            if (selectedStatus === 'due' && item.status_key !== 'overdue' && item.status_key !== 'fading') return false;
            else if (selectedStatus === 'completed' && !item.is_completed) return false;
            else if (selectedStatus && selectedStatus !== 'due' && selectedStatus !== 'completed' && item.status_key !== selectedStatus) return false;

            if (keyword) {
              const hay = (item.title + ' ' + item.topic_title + ' ' + item.category_name + ' ' + item.level_label).toLowerCase();
              if (!hay.includes(keyword)) return false;
            }
            return true;
          });

          if (visibleCountEl) visibleCountEl.textContent = filtered.length;

          if (filtered.length === 0) {
            container.innerHTML = '';
            emptyState.classList.remove('d-none');
            return;
          }
          emptyState.classList.add('d-none');

          const groups = buildGroups(filtered, groupMode);
          container.innerHTML = groups.map(group => {
            const studiedInGroup = group.items.filter(i => i.is_studied).length;
            const rowsHtml = group.items.map((item, idx) => {
              const metaParts = [];
              if (item.reviews_count > 0) {
                const scoreBit = (item.latest_score !== null && item.latest_score !== undefined)
                  ? ' · <strong class="' + (item.latest_score >= 80 ? 'text-success' : 'text-danger') + '">' + item.latest_score + 'đ</strong>'
                  : '';
                metaParts.push(
                  '<button type="button" class="btn btn-link p-0 border-0 text-decoration-none fw-semibold js-open-lesson-reviews" data-lesson-id="' + item.id + '" style="font-size:12.5px; color:#2563eb;" title="Bấm để xem lịch sử ' + item.reviews_count + ' lượt ôn tập">🔁 ' + item.reviews_count + ' lượt' + scoreBit + '</button>'
                );
              }
              if (item.total_minutes > 0) metaParts.push('⏱️ ' + item.total_minutes + 'p');
              const metaHtml = metaParts.length > 0
                ? metaParts.join(' · ')
                : '<span class="text-muted">Chưa có dữ liệu</span>';

              const showReviewBtn = item.is_studied;
              const reviewBtnCls = (item.status_key === 'overdue' || item.status_key === 'fading') ? 'btn-orange' : 'btn-outline-primary';
              const historyBtnHtml = item.reviews_count > 0
                ? '<button type="button" class="btn btn-sm btn-outline-secondary fw-semibold px-2 py-1 ms-1 js-open-lesson-reviews" data-lesson-id="' + item.id + '" style="border-radius:7px;font-size:11.5px;white-space:nowrap;" title="Xem lại các bài ôn tập đã làm">📜 Lịch sử (' + item.reviews_count + ')</button>'
                : '';

              let periodicBtnHtml = '';
              if (item.is_completed) {
                const pStatus = item.periodic_status || 'pending';
                const pLabel = item.periodic_label || 'ĐG';
                const pTip = item.periodic_tooltip || 'Đánh giá định kỳ bài học này';
                const pCls = pStatus === 'due'
                  ? 'btn-danger text-white'
                  : (pStatus === 'soon' ? 'btn-warning text-dark' : 'btn-outline-purple-assess');
                const pIcon = pStatus === 'due' ? '🔴 ' : (pStatus === 'soon' ? '🔔 ' : '🎯 ');
                periodicBtnHtml = '<button type="button" class="btn btn-sm ' + pCls + ' fw-semibold px-2 py-1 ms-1 js-quick-periodic-btn" data-lesson-id="' + item.id + '" data-lesson-title="' + escapeHtml(item.title) + '" style="border-radius:7px;font-size:11.5px;white-space:nowrap;" title="' + escapeHtml(pTip) + '">' + pIcon + escapeHtml(pLabel) + '</button>';
              }

              return '<tr>' +
                '<td class="text-muted fw-semibold" style="width:48px;">' + (idx + 1) + '</td>' +
                '<td>' +
                  '<a href="' + item.show_url + '" class="fw-bold text-dark text-decoration-none d-block" style="font-size:14px;">' + escapeHtml(item.title) + '</a>' +
                  '<span class="text-muted small d-md-none">' + escapeHtml(item.topic_title) + '</span>' +
                '</td>' +
                '<td class="d-none d-md-table-cell text-secondary" style="font-size:13px;">' + escapeHtml(item.topic_title) + '</td>' +
                '<td class="d-none d-lg-table-cell">' + getLevelBadgeHtml(item) + '</td>' +
                '<td class="d-none d-sm-table-cell small text-secondary">' + metaHtml + '</td>' +
                '<td>' +
                  '<div class="d-flex align-items-center gap-1.5 flex-wrap">' +
                    getStatusBadgeHtml(item) +
                    ((item.is_studied || item.met_criteria > 0)
                      ? '<span class="badge rounded-pill px-2 py-1 fw-semibold" style="background:' + (item.met_criteria >= 2 ? '#dcfce7' : '#f1f5f9') + ';color:' + (item.met_criteria >= 2 ? '#15803d' : '#475569') + ';font-size:10.5px;" title="' + escapeHtml(item.criteria_tip) + '">' + item.met_criteria + '/3 ĐK</span>'
                      : '') +
                  '</div>' +
                '</td>' +
                '<td class="text-end" style="white-space:nowrap;">' +
                  '<a href="' + item.show_url + '" class="btn btn-sm btn-light border fw-semibold px-2.5 py-1 text-dark text-decoration-none me-1" style="border-radius:7px;font-size:12px;">Học</a>' +
                  (showReviewBtn ? '<a href="' + item.review_url + '" class="btn btn-sm ' + reviewBtnCls + ' fw-semibold px-2.5 py-1 text-decoration-none" style="border-radius:7px;font-size:12px;">Ôn</a>' : '') +
                  historyBtnHtml +
                  periodicBtnHtml +
                '</td>' +
              '</tr>';
            }).join('');

            return '<section class="grammar-group-section">' +
              '<div class="grammar-group-head">' +
                '<div>' +
                  '<div class="d-flex align-items-center gap-2">' +
                    '<span style="font-size:16px;">' + group.icon + '</span>' +
                    '<h3 class="fw-bold text-dark mb-0" style="font-size:16px;">' + escapeHtml(group.title) + '</h3>' +
                    '<span class="badge rounded-pill px-2.5 py-1 fw-bold" style="background:' + group.badgeBg + ';color:' + group.badgeColor + ';font-size:11.5px;">' + group.items.length + ' bài</span>' +
                  '</div>' +
                  (group.subtitle ? '<div class="text-muted small mt-0.5">' + escapeHtml(group.subtitle) + '</div>' : '') +
                '</div>' +
                '<div class="small text-muted fw-semibold">Đã học: <strong class="text-dark">' + studiedInGroup + '/' + group.items.length + '</strong></div>' +
              '</div>' +
              '<div class="table-responsive">' +
                '<table class="grammar-list-table">' +
                  '<thead>' +
                    '<tr>' +
                      '<th>#</th>' +
                      '<th>Bài học ngữ pháp</th>' +
                      '<th class="d-none d-md-table-cell">Chủ đề / Lộ trình</th>' +
                      '<th class="d-none d-lg-table-cell">Cấp độ</th>' +
                      '<th class="d-none d-sm-table-cell">Ôn tập &amp; Thời lượng</th>' +
                      '<th>Trạng thái</th>' +
                      '<th class="text-end">Thao tác</th>' +
                    '</tr>' +
                  '</thead>' +
                  '<tbody>' + rowsHtml + '</tbody>' +
                '</table>' +
              '</div>' +
            '</section>';
          }).join('');
        }

        function resetMyFilters() {
          activeStudyTab = 'all';
          studyTabs.forEach(t => t.classList.toggle('active', t.getAttribute('data-study-tab') === 'all'));
          if (searchInput) searchInput.value = '';
          if (levelFilter) levelFilter.value = '';
          if (statusFilter) statusFilter.value = '';
          renderMyGrammar();
        }

        studyTabs.forEach(tab => {
          tab.addEventListener('click', function () {
            activeStudyTab = tab.getAttribute('data-study-tab') || 'all';
            studyTabs.forEach(t => t.classList.toggle('active', t === tab));
            renderMyGrammar();
          });
        });

        if (searchInput) searchInput.addEventListener('input', renderMyGrammar);
        if (levelFilter) levelFilter.addEventListener('change', renderMyGrammar);
        if (statusFilter) statusFilter.addEventListener('change', renderMyGrammar);
        if (groupBySelect) groupBySelect.addEventListener('change', renderMyGrammar);
        if (btnReset) btnReset.addEventListener('click', resetMyFilters);
        if (btnEmptyReset) btnEmptyReset.addEventListener('click', resetMyFilters);

        // Quick filter from Modals
        document.querySelectorAll('[data-quick-filter-level]').forEach(el => {
          el.addEventListener('click', function () {
            if (levelFilter) levelFilter.value = el.getAttribute('data-quick-filter-level') || '';
            if (statusFilter) statusFilter.value = '';
            closeOpenModals();
            renderMyGrammar();
          });
        });

        document.querySelectorAll('[data-quick-filter-status]').forEach(el => {
          el.addEventListener('click', function () {
            if (statusFilter) statusFilter.value = el.getAttribute('data-quick-filter-status') || '';
            activeStudyTab = 'all';
            studyTabs.forEach(t => t.classList.toggle('active', t.getAttribute('data-study-tab') === 'all'));
            closeOpenModals();
            renderMyGrammar();
          });
        });

        // Open Lesson Review History Modal when clicking "🔁 X lượt" or "📜 Lịch sử (X)"
        document.addEventListener('click', function (e) {
          const trigger = e.target.closest('.js-open-lesson-reviews');
          if (!trigger) return;
          const lid = Number(trigger.getAttribute('data-lesson-id'));
          const lessonItem = lessonsData.find(x => Number(x.id) === lid);
          if (!lessonItem) return;

          const titleEl = document.getElementById('gramHistoryModalTitle');
          const subEl = document.getElementById('gramHistoryModalSubtitle');
          const bodyEl = document.getElementById('gramHistoryModalBody');
          const newReviewLink = document.getElementById('gramHistoryNewReviewBtn');
          if (titleEl) titleEl.textContent = '📜 Lịch sử ôn tập: ' + lessonItem.title;
          if (subEl) subEl.textContent = (lessonItem.topic_title || '') + ' · ' + lessonItem.reviews_count + ' lượt ôn';
          if (newReviewLink) newReviewLink.href = lessonItem.review_url;

          const history = lessonItem.reviews_history || [];
          if (!history.length) {
            bodyEl.innerHTML = '<div class="text-center text-muted py-4">Chưa có lượt ôn tập nào.</div>';
          } else {
            bodyEl.innerHTML = '<div class="d-flex flex-column gap-2.5">' + history.map((rev, i) => {
              const badgeStyle = rev.mode === 'copy_diff'
                ? 'background:#dcfce7;color:#15803d;'
                : (rev.mode === 'custom' ? 'background:#f3e8ff;color:#6d28d9;' : 'background:#dbeafe;color:#1d4ed8;');
              const passCls = rev.passed ? 'bg-success' : 'bg-danger';
              const passTxt = rev.passed ? 'Đạt' : 'Chưa đạt';
              return '<div class="p-3 bg-white rounded-3 border d-flex justify-content-between align-items-center flex-wrap gap-2 shadow-sm">' +
                '<div>' +
                  '<div class="d-flex align-items-center gap-2 flex-wrap mb-1">' +
                    '<span class="fw-bold text-dark small">Lần #' + (history.length - i) + '</span>' +
                    '<span class="badge rounded-pill" style="' + badgeStyle + 'font-size:11px;">' + escapeHtml(rev.mode_label) + '</span>' +
                    '<span class="badge ' + passCls + '" style="font-size:11px;">' + rev.score + '/100đ · ' + passTxt + '</span>' +
                  '</div>' +
                  '<div class="small text-muted" style="font-size:12px;">🕒 ' + escapeHtml(rev.created_at) + ' · ⏱️ ' + escapeHtml(rev.duration) + '</div>' +
                '</div>' +
                '<a href="' + rev.detail_url + '" class="btn btn-sm btn-primary fw-bold px-3 text-decoration-none" style="border-radius:8px;font-size:12px;">📊 Xem lại bài ôn</a>' +
              '</div>';
            }).join('') + '</div>';
          }

          const modalEl = document.getElementById('gramLessonReviewHistoryModal');
          if (modalEl && window.bootstrap) {
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
          }
        });

        // Initial render
        renderMyGrammar();
      } else {
        // =============================================================
        // MODE 2: LỘ TRÌNH / GIAI ĐOẠN (Accordion Filtering)
        // =============================================================
        const searchInput = document.getElementById('grammarSearchInput');
        const categoryFilter = document.getElementById('grammarCategoryFilter');
        const statusFilter = document.getElementById('grammarStatusFilter');
        const visibleCountEl = document.getElementById('grammarVisibleCount');
        const emptyStateEl = document.getElementById('grammarEmptyFilterState');
        const btnToggleAll = document.getElementById('btnToggleAllCategories');
        const btnResetFilters = document.getElementById('btnResetGrammarFilters');
        const btnEmptyReset = document.getElementById('btnEmptyResetFilter');
        const categoryCards = Array.from(document.querySelectorAll('.grammar-category-card'));

        document.querySelectorAll('[data-toggle-category]').forEach(function (header) {
          header.addEventListener('click', function () {
            const card = header.closest('.grammar-category-card');
            if (!card) return;
            const body = card.querySelector('.grammar-category-body');
            const collapsed = card.classList.toggle('is-collapsed');
            if (body) body.classList.toggle('d-none', collapsed);
          });
        });

        if (btnToggleAll) {
          btnToggleAll.addEventListener('click', function () {
            const shouldCollapse = btnToggleAll.getAttribute('data-state') === 'expanded';
            categoryCards.forEach(function (card) {
              const body = card.querySelector('.grammar-category-body');
              card.classList.toggle('is-collapsed', shouldCollapse);
              if (body) body.classList.toggle('d-none', shouldCollapse);
            });
            btnToggleAll.setAttribute('data-state', shouldCollapse ? 'collapsed' : 'expanded');
            btnToggleAll.textContent = shouldCollapse ? 'Mở rộng' : 'Thu gọn';
          });
        }

        function applyGrammarFilters() {
          const keyword = (searchInput ? searchInput.value : '').trim().toLowerCase();
          const selectedCat = categoryFilter ? categoryFilter.value : '';
          const selectedStatus = statusFilter ? statusFilter.value : '';

          let visibleLessonsTotal = 0;

          categoryCards.forEach(function (card) {
            const cardCatId = card.getAttribute('data-category-id');
            const matchesCat = !selectedCat || cardCatId === selectedCat;

            if (!matchesCat) {
              card.classList.add('d-none');
              return;
            }

            let cardVisibleLessons = 0;
            const topicCols = card.querySelectorAll('.grammar-topic-col');

            topicCols.forEach(function (topicCol) {
              const lessonItems = topicCol.querySelectorAll('[data-lesson-item]');
              let topicVisibleLessons = 0;

              lessonItems.forEach(function (item) {
                const itemStatus = item.getAttribute('data-status') || '';
                const itemCompleted = item.getAttribute('data-completed') === '1';
                const itemSearch = item.getAttribute('data-search') || '';

                const matchesKeyword = !keyword || itemSearch.includes(keyword);
                let matchesStatus = true;

                if (selectedStatus === 'due') {
                  matchesStatus = (itemStatus === 'overdue' || itemStatus === 'fading');
                } else if (selectedStatus === 'completed') {
                  matchesStatus = itemCompleted;
                } else if (selectedStatus) {
                  matchesStatus = (itemStatus === selectedStatus);
                }

                const showItem = matchesKeyword && matchesStatus;
                item.classList.toggle('d-none', !showItem);

                if (showItem) {
                  topicVisibleLessons++;
                  cardVisibleLessons++;
                  visibleLessonsTotal++;
                }
              });

              const hasActiveFilter = Boolean(keyword || selectedStatus);
              topicCol.classList.toggle('d-none', hasActiveFilter && topicVisibleLessons === 0);
            });

            const hasActiveFilter = Boolean(keyword || selectedStatus);
            card.classList.toggle('d-none', hasActiveFilter && cardVisibleLessons === 0);

            if (hasActiveFilter && cardVisibleLessons > 0) {
              card.classList.remove('is-collapsed');
              const body = card.querySelector('.grammar-category-body');
              if (body) body.classList.remove('d-none');
            }
          });

          if (visibleCountEl) visibleCountEl.textContent = visibleLessonsTotal;
          if (emptyStateEl) {
            const hasAnyFilter = Boolean(keyword || selectedCat || selectedStatus);
            emptyStateEl.classList.toggle('d-none', !(hasAnyFilter && visibleLessonsTotal === 0));
          }
        }

        function resetAllFilters() {
          if (searchInput) searchInput.value = '';
          if (categoryFilter) categoryFilter.value = '';
          if (statusFilter) statusFilter.value = '';
          applyGrammarFilters();
        }

        if (searchInput) searchInput.addEventListener('input', applyGrammarFilters);
        if (categoryFilter) categoryFilter.addEventListener('change', applyGrammarFilters);
        if (statusFilter) statusFilter.addEventListener('change', applyGrammarFilters);
        if (btnResetFilters) btnResetFilters.addEventListener('click', resetAllFilters);
        if (btnEmptyReset) btnEmptyReset.addEventListener('click', resetAllFilters);

        document.querySelectorAll('[data-quick-filter-category]').forEach(function (el) {
          el.addEventListener('click', function () {
            const catId = el.getAttribute('data-quick-filter-category');
            if (categoryFilter) categoryFilter.value = catId || '';
            if (statusFilter) statusFilter.value = '';
            closeOpenModals();
            applyGrammarFilters();
          });
        });

        document.querySelectorAll('[data-quick-filter-status]').forEach(function (el) {
          el.addEventListener('click', function () {
            const st = el.getAttribute('data-quick-filter-status');
            if (statusFilter) statusFilter.value = st || '';
            closeOpenModals();
            applyGrammarFilters();
          });
        });
      }
    });
  </script>
  <!-- Modal: Lịch sử & Quá trình ôn tập của từng bài ngữ pháp -->
  <div class="modal fade" id="gramLessonReviewHistoryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
      <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
        <div class="modal-header border-0 py-3 px-4 text-white" style="background: linear-gradient(135deg, #1e293b, #0f172a); border-top-left-radius: 16px; border-top-right-radius: 16px;">
          <div>
            <h5 class="modal-title fw-bold mb-0" id="gramHistoryModalTitle">📜 Lịch sử ôn tập</h5>
            <div class="small text-white-50" id="gramHistoryModalSubtitle"></div>
          </div>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body p-4" id="gramHistoryModalBody" style="background: #f8fafc;"></div>
        <div class="modal-footer border-0 bg-white px-4 py-3" style="border-bottom-left-radius: 16px; border-bottom-right-radius: 16px;">
          <button type="button" class="btn btn-light border fw-bold px-3" data-bs-dismiss="modal" style="border-radius: 8px;">Đóng</button>
          <a href="#" id="gramHistoryNewReviewBtn" class="btn btn-success fw-bold px-4 text-decoration-none" style="border-radius: 8px; background: #10b981; border-color: #10b981;">🔄 Ôn tập lượt mới</a>
        </div>
      </div>
    </div>
  </div>

@endsection
