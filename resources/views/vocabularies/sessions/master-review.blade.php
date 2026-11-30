@extends('vocabularies.vocabulary')

@section('title', 'Bảng Tổng Ôn & Spaced Repetition — Giai đoạn 1')

@section('content_voca')
  <style>
    .srs-box-card {
      border-radius: 14px;
      border: 1px solid #e2e8f0;
      background: #ffffff;
      transition: all 0.16s ease;
      cursor: pointer;
      text-decoration: none;
      display: block;
    }
    .srs-box-card:hover {
      transform: translateY(-2px);
      box-shadow: 0 6px 16px rgba(15, 23, 42, 0.08);
    }
    .srs-box-card.is-active {
      border-width: 2px !important;
      box-shadow: 0 4px 14px rgba(37, 99, 235, 0.14);
    }
    .srs-timeline-pill {
      display: inline-flex;
      align-items: center;
      gap: 3px;
      font-size: 11px;
      font-weight: 600;
      padding: 2px 7px;
      border-radius: 99px;
      white-space: nowrap;
    }
    .srs-round-dot {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      width: 24px;
      height: 24px;
      border-radius: 7px;
      font-size: 11px;
      font-weight: 700;
    }
  </style>

  @php
    $totalPool = max(1, array_sum($boxCounts));
    $srsMeta = [
      1 => ['title' => 'Box 1 • Hay quên', 'cycle' => 'Ôn lại sau 1 ngày', 'bg' => '#fef2f2', 'border' => '#fca5a5', 'color' => '#dc2626', 'bar' => '#ef4444'],
      2 => ['title' => 'Box 2 • Mới nhớ', 'cycle' => 'Chu kỳ 3 ngày', 'bg' => '#fff7ed', 'border' => '#fdba74', 'color' => '#ea580c', 'bar' => '#f97316'],
      3 => ['title' => 'Box 3 • Khá vững', 'cycle' => 'Chu kỳ 7 ngày', 'bg' => '#eff6ff', 'border' => '#93c5fd', 'color' => '#2563eb', 'bar' => '#3b82f6'],
      4 => ['title' => 'Box 4 • Nhớ chắc', 'cycle' => 'Chu kỳ 14 ngày', 'bg' => '#f0fdf4', 'border' => '#86efac', 'color' => '#16a34a', 'bar' => '#22c55e'],
      5 => ['title' => 'Box 5 • Thành thạo', 'cycle' => 'Chu kỳ 30 ngày', 'bg' => '#faf5ff', 'border' => '#d8b4fe', 'color' => '#9333ea', 'bar' => '#a855f7'],
    ];
  @endphp

  <div class="container-fluid px-0">
    <!-- Header -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
      <div>
        <div class="d-flex align-items-center gap-2 mb-1">
          <span class="badge rounded-pill px-3 py-1" style="background: #faf5ff; color: #7e22ce; font-size: 12px;">
            🧠 Spaced Repetition (Lặp lại ngắt quãng)
          </span>
          <span class="badge rounded-pill px-3 py-1" style="background: #eff6ff; color: #1d4ed8; font-size: 12px;">
            🎯 Tổng kết 2.000 từ Giai đoạn 1
          </span>
        </div>
        <h2 class="fw-bold text-dark mb-1" style="font-size: 23px;">
          🧠 Bảng Tổng Ôn & Theo dõi Quá trình Ghi nhớ (SRS)
        </h2>
        <p class="text-muted small mb-0">
          Theo dõi toàn bộ lịch sử ôn từng từ qua Vòng 1 → Vòng 2 → Vòng 3 → Ôn nhanh, tự động phân hộp ghi nhớ (Box 1–5) và nhắc ngày ôn kế tiếp.
        </p>
      </div>

      <div class="d-flex flex-wrap align-items-center gap-2">
        <a href="{{ route('vocabulary.sessions.index') }}"
           class="btn btn-sm fw-semibold px-3 py-2"
           style="border-radius: 10px; background: #ffffff !important; color: #334155 !important; border: 1px solid #cbd5e1 !important;">
          ← Về danh sách Phiên
        </a>

        <!-- Dropdown Xuất Excel -->
        <div class="btn-group">
          <button type="button" class="btn btn-sm fw-semibold px-3 py-2 dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false"
                  style="border-radius: 10px; background: #ecfdf5 !important; color: #065f46 !important; border: 1px solid #86efac !important;">
            📤 Xuất Excel
          </button>
          <ul class="dropdown-menu dropdown-menu-end shadow-sm border" style="border-radius: 12px; font-size: 13px;">
            <li>
              <a class="dropdown-item py-2"
                 href="{{ route('vocabulary.sessions.export-srs', ['slot' => $slotFilter, 'srs' => $srsFilter, 'q' => $search]) }}">
                📊 Xuất Bảng Tổng Ôn SRS {{ $activeBlock ? '(Khối ' . $activeBlock['slot_num'] . ')' : '(2.000 từ)' }}
              </a>
            </li>
            <li>
              <a class="dropdown-item py-2" href="{{ route('vocabulary.sessions.export-history') }}">
                📜 Xuất Nhật ký từng lần ôn (Log đầy đủ)
              </a>
            </li>
          </ul>
        </div>

        <!-- Nút Nhập Excel -->
        <button type="button" class="btn btn-sm fw-semibold px-3 py-2"
                data-bs-toggle="modal" data-bs-target="#importSrsHistoryModal"
                style="border-radius: 10px; background: #eff6ff !important; color: #1d4ed8 !important; border: 1px solid #93c5fd !important;">
          📥 Nhập Excel
        </button>

        <form action="{{ route('vocabulary.sessions.start') }}" method="POST">
          @csrf
          <input type="hidden" name="srs_due" value="1">
          @if($activeBlock)
            <input type="hidden" name="slot" value="{{ $activeBlock['slot_num'] }}">
          @endif
          <button type="submit" class="btn btn-sm fw-semibold px-3 py-2"
                  {{ $dueCount === 0 ? 'disabled' : '' }}
                  style="border-radius: 10px; background: #dc2626 !important; color: #ffffff !important; border: none !important;">
            ⚡ Ôn ngay {{ min(100, $dueCount) }} từ đến hạn {{ $activeBlock ? '(Khối ' . $activeBlock['slot_num'] . ')' : 'SRS' }}
          </button>
        </form>
      </div>
    </div>

    @if(session('success'))
      <div class="alert alert-success border-0 shadow-sm mb-4" style="border-radius: 12px; background: #ecfdf5; color: #065f46;">
        ✅ {{ session('success') }}
      </div>
    @endif
    @if(session('error'))
      <div class="alert alert-danger border-0 shadow-sm mb-4" style="border-radius: 12px; background: #fef2f2; color: #991b1b;">
        ⚠️ {{ session('error') }}
      </div>
    @endif

    <!-- 📊 Bảng Đánh giá Hiệu suất Ôn tập (Performance Analytics) -->
    @php $perf = $performance; @endphp
    <div class="card border-0 shadow-sm p-4 mb-4" style="border-radius: 18px; border: 1px solid #e2e8f0 !important; background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
          <h6 class="fw-bold text-dark mb-0">📊 Đánh giá Hiệu suất Ôn tập Giai đoạn 1</h6>
          <div class="small text-muted">
            Chấm điểm tự động theo 3 trụ cột: <strong>45% Chính xác</strong> + <strong>30% Tốc độ (chuẩn 18s/từ)</strong> + <strong>25% Độ bền trí nhớ (Box 3–5)</strong>.
          </div>
        </div>
        <span class="badge rounded-pill px-3 py-2 fw-bold"
              style="background: {{ $perf['grade_color'] }}18; color: {{ $perf['grade_color'] }}; border: 1px solid {{ $perf['grade_color'] }}55; font-size: 13px;">
          🏆 {{ $perf['score'] }}/100đ — {{ $perf['grade'] }}
        </span>
      </div>

      <div class="row g-3 mb-3">
        <!-- Cột 1: 3 trụ cột điểm -->
        <div class="col-12 col-lg-4">
          <div class="p-3 rounded-4 bg-white border h-100">
            <div class="fw-bold small text-dark mb-2">⚡ 3 Chỉ số Hiệu suất cốt lõi</div>

            <div class="mb-2">
              <div class="d-flex justify-content-between small mb-1">
                <span class="text-muted">🎯 Độ chính xác</span>
                <strong class="text-dark">{{ $perf['accuracy_pct'] }}%</strong>
              </div>
              <div class="progress" style="height: 6px; background: #e2e8f0; border-radius: 99px;">
                <div class="progress-bar" style="width: {{ $perf['accuracy_pct'] }}%; background: #2563eb; border-radius: 99px;"></div>
              </div>
            </div>

            <div class="mb-2">
              <div class="d-flex justify-content-between small mb-1">
                <span class="text-muted">⏱ Tốc độ ({{ $perf['avg_sec'] > 0 ? $perf['avg_sec'] . 's' : '—' }} vs 18s)</span>
                <strong class="text-dark">{{ $perf['pace_score'] }}đ</strong>
              </div>
              <div class="progress" style="height: 6px; background: #e2e8f0; border-radius: 99px;">
                <div class="progress-bar" style="width: {{ $perf['pace_score'] }}%; background: #059669; border-radius: 99px;"></div>
              </div>
            </div>

            <div>
              <div class="d-flex justify-content-between small mb-1">
                <span class="text-muted">🧠 Độ bền nhớ vững (Box 3–5)</span>
                <strong class="text-dark">{{ $perf['retention_pct'] }}%</strong>
              </div>
              <div class="progress" style="height: 6px; background: #e2e8f0; border-radius: 99px;">
                <div class="progress-bar" style="width: {{ $perf['retention_pct'] }}%; background: #9333ea; border-radius: 99px;"></div>
              </div>
            </div>
          </div>
        </div>

        <!-- Cột 2: Phân tích loại lỗi & Dự báo hoàn thành -->
        <div class="col-12 col-lg-4">
          <div class="p-3 rounded-4 bg-white border h-100 d-flex flex-column justify-content-between">
            <div>
              <div class="fw-bold small text-dark mb-2">🔍 Phân tích nguyên nhân mất điểm</div>
              <div class="d-flex gap-2 mb-3">
                <div class="flex-fill text-center p-2 rounded-3" style="background: #fef2f2; border: 1px solid #fecaca;">
                  <div class="fw-bold text-danger" style="font-size: 16px;">{{ $perf['spelling_errors'] }}</div>
                  <div class="text-muted" style="font-size: 11px;">Sai chính tả</div>
                </div>
                <div class="flex-fill text-center p-2 rounded-3" style="background: #fffbeb; border: 1px solid #fde68a;">
                  <div class="fw-bold text-warning" style="font-size: 16px;">{{ $perf['meaning_errors'] }}</div>
                  <div class="text-muted" style="font-size: 11px;">Nhầm nghĩa</div>
                </div>
                <div class="flex-fill text-center p-2 rounded-3" style="background: #f1f5f9; border: 1px solid #cbd5e1;">
                  <div class="fw-bold text-secondary" style="font-size: 16px;">{{ $perf['blank_errors'] }}</div>
                  <div class="text-muted" style="font-size: 11px;">Bỏ trống</div>
                </div>
              </div>
            </div>

            <div class="p-2 px-3 rounded-3" style="background: #eff6ff; border: 1px solid #bfdbfe; font-size: 12px;">
              <div class="fw-bold text-primary mb-1">📅 Dự báo hoàn thành Vòng 1 (2.000 từ)</div>
              <div class="text-dark">
                Còn <strong>{{ number_format($perf['remaining_r1_words']) }} từ</strong> (~{{ $perf['remaining_sessions_100'] }} phiên)
                ≈ <strong>{{ $perf['remaining_hours'] }} giờ thuần</strong>
                ({{ $perf['remaining_study_days'] }} buổi × 2h TV)
              </div>
            </div>
          </div>
        </div>

        <!-- Cột 3: Điểm yếu & Gợi ý hành động -->
        <div class="col-12 col-lg-4">
          <div class="p-3 rounded-4 bg-white border h-100">
            <div class="fw-bold small text-dark mb-2">💡 Nhận xét & Từ cần ưu tiên</div>
            <ul class="mb-2 ps-3 small text-muted" style="line-height: 1.5;">
              @foreach($perf['recommendations'] as $rec)
                <li class="mb-1">{{ $rec }}</li>
              @endforeach
            </ul>

            @if(!empty($perf['leech_words']))
              <div class="pt-2 border-top">
                <div class="small fw-semibold text-danger mb-1">🔥 Từ "cứng đầu" (sai ≥ 2 lần):</div>
                <div class="d-flex flex-wrap gap-1">
                  @foreach($perf['leech_words'] as $lw)
                    <button type="button"
                            class="btn btn-sm open-word-history-btn"
                            data-url="{{ route('vocabulary.sessions.word-history', $lw['word_id']) }}"
                            data-word="{{ $lw['word'] }}"
                            style="border-radius: 99px; padding: 2px 9px !important; font-size: 11px; background: #fef2f2 !important; color: #b91c1c !important; border: 1px solid #fca5a5 !important;">
                      {{ $lw['word'] }} ({{ $lw['srs']['wrong_attempts'] }}✗)
                    </button>
                  @endforeach
                </div>
              </div>
            @endif
          </div>
        </div>
      </div>
    </div>

    <!-- Tổng quan Spaced Repetition theo từng Khối 100 từ (20 Khối) -->
    <div class="card border-0 shadow-sm p-4 mb-4" style="border-radius: 18px; border: 1px solid #e2e8f0 !important;">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
          <h6 class="fw-bold text-dark mb-0">📦 Theo dõi Spaced Repetition theo từng Khối 100 từ (20 Khối)</h6>
          <div class="small text-muted">
            Bấm vào bất kỳ Khối nào để xem chi tiết bảng SRS, hành trình ôn & ôn riêng các từ đến hạn của đúng 100 từ đó.
          </div>
        </div>
        @if($activeBlock)
          <a href="{{ route('vocabulary.sessions.master-review', ['srs' => $srsFilter, 'q' => $search]) }}"
             class="btn btn-sm fw-semibold"
             style="border-radius: 8px; padding: 5px 12px !important; font-size: 12px; background: #eff6ff !important; color: #1d4ed8 !important; border: 1px solid #93c5fd !important;">
            ↩ Xem toàn bộ 2.000 từ
          </a>
        @endif
      </div>

      <div class="row g-2">
        @foreach($blockSummaries as $blk)
          @php
            $isSelectedBlk = ($slotFilter === $blk['slot_num']);
            $blkTotal = max(1, $blk['total']);
            $blkMasteryPct = (int) round(($blk['mastered_count'] / $blkTotal) * 100);
          @endphp
          <div class="col-6 col-sm-4 col-md-3 col-xl-2">
            <a href="{{ route('vocabulary.sessions.master-review', ['slot' => $isSelectedBlk ? 0 : $blk['slot_num'], 'srs' => $srsFilter, 'q' => $search]) }}#srsDetailSection"
               class="srs-box-card p-2 px-3 h-100 {{ $isSelectedBlk ? 'is-active' : '' }}"
               style="border-color: {{ $isSelectedBlk ? '#2563eb' : ($blk['due_count'] > 0 ? '#fca5a5' : ($blk['reviewed_count'] > 0 ? '#86efac' : '#e2e8f0')) }}; background: {{ $isSelectedBlk ? '#eff6ff' : '#ffffff' }};">
              <div class="d-flex justify-content-between align-items-center mb-1">
                <span class="fw-bold text-dark" style="font-size: 12.5px;">Khối {{ $blk['slot_num'] }}</span>
                @if($blk['due_count'] > 0)
                  <span class="badge rounded-pill" style="background: #fee2e2; color: #b91c1c; font-size: 10px; padding: 2px 6px !important;">
                    🔴 {{ $blk['due_count'] }}
                  </span>
                @elseif($blk['reviewed_count'] > 0)
                  <span class="badge rounded-pill" style="background: #dcfce7; color: #166534; font-size: 10px; padding: 2px 6px !important;">
                    {{ $blkMasteryPct }}%
                  </span>
                @else
                  <span class="badge rounded-pill" style="background: #f1f5f9; color: #94a3b8; font-size: 10px; padding: 2px 6px !important;">
                    0%
                  </span>
                @endif
              </div>

              <div class="text-muted mb-1" style="font-size: 11px;">
                Từ {{ number_format($blk['start']) }}–{{ number_format($blk['end']) }}
              </div>

              <!-- Mini stacked SRS bar for this 100-word block -->
              <div class="progress mb-2" style="height: 6px; border-radius: 99px; background: #f1f5f9; overflow: hidden;">
                @foreach([5, 4, 3, 2, 1] as $b)
                  @php $bPct = ($blk['box_counts'][$b] / $blkTotal) * 100; @endphp
                  @if($bPct > 0)
                    <div class="progress-bar" style="width: {{ number_format($bPct, 1) }}%; background: {{ $srsMeta[$b]['bar'] }};"></div>
                  @endif
                @endforeach
              </div>

              <div class="d-flex justify-content-between align-items-center" style="font-size: 10.5px;">
                <span class="text-muted">Ôn: <strong class="text-dark">{{ $blk['reviewed_count'] }}</strong>/100</span>
                <span class="text-muted">
                  @if($blk['due_count'] > 0)
                    <span class="text-danger fw-semibold">Hôm nay</span>
                  @elseif($blk['next_due_days'] !== null)
                    <span class="text-success">+{{ $blk['next_due_days'] }} ngày</span>
                  @else
                    Chưa ôn
                  @endif
                </span>
              </div>
            </a>
          </div>
        @endforeach
      </div>
    </div>

    <!-- Visual SRS Distribution Bar (Leitner Boxes) -->
    <div id="srsDetailSection" class="card border-0 shadow-sm p-4 mb-4" style="border-radius: 18px; border: 1px solid #e2e8f0 !important;">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
          <h6 class="fw-bold text-dark mb-0">
            @if($activeBlock)
              📊 Phân bổ trí nhớ Khối {{ $activeBlock['slot_num'] }} (Từ {{ number_format($activeBlock['start']) }}–{{ number_format($activeBlock['end']) }})
            @else
              📊 Phân bổ trí nhớ toàn bộ 2.000 từ theo 5 Cấp độ Spaced Repetition
            @endif
          </h6>
          <div class="small text-muted">
            Đã ôn: <strong>{{ number_format($reviewedTotal) }} / {{ number_format($activeBlock ? $activeBlock['total'] : 2000) }} từ</strong>
            • Nhớ vững (Box 3–5): <strong class="text-success">{{ number_format($masteredTotal) }} từ</strong>
            • Đến hạn ôn hôm nay: <strong class="text-danger">{{ number_format($dueCount) }} từ</strong>
            • Tổng lượt ôn: <strong>{{ number_format($totalAttemptsAll) }} lượt</strong>
          </div>
        </div>
        <a href="{{ route('vocabulary.sessions.master-review', ['srs' => 'due', 'slot' => $slotFilter]) }}"
           class="btn btn-sm fw-semibold"
           style="border-radius: 8px; padding: 5px 12px !important; font-size: 12px; background: #fef2f2 !important; color: #dc2626 !important; border: 1px solid #fca5a5 !important;">
          🔴 Lọc {{ number_format($dueCount) }} từ đến hạn
        </a>
      </div>

      <!-- Stacked Bar -->
      <div class="progress mb-3" style="height: 14px; border-radius: 99px; background: #f1f5f9; overflow: hidden;">
        @foreach([5, 4, 3, 2, 1] as $b)
          @php $pct = ($boxCounts[$b] / $totalPool) * 100; @endphp
          @if($pct > 0)
            <div class="progress-bar"
                 style="width: {{ number_format($pct, 2) }}%; background: {{ $srsMeta[$b]['bar'] }};"
                 title="{{ $srsMeta[$b]['title'] }}: {{ $boxCounts[$b] }} từ ({{ round($pct, 1) }}%)"></div>
          @endif
        @endforeach
      </div>

      <!-- 6 Clickable Filter Box Cards -->
      <div class="row g-2">
        @foreach([1, 2, 3, 4, 5] as $b)
          @php
            $m = $srsMeta[$b];
            $isAct = ($srsFilter === 'box' . $b);
          @endphp
          <div class="col-6 col-md-4 col-xl-2">
            <a href="{{ route('vocabulary.sessions.master-review', ['srs' => 'box' . $b, 'slot' => $slotFilter, 'q' => $search]) }}"
               class="srs-box-card p-2 px-3 {{ $isAct ? 'is-active' : '' }}"
               style="background: {{ $m['bg'] }}; border-color: {{ $isAct ? $m['color'] : $m['border'] }};">
              <div class="fw-bold" style="font-size: 12px; color: {{ $m['color'] }};">{{ $m['title'] }}</div>
              <div class="fs-5 fw-bold text-dark my-1">{{ number_format($boxCounts[$b]) }}</div>
              <div class="text-muted" style="font-size: 11px;">{{ $m['cycle'] }}</div>
            </a>
          </div>
        @endforeach

        <div class="col-6 col-md-4 col-xl-2">
          <a href="{{ route('vocabulary.sessions.master-review', ['srs' => 'unreviewed', 'slot' => $slotFilter, 'q' => $search]) }}"
             class="srs-box-card p-2 px-3 {{ $srsFilter === 'unreviewed' ? 'is-active' : '' }}"
             style="background: #f8fafc; border-color: {{ $srsFilter === 'unreviewed' ? '#475569' : '#cbd5e1' }};">
            <div class="fw-bold text-secondary" style="font-size: 12px;">⚪ Chưa ôn</div>
            <div class="fs-5 fw-bold text-dark my-1">{{ number_format($boxCounts[0]) }}</div>
            <div class="text-muted" style="font-size: 11px;">Chưa vào Vòng 1</div>
          </a>
        </div>
      </div>
    </div>

    <!-- Filter Form & Table -->
    <div class="card border-0 shadow-sm p-4" style="border-radius: 18px; border: 1px solid #e2e8f0 !important;">
      <form action="{{ route('vocabulary.sessions.master-review') }}" method="GET" class="row g-2 align-items-center mb-3">
        <div class="col-12 col-md-4">
          <input type="text" name="q" value="{{ $search }}" class="form-control form-control-sm"
                 placeholder="🔍 Tìm từ tiếng Anh hoặc nghĩa..."
                 style="border-radius: 9px; padding: 8px 12px !important;">
        </div>
        <div class="col-6 col-md-3">
          <select name="srs" class="form-select form-select-sm" onchange="this.form.submit()"
                  style="border-radius: 9px; padding: 8px 10px !important;">
            <option value="all" {{ $srsFilter === 'all' ? 'selected' : '' }}>Tất cả trạng thái SRS</option>
            <option value="due" {{ $srsFilter === 'due' ? 'selected' : '' }}>🔴 Đến hạn ôn ngay ({{ $dueCount }})</option>
            <option value="reviewed" {{ $srsFilter === 'reviewed' ? 'selected' : '' }}>📘 Tất cả từ đã từng ôn ({{ $reviewedTotal }})</option>
            <option value="box1" {{ $srsFilter === 'box1' ? 'selected' : '' }}>Box 1 — Hay quên ({{ $boxCounts[1] }})</option>
            <option value="box2" {{ $srsFilter === 'box2' ? 'selected' : '' }}>Box 2 — Mới nhớ ({{ $boxCounts[2] }})</option>
            <option value="box3" {{ $srsFilter === 'box3' ? 'selected' : '' }}>Box 3 — Khá vững ({{ $boxCounts[3] }})</option>
            <option value="box4" {{ $srsFilter === 'box4' ? 'selected' : '' }}>Box 4 — Nhớ chắc ({{ $boxCounts[4] }})</option>
            <option value="box5" {{ $srsFilter === 'box5' ? 'selected' : '' }}>Box 5 — Thành thạo ({{ $boxCounts[5] }})</option>
            <option value="unreviewed" {{ $srsFilter === 'unreviewed' ? 'selected' : '' }}>⚪ Chưa ôn ({{ $boxCounts[0] }})</option>
          </select>
        </div>
        <div class="col-6 col-md-2">
          <select name="slot" class="form-select form-select-sm" onchange="this.form.submit()"
                  style="border-radius: 9px; padding: 8px 10px !important;">
            <option value="0" {{ $slotFilter === 0 ? 'selected' : '' }}>Tất cả 20 phiên</option>
            @for($i = 1; $i <= 20; $i++)
              <option value="{{ $i }}" {{ $slotFilter === $i ? 'selected' : '' }}>
                Phiên {{ $i }} ({{ (($i - 1) * 100) + 1 }}–{{ $i * 100 }})
              </option>
            @endfor
          </select>
        </div>
        <div class="col-6 col-md-1">
          <select name="per_page" class="form-select form-select-sm" onchange="this.form.submit()"
                  style="border-radius: 9px; padding: 8px 8px !important;">
            @foreach([50, 100, 200] as $pp)
              <option value="{{ $pp }}" {{ $perPage === $pp ? 'selected' : '' }}>{{ $pp }}/tr</option>
            @endforeach
          </select>
        </div>
        <div class="col-6 col-md-2 d-flex gap-1">
          <button type="submit" class="btn btn-sm btn-primary fw-semibold flex-grow-1" style="border-radius: 9px;">Lọc</button>
          @if($search !== '' || $srsFilter !== 'all' || $slotFilter !== 0)
            <a href="{{ route('vocabulary.sessions.master-review') }}"
               class="btn btn-sm"
               style="border-radius: 9px; background: #f8fafc !important; color: #475569 !important; border: 1px solid #cbd5e1 !important;">
              Xóa
            </a>
          @endif
        </div>
      </form>

      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" style="font-size: 13px;">
          <thead>
            <tr>
              <th class="text-center" style="width: 56px;">STT</th>
              <th style="min-width: 170px;">Từ vựng & Nghĩa</th>
              <th class="text-center" style="width: 120px;">3 Vòng GĐ 1<br><small class="text-muted">V1 • V2 • V3</small></th>
              <th style="min-width: 240px;">Quá trình ôn tập (Spaced Repetition)</th>
              <th class="text-center" style="width: 145px;">Cấp độ SRS</th>
              <th class="text-center" style="width: 145px;">Lịch ôn tiếp theo</th>
              <th class="text-center" style="width: 96px;">Lịch sử</th>
            </tr>
          </thead>
          <tbody>
            @forelse($rows as $row)
              @php
                $srs = $row['srs'];
                $box = $srs['box'];
              @endphp
              <tr>
                <td class="text-center text-muted font-monospace fw-semibold">{{ number_format($row['stt']) }}</td>
                <td>
                  <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-sm p-0 px-1 speak-srs-btn" data-word="{{ $row['word'] }}"
                            style="background: #eff6ff !important; color: #2563eb !important; border: 1px solid #bfdbfe !important; border-radius: 6px; font-size: 11px;">
                      🔊
                    </button>
                    <div>
                      <a href="{{ route('vocabulary.show', $row['word_id']) }}" target="_blank" class="fw-bold text-primary text-decoration-none" style="font-size: 14px;">
                        {{ $row['word'] }}
                      </a>
                      @if($row['phonetic'])
                        <span class="text-muted font-monospace ms-1" style="font-size: 11.5px;">{{ $row['phonetic'] }}</span>
                      @endif
                      <div class="text-dark" style="font-size: 12.5px;">{{ $row['meaning'] }}</div>
                    </div>
                  </div>
                </td>

                <!-- 3 Vòng GĐ 1 -->
                <td class="text-center">
                  <div class="d-inline-flex gap-1">
                    @foreach([1, 2, 3] as $rNum)
                      @php $st = $srs['round_status'][$rNum] ?? null; @endphp
                      @if($st === 'correct')
                        <span class="srs-round-dot" style="background: #dcfce7; color: #166534;" title="Vòng {{ $rNum }}: Đúng">✓</span>
                      @elseif($st === 'wrong' || $st === 'skipped')
                        <span class="srs-round-dot" style="background: #fee2e2; color: #b91c1c;" title="Vòng {{ $rNum }}: Sai / Chưa nhớ">✗</span>
                      @else
                        <span class="srs-round-dot" style="background: #f1f5f9; color: #94a3b8;" title="Vòng {{ $rNum }}: Chưa ôn">–</span>
                      @endif
                    @endforeach
                  </div>
                </td>

                <!-- Timeline các lần ôn -->
                <td>
                  @if(empty($srs['history']))
                    <span class="text-muted fst-italic small">Chưa có lượt ôn nào</span>
                  @else
                    <div class="d-flex flex-wrap align-items-center gap-1">
                      @foreach(array_slice($srs['history'], -6) as $hIdx => $h)
                        @php
                          $isOk = ($h['result'] === 'correct' && !$h['is_flagged']);
                          $rLabel = $h['round_number'] > 0 ? 'V' . $h['round_number'] : 'SRS';
                        @endphp
                        @if($hIdx > 0)
                          <span class="text-muted" style="font-size: 10px;">→</span>
                        @endif
                        <a href="{{ route('vocabulary.sessions.summary', $h['session_id']) }}"
                           class="srs-timeline-pill text-decoration-none"
                           title="{{ $h['date_full'] }} • {{ $rLabel }} • {{ $isOk ? 'Đúng' : 'Sai/Gắn cờ' }} • {{ $h['time_spent'] }}s"
                           style="background: {{ $isOk ? '#dcfce7' : '#fee2e2' }}; color: {{ $isOk ? '#166534' : '#991b1b' }}; border: 1px solid {{ $isOk ? '#86efac' : '#fca5a5' }};">
                          {{ $rLabel }} {{ $isOk ? '✓' : '✗' }} <span style="opacity: 0.78;">{{ $h['date_short'] }}</span>
                        </a>
                      @endforeach
                      @if(count($srs['history']) > 6)
                        <span class="text-muted small">(+{{ count($srs['history']) - 6 }})</span>
                      @endif
                    </div>
                  @endif
                </td>

                <!-- Box SRS -->
                <td class="text-center">
                  @if($box === 0)
                    <span class="badge rounded-pill" style="background: #f1f5f9; color: #64748b;">Chưa ôn</span>
                  @else
                    @php $bm = $srsMeta[$box]; @endphp
                    <span class="badge rounded-pill px-2 py-1" style="background: {{ $bm['bg'] }}; color: {{ $bm['color'] }}; border: 1px solid {{ $bm['border'] }}; font-size: 11.5px;">
                      {{ $bm['title'] }}
                    </span>
                    <div class="text-muted mt-1" style="font-size: 11px;">
                      Chuỗi đúng: <strong>{{ $srs['streak'] }}</strong> • {{ $srs['correct_attempts'] }}/{{ $srs['total_attempts'] }}
                    </div>
                  @endif
                </td>

                <!-- Lịch ôn kế tiếp -->
                <td class="text-center">
                  @if($box === 0)
                    <span class="text-muted small">Phiên {{ $row['slot_num'] }}</span>
                  @elseif($srs['is_due'])
                    <span class="badge rounded-pill px-2 py-1" style="background: #fee2e2; color: #b91c1c; font-size: 11.5px;">
                      🔴 Ôn ngay hôm nay
                    </span>
                  @else
                    <span class="badge rounded-pill px-2 py-1" style="background: #dcfce7; color: #166534; font-size: 11.5px;">
                      🟢 Còn {{ $srs['days_until_due'] }} ngày
                    </span>
                    <div class="text-muted mt-1 font-monospace" style="font-size: 11px;">
                      {{ $srs['next_review_at'] ? $srs['next_review_at']->format('d/m/Y') : '' }}
                    </div>
                  @endif
                </td>

                <!-- Nút mở Modal Lịch sử chi tiết của từng từ -->
                <td class="text-center">
                  <button type="button"
                          class="btn btn-sm fw-semibold open-word-history-btn"
                          data-url="{{ route('vocabulary.sessions.word-history', $row['word_id']) }}"
                          data-word="{{ $row['word'] }}"
                          style="border-radius: 8px; padding: 4px 10px !important; font-size: 11.5px; background: #faf5ff !important; color: #7e22ce !important; border: 1px solid #d8b4fe !important;">
                    📜 {{ $srs['total_attempts'] > 0 ? $srs['total_attempts'] . ' lần' : 'Xem' }}
                  </button>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="7" class="text-center py-4 text-muted">
                  Không tìm thấy từ vựng nào khớp với bộ lọc hiện tại.
                </td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>

      <!-- Pagination -->
      @if($rows->hasPages())
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3 pt-3 border-top">
          <div class="small text-muted">
            Hiển thị <strong>{{ number_format($rows->firstItem() ?? 0) }}–{{ number_format($rows->lastItem() ?? 0) }}</strong>
            / <strong>{{ number_format($rows->total()) }}</strong> từ
          </div>
          <div>
            {{ $rows->onEachSide(1)->links('pagination::bootstrap-5') }}
          </div>
        </div>
      @endif
    </div>
  </div>

  <!-- Modal: Nhập Lịch sử Ôn tập & Spaced Repetition từ Excel -->
  <div class="modal fade" id="importSrsHistoryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content border-0 shadow-lg" style="border-radius: 18px; overflow: hidden;">
        <div class="modal-header border-bottom px-4 py-3" style="background: #f8fafc;">
          <div>
            <h5 class="modal-title fw-bold text-dark mb-0" style="font-size: 17px;">📥 Nhập Lịch sử Ôn tập & SRS từ Excel</h5>
            <div class="small text-muted">Hỗ trợ file <code>.xlsx</code> hoặc <code>.csv</code> (tự tính lại Box 1–5 & Hiệu suất)</div>
          </div>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>

        <form action="{{ route('vocabulary.sessions.import-history') }}" method="POST" enctype="multipart/form-data">
          @csrf
          <div class="modal-body p-4">
            <div class="p-3 rounded-3 mb-3 d-flex justify-content-between align-items-center" style="background: #eff6ff; border: 1px solid #bfdbfe;">
              <div class="small">
                <strong class="text-primary d-block">Chưa có file mẫu?</strong>
                <span class="text-muted">Tải file mẫu chuẩn 10 cột (hoặc dùng chính file Xuất Nhật ký).</span>
              </div>
              <a href="{{ route('vocabulary.sessions.import-template') }}"
                 class="btn btn-sm fw-semibold flex-shrink-0 ms-2"
                 style="border-radius: 8px; background: #ffffff !important; color: #1d4ed8 !important; border: 1px solid #93c5fd !important;">
                ⬇ Tải file mẫu
              </a>
            </div>

            <div class="mb-3">
              <label class="form-label fw-semibold small text-dark">1. Chọn file Excel (.xlsx / .csv) <span class="text-danger">*</span></label>
              <input type="file" name="excel_file" accept=".xlsx,.csv,.txt" required class="form-control">
            </div>

            <div class="mb-3">
              <label class="form-label fw-semibold small text-dark">2. Chế độ nhập dữ liệu</label>
              <select name="import_mode" class="form-select form-select-sm" style="border-radius: 8px; padding: 8px 10px !important;">
                <option value="append" selected>➕ Gộp thêm vào lịch sử hiện tại (Khuyên dùng)</option>
                <option value="replace">♻️ Ghi đè — Xóa lịch sử cũ và nạp lại từ file này</option>
              </select>
            </div>

            <div class="p-3 rounded-3 small text-muted" style="background: #f8fafc; border: 1px solid #e2e8f0; line-height: 1.55;">
              <strong class="text-dark d-block mb-1">💡 Quy ước cột nhanh:</strong>
              <ul class="mb-0 ps-3">
                <li><strong>Word</strong> (bắt buộc): Từ tiếng Anh (khớp với kho từ điển).</li>
                <li><strong>Round</strong>: <code>1</code> (Vòng 1), <code>2</code> (Vòng 2), <code>3</code> (Vòng 3), <code>0</code> (SRS/Tùy chọn).</li>
                <li><strong>Result</strong>: <code>correct</code> / <code>Đúng</code>, <code>wrong</code> / <code>Sai</code>, <code>skipped</code> / <code>Bỏ qua</code>.</li>
                <li><strong>Reviewed_At</strong>: <code>YYYY-MM-DD HH:MM</code> hoặc <code>dd/mm/yyyy</code>.</li>
              </ul>
            </div>
          </div>

          <div class="modal-footer border-top px-4 py-3" style="background: #f8fafc;">
            <button type="button" class="btn btn-sm fw-semibold px-3" data-bs-dismiss="modal"
                    style="border-radius: 8px; background: #ffffff !important; color: #475569 !important; border: 1px solid #cbd5e1 !important;">
              Hủy
            </button>
            <button type="submit" class="btn btn-sm btn-primary fw-semibold px-4" style="border-radius: 8px;">
              📥 Tiến hành nhập Excel
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Modal: Hồ sơ & Lịch sử ôn tập chi tiết của từng từ -->
  <div class="modal fade" id="wordHistoryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
      <div class="modal-content border-0 shadow-lg" style="border-radius: 18px; overflow: hidden;">
        <div class="modal-header border-bottom px-4 py-3" style="background: #f8fafc;">
          <div>
            <div class="d-flex align-items-center gap-2">
              <h5 class="modal-title fw-bold text-dark mb-0" id="whModalWord" style="font-size: 20px;">...</h5>
              <button type="button" id="whSpeakBtn" class="btn btn-sm p-0 px-2"
                      style="border-radius: 7px; font-size: 12px; background: #eff6ff !important; color: #1d4ed8 !important; border: 1px solid #bfdbfe !important;">
                🔊 Nghe
              </button>
              <a href="#" id="whDetailLink" target="_blank" class="small text-decoration-none ms-1">🔗 Mở trang chi tiết</a>
            </div>
            <div class="small text-muted mt-1" id="whModalSub"></div>
          </div>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>

        <div class="modal-body p-4" id="whModalBody">
          <div class="text-center py-5 text-muted small">⏳ Đang tải lịch sử từ vựng...</div>
        </div>
      </div>
    </div>
  </div>

  <script>
    (function () {
      function speakWord(w) {
        if (w && 'speechSynthesis' in window) {
          window.speechSynthesis.cancel();
          const u = new SpeechSynthesisUtterance(w);
          u.lang = 'en-US';
          window.speechSynthesis.speak(u);
        }
      }

      document.querySelectorAll('.speak-srs-btn').forEach(btn => {
        btn.addEventListener('click', () => speakWord(btn.dataset.word));
      });

      const modalEl = document.getElementById('wordHistoryModal');
      const whModalWord = document.getElementById('whModalWord');
      const whModalSub = document.getElementById('whModalSub');
      const whSpeakBtn = document.getElementById('whSpeakBtn');
      const whDetailLink = document.getElementById('whDetailLink');
      const whModalBody = document.getElementById('whModalBody');
      let activeWordText = '';

      whSpeakBtn.addEventListener('click', () => speakWord(activeWordText));

      function esc(s) {
        return String(s || '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
      }

      const boxColors = {
        0: { bg: '#f1f5f9', color: '#64748b', border: '#cbd5e1' },
        1: { bg: '#fef2f2', color: '#dc2626', border: '#fca5a5' },
        2: { bg: '#fff7ed', color: '#ea580c', border: '#fdba74' },
        3: { bg: '#eff6ff', color: '#2563eb', border: '#93c5fd' },
        4: { bg: '#f0fdf4', color: '#16a34a', border: '#86efac' },
        5: { bg: '#faf5ff', color: '#9333ea', border: '#d8b4fe' },
      };

      function renderWordHistory(data) {
        const w = data.word;
        const srs = data.srs;
        const bc = boxColors[srs.box] || boxColors[0];
        activeWordText = w.word;

        whModalWord.textContent = w.word;
        whModalSub.textContent = [w.us_phonetic || w.uk_phonetic, w.meaning].filter(Boolean).join('  •  ');
        whDetailLink.href = w.detail_url;

        // 4 KPI cards
        let html = '<div class="row g-2 mb-4">';
        html += '<div class="col-6 col-md-3"><div class="p-3 rounded-3 h-100" style="background:' + bc.bg + ';border:1px solid ' + bc.border + ';">' +
          '<div class="small text-muted">Cấp độ SRS</div>' +
          '<div class="fw-bold mt-1" style="color:' + bc.color + ';font-size:14px;">' + esc(srs.box_label) + '</div>' +
          '<div class="small text-muted mt-1">Chuỗi đúng: <strong>' + srs.streak + '</strong></div>' +
        '</div></div>';

        html += '<div class="col-6 col-md-3"><div class="p-3 rounded-3 h-100 bg-light border">' +
          '<div class="small text-muted">Tỷ lệ chính xác</div>' +
          '<div class="fw-bold fs-5 text-dark mt-1">' + srs.accuracy_pct + '%</div>' +
          '<div class="small text-muted">Đúng ' + srs.correct_attempts + ' / ' + srs.total_attempts + ' lần</div>' +
        '</div></div>';

        html += '<div class="col-6 col-md-3"><div class="p-3 rounded-3 h-100 bg-light border">' +
          '<div class="small text-muted">Tốc độ trung bình</div>' +
          '<div class="fw-bold fs-5 mt-1" style="color:' + (srs.avg_seconds > 0 && srs.avg_seconds <= 18 ? '#059669' : '#0f172a') + ';">' +
            (srs.avg_seconds > 0 ? srs.avg_seconds + 's' : '—') +
          '</div>' +
          '<div class="small text-muted">Chuẩn: 18 giây/từ</div>' +
        '</div></div>';

        html += '<div class="col-6 col-md-3"><div class="p-3 rounded-3 h-100 bg-light border">' +
          '<div class="small text-muted">Lịch ôn kế tiếp</div>' +
          '<div class="fw-bold mt-1" style="font-size:13px;color:' + (srs.is_due ? '#dc2626' : '#059669') + ';">' + esc(srs.next_review_text) + '</div>' +
          '<div class="small text-muted mt-1">Gần nhất: ' + esc(srs.last_reviewed_text) + '</div>' +
        '</div></div>';
        html += '</div>';

        // Đường cong tiến bộ Box + Khoảng cách lặp lại (SVG Spaced-Repetition Curve)
        if (data.progression && data.progression.length > 0) {
          const prog = data.progression;
          const ptCount = prog.length + 1;
          const svgW = Math.max(520, ptCount * 125);
          const svgH = 185;
          const padX = 50;
          const stepX = ptCount > 1 ? (svgW - padX * 2) / (ptCount - 1) : 0;
          const boxY = b => 148 - ((b - 1) * 26);

          let svg = '<svg width="' + svgW + '" height="' + svgH + '" viewBox="0 0 ' + svgW + ' ' + svgH + '" style="display:block;margin:0 auto;">';
          [1, 2, 3, 4, 5].forEach(gb => {
            const gy = boxY(gb);
            svg += '<line x1="32" y1="' + gy + '" x2="' + (svgW - 18) + '" y2="' + gy + '" stroke="#e2e8f0" stroke-dasharray="4 4"/>';
            svg += '<text x="4" y="' + (gy + 4) + '" font-size="10" fill="#94a3b8" font-weight="600">B' + gb + '</text>';
          });

          for (let i = 0; i < prog.length; i++) {
            const x1 = padX + i * stepX;
            const y1 = boxY(prog[i].box_after);
            const isLast = (i === prog.length - 1);
            const x2 = padX + (i + 1) * stepX;
            const y2 = isLast ? boxY(Math.min(5, srs.box + 1)) : boxY(prog[i + 1].box_after);
            const mx = (x1 + x2) / 2;
            const my = (y1 + y2) / 2;
            const lbl = isLast ? ('+' + (srs.next_interval_days || 1) + ' ngày') : (prog[i + 1].gap_label || '+0n');
            svg += '<line x1="' + x1 + '" y1="' + y1 + '" x2="' + x2 + '" y2="' + y2 + '" stroke="' + (isLast ? '#a855f7' : '#2563eb') + '" stroke-width="2.5"' + (isLast ? ' stroke-dasharray="6 4"' : '') + '/>';
            svg += '<rect x="' + (mx - 30) + '" y="' + (my - 12) + '" width="60" height="17" rx="8.5" fill="' + (isLast ? '#faf5ff' : '#eff6ff') + '" stroke="' + (isLast ? '#c084fc' : '#93c5fd') + '"/>';
            svg += '<text x="' + mx + '" y="' + (my + 0.5) + '" text-anchor="middle" font-size="9.5" font-weight="700" fill="' + (isLast ? '#7e22ce' : '#1d4ed8') + '">' + esc(lbl) + '</text>';
          }

          prog.forEach((att, i) => {
            const cx = padX + i * stepX;
            const cy = boxY(att.box_after);
            const col = att.is_ok ? '#16a34a' : '#dc2626';
            svg += '<circle cx="' + cx + '" cy="' + cy + '" r="8.5" fill="' + col + '" stroke="#ffffff" stroke-width="2.5"/>';
            svg += '<text x="' + cx + '" y="' + (cy + 3.5) + '" text-anchor="middle" font-size="9" font-weight="700" fill="#ffffff">' + (att.is_ok ? '✓' : '✗') + '</text>';
            svg += '<text x="' + cx + '" y="172" text-anchor="middle" font-size="10" font-weight="700" fill="#334155">L' + att.attempt_no + ' (' + esc(att.date_short) + ')</text>';
          });

          const fx = padX + prog.length * stepX;
          const fy = boxY(Math.min(5, srs.box + 1));
          svg += '<circle cx="' + fx + '" cy="' + fy + '" r="8.5" fill="#faf5ff" stroke="#9333ea" stroke-width="2.5" stroke-dasharray="3 2"/>';
          svg += '<text x="' + fx + '" y="' + (fy + 3.5) + '" text-anchor="middle" font-size="9" font-weight="700" fill="#7e22ce">?</text>';
          svg += '<text x="' + fx + '" y="172" text-anchor="middle" font-size="10" font-weight="700" fill="#7e22ce">Dự kiến (' + esc(srs.next_review_date_short || 'Nay') + ')</text>';
          svg += '</svg>';

          html += '<div class="mb-4 p-3 rounded-3 overflow-auto" style="background:#ffffff;border:1px solid #e2e8f0;">';
          html += '<div class="fw-bold small text-dark mb-2">📈 Biểu đồ & Khoảng cách Spaced Repetition (1n → 3n → 7n → 14n → 30n)</div>';
          html += svg + '</div>';
        }

        // Bảng lịch sử từng lần ôn theo Phiên (GĐ 1 / SRS)
        html += '<h6 class="fw-bold text-dark mb-2">✍️ Nhật ký từng lần ôn theo Phiên (' + data.attempts.length + ' lần)</h6>';
        if (data.attempts.length === 0) {
          html += '<div class="text-center py-4 rounded-3 text-muted small mb-3" style="background:#f8fafc;border:1px dashed #cbd5e1;">Từ này chưa có lượt ôn nào trong các Phiên GĐ 1.</div>';
        } else {
          html += '<div class="table-responsive mb-4"><table class="table table-sm table-hover align-middle mb-0" style="font-size:12.5px;">' +
            '<thead><tr>' +
              '<th class="text-center">#</th>' +
              '<th>Ngày giờ & Phiên</th>' +
              '<th>Bạn đã gõ (Từ / Nghĩa)</th>' +
              '<th class="text-center">Thời gian</th>' +
              '<th class="text-center">Kết quả</th>' +
              '<th class="text-center">Box</th>' +
            '</tr></thead><tbody>';

          data.attempts.forEach(att => {
            const resBadge = att.is_ok
              ? '<span class="badge" style="background:#dcfce7;color:#166534;">✅ Đúng</span>'
              : (att.result === 'skipped'
                ? '<span class="badge" style="background:#fef3c7;color:#92400e;">⏭ Bỏ qua</span>'
                : '<span class="badge" style="background:#fee2e2;color:#991b1b;">❌ Sai</span>');
            const flagNote = att.is_flagged ? ' <span title="Đánh dấu lọc vòng sau">🚩</span>' : '';
            const c = boxColors[att.box_after] || boxColors[1];

            html += '<tr>' +
              '<td class="text-center text-muted font-monospace">L' + att.attempt_no + '</td>' +
              '<td>' +
                '<div class="fw-semibold text-dark">' + esc(att.date_full) + '</div>' +
                '<a href="' + att.summary_url + '" class="small text-decoration-none text-primary">' + esc(att.session_title) + '</a>' +
              '</td>' +
              '<td>' +
                '<div class="font-monospace ' + (att.is_ok ? 'text-success' : 'text-danger') + '">' + esc(att.typed_word || '(không gõ)') + '</div>' +
                '<div class="text-muted small">' + esc(att.typed_meaning || '—') + '</div>' +
              '</td>' +
              '<td class="text-center font-monospace">' + att.time_spent_seconds + 's</td>' +
              '<td class="text-center">' + resBadge + flagNote + '</td>' +
              '<td class="text-center"><span class="badge rounded-pill" style="background:' + c.bg + ';color:' + c.color + ';border:1px solid ' + c.border + ';">Box ' + att.box_after + '</span></td>' +
            '</tr>';
          });
          html += '</tbody></table></div>';
        }

        // Lịch sử phụ: Ôn chi tiết 4 cấp độ & Học 5 bước (nếu có)
        if ((data.single_reviews && data.single_reviews.length > 0) || (data.study_sessions && data.study_sessions.length > 0)) {
          html += '<div class="row g-3 pt-2 border-top">';
          if (data.single_reviews && data.single_reviews.length > 0) {
            html += '<div class="col-md-6"><div class="fw-bold small text-dark mb-2">🔄 Lịch sử Ôn chi tiết 4 cấp độ (' + data.single_reviews.length + ')</div><div class="d-flex flex-column gap-1">';
            data.single_reviews.forEach(r => {
              html += '<a href="' + r.detail_url + '" target="_blank" class="d-flex justify-content-between align-items-center p-2 rounded-3 bg-light border text-decoration-none small">' +
                '<span class="text-dark">' + esc(r.date_full) + '</span>' +
                '<span class="badge ' + (r.passed ? 'bg-success' : 'bg-danger') + '">' + r.score + 'đ</span>' +
              '</a>';
            });
            html += '</div></div>';
          }
          if (data.study_sessions && data.study_sessions.length > 0) {
            html += '<div class="col-md-6"><div class="fw-bold small text-dark mb-2">📘 Lịch sử Học 5 bước (' + data.study_sessions.length + ')</div><div class="d-flex flex-column gap-1">';
            data.study_sessions.forEach(st => {
              html += '<div class="d-flex justify-content-between align-items-center p-2 rounded-3 bg-light border small">' +
                '<span class="text-dark">' + esc(st.date_full) + '</span>' +
                '<span class="badge" style="background:#eff6ff;color:#1d4ed8;">' + st.completed_steps + '/' + st.total_steps + ' bước • ' + st.duration_seconds + 's</span>' +
              '</div>';
            });
            html += '</div></div>';
          }
          html += '</div>';
        }

        whModalBody.innerHTML = html;
      }

      document.querySelectorAll('.open-word-history-btn').forEach(btn => {
        btn.addEventListener('click', async () => {
          whModalWord.textContent = btn.dataset.word || '...';
          whModalSub.textContent = 'Đang tải...';
          whModalBody.innerHTML = '<div class="text-center py-5 text-muted small">⏳ Đang tải lịch sử từng lần ôn...</div>';

          const bsModal = bootstrap.Modal.getOrCreateInstance(modalEl);
          bsModal.show();

          try {
            const res = await fetch(btn.dataset.url, { headers: { 'Accept': 'application/json' } });
            if (!res.ok) throw new Error('HTTP ' + res.status);
            const data = await res.json();
            renderWordHistory(data);
          } catch (err) {
            whModalBody.innerHTML = '<div class="alert alert-danger small mb-0">Không tải được lịch sử từ vựng. Vui lòng thử lại!</div>';
          }
        });
      });
    })();
  </script>
@endsection
