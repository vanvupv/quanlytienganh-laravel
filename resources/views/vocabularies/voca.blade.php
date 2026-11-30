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
    .vocab-table-scroll-wrap th.sticky-stt-col,
    .vocab-table-scroll-wrap td.sticky-stt-col {
      position: -webkit-sticky !important;
      position: sticky !important;
      left: 0 !important;
      width: 58px;
      min-width: 58px;
      max-width: 58px;
      z-index: 5 !important;
      background-color: #ffffff !important;
      background: #ffffff !important;
      border-right: 1px solid #e2e8f0 !important;
    }
    .vocab-table-scroll-wrap thead th.sticky-stt-col {
      z-index: 6 !important;
      background-color: #f8fafc !important;
      background: #f8fafc !important;
    }
    .vocab-table-scroll-wrap tbody tr:hover td.sticky-stt-col {
      background-color: #f1f5f9 !important;
      background: #f1f5f9 !important;
    }
    .vocab-table-scroll-wrap th.sticky-word-col,
    .vocab-table-scroll-wrap td.sticky-word-col {
      position: -webkit-sticky !important;
      position: sticky !important;
      left: 58px !important;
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
            @php
              $af = $activeFilters ?? [];
              $hasServerFilter = !empty($af['q']) || !empty($af['frequency']) || !empty($af['status']) || !empty($af['pos']) || !empty($af['topic']) || !empty($af['ref']) || !empty($af['level']);
              $levelNameMap = [
                'tacb' => 'TACB',
                'toeic' => 'TOEIC',
                'ielts' => 'IELTS',
                'specialized' => 'TA Chuyên ngành',
                'other' => 'Khác / Chưa phân loại',
              ];
            @endphp
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
              <div class="d-flex align-items-center gap-2 flex-wrap">
                <h3 class="mb-0 fw-bold text-dark" style="font-size: 19px;">
                  📘 Danh sách từ vựng của tôi
                </h3>
                <span id="myVocabCountBadge" class="badge rounded-pill"
                      style="background: #eff6ff; color: #1d4ed8; font-size: 12px; padding: 6px 12px;">
                  @if($myWords->total() > 0)
                    Hiển thị {{ number_format($myWords->firstItem()) }}–{{ number_format($myWords->lastItem()) }} / {{ number_format($myWords->total()) }} từ
                  @else
                    Hiển thị 0 / {{ number_format($myVocabStats['totalLearned'] ?? 0) }} từ
                  @endif
                </span>
                @if(!empty($af['level']))
                  <span id="activeLevelBadge" class="badge rounded-pill d-inline-flex align-items-center gap-1"
                        style="background: #f5f3ff; color: #6d28d9; border: 1px solid #ddd6fe; font-size: 12px; padding: 5px 10px;">
                    <span>Mức độ: {{ $levelNameMap[$af['level']] ?? $af['level'] }}</span>
                    <button type="button" id="clearActiveLevelBadgeBtn" class="btn-close ms-1" style="font-size: 9px;" aria-label="Bỏ lọc mức độ"></button>
                  </span>
                @endif
              </div>
              @if($hasServerFilter)
                <a href="{{ route('vocabulary.index') }}" class="btn btn-sm btn-outline-secondary" style="border-radius: 8px; font-size: 12.5px;">
                  ✕ Xóa bộ lọc
                </a>
              @endif
            </div>

            <!-- Search & Filters (Server-side GET Form) -->
            <form id="myVocabFilterForm" action="{{ route('vocabulary.index') }}" method="GET" class="p-3 rounded-3 mb-3" style="background: #f8fafc; border: 1px solid #e2e8f0;">
              <input type="hidden" name="level" id="myVocabLevelHidden" value="{{ $af['level'] ?? '' }}">
              <input type="hidden" name="per_page" id="myVocabPerPageHidden" value="{{ $af['per_page'] ?? 50 }}">
              <div class="row g-2 align-items-center">
                <div class="col-12 col-md-3">
                  <div class="input-group input-group-sm">
                    <input type="text" name="q" id="myVocabSearch" value="{{ $af['q'] ?? '' }}" class="form-control form-control-sm"
                           placeholder="🔍 Tìm từ, nghĩa, ví dụ..."
                           style="border-radius: 8px 0 0 8px; padding: 8px 10px; font-size: 13px; border-color: #cbd5e1;">
                    <button type="submit" class="btn btn-primary btn-sm px-3 fw-semibold" style="border-radius: 0 8px 8px 0;">Tìm</button>
                  </div>
                </div>
                <div class="col-6 col-md-2">
                  <select name="frequency" id="myVocabFrequencyFilter" class="form-select form-select-sm vocab-auto-submit" style="border-radius: 8px; padding: 8px 10px; font-size: 13px; border-color: #cbd5e1;">
                    <option value="">Tất cả độ thông dụng</option>
                    <option value="very_common" {{ ($af['frequency'] ?? '') === 'very_common' ? 'selected' : '' }}>🔥 Rất thông dụng</option>
                    <option value="common" {{ ($af['frequency'] ?? '') === 'common' ? 'selected' : '' }}>⭐ Thông dụng</option>
                    <option value="specialized" {{ ($af['frequency'] ?? '') === 'specialized' ? 'selected' : '' }}>📌 Chuyên ngành / TB</option>
                    <option value="rare" {{ ($af['frequency'] ?? '') === 'rare' ? 'selected' : '' }}>👁️ Ít gặp / Chỉ cần biết</option>
                    <option value="unset" {{ ($af['frequency'] ?? '') === 'unset' ? 'selected' : '' }}>— Chưa phân loại</option>
                  </select>
                </div>
                <div class="col-6 col-md-2">
                  <select name="status" id="myVocabStatusFilter" class="form-select form-select-sm vocab-auto-submit" style="border-radius: 8px; padding: 8px 10px; font-size: 13px; border-color: #cbd5e1;">
                    <option value="">Tất cả trạng thái</option>
                    <option value="mastered" {{ ($af['status'] ?? '') === 'mastered' ? 'selected' : '' }}>✅ Đã thành thạo</option>
                    <option value="failed" {{ ($af['status'] ?? '') === 'failed' ? 'selected' : '' }}>⚠️ Chưa đạt</option>
                    <option value="unreviewed" {{ ($af['status'] ?? '') === 'unreviewed' ? 'selected' : '' }}>⏳ Chưa ôn tập</option>
                  </select>
                </div>
                <div class="col-4 col-md-1">
                  <select name="pos" id="myVocabPosFilter" class="form-select form-select-sm vocab-auto-submit" style="border-radius: 8px; padding: 8px 8px; font-size: 13px; border-color: #cbd5e1;" title="Lọc theo loại từ">
                    <option value="">Loại từ</option>
                    @foreach($filterOptions['partsOfSpeech'] as $pos)
                      <option value="{{ $pos }}" {{ ($af['pos'] ?? '') === $pos ? 'selected' : '' }}>{{ $pos }}</option>
                    @endforeach
                  </select>
                </div>
                <div class="col-4 col-md-2">
                  <select name="topic" id="myVocabTopicFilter" class="form-select form-select-sm vocab-auto-submit" style="border-radius: 8px; padding: 8px 10px; font-size: 13px; border-color: #cbd5e1;">
                    <option value="">Tất cả chủ đề</option>
                    @foreach($filterOptions['topics'] as $topic)
                      <option value="{{ $topic }}" {{ ($af['topic'] ?? '') === $topic ? 'selected' : '' }}>{{ $topic }}</option>
                    @endforeach
                  </select>
                </div>
                <div class="col-4 col-md-2">
                  <select name="ref" id="myVocabRefFilter" class="form-select form-select-sm vocab-auto-submit" style="border-radius: 8px; padding: 8px 10px; font-size: 13px; border-color: #cbd5e1;">
                    <option value="">Tất cả tài liệu</option>
                    @foreach($filterOptions['references'] as $ref)
                      <option value="{{ $ref }}" {{ ($af['ref'] ?? '') === $ref ? 'selected' : '' }}>{{ $ref }}</option>
                    @endforeach
                  </select>
                </div>
              </div>
            </form>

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
                      <th class="text-center sticky-stt-col" style="width: 58px; min-width: 58px; max-width: 58px;">STT<br><small class="text-muted">#</small></th>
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
                        $rowStt = ($myWords->firstItem() ?? 1) + $loop->index;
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
                            <td class="text-center text-muted fw-semibold font-monospace sticky-stt-col" style="font-size: 12.5px;">{{ number_format($rowStt) }}</td>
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
                                @if(($w->srs_attempts_count ?? 0) > 0)
                                  <span class="badge rounded-pill"
                                        title="Đã vào vòng lặp Spaced Repetition ({{ $w->srs_attempts_count }} lượt ôn) — ưu tiên các từ chưa có nhãn này để tránh ôn thừa"
                                        style="background: #faf5ff; color: #7e22ce; border: 1px solid #d8b4fe; font-size: 9.5px; font-weight: 700; padding: 2px 6px !important;">
                                    🧠 SRS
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
                            <td style="font-weight: 600; color: #0f172a;">{{ $prop->meaning }}</td>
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
                            <td class="sticky-stt-col"></td>
                            <td class="sticky-word-col"></td>
                            <td></td>
                            <td></td>
                            <td class="fw-semibold text-secondary">{{ $prop->part_of_speech }}</td>
                            <td style="font-weight: 600; color: #0f172a;">{{ $prop->meaning }}</td>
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
                          <td class="text-center text-muted fw-semibold font-monospace sticky-stt-col" style="font-size: 12.5px;">{{ number_format($rowStt) }}</td>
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
                      <td id="myVocabEmptyFilterCell" colspan="10" class="text-center py-4 text-muted">
                        Không tìm thấy từ vựng nào khớp với bộ lọc hiện tại.
                        <button type="button" id="clearFilterInlineBtn" class="btn btn-link btn-sm p-0 ms-1 fw-semibold">Xóa bộ lọc</button>
                      </td>
                    </tr>
                  </tbody>
                </table>
              </div>

              <!-- Phân trang phía máy chủ: 2 chế độ (Phân trang số / Xem thêm) -->
              @php
                $curP = $myWords->currentPage();
                $lastP = $myWords->lastPage();
                $startP = max(1, $curP - 2);
                $endP = min($lastP, $curP + 2);
                $perPageNum = (int) ($af['per_page'] ?? 50);
                $remainingCount = max(0, $myWords->total() - ($myWords->lastItem() ?? 0));
              @endphp
              <div id="myVocabPaginationBar" class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3 pt-3 border-top">
                <div class="d-flex align-items-center gap-2 small text-muted flex-wrap">
                  <span id="myVocabPageSummaryText"
                        data-first="{{ $myWords->firstItem() ?? 0 }}"
                        data-last="{{ $myWords->lastItem() ?? 0 }}"
                        data-total="{{ $myWords->total() }}"
                        data-cur-page="{{ $curP }}"
                        data-last-page="{{ $lastP }}"
                        data-per-page="{{ $perPageNum }}">
                    Đang xem <strong>{{ number_format($myWords->firstItem() ?? 0) }}–{{ number_format($myWords->lastItem() ?? 0) }}</strong>
                    / <strong>{{ number_format($myWords->total()) }}</strong> từ
                    (Trang {{ $curP }} / {{ $lastP }})
                  </span>
                  <select id="myVocabPageSizeSelect" class="form-select form-select-sm" style="width: auto; border-radius: 8px; font-size: 12.5px;">
                    @foreach([25, 50, 100, 200, 500, 1000] as $ps)
                      <option value="{{ $ps }}" {{ $perPageNum === $ps ? 'selected' : '' }}>{{ number_format($ps) }} từ / trang</option>
                    @endforeach
                  </select>

                  <!-- Chuyển đổi 2 kiểu phân trang -->
                  <div class="btn-group btn-group-sm" role="group" aria-label="Kiểu phân trang">
                    <button type="button"
                            id="pagingModeNumberedBtn"
                            class="btn btn-sm fw-semibold px-2"
                            title="Hiển thị phân trang theo số trang"
                            style="border-radius: 8px 0 0 8px; font-size: 12px;">
                      📄 Phân trang
                    </button>
                    <button type="button"
                            id="pagingModeLoadMoreBtn"
                            class="btn btn-sm fw-semibold px-2"
                            title="Bấm Xem thêm để nối tiếp dữ liệu vào bảng"
                            style="border-radius: 0 8px 8px 0; font-size: 12px;">
                      ⬇️ Xem thêm
                    </button>
                  </div>
                </div>

                <!-- Kiểu 1: Phân trang số trang -->
                <div id="myVocabNumberedControls" class="d-flex align-items-center gap-1 flex-wrap">
                  @if($myWords->onFirstPage())
                    <span class="btn btn-sm disabled px-3" style="border-radius: 8px; font-size: 12.5px; background: #f8fafc !important; color: #94a3b8 !important; border: 1px solid #e2e8f0 !important;">← Trước</span>
                  @else
                    <a href="{{ $myWords->previousPageUrl() }}" class="btn btn-sm fw-semibold px-3" style="border-radius: 8px; font-size: 12.5px; background: #ffffff !important; color: #334155 !important; border: 1px solid #cbd5e1 !important;">← Trước</a>
                  @endif

                  @if($startP > 1)
                    <a href="{{ $myWords->url(1) }}" class="btn btn-sm px-2" style="border-radius: 8px; font-size: 12.5px; background: #ffffff !important; color: #334155 !important; border: 1px solid #cbd5e1 !important;">1</a>
                    @if($startP > 2) <span class="px-1 text-muted">…</span> @endif
                  @endif
                  @for($p = $startP; $p <= $endP; $p++)
                    @if($p === $curP)
                      <span class="btn btn-sm btn-primary fw-bold px-2" style="border-radius: 8px; font-size: 12.5px;">{{ $p }}</span>
                    @else
                      <a href="{{ $myWords->url($p) }}" class="btn btn-sm px-2" style="border-radius: 8px; font-size: 12.5px; background: #ffffff !important; color: #334155 !important; border: 1px solid #cbd5e1 !important;">{{ $p }}</a>
                    @endif
                  @endfor
                  @if($endP < $lastP)
                    @if($endP < $lastP - 1) <span class="px-1 text-muted">…</span> @endif
                    <a href="{{ $myWords->url($lastP) }}" class="btn btn-sm px-2" style="border-radius: 8px; font-size: 12.5px; background: #ffffff !important; color: #334155 !important; border: 1px solid #cbd5e1 !important;">{{ $lastP }}</a>
                  @endif

                  @if($myWords->hasMorePages())
                    <a href="{{ $myWords->nextPageUrl() }}" class="btn btn-sm fw-semibold px-3" style="border-radius: 8px; font-size: 12.5px; background: #ffffff !important; color: #334155 !important; border: 1px solid #cbd5e1 !important;">Sau →</a>
                  @else
                    <span class="btn btn-sm disabled px-3" style="border-radius: 8px; font-size: 12.5px; background: #f8fafc !important; color: #94a3b8 !important; border: 1px solid #e2e8f0 !important;">Sau →</span>
                  @endif
                </div>

                <!-- Kiểu 2: Nút Xem thêm (AJAX Load More) -->
                <div id="myVocabLoadMoreControls" class="d-none">
                  @if($myWords->hasMorePages())
                    <button type="button"
                            id="myVocabLoadMoreBtn"
                            data-next-url="{{ $myWords->nextPageUrl() }}"
                            class="btn btn-sm btn-primary fw-semibold px-4"
                            style="border-radius: 8px; font-size: 13px;">
                      ⬇️ Xem thêm +{{ number_format(min($perPageNum, $remainingCount)) }} từ (còn {{ number_format($remainingCount) }} từ)
                    </button>
                  @else
                    <span class="badge rounded-pill px-3 py-2" style="background: #dcfce7; color: #166534; font-size: 12px;">
                      ✅ Đã hiển thị toàn bộ danh sách
                    </span>
                  @endif
                </div>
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
      const filterForm = document.getElementById('myVocabFilterForm');
      const levelHiddenInput = document.getElementById('myVocabLevelHidden');
      const perPageHiddenInput = document.getElementById('myVocabPerPageHidden');
      const pageSizeSelect = document.getElementById('myVocabPageSizeSelect');
      const clearActiveLevelBadgeBtn = document.getElementById('clearActiveLevelBadgeBtn');
      const clearLevelFilterFromModal = document.getElementById('clearLevelFilterFromModal');
      const expandedWordIds = new Set();

      // Auto-submit server-side filter form on dropdown change
      document.querySelectorAll('.vocab-auto-submit').forEach(function (el) {
        el.addEventListener('change', function () {
          if (filterForm) filterForm.submit();
        });
      });

      if (pageSizeSelect) {
        pageSizeSelect.addEventListener('change', function () {
          if (perPageHiddenInput) perPageHiddenInput.value = pageSizeSelect.value;
          if (filterForm) filterForm.submit();
        });
      }

      // Accordion đóng / mở các dòng nét nghĩa phụ (dùng event delegation để hỗ trợ cả các dòng mới nối từ nút Xem thêm)
      const tableBody = document.getElementById('myVocabTableBody');
      if (tableBody) {
        tableBody.addEventListener('click', function (e) {
          const btn = e.target.closest('.vocab-accordion-btn');
          if (!btn) return;
          e.stopPropagation();
          const wordId = btn.dataset.wordId || '';
          const extraCount = btn.dataset.extraCount || '';
          if (!wordId) return;

          const isNowExpanded = !expandedWordIds.has(wordId);
          if (isNowExpanded) {
            expandedWordIds.add(wordId);
            btn.classList.add('is-expanded');
            btn.setAttribute('aria-expanded', 'true');
            btn.title = 'Thu gọn các nét nghĩa';
          } else {
            expandedWordIds.delete(wordId);
            btn.classList.remove('is-expanded');
            btn.setAttribute('aria-expanded', 'false');
            btn.title = 'Mở rộng thêm ' + extraCount + ' nét nghĩa';
          }

          tableBody.querySelectorAll('tr.pos-row[data-word-id="' + wordId + '"]').forEach(function (subRow) {
            subRow.classList.toggle('d-none', !isNowExpanded);
          });
        });
      }

      document.querySelectorAll('.level-breakdown-item').forEach(function (item) {
        item.addEventListener('click', function () {
          if (levelHiddenInput) levelHiddenInput.value = item.dataset.filterLevel || '';
          if (filterForm) filterForm.submit();
        });
      });

      if (clearActiveLevelBadgeBtn) {
        clearActiveLevelBadgeBtn.addEventListener('click', function () {
          if (levelHiddenInput) levelHiddenInput.value = '';
          if (filterForm) filterForm.submit();
        });
      }

      if (clearLevelFilterFromModal) {
        clearLevelFilterFromModal.addEventListener('click', function () {
          if (levelHiddenInput) levelHiddenInput.value = '';
          if (filterForm) filterForm.submit();
        });
      }

      // Toggle expandable tracking columns (+ / − button)
      const toggleExtraColsBtn = document.getElementById('toggleExtraColsBtn');
      const emptyFilterCell = document.getElementById('myVocabEmptyFilterCell');
      let extraColsExpanded = false;

      if (toggleExtraColsBtn) {
        toggleExtraColsBtn.addEventListener('click', function () {
          extraColsExpanded = !extraColsExpanded;
          document.querySelectorAll('.extra-vocab-col').forEach(function (el) {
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
            emptyFilterCell.setAttribute('colspan', extraColsExpanded ? '14' : '10');
          }
        });
      }

      // 2-Mode Pagination Switcher: Phân trang số vs Xem thêm (AJAX Load More)
      const modeNumberedBtn = document.getElementById('pagingModeNumberedBtn');
      const modeLoadMoreBtn = document.getElementById('pagingModeLoadMoreBtn');
      const numberedControls = document.getElementById('myVocabNumberedControls');
      const loadMoreControls = document.getElementById('myVocabLoadMoreControls');
      const loadMoreBtn = document.getElementById('myVocabLoadMoreBtn');
      const summaryTextEl = document.getElementById('myVocabPageSummaryText');
      const topCountBadge = document.getElementById('myVocabCountBadge');
      const emptyFilterRowEl = document.getElementById('myVocabEmptyFilterRow');

      function applyPagingMode(mode) {
        const isLoadMore = (mode === 'load_more');
        if (numberedControls) numberedControls.classList.toggle('d-none', isLoadMore);
        if (loadMoreControls) loadMoreControls.classList.toggle('d-none', !isLoadMore);

        if (modeNumberedBtn) {
          modeNumberedBtn.style.setProperty('background', !isLoadMore ? '#2563eb' : '#ffffff', 'important');
          modeNumberedBtn.style.setProperty('color', !isLoadMore ? '#ffffff' : '#334155', 'important');
          modeNumberedBtn.style.setProperty('border', '1px solid ' + (!isLoadMore ? '#2563eb' : '#cbd5e1'), 'important');
        }
        if (modeLoadMoreBtn) {
          modeLoadMoreBtn.style.setProperty('background', isLoadMore ? '#2563eb' : '#ffffff', 'important');
          modeLoadMoreBtn.style.setProperty('color', isLoadMore ? '#ffffff' : '#334155', 'important');
          modeLoadMoreBtn.style.setProperty('border', '1px solid ' + (isLoadMore ? '#2563eb' : '#cbd5e1'), 'important');
        }
        try { localStorage.setItem('myVocabPagingMode', mode); } catch (e) {}
      }

      const savedPagingMode = (function () {
        try { return localStorage.getItem('myVocabPagingMode') || 'numbered'; } catch (e) { return 'numbered'; }
      })();
      applyPagingMode(savedPagingMode);

      if (modeNumberedBtn) {
        modeNumberedBtn.addEventListener('click', function () { applyPagingMode('numbered'); });
      }
      if (modeLoadMoreBtn) {
        modeLoadMoreBtn.addEventListener('click', function () { applyPagingMode('load_more'); });
      }

      if (loadMoreBtn && tableBody) {
        loadMoreBtn.addEventListener('click', async function () {
          const nextUrl = loadMoreBtn.dataset.nextUrl || '';
          if (!nextUrl) return;

          loadMoreBtn.disabled = true;
          const prevText = loadMoreBtn.textContent;
          loadMoreBtn.textContent = '⏳ Đang tải thêm từ vựng...';

          try {
            const res = await fetch(nextUrl, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
            if (!res.ok) throw new Error('HTTP ' + res.status);
            const htmlText = await res.text();
            const doc = new DOMParser().parseFromString(htmlText, 'text/html');

            const newRows = doc.querySelectorAll('#myVocabTableBody tr.my-vocab-row');
            newRows.forEach(function (tr) {
              // Sync expandable tracking columns state on newly appended rows
              tr.querySelectorAll('.extra-vocab-col').forEach(function (td) {
                td.classList.toggle('d-none', !extraColsExpanded);
              });
              if (emptyFilterRowEl) {
                tableBody.insertBefore(tr, emptyFilterRowEl);
              } else {
                tableBody.appendChild(tr);
              }
            });

            // Read updated pagination state from fetched page
            const fetchedSummary = doc.getElementById('myVocabPageSummaryText');
            const fetchedLoadMore = doc.getElementById('myVocabLoadMoreBtn');

            const firstItem = summaryTextEl ? Number(summaryTextEl.dataset.first || 1) : 1;
            const newLastItem = fetchedSummary ? Number(fetchedSummary.dataset.last || 0) : 0;
            const totalItems = fetchedSummary ? Number(fetchedSummary.dataset.total || 0) : 0;
            const perPage = fetchedSummary ? Number(fetchedSummary.dataset.perPage || 50) : 50;
            const remaining = Math.max(0, totalItems - newLastItem);

            if (summaryTextEl && newLastItem > 0) {
              summaryTextEl.dataset.last = String(newLastItem);
              summaryTextEl.innerHTML =
                'Đang xem <strong>' + firstItem.toLocaleString('vi-VN') + '–' + newLastItem.toLocaleString('vi-VN') + '</strong>' +
                ' / <strong>' + totalItems.toLocaleString('vi-VN') + '</strong> từ';
            }
            if (topCountBadge && newLastItem > 0) {
              topCountBadge.textContent = 'Hiển thị ' + firstItem.toLocaleString('vi-VN') + '–' + newLastItem.toLocaleString('vi-VN') + ' / ' + totalItems.toLocaleString('vi-VN') + ' từ';
            }

            if (fetchedLoadMore && fetchedLoadMore.dataset.nextUrl) {
              loadMoreBtn.dataset.nextUrl = fetchedLoadMore.dataset.nextUrl;
              loadMoreBtn.textContent = '⬇️ Xem thêm +' + Math.min(perPage, remaining).toLocaleString('vi-VN') + ' từ (còn ' + remaining.toLocaleString('vi-VN') + ' từ)';
              loadMoreBtn.disabled = false;
            } else {
              loadMoreControls.innerHTML = '<span class="badge rounded-pill px-3 py-2" style="background: #dcfce7; color: #166534; font-size: 12px;">✅ Đã hiển thị toàn bộ danh sách</span>';
            }
          } catch (err) {
            loadMoreBtn.textContent = prevText;
            loadMoreBtn.disabled = false;
            alert('Không thể tải thêm từ vựng. Vui lòng thử lại.');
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
