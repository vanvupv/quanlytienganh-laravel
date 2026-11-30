@extends('vocabularies.vocabulary')

@section('title', $session->title)

@section('content_voca')
  <style>
    .practice-sticky-bar {
      position: sticky;
      top: 72px;
      z-index: 20;
      background: rgba(255, 255, 255, 0.96);
      backdrop-filter: blur(8px);
      border: 1px solid #e2e8f0;
      border-radius: 16px;
      box-shadow: 0 6px 20px rgba(15, 23, 42, 0.06);
    }
    .mode-pill-btn {
      border-radius: 9px !important;
      font-size: 12.5px !important;
      font-weight: 600 !important;
      padding: 6px 12px !important;
      border: 1px solid #cbd5e1 !important;
      background: #ffffff !important;
      color: #334155 !important;
    }
    .mode-pill-btn.active {
      background: #2563eb !important;
      color: #ffffff !important;
      border-color: #2563eb !important;
    }
    .word-dot {
      width: 28px;
      height: 28px;
      border-radius: 7px;
      font-size: 11px;
      font-weight: 600;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      cursor: pointer;
      border: 1px solid #cbd5e1;
      background: #f8fafc;
      color: #475569;
      transition: all 0.14s ease;
    }
    .word-dot.is-current {
      border: 2px solid #2563eb !important;
      box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.18);
      transform: scale(1.06);
    }
    .word-dot.is-correct {
      background: #dcfce7;
      border-color: #86efac;
      color: #166534;
    }
    .word-dot.is-wrong {
      background: #fee2e2;
      border-color: #fca5a5;
      color: #991b1b;
    }
    .word-dot.is-skipped {
      background: #fef3c7;
      border-color: #fcd34d;
      color: #92400e;
    }
    .word-dot.is-filled {
      background: #dbeafe;
      border-color: #93c5fd;
      color: #1d4ed8;
    }
    .diff-ok { color: #166534; background: #dcfce7; border-radius: 3px; padding: 0 2px; }
    .diff-bad { color: #991b1b; background: #fee2e2; border-radius: 3px; padding: 0 2px; text-decoration: underline wavy #dc2626; }

    /* Excel-style Spreadsheet Mode */
    .excel-table-wrap {
      max-height: 580px;
      overflow-y: auto;
      border: 1px solid #cbd5e1;
      border-radius: 10px;
      background: #ffffff;
    }
    .excel-sheet-table {
      width: 100%;
      border-collapse: separate;
      border-spacing: 0;
      font-size: 13.5px;
      margin-bottom: 0;
    }
    .excel-sheet-table thead th {
      position: sticky;
      top: 0;
      z-index: 5;
      background: #f1f5f9;
      color: #1e293b;
      font-weight: 700;
      font-size: 12.5px;
      border-bottom: 2px solid #cbd5e1;
      border-right: 1px solid #cbd5e1;
      padding: 8px 10px;
      white-space: nowrap;
    }
    .excel-sheet-table thead th:last-child {
      border-right: none;
    }
    .excel-sheet-table tbody td {
      border-bottom: 1px solid #e2e8f0;
      border-right: 1px solid #e2e8f0;
      padding: 0;
      vertical-align: middle;
    }
    .excel-sheet-table tbody td:last-child {
      border-right: none;
    }
    .excel-sheet-table tbody td.excel-static-cell {
      padding: 6px 10px;
    }
    .excel-sheet-table tbody tr.excel-row-active {
      background: #f8fafc;
      box-shadow: inset 3px 0 0 #2563eb;
    }
    .excel-sheet-table tbody tr.excel-row-filled {
      background: #e0f2fe;
    }
    .excel-sheet-table tbody tr.excel-row-filled .excel-row-num {
      background: #bae6fd;
      color: #0369a1;
    }
    .excel-sheet-table tbody tr.excel-row-filled .excel-cell-input {
      background: #f0f9ff;
      color: #0c4a6e;
      font-weight: 500;
    }
    .excel-sheet-table tbody tr.excel-row-filled .excel-cell-input:focus {
      background: #ffffff;
    }
    .excel-sheet-table tbody tr.excel-row-correct {
      background: #f0fdf4;
    }
    .excel-sheet-table tbody tr.excel-row-wrong {
      background: #fef2f2;
    }
    .excel-sheet-table tbody tr.excel-row-skipped {
      background: #fffbeb;
    }
    .excel-cell-input {
      width: 100%;
      height: 100%;
      min-height: 38px;
      border: 2px solid transparent;
      background: transparent;
      padding: 6px 10px;
      font-size: 13.5px;
      color: #0f172a;
      outline: none;
      transition: border-color 0.12s ease, background 0.12s ease;
    }
    .excel-cell-input:focus {
      border-color: #2563eb;
      background: #ffffff;
      box-shadow: inset 0 0 0 1px rgba(37, 99, 235, 0.15);
    }
    .excel-cell-input::placeholder {
      color: #94a3b8;
      font-size: 12.5px;
    }
    .excel-row-num {
      background: #f8fafc;
      color: #64748b;
      font-weight: 600;
      text-align: center;
      user-select: none;
    }
    .excel-row-active .excel-row-num {
      background: #dbeafe;
      color: #1d4ed8;
    }
  </style>

  <div class="container-fluid px-0">
    <!-- Top Sticky HUD -->
    <div class="practice-sticky-bar p-3 mb-4">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
          <div class="d-flex align-items-center gap-2">
            <a href="{{ route('vocabulary.sessions.index') }}"
               class="btn btn-sm"
               style="border-radius: 8px; padding: 4px 10px !important; font-size: 12px; background: #f8fafc !important; color: #475569 !important; border: 1px solid #cbd5e1 !important;">
              ← Danh sách phiên
            </a>
            <h5 class="fw-bold text-dark mb-0" style="font-size: 16px;">{{ $session->title }}</h5>
          </div>
          <div class="d-flex flex-wrap align-items-center gap-3 mt-2 small">
            <span>Tiến độ: <strong id="hudProgressText">0 / {{ $session->total_words }}</strong></span>
            <span class="text-success fw-semibold">✅ Đúng: <span id="hudCorrectCount">{{ $session->correct_count }}</span></span>
            <span class="text-danger fw-semibold">❌ Chưa nhớ/Sai: <span id="hudWrongCount">{{ $session->wrong_count }}</span></span>
            <span class="text-warning fw-semibold">⏭ Bỏ qua: <span id="hudSkippedCount">{{ $session->skipped_count }}</span></span>
            <span class="text-muted">Nhịp từ này: <strong id="hudWordPace" class="font-monospace">0s</strong> <span class="text-muted">(chuẩn 18s)</span></span>
          </div>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
          <!-- Countdown Timer (30:00) -->
          <div class="px-3 py-2 rounded-3 d-flex align-items-center gap-2" id="timerBadgeBox"
               style="background: #f8fafc; border: 1px solid #cbd5e1;">
            <span>⏱️</span>
            <span id="countdownDisplay" class="fw-bold font-monospace" style="font-size: 17px; color: #0f172a;">
              {{ str_pad((string) $session->target_minutes, 2, '0', STR_PAD_LEFT) }}:00
            </span>
            <button type="button" id="togglePauseBtn" class="btn btn-sm"
                    style="border-radius: 6px; padding: 2px 8px !important; font-size: 11.5px; background: #ffffff !important; color: #334155 !important; border: 1px solid #cbd5e1 !important;">
              ⏸ Tạm dừng
            </button>
          </div>

          <form action="{{ route('vocabulary.sessions.complete', $session->id) }}" method="POST" id="completeSessionForm">
            @csrf
            <input type="hidden" name="duration_seconds" id="completeDurationInput" value="{{ $session->duration_seconds }}">
            <button type="submit" class="btn btn-sm fw-semibold px-3 py-2"
                    style="border-radius: 10px; background: #059669 !important; color: #ffffff !important; border: none !important;">
              ✅ Kết thúc & Tổng kết
            </button>
          </form>
        </div>
      </div>

      <div class="progress mt-2" style="height: 6px; border-radius: 99px; background: #e2e8f0;">
        <div id="hudProgressBar" class="progress-bar" style="width: 0%; background: #2563eb; border-radius: 99px; transition: width 0.25s ease;"></div>
      </div>
    </div>

    <!-- Mode Switcher & Options -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
      <div class="d-flex flex-wrap gap-2">
        <button type="button" class="btn mode-pill-btn" data-mode="excel">📊 Bảng Excel (Điền nghĩa)</button>
        <button type="button" class="btn mode-pill-btn active" data-mode="typing">✍️ Gõ Từ + Nghĩa (Chuẩn)</button>
        <button type="button" class="btn mode-pill-btn" data-mode="paper">📝 Viết tay ra giấy + Chấm nhanh</button>
        <button type="button" class="btn mode-pill-btn" data-mode="sheet">📋 Xem danh sách {{ $session->total_words }} từ</button>
      </div>

      <div class="d-flex flex-wrap align-items-center gap-3 small">
        <div class="d-flex align-items-center gap-1" id="promptStyleWrap">
          <span class="text-muted">Gợi ý:</span>
          <select id="promptStyleSelect" class="form-select form-select-sm" style="width: auto; font-size: 12.5px; border-radius: 8px; padding: 4px 26px 4px 10px !important;">
            <option value="meaning_to_both">Nhìn Nghĩa → Gõ Từ + Nghĩa</option>
            <option value="word_to_both">Nhìn Từ → Chép Từ + Gõ Nghĩa</option>
            <option value="audio_to_both">Nghe Phát âm → Gõ Từ + Nghĩa</option>
          </select>
        </div>
        <label class="form-check form-switch mb-0 d-flex align-items-center gap-2" style="cursor: pointer;">
          <input class="form-check-input" type="checkbox" id="autoSpeakToggle" checked>
          <span class="text-muted">🔊 Tự đọc phát âm</span>
        </label>
      </div>
    </div>

    <div class="row g-4">
      <!-- Main Practice Area -->
      <div class="col-12 col-lg-8 col-xl-9">
        <!-- MODE 1 & MODE 2 CARD -->
        <div id="singleCardContainer" class="card border-0 shadow-sm p-4" style="border-radius: 18px; border: 1px solid #e2e8f0 !important;">
          <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
            <div class="d-flex align-items-center gap-2">
              <span class="badge rounded-pill px-3 py-1" id="cardIndexBadge" style="background: #eff6ff; color: #1d4ed8; font-size: 12.5px;">
                Từ 1 / {{ $session->total_words }}
              </span>
              <span class="badge rounded-pill" id="cardPosBadge" style="background: #f1f5f9; color: #475569; font-size: 11.5px;"></span>
              <a href="#" id="cardDetailLink" target="_blank" class="small text-decoration-none text-muted">🔗 Xem chi tiết từ</a>
            </div>
            <div class="d-flex align-items-center gap-2">
              <button type="button" id="speakWordBtn" class="btn btn-sm fw-semibold"
                      style="border-radius: 8px; padding: 5px 12px !important; font-size: 12.5px; background: #eff6ff !important; color: #1d4ed8 !important; border: 1px solid #bfdbfe !important;">
                🔊 Nghe phát âm
              </button>
              <button type="button" id="toggleFlagCurrentBtn" class="btn btn-sm fw-semibold"
                      style="border-radius: 8px; padding: 5px 12px !important; font-size: 12.5px; background: #ffffff !important; color: #64748b !important; border: 1px solid #cbd5e1 !important;">
                🚩 Đánh dấu ôn lại
              </button>
            </div>
          </div>

          <!-- Prompt Area -->
          <div class="text-center py-3 px-3 rounded-4 mb-4" style="background: #f8fafc; border: 1px solid #e2e8f0;">
            <div class="text-muted small mb-1" id="promptLabel">Gợi ý nghĩa tiếng Việt — Hãy ghi lại Từ tiếng Anh & Nghĩa:</div>
            <div class="fw-bold text-dark" id="promptMainText" style="font-size: 26px; letter-spacing: 0.2px;">...</div>
            <div class="text-muted font-monospace small mt-1" id="promptSubText"></div>
          </div>

          <!-- MODE 1: TYPING INPUTS -->
          <div id="typingModeBox">
            <div class="row g-3 mb-3">
              <div class="col-12 col-md-6">
                <label for="inputWord" class="form-label fw-semibold small text-dark mb-1">
                  1. Ghi Từ tiếng Anh (Chính tả) <span class="text-danger">*</span>
                </label>
                <input type="text" id="inputWord" class="form-control form-control-lg"
                       placeholder="Nhập từ tiếng Anh..." autocomplete="off" spellcheck="false"
                       style="border-radius: 10px; font-size: 17px; font-weight: 600;">
              </div>
              <div class="col-12 col-md-6">
                <label for="inputMeaning" class="form-label fw-semibold small text-dark mb-1">
                  2. Ghi Nghĩa tiếng Việt
                </label>
                <input type="text" id="inputMeaning" class="form-control form-control-lg"
                       placeholder="Nhập nghĩa tiếng Việt..." autocomplete="off"
                       style="border-radius: 10px; font-size: 16px;">
              </div>
            </div>

            <!-- Feedback Box (appears after checking) -->
            <div id="typingFeedbackBox" class="d-none p-3 rounded-3 mb-3">
              <div class="d-flex justify-content-between align-items-center mb-2">
                <div id="feedbackStatusTitle" class="fw-bold" style="font-size: 15px;"></div>
                <div class="d-flex gap-2">
                  <button type="button" id="overrideCorrectBtn" class="btn btn-sm"
                          style="border-radius: 7px; padding: 3px 10px !important; font-size: 12px; background: #dcfce7 !important; color: #166534 !important; border: 1px solid #86efac !important;">
                    ✓ Tính là Đúng
                  </button>
                  <button type="button" id="overrideWrongBtn" class="btn btn-sm"
                          style="border-radius: 7px; padding: 3px 10px !important; font-size: 12px; background: #fee2e2 !important; color: #991b1b !important; border: 1px solid #fca5a5 !important;">
                    ✗ Đánh dấu Sai
                  </button>
                </div>
              </div>
              <div class="row g-2 small">
                <div class="col-md-6">
                  <span class="text-muted">Đáp án Từ:</span>
                  <strong id="fbExpectedWord" class="ms-1 text-dark" style="font-size: 15px;"></strong>
                  <div id="fbSpellingDiff" class="mt-1 font-monospace"></div>
                </div>
                <div class="col-md-6">
                  <span class="text-muted">Đáp án Nghĩa:</span>
                  <strong id="fbExpectedMeaning" class="ms-1 text-dark"></strong>
                </div>
              </div>
            </div>

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
              <div class="d-flex gap-2">
                <button type="button" id="prevWordBtn" class="btn btn-sm fw-semibold px-3 py-2"
                        style="border-radius: 9px; background: #ffffff !important; color: #334155 !important; border: 1px solid #cbd5e1 !important;">
                  ← Từ trước
                </button>
                <button type="button" id="skipWordBtn" class="btn btn-sm fw-semibold px-3 py-2"
                        style="border-radius: 9px; background: #fef3c7 !important; color: #92400e !important; border: 1px solid #fcd34d !important;">
                  ⏭ Chưa nhớ / Bỏ qua
                </button>
              </div>
              <div class="d-flex gap-2">
                <button type="button" id="checkAnswerBtn" class="btn btn-primary fw-semibold px-4 py-2" style="border-radius: 10px;">
                  Kiểm tra (Enter)
                </button>
                <button type="button" id="nextWordBtn" class="btn fw-semibold px-4 py-2 d-none"
                        style="border-radius: 10px; background: #059669 !important; color: #ffffff !important; border: none !important;">
                  Từ tiếp theo (Enter) →
                </button>
              </div>
            </div>
            <div class="text-muted mt-2" style="font-size: 12px;">
              💡 Mẹo đạt chuẩn 18 giây/từ: Gõ Từ → bấm <code>Tab</code> gõ Nghĩa → bấm <code>Enter</code> để chấm → bấm <code>Enter</code> lần nữa để qua từ kế tiếp!
            </div>
          </div>

          <!-- MODE 2: PAPER MODE (Viết tay ra giấy + Chấm nhanh) -->
          <div id="paperModeBox" class="d-none">
            <div class="text-center mb-3">
              <button type="button" id="revealPaperAnswerBtn" class="btn fw-semibold px-4 py-2"
                      style="border-radius: 10px; background: #eff6ff !important; color: #1d4ed8 !important; border: 1px solid #93c5fd !important;">
                👁️ Hiện đáp án (Space)
              </button>
            </div>
            <div id="paperAnswerReveal" class="d-none p-3 rounded-3 mb-3 text-center" style="background: #f0fdf4; border: 1px solid #bbf7d0;">
              <div class="fw-bold text-dark" id="paperAnsWord" style="font-size: 22px;"></div>
              <div class="text-muted font-monospace small" id="paperAnsPhonetic"></div>
              <div class="fw-semibold mt-1" id="paperAnsMeaning" style="font-size: 16px; color: #0f172a;"></div>
            </div>
            <div class="d-flex flex-wrap justify-content-center gap-3">
              <button type="button" id="paperMarkCorrectBtn" class="btn fw-semibold px-4 py-2"
                      style="border-radius: 10px; background: #16a34a !important; color: #ffffff !important; border: none !important;">
                ✅ Đã viết đúng & nhớ nghĩa (Phím 1)
              </button>
              <button type="button" id="paperMarkWrongBtn" class="btn fw-semibold px-4 py-2"
                      style="border-radius: 10px; background: #dc2626 !important; color: #ffffff !important; border: none !important;">
                ❌ Chưa nhớ / Viết sai — Lọc vòng sau (Phím 2)
              </button>
            </div>
          </div>
        </div>

        <!-- MODE 4: EXCEL SPREADSHEET MODE (Danh sách từ & điền nghĩa như Excel) -->
        <div id="excelModeContainer" class="d-none card border-0 shadow-sm p-3" style="border-radius: 18px; border: 1px solid #e2e8f0 !important;">
          <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 pb-2 border-bottom">
            <div class="d-flex flex-wrap align-items-center gap-2">
              <h6 class="fw-bold text-dark mb-0">📊 Bảng ôn tập kiểu Excel</h6>
              <select id="excelDirectionSelect" class="form-select form-select-sm" style="width: auto; font-size: 12.5px; border-radius: 8px; padding: 4px 26px 4px 10px !important;">
                <option value="word_to_meaning" selected>Nhìn Từ → Điền Nghĩa</option>
                <option value="meaning_to_word">Nhìn Nghĩa → Điền Từ tiếng Anh</option>
                <option value="both_from_meaning">Nhìn Nghĩa → Điền Từ + Nghĩa</option>
              </select>
              <select id="excelFilterSelect" class="form-select form-select-sm" style="width: auto; font-size: 12.5px; border-radius: 8px; padding: 4px 26px 4px 10px !important;">
                <option value="all">Tất cả ({{ $session->total_words }})</option>
                <option value="pending">Chưa làm</option>
                <option value="wrong_skipped">Sai / Bỏ qua</option>
                <option value="correct">Đã đúng</option>
              </select>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
              <label class="form-check form-switch mb-0 d-flex align-items-center gap-1 small text-muted" style="cursor: pointer;" title="Khi bật, bấm Enter sẽ chấm ngay dòng đó và nhảy xuống dòng tiếp theo">
                <input class="form-check-input" type="checkbox" id="excelAutoCheckToggle">
                <span>Chấm khi bấm Enter</span>
              </label>
              <button type="button" id="excelToggleAnswersBtn" class="btn btn-sm fw-semibold"
                      style="border-radius: 8px; padding: 5px 10px !important; font-size: 12px; background: #ffffff !important; color: #334155 !important; border: 1px solid #cbd5e1 !important;">
                👁️ Hiện đáp án
              </button>
              <button type="button" id="excelGradeAllBtn" class="btn btn-sm fw-semibold px-3"
                      style="border-radius: 8px; padding: 5px 12px !important; font-size: 12.5px; background: #2563eb !important; color: #ffffff !important; border: none !important;">
                ✅ Chấm tất cả đã điền
              </button>
            </div>
          </div>

          <div id="excelSaveBanner" class="d-none alert py-2 px-3 mb-2 small" style="border-radius: 10px;"></div>

          <div class="excel-table-wrap">
            <table class="excel-sheet-table">
              <thead id="excelTableHead"></thead>
              <tbody id="excelTableBody"></tbody>
            </table>
          </div>

          <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-2 text-muted" style="font-size: 12px;">
            <span>💡 Phím tắt kiểu Excel: <code>Enter</code> / <code>↓</code> xuống dòng kế tiếp • <code>↑</code> lên dòng trên • <code>Tab</code> sang ô bên cạnh • <code>Ctrl+Enter</code> chấm ngay dòng đang gõ.</span>
            <span id="excelFilledCounter" class="fw-semibold text-primary"></span>
          </div>
        </div>

        <!-- MODE 3: SHEET VIEW (Danh sách 100 từ) -->
        <div id="sheetModeContainer" class="d-none card border-0 shadow-sm p-3" style="border-radius: 18px; border: 1px solid #e2e8f0 !important;">
          <div class="d-flex justify-content-between align-items-center mb-2 px-1">
            <h6 class="fw-bold text-dark mb-0">📋 Toàn bộ {{ $session->total_words }} từ trong phiên</h6>
            <span class="small text-muted">Nhấn vào bất kỳ dòng nào để ôn từ đó, hoặc tick nhanh Đúng/Sai</span>
          </div>
          <div class="table-responsive" style="max-height: 540px; overflow-y: auto;">
            <table class="table table-sm table-hover align-middle mb-0" style="font-size: 13px;">
              <thead>
                <tr>
                  <th class="text-center" style="width: 48px;">#</th>
                  <th>Từ tiếng Anh</th>
                  <th>Nghĩa tiếng Việt</th>
                  <th class="text-center" style="width: 110px;">Trạng thái</th>
                  <th class="text-center" style="width: 150px;">Chấm nhanh</th>
                </tr>
              </thead>
              <tbody id="sheetTableBody"></tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- Right Sidebar: 100-word Navigator Grid -->
      <div class="col-12 col-lg-4 col-xl-3">
        <div class="card border-0 shadow-sm p-3" style="border-radius: 16px; border: 1px solid #e2e8f0 !important;">
          <div class="d-flex justify-content-between align-items-center mb-2">
            <h6 class="fw-bold text-dark mb-0" style="font-size: 13.5px;">🧭 Bản đồ {{ $session->total_words }} từ</h6>
            <button type="button" id="jumpNextPendingBtn" class="btn btn-sm"
                    style="border-radius: 7px; padding: 2px 8px !important; font-size: 11.5px; background: #eff6ff !important; color: #2563eb !important; border: 1px solid #bfdbfe !important;">
              Từ chưa làm
            </button>
          </div>
          <div id="wordNavigatorGrid" class="d-flex flex-wrap gap-1 mb-3" style="max-height: 360px; overflow-y: auto;"></div>
          <div class="d-flex flex-wrap gap-2 small text-muted pt-2 border-top" style="font-size: 11.5px;">
            <span><span class="badge" style="background: #dcfce7; color: #166534;">■</span> Đúng</span>
            <span><span class="badge" style="background: #fee2e2; color: #991b1b;">■</span> Sai/Chưa nhớ</span>
            <span><span class="badge" style="background: #fef3c7; color: #92400e;">■</span> Bỏ qua</span>
            <span><span class="badge" style="background: #dbeafe; color: #1d4ed8;">■</span> Đã điền</span>
            <span><span class="badge" style="background: #f1f5f9; color: #64748b;">■</span> Chưa làm</span>
          </div>
        </div>
      </div>
    </div>
  </div>

  <script>
    (function () {
      const items = @json($itemsPayload);
      const saveUrl = @json(route('vocabulary.sessions.save-item', $session->id));
      const saveBulkUrl = @json(route('vocabulary.sessions.save-items-bulk', $session->id));
      const csrfToken = @json(csrf_token());
      const targetSeconds = {{ (int) $session->target_minutes * 60 }};
      let elapsedSeconds = {{ (int) $session->duration_seconds }};

      let currentIndex = items.findIndex(it => it.result === 'pending');
      if (currentIndex < 0) currentIndex = 0;

      let currentMode = 'typing'; // excel | typing | paper | sheet
      let isPaused = false;
      let wordTimerSeconds = 0;
      let isCheckedCurrent = false;
      let excelShowAllAnswers = false;
      const dirtyExcelIndices = new Set();

      // DOM refs
      const hudProgressText = document.getElementById('hudProgressText');
      const hudProgressBar = document.getElementById('hudProgressBar');
      const hudCorrectCount = document.getElementById('hudCorrectCount');
      const hudWrongCount = document.getElementById('hudWrongCount');
      const hudSkippedCount = document.getElementById('hudSkippedCount');
      const hudWordPace = document.getElementById('hudWordPace');
      const countdownDisplay = document.getElementById('countdownDisplay');
      const timerBadgeBox = document.getElementById('timerBadgeBox');
      const togglePauseBtn = document.getElementById('togglePauseBtn');
      const completeDurationInput = document.getElementById('completeDurationInput');

      const singleCardContainer = document.getElementById('singleCardContainer');
      const sheetModeContainer = document.getElementById('sheetModeContainer');
      const excelModeContainer = document.getElementById('excelModeContainer');
      const typingModeBox = document.getElementById('typingModeBox');
      const paperModeBox = document.getElementById('paperModeBox');
      const promptStyleSelect = document.getElementById('promptStyleSelect');
      const promptStyleWrap = document.getElementById('promptStyleWrap');
      const autoSpeakToggle = document.getElementById('autoSpeakToggle');
      const completeSessionForm = document.getElementById('completeSessionForm');

      const excelDirectionSelect = document.getElementById('excelDirectionSelect');
      const excelFilterSelect = document.getElementById('excelFilterSelect');
      const excelAutoCheckToggle = document.getElementById('excelAutoCheckToggle');
      const excelToggleAnswersBtn = document.getElementById('excelToggleAnswersBtn');
      const excelGradeAllBtn = document.getElementById('excelGradeAllBtn');
      const excelSaveBanner = document.getElementById('excelSaveBanner');
      const excelTableHead = document.getElementById('excelTableHead');
      const excelTableBody = document.getElementById('excelTableBody');
      const excelFilledCounter = document.getElementById('excelFilledCounter');

      const cardIndexBadge = document.getElementById('cardIndexBadge');
      const cardPosBadge = document.getElementById('cardPosBadge');
      const cardDetailLink = document.getElementById('cardDetailLink');
      const speakWordBtn = document.getElementById('speakWordBtn');
      const toggleFlagCurrentBtn = document.getElementById('toggleFlagCurrentBtn');
      const promptLabel = document.getElementById('promptLabel');
      const promptMainText = document.getElementById('promptMainText');
      const promptSubText = document.getElementById('promptSubText');

      const inputWord = document.getElementById('inputWord');
      const inputMeaning = document.getElementById('inputMeaning');
      const typingFeedbackBox = document.getElementById('typingFeedbackBox');
      const feedbackStatusTitle = document.getElementById('feedbackStatusTitle');
      const fbExpectedWord = document.getElementById('fbExpectedWord');
      const fbExpectedMeaning = document.getElementById('fbExpectedMeaning');
      const fbSpellingDiff = document.getElementById('fbSpellingDiff');
      const checkAnswerBtn = document.getElementById('checkAnswerBtn');
      const nextWordBtn = document.getElementById('nextWordBtn');
      const prevWordBtn = document.getElementById('prevWordBtn');
      const skipWordBtn = document.getElementById('skipWordBtn');
      const overrideCorrectBtn = document.getElementById('overrideCorrectBtn');
      const overrideWrongBtn = document.getElementById('overrideWrongBtn');

      const revealPaperAnswerBtn = document.getElementById('revealPaperAnswerBtn');
      const paperAnswerReveal = document.getElementById('paperAnswerReveal');
      const paperAnsWord = document.getElementById('paperAnsWord');
      const paperAnsPhonetic = document.getElementById('paperAnsPhonetic');
      const paperAnsMeaning = document.getElementById('paperAnsMeaning');
      const paperMarkCorrectBtn = document.getElementById('paperMarkCorrectBtn');
      const paperMarkWrongBtn = document.getElementById('paperMarkWrongBtn');

      const wordNavigatorGrid = document.getElementById('wordNavigatorGrid');
      const sheetTableBody = document.getElementById('sheetTableBody');
      const jumpNextPendingBtn = document.getElementById('jumpNextPendingBtn');

      // Speech helper
      function speakText(text) {
        if (!text || !('speechSynthesis' in window)) return;
        try {
          window.speechSynthesis.cancel();
          const utter = new SpeechSynthesisUtterance(text);
          utter.lang = 'en-US';
          utter.rate = 0.95;
          window.speechSynthesis.speak(utter);
        } catch (e) {}
      }

      // Normalize helpers
      function normalizeWord(str) {
        return (str || '').toLowerCase().trim().replace(/\s+/g, ' ');
      }
      function normalizeMeaning(str) {
        return (str || '')
          .toLowerCase()
          .normalize('NFD').replace(/[\u0300-\u036f]/g, '')
          .replace(/đ/g, 'd')
          .replace(/[^a-z0-9\s]/g, ' ')
          .replace(/\s+/g, ' ')
          .trim();
      }
      function hasExpectedMeaning(expected) {
        const exp = (expected || '').trim();
        return exp !== '' && exp !== '—';
      }
      function isMeaningMatch(typed, expected, allowEmptyExpected = true) {
        const exp = (expected || '').trim();
        if (!exp || exp === '—') return allowEmptyExpected;
        const tNorm = normalizeMeaning(typed);
        if (!tNorm) return false;
        const eNorm = normalizeMeaning(exp);
        if (tNorm === eNorm) return true;
        if (tNorm.length >= 2 && (eNorm.includes(tNorm) || tNorm.includes(eNorm))) return true;
        // So khớp theo từng nét nghĩa tách bằng dấu ; , /
        const parts = exp.split(/[;,\/()]+/).map(p => normalizeMeaning(p)).filter(p => p.length >= 2);
        return parts.some(p => tNorm === p || (tNorm.length >= 2 && (tNorm.includes(p) || p.includes(tNorm))));
      }

      function buildSpellingDiffHtml(typed, expected) {
        const t = (typed || '').trim();
        const e = (expected || '').trim();
        if (!t) return '<span class="text-danger fst-italic">(chưa nhập)</span>';
        let html = '';
        const maxLen = Math.max(t.length, e.length);
        for (let i = 0; i < maxLen; i++) {
          const tc = t[i] || '';
          const ec = e[i] || '';
          if (tc.toLowerCase() === ec.toLowerCase() && tc !== '') {
            html += '<span class="diff-ok">' + escapeHtml(tc) + '</span>';
          } else if (tc !== '') {
            html += '<span class="diff-bad">' + escapeHtml(tc) + '</span>';
          }
        }
        return 'Bạn gõ: ' + html;
      }

      function escapeHtml(s) {
        return String(s || '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
      }

      function formatMMSS(sec) {
        const abs = Math.abs(sec);
        const m = Math.floor(abs / 60);
        const s = abs % 60;
        return (sec < 0 ? '-' : '') + String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
      }

      function updateTimerUI() {
        const remaining = targetSeconds - elapsedSeconds;
        countdownDisplay.textContent = formatMMSS(remaining);
        completeDurationInput.value = elapsedSeconds;

        if (remaining <= 0) {
          timerBadgeBox.style.background = '#fef2f2';
          timerBadgeBox.style.borderColor = '#fca5a5';
          countdownDisplay.style.color = '#dc2626';
        } else if (remaining <= 300) {
          timerBadgeBox.style.background = '#fffbeb';
          timerBadgeBox.style.borderColor = '#fcd34d';
          countdownDisplay.style.color = '#d97706';
        } else {
          timerBadgeBox.style.background = '#f8fafc';
          timerBadgeBox.style.borderColor = '#cbd5e1';
          countdownDisplay.style.color = '#0f172a';
        }
      }

      setInterval(function () {
        if (isPaused) return;
        elapsedSeconds++;
        wordTimerSeconds++;
        updateTimerUI();
        hudWordPace.textContent = wordTimerSeconds + 's';
        hudWordPace.style.color = wordTimerSeconds > 18 ? '#d97706' : '#059669';
      }, 1000);

      togglePauseBtn.addEventListener('click', function () {
        isPaused = !isPaused;
        togglePauseBtn.textContent = isPaused ? '▶ Tiếp tục' : '⏸ Tạm dừng';
      });

      function updateHudStats() {
        const correct = items.filter(i => i.result === 'correct').length;
        const wrong = items.filter(i => i.result === 'wrong').length;
        const skipped = items.filter(i => i.result === 'skipped').length;
        const done = correct + wrong + skipped;

        hudCorrectCount.textContent = correct;
        hudWrongCount.textContent = wrong;
        hudSkippedCount.textContent = skipped;
        hudProgressText.textContent = done + ' / ' + items.length;
        hudProgressBar.style.width = (items.length ? Math.round((done / items.length) * 100) : 0) + '%';
      }

      function renderNavigator() {
        wordNavigatorGrid.innerHTML = '';
        items.forEach((it, idx) => {
          const dot = document.createElement('button');
          dot.type = 'button';
          dot.className = 'word-dot';
          if (idx === currentIndex) dot.classList.add('is-current');
          if (it.result === 'correct') dot.classList.add('is-correct');
          else if (it.result === 'wrong') dot.classList.add('is-wrong');
          else if (it.result === 'skipped') dot.classList.add('is-skipped');
          else if (hasExcelInputForDirection(it, excelDirectionSelect ? excelDirectionSelect.value : 'word_to_meaning')) {
            dot.classList.add('is-filled');
          }
          dot.textContent = it.item_order;
          dot.title = '#' + it.item_order + ': ' + it.expected_word;
          dot.addEventListener('click', () => {
            currentIndex = idx;
            if (currentMode === 'excel') {
              focusExcelRow(idx);
            } else if (currentMode === 'sheet') {
              switchMode('typing');
            } else {
              renderCurrentCard();
            }
          });
          wordNavigatorGrid.appendChild(dot);
        });
      }

      // ================= EXCEL SPREADSHEET MODE =================
      function getExcelRowStatusBadge(it, dir) {
        if (it.result === 'correct') return '<span class="badge" style="background:#dcfce7;color:#166534;">✅ Đúng</span>';
        if (it.result === 'wrong') return '<span class="badge" style="background:#fee2e2;color:#991b1b;">❌ Sai</span>';
        if (it.result === 'skipped') return '<span class="badge" style="background:#fef3c7;color:#92400e;">⏭ Bỏ qua</span>';
        if (hasExcelInputForDirection(it, dir)) {
          return '<span class="badge" style="background:#dbeafe;color:#1d4ed8;">✏️ Đã điền</span>';
        }
        return '<span class="badge" style="background:#f1f5f9;color:#64748b;">Chưa làm</span>';
      }

      function hasExcelInputForDirection(it, dir) {
        if (dir === 'word_to_meaning') return (it.typed_meaning || '').trim() !== '';
        if (dir === 'meaning_to_word') return (it.typed_word || '').trim() !== '';
        return (it.typed_word || '').trim() !== '' || (it.typed_meaning || '').trim() !== '';
      }

      function evaluateExcelRow(it, dir) {
        if (dir === 'word_to_meaning') {
          if (!hasExpectedMeaning(it.expected_meaning)) {
            return null; // Chưa có nghĩa trong kho từ -> không thể tự chấm đúng/sai
          }
          return isMeaningMatch(it.typed_meaning, it.expected_meaning, false) ? 'correct' : 'wrong';
        }
        if (dir === 'meaning_to_word') {
          return normalizeWord(it.typed_word) === normalizeWord(it.expected_word) ? 'correct' : 'wrong';
        }
        const wordOk = normalizeWord(it.typed_word) === normalizeWord(it.expected_word);
        const meaningOk = isMeaningMatch(it.typed_meaning, it.expected_meaning, true);
        return (wordOk && meaningOk) ? 'correct' : 'wrong';
      }

      function buildExcelResultCellHtml(it, dir) {
        const missingMeaning = dir === 'word_to_meaning' && !hasExpectedMeaning(it.expected_meaning);
        const showAns = excelShowAllAnswers || it.result !== 'pending';
        let answerHtml = '';
        if (missingMeaning) {
          answerHtml = '<div class="small mt-1" style="color:#b45309;font-size:11.5px;">⚠️ Chưa có nghĩa trong kho từ — tự chấm ✓ / ✗</div>';
        } else if (showAns) {
          if (dir === 'word_to_meaning') {
            answerHtml = '<div class="small mt-1 text-dark"><strong>' + escapeHtml(it.expected_meaning || '—') + '</strong></div>';
          } else if (dir === 'meaning_to_word') {
            answerHtml = '<div class="small mt-1"><strong class="text-dark">' + escapeHtml(it.expected_word) + '</strong>' +
              (it.result === 'wrong' ? '<div class="font-monospace" style="font-size:11.5px;">' + buildSpellingDiffHtml(it.typed_word, it.expected_word) + '</div>' : '') +
              '</div>';
          } else {
            answerHtml = '<div class="small mt-1"><strong class="text-dark">' + escapeHtml(it.expected_word) + '</strong>' +
              ' <span class="text-muted">— ' + escapeHtml(it.expected_meaning || '—') + '</span></div>';
          }
        }

        const checkBtnHtml = missingMeaning
          ? ''
          : '<button type="button" tabindex="-1" class="btn btn-sm excel-check-row-btn" title="Chấm dòng này (Ctrl+Enter)" style="padding:2px 7px !important;font-size:11px;background:#eff6ff !important;color:#1d4ed8 !important;border:1px solid #bfdbfe !important;">Chấm</button>';

        return '<div class="d-flex justify-content-between align-items-start gap-2">' +
          '<div>' + getExcelRowStatusBadge(it, dir) + answerHtml + '</div>' +
          '<div class="d-flex gap-1 flex-shrink-0">' +
            checkBtnHtml +
            '<button type="button" tabindex="-1" class="btn btn-sm excel-ok-row-btn" title="Đánh dấu Đúng" style="padding:2px 6px !important;font-size:11px;background:#dcfce7 !important;color:#166534 !important;border:1px solid #86efac !important;">✓</button>' +
            '<button type="button" tabindex="-1" class="btn btn-sm excel-bad-row-btn" title="Đánh dấu Sai" style="padding:2px 6px !important;font-size:11px;background:#fee2e2 !important;color:#991b1b !important;border:1px solid #fca5a5 !important;">✗</button>' +
          '</div>' +
        '</div>';
      }

      function syncNavigatorDotState(idx) {
        const dot = wordNavigatorGrid.children[idx];
        const it = items[idx];
        if (!dot || !it) return;
        dot.classList.remove('is-correct', 'is-wrong', 'is-skipped', 'is-filled');
        if (it.result === 'correct') dot.classList.add('is-correct');
        else if (it.result === 'wrong') dot.classList.add('is-wrong');
        else if (it.result === 'skipped') dot.classList.add('is-skipped');
        else if (hasExcelInputForDirection(it, excelDirectionSelect.value)) {
          dot.classList.add('is-filled');
        }
      }

      function updateExcelFilledCounter() {
        const dir = excelDirectionSelect.value;
        const filled = items.filter(it => hasExcelInputForDirection(it, dir)).length;
        const pendingToGrade = items.filter((it, idx) => hasExcelInputForDirection(it, dir) && (it.result === 'pending' || dirtyExcelIndices.has(idx))).length;
        excelFilledCounter.textContent = 'Đã điền: ' + filled + '/' + items.length + (pendingToGrade > 0 ? (' • Chờ chấm: ' + pendingToGrade) : '');
      }

      function setActiveExcelRowVisual(idx) {
        currentIndex = idx;
        excelTableBody.querySelectorAll('tr.excel-row-active').forEach(r => r.classList.remove('excel-row-active'));
        const row = excelTableBody.querySelector('tr[data-idx="' + idx + '"]');
        if (row) row.classList.add('excel-row-active');

        const dots = wordNavigatorGrid.querySelectorAll('.word-dot');
        dots.forEach((d, i) => d.classList.toggle('is-current', i === idx));
      }

      function updateExcelRowUI(idx) {
        const it = items[idx];
        const tr = excelTableBody.querySelector('tr[data-idx="' + idx + '"]');
        if (!tr || !it) return;
        const dir = excelDirectionSelect.value;
        tr.classList.remove('excel-row-correct', 'excel-row-wrong', 'excel-row-skipped', 'excel-row-filled');
        if (it.result === 'correct') tr.classList.add('excel-row-correct');
        else if (it.result === 'wrong') tr.classList.add('excel-row-wrong');
        else if (it.result === 'skipped') tr.classList.add('excel-row-skipped');
        else if (hasExcelInputForDirection(it, dir)) tr.classList.add('excel-row-filled');

        const resultCell = tr.querySelector('.excel-result-cell');
        if (resultCell) {
          resultCell.innerHTML = buildExcelResultCellHtml(it, dir);
          bindExcelRowActionButtons(tr, idx);
        }
        syncNavigatorDotState(idx);
        updateExcelFilledCounter();
      }

      function bindExcelRowActionButtons(tr, idx) {
        const checkBtn = tr.querySelector('.excel-check-row-btn');
        const okBtn = tr.querySelector('.excel-ok-row-btn');
        const badBtn = tr.querySelector('.excel-bad-row-btn');

        if (checkBtn) {
          checkBtn.addEventListener('click', () => gradeSingleExcelRow(idx));
        }
        if (okBtn) {
          okBtn.addEventListener('click', () => {
            dirtyExcelIndices.delete(idx);
            saveItemResult(idx, {
              typed_word: items[idx].typed_word,
              typed_meaning: items[idx].typed_meaning,
              result: 'correct',
              is_flagged: false,
            });
            updateExcelRowUI(idx);
          });
        }
        if (badBtn) {
          badBtn.addEventListener('click', () => {
            dirtyExcelIndices.delete(idx);
            saveItemResult(idx, {
              typed_word: items[idx].typed_word,
              typed_meaning: items[idx].typed_meaning,
              result: 'wrong',
              is_flagged: true,
            });
            updateExcelRowUI(idx);
          });
        }
      }

      function gradeSingleExcelRow(idx) {
        const it = items[idx];
        if (!it) return;
        const dir = excelDirectionSelect.value;
        const res = evaluateExcelRow(it, dir);
        if (res === null) {
          excelSaveBanner.className = 'alert py-2 px-3 mb-2 small';
          excelSaveBanner.style.background = '#fffbeb';
          excelSaveBanner.style.color = '#92400e';
          excelSaveBanner.style.border = '1px solid #fcd34d';
          excelSaveBanner.textContent = '⚠️ Từ "' + it.expected_word + '" chưa có nghĩa trong kho từ nên không thể chấm tự động. Vui lòng bấm ✓ / ✗ để tự chấm hoặc cập nhật nghĩa trong kho từ.';
          return;
        }
        dirtyExcelIndices.delete(idx);
        saveItemResult(idx, {
          typed_word: it.typed_word,
          typed_meaning: it.typed_meaning,
          result: res,
          is_flagged: res !== 'correct',
        });
        updateExcelRowUI(idx);
      }

      function moveExcelFocus(currentTr, field, deltaRow) {
        const rows = Array.from(excelTableBody.querySelectorAll('tr[data-idx]'));
        const pos = rows.indexOf(currentTr);
        if (pos < 0) return;
        const nextRow = rows[pos + deltaRow];
        if (!nextRow) return;
        const targetInput = nextRow.querySelector('input[data-field="' + field + '"]') || nextRow.querySelector('input.excel-cell-input');
        if (targetInput) {
          nextRow.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
          targetInput.focus();
          if (targetInput.value) {
            targetInput.select();
          }
        }
      }

      function renderExcelTable() {
        const dir = excelDirectionSelect.value;
        const filter = excelFilterSelect.value;

        if (dir === 'word_to_meaning') {
          excelTableHead.innerHTML =
            '<tr>' +
              '<th class="text-center" style="width: 46px;">#</th>' +
              '<th style="width: 30%;">Từ tiếng Anh</th>' +
              '<th style="width: 36%;">Điền Nghĩa tiếng Việt</th>' +
              '<th style="width: 34%;">Kết quả & Đáp án</th>' +
            '</tr>';
        } else if (dir === 'meaning_to_word') {
          excelTableHead.innerHTML =
            '<tr>' +
              '<th class="text-center" style="width: 46px;">#</th>' +
              '<th style="width: 34%;">Nghĩa tiếng Việt</th>' +
              '<th style="width: 30%;">Điền Từ tiếng Anh</th>' +
              '<th style="width: 36%;">Kết quả & Đáp án</th>' +
            '</tr>';
        } else {
          excelTableHead.innerHTML =
            '<tr>' +
              '<th class="text-center" style="width: 44px;">#</th>' +
              '<th style="width: 24%;">Gợi ý (Nghĩa)</th>' +
              '<th style="width: 22%;">Điền Từ tiếng Anh</th>' +
              '<th style="width: 24%;">Điền Nghĩa tiếng Việt</th>' +
              '<th style="width: 30%;">Kết quả & Đáp án</th>' +
            '</tr>';
        }

        excelTableBody.innerHTML = '';
        let visibleCount = 0;

        items.forEach((it, idx) => {
          if (filter === 'pending' && it.result !== 'pending') return;
          if (filter === 'correct' && it.result !== 'correct') return;
          if (filter === 'wrong_skipped' && it.result !== 'wrong' && it.result !== 'skipped') return;
          visibleCount++;

          const tr = document.createElement('tr');
          tr.dataset.idx = idx;
          if (idx === currentIndex) tr.classList.add('excel-row-active');
          if (it.result === 'correct') tr.classList.add('excel-row-correct');
          else if (it.result === 'wrong') tr.classList.add('excel-row-wrong');
          else if (it.result === 'skipped') tr.classList.add('excel-row-skipped');
          else if (hasExcelInputForDirection(it, dir)) tr.classList.add('excel-row-filled');

          const phonetic = it.us_phonetic || it.uk_phonetic || '';
          const wordCellHtml =
            '<td class="excel-static-cell">' +
              '<div class="d-flex justify-content-between align-items-center gap-1">' +
                '<div>' +
                  '<strong class="text-dark" style="font-size:14px;">' + escapeHtml(it.expected_word) + '</strong>' +
                  (it.pos ? ' <span class="badge" style="background:#f1f5f9;color:#475569;font-size:10.5px;">' + escapeHtml(it.pos) + '</span>' : '') +
                  (phonetic ? '<div class="text-muted font-monospace" style="font-size:11.5px;">' + escapeHtml(phonetic) + '</div>' : '') +
                '</div>' +
                '<div class="d-flex align-items-center gap-1 flex-shrink-0">' +
                  '<button type="button" tabindex="-1" class="btn btn-sm excel-speak-btn" title="Nghe phát âm" style="padding:2px 6px !important;font-size:11.5px;background:#eff6ff !important;color:#1d4ed8 !important;border:1px solid #bfdbfe !important;">🔊</button>' +
                  '<a href="' + escapeHtml(it.detail_url) + '" target="_blank" tabindex="-1" class="btn btn-sm" title="Xem chi tiết từ" style="padding:2px 6px !important;font-size:11px;background:#f8fafc !important;color:#64748b !important;border:1px solid #e2e8f0 !important;">🔗</a>' +
                '</div>' +
              '</div>' +
            '</td>';

          const meaningPromptCellHtml =
            '<td class="excel-static-cell">' +
              '<div class="d-flex justify-content-between align-items-center gap-1">' +
                '<div>' +
                  '<span class="fw-semibold text-dark">' + escapeHtml(it.expected_meaning || '(Chưa có nghĩa)') + '</span>' +
                  (it.pos ? ' <span class="badge" style="background:#f1f5f9;color:#475569;font-size:10.5px;">' + escapeHtml(it.pos) + '</span>' : '') +
                '</div>' +
                '<button type="button" tabindex="-1" class="btn btn-sm excel-speak-btn flex-shrink-0" title="Nghe phát âm" style="padding:2px 6px !important;font-size:11.5px;background:#eff6ff !important;color:#1d4ed8 !important;border:1px solid #bfdbfe !important;">🔊</button>' +
              '</div>' +
            '</td>';

          const meaningInputCellHtml =
            '<td><input type="text" class="excel-cell-input" data-idx="' + idx + '" data-field="meaning" value="' + escapeHtml(it.typed_meaning || '') + '" placeholder="Nhập nghĩa tiếng Việt..." autocomplete="off"></td>';

          const wordInputCellHtml =
            '<td><input type="text" class="excel-cell-input fw-semibold" data-idx="' + idx + '" data-field="word" value="' + escapeHtml(it.typed_word || '') + '" placeholder="Nhập từ tiếng Anh..." autocomplete="off" spellcheck="false"></td>';

          let rowHtml = '<td class="excel-static-cell excel-row-num font-monospace">' + it.item_order + '</td>';
          if (dir === 'word_to_meaning') {
            rowHtml += wordCellHtml + meaningInputCellHtml;
          } else if (dir === 'meaning_to_word') {
            rowHtml += meaningPromptCellHtml + wordInputCellHtml;
          } else {
            rowHtml += meaningPromptCellHtml + wordInputCellHtml + meaningInputCellHtml;
          }
          rowHtml += '<td class="excel-static-cell excel-result-cell">' + buildExcelResultCellHtml(it, dir) + '</td>';

          tr.innerHTML = rowHtml;

          const speakBtn = tr.querySelector('.excel-speak-btn');
          if (speakBtn) {
            speakBtn.addEventListener('click', () => speakText(it.expected_word));
          }

          tr.querySelectorAll('input.excel-cell-input').forEach(inp => {
            const field = inp.dataset.field;
            inp.addEventListener('focus', () => {
              setActiveExcelRowVisual(idx);
            });
            inp.addEventListener('input', () => {
              if (field === 'word') it.typed_word = inp.value;
              else it.typed_meaning = inp.value;
              if (hasExcelInputForDirection(it, dir)) {
                dirtyExcelIndices.add(idx);
              } else {
                dirtyExcelIndices.delete(idx);
              }
              updateExcelRowUI(idx);
            });
            inp.addEventListener('keydown', (e) => {
              if (e.isComposing) return;
              if (e.key === 'Enter' || e.code === 'NumpadEnter') {
                e.preventDefault();
                e.stopPropagation();
                if (e.ctrlKey || excelAutoCheckToggle.checked) {
                  gradeSingleExcelRow(idx);
                }
                if (e.shiftKey) {
                  moveExcelFocus(tr, field, -1);
                } else if (dir === 'both_from_meaning' && field === 'word') {
                  const meaningInp = tr.querySelector('input[data-field="meaning"]');
                  if (meaningInp) {
                    meaningInp.focus();
                    if (meaningInp.value) meaningInp.select();
                  }
                } else {
                  const nextField = (dir === 'both_from_meaning') ? 'word' : field;
                  moveExcelFocus(tr, nextField, 1);
                }
              } else if (e.key === 'ArrowDown') {
                e.preventDefault();
                moveExcelFocus(tr, field, 1);
              } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                moveExcelFocus(tr, field, -1);
              }
            });
          });

          bindExcelRowActionButtons(tr, idx);
          excelTableBody.appendChild(tr);
        });

        if (visibleCount === 0) {
          const colSpan = dir === 'both_from_meaning' ? 5 : 4;
          excelTableBody.innerHTML = '<tr><td colspan="' + colSpan + '" class="text-center text-muted py-4">Không có từ nào khớp bộ lọc hiện tại.</td></tr>';
        }

        updateExcelFilledCounter();
      }

      function focusExcelRow(idx) {
        let tr = excelTableBody.querySelector('tr[data-idx="' + idx + '"]');
        if (!tr) {
          excelFilterSelect.value = 'all';
          renderExcelTable();
          tr = excelTableBody.querySelector('tr[data-idx="' + idx + '"]');
        }
        if (tr) {
          setActiveExcelRowVisual(idx);
          tr.scrollIntoView({ behavior: 'smooth', block: 'center' });
          const inp = tr.querySelector('input.excel-cell-input');
          if (inp) {
            setTimeout(() => inp.focus(), 120);
          }
        }
      }

      async function gradeAllExcelRows() {
        const dir = excelDirectionSelect.value;
        const toSave = [];
        let gradedCorrect = 0;
        let gradedWrong = 0;
        let skippedNoMeaning = 0;

        items.forEach((it, idx) => {
          const filled = hasExcelInputForDirection(it, dir);
          if (!filled) return;
          if (it.result === 'pending' || dirtyExcelIndices.has(idx)) {
            const res = evaluateExcelRow(it, dir);
            if (res === null) {
              skippedNoMeaning++;
              return;
            }
            it.result = res;
            it.is_flagged = (res !== 'correct');
            dirtyExcelIndices.delete(idx);
            if (res === 'correct') gradedCorrect++;
            else gradedWrong++;
            toSave.push({
              item_id: it.id,
              typed_word: it.typed_word || '',
              typed_meaning: it.typed_meaning || '',
              result: it.result,
              is_flagged: it.is_flagged,
            });
          }
        });

        if (toSave.length === 0) {
          excelSaveBanner.className = 'alert py-2 px-3 mb-2 small';
          excelSaveBanner.style.background = '#fffbeb';
          excelSaveBanner.style.color = '#92400e';
          excelSaveBanner.style.border = '1px solid #fcd34d';
          excelSaveBanner.textContent = skippedNoMeaning > 0
            ? '⚠️ ' + skippedNoMeaning + ' từ bạn vừa điền chưa có nghĩa trong kho từ nên không thể chấm tự động. Hãy bấm ✓ / ✗ ở từng dòng để tự chấm hoặc bổ sung nghĩa trong kho từ.'
            : 'ℹ️ Chưa có dòng mới nào được điền để chấm điểm. Hãy điền vào các ô trong bảng rồi bấm Chấm tất cả!';
          return false;
        }

        excelGradeAllBtn.disabled = true;
        const oldText = excelGradeAllBtn.textContent;
        excelGradeAllBtn.textContent = '⏳ Đang chấm & lưu...';

        try {
          const resp = await fetch(saveBulkUrl, {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'X-CSRF-TOKEN': csrfToken,
              'Accept': 'application/json',
            },
            body: JSON.stringify({
              items: toSave,
              session_duration_seconds: elapsedSeconds,
            }),
          });
          if (!resp.ok) throw new Error('HTTP ' + resp.status);

          updateHudStats();
          renderNavigator();
          renderExcelTable();

          excelSaveBanner.className = 'alert py-2 px-3 mb-2 small';
          excelSaveBanner.style.background = '#ecfdf5';
          excelSaveBanner.style.color = '#065f46';
          excelSaveBanner.style.border = '1px solid #86efac';
          const extraNote = skippedNoMeaning > 0
            ? ' (Bỏ qua ' + skippedNoMeaning + ' từ chưa có nghĩa trong kho từ — vui lòng tự chấm ✓ / ✗).'
            : ' Bạn có thể bấm ✓ / ✗ ở từng dòng để chỉnh lại nếu cần.';
          excelSaveBanner.textContent = '✅ Đã chấm & lưu ' + toSave.length + ' từ (' + gradedCorrect + ' đúng, ' + gradedWrong + ' sai/chưa khớp).' + extraNote;
          return true;
        } catch (e) {
          console.error('Bulk save failed:', e);
          excelSaveBanner.className = 'alert py-2 px-3 mb-2 small';
          excelSaveBanner.style.background = '#fef2f2';
          excelSaveBanner.style.color = '#991b1b';
          excelSaveBanner.style.border = '1px solid #fca5a5';
          excelSaveBanner.textContent = '⚠️ Có lỗi khi lưu hàng loạt. Vui lòng thử bấm Chấm tất cả lại!';
          return false;
        } finally {
          excelGradeAllBtn.disabled = false;
          excelGradeAllBtn.textContent = oldText;
        }
      }

      function renderSheet() {
        sheetTableBody.innerHTML = '';
        items.forEach((it, idx) => {
          const tr = document.createElement('tr');
          const statusBadge = it.result === 'correct'
            ? '<span class="badge" style="background:#dcfce7;color:#166534;">✅ Đúng</span>'
            : (it.result === 'wrong'
              ? '<span class="badge" style="background:#fee2e2;color:#991b1b;">❌ Sai</span>'
              : (it.result === 'skipped'
                ? '<span class="badge" style="background:#fef3c7;color:#92400e;">⏭ Bỏ qua</span>'
                : '<span class="badge" style="background:#f1f5f9;color:#64748b;">Chưa làm</span>'));

          tr.innerHTML =
            '<td class="text-center text-muted font-monospace">' + it.item_order + '</td>' +
            '<td><strong class="text-primary" style="cursor:pointer;">' + escapeHtml(it.expected_word) + '</strong> ' +
              '<small class="text-muted font-monospace">' + escapeHtml(it.us_phonetic || it.uk_phonetic) + '</small></td>' +
            '<td>' + escapeHtml(it.expected_meaning || '—') + '</td>' +
            '<td class="text-center">' + statusBadge + '</td>' +
            '<td class="text-center">' +
              '<button type="button" class="btn btn-sm me-1 sheet-ok-btn" style="padding:2px 8px !important;font-size:11.5px;background:#dcfce7 !important;color:#166534 !important;border:1px solid #86efac !important;">✅</button>' +
              '<button type="button" class="btn btn-sm sheet-bad-btn" style="padding:2px 8px !important;font-size:11.5px;background:#fee2e2 !important;color:#991b1b !important;border:1px solid #fca5a5 !important;">❌</button>' +
            '</td>';

          tr.querySelector('strong').addEventListener('click', () => {
            currentIndex = idx;
            switchMode('typing');
          });
          tr.querySelector('.sheet-ok-btn').addEventListener('click', () => {
            saveItemResult(idx, { result: 'correct', is_flagged: false });
          });
          tr.querySelector('.sheet-bad-btn').addEventListener('click', () => {
            saveItemResult(idx, { result: 'wrong', is_flagged: true });
          });
          sheetTableBody.appendChild(tr);
        });
      }

      function updateFlagBtnUI(isFlagged) {
        if (isFlagged) {
          toggleFlagCurrentBtn.textContent = '🚩 Đã đánh dấu ôn lại';
          toggleFlagCurrentBtn.style.setProperty('background', '#fef2f2', 'important');
          toggleFlagCurrentBtn.style.setProperty('color', '#dc2626', 'important');
          toggleFlagCurrentBtn.style.setProperty('border-color', '#fca5a5', 'important');
        } else {
          toggleFlagCurrentBtn.textContent = '🚩 Đánh dấu ôn lại';
          toggleFlagCurrentBtn.style.setProperty('background', '#ffffff', 'important');
          toggleFlagCurrentBtn.style.setProperty('color', '#64748b', 'important');
          toggleFlagCurrentBtn.style.setProperty('border-color', '#cbd5e1', 'important');
        }
      }

      function renderCurrentCard() {
        const it = items[currentIndex];
        if (!it) return;

        wordTimerSeconds = 0;
        hudWordPace.textContent = '0s';
        isCheckedCurrent = false;

        cardIndexBadge.textContent = 'Từ ' + it.item_order + ' / ' + items.length;
        cardPosBadge.textContent = it.pos || 'Vocabulary';
        cardDetailLink.href = it.detail_url;
        updateFlagBtnUI(it.is_flagged);

        // Prompt display based on promptStyleSelect
        const style = promptStyleSelect.value;
        const hasMeaning = it.expected_meaning && it.expected_meaning.trim() !== '' && it.expected_meaning.trim() !== '—';

        if (currentMode === 'paper') {
          promptLabel.textContent = 'Viết tay ra giấy từ này kèm nghĩa tiếng Việt, sau đó bấm Space xem đáp án:';
          promptMainText.textContent = hasMeaning ? it.expected_meaning : it.expected_word;
          promptSubText.textContent = hasMeaning ? ('(Từ loại: ' + (it.pos || '—') + ')') : '(Từ chưa có nghĩa tiếng Việt — hãy tự ghi lại nghĩa)';
        } else if (style === 'meaning_to_both' && hasMeaning) {
          promptLabel.textContent = 'Nhìn Nghĩa → Ghi lại Từ tiếng Anh & Nghĩa tiếng Việt:';
          promptMainText.textContent = it.expected_meaning;
          promptSubText.textContent = (it.us_phonetic || it.uk_phonetic) ? ('Phiên âm: ' + (it.us_phonetic || it.uk_phonetic)) : '';
        } else if (style === 'audio_to_both') {
          promptLabel.textContent = 'Nghe phát âm → Ghi lại Từ tiếng Anh & Nghĩa tiếng Việt:';
          promptMainText.textContent = '🔊 Bấm Nghe phát âm để nghe lại';
          promptSubText.textContent = (it.pos ? '[' + it.pos + '] ' : '') + (it.us_phonetic || it.uk_phonetic || '');
        } else {
          promptLabel.textContent = 'Nhìn Từ → Chép lại chính tả Từ & ghi Nghĩa tiếng Việt:';
          promptMainText.textContent = it.expected_word;
          promptSubText.textContent = it.us_phonetic || it.uk_phonetic || '';
        }

        // Reset typing inputs
        inputWord.value = it.typed_word || '';
        inputMeaning.value = it.typed_meaning || '';
        typingFeedbackBox.classList.add('d-none');
        checkAnswerBtn.classList.remove('d-none');
        nextWordBtn.classList.add('d-none');

        // Reset paper reveal
        paperAnswerReveal.classList.add('d-none');
        paperAnsWord.textContent = it.expected_word;
        paperAnsPhonetic.textContent = [it.uk_phonetic ? 'UK: ' + it.uk_phonetic : '', it.us_phonetic ? 'US: ' + it.us_phonetic : ''].filter(Boolean).join('   ');
        paperAnsMeaning.textContent = it.expected_meaning || '(Chưa cập nhật nghĩa trong từ điển)';

        renderNavigator();
        updateHudStats();

        if (autoSpeakToggle.checked) {
          speakText(it.expected_word);
        }
        if (currentMode === 'typing') {
          setTimeout(() => inputWord.focus(), 40);
        }
      }

      async function saveItemResult(idx, payload) {
        const it = items[idx];
        if (!it) return;

        it.typed_word = payload.typed_word !== undefined ? payload.typed_word : it.typed_word;
        it.typed_meaning = payload.typed_meaning !== undefined ? payload.typed_meaning : it.typed_meaning;
        it.result = payload.result;
        it.is_flagged = payload.is_flagged !== undefined ? payload.is_flagged : (payload.result !== 'correct');
        it.time_spent_seconds = payload.time_spent_seconds !== undefined ? payload.time_spent_seconds : wordTimerSeconds;

        updateHudStats();
        renderNavigator();
        if (currentMode === 'sheet') renderSheet();
        if (idx === currentIndex) updateFlagBtnUI(it.is_flagged);

        try {
          await fetch(saveUrl, {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'X-CSRF-TOKEN': csrfToken,
              'Accept': 'application/json',
            },
            body: JSON.stringify({
              item_id: it.id,
              typed_word: it.typed_word,
              typed_meaning: it.typed_meaning,
              result: it.result,
              is_flagged: it.is_flagged,
              time_spent_seconds: it.time_spent_seconds,
              session_duration_seconds: elapsedSeconds,
            }),
          });
        } catch (e) {
          console.error('Auto-save failed:', e);
        }
      }

      function checkCurrentTyping() {
        const it = items[currentIndex];
        const tw = inputWord.value.trim();
        const tm = inputMeaning.value.trim();

        const wordOk = normalizeWord(tw) === normalizeWord(it.expected_word);
        const meaningOk = isMeaningMatch(tm, it.expected_meaning);
        const isAllOk = wordOk && meaningOk;
        const result = isAllOk ? 'correct' : 'wrong';

        isCheckedCurrent = true;
        saveItemResult(currentIndex, {
          typed_word: tw,
          typed_meaning: tm,
          result: result,
          is_flagged: !isAllOk,
          time_spent_seconds: wordTimerSeconds,
        });

        typingFeedbackBox.classList.remove('d-none');
        if (isAllOk) {
          typingFeedbackBox.style.background = '#f0fdf4';
          typingFeedbackBox.style.border = '1px solid #86efac';
          feedbackStatusTitle.innerHTML = '<span class="text-success">✅ Chính xác!</span>';
        } else {
          typingFeedbackBox.style.background = '#fef2f2';
          typingFeedbackBox.style.border = '1px solid #fca5a5';
          const reason = !wordOk && !meaningOk
            ? 'Sai cả chính tả & nghĩa'
            : (!wordOk ? 'Sai chính tả từ tiếng Anh' : 'Nghĩa chưa khớp với từ điển');
          feedbackStatusTitle.innerHTML = '<span class="text-danger">❌ ' + reason + ' (Đã tự đánh dấu lọc vòng sau)</span>';
        }

        fbExpectedWord.textContent = it.expected_word;
        fbExpectedMeaning.textContent = it.expected_meaning || '—';
        fbSpellingDiff.innerHTML = buildSpellingDiffHtml(tw, it.expected_word);

        checkAnswerBtn.classList.add('d-none');
        nextWordBtn.classList.remove('d-none');
        speakText(it.expected_word);
      }

      function goToNextWord() {
        if (currentIndex < items.length - 1) {
          currentIndex++;
          renderCurrentCard();
        } else {
          const pendingIdx = items.findIndex(i => i.result === 'pending');
          if (pendingIdx >= 0) {
            currentIndex = pendingIdx;
            renderCurrentCard();
          } else {
            document.getElementById('completeSessionForm').submit();
          }
        }
      }

      function switchMode(mode) {
        currentMode = mode;
        try { localStorage.setItem('vocab_session_practice_mode', mode); } catch (e) {}
        document.querySelectorAll('.mode-pill-btn').forEach(btn => {
          btn.classList.toggle('active', btn.dataset.mode === mode);
        });

        singleCardContainer.classList.toggle('d-none', mode === 'sheet' || mode === 'excel');
        sheetModeContainer.classList.toggle('d-none', mode !== 'sheet');
        excelModeContainer.classList.toggle('d-none', mode !== 'excel');
        typingModeBox.classList.toggle('d-none', mode !== 'typing');
        paperModeBox.classList.toggle('d-none', mode !== 'paper');
        promptStyleWrap.classList.toggle('d-none', mode !== 'typing');

        if (mode === 'sheet') {
          renderSheet();
        } else if (mode === 'excel') {
          renderExcelTable();
          updateHudStats();
          renderNavigator();
          const firstTarget = excelTableBody.querySelector('tr[data-idx="' + currentIndex + '"] input.excel-cell-input')
            || excelTableBody.querySelector('input.excel-cell-input');
          if (firstTarget) setTimeout(() => firstTarget.focus(), 60);
        } else {
          renderCurrentCard();
        }
      }

      // Event Listeners
      document.querySelectorAll('.mode-pill-btn').forEach(btn => {
        btn.addEventListener('click', () => switchMode(btn.dataset.mode));
      });
      promptStyleSelect.addEventListener('change', renderCurrentCard);
      speakWordBtn.addEventListener('click', () => speakText(items[currentIndex]?.expected_word));

      toggleFlagCurrentBtn.addEventListener('click', () => {
        const it = items[currentIndex];
        if (!it) return;
        saveItemResult(currentIndex, {
          result: it.result === 'pending' ? 'wrong' : it.result,
          is_flagged: !it.is_flagged,
        });
      });

      checkAnswerBtn.addEventListener('click', checkCurrentTyping);
      nextWordBtn.addEventListener('click', goToNextWord);
      prevWordBtn.addEventListener('click', () => {
        if (currentIndex > 0) {
          currentIndex--;
          renderCurrentCard();
        }
      });
      skipWordBtn.addEventListener('click', () => {
        saveItemResult(currentIndex, {
          typed_word: inputWord.value.trim(),
          typed_meaning: inputMeaning.value.trim(),
          result: 'skipped',
          is_flagged: true,
          time_spent_seconds: wordTimerSeconds,
        });
        goToNextWord();
      });

      overrideCorrectBtn.addEventListener('click', () => {
        saveItemResult(currentIndex, {
          typed_word: inputWord.value.trim(),
          typed_meaning: inputMeaning.value.trim(),
          result: 'correct',
          is_flagged: false,
        });
        typingFeedbackBox.style.background = '#f0fdf4';
        typingFeedbackBox.style.border = '1px solid #86efac';
        feedbackStatusTitle.innerHTML = '<span class="text-success">✅ Đã xác nhận là Đúng!</span>';
      });
      overrideWrongBtn.addEventListener('click', () => {
        saveItemResult(currentIndex, {
          typed_word: inputWord.value.trim(),
          typed_meaning: inputMeaning.value.trim(),
          result: 'wrong',
          is_flagged: true,
        });
        typingFeedbackBox.style.background = '#fef2f2';
        typingFeedbackBox.style.border = '1px solid #fca5a5';
        feedbackStatusTitle.innerHTML = '<span class="text-danger">❌ Đã đánh dấu Sai để lọc sang vòng sau</span>';
      });

      // Paper mode listeners
      revealPaperAnswerBtn.addEventListener('click', () => {
        paperAnswerReveal.classList.remove('d-none');
        speakText(items[currentIndex]?.expected_word);
      });
      paperMarkCorrectBtn.addEventListener('click', () => {
        saveItemResult(currentIndex, { result: 'correct', is_flagged: false, time_spent_seconds: wordTimerSeconds });
        goToNextWord();
      });
      paperMarkWrongBtn.addEventListener('click', () => {
        saveItemResult(currentIndex, { result: 'wrong', is_flagged: true, time_spent_seconds: wordTimerSeconds });
        goToNextWord();
      });

      jumpNextPendingBtn.addEventListener('click', () => {
        const idx = items.findIndex(i => i.result === 'pending');
        if (idx >= 0) {
          currentIndex = idx;
          if (currentMode === 'excel') focusExcelRow(idx);
          else if (currentMode === 'sheet') switchMode('typing');
          else renderCurrentCard();
        }
      });

      // Excel toolbar listeners
      excelDirectionSelect.addEventListener('change', () => {
        excelSaveBanner.classList.add('d-none');
        renderExcelTable();
        renderNavigator();
      });
      excelFilterSelect.addEventListener('change', renderExcelTable);
      excelToggleAnswersBtn.addEventListener('click', () => {
        excelShowAllAnswers = !excelShowAllAnswers;
        excelToggleAnswersBtn.textContent = excelShowAllAnswers ? '🙈 Ẩn đáp án' : '👁️ Hiện đáp án';
        renderExcelTable();
      });
      excelGradeAllBtn.addEventListener('click', gradeAllExcelRows);

      // Auto-grade & save unsaved Excel entries before completing session
      let isSubmittingComplete = false;
      completeSessionForm.addEventListener('submit', async function (e) {
        if (isSubmittingComplete) return;
        if (currentMode === 'excel' && dirtyExcelIndices.size > 0) {
          e.preventDefault();
          isSubmittingComplete = true;
          await gradeAllExcelRows();
          completeSessionForm.submit();
        }
      });

      // Keyboard shortcuts for speed (18s/word!)
      document.addEventListener('keydown', function (e) {
        if (currentMode === 'typing') {
          if (e.key === 'Enter' && (document.activeElement === inputWord || document.activeElement === inputMeaning || isCheckedCurrent)) {
            e.preventDefault();
            if (!isCheckedCurrent) checkCurrentTyping();
            else goToNextWord();
          }
        } else if (currentMode === 'paper') {
          if (e.code === 'Space') {
            e.preventDefault();
            revealPaperAnswerBtn.click();
          } else if (e.key === '1') {
            e.preventDefault();
            paperMarkCorrectBtn.click();
          } else if (e.key === '2') {
            e.preventDefault();
            paperMarkWrongBtn.click();
          }
        }
      });

      // Init (restore last selected mode if available)
      updateTimerUI();
      let savedMode = 'typing';
      try {
        const m = localStorage.getItem('vocab_session_practice_mode');
        if (m && ['excel', 'typing', 'paper', 'sheet'].includes(m)) {
          savedMode = m;
        }
      } catch (e) {}
      switchMode(savedMode);
    })();
  </script>
@endsection
