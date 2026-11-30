@extends('grammars.grammar')

@section('title', 'Đánh giá định kỳ Ngữ pháp (Tuần / Tháng)')

@section('content_grammar')
  <style>
    .periodic-wrap {
      font-family: 'Outfit', 'Inter', sans-serif;
      text-align: left;
    }
    .periodic-wrap h1,
    .periodic-wrap h2,
    .periodic-wrap h3,
    .periodic-wrap h4,
    .periodic-wrap h5 {
      text-align: left !important;
    }
    .periodic-card {
      border: 1px solid #e2e8f0;
      border-radius: 16px;
      background: #ffffff;
      box-shadow: 0 2px 8px rgba(15, 23, 42, 0.03);
    }
    .period-choice-card {
      border: 1.5px solid #e2e8f0;
      border-radius: 12px;
      padding: 14px 16px;
      background: #ffffff;
      cursor: pointer;
      transition: all 0.16s ease;
    }
    .period-choice-card:hover {
      border-color: #93c5fd;
      background: #f8fafc;
    }
    .period-choice-card.is-selected {
      border-color: #2563eb;
      background: #eff6ff;
      box-shadow: 0 2px 10px rgba(37, 99, 235, 0.1);
    }
    .periodic-table {
      width: 100%;
      margin-bottom: 0;
      border-collapse: collapse;
    }
    .periodic-table thead th {
      background: #f8fafc;
      color: #64748b;
      font-size: 11.5px;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.4px;
      padding: 12px 16px;
      border-bottom: 1px solid #e2e8f0;
      white-space: nowrap;
    }
    .periodic-table tbody td {
      padding: 13px 16px;
      border-bottom: 1px solid #f1f5f9;
      vertical-align: middle;
      font-size: 13.5px;
    }
    .periodic-table tbody tr:last-child td {
      border-bottom: none;
    }
    .periodic-table tbody tr:hover {
      background: #f8fafc;
    }
    .lesson-pick-item {
      border: 1px solid #e2e8f0;
      border-radius: 10px;
      padding: 8px 12px;
      background: #ffffff;
      display: flex;
      align-items: center;
      gap: 8px;
      cursor: pointer;
      font-size: 13px;
    }
    .lesson-pick-item:hover {
      border-color: #93c5fd;
      background: #eff6ff;
    }
  </style>

  <div class="p-0 periodic-wrap">
    <!-- Header Banner -->
    <div class="mb-4 p-4 rounded-4 bg-white d-flex justify-content-between align-items-center flex-wrap gap-3"
         style="border: 1px solid #e2e8f0; box-shadow: 0 4px 6px -1px rgba(15, 23, 42, 0.04);">
      <div>
        <div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
          <span class="badge rounded-pill px-3 py-1 fw-semibold" style="background: #f3e8ff; color: #7e22ce; font-size: 12px;">
            ĐÁNH GIÁ ĐỊNH KỲ NGỮ PHÁP
          </span>
          <span class="badge rounded-pill px-2.5 py-1 fw-semibold" style="background: #f1f5f9; color: #475569; font-size: 11.5px;">
            Tuần / Tháng · Độc lập với Đề thi
          </span>
        </div>
        <h1 class="fw-bold text-dark mb-1" style="font-size: 28px; letter-spacing: -0.5px;">🎯 Đánh Giá Định Kỳ (Tuần / Tháng)</h1>
        <p class="text-muted mb-0" style="font-size: 14.5px;">
          Tổ chức buổi kiểm tra tổng hợp độ nặng cao theo tuần hoặc tháng (không mở tài liệu, trộn nhiều bài ngữ pháp) để đo năng lực thật và lọc ra bài còn yếu.
        </p>
      </div>
      <div>
        <a href="#createPeriodicSection"
           class="btn btn-primary fw-semibold px-3.5 py-2 d-inline-flex align-items-center gap-2 shadow-sm text-decoration-none"
           style="border-radius: 10px; font-size: 13.5px; color: #ffffff !important;">
          🚀 Tạo buổi đánh giá mới
        </a>
      </div>
    </div>

    <!-- Alerts -->
    @if(session('success'))
      <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-4" role="alert" style="border-radius: 12px; background-color: #ecfdf5; color: #065f46;">
        <strong>🎉 Thành công!</strong> {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>
    @endif
    @if(session('error'))
      <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-4" role="alert" style="border-radius: 12px; background-color: #fef2f2; color: #991b1b;">
        <strong>⚠️ Lưu ý!</strong> {{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>
    @endif

    <!-- 4 Summary Cards -->
    <div class="row g-3 mb-4">
      <div class="col-6 col-lg-3">
        <div class="p-3 p-md-4 rounded-4 bg-white h-100 d-flex align-items-center gap-3"
             style="border: 1px solid #e2e8f0; box-shadow: 0 2px 6px rgba(15, 23, 42, 0.03);">
          <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
               style="width: 48px; height: 48px; background: rgba(124, 58, 237, 0.12); color: #7c3aed; font-size: 20px;">
            🗓️
          </div>
          <div style="min-width: 0;">
            <span class="text-muted small fw-semibold d-block">Tổng buổi đánh giá</span>
            <h4 class="fw-bold mb-0 text-dark" style="font-size: 21px;">
              {{ $summary['totalCount'] }} buổi
            </h4>
            <small class="text-muted" style="font-size: 11px;">{{ $summary['weeklyCount'] }} tuần · {{ $summary['monthlyCount'] }} tháng</small>
          </div>
        </div>
      </div>

      <div class="col-6 col-lg-3">
        <div class="p-3 p-md-4 rounded-4 bg-white h-100 d-flex align-items-center gap-3"
             style="border: 1px solid #e2e8f0; box-shadow: 0 2px 6px rgba(15, 23, 42, 0.03);">
          <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
               style="width: 48px; height: 48px; background: rgba(37, 99, 235, 0.1); color: #2563eb; font-size: 20px;">
            📊
          </div>
          <div style="min-width: 0;">
            <span class="text-muted small fw-semibold d-block">Điểm trung bình</span>
            <h4 class="fw-bold mb-0 text-primary" style="font-size: 21px;">{{ $summary['avgScore'] }}/100đ</h4>
            <small class="text-muted" style="font-size: 11px;">Mốc đạt chuẩn ≥ 80đ</small>
          </div>
        </div>
      </div>

      <div class="col-6 col-lg-3">
        <div class="p-3 p-md-4 rounded-4 bg-white h-100 d-flex align-items-center gap-3"
             style="border: 1px solid #e2e8f0; box-shadow: 0 2px 6px rgba(15, 23, 42, 0.03);">
          <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
               style="width: 48px; height: 48px; background: rgba(16, 185, 129, 0.12); color: #059669; font-size: 20px;">
            🏆
          </div>
          <div style="min-width: 0;">
            <span class="text-muted small fw-semibold d-block">Tỷ lệ đạt</span>
            <h4 class="fw-bold mb-0 text-success" style="font-size: 21px;">
              {{ $summary['passRate'] }}%
            </h4>
            <small class="text-muted" style="font-size: 11px;">{{ $summary['passedCount'] }}/{{ $summary['totalCount'] }} buổi đạt</small>
          </div>
        </div>
      </div>

      <div class="col-6 col-lg-3">
        <div class="p-3 p-md-4 rounded-4 bg-white h-100 d-flex align-items-center gap-3"
             style="border: 1px solid #e2e8f0; box-shadow: 0 2px 6px rgba(15, 23, 42, 0.03);">
          <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
               style="width: 48px; height: 48px; background: rgba(245, 158, 11, 0.12); color: #d97706; font-size: 20px;">
            ⏰
          </div>
          <div style="min-width: 0;">
            <span class="text-muted small fw-semibold d-block">Lần đánh giá gần nhất</span>
            @if($summary['latestAssessment'])
              <h4 class="fw-bold mb-0 text-dark" style="font-size: 18px;">
                {{ $summary['latestAssessment']->completed_at?->format('d/m/Y') ?? '—' }}
              </h4>
              <small class="{{ ($summary['daysSinceLast'] ?? 0) >= 7 ? 'text-danger fw-semibold' : 'text-muted' }}" style="font-size: 11px;">
                {{ ($summary['daysSinceLast'] ?? 0) === 0 ? 'Hôm nay' : ($summary['daysSinceLast'] . ' ngày trước') }}
              </small>
            @else
              <h4 class="fw-bold mb-0 text-muted" style="font-size: 18px;">Chưa có</h4>
              <small class="text-warning fw-semibold" style="font-size: 11px;">Nên làm 1 lần/tuần</small>
            @endif
          </div>
        </div>
      </div>
    </div>

    <!-- Section: Tạo buổi Đánh giá định kỳ mới -->
    <div id="createPeriodicSection" class="periodic-card p-4 mb-4">
      <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3 pb-2 border-bottom">
        <div>
          <h2 class="fw-bold text-dark mb-0" style="font-size: 18px;">⚡ Khởi Tạo Buổi Đánh Giá Định Kỳ</h2>
          <small class="text-muted">Chọn chu kỳ (Tuần / Tháng) và phạm vi bài ngữ pháp để bắt đầu bài kiểm tra tổng hợp có bấm giờ.</small>
        </div>
      </div>

      <form action="{{ route('grammar.periodic.start') }}" method="POST" id="periodicStartForm">
        @csrf
        <input type="hidden" name="period_type" id="inputPeriodType" value="weekly">

        <!-- Step 1: Chọn chu kỳ -->
        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <div class="period-choice-card is-selected" data-period-choice="weekly">
              <div class="d-flex align-items-center justify-content-between mb-1">
                <span class="fw-bold text-dark" style="font-size: 15px;">📅 Đánh giá theo Tuần</span>
                <span class="badge rounded-pill" style="background: #dbeafe; color: #1d4ed8; font-size: 11px;">1 lần / tuần</span>
              </div>
              <p class="text-muted small mb-0">
                Kiểm tra lại các bài ngữ pháp đang học / mới học trong tuần. Thời lượng gọn (15–30 phút).
              </p>
            </div>
          </div>
          <div class="col-md-6">
            <div class="period-choice-card" data-period-choice="monthly">
              <div class="d-flex align-items-center justify-content-between mb-1">
                <span class="fw-bold text-dark" style="font-size: 15px;">🗓️ Đánh giá theo Tháng</span>
                <span class="badge rounded-pill" style="background: #f3e8ff; color: #7e22ce; font-size: 11px;">1 lần / tháng</span>
              </div>
              <p class="text-muted small mb-0">
                Tổng kiểm tra toàn bộ các bài đã học hoặc trọn 1 Giai đoạn. Độ nặng cao (30–60 phút) để chốt kiến thức.
              </p>
            </div>
          </div>
        </div>

        <!-- Step 2: Cấu hình buổi đánh giá -->
        <div class="row g-3 align-items-end mb-3">
          <div class="col-md-4">
            <label for="periodicTitle" class="form-label small fw-bold text-secondary mb-1">Tên buổi đánh giá</label>
            <input type="text"
                   name="title"
                   id="periodicTitle"
                   class="form-control"
                   value="{{ $defaultWeeklyTitle }}"
                   style="border-radius: 10px; font-size: 13.5px;">
          </div>

          <div class="col-md-4">
            <label for="periodicScope" class="form-label small fw-bold text-secondary mb-1">Phạm vi bài ngữ pháp</label>
            <select name="scope_type" id="periodicScope" class="form-select" style="border-radius: 10px; font-size: 13.5px;">
              <option value="studied">Tất cả bài đã học / đang học ({{ $summary['studiedCount'] }} bài)</option>
              <option value="category">Toàn bộ một Giai đoạn</option>
              <option value="custom">Tự chọn danh sách bài học</option>
            </select>
          </div>

          <div class="col-6 col-md-2">
            <label for="periodicPassingScore" class="form-label small fw-bold text-secondary mb-1">Ngưỡng đạt (%)</label>
            <input type="number"
                   name="passing_score"
                   id="periodicPassingScore"
                   class="form-control"
                   value="80"
                   min="50"
                   max="100"
                   style="border-radius: 10px; font-size: 13.5px;">
          </div>

          <div class="col-6 col-md-2">
            <button type="submit" class="btn btn-primary fw-bold w-100 py-2 shadow-sm" style="border-radius: 10px; font-size: 13.5px; color: #ffffff !important;">
              🚀 Bắt đầu
            </button>
          </div>
        </div>

        <!-- Dynamic Scope: Category selector -->
        <div id="scopeCategoryBox" class="p-3 rounded-3 mb-2 d-none" style="background: #f8fafc; border: 1px solid #e2e8f0;">
          <label for="periodicCategoryId" class="form-label small fw-bold text-secondary mb-1">Chọn Giai đoạn cần đánh giá:</label>
          <select name="category_id" id="periodicCategoryId" class="form-select" style="border-radius: 10px; font-size: 13.5px; max-width: 420px;">
            @foreach($categories as $cat)
              <option value="{{ $cat->id }}">{{ $loop->iteration }}. {{ $cat->name }}</option>
            @endforeach
          </select>
        </div>

        <!-- Dynamic Scope: Custom lessons checkboxes -->
        <div id="scopeCustomBox" class="p-3 rounded-3 mb-2 d-none" style="background: #f8fafc; border: 1px solid #e2e8f0;">
          <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
            <span class="small fw-bold text-secondary">Chọn các bài ngữ pháp muốn đưa vào buổi đánh giá:</span>
            <div class="d-flex gap-2">
              <button type="button" class="btn btn-sm btn-light border fw-semibold" id="btnPickStudiedLessons" style="border-radius: 7px; font-size: 11.5px;">Chọn bài đã học</button>
              <button type="button" class="btn btn-sm btn-light border fw-semibold" id="btnPickAllLessons" style="border-radius: 7px; font-size: 11.5px;">Chọn tất cả</button>
              <button type="button" class="btn btn-sm btn-light border fw-semibold" id="btnClearPickedLessons" style="border-radius: 7px; font-size: 11.5px;">Bỏ chọn</button>
            </div>
          </div>
          <div class="row g-2" style="max-height: 240px; overflow-y: auto;">
            @foreach($allLessons as $les)
              <div class="col-md-6 col-xl-4">
                <label class="lesson-pick-item">
                  <input type="checkbox"
                         name="lesson_ids[]"
                         value="{{ $les->id }}"
                         class="form-check-input m-0 js-custom-lesson-cb"
                         data-studied="{{ $les->is_studied ? '1' : '0' }}"
                         {{ $les->is_studied ? 'checked' : '' }}>
                  <div class="text-truncate flex-grow-1">
                    <div class="fw-semibold text-dark text-truncate">{{ $les->title }}</div>
                    <div class="text-muted" style="font-size: 11px;">{{ $les->topic_title }}</div>
                  </div>
                </label>
              </div>
            @endforeach
          </div>
        </div>
      </form>
    </div>

    <!-- Section: Lịch sử các buổi Đánh giá định kỳ -->
    <div class="periodic-card overflow-hidden">
      <div class="p-4 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2" style="background: #ffffff;">
        <div>
          <h2 class="fw-bold text-dark mb-0" style="font-size: 18px;">📜 Lịch Sử Đánh Giá Định Kỳ</h2>
          <small class="text-muted">Theo dõi sự tiến bộ qua từng tuần / tháng và xem lại các bài ngữ pháp còn yếu.</small>
        </div>
        <div class="d-flex align-items-center gap-1.5">
          <a href="{{ route('grammar.periodic.index', ['period' => 'all']) }}"
             class="btn btn-sm {{ $periodFilter === 'all' ? 'btn-primary text-white' : 'btn-light border text-dark' }} fw-semibold px-3 text-decoration-none"
             style="border-radius: 8px; font-size: 12.5px;">
            Tất cả
          </a>
          <a href="{{ route('grammar.periodic.index', ['period' => 'weekly']) }}"
             class="btn btn-sm {{ $periodFilter === 'weekly' ? 'btn-primary text-white' : 'btn-light border text-dark' }} fw-semibold px-3 text-decoration-none"
             style="border-radius: 8px; font-size: 12.5px;">
            📅 Theo tuần
          </a>
          <a href="{{ route('grammar.periodic.index', ['period' => 'monthly']) }}"
             class="btn btn-sm {{ $periodFilter === 'monthly' ? 'btn-primary text-white' : 'btn-light border text-dark' }} fw-semibold px-3 text-decoration-none"
             style="border-radius: 8px; font-size: 12.5px;">
            🗓️ Theo tháng
          </a>
        </div>
      </div>

      @if($assessments->isEmpty())
        <div class="p-5 text-center text-muted">
          <div style="font-size: 36px;" class="mb-2">🎯</div>
          <h5 class="fw-bold text-dark mb-1 text-center" style="text-align: center !important;">Chưa có buổi đánh giá định kỳ nào</h5>
          <p class="small mb-0">Hãy tạo buổi đánh giá đầu tiên ở khung phía trên để kiểm tra tổng hợp kiến thức ngữ pháp của bạn.</p>
        </div>
      @else
        <div class="table-responsive">
          <table class="periodic-table">
            <thead>
              <tr>
                <th>Buổi đánh giá</th>
                <th>Chu kỳ</th>
                <th>Phạm vi</th>
                <th>Thời gian</th>
                <th>Điểm số</th>
                <th>Bài còn yếu</th>
                <th>Kết quả</th>
                <th class="text-end">Thao tác</th>
              </tr>
            </thead>
            <tbody>
              @foreach($assessments as $item)
                @php
                  $lessonCount = is_array($item->lesson_ids) ? count($item->lesson_ids) : 0;
                  $weakCount = is_array($item->weak_lesson_ids) ? count($item->weak_lesson_ids) : 0;
                  $mins = floor($item->duration_seconds / 60);
                  $secs = $item->duration_seconds % 60;
                @endphp
                <tr>
                  <td>
                    <a href="{{ route('grammar.periodic.show', $item->id) }}" class="fw-bold text-dark text-decoration-none d-block">
                      {{ $item->title }}
                    </a>
                    <small class="text-muted">{{ $item->completed_at?->format('H:i - d/m/Y') ?? '—' }}</small>
                  </td>
                  <td>
                    @if($item->period_type === 'monthly')
                      <span class="badge rounded-pill px-2.5 py-1 fw-semibold" style="background: #f3e8ff; color: #7e22ce; font-size: 11.5px;">
                        🗓️ Tháng
                      </span>
                    @else
                      <span class="badge rounded-pill px-2.5 py-1 fw-semibold" style="background: #eff6ff; color: #1d4ed8; font-size: 11.5px;">
                        📅 Tuần
                      </span>
                    @endif
                  </td>
                  <td class="text-secondary small">
                    <strong>{{ $lessonCount }}</strong> bài · {{ $item->correct_questions }}/{{ $item->total_questions }} câu
                  </td>
                  <td class="font-monospace small text-secondary">
                    {{ $mins > 0 ? $mins . 'p ' : '' }}{{ $secs }}s
                  </td>
                  <td>
                    <span class="fw-bold {{ $item->passed ? 'text-success' : 'text-danger' }}" style="font-size: 15px;">
                      {{ $item->score }}/100
                    </span>
                  </td>
                  <td>
                    @if($weakCount > 0)
                      <span class="badge rounded-pill px-2 py-1 fw-semibold" style="background: #fef2f2; color: #dc2626; font-size: 11.5px;">
                        ⚠️ {{ $weakCount }} bài &lt; {{ $item->passing_score }}%
                      </span>
                    @else
                      <span class="badge rounded-pill px-2 py-1 fw-semibold" style="background: #dcfce7; color: #15803d; font-size: 11.5px;">
                        ✓ Vững hết
                      </span>
                    @endif
                  </td>
                  <td>
                    <span class="badge rounded-pill px-2.5 py-1 fw-bold"
                          style="background: {{ $item->passed ? '#dcfce7' : '#fef2f2' }}; color: {{ $item->passed ? '#15803d' : '#dc2626' }}; font-size: 11.5px;">
                      {{ $item->passed ? '✓ Đạt' : '✗ Chưa đạt' }}
                    </span>
                  </td>
                  <td class="text-end" style="white-space: nowrap;">
                    <a href="{{ route('grammar.periodic.show', $item->id) }}"
                       class="btn btn-sm btn-outline-primary fw-semibold px-2.5 py-1 text-decoration-none me-1"
                       style="border-radius: 7px; font-size: 12px;">
                      Xem báo cáo
                    </a>
                    <form action="{{ route('grammar.periodic.destroy', $item->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Bạn có chắc muốn xóa buổi đánh giá này?');">
                      @csrf
                      @method('DELETE')
                      <button type="submit" class="btn btn-sm btn-light border text-danger fw-semibold px-2 py-1" style="border-radius: 7px; font-size: 12px;" title="Xóa">
                        🗑️
                      </button>
                    </form>
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      @endif
    </div>
  </div>

  <script>
    document.addEventListener('DOMContentLoaded', function () {
      const defaultWeekly = @json($defaultWeeklyTitle);
      const defaultMonthly = @json($defaultMonthlyTitle);

      const periodInput = document.getElementById('inputPeriodType');
      const titleInput = document.getElementById('periodicTitle');
      const scopeSelect = document.getElementById('periodicScope');
      const scopeCategoryBox = document.getElementById('scopeCategoryBox');
      const scopeCustomBox = document.getElementById('scopeCustomBox');

      document.querySelectorAll('[data-period-choice]').forEach(function (card) {
        card.addEventListener('click', function () {
          const val = card.getAttribute('data-period-choice');
          if (periodInput) periodInput.value = val;
          document.querySelectorAll('[data-period-choice]').forEach(c => c.classList.toggle('is-selected', c === card));
          if (titleInput && (titleInput.value === defaultWeekly || titleInput.value === defaultMonthly || titleInput.value.trim() === '')) {
            titleInput.value = val === 'monthly' ? defaultMonthly : defaultWeekly;
          }
        });
      });

      function syncScopeBoxes() {
        const val = scopeSelect ? scopeSelect.value : 'studied';
        if (scopeCategoryBox) scopeCategoryBox.classList.toggle('d-none', val !== 'category');
        if (scopeCustomBox) scopeCustomBox.classList.toggle('d-none', val !== 'custom');
      }
      if (scopeSelect) {
        scopeSelect.addEventListener('change', syncScopeBoxes);
        syncScopeBoxes();
      }

      const cbs = Array.from(document.querySelectorAll('.js-custom-lesson-cb'));
      document.getElementById('btnPickStudiedLessons')?.addEventListener('click', () => {
        cbs.forEach(cb => cb.checked = cb.getAttribute('data-studied') === '1');
      });
      document.getElementById('btnPickAllLessons')?.addEventListener('click', () => {
        cbs.forEach(cb => cb.checked = true);
      });
      document.getElementById('btnClearPickedLessons')?.addEventListener('click', () => {
        cbs.forEach(cb => cb.checked = false);
      });
    });
  </script>
@endsection
