@extends('vocabularies.vocabulary')

@section('title', 'Từ vựng của tôi')

@section('content_voca')
  <style>
    .vocab-table-scroll-wrap {
      position: relative;
      display: block;
      width: 100%;
      border-radius: 12px;
      border: 1px solid #e2e8f0;
      overflow-x: auto !important;
      overflow-y: visible;
      background: #ffffff;
    }
    .vocab-table-scroll-wrap .vocab-table {
      width: 100%;
      margin-top: 0 !important;
      margin-bottom: 0 !important;
      overflow: visible !important;
      border: none !important;
      border-radius: 0 !important;
      border-collapse: separate !important;
      border-spacing: 0 !important;
    }
    .vocab-table-scroll-wrap th.sticky-word-col,
    .vocab-table-scroll-wrap td.sticky-word-col {
      position: -webkit-sticky !important;
      position: sticky !important;
      left: 0 !important;
      z-index: 5 !important;
      background-color: #ffffff !important;
      background: #ffffff !important;
      border-right: 1px solid #cbd5e1 !important;
      box-shadow: 4px 0 8px -2px rgba(15, 23, 42, 0.08);
    }
    .vocab-table-scroll-wrap thead th.sticky-word-col {
      z-index: 6 !important;
      background-color: #f8fafc !important;
      background: #f8fafc !important;
    }
    .vocab-table-scroll-wrap tbody tr:hover td.sticky-word-col {
      background-color: #f1f5f9 !important;
      background: #f1f5f9 !important;
    }
    .vocab-accordion-btn {
      width: 22px;
      height: 22px;
      border-radius: 6px;
      border: 1px solid #cbd5e1;
      background: #f8fafc;
      color: #475569;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      padding: 0;
      cursor: pointer;
      transition: all 0.18s ease;
    }
    .vocab-accordion-btn:hover {
      background: #eff6ff;
      border-color: #93c5fd;
      color: #2563eb;
    }
    .vocab-accordion-btn svg {
      transition: transform 0.18s ease;
    }
    .vocab-accordion-btn.is-expanded {
      background: #eff6ff;
      border-color: #93c5fd;
      color: #2563eb;
    }
    .vocab-accordion-btn.is-expanded svg {
      transform: rotate(90deg);
    }
    .vocab-accordion-placeholder {
      display: inline-block;
      width: 22px;
      height: 22px;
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
      width: 16px;
      height: 16px;
      min-width: 16px;
      min-height: 16px;
      flex-shrink: 0;
      display: block;
    }
    .stat-card-gear-btn:hover {
      background: #eff6ff;
      border-color: #bfdbfe;
      color: #2563eb;
      transform: rotate(45deg);
    }
    .level-breakdown-item {
      border: 1px solid #e2e8f0;
      border-radius: 12px;
      padding: 12px 14px;
      background: #ffffff;
      transition: all 0.18s ease;
      cursor: pointer;
    }
    .level-breakdown-item:hover {
      border-color: #93c5fd;
      background: #f8fafc;
      transform: translateY(-1px);
      box-shadow: 0 3px 10px rgba(15, 23, 42, 0.05);
    }
  </style>

  <!-- Main Content -->
  <div class="p-0" style="font-family: 'Outfit', 'Inter', sans-serif;">

    <!-- Header Banner -->
    <div class="mb-4 p-4 rounded-4 bg-white d-flex justify-content-between align-items-center flex-wrap gap-3"
         style="border: 1px solid #e2e8f0; box-shadow: 0 4px 6px -1px rgba(15, 23, 42, 0.04);">
      <div>
        <div class="d-flex align-items-center gap-2 mb-1">
          <span class="badge rounded-pill px-3 py-1 fw-semibold" style="background: #eff6ff; color: #2563eb; font-size: 12px;">
            KHO TỪ VỰNG CÁ NHÂN
          </span>
        </div>
        <h1 class="fw-bold text-dark mb-1" style="font-size: 28px; letter-spacing: -0.5px;">📚 Từ Vựng Của Tôi</h1>
        <p class="text-muted mb-0" style="font-size: 14.5px;">
          Hiển thị toàn bộ từ vựng bạn đã học. Nhấn vào từng từ để xem chi tiết tiến trình, dòng thời gian và lịch sử ôn tập.
        </p>
      </div>
      <div class="d-flex align-items-center gap-2 flex-wrap">
        <button type="button"
                class="btn btn-outline-primary fw-semibold px-3 py-2 d-inline-flex align-items-center gap-2"
                data-bs-toggle="modal"
                data-bs-target="#importVocabModal"
                style="border-radius: 10px; font-size: 13.5px;">
          📥 Nhập Excel
        </button>
        <a href="{{ route('vocabulary.export') }}"
           class="btn btn-success fw-semibold px-3 py-2 d-inline-flex align-items-center gap-2 shadow-sm"
           style="border-radius: 10px; font-size: 13.5px; color: #ffffff !important;">
          📤 Xuất Excel
        </a>
      </div>
    </div>

    <!-- Alert Success -->
    @if(session('success'))
      <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-4" role="alert" style="border-radius: 12px; background-color: #ecfdf5; color: #065f46;">
        <strong>🎉 Thành công!</strong> {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>
    @endif

    <!-- Alert Error -->
    @if(session('error'))
      <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-4" role="alert" style="border-radius: 12px; background-color: #fef2f2; color: #991b1b;">
        <strong>⚠️ Lỗi!</strong> {{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>
    @endif

    @if($errors->any())
      <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-4" role="alert" style="border-radius: 12px; background-color: #fef2f2; color: #991b1b;">
        <strong>⚠️ Vui lòng kiểm tra lại:</strong>
        <ul class="mb-0 mt-1 ps-3">
          @foreach($errors->all() as $err)
            <li>{{ $err }}</li>
          @endforeach
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>
    @endif

    <!-- Quick Stats Cards -->
    <div class="row g-3 mb-4">
      <div class="col-6 col-lg-3">
        <div class="p-3 p-md-4 rounded-4 bg-white h-100 d-flex align-items-center gap-3 position-relative"
             style="border: 1px solid #e2e8f0; box-shadow: 0 2px 6px rgba(15, 23, 42, 0.03);">
          <button type="button"
                  class="stat-card-gear-btn position-absolute top-0 end-0 m-2"
                  data-bs-toggle="modal"
                  data-bs-target="#vocabLevelBreakdownModal"
                  title="Xem chi tiết số từ theo mức độ"
                  aria-label="Xem chi tiết số từ theo mức độ">
            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <circle cx="12" cy="12" r="3"></circle>
              <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"></path>
            </svg>
          </button>
          <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
               style="width: 48px; height: 48px; background: rgba(37, 99, 235, 0.1); color: #2563eb; font-size: 20px;">
            📖
          </div>
          <div style="min-width: 0; padding-right: 22px;">
            <span class="text-muted small fw-semibold d-block">Từ vựng đã học</span>
            <h4 class="fw-bold mb-0 text-dark" style="font-size: 22px;">{{ number_format($myVocabStats['totalLearned'] ?? 0) }} từ</h4>
          </div>
        </div>
      </div>

      <div class="col-6 col-lg-3">
        <div class="p-3 p-md-4 rounded-4 bg-white h-100 d-flex align-items-center gap-3"
             style="border: 1px solid #e2e8f0; box-shadow: 0 2px 6px rgba(15, 23, 42, 0.03);">
          <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
               style="width: 48px; height: 48px; background: rgba(16, 185, 129, 0.12); color: #059669; font-size: 20px;">
            ✅
          </div>
          <div style="min-width: 0;">
            <span class="text-muted small fw-semibold d-block">Đã thành thạo</span>
            <h4 class="fw-bold mb-0 text-success" style="font-size: 22px;">{{ number_format($myVocabStats['masteredCount'] ?? 0) }} từ</h4>
          </div>
        </div>
      </div>

      <div class="col-6 col-lg-3">
        <div class="p-3 p-md-4 rounded-4 bg-white h-100 d-flex align-items-center gap-3"
             style="border: 1px solid #e2e8f0; box-shadow: 0 2px 6px rgba(15, 23, 42, 0.03);">
          <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
               style="width: 48px; height: 48px; background: rgba(245, 158, 11, 0.12); color: #d97706; font-size: 20px;">
            🔄
          </div>
          <div style="min-width: 0;">
            <span class="text-muted small fw-semibold d-block">Cần ôn lại</span>
            <h4 class="fw-bold mb-0 text-warning" style="font-size: 22px;">{{ number_format($myVocabStats['needsReviewCount'] ?? 0) }} từ</h4>
          </div>
        </div>
      </div>

      <div class="col-6 col-lg-3">
        <div class="p-3 p-md-4 rounded-4 bg-white h-100 d-flex align-items-center gap-3 position-relative"
             style="border: 1px solid #e2e8f0; box-shadow: 0 2px 6px rgba(15, 23, 42, 0.03);">
          <button type="button"
                  class="stat-card-gear-btn position-absolute top-0 end-0 m-2"
                  data-bs-toggle="modal"
                  data-bs-target="#vocabTimeBreakdownModal"
                  title="Xem chi tiết thời gian học & ôn theo từng tháng"
                  aria-label="Xem chi tiết thời gian học và ôn theo từng tháng">
            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <circle cx="12" cy="12" r="3"></circle>
              <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"></path>
            </svg>
          </button>
          <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
               style="width: 48px; height: 48px; background: rgba(139, 92, 246, 0.12); color: #7c3aed; font-size: 20px;">
            ⏱️
          </div>
          <div style="min-width: 0; padding-right: 22px;">
            <span class="text-muted small fw-semibold d-block">Thời gian học & ôn</span>
            <h4 class="fw-bold mb-0 text-dark" style="font-size: 22px;">{{ number_format($myVocabStats['totalStudyMinutes'] ?? 0) }} phút</h4>
          </div>
        </div>
      </div>
    </div>

    <!-- Modal: Chi tiết thời gian học & ôn theo từng tháng -->
    @php
      $totalTimeAll = max(0, (int) ($myVocabStats['totalStudyMinutes'] ?? 0));
      $totalStudyOnly = max(0, (int) ($myVocabStats['totalStudyOnlyMinutes'] ?? 0));
      $totalReviewOnly = max(0, (int) ($myVocabStats['totalReviewOnlyMinutes'] ?? 0));
      $studySharePct = $totalTimeAll > 0 ? round(($totalStudyOnly / $totalTimeAll) * 100) : 0;
      $reviewSharePct = $totalTimeAll > 0 ? max(0, 100 - $studySharePct) : 0;
      $monthlyTimeList = $myVocabStats['monthlyTimeBreakdown'] ?? [];
      $availableTimeYears = $myVocabStats['availableTimeYears'] ?? [];
      $maxMonthlyTotal = collect($monthlyTimeList)->max('total_minutes') ?: 1;
    @endphp
    <div class="modal fade" id="vocabTimeBreakdownModal" tabindex="-1" aria-labelledby="vocabTimeBreakdownModalLabel" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 18px; overflow: hidden;">
          <div class="modal-header border-bottom px-4 py-3" style="background: #f8fafc;">
            <div>
              <h5 class="modal-title fw-bold text-dark mb-0 d-flex align-items-center gap-2" id="vocabTimeBreakdownModalLabel" style="font-size: 17px;">
                <span>⏱️</span>
                <span>Chi tiết thời gian học &amp; ôn</span>
              </h5>
              <small class="text-muted">Tổng thời lượng tích lũy: <strong class="text-dark">{{ number_format($totalTimeAll) }} phút</strong></small>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body px-4 py-3">
            <!-- Tổng quan tách riêng Học vs Ôn -->
            <div class="row g-2 mb-3">
              <div class="col-6">
                <div class="p-3 rounded-3 h-100" style="background: #eff6ff; border: 1px solid #bfdbfe;">
                  <div class="d-flex align-items-center justify-content-between mb-1">
                    <span class="small fw-semibold" style="color: #1d4ed8;">📘 Thời gian học</span>
                    <span class="badge rounded-pill" style="background: #dbeafe; color: #1e40af; font-size: 11px;">{{ $studySharePct }}%</span>
                  </div>
                  <div class="fw-bold text-dark" style="font-size: 20px;">{{ number_format($totalStudyOnly) }} phút</div>
                  <small class="text-muted" style="font-size: 11.5px;">Học từ mới &amp; ghi nhớ</small>
                </div>
              </div>
              <div class="col-6">
                <div class="p-3 rounded-3 h-100" style="background: #f5f3ff; border: 1px solid #ddd6fe;">
                  <div class="d-flex align-items-center justify-content-between mb-1">
                    <span class="small fw-semibold" style="color: #6d28d9;">🔄 Thời gian ôn</span>
                    <span class="badge rounded-pill" style="background: #ede9fe; color: #5b21b6; font-size: 11px;">{{ $reviewSharePct }}%</span>
                  </div>
                  <div class="fw-bold text-dark" style="font-size: 20px;">{{ number_format($totalReviewOnly) }} phút</div>
                  <small class="text-muted" style="font-size: 11.5px;">Ôn tập &amp; kiểm tra</small>
                </div>
              </div>
            </div>

            <!-- Thanh tỷ lệ tổng Học / Ôn -->
            @if($totalTimeAll > 0)
              <div class="mb-3">
                <div class="progress" style="height: 8px; border-radius: 999px; background: #e2e8f0;">
                  <div class="progress-bar" role="progressbar"
                       style="width: {{ $studySharePct }}%; background: #2563eb;"
                       title="Thời gian học: {{ $totalStudyOnly }} phút ({{ $studySharePct }}%)"></div>
                  <div class="progress-bar" role="progressbar"
                       style="width: {{ $reviewSharePct }}%; background: #7c3aed;"
                       title="Thời gian ôn: {{ $totalReviewOnly }} phút ({{ $reviewSharePct }}%)"></div>
                </div>
              </div>
            @endif

            <!-- Chi tiết theo từng tháng -->
            <div class="d-flex justify-content-between align-items-center mb-2 pt-2 border-top">
              <span class="fw-bold text-dark small">📅 Chi tiết theo từng tháng</span>
              @if(count($availableTimeYears) > 1)
                <select id="vocabTimeYearFilter" class="form-select form-select-sm" style="width: auto; border-radius: 8px; font-size: 12px;">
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
              <div class="d-flex flex-column gap-2" id="vocabMonthlyTimeList">
                @foreach($monthlyTimeList as $m)
                  @php
                    $mTotal = max(0, (int) $m['total_minutes']);
                    $mStudy = max(0, (int) $m['study_minutes']);
                    $mReview = max(0, (int) $m['review_minutes']);
                    $mStudyBar = $maxMonthlyTotal > 0 ? round(($mStudy / $maxMonthlyTotal) * 100) : 0;
                    $mReviewBar = $maxMonthlyTotal > 0 ? round(($mReview / $maxMonthlyTotal) * 100) : 0;
                  @endphp
                  <div class="p-3 rounded-3 vocab-month-time-row"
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
            <button type="button" class="btn btn-sm btn-primary px-3 fw-semibold" data-bs-dismiss="modal" style="border-radius: 8px;">
              Đóng
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Modal: Chi tiết từ vựng đã học theo mức độ -->
    @php
      $totalLearnedNum = max(0, (int) ($myVocabStats['totalLearned'] ?? 0));
      $levelBreakdownList = $myVocabStats['levelBreakdown'] ?? [];
      $otherLevelCount = (int) ($myVocabStats['otherLevelCount'] ?? 0);
    @endphp
    <div class="modal fade" id="vocabLevelBreakdownModal" tabindex="-1" aria-labelledby="vocabLevelBreakdownModalLabel" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 18px; overflow: hidden;">
          <div class="modal-header border-bottom px-4 py-3" style="background: #f8fafc;">
            <div>
              <h5 class="modal-title fw-bold text-dark mb-0 d-flex align-items-center gap-2" id="vocabLevelBreakdownModalLabel" style="font-size: 17px;">
                <span>📊</span>
                <span>Chi tiết từ vựng theo mức độ</span>
              </h5>
              <small class="text-muted">Tổng kho từ đã học: <strong class="text-dark">{{ number_format($totalLearnedNum) }} từ</strong></small>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body px-4 py-3">
            <div class="d-flex flex-column gap-2">
              @foreach($levelBreakdownList as $lv)
                @php
                  $pct = $totalLearnedNum > 0 ? round(($lv['count'] / $totalLearnedNum) * 100) : 0;
                @endphp
                <div class="level-breakdown-item"
                     data-filter-level="{{ $lv['key'] }}"
                     data-filter-level-label="{{ $lv['label'] }}"
                     role="button"
                     title="Nhấn để lọc danh sách từ thuộc mức độ {{ $lv['label'] }}">
                  <div class="d-flex justify-content-between align-items-center mb-2">
                    <div class="d-flex align-items-center gap-2">
                      <span class="badge rounded-pill fw-semibold px-2 py-1"
                            style="background: {{ $lv['bg'] }}; color: {{ $lv['color'] }}; font-size: 12px;">
                        {{ $lv['label'] }}
                      </span>
                      <span class="text-muted small">{{ $lv['full_label'] }}</span>
                    </div>
                    <div class="text-end">
                      <span class="fw-bold text-dark" style="font-size: 15px;">{{ number_format($lv['count']) }} từ</span>
                      <span class="text-muted small ms-1">({{ $pct }}%)</span>
                    </div>
                  </div>
                  <div class="progress" style="height: 6px; border-radius: 999px; background: #e2e8f0;">
                    <div class="progress-bar" role="progressbar"
                         style="width: {{ $pct }}%; background: {{ $lv['color'] }}; border-radius: 999px;"
                         aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100"></div>
                  </div>
                </div>
              @endforeach

              @if($otherLevelCount > 0)
                @php
                  $otherPct = $totalLearnedNum > 0 ? round(($otherLevelCount / $totalLearnedNum) * 100) : 0;
                @endphp
                <div class="level-breakdown-item"
                     data-filter-level="other"
                     data-filter-level-label="Khác / Chưa phân loại"
                     role="button"
                     title="Nhấn để lọc các từ thuộc tài liệu khác hoặc chưa phân loại">
                  <div class="d-flex justify-content-between align-items-center mb-2">
                    <div class="d-flex align-items-center gap-2">
                      <span class="badge rounded-pill fw-semibold px-2 py-1"
                            style="background: #f1f5f9; color: #475569; font-size: 12px;">
                        Khác
                      </span>
                      <span class="text-muted small">Tài liệu khác / Chưa phân loại</span>
                    </div>
                    <div class="text-end">
                      <span class="fw-bold text-secondary" style="font-size: 15px;">{{ number_format($otherLevelCount) }} từ</span>
                      <span class="text-muted small ms-1">({{ $otherPct }}%)</span>
                    </div>
                  </div>
                  <div class="progress" style="height: 6px; border-radius: 999px; background: #e2e8f0;">
                    <div class="progress-bar" role="progressbar"
                         style="width: {{ $otherPct }}%; background: #64748b; border-radius: 999px;"
                         aria-valuenow="{{ $otherPct }}" aria-valuemin="0" aria-valuemax="100"></div>
                  </div>
                </div>
              @endif
            </div>

            <div class="mt-3 p-2 rounded-3 small text-muted" style="background: #f8fafc; border: 1px dashed #cbd5e1; font-size: 12px;">
              💡 Phân loại dựa theo trường <strong>Tài liệu (Reference)</strong> của từng từ. Nhấn vào một mức độ bất kỳ để lọc nhanh danh sách bên dưới.
            </div>
          </div>
          <div class="modal-footer border-top px-4 py-2 d-flex justify-content-between align-items-center" style="background: #f8fafc;">
            <button type="button" class="btn btn-sm btn-link text-decoration-none text-secondary fw-semibold p-0" id="clearLevelFilterFromModal">
              Hiển thị tất cả
            </button>
            <button type="button" class="btn btn-sm btn-primary px-3 fw-semibold" data-bs-dismiss="modal" style="border-radius: 8px;">
              Đóng
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Main Card -->
    <div class="card border-0 shadow-sm p-4" style="border-radius: 16px; background: white; border: 1px solid #e2e8f0 !important;">
      <div class="row">
        <!-- Start Section 1 - Từ vựng của tôi -->
        <div class="col-lg-12">
          <div class="section__tuvung">

            <!-- Header + Filter Toolbar for "Từ vựng của tôi" -->
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
              <div class="d-flex align-items-center gap-2">
                <h3 class="mb-0 fw-bold text-dark" style="font-size: 19px;">
                  📘 Danh sách từ vựng của tôi
                </h3>
                <span id="myVocabCountBadge" class="badge rounded-pill"
                      style="background: #eff6ff; color: #1d4ed8; font-size: 12px; padding: 6px 12px;">
                  Hiển thị {{ $myWords->count() }} / {{ $myWords->count() }} từ
                </span>
                <span id="activeLevelBadge" class="badge rounded-pill d-none align-items-center gap-1"
                      style="background: #f5f3ff; color: #6d28d9; border: 1px solid #ddd6fe; font-size: 12px; padding: 5px 10px;">
                  <span id="activeLevelBadgeText"></span>
                  <button type="button" id="clearActiveLevelBadgeBtn" class="btn-close ms-1" style="font-size: 9px;" aria-label="Bỏ lọc mức độ"></button>
                </span>
              </div>
              <button type="button" id="resetMyVocabFilters" class="btn btn-sm btn-outline-secondary d-none" style="border-radius: 8px; font-size: 12.5px;">
                ✕ Xóa bộ lọc
              </button>
            </div>

            <!-- Search & Filters -->
            <div class="p-3 rounded-3 mb-3" style="background: #f8fafc; border: 1px solid #e2e8f0;">
              <div class="row g-2 align-items-center">
                <div class="col-12 col-md-3">
                  <input type="text" id="myVocabSearch" class="form-control form-control-sm"
                         placeholder="🔍 Tìm theo từ, phiên âm, nghĩa, ví dụ..."
                         style="border-radius: 8px; padding: 8px 12px; font-size: 13.5px; border-color: #cbd5e1;">
                </div>
                <div class="col-6 col-md-2">
                  <select id="myVocabFrequencyFilter" class="form-select form-select-sm" style="border-radius: 8px; padding: 8px 10px; font-size: 13px; border-color: #cbd5e1;">
                    <option value="">Tất cả độ thông dụng</option>
                    <option value="very_common">🔥 Rất thông dụng</option>
                    <option value="common">⭐ Thông dụng</option>
                    <option value="specialized">📌 Chuyên ngành / TB</option>
                    <option value="rare">👁️ Ít gặp / Chỉ cần biết</option>
                    <option value="unset">— Chưa phân loại</option>
                  </select>
                </div>
                <div class="col-6 col-md-2">
                  <select id="myVocabStatusFilter" class="form-select form-select-sm" style="border-radius: 8px; padding: 8px 10px; font-size: 13px; border-color: #cbd5e1;">
                    <option value="">Tất cả trạng thái</option>
                    <option value="mastered">✅ Đã thành thạo</option>
                    <option value="failed">⚠️ Chưa đạt</option>
                    <option value="unreviewed">⏳ Chưa ôn tập</option>
                  </select>
                </div>
                <div class="col-4 col-md-1">
                  <select id="myVocabPosFilter" class="form-select form-select-sm" style="border-radius: 8px; padding: 8px 8px; font-size: 13px; border-color: #cbd5e1;" title="Lọc theo loại từ">
                    <option value="">Loại từ</option>
                    @foreach($filterOptions['partsOfSpeech'] as $pos)
                      <option value="{{ mb_strtolower($pos) }}">{{ $pos }}</option>
                    @endforeach
                  </select>
                </div>
                <div class="col-4 col-md-2">
                  <select id="myVocabTopicFilter" class="form-select form-select-sm" style="border-radius: 8px; padding: 8px 10px; font-size: 13px; border-color: #cbd5e1;">
                    <option value="">Tất cả chủ đề</option>
                    @foreach($filterOptions['topics'] as $topic)
                      <option value="{{ mb_strtolower($topic) }}">{{ $topic }}</option>
                    @endforeach
                  </select>
                </div>
                <div class="col-4 col-md-2">
                  <select id="myVocabRefFilter" class="form-select form-select-sm" style="border-radius: 8px; padding: 8px 10px; font-size: 13px; border-color: #cbd5e1;">
                    <option value="">Tất cả tài liệu</option>
                    @foreach($filterOptions['references'] as $ref)
                      <option value="{{ mb_strtolower($ref) }}">{{ $ref }}</option>
                    @endforeach
                  </select>
                </div>
              </div>
            </div>

            <!-- Bảng Từ vựng của tôi -->
            @if($myWords->isEmpty())
              <div class="text-center py-5 px-3 rounded-4" style="background: #f8fafc; border: 1px dashed #cbd5e1;">
                <div style="font-size: 42px;" class="mb-2">📭</div>
                <h5 class="fw-bold text-dark mb-1">Bạn chưa có từ vựng nào đã học</h5>
                <p class="text-muted small mb-0">
                  Khi bạn học từ mới hoặc hoàn thành bài ôn tập, các từ vựng đã học sẽ tự động hiển thị tại đây.
                </p>
              </div>
            @else
              <div class="table-responsive vocab-table-scroll-wrap">
                <table class="table vocab-table table-hover align-middle">
                  <thead class="table-light text-secondary" style="font-size: 13px;">
                    <tr>
                      <th class="ps-3 sticky-word-col" style="min-width: 150px;">Word<br><small class="text-muted">Từ</small></th>
                      <th style="min-width: 105px;">UK Phonetic<br><small class="text-muted">Phiên âm Anh</small></th>
                      <th style="min-width: 105px;">US Phonetic<br><small class="text-muted">Phiên âm Mỹ</small></th>
                      <th style="min-width: 80px;">POS<br><small class="text-muted">Loại từ</small></th>
                      <th style="min-width: 180px;">Meaning<br><small class="text-muted">Nghĩa</small></th>
                      <th style="min-width: 230px;">Example<br><small class="text-muted">Ví dụ</small></th>
                      <th style="min-width: 95px;">Topic<br><small class="text-muted">Chủ đề</small></th>
                      <th style="min-width: 105px;">Reference<br><small class="text-muted">Tài liệu</small></th>
                      <!-- Các cột theo dõi ôn tập (mặc định ẩn, mở bằng nút +) -->
                      <th class="extra-vocab-col d-none text-center" style="min-width: 105px; background: #f8faff;">
                        Reviews<br><small class="text-muted">Tổng số lần ôn</small>
                      </th>
                      <th class="extra-vocab-col d-none text-center" style="min-width: 125px; background: #f8faff;">
                        First Learned<br><small class="text-muted">Ngày bắt đầu học</small>
                      </th>
                      <th class="extra-vocab-col d-none text-center" style="min-width: 125px; background: #f8faff;">
                        Last Reviewed<br><small class="text-muted">Ngày ôn cuối</small>
                      </th>
                      <th class="extra-vocab-col d-none text-center" style="min-width: 150px; background: #f8faff;">
                        Review Alert<br><small class="text-muted">Cảnh báo chưa ôn</small>
                      </th>
                      <!-- Nút dấu + mở/đóng thêm cột -->
                      <th class="text-center pe-2" style="width: 44px; min-width: 44px;">
                        <button type="button"
                                id="toggleExtraColsBtn"
                                class="btn btn-sm btn-outline-primary d-inline-flex align-items-center justify-content-center fw-bold p-0"
                                title="Mở thêm cột theo dõi ôn tập"
                                aria-expanded="false"
                                style="width: 28px; height: 28px; border-radius: 8px; font-size: 16px; line-height: 1;">
                          +
                        </button>
                      </th>
                    </tr>
                  </thead>

                  <tbody id="myVocabTableBody">
                    @foreach($myWords as $w)
                      @php
                        $props = $w->properties;
                        $latestReview = $w->reviews->first();

                        if ($latestReview && $latestReview->passed) {
                            $statusKey = 'mastered';
                        } elseif ($latestReview && !$latestReview->passed) {
                            $statusKey = 'failed';
                        } else {
                            $statusKey = 'unreviewed';
                        }

                        $wordTopics = $props->pluck('topic')->filter()->unique()->values();
                        $wordRefs = $props->pluck('reference')->filter()->unique()->values();
                        $wordPosList = $props->pluck('part_of_speech')->filter()->unique()->values();

                        $searchBlob = mb_strtolower(
                            $w->word . ' ' .
                            $w->uk_phonetic . ' ' .
                            $w->us_phonetic . ' ' .
                            $props->pluck('meaning')->implode(' ') . ' ' .
                            $props->pluck('example_sentence')->implode(' ') . ' ' .
                            $props->pluck('example_translation')->implode(' ') . ' ' .
                            $wordTopics->implode(' ') . ' ' .
                            $wordRefs->implode(' ')
                        );

                        $detailUrl = route('vocabulary.show', $w->id);

                        $warningBadgeStyle = match ($w->review_warning_level ?? 'warning') {
                            'ok' => 'background: #dcfce7; color: #166534;',
                            'info' => 'background: #e0f2fe; color: #0369a1;',
                            'danger' => 'background: #fee2e2; color: #991b1b;',
                            default => 'background: #fef3c7; color: #92400e;',
                        };
                        $warningIcon = match ($w->review_warning_level ?? 'warning') {
                            'ok' => '✅',
                            'info' => '🕒',
                            'danger' => '🔴',
                            default => '⚠️',
                        };
                      @endphp
                      @forelse($props as $index => $prop)
                        @if($index == 0)
                          <!-- Dòng từ gốc đầu tiên -->
                          @php $wFreqMeta = $w->frequency_meta; @endphp
                          <tr class="word-row my-vocab-row"
                              data-word-id="{{ $w->id }}"
                              data-search="{{ $searchBlob }}"
                              data-status="{{ $statusKey }}"
                              data-frequency="{{ $w->frequency_level ?: 'unset' }}"
                              data-pos="{{ mb_strtolower($wordPosList->implode('|')) }}"
                              data-topics="{{ mb_strtolower($wordTopics->implode('|')) }}"
                              data-refs="{{ mb_strtolower($wordRefs->implode('|')) }}"
                              data-levels="{{ implode('|', $w->vocab_levels ?? []) }}"
                              onclick="window.location.href='{{ $detailUrl }}'"
                              style="cursor: pointer; transition: all 0.2s;">
                            <td class="ps-2 fw-bold text-primary sticky-word-col" style="font-size: 15px;">
                              <div class="d-flex align-items-center gap-2">
                                @if($props->count() > 1)
                                  <button type="button"
                                          class="vocab-accordion-btn flex-shrink-0"
                                          data-word-id="{{ $w->id }}"
                                          data-extra-count="{{ $props->count() - 1 }}"
                                          aria-expanded="false"
                                          title="Mở rộng thêm {{ $props->count() - 1 }} nét nghĩa">
                                    <svg width="12" height="12" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                      <polyline points="6 4 10 8 6 12"></polyline>
                                    </svg>
                                  </button>
                                @else
                                  <span class="vocab-accordion-placeholder flex-shrink-0"></span>
                                @endif
                                <span>{{ $w->word }}</span>
                                @if($wFreqMeta)
                                  <span title="{{ $wFreqMeta['label'] }} ({{ $wFreqMeta['short'] }}) — {{ $wFreqMeta['advice'] }}"
                                        style="font-size: 13px; line-height: 1; cursor: help;">
                                    {{ $wFreqMeta['icon'] }}
                                  </span>
                                @endif
                                @if($props->count() > 1)
                                  <span class="badge rounded-pill"
                                        style="background: #eff6ff; color: #2563eb; font-size: 10px; font-weight: 600; padding: 2px 6px !important;"
                                        title="Còn {{ $props->count() - 1 }} nét nghĩa khác">
                                    +{{ $props->count() - 1 }}
                                  </span>
                                @endif
                              </div>
                            </td>
                            <td class="text-muted font-monospace">{{ $w->uk_phonetic }}</td>
                            <td class="text-muted font-monospace">{{ $w->us_phonetic }}</td>
                            <td class="fw-semibold text-secondary">{{ $prop->part_of_speech }}</td>
                            <td><strong>{{ $prop->meaning }}</strong></td>
                            <td class="small">
                              @if($prop->example_sentence)
                                <em>{{ $prop->example_sentence }}</em><br>
                                <span class="text-muted">{{ $prop->example_translation }}</span>
                              @endif
                            </td>
                            <td>
                              @if($prop->topic)
                                <span class="badge bg-info text-dark" style="font-size: 10px; padding: 3px 6px;">{{ $prop->topic }}</span>
                              @endif
                            </td>
                            <td>
                              @if($prop->reference)
                                <span class="badge bg-success" style="font-size: 10px; padding: 3px 6px;">{{ $prop->reference }}</span>
                              @endif
                            </td>
                            <!-- 4 cột mở rộng (mặc định ẩn) -->
                            <td class="extra-vocab-col d-none text-center fw-semibold text-primary" style="background: #fcfdff;">
                              {{ $w->total_reviews_count ?? 0 }} lần
                            </td>
                            <td class="extra-vocab-col d-none text-center small text-secondary font-monospace" style="background: #fcfdff;">
                              {{ $w->first_learned_at ? $w->first_learned_at->format('d/m/Y') : '—' }}
                            </td>
                            <td class="extra-vocab-col d-none text-center small font-monospace" style="background: #fcfdff;">
                              @if($w->last_reviewed_at)
                                <span class="text-dark fw-semibold">{{ $w->last_reviewed_at->format('d/m/Y') }}</span>
                              @else
                                <span class="text-muted fst-italic">Chưa ôn</span>
                              @endif
                            </td>
                            <td class="extra-vocab-col d-none text-center" style="background: #fcfdff;">
                              <span class="badge rounded-pill px-2 py-1" style="{{ $warningBadgeStyle }} font-size: 11px;">
                                {{ $warningIcon }} {{ $w->review_warning_text }}
                              </span>
                            </td>
                            <td class="pe-2"></td>
                          </tr>
                        @else
                          <!-- Các dòng thuộc tính/từ loại bổ sung của cùng từ đó (mặc định thu gọn trong accordion) -->
                          <tr class="pos-row my-vocab-row d-none"
                              data-word-id="{{ $w->id }}"
                              data-search="{{ $searchBlob }}"
                              data-status="{{ $statusKey }}"
                              data-frequency="{{ $w->frequency_level ?: 'unset' }}"
                              data-pos="{{ mb_strtolower($wordPosList->implode('|')) }}"
                              data-topics="{{ mb_strtolower($wordTopics->implode('|')) }}"
                              data-refs="{{ mb_strtolower($wordRefs->implode('|')) }}"
                              data-levels="{{ implode('|', $w->vocab_levels ?? []) }}"
                              onclick="window.location.href='{{ $detailUrl }}'"
                              style="cursor: pointer; transition: all 0.2s;">
                            <td class="sticky-word-col"></td>
                            <td></td>
                            <td></td>
                            <td class="fw-semibold text-secondary">{{ $prop->part_of_speech }}</td>
                            <td><strong>{{ $prop->meaning }}</strong></td>
                            <td class="small">
                              @if($prop->example_sentence)
                                <em>{{ $prop->example_sentence }}</em><br>
                                <span class="text-muted">{{ $prop->example_translation }}</span>
                              @endif
                            </td>
                            <td>
                              @if($prop->topic)
                                <span class="badge bg-info text-dark" style="font-size: 10px; padding: 3px 6px;">{{ $prop->topic }}</span>
                              @endif
                            </td>
                            <td>
                              @if($prop->reference)
                                <span class="badge bg-success" style="font-size: 10px; padding: 3px 6px;">{{ $prop->reference }}</span>
                              @endif
                            </td>
                            <td class="extra-vocab-col d-none" style="background: #fcfdff;"></td>
                            <td class="extra-vocab-col d-none" style="background: #fcfdff;"></td>
                            <td class="extra-vocab-col d-none" style="background: #fcfdff;"></td>
                            <td class="extra-vocab-col d-none" style="background: #fcfdff;"></td>
                            <td class="pe-2"></td>
                          </tr>
                        @endif
                      @empty
                        <!-- Nếu từ chưa có thuộc tính nào -->
                        <tr class="word-row my-vocab-row"
                            data-word-id="{{ $w->id }}"
                            data-search="{{ $searchBlob }}"
                            data-status="{{ $statusKey }}"
                            data-frequency="{{ $w->frequency_level ?: 'unset' }}"
                            data-pos=""
                            data-topics=""
                            data-refs=""
                            data-levels="{{ implode('|', $w->vocab_levels ?? []) }}"
                            onclick="window.location.href='{{ $detailUrl }}'"
                            style="cursor: pointer;">
                          <td class="ps-3 fw-bold text-primary sticky-word-col">{{ $w->word }}</td>
                          <td class="text-muted font-monospace">{{ $w->uk_phonetic }}</td>
                          <td class="text-muted font-monospace">{{ $w->us_phonetic }}</td>
                          <td colspan="5" class="text-muted italic text-center small">Chưa có thuộc tính phát triển nào.</td>
                          <td class="extra-vocab-col d-none text-center fw-semibold text-primary" style="background: #fcfdff;">
                            {{ $w->total_reviews_count ?? 0 }} lần
                          </td>
                          <td class="extra-vocab-col d-none text-center small text-secondary font-monospace" style="background: #fcfdff;">
                            {{ $w->first_learned_at ? $w->first_learned_at->format('d/m/Y') : '—' }}
                          </td>
                          <td class="extra-vocab-col d-none text-center small font-monospace" style="background: #fcfdff;">
                            @if($w->last_reviewed_at)
                              <span class="text-dark fw-semibold">{{ $w->last_reviewed_at->format('d/m/Y') }}</span>
                            @else
                              <span class="text-muted fst-italic">Chưa ôn</span>
                            @endif
                          </td>
                          <td class="extra-vocab-col d-none text-center" style="background: #fcfdff;">
                            <span class="badge rounded-pill px-2 py-1" style="{{ $warningBadgeStyle }} font-size: 11px;">
                              {{ $warningIcon }} {{ $w->review_warning_text }}
                            </span>
                          </td>
                          <td class="pe-2"></td>
                        </tr>
                      @endforelse
                    @endforeach

                    <!-- Empty filter result row -->
                    <tr id="myVocabEmptyFilterRow" class="d-none">
                      <td id="myVocabEmptyFilterCell" colspan="9" class="text-center py-4 text-muted">
                        Không tìm thấy từ vựng nào khớp với bộ lọc hiện tại.
                        <button type="button" id="clearFilterInlineBtn" class="btn btn-link btn-sm p-0 ms-1 fw-semibold">Xóa bộ lọc</button>
                      </td>
                    </tr>
                  </tbody>
                </table>
              </div>
            @endif
            <!-- End Bảng Từ vựng của tôi -->
          </div>
        </div>
        <!-- End Section 1 - Vocabulary -->
      </div>
    </div>
  </div>

  <!-- Modal Nhập Excel (Bootstrap 5) -->
  <div class="modal fade" id="importVocabModal" tabindex="-1" aria-labelledby="importVocabModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content border-0 shadow" style="border-radius: 16px;">
        <div class="modal-header border-bottom px-4 py-3">
          <h5 class="modal-title fw-bold text-dark" id="importVocabModalLabel">📥 Nhập Từ Vựng Từ Excel</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <form action="{{ route('vocabulary.import') }}" method="POST" enctype="multipart/form-data">
          @csrf
          <div class="modal-body px-4 py-3">
            <div class="p-3 rounded-3 mb-3 d-flex justify-content-between align-items-center flex-wrap gap-2"
                 style="background: #f0f9ff; border: 1px solid #bae6fd;">
              <div class="small text-dark">
                <strong>Chưa có file mẫu?</strong><br>
                <span class="text-muted">Tải file Excel mẫu có sẵn các cột chuẩn và ví dụ.</span>
              </div>
              <a href="{{ route('vocabulary.template') }}"
                 class="btn btn-sm btn-primary fw-semibold"
                 style="border-radius: 8px; font-size: 12.5px;">
                📄 Tải file mẫu (.xlsx)
              </a>
            </div>

            <div class="mb-3">
              <label for="vocabExcelFile" class="form-label fw-semibold small text-dark">
                Chọn file Excel (.xlsx) hoặc CSV (.csv) <span class="text-danger">*</span>
              </label>
              <input type="file"
                     class="form-control"
                     id="vocabExcelFile"
                     name="excel_file"
                     accept=".xlsx,.csv"
                     required
                     style="border-radius: 10px;">
              <div class="form-text small">Dung lượng tối đa 5MB.</div>
            </div>

            <div class="p-3 rounded-3 small text-muted" style="background: #f8fafc; border: 1px solid #e2e8f0; line-height: 1.55;">
              <strong class="text-dark d-block mb-1">💡 Lưu ý định dạng:</strong>
              <ul class="mb-0 ps-3">
                <li>Các cột hỗ trợ: <code>Word</code>, <code>UK Phonetic</code>, <code>US Phonetic</code>, <code>POS</code>, <code>Meaning</code>, <code>Example</code>, <code>Example Translation</code>, <code>Topic</code>, <code>Reference</code>, <code>Stage</code>.</li>
                <li>Một từ có nhiều nghĩa có thể ghi trên nhiều dòng (để trống cột <code>Word</code> ở dòng tiếp theo sẽ tự gộp vào từ phía trên).</li>
                <li>Từ trùng sẽ tự bỏ qua nét nghĩa đã có và gắn vào <strong>Từ vựng của tôi</strong>.</li>
              </ul>
            </div>
          </div>
          <div class="modal-footer border-top px-4 py-3">
            <button type="button" class="btn btn-light fw-semibold" data-bs-dismiss="modal" style="border-radius: 10px;">Đóng</button>
            <button type="submit" class="btn btn-primary fw-semibold px-4" style="border-radius: 10px;">📥 Bắt đầu nhập</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <script>
    document.addEventListener('DOMContentLoaded', function () {
      const searchInput = document.getElementById('myVocabSearch');
      const frequencySelect = document.getElementById('myVocabFrequencyFilter');
      const statusSelect = document.getElementById('myVocabStatusFilter');
      const posSelect = document.getElementById('myVocabPosFilter');
      const topicSelect = document.getElementById('myVocabTopicFilter');
      const refSelect = document.getElementById('myVocabRefFilter');
      const resetBtn = document.getElementById('resetMyVocabFilters');
      const clearInlineBtn = document.getElementById('clearFilterInlineBtn');
      const countBadge = document.getElementById('myVocabCountBadge');
      const emptyFilterRow = document.getElementById('myVocabEmptyFilterRow');
      const rows = Array.from(document.querySelectorAll('#myVocabTableBody .my-vocab-row'));
      const totalWords = document.querySelectorAll('#myVocabTableBody tr.word-row').length;
      const activeLevelBadge = document.getElementById('activeLevelBadge');
      const activeLevelBadgeText = document.getElementById('activeLevelBadgeText');
      const clearActiveLevelBadgeBtn = document.getElementById('clearActiveLevelBadgeBtn');
      const clearLevelFilterFromModal = document.getElementById('clearLevelFilterFromModal');
      const levelModalEl = document.getElementById('vocabLevelBreakdownModal');
      let activeLevelFilter = '';
      let activeLevelLabel = '';
      const expandedWordIds = new Set();

      function applyFilters() {
        const keyword = (searchInput?.value || '').trim().toLowerCase();
        const frequency = frequencySelect?.value || '';
        const status = statusSelect?.value || '';
        const pos = posSelect?.value || '';
        const topic = topicSelect?.value || '';
        const ref = refSelect?.value || '';

        const hasActiveFilter = !!(keyword || frequency || status || pos || topic || ref || activeLevelFilter);
        if (resetBtn) {
          resetBtn.classList.toggle('d-none', !hasActiveFilter);
        }
        if (activeLevelBadge && activeLevelBadgeText) {
          if (activeLevelFilter) {
            activeLevelBadgeText.textContent = 'Mức độ: ' + activeLevelLabel;
            activeLevelBadge.classList.remove('d-none');
            activeLevelBadge.classList.add('d-inline-flex');
          } else {
            activeLevelBadge.classList.add('d-none');
            activeLevelBadge.classList.remove('d-inline-flex');
          }
        }

        let visibleWords = 0;

        rows.forEach(function (row) {
          const searchBlob = row.dataset.search || '';
          const rowFrequency = row.dataset.frequency || 'unset';
          const rowStatus = row.dataset.status || '';
          const rowPos = (row.dataset.pos || '').split('|').filter(Boolean);
          const rowTopics = (row.dataset.topics || '').split('|').filter(Boolean);
          const rowRefs = (row.dataset.refs || '').split('|').filter(Boolean);
          const rowLevels = (row.dataset.levels || '').split('|').filter(Boolean);

          const matchKeyword = !keyword || searchBlob.includes(keyword);
          const matchFrequency = !frequency || rowFrequency === frequency;
          const matchStatus = !status || rowStatus === status;
          const matchPos = !pos || rowPos.includes(pos);
          const matchTopic = !topic || rowTopics.includes(topic);
          const matchRef = !ref || rowRefs.includes(ref);
          const matchLevel = !activeLevelFilter || rowLevels.includes(activeLevelFilter);

          const isMatch = matchKeyword && matchFrequency && matchStatus && matchPos && matchTopic && matchRef && matchLevel;
          if (row.classList.contains('pos-row')) {
            const wordId = row.dataset.wordId || '';
            row.classList.toggle('d-none', !(isMatch && expandedWordIds.has(wordId)));
          } else {
            row.classList.toggle('d-none', !isMatch);
            if (isMatch && row.classList.contains('word-row')) visibleWords++;
          }
        });

        if (countBadge) {
          countBadge.textContent = `Hiển thị ${visibleWords} / ${totalWords} từ`;
        }
        if (emptyFilterRow) {
          emptyFilterRow.classList.toggle('d-none', !(totalWords > 0 && visibleWords === 0));
        }
      }

      // Accordion đóng / mở các dòng nét nghĩa phụ của từng từ vựng
      document.querySelectorAll('.vocab-accordion-btn').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
          e.stopPropagation();
          const wordId = btn.dataset.wordId || '';
          const extraCount = btn.dataset.extraCount || '';
          if (!wordId) return;

          if (expandedWordIds.has(wordId)) {
            expandedWordIds.delete(wordId);
            btn.classList.remove('is-expanded');
            btn.setAttribute('aria-expanded', 'false');
            btn.title = 'Mở rộng thêm ' + extraCount + ' nét nghĩa';
          } else {
            expandedWordIds.add(wordId);
            btn.classList.add('is-expanded');
            btn.setAttribute('aria-expanded', 'true');
            btn.title = 'Thu gọn các nét nghĩa';
          }

          applyFilters();
        });
      });

      function resetAllFilters() {
        if (searchInput) searchInput.value = '';
        if (frequencySelect) frequencySelect.value = '';
        if (statusSelect) statusSelect.value = '';
        if (posSelect) posSelect.value = '';
        if (topicSelect) topicSelect.value = '';
        if (refSelect) refSelect.value = '';
        activeLevelFilter = '';
        activeLevelLabel = '';
        applyFilters();
      }

      document.querySelectorAll('.level-breakdown-item').forEach(function (item) {
        item.addEventListener('click', function () {
          activeLevelFilter = item.dataset.filterLevel || '';
          activeLevelLabel = item.dataset.filterLevelLabel || activeLevelFilter;
          applyFilters();
          if (levelModalEl && window.bootstrap) {
            const modalInstance = window.bootstrap.Modal.getInstance(levelModalEl) || new window.bootstrap.Modal(levelModalEl);
            modalInstance.hide();
          }
        });
      });

      if (clearActiveLevelBadgeBtn) {
        clearActiveLevelBadgeBtn.addEventListener('click', function () {
          activeLevelFilter = '';
          activeLevelLabel = '';
          applyFilters();
        });
      }

      if (clearLevelFilterFromModal) {
        clearLevelFilterFromModal.addEventListener('click', function () {
          activeLevelFilter = '';
          activeLevelLabel = '';
          applyFilters();
          if (levelModalEl && window.bootstrap) {
            const modalInstance = window.bootstrap.Modal.getInstance(levelModalEl);
            if (modalInstance) modalInstance.hide();
          }
        });
      }

      [searchInput, frequencySelect, statusSelect, posSelect, topicSelect, refSelect].forEach(function (el) {
        if (!el) return;
        el.addEventListener(el.tagName === 'INPUT' ? 'input' : 'change', applyFilters);
      });

      if (resetBtn) resetBtn.addEventListener('click', resetAllFilters);
      if (clearInlineBtn) clearInlineBtn.addEventListener('click', resetAllFilters);

      // Toggle expandable tracking columns (+ / − button)
      const toggleExtraColsBtn = document.getElementById('toggleExtraColsBtn');
      const extraCols = document.querySelectorAll('.extra-vocab-col');
      const emptyFilterCell = document.getElementById('myVocabEmptyFilterCell');
      let extraColsExpanded = false;

      if (toggleExtraColsBtn) {
        toggleExtraColsBtn.addEventListener('click', function () {
          extraColsExpanded = !extraColsExpanded;
          extraCols.forEach(function (el) {
            el.classList.toggle('d-none', !extraColsExpanded);
          });
          toggleExtraColsBtn.textContent = extraColsExpanded ? '−' : '+';
          toggleExtraColsBtn.title = extraColsExpanded
            ? 'Ẩn bớt cột theo dõi ôn tập'
            : 'Mở thêm cột theo dõi ôn tập';
          toggleExtraColsBtn.setAttribute('aria-expanded', extraColsExpanded ? 'true' : 'false');
          toggleExtraColsBtn.classList.toggle('btn-primary', extraColsExpanded);
          toggleExtraColsBtn.classList.toggle('btn-outline-primary', !extraColsExpanded);
          if (emptyFilterCell) {
            emptyFilterCell.setAttribute('colspan', extraColsExpanded ? '13' : '9');
          }
        });
      }

      // Filter monthly study & review time by year inside modal
      const vocabTimeYearFilter = document.getElementById('vocabTimeYearFilter');
      if (vocabTimeYearFilter) {
        vocabTimeYearFilter.addEventListener('change', function () {
          const selectedYear = vocabTimeYearFilter.value;
          document.querySelectorAll('#vocabMonthlyTimeList .vocab-month-time-row').forEach(function (row) {
            const match = !selectedYear || row.dataset.year === selectedYear;
            row.classList.toggle('d-none', !match);
          });
        });
      }

      // Pronunciation via Web Speech API
      document.querySelectorAll('.speak-word-btn').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
          e.stopPropagation();
          const word = btn.dataset.word;
          if (!word || !('speechSynthesis' in window)) return;
          window.speechSynthesis.cancel();
          const utterance = new SpeechSynthesisUtterance(word);
          utterance.lang = 'en-US';
          utterance.rate = 0.9;
          window.speechSynthesis.speak(utterance);
        });
      });
    });
  </script>
@endsection
