@extends('vocabularies.vocabulary')

@section('title', 'Ôn tập Từ vựng theo Phiên — Giai đoạn 1')

@section('content_voca')
  <style>
    .session-slot-card {
      border-radius: 14px;
      border: 1px solid #e2e8f0;
      background: #ffffff;
      transition: all 0.18s ease;
    }
    .session-slot-card:hover {
      border-color: #93c5fd;
      box-shadow: 0 6px 18px rgba(37, 99, 235, 0.08);
      transform: translateY(-2px);
    }
    .session-slot-card.is-completed {
      border-color: #86efac;
      background: linear-gradient(180deg, #f0fdf4 0%, #ffffff 42%);
    }
    .session-slot-card.is-in-progress {
      border-color: #fcd34d;
      background: linear-gradient(180deg, #fffbeb 0%, #ffffff 42%);
    }
    .round-tab-btn {
      border-radius: 10px !important;
      font-weight: 600;
      font-size: 13.5px;
      padding: 10px 16px !important;
      border: 1px solid #e2e8f0 !important;
      background: #ffffff !important;
      color: #334155 !important;
      transition: all 0.16s ease;
    }
    .round-tab-btn.active {
      background: #2563eb !important;
      color: #ffffff !important;
      border-color: #2563eb !important;
      box-shadow: 0 4px 12px rgba(37, 99, 235, 0.22);
    }
  </style>

  @php
    $totalHours = intdiv($totalDurationSeconds, 3600);
    $totalMins = intdiv($totalDurationSeconds % 3600, 60);
    $r2Chunks = array_chunk($round2WordIds, 100);
    $r3Chunks = array_chunk($round3WordIds, 100);
  @endphp

  <div class="container-fluid px-0">
    <!-- Header -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
      <div>
        <div class="d-flex align-items-center gap-2 mb-1">
          <span class="badge rounded-pill px-3 py-1" style="background: #eff6ff; color: #1d4ed8; font-size: 12px;">
            🎯 Giai đoạn 1 — 2.000 Từ vựng
          </span>
          <span class="badge rounded-pill px-3 py-1" style="background: #f0fdf4; color: #15803d; font-size: 12px;">
            ✍️ Ghi từ & Nghĩa • 30p / 100 từ (18s/từ)
          </span>
        </div>
        <h2 class="fw-bold text-dark mb-1" style="font-size: 24px;">
          ✍️ Ôn tập Từ vựng theo Phiên (3 Vòng lọc từ sai)
        </h2>
        <p class="text-muted small mb-0">
          Chia nhỏ 2.000 từ thành 20 phiên × 100 từ. Tự động gom từ chưa nhớ / viết sai chính tả sang Vòng 2 & Vòng 3 để tối ưu từ 30 giờ xuống còn ~17 giờ.
        </p>
      </div>
      <div class="d-flex flex-wrap align-items-center gap-2">
        <a href="{{ route('vocabulary.sessions.export-history') }}"
           class="btn btn-sm fw-semibold px-3 py-2"
           style="border-radius: 10px; background: #ecfdf5 !important; color: #065f46 !important; border: 1px solid #86efac !important;">
          📤 Xuất lịch sử (.xlsx)
        </a>
        <a href="{{ route('vocabulary.sessions.master-review') }}"
           class="btn btn-sm fw-semibold px-3 py-2"
           style="border-radius: 10px; background: #faf5ff !important; color: #7e22ce !important; border: 1px solid #d8b4fe !important;">
          🧠 Bảng Tổng Ôn (SRS)
        </a>
        <a href="{{ route('roadmap.index') }}"
           class="btn btn-sm fw-semibold px-3 py-2"
           style="border-radius: 10px; background: #ffffff !important; color: #334155 !important; border: 1px solid #cbd5e1 !important;">
          🗺️ Xem Lộ trình GĐ 1
        </a>
        <a href="{{ route('vocabulary.index') }}"
           class="btn btn-sm fw-semibold px-3 py-2"
           style="border-radius: 10px; background: #ffffff !important; color: #2563eb !important; border: 1px solid #bfdbfe !important;">
          📚 Kho từ ({{ number_format($totalVocabWords) }})
        </a>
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

    <!-- 4 KPI Cards -->
    <div class="row g-3 mb-4">
      <div class="col-12 col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm p-3 h-100" style="border-radius: 16px; border: 1px solid #e2e8f0 !important;">
          <div class="d-flex justify-content-between align-items-start mb-2">
            <div>
              <div class="text-muted small fw-semibold">Đã xong 10/10 (Vòng 1)</div>
              <div class="fs-4 fw-bold text-dark mt-1">{{ $r1CompletedCount }} / 20 phiên</div>
            </div>
            <div class="rounded-3 d-flex align-items-center justify-content-center" style="width: 42px; height: 42px; background: #eff6ff; font-size: 20px;">📘</div>
          </div>
          <div class="progress mb-1" style="height: 7px; border-radius: 99px; background: #e2e8f0;">
            <div class="progress-bar" style="width: {{ $r1ProgressPct }}%; background: #2563eb; border-radius: 99px;"></div>
          </div>
          <div class="small text-muted">Đã làm {{ $r1AttemptedCount }} phiên • Đúng {{ number_format($r1CompletedWords) }} / 2.000 từ ({{ $r1ProgressPct }}%)</div>
        </div>
      </div>

      <div class="col-12 col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm p-3 h-100" style="border-radius: 16px; border: 1px solid #e2e8f0 !important;">
          <div class="d-flex justify-content-between align-items-start mb-2">
            <div>
              <div class="text-muted small fw-semibold">Từ cần ôn lại (Lọc V2)</div>
              <div class="fs-4 fw-bold mt-1" style="color: {{ $pendingWrongCount > 0 ? '#dc2626' : '#059669' }};">
                {{ number_format($pendingWrongCount) }} từ
              </div>
            </div>
            <div class="rounded-3 d-flex align-items-center justify-content-center" style="width: 42px; height: 42px; background: #fef2f2; font-size: 20px;">🚩</div>
          </div>
          <div class="small text-muted">
            @if($pendingWrongCount > 0)
              Chia thành {{ count($r2Chunks) }} phiên lọc sai (~{{ ceil($pendingWrongCount * 18 / 60) }} phút)
            @else
              Chưa có từ sai tồn đọng ở Vòng 1
            @endif
          </div>
        </div>
      </div>

      <div class="col-12 col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm p-3 h-100" style="border-radius: 16px; border: 1px solid #e2e8f0 !important;">
          <div class="d-flex justify-content-between align-items-start mb-2">
            <div>
              <div class="text-muted small fw-semibold">Tổng thời gian đã ôn</div>
              <div class="fs-4 fw-bold text-dark mt-1">
                @if($totalHours > 0)
                  {{ $totalHours }}g {{ $totalMins }}p
                @else
                  {{ $totalMins }} phút
                @endif
              </div>
            </div>
            <div class="rounded-3 d-flex align-items-center justify-content-center" style="width: 42px; height: 42px; background: #f5f3ff; font-size: 20px;">⏱️</div>
          </div>
          <div class="small text-muted">Định mức: 10g (V1) • ~17g (3 vòng lọc sai)</div>
        </div>
      </div>

      <div class="col-12 col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm p-3 h-100" style="border-radius: 16px; border: 1px solid #e2e8f0 !important;">
          <div class="d-flex justify-content-between align-items-start mb-2">
            <div>
              <div class="text-muted small fw-semibold">Tốc độ trung bình</div>
              <div class="fs-4 fw-bold mt-1" style="color: {{ $avgSecondsPerWord > 0 && $avgSecondsPerWord <= 18 ? '#059669' : '#0f172a' }};">
                {{ $avgSecondsPerWord > 0 ? $avgSecondsPerWord . ' giây / từ' : '—' }}
              </div>
            </div>
            <div class="rounded-3 d-flex align-items-center justify-content-center" style="width: 42px; height: 42px; background: #ecfdf5; font-size: 20px;">⚡</div>
          </div>
          <div class="small text-muted">
            Chuẩn tài liệu: <strong>18 giây / từ</strong> (30p / 100 từ)
          </div>
        </div>
      </div>
    </div>

    <!-- Navigation Tabs for 3 Rounds + Notebook PDF Button -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
      <div class="d-flex flex-wrap gap-2" id="roundTabsNav" role="tablist">
        <button type="button" class="btn round-tab-btn active" data-bs-toggle="tab" data-bs-target="#tabRound1" role="tab">
          📘 Vòng 1: 2.000 từ (20 phiên)
        </button>
        <button type="button" class="btn round-tab-btn" data-bs-toggle="tab" data-bs-target="#tabRound2" role="tab">
          🟠 Vòng 2: Lọc từ sai V1
          <span class="badge rounded-pill ms-1" style="background: #fef3c7; color: #b45309;">{{ count($round2WordIds) }}</span>
        </button>
        <button type="button" class="btn round-tab-btn" data-bs-toggle="tab" data-bs-target="#tabRound3" role="tab">
          🔴 Vòng 3 & Ôn nhanh 100 từ hay quên
          <span class="badge rounded-pill ms-1" style="background: #fee2e2; color: #b91c1c;">{{ count($round3WordIds) }}</span>
        </button>
        <button type="button" class="btn round-tab-btn" data-bs-toggle="tab" data-bs-target="#tabGuide" role="tab">
          📖 Nhịp độ & Quy tắc GĐ 1
        </button>
      </div>

      <a href="{{ route('vocabulary.sessions.history-notebook') }}"
         class="btn fw-semibold d-inline-flex align-items-center gap-2"
         style="border-radius: 10px; padding: 10px 16px !important; font-size: 13.5px; background: linear-gradient(135deg, #4f46e5 0%, #2563eb 100%) !important; color: #ffffff !important; border: none !important; box-shadow: 0 4px 12px rgba(37, 99, 235, 0.24);">
        📓 Xem + Xuất lịch sử PDF (A5)
      </a>
    </div>

    <div class="tab-content">
      <!-- TAB 1: Vòng 1 (20 phiên × 100 từ) -->
      <div class="tab-pane fade show active" id="tabRound1" role="tabpanel">
        <div class="card border-0 shadow-sm p-4 mb-4" style="border-radius: 18px; border: 1px solid #e2e8f0 !important;">
          <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
              <h5 class="fw-bold text-dark mb-1">📘 Vòng 1 — Rà soát toàn bộ 2.000 từ (20 phiên × 100 từ)</h5>
              <p class="text-muted small mb-0">
                Mỗi phiên chuẩn <strong>30 phút / 100 từ</strong> theo đúng thứ tự từ vựng Excel. Lịch gợi ý 2 buổi/tuần: 3 phiên/buổi (2 giờ).
              </p>
            </div>
            <button type="button" class="btn btn-sm fw-semibold px-3 py-2"
                    data-bs-toggle="collapse" data-bs-target="#customRangeBox"
                    style="border-radius: 10px; background: #f8fafc !important; color: #334155 !important; border: 1px solid #cbd5e1 !important;">
              ⚙️ Tạo phiên theo khoảng STT tùy chọn
            </button>
          </div>

          <!-- Custom Range Collapse (cho phép ôn ngoài mốc 2000 hoặc chia nhỏ 50 từ) -->
          <div class="collapse mb-3" id="customRangeBox">
            <form action="{{ route('vocabulary.sessions.start') }}" method="POST"
                  class="p-3 rounded-3 d-flex flex-wrap align-items-end gap-3"
                  style="background: #f8fafc; border: 1px dashed #cbd5e1;">
              @csrf
              <input type="hidden" name="round_number" value="0">
              <div>
                <label class="form-label small fw-semibold mb-1">Từ STT</label>
                <input type="number" name="range_start" value="2001" min="1" max="{{ max(1, $totalVocabWords) }}"
                       class="form-control form-control-sm" style="width: 110px;">
              </div>
              <div>
                <label class="form-label small fw-semibold mb-1">Đến STT (tối đa 200 từ/phiên)</label>
                <input type="number" name="range_end" value="2100" min="1" max="{{ max(1, $totalVocabWords) }}"
                       class="form-control form-control-sm" style="width: 120px;">
              </div>
              <button type="submit" class="btn btn-sm btn-primary fw-semibold px-3" style="border-radius: 8px; height: 36px;">
                ▶ Bắt đầu phiên tùy chỉnh
              </button>
            </form>
          </div>

          <!-- Grid 20 phiên -->
          <div class="row g-3">
            @foreach($round1Slots as $slot)
              @php
                $s = $slot['latest'];
                $isMastered10 = $slot['is_mastered_10']; // Chỉ "Đã xong" khi đạt 10/10 (100/100 từ)
                $isPassed = $slot['is_passed'];         // Đã qua khi >= 8/10 (80/100 từ)
                $isFinished = $s && $s->status === 'completed';
                $isInProgress = $s && $s->status === 'in_progress';
                $score10 = $slot['score10'];
                $buoiMap = (int) ceil($slot['session_number'] / 3);

                $cardClass = $isMastered10
                    ? 'is-completed'
                    : ($isInProgress ? 'is-in-progress' : '');
                $cardBorderOverride = '';
                if ($isMastered10) {
                    $cardBorderOverride = 'border-color: #16a34a; background: linear-gradient(180deg, #f0fdf4 0%, #ffffff 34%);';
                } elseif ($s && !$isInProgress) {
                    $cardBorderOverride = $isPassed
                        ? 'border-color: #eab308; background: linear-gradient(180deg, #fefce8 0%, #ffffff 34%);'
                        : 'border-color: #dc2626; background: linear-gradient(180deg, #fef2f2 0%, #ffffff 34%);';
                }

                $alertStyles = match ($slot['alert_level']) {
                    'green' => 'background: #dcfce7; color: #166534; border: 1px solid #22c55e;',
                    'yellow' => 'background: #fef9c3; color: #854d0e; border: 1px solid #eab308;',
                    'red' => 'background: #fee2e2; color: #991b1b; border: 1px solid #ef4444;',
                    default => '',
                };
              @endphp
              <div class="col-12 col-sm-6 col-lg-4 col-xl-3">
                <div class="session-slot-card p-3 h-100 d-flex flex-column justify-content-between {{ $cardClass }}" style="{{ $cardBorderOverride }}">
                  <div>
                    <!-- Header: Tên phiên + Tag trạng thái (Đỏ / Vàng / Xanh) -->
                    <div class="d-flex justify-content-between align-items-start gap-1 mb-2">
                      <span class="fw-bold text-dark" style="font-size: 15px;">Phiên {{ $slot['session_number'] }}</span>
                      <div class="d-flex flex-wrap justify-content-end gap-1">
                        @if($isMastered10)
                          <span class="badge rounded-pill" style="background: #16a34a; color: #ffffff; font-size: 10.5px;">✅ Đã xong • 10/10</span>
                        @elseif($isInProgress)
                          <span class="badge rounded-pill" style="background: #eab308; color: #0f172a; font-size: 10.5px;">⏳ Đang làm</span>
                        @elseif($isFinished)
                          <span class="badge rounded-pill" style="background: #f1f5f9; color: #334155; border: 1px solid #cbd5e1; font-size: 10.5px;">📝 Đã làm</span>
                          @if($isPassed)
                            <span class="badge rounded-pill" style="background: #eab308; color: #0f172a; font-size: 10.5px;">✓ Đã qua • {{ $score10 }}/10</span>
                          @else
                            <span class="badge rounded-pill" style="background: #dc2626; color: #ffffff; font-size: 10.5px;">✗ Chưa qua • {{ $score10 }}/10</span>
                          @endif
                        @else
                          <span class="badge rounded-pill" style="background: #f1f5f9; color: #64748b; font-size: 10.5px;">Chưa làm</span>
                        @endif
                      </div>
                    </div>

                    <div class="small text-muted mb-2">
                      Từ <strong>{{ number_format($slot['start']) }} – {{ number_format($slot['end']) }}</strong>
                      <span class="ms-1 text-secondary">• Buổi {{ $buoiMap }}</span>
                    </div>

                    @if($s)
                      @php
                        $doneCount = $s->correct_count + $s->wrong_count + $s->skipped_count;
                        $mins = intdiv($s->duration_seconds, 60);
                        $secs = $s->duration_seconds % 60;
                      @endphp
                      <div class="d-flex flex-wrap gap-1 mb-2" style="font-size: 11px;">
                        <span class="badge" style="background: #f8fafc; color: #0f172a; border: 1px solid #e2e8f0;">
                          Điểm: <strong>{{ $score10 }}/10</strong> ({{ $slot['correct_count'] }}/100)
                        </span>
                        <span class="badge" style="background: #fee2e2; color: #b91c1c;">{{ $s->wrong_count + $s->skipped_count }} sai</span>
                        <span class="badge" style="background: #f1f5f9; color: #475569;">⏱ {{ $mins }}p{{ str_pad((string) $secs, 2, '0', STR_PAD_LEFT) }}s</span>
                        <span class="badge" style="background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe;" title="Tổng số lần đã ôn phiên này">
                          🔁 {{ $slot['review_count'] }} lần ôn
                        </span>
                      </div>

                      <!-- Khung cảnh báo / đánh giá về số điểm -->
                      @if($slot['alert_text'])
                        <div class="p-2 rounded-3 mb-2 fw-medium" style="font-size: 11px; line-height: 1.4; {{ $alertStyles }}">
                          {{ $slot['alert_text'] }}
                        </div>
                      @endif
                    @else
                      <div class="d-flex flex-wrap gap-1 mb-2" style="font-size: 11px;">
                        <span class="badge" style="background: #f1f5f9; color: #64748b; border: 1px solid #e2e8f0;" title="Tổng số lần đã ôn phiên này">
                          🔁 0 lần ôn
                        </span>
                      </div>
                      <div class="small text-muted mb-2" style="font-size: 12px;">
                        ⏱ Định mức: 30 phút (100 từ) • Chuẩn qua: ≥ 8/10 • Xong: 10/10
                      </div>
                    @endif
                  </div>

                  <!-- 3 Nút hành động chuẩn màu: Xanh (Ôn tập) | Vàng (Tổng kết) | Đỏ (Nhắc ôn) -->
                  <div class="d-flex flex-wrap align-items-center gap-1 mt-2">
                    @if($s)
                      <!-- Nút 1: Xanh lá — Ôn tập -->
                      @if($isInProgress)
                        <a href="{{ route('vocabulary.sessions.practice', $s->id) }}"
                           class="btn btn-sm fw-semibold flex-grow-1"
                           style="border-radius: 8px; padding: 5px 8px !important; background: #16a34a !important; color: #ffffff !important; border: none !important; font-size: 11.5px;">
                          ✍️ Ôn tập
                        </a>
                      @else
                        <form action="{{ route('vocabulary.sessions.start') }}" method="POST" class="m-0 flex-grow-1">
                          @csrf
                          <input type="hidden" name="round_number" value="1">
                          <input type="hidden" name="session_number" value="{{ $slot['session_number'] }}">
                          <input type="hidden" name="force_new" value="1">
                          <button type="submit" class="btn btn-sm fw-semibold w-100"
                                  style="border-radius: 8px; padding: 5px 8px !important; background: #16a34a !important; color: #ffffff !important; border: none !important; font-size: 11.5px;">
                            ✍️ Ôn tập
                          </button>
                        </form>
                      @endif

                      <!-- Nút 2: Vàng — Tổng kết -->
                      <a href="{{ route('vocabulary.sessions.summary', $s->id) }}"
                         class="btn btn-sm fw-semibold"
                         style="border-radius: 8px; padding: 5px 8px !important; background: #eab308 !important; color: #0f172a !important; border: none !important; font-size: 11.5px;">
                        📊 Tổng kết
                      </a>

                      <!-- Nút 3: Đỏ (chưa đạt 10/10) / Xanh (10/10) — Dropdown chọn Ôn từ sai hoặc Ôn lại cả 100 từ -->
                      @if(!$isMastered10)
                        <div class="btn-group">
                          <button type="button"
                                  class="btn btn-sm fw-semibold dropdown-toggle"
                                  data-bs-toggle="dropdown"
                                  aria-expanded="false"
                                  title="Chọn ôn riêng các từ sai hoặc ôn lại toàn bộ 100 từ của phiên này"
                                  style="border-radius: 8px; padding: 5px 8px !important; font-size: 11.5px; background: #dc2626 !important; color: #ffffff !important; border: none !important;">
                            🔔 Nhắc ôn
                          </button>
                          @php
                            $wrongAndSkippedCount = $s->wrong_count + $s->skipped_count;
                            $pendingSlotCount = max(0, $s->total_words - ($s->correct_count + $wrongAndSkippedCount));
                            $wrongAndPendingCount = $wrongAndSkippedCount + $pendingSlotCount;
                          @endphp
                          <ul class="dropdown-menu dropdown-menu-end shadow-sm border p-1" style="border-radius: 10px; font-size: 12.5px; min-width: 245px;">
                            @if($wrongAndSkippedCount > 0)
                              <li>
                                <form action="{{ route('vocabulary.sessions.start') }}" method="POST" class="m-0 w-100">
                                  @csrf
                                  <input type="hidden" name="retry_session_id" value="{{ $s->id }}">
                                  <input type="hidden" name="retry_mode" value="wrong">
                                  <button type="submit" class="dropdown-item rounded-2 py-2 fw-semibold text-danger">
                                    🔁 Ôn riêng {{ $wrongAndSkippedCount }} từ sai
                                  </button>
                                </form>
                              </li>
                            @endif
                            @if($pendingSlotCount > 0)
                              <li>
                                <form action="{{ route('vocabulary.sessions.start') }}" method="POST" class="m-0 w-100">
                                  @csrf
                                  <input type="hidden" name="retry_session_id" value="{{ $s->id }}">
                                  <input type="hidden" name="retry_mode" value="pending">
                                  <button type="submit" class="dropdown-item rounded-2 py-2 fw-semibold" style="color: #b45309;">
                                    ⏳ Ôn riêng {{ $pendingSlotCount }} từ chưa làm
                                  </button>
                                </form>
                              </li>
                            @endif
                            @if($wrongAndSkippedCount > 0 && $pendingSlotCount > 0)
                              <li>
                                <form action="{{ route('vocabulary.sessions.start') }}" method="POST" class="m-0 w-100">
                                  @csrf
                                  <input type="hidden" name="retry_session_id" value="{{ $s->id }}">
                                  <input type="hidden" name="retry_mode" value="wrong_and_pending">
                                  <button type="submit" class="dropdown-item rounded-2 py-2 fw-semibold" style="color: #7c3aed;">
                                    🎯 Ôn {{ $wrongAndPendingCount }} từ (sai + chưa làm)
                                  </button>
                                </form>
                              </li>
                            @endif
                            <li>
                              <form action="{{ route('vocabulary.sessions.start') }}" method="POST" class="m-0 w-100">
                                @csrf
                                <input type="hidden" name="round_number" value="1">
                                <input type="hidden" name="session_number" value="{{ $slot['session_number'] }}">
                                <input type="hidden" name="force_new" value="1">
                                <button type="submit" class="dropdown-item rounded-2 py-2 fw-semibold text-success">
                                  ✍️ Ôn lại toàn bộ 100 từ ({{ $slot['start'] }}–{{ $slot['end'] }})
                                </button>
                              </form>
                            </li>
                            <li><hr class="dropdown-divider my-1"></li>
                            <li>
                              <a href="{{ route('vocabulary.sessions.master-review', ['slot' => $slot['session_number']]) }}"
                                 class="dropdown-item rounded-2 py-2 text-primary">
                                🧠 Xem bảng SRS Khối {{ $slot['session_number'] }}
                              </a>
                            </li>
                          </ul>
                        </div>
                      @else
                        <a href="{{ route('vocabulary.sessions.master-review', ['slot' => $slot['session_number']]) }}"
                           class="btn btn-sm fw-semibold"
                           title="Đã đạt 10/10 — theo dõi lịch nhắc SRS định kỳ"
                           style="border-radius: 8px; padding: 5px 8px !important; font-size: 11.5px; background: #16a34a !important; color: #ffffff !important; border: none !important;">
                          🔔 SRS
                        </a>
                      @endif
                    @else
                      <!-- Chưa làm bao giờ -->
                      <form action="{{ route('vocabulary.sessions.start') }}" method="POST" class="m-0 flex-grow-1">
                        @csrf
                        <input type="hidden" name="round_number" value="1">
                        <input type="hidden" name="session_number" value="{{ $slot['session_number'] }}">
                        <button type="submit" class="btn btn-sm fw-semibold w-100"
                                style="border-radius: 8px; padding: 5px 8px !important; background: #16a34a !important; color: #ffffff !important; border: none !important; font-size: 11.5px;">
                          ✍️ Ôn tập (30p)
                        </button>
                      </form>
                      <a href="{{ route('vocabulary.sessions.master-review', ['slot' => $slot['session_number']]) }}"
                         class="btn btn-sm fw-semibold"
                         title="Xem danh sách 100 từ & trạng thái SRS của khối này"
                         style="border-radius: 8px; padding: 5px 8px !important; background: #eab308 !important; color: #0f172a !important; border: none !important; font-size: 11.5px;">
                        🔔 SRS
                      </a>
                    @endif
                  </div>
                </div>
              </div>
            @endforeach
          </div>
        </div>
      </div>

      <!-- TAB 2: Vòng 2 (Lọc từ sai Vòng 1) -->
      <div class="tab-pane fade" id="tabRound2" role="tabpanel">
        <div class="card border-0 shadow-sm p-4 mb-4" style="border-radius: 18px; border: 1px solid #e2e8f0 !important;">
          <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
              <h5 class="fw-bold text-dark mb-1">🟠 Vòng 2 — Lọc từ chưa nhớ / viết sai từ Vòng 1</h5>
              <p class="text-muted small mb-0">
                Chỉ ôn lại những từ bạn trả lời sai, bỏ qua hoặc gắn cờ 🚩 ở Vòng 1 (~50% kho từ, ước tính ~5 giờ). Từ nào làm đúng ở Vòng 2 sẽ tự động rút khỏi danh sách!
              </p>
            </div>
            <span class="badge rounded-pill px-3 py-2" style="background: #fef3c7; color: #92400e; font-size: 13px;">
              Còn {{ number_format(count($round2WordIds)) }} từ cần lọc
            </span>
          </div>

          @if(empty($r2Chunks))
            <div class="text-center py-5 rounded-4" style="background: #f8fafc; border: 1px dashed #cbd5e1;">
              <div style="font-size: 40px;" class="mb-2">🎉</div>
              <h6 class="fw-bold text-dark">Chưa có từ sai nào tồn đọng ở Vòng 2</h6>
              <p class="text-muted small mb-0">Khi bạn hoàn thành các phiên ở Vòng 1, các từ viết sai hoặc chưa nhớ sẽ tự động tập hợp tại đây thành từng phiên 100 từ.</p>
            </div>
          @else
            <div class="row g-3">
              @foreach($r2Chunks as $idx => $chunk)
                @php
                  $cNum = $idx + 1;
                  $cCount = count($chunk);
                  $cTargetMin = max(1, (int) ceil(($cCount * 18) / 60));
                @endphp
                <div class="col-12 col-sm-6 col-lg-4">
                  <div class="session-slot-card p-3 h-100 d-flex flex-column justify-content-between" style="border-color: #fed7aa;">
                    <div>
                      <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="fw-bold text-dark">Vòng 2 — Phiên {{ $cNum }}</span>
                        <span class="badge rounded-pill" style="background: #ffedd5; color: #c2410c;">{{ $cCount }} từ</span>
                      </div>
                      <p class="small text-muted mb-3">
                        ⏱ Định mức: <strong>{{ $cTargetMin }} phút</strong> (18 giây / từ)
                      </p>
                    </div>
                    <form action="{{ route('vocabulary.sessions.start') }}" method="POST">
                      @csrf
                      <input type="hidden" name="round_number" value="2">
                      <input type="hidden" name="session_number" value="{{ $cNum }}">
                      <button type="submit" class="btn btn-sm fw-semibold w-100"
                              style="border-radius: 8px; background: #ea580c !important; color: #ffffff !important; border: none !important;">
                        ▶ Bắt đầu lọc từ sai V2 ({{ $cTargetMin }}p)
                      </button>
                    </form>
                  </div>
                </div>
              @endforeach
            </div>
          @endif
        </div>
      </div>

      <!-- TAB 3: Vòng 3 & Ôn nhanh 100 từ hay quên -->
      <div class="tab-pane fade" id="tabRound3" role="tabpanel">
        <div class="row g-4 mb-4">
          <div class="col-12 col-lg-7">
            <div class="card border-0 shadow-sm p-4 h-100" style="border-radius: 18px; border: 1px solid #e2e8f0 !important;">
              <h5 class="fw-bold text-dark mb-1">🔴 Vòng 3 — Chốt các từ vẫn còn sai ở Vòng 2</h5>
              <p class="text-muted small mb-3">
                Nhóm ~20% từ "cứng đầu" nhất (ước tính ~400 từ / 2 giờ). Hoàn thành Vòng 3 là bạn đạt mốc thuộc sâu 2.000 từ Giai đoạn 1!
              </p>

              @if(empty($r3Chunks))
                <div class="text-center py-4 rounded-4" style="background: #f8fafc; border: 1px dashed #cbd5e1;">
                  <div class="small text-muted">Chưa có từ nào cần chốt ở Vòng 3. Hãy hoàn thành các phiên lọc từ sai ở Vòng 2 trước nhé!</div>
                </div>
              @else
                <div class="row g-3">
                  @foreach($r3Chunks as $idx => $chunk)
                    @php
                      $cNum = $idx + 1;
                      $cCount = count($chunk);
                      $cTargetMin = max(1, (int) ceil(($cCount * 18) / 60));
                    @endphp
                    <div class="col-12 col-sm-6">
                      <div class="session-slot-card p-3" style="border-color: #fecaca;">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                          <span class="fw-bold text-dark">Vòng 3 — Phiên {{ $cNum }}</span>
                          <span class="badge rounded-pill" style="background: #fee2e2; color: #b91c1c;">{{ $cCount }} từ</span>
                        </div>
                        <div class="small text-muted mb-3">⏱ Định mức: {{ $cTargetMin }} phút</div>
                        <form action="{{ route('vocabulary.sessions.start') }}" method="POST">
                          @csrf
                          <input type="hidden" name="round_number" value="3">
                          <input type="hidden" name="session_number" value="{{ $cNum }}">
                          <button type="submit" class="btn btn-sm fw-semibold w-100"
                                  style="border-radius: 8px; background: #dc2626 !important; color: #ffffff !important; border: none !important;">
                            ▶ Chốt Vòng 3 ({{ $cTargetMin }}p)
                          </button>
                        </form>
                      </div>
                    </div>
                  @endforeach
                </div>
              @endif
            </div>
          </div>

          <div class="col-12 col-lg-5">
            <div class="card border-0 shadow-sm p-4 h-100" style="border-radius: 18px; border: 1px solid #bfdbfe !important; background: linear-gradient(180deg, #eff6ff 0%, #ffffff 45%);">
              <h5 class="fw-bold text-dark mb-1">⚡ Ôn nhanh 100 từ hay quên nhất</h5>
              <p class="text-muted small mb-3">
                Dành riêng cho <strong>Chặng 3 (Buổi 13 – Buổi 23)</strong>: mỗi buổi trích <strong>30 phút</strong> rà lại top 100 từ có số lần viết sai / quên nhiều nhất để giữ trí nhớ trong giai đoạn nước rút luyện 100 đề!
              </p>
              <div class="p-3 rounded-3 bg-white border mb-3">
                <div class="d-flex justify-content-between align-items-center">
                  <span class="small text-muted">Kho từ hay quên đã tích lũy:</span>
                  <strong class="text-primary">{{ count($mostMissedWordIds) }} từ</strong>
                </div>
              </div>
              <form action="{{ route('vocabulary.sessions.start') }}" method="POST">
                @csrf
                <input type="hidden" name="quick_missed" value="1">
                <button type="submit" class="btn btn-primary fw-semibold w-100 py-2"
                        {{ empty($mostMissedWordIds) ? 'disabled' : '' }}
                        style="border-radius: 10px;">
                  ⚡ Bắt đầu ôn nhanh ({{ min(100, count($mostMissedWordIds)) }} từ — {{ max(1, (int) ceil((min(100, count($mostMissedWordIds)) * 18) / 60)) }}p)
                </button>
              </form>
            </div>
          </div>
        </div>
      </div>

      <!-- TAB 4: Quy tắc & Bảng nhịp độ từ tài liệu GĐ 1 -->
      <div class="tab-pane fade" id="tabGuide" role="tabpanel">
        <div class="card border-0 shadow-sm p-4 mb-4" style="border-radius: 18px; border: 1px solid #e2e8f0 !important;">
          <h5 class="fw-bold text-dark mb-3">📖 Phương pháp & Định mức chuẩn Giai đoạn 1 (2.000 từ)</h5>
          <div class="row g-3 mb-4">
            <div class="col-md-4">
              <div class="p-3 rounded-3 h-100" style="background: #f8fafc; border: 1px solid #e2e8f0;">
                <div class="fw-bold text-dark mb-1">1. Nhịp chuẩn 30p / 100 từ</div>
                <p class="small text-muted mb-0">Trung bình <strong>18 giây / từ</strong>. Ghi đồng thời mặt chữ (chính tả) và nghĩa tiếng Việt. Đánh dấu ngay từ chưa nhớ để lọc sang Vòng 2.</p>
              </div>
            </div>
            <div class="col-md-4">
              <div class="p-3 rounded-3 h-100" style="background: #f8fafc; border: 1px solid #e2e8f0;">
                <div class="fw-bold text-dark mb-1">2. Nghỉ 5–10 phút giữa phiên</div>
                <p class="small text-muted mb-0">Không học dồn nhiều phiên liên tục gây mỏi tay và giảm tập trung. Sau mỗi phiên, dùng đồng hồ nghỉ 5–10 phút ngay tại màn hình Tổng kết.</p>
              </div>
            </div>
            <div class="col-md-4">
              <div class="p-3 rounded-3 h-100" style="background: #f8fafc; border: 1px solid #e2e8f0;">
                <div class="fw-bold text-dark mb-1">3. Kết hợp đọc nhẩm phát âm</div>
                <p class="small text-muted mb-0">Bấm nút <strong>🔊 Phát âm</strong> (hoặc bật tự động đọc) khi viết để nhớ cả âm thanh của từ, tránh chỉ nhận mặt chữ khi đọc mà không nghe được.</p>
              </div>
            </div>
          </div>

          <h6 class="fw-bold text-dark mb-2">⏱️ Lộ trình 3 vòng tối ưu (~17 giờ thuần)</h6>
          <div class="table-responsive">
            <table class="table table-sm table-bordered align-middle mb-0" style="font-size: 13px;">
              <thead>
                <tr>
                  <th>Vòng ôn</th>
                  <th>Phạm vi từ</th>
                  <th>Số phiên (100 từ/phiên)</th>
                  <th>Thời gian thuần</th>
                  <th>Lịch mẫu 2 buổi × 6h (2h TV/buổi)</th>
                </tr>
              </thead>
              <tbody>
                <tr>
                  <td><strong>Vòng 1</strong></td>
                  <td>100% — 2.000 từ</td>
                  <td>20 phiên</td>
                  <td>10 giờ</td>
                  <td>Buổi 1 – Buổi 7 (Tuần 1 – 4)</td>
                </tr>
                <tr>
                  <td><strong>Vòng 2</strong></td>
                  <td>Lọc từ sai V1 (~50% ≈ 1.000 từ)</td>
                  <td>~10 phiên</td>
                  <td>~5 giờ</td>
                  <td>Buổi 8 – Buổi 10 (Tuần 4 – 5)</td>
                </tr>
                <tr>
                  <td><strong>Vòng 3</strong></td>
                  <td>Lọc từ sai V2 (~20% ≈ 400 từ)</td>
                  <td>~4 phiên</td>
                  <td>~2 giờ</td>
                  <td>Buổi 11 – Buổi 12 (Tuần 6)</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    <!-- Lịch sử các phiên gần đây -->
    <div class="card border-0 shadow-sm p-4" style="border-radius: 18px; border: 1px solid #e2e8f0 !important;">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold text-dark mb-0">🕒 Lịch sử các phiên ôn tập gần đây</h5>
        <span class="text-muted small">{{ $recentSessions->count() }} phiên gần nhất</span>
      </div>

      @if($recentSessions->isEmpty())
        <div class="text-center py-4 text-muted small">
          Bạn chưa thực hiện phiên ôn tập nào. Hãy nhấn <strong>▶ Bắt đầu (30p)</strong> ở Phiên 1 phía trên để khởi động Giai đoạn 1!
        </div>
      @else
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0" style="font-size: 13.5px;">
            <thead>
              <tr>
                <th>Phiên ôn tập</th>
                <th class="text-center">Vòng</th>
                <th class="text-center">Kết quả</th>
                <th class="text-center">Chính xác</th>
                <th class="text-center">Thời gian</th>
                <th class="text-center">Trạng thái</th>
                <th class="text-end">Thao tác</th>
              </tr>
            </thead>
            <tbody>
              @foreach($recentSessions as $rs)
                @php
                  $rMins = intdiv($rs->duration_seconds, 60);
                  $rSecs = $rs->duration_seconds % 60;
                @endphp
                <tr>
                  <td>
                    <div class="fw-semibold text-dark">{{ $rs->title }}</div>
                    <div class="text-muted" style="font-size: 11.5px;">
                      {{ $rs->created_at ? $rs->created_at->format('d/m/Y H:i') : '' }}
                    </div>
                  </td>
                  <td class="text-center">
                    @if($rs->round_number === 1)
                      <span class="badge" style="background: #eff6ff; color: #1d4ed8;">Vòng 1</span>
                    @elseif($rs->round_number === 2)
                      <span class="badge" style="background: #ffedd5; color: #c2410c;">Vòng 2</span>
                    @elseif($rs->round_number === 3)
                      <span class="badge" style="background: #fee2e2; color: #b91c1c;">Vòng 3</span>
                    @else
                      <span class="badge" style="background: #f1f5f9; color: #475569;">Tùy chọn</span>
                    @endif
                  </td>
                  <td class="text-center">
                    <span class="text-success fw-semibold">✅ {{ $rs->correct_count }}</span>
                    <span class="mx-1 text-muted">/</span>
                    <span class="text-danger fw-semibold">❌ {{ $rs->wrong_count + $rs->skipped_count }}</span>
                    <span class="text-muted small">({{ $rs->total_words }})</span>
                  </td>
                  <td class="text-center fw-bold">{{ $rs->accuracy_percent }}%</td>
                  <td class="text-center font-monospace small">
                    {{ $rMins }}p {{ str_pad((string) $rSecs, 2, '0', STR_PAD_LEFT) }}s
                  </td>
                  <td class="text-center">
                    @if($rs->status === 'completed')
                      <span class="badge rounded-pill" style="background: #dcfce7; color: #166534;">Hoàn thành</span>
                    @else
                      <span class="badge rounded-pill" style="background: #fef3c7; color: #92400e;">Đang làm</span>
                    @endif
                  </td>
                  <td class="text-end">
                    <div class="d-inline-flex align-items-center gap-1">
                      @if($rs->status !== 'completed')
                        <a href="{{ route('vocabulary.sessions.practice', $rs->id) }}"
                           class="btn btn-sm fw-semibold"
                           style="border-radius: 7px; padding: 5px 10px !important; font-size: 12px; background: #f59e0b !important; color: #ffffff !important; border: none !important;">
                          ▶ Tiếp tục
                        </a>
                      @endif
                      <a href="{{ route('vocabulary.sessions.summary', $rs->id) }}"
                         class="btn btn-sm fw-semibold"
                         style="border-radius: 7px; padding: 5px 10px !important; font-size: 12px; background: #ffffff !important; color: #2563eb !important; border: 1px solid #bfdbfe !important;">
                        Chi tiết
                      </a>
                      <form action="{{ route('vocabulary.sessions.destroy', $rs->id) }}" method="POST" class="m-0"
                            onsubmit="return confirm('Xóa phiên ôn tập này khỏi lịch sử?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-sm"
                                style="border-radius: 7px; padding: 5px 9px !important; font-size: 12px; background: #ffffff !important; color: #dc2626 !important; border: 1px solid #fecaca !important;">
                          🗑
                        </button>
                      </form>
                    </div>
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      @endif
    </div>
  </div>
@endsection
