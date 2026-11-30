@extends('vocabularies.vocabulary')

@section('title', 'Tổng kết phiên — ' . $session->title)

@section('content_voca')
  @php
    $mins = intdiv($session->duration_seconds, 60);
    $secs = $session->duration_seconds % 60;
    $paceOk = $avgSecondsPerWord > 0 && $avgSecondsPerWord <= 18;
    $pendingItems = $items->where('result', 'pending')->values();
    $pendingCount = $pendingItems->count();
  @endphp

  <div class="container-fluid px-0">
    <!-- Top Header -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
      <div>
        <div class="d-flex align-items-center gap-2 mb-1">
          <a href="{{ route('vocabulary.sessions.index') }}" class="btn btn-sm fw-semibold"
            style="border-radius: 8px; padding: 5px 12px !important; background: #ffffff !important; color: #334155 !important; border: 1px solid #cbd5e1 !important;">
            ← Về bảng điều khiển Phiên
          </a>
          <span class="badge rounded-pill px-3 py-1" style="background: #dcfce7; color: #166534; font-size: 12px;">
            {{ $session->status === 'completed' ? '✅ Đã hoàn thành' : '⏳ Đang làm dở' }}
          </span>
        </div>
        <h2 class="fw-bold text-dark mb-0 mt-1" style="font-size: 22px;">📊 Tổng kết: {{ $session->title }}</h2>
      </div>

      <div class="d-flex flex-wrap align-items-center gap-2">
        <a href="{{ route('vocabulary.sessions.master-review') }}" class="btn btn-sm fw-semibold px-3 py-2"
          style="border-radius: 10px; background: #faf5ff !important; color: #7e22ce !important; border: 1px solid #d8b4fe !important;">
          🧠 Bảng Tổng Ôn (SRS)
        </a>

        <!-- Lựa chọn 1: Ôn lại toàn bộ 100 từ của phiên này -->
        <form action="{{ route('vocabulary.sessions.start') }}" method="POST" class="m-0">
          @csrf
          @if($session->word_range_start && $session->word_range_end && $session->round_number === 0)
            <input type="hidden" name="round_number" value="0">
            <input type="hidden" name="range_start" value="{{ $session->word_range_start }}">
            <input type="hidden" name="range_end" value="{{ $session->word_range_end }}">
          @else
            <input type="hidden" name="round_number" value="1">
            <input type="hidden" name="session_number" value="{{ max(1, min(20, $session->session_number)) }}">
          @endif
          <input type="hidden" name="force_new" value="1">
          <button type="submit" class="btn btn-sm fw-semibold px-3 py-2"
            style="border-radius: 10px; background: #16a34a !important; color: #ffffff !important; border: none !important;">
            ✍️ Ôn lại toàn bộ 100 từ (Phiên {{ max(1, min(20, $session->session_number)) }})
          </button>
        </form>

        <!-- Lựa chọn 2: Ôn lại từ sai / chưa làm / sai + chưa làm -->
        @if($wrongItems->isNotEmpty() || $pendingCount > 0)
          <div class="btn-group">
            <button type="button" class="btn btn-sm fw-semibold px-3 py-2 dropdown-toggle"
              data-bs-toggle="dropdown" aria-expanded="false"
              style="border-radius: 10px; background: #dc2626 !important; color: #ffffff !important; border: none !important;">
              🔁 Ôn lọc phiên này
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow-sm border p-1" style="border-radius: 10px; font-size: 13px; min-width: 245px;">
              @if($wrongItems->isNotEmpty())
                <li>
                  <form action="{{ route('vocabulary.sessions.start') }}" method="POST" class="m-0 w-100">
                    @csrf
                    <input type="hidden" name="retry_session_id" value="{{ $session->id }}">
                    <input type="hidden" name="retry_mode" value="wrong">
                    <button type="submit" class="dropdown-item rounded-2 py-2 fw-semibold text-danger">
                      🔁 Ôn riêng {{ $wrongItems->count() }} từ sai
                    </button>
                  </form>
                </li>
              @endif
              @if($pendingCount > 0)
                <li>
                  <form action="{{ route('vocabulary.sessions.start') }}" method="POST" class="m-0 w-100">
                    @csrf
                    <input type="hidden" name="retry_session_id" value="{{ $session->id }}">
                    <input type="hidden" name="retry_mode" value="pending">
                    <button type="submit" class="dropdown-item rounded-2 py-2 fw-semibold" style="color: #b45309;">
                      ⏳ Ôn riêng {{ $pendingCount }} từ chưa làm
                    </button>
                  </form>
                </li>
              @endif
              @if($wrongItems->isNotEmpty() && $pendingCount > 0)
                <li>
                  <form action="{{ route('vocabulary.sessions.start') }}" method="POST" class="m-0 w-100">
                    @csrf
                    <input type="hidden" name="retry_session_id" value="{{ $session->id }}">
                    <input type="hidden" name="retry_mode" value="wrong_and_pending">
                    <button type="submit" class="dropdown-item rounded-2 py-2 fw-semibold" style="color: #7c3aed;">
                      🎯 Ôn {{ $wrongItems->count() + $pendingCount }} từ (sai + chưa làm)
                    </button>
                  </form>
                </li>
              @endif
            </ul>
          </div>
        @endif

        @if($nextSessionNumber)
          <form action="{{ route('vocabulary.sessions.start') }}" method="POST" class="m-0">
            @csrf
            <input type="hidden" name="round_number" value="1">
            <input type="hidden" name="session_number" value="{{ $nextSessionNumber }}">
            <button type="submit" class="btn btn-sm btn-primary fw-semibold px-3 py-2" style="border-radius: 10px;">
              ➡️ Sang Phiên {{ $nextSessionNumber }} (30p)
            </button>
          </form>
        @endif
      </div>
    </div>

    @if(session('success'))
      <div class="alert alert-success border-0 shadow-sm mb-4"
        style="border-radius: 12px; background: #ecfdf5; color: #065f46;">
        ✅ {{ session('success') }}
      </div>
    @endif

    <!-- KPI Summary Cards -->
    <div class="row g-3 mb-4">
      <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm p-3 h-100" style="border-radius: 16px; border: 1px solid #e2e8f0 !important;">
          <div class="small text-muted fw-semibold">Tỷ lệ chính xác (toàn phiên)</div>
          <div class="fs-3 fw-bold mt-1"
            style="color: {{ $session->accuracy_percent >= 80 ? '#059669' : ($session->accuracy_percent >= 50 ? '#d97706' : '#dc2626') }};">
            {{ $session->accuracy_percent }}%
          </div>
          <div class="small text-muted">
            Đúng {{ $session->correct_count }} / {{ $session->total_words }} từ
            @if($pendingCount > 0)
              <span class="d-block">Đã làm {{ $answeredCount }} • <strong class="text-secondary">Chưa làm {{ $pendingCount }} từ</strong></span>
            @endif
          </div>
        </div>
      </div>

      <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm p-3 h-100" style="border-radius: 16px; border: 1px solid #e2e8f0 !important;">
          <div class="small text-muted fw-semibold">Đúng / Cần ôn lại / Chưa làm</div>
          <div class="fs-4 fw-bold mt-1">
            <span class="text-success" title="Đúng">✅ {{ $session->correct_count }}</span>
            <span class="text-muted mx-1">/</span>
            <span class="text-danger" title="Sai / Cần ôn lại">🚩 {{ $wrongItems->count() }}</span>
            <span class="text-muted mx-1">/</span>
            <span class="text-secondary" title="Chưa làm">⏳ {{ $pendingCount }}</span>
          </div>
          <div class="small text-muted">Đúng • Gắn cờ ôn sau • Chưa làm</div>
        </div>
      </div>

      <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm p-3 h-100" style="border-radius: 16px; border: 1px solid #e2e8f0 !important;">
          <div class="small text-muted fw-semibold">Thời gian thực tế</div>
          <div class="fs-4 fw-bold text-dark mt-1 font-monospace">
            {{ $mins }}p {{ str_pad((string) $secs, 2, '0', STR_PAD_LEFT) }}s
          </div>
          <div class="small text-muted">Định mức chuẩn: {{ $session->target_minutes }} phút</div>
        </div>
      </div>

      <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm p-3 h-100" style="border-radius: 16px; border: 1px solid #e2e8f0 !important;">
          <div class="small text-muted fw-semibold">Tốc độ trung bình</div>
          <div class="fs-4 fw-bold mt-1" style="color: {{ $paceOk ? '#059669' : '#d97706' }};">
            {{ $avgSecondsPerWord > 0 ? $avgSecondsPerWord . 's / từ' : '—' }}
          </div>
          <div class="small text-muted">
            {{ $paceOk ? '🔥 Đạt chuẩn ≤ 18 giây/từ!' : 'Chuẩn tài liệu: 18 giây/từ' }}
          </div>
        </div>
      </div>
    </div>

    <!-- 📊 Đánh giá Hiệu suất Phiên & Kiểm tra độ mỏi (Nửa đầu vs Nửa cuối) -->
    @if($sessionPerf['has_data'])
      <div class="card border-0 shadow-sm p-4 mb-4" style="border-radius: 16px; border: 1px solid #e2e8f0 !important;">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
          <div>
            <h6 class="fw-bold text-dark mb-0">📊 Đánh giá Hiệu suất Phiên này</h6>
            <div class="small text-muted">So sánh nhịp độ thực tế với chuẩn 18 giây/từ & kiểm tra độ bền tập trung nửa đầu
              vs nửa cuối phiên.</div>
          </div>
          <span class="badge rounded-pill px-3 py-2 fw-bold"
            style="background: {{ $sessionPerf['grade_color'] }}18; color: {{ $sessionPerf['grade_color'] }}; border: 1px solid {{ $sessionPerf['grade_color'] }}55; font-size: 13px;">
            🏆 {{ $sessionPerf['score'] }}/100đ — {{ $sessionPerf['grade'] }}
          </span>
        </div>

        <div class="row g-3">
          <div class="col-12 col-md-4">
            <div class="p-3 rounded-3 h-100" style="background: #f8fafc; border: 1px solid #e2e8f0;">
              <div class="fw-bold small text-dark mb-2">🔍 Phân loại lỗi trong phiên</div>
              <div class="d-flex gap-2">
                <div class="flex-fill text-center p-2 rounded-3 bg-white border">
                  <div class="fw-bold text-danger">{{ $sessionPerf['spelling_errors'] }}</div>
                  <div class="text-muted" style="font-size: 11px;">Sai chính tả</div>
                </div>
                <div class="flex-fill text-center p-2 rounded-3 bg-white border">
                  <div class="fw-bold text-warning">{{ $sessionPerf['meaning_errors'] }}</div>
                  <div class="text-muted" style="font-size: 11px;">Nhầm nghĩa</div>
                </div>
                <div class="flex-fill text-center p-2 rounded-3 bg-white border">
                  <div class="fw-bold text-secondary">{{ $sessionPerf['blank_errors'] }}</div>
                  <div class="text-muted" style="font-size: 11px;">Bỏ qua</div>
                </div>
                <div class="flex-fill text-center p-2 rounded-3 bg-white border">
                  <div class="fw-bold text-dark">{{ $pendingCount }}</div>
                  <div class="text-muted" style="font-size: 11px;">Chưa làm</div>
                </div>
              </div>
            </div>
          </div>

          <div class="col-12 col-md-4">
            <div class="p-3 rounded-3 h-100"
              style="background: {{ $sessionPerf['fatigue_detected'] ? '#fffbeb' : '#f0fdf4' }}; border: 1px solid {{ $sessionPerf['fatigue_detected'] ? '#fcd34d' : '#bbf7d0' }};">
              <div class="fw-bold small text-dark mb-1">
                {{ $sessionPerf['fatigue_detected'] ? '⚠️ Phát hiện tụt nhịp ở nửa cuối phiên' : '⚡ Phong độ ổn định xuyên suốt phiên' }}
              </div>
              <div class="small text-muted mb-2">{{ $sessionPerf['fatigue_note'] }}</div>
              <div class="d-flex justify-content-between small font-monospace">
                <span>Nửa đầu: <strong>{{ $sessionPerf['first_half']['avg_sec'] }}s</strong>
                  ({{ $sessionPerf['first_half']['acc'] }}%)</span>
                <span>Nửa cuối: <strong>{{ $sessionPerf['second_half']['avg_sec'] }}s</strong>
                  ({{ $sessionPerf['second_half']['acc'] }}%)</span>
              </div>
            </div>
          </div>

          <div class="col-12 col-md-4">
            <div class="p-3 rounded-3 h-100" style="background: #f8fafc; border: 1px solid #e2e8f0;">
              <div class="fw-bold small text-dark mb-1">💡 Gợi ý cải thiện</div>
              <ul class="mb-0 ps-3 small text-muted" style="line-height: 1.5;">
                @foreach($sessionPerf['tips'] as $tip)
                  <li class="mb-1">{{ $tip }}</li>
                @endforeach
              </ul>
            </div>
          </div>
        </div>
      </div>
    @endif

    <!-- Break Timer Bar (Nghỉ 5 phút / 10 phút giữa phiên theo tài liệu GĐ 1) -->
    <div class="card border-0 shadow-sm p-3 mb-4"
      style="border-radius: 16px; background: linear-gradient(90deg, #eff6ff 0%, #f8fafc 100%); border: 1px solid #bfdbfe !important;">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
          <div class="fw-bold text-dark">☕ Nghỉ giải lao giữa phiên (Khuyến nghị 5 – 10 phút)</div>
          <div class="small text-muted">
            Viết/gõ nhanh 100 từ trong 30 phút dễ mỏi tay và giảm tập trung — hãy nghỉ ngắn trước khi bước vào phiên kế
            tiếp.
          </div>
        </div>
        <div class="d-flex align-items-center gap-2">
          <span id="breakTimerDisplay" class="fw-bold font-monospace px-3 py-1 rounded-3 bg-white border"
            style="font-size: 18px; color: #1d4ed8;">05:00</span>
          <button type="button" class="btn btn-sm fw-semibold" id="startBreak5Btn"
            style="border-radius: 8px; background: #2563eb !important; color: #ffffff !important; border: none !important;">
            Nghỉ 5p
          </button>
          <button type="button" class="btn btn-sm fw-semibold" id="startBreak10Btn"
            style="border-radius: 8px; background: #ffffff !important; color: #1d4ed8 !important; border: 1px solid #93c5fd !important;">
            Nghỉ 10p
          </button>
          <button type="button" class="btn btn-sm d-none" id="stopBreakBtn"
            style="border-radius: 8px; background: #fee2e2 !important; color: #b91c1c !important; border: 1px solid #fca5a5 !important;">
            Dừng
          </button>
        </div>
      </div>
    </div>

    <!-- Word Lists Tabs: Wrong/Flagged vs All -->
    <div class="card border-0 shadow-sm p-4" style="border-radius: 18px; border: 1px solid #e2e8f0 !important;">
      <ul class="nav nav-pills gap-2 mb-3" role="tablist">
        <li class="nav-item">
          <button class="nav-link active fw-semibold" data-bs-toggle="pill" data-bs-target="#wrongListPane" type="button"
            style="border-radius: 10px; font-size: 13.5px;">
            🚩 Từ chưa nhớ / Viết sai ({{ $wrongItems->count() }})
          </button>
        </li>
        @if($pendingCount > 0)
          <li class="nav-item">
            <button class="nav-link fw-semibold" data-bs-toggle="pill" data-bs-target="#pendingListPane" type="button"
              style="border-radius: 10px; font-size: 13.5px;">
              ⏳ Chưa làm ({{ $pendingCount }})
            </button>
          </li>
        @endif
        <li class="nav-item">
          <button class="nav-link fw-semibold" data-bs-toggle="pill" data-bs-target="#allListPane" type="button"
            style="border-radius: 10px; font-size: 13.5px;">
            📋 Toàn bộ phiên ({{ $items->count() }})
          </button>
        </li>
      </ul>

      <div class="tab-content">
        <!-- Wrong/Flagged Words Pane -->
        <div class="tab-pane fade show active" id="wrongListPane">
          @if($wrongItems->isEmpty())
            <div class="text-center py-5 rounded-4" style="background: #f0fdf4; border: 1px dashed #86efac;">
              <div style="font-size: 40px;" class="mb-2">🏆</div>
              <h6 class="fw-bold text-success">Xuất sắc! Không có từ nào bị sai hoặc chưa nhớ trong phiên này.</h6>
            </div>
          @else
            <div class="table-responsive">
              <table class="table table-hover align-middle mb-0" style="font-size: 13.5px;">
                <thead>
                  <tr>
                    <th class="text-center" style="width: 48px;">#</th>
                    <th>Từ gốc</th>
                    <th>Bạn đã gõ (Từ)</th>
                    <th>Nghĩa gốc</th>
                    <th>Bạn đã gõ (Nghĩa)</th>
                    <th class="text-center" style="width: 140px;">Lọc vòng sau</th>
                  </tr>
                </thead>
                <tbody>
                  @foreach($wrongItems as $item)
                    <tr>
                      <td class="text-center text-muted font-monospace">{{ $item->item_order }}</td>
                      <td>
                        <div class="d-flex align-items-center gap-2">
                          <button type="button" class="btn btn-sm p-0 px-1 speak-summary-btn"
                            data-word="{{ $item->expected_word }}"
                            style="background: #eff6ff !important; color: #2563eb !important; border: 1px solid #bfdbfe !important; border-radius: 6px; font-size: 12px;">
                            🔊
                          </button>
                          <a href="{{ route('vocabulary.show', $item->word_id) }}" target="_blank"
                            class="fw-bold text-primary text-decoration-none">
                            {{ $item->expected_word }}
                          </a>
                        </div>
                      </td>
                      <td class="font-monospace {{ $item->typed_word ? 'text-danger' : 'text-muted fst-italic' }}">
                        {{ $item->typed_word ?: '(bỏ trống)' }}
                      </td>
                      <td><strong>{{ $item->expected_meaning ?: '—' }}</strong></td>
                      <td class="text-muted">{{ $item->typed_meaning ?: '—' }}</td>
                      <td class="text-center">
                        <button type="button" class="btn btn-sm toggle-flag-summary-btn"
                          data-url="{{ route('vocabulary.sessions.toggle-flag', $item->id) }}"
                          data-flagged="{{ $item->is_flagged ? '1' : '0' }}"
                          style="border-radius: 8px; padding: 4px 10px !important; font-size: 12px; {{ $item->is_flagged ? 'background: #fef2f2 !important; color: #dc2626 !important; border: 1px solid #fca5a5 !important;' : 'background: #f8fafc !important; color: #64748b !important; border: 1px solid #cbd5e1 !important;' }}">
                          {{ $item->is_flagged ? '🚩 Ưu tiên ôn' : 'Đánh dấu lại' }}
                        </button>
                      </td>
                    </tr>
                  @endforeach
                </tbody>
              </table>
            </div>
          @endif
        </div>

        @if($pendingCount > 0)
          <!-- Pending / Unanswered Words Pane -->
          <div class="tab-pane fade" id="pendingListPane">
            <div class="table-responsive">
              <table class="table table-hover align-middle mb-0" style="font-size: 13.5px;">
                <thead class="table-light">
                  <tr>
                    <th class="text-center" style="width: 48px;">#</th>
                    <th>Từ tiếng Anh</th>
                    <th>Nghĩa tiếng Việt</th>
                    <th class="text-center">Trạng thái</th>
                    <th class="text-center">Lọc vòng sau</th>
                  </tr>
                </thead>
                <tbody>
                  @foreach($pendingItems as $item)
                    <tr>
                      <td class="text-center text-muted font-monospace">{{ $item->item_order }}</td>
                      <td>
                        <div class="d-flex align-items-center gap-2">
                          <button type="button" class="btn btn-sm speak-summary-btn" data-word="{{ $item->expected_word }}"
                            style="border-radius: 6px; padding: 2px 6px !important; font-size: 11px; background: #eff6ff !important; color: #1d4ed8 !important; border: 1px solid #bfdbfe !important;">
                            🔊
                          </button>
                          <a href="{{ route('vocabulary.show', $item->word_id) }}" target="_blank"
                            class="fw-bold text-primary text-decoration-none">
                            {{ $item->expected_word }}
                          </a>
                        </div>
                      </td>
                      <td>{{ $item->expected_meaning ?: '—' }}</td>
                      <td class="text-center">
                        <span class="badge" style="background: #f1f5f9; color: #64748b;">⏳ Chưa làm</span>
                      </td>
                      <td class="text-center">
                        <button type="button" class="btn btn-sm toggle-flag-summary-btn"
                          data-url="{{ route('vocabulary.sessions.toggle-flag', $item->id) }}"
                          data-flagged="{{ $item->is_flagged ? '1' : '0' }}"
                          style="border-radius: 7px; padding: 2px 8px !important; font-size: 11.5px; {{ $item->is_flagged ? 'background: #fef2f2 !important; color: #dc2626 !important; border: 1px solid #fca5a5 !important;' : 'background: #ffffff !important; color: #64748b !important; border: 1px solid #cbd5e1 !important;' }}">
                          {{ $item->is_flagged ? '🚩 Có' : 'Không' }}
                        </button>
                      </td>
                    </tr>
                  @endforeach
                </tbody>
              </table>
            </div>
          </div>
        @endif

        <!-- All Words Pane -->
        <div class="tab-pane fade" id="allListPane">
          <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0" style="font-size: 13px;">
              <thead>
                <tr>
                  <th class="text-center" style="width: 48px;">#</th>
                  <th>Từ tiếng Anh</th>
                  <th>Nghĩa tiếng Việt</th>
                  <th class="text-center">Kết quả</th>
                  <th class="text-center">Thời gian</th>
                  <th class="text-center">Lọc vòng sau</th>
                </tr>
              </thead>
              <tbody>
                @foreach($items as $item)
                  <tr>
                    <td class="text-center text-muted font-monospace">{{ $item->item_order }}</td>
                    <td>
                      <a href="{{ route('vocabulary.show', $item->word_id) }}" target="_blank"
                        class="fw-bold text-primary text-decoration-none">
                        {{ $item->expected_word }}
                      </a>
                    </td>
                    <td>{{ $item->expected_meaning ?: '—' }}</td>
                    <td class="text-center">
                      @if($item->result === 'correct')
                        <span class="badge" style="background: #dcfce7; color: #166534;">✅ Đúng</span>
                      @elseif($item->result === 'wrong')
                        <span class="badge" style="background: #fee2e2; color: #991b1b;">❌ Sai</span>
                      @elseif($item->result === 'skipped')
                        <span class="badge" style="background: #fef3c7; color: #92400e;">⏭ Bỏ qua</span>
                      @else
                        <span class="badge" style="background: #f1f5f9; color: #64748b;">Chưa làm</span>
                      @endif
                    </td>
                    <td class="text-center font-monospace small text-muted">{{ $item->time_spent_seconds }}s</td>
                    <td class="text-center">
                      <button type="button" class="btn btn-sm toggle-flag-summary-btn"
                        data-url="{{ route('vocabulary.sessions.toggle-flag', $item->id) }}"
                        data-flagged="{{ $item->is_flagged ? '1' : '0' }}"
                        style="border-radius: 7px; padding: 2px 8px !important; font-size: 11.5px; {{ $item->is_flagged ? 'background: #fef2f2 !important; color: #dc2626 !important; border: 1px solid #fca5a5 !important;' : 'background: #ffffff !important; color: #64748b !important; border: 1px solid #cbd5e1 !important;' }}">
                        {{ $item->is_flagged ? '🚩 Có' : 'Không' }}
                      </button>
                    </td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>

  <script>
    (function () {
      const csrfToken = @json(csrf_token());

      // Speak buttons
      document.querySelectorAll('.speak-summary-btn').forEach(btn => {
        btn.addEventListener('click', () => {
          const w = btn.dataset.word;
          if (w && 'speechSynthesis' in window) {
            window.speechSynthesis.cancel();
            const u = new SpeechSynthesisUtterance(w);
            u.lang = 'en-US';
            window.speechSynthesis.speak(u);
          }
        });
      });

      // Toggle flag buttons
      document.querySelectorAll('.toggle-flag-summary-btn').forEach(btn => {
        btn.addEventListener('click', async () => {
          const res = await fetch(btn.dataset.url, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
          });
          if (!res.ok) return;
          const data = await res.json();
          const flagged = !!data.is_flagged;
          btn.dataset.flagged = flagged ? '1' : '0';
          btn.textContent = flagged ? '🚩 Ưu tiên ôn' : 'Đánh dấu lại';
          btn.style.setProperty('background', flagged ? '#fef2f2' : '#f8fafc', 'important');
          btn.style.setProperty('color', flagged ? '#dc2626' : '#64748b', 'important');
          btn.style.setProperty('border-color', flagged ? '#fca5a5' : '#cbd5e1', 'important');
        });
      });

      // Break Timer (5m / 10m)
      let breakInterval = null;
      let breakRemaining = 300;
      const display = document.getElementById('breakTimerDisplay');
      const stopBtn = document.getElementById('stopBreakBtn');

      function startBreak(minutes) {
        if (breakInterval) clearInterval(breakInterval);
        breakRemaining = minutes * 60;
        stopBtn.classList.remove('d-none');
        renderBreak();
        breakInterval = setInterval(() => {
          breakRemaining--;
          renderBreak();
          if (breakRemaining <= 0) {
            clearInterval(breakInterval);
            breakInterval = null;
            stopBtn.classList.add('d-none');
            display.textContent = 'Hết giờ nghỉ!';
          }
        }, 1000);
      }

      function renderBreak() {
        const m = Math.floor(Math.max(0, breakRemaining) / 60);
        const s = Math.max(0, breakRemaining) % 60;
        display.textContent = String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
      }

      document.getElementById('startBreak5Btn').addEventListener('click', () => startBreak(5));
      document.getElementById('startBreak10Btn').addEventListener('click', () => startBreak(10));
      stopBtn.addEventListener('click', () => {
        if (breakInterval) clearInterval(breakInterval);
        breakInterval = null;
        stopBtn.classList.add('d-none');
      });
    })();
  </script>
@endsection