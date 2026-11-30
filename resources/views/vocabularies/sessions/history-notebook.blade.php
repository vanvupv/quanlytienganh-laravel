@extends('vocabularies.vocabulary')

@section('title', 'Sổ tay Lịch sử Ôn tập (PDF A5)')

@section('content_voca')
  <style>
    /* Desk background & A5 Notebook Flipbook Styling */
    .notebook-desk {
      background: radial-gradient(circle at top, #f1f5f9 0%, #e2e8f0 100%);
      border: 1px solid #cbd5e1;
      border-radius: 20px;
      padding: 28px 18px 24px;
      min-height: 620px;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      position: relative;
      overflow: hidden;
    }

    .notebook-book-wrap {
      perspective: 2200px;
      display: flex;
      align-items: stretch;
      justify-content: center;
      position: relative;
      max-width: 100%;
    }

    .notebook-book {
      display: flex;
      align-items: stretch;
      justify-content: center;
      position: relative;
      filter: drop-shadow(0 18px 28px rgba(15, 23, 42, 0.22));
      transition: transform 0.25s ease;
    }

    /* A5 Page proportions: 148mm x 210mm (ratio ~ 1 : 1.419) */
    .a5-page {
      width: 410px;
      min-height: 582px;
      background-color: #fffdf7;
      background-image:
        linear-gradient(90deg, transparent 36px, rgba(244, 63, 94, 0.22) 36px, rgba(244, 63, 94, 0.22) 37.5px, transparent 37.5px),
        repeating-linear-gradient(180deg, transparent 0px, transparent 27px, rgba(148, 163, 184, 0.22) 27px, rgba(148, 163, 184, 0.22) 28px);
      background-position: 0 0, 0 54px;
      border: 1px solid #d6d3c9;
      padding: 18px 20px 36px 46px;
      position: relative;
      display: flex;
      flex-direction: column;
      color: #1e293b;
      transform-style: preserve-3d;
      backface-visibility: hidden;
      overflow: hidden;
    }

    .a5-page.is-cover {
      background-color: #1e293b;
      background-image:
        radial-gradient(circle at 85% 15%, rgba(99, 102, 241, 0.35), transparent 55%),
        radial-gradient(circle at 15% 85%, rgba(37, 99, 235, 0.28), transparent 50%);
      color: #f8fafc;
      padding: 28px 26px 36px 34px;
      border-color: #0f172a;
    }

    .a5-page.page-left {
      border-radius: 10px 2px 2px 10px;
      box-shadow: inset -14px 0 22px -14px rgba(15, 23, 42, 0.22);
    }

    .a5-page.page-right {
      border-radius: 2px 10px 10px 2px;
      box-shadow: inset 14px 0 22px -14px rgba(15, 23, 42, 0.22);
    }

    .a5-page.page-single {
      border-radius: 6px 12px 12px 6px;
      box-shadow: inset 12px 0 18px -12px rgba(15, 23, 42, 0.18), 6px 6px 0 #f1efe7, 7px 7px 0 #d6d3c9;
    }

    /* Spiral / Ring Spine between 2 A5 pages */
    .notebook-spine {
      width: 24px;
      background: linear-gradient(90deg, #cbd5e1 0%, #94a3b8 45%, #e2e8f0 55%, #94a3b8 100%);
      display: flex;
      flex-direction: column;
      justify-content: space-evenly;
      align-items: center;
      padding: 22px 0;
      z-index: 4;
      box-shadow: inset 0 0 6px rgba(15, 23, 42, 0.35);
    }
    .spine-ring {
      width: 28px;
      height: 8px;
      border-radius: 99px;
      background: linear-gradient(180deg, #f8fafc 0%, #64748b 65%, #334155 100%);
      box-shadow: 0 2px 3px rgba(15, 23, 42, 0.45);
    }

    /* Page Flip Animations */
    @keyframes flipNextAnim {
      0% { transform: rotateY(0deg); opacity: 1; }
      45% { transform: rotateY(-22deg) scale(0.985); opacity: 0.72; }
      100% { transform: rotateY(0deg); opacity: 1; }
    }
    @keyframes flipPrevAnim {
      0% { transform: rotateY(0deg); opacity: 1; }
      45% { transform: rotateY(22deg) scale(0.985); opacity: 0.72; }
      100% { transform: rotateY(0deg); opacity: 1; }
    }
    .flip-next {
      animation: flipNextAnim 0.34s cubic-bezier(0.22, 1, 0.36, 1);
    }
    .flip-prev {
      animation: flipPrevAnim 0.34s cubic-bezier(0.22, 1, 0.36, 1);
    }

    .a5-header {
      border-bottom: 1.5px solid #cbd5e1;
      padding-bottom: 6px;
      margin-bottom: 10px;
      display: flex;
      justify-content: space-between;
      align-items: baseline;
      gap: 8px;
    }
    .a5-footer {
      position: absolute;
      bottom: 10px;
      left: 46px;
      right: 20px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      font-size: 10.5px;
      color: #64748b;
      border-top: 1px dashed #cbd5e1;
      padding-top: 5px;
    }
    .a5-page.is-cover .a5-footer {
      left: 34px;
      right: 26px;
      color: #94a3b8;
      border-top-color: rgba(148, 163, 184, 0.25);
    }

    .a5-word-row {
      display: flex;
      justify-content: space-between;
      align-items: flex-start;
      gap: 8px;
      padding: 5px 0;
      border-bottom: 1px dotted rgba(148, 163, 184, 0.45);
      font-size: 11.5px;
      line-height: 1.35;
    }
    .a5-session-row {
      padding: 6px 8px;
      margin-bottom: 6px;
      border-radius: 8px;
      background: rgba(255, 255, 255, 0.85);
      border: 1px solid #e2e8f0;
      font-size: 11.5px;
    }

    .flip-nav-btn {
      position: absolute;
      top: 50%;
      transform: translateY(-50%);
      z-index: 10;
      width: 44px;
      height: 44px;
      border-radius: 50% !important;
      background: rgba(255, 255, 255, 0.92) !important;
      color: #1e293b !important;
      border: 1px solid #cbd5e1 !important;
      box-shadow: 0 6px 16px rgba(15, 23, 42, 0.14);
      font-size: 18px;
      font-weight: 700;
      display: flex;
      align-items: center;
      justify-content: center;
      transition: all 0.15s ease;
    }
    .flip-nav-btn:hover:not(:disabled) {
      background: #2563eb !important;
      color: #ffffff !important;
      border-color: #2563eb !important;
      transform: translateY(-50%) scale(1.06);
    }
    .flip-nav-btn:disabled {
      opacity: 0.35;
      cursor: not-allowed;
    }
    .flip-nav-prev { left: 16px; }
    .flip-nav-next { right: 16px; }

    @media (max-width: 991.98px) {
      .a5-page {
        width: 100%;
        max-width: 410px;
        min-height: 540px;
      }
      .notebook-spine { display: none; }
      .flip-nav-prev { left: 6px; }
      .flip-nav-next { right: 6px; }
    }

    @media print {
      .no-print { display: none !important; }
      .notebook-desk {
        background: none !important;
        border: none !important;
        padding: 0 !important;
      }
      #notebookSpreadView { display: none !important; }
      #printAllPagesContainer { display: block !important; }
      .a5-page {
        width: 148mm !important;
        min-height: 200mm !important;
        page-break-after: always;
        box-shadow: none !important;
        border: none !important;
        margin: 0 auto !important;
      }
    }
  </style>

  <div class="container-fluid px-0">
    <!-- Top Toolbar -->
    <div class="card border-0 shadow-sm p-3 mb-4 no-print" style="border-radius: 16px; border: 1px solid #e2e8f0 !important;">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div class="d-flex flex-wrap align-items-center gap-2">
          <a href="{{ route('vocabulary.sessions.index') }}"
             class="btn btn-sm fw-semibold"
             style="border-radius: 9px; padding: 6px 12px !important; background: #f8fafc !important; color: #334155 !important; border: 1px solid #cbd5e1 !important;">
            ← Về Ôn theo phiên
          </a>
          <div>
            <h5 class="fw-bold text-dark mb-0" style="font-size: 17px;">📓 Sổ tay Lịch sử Ôn tập (Khổ A5)</h5>
            <div class="text-muted small">
              {{ $totalPages }} trang A5 • {{ $stats['session_count'] }} phiên • {{ $stats['total_attempts'] }} lượt từ đã ôn
            </div>
          </div>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
          <!-- Filters Form -->
          <form action="{{ route('vocabulary.sessions.history-notebook') }}" method="GET" class="d-flex flex-wrap align-items-center gap-2 m-0">
            <select name="session_id" class="form-select form-select-sm" onchange="this.form.submit()"
                    style="width: auto; max-width: 220px; border-radius: 8px; font-size: 12.5px;">
              <option value="0">Tất cả phiên ({{ $allSessions->count() }})</option>
              @foreach($allSessions as $sess)
                <option value="{{ $sess->id }}" {{ $sessionIdFilter === $sess->id ? 'selected' : '' }}>
                  {{ $sess->title }}
                </option>
              @endforeach
            </select>

            <select name="result" class="form-select form-select-sm" onchange="this.form.submit()"
                    style="width: auto; border-radius: 8px; font-size: 12.5px;">
              <option value="all" {{ $resultFilter === 'all' ? 'selected' : '' }}>Tất cả kết quả</option>
              <option value="wrong" {{ $resultFilter === 'wrong' ? 'selected' : '' }}>Chỉ từ sai / bỏ qua</option>
              <option value="correct" {{ $resultFilter === 'correct' ? 'selected' : '' }}>Chỉ từ đúng</option>
            </select>
          </form>

          <!-- Spread / Single Toggle -->
          <div class="btn-group btn-group-sm" role="group">
            <button type="button" id="viewSpreadBtn" class="btn fw-semibold active"
                    style="border-radius: 8px 0 0 8px; padding: 6px 10px !important; font-size: 12px; background: #2563eb !important; color: #fff !important; border: 1px solid #2563eb !important;">
              📖 Mở 2 trang
            </button>
            <button type="button" id="viewSingleBtn" class="btn fw-semibold"
                    style="border-radius: 0 8px 8px 0; padding: 6px 10px !important; font-size: 12px; background: #ffffff !important; color: #334155 !important; border: 1px solid #cbd5e1 !important;">
              📄 1 trang A5
            </button>
          </div>

          <!-- Print & Export PDF A5 -->
          <button type="button" onclick="window.print()" class="btn btn-sm fw-semibold"
                  style="border-radius: 9px; padding: 6px 12px !important; font-size: 12.5px; background: #ffffff !important; color: #334155 !important; border: 1px solid #cbd5e1 !important;">
            🖨️ In A5
          </button>
          <a href="{{ route('vocabulary.sessions.export-history-pdf', ['session_id' => $sessionIdFilter, 'result' => $resultFilter]) }}"
             class="btn btn-sm fw-semibold px-3"
             style="border-radius: 9px; padding: 6px 14px !important; font-size: 12.5px; background: #dc2626 !important; color: #ffffff !important; border: none !important;">
            📥 Xuất file PDF (A5)
          </a>
        </div>
      </div>
    </div>

    <!-- Interactive Notebook Desk -->
    <div class="notebook-desk">
      <button type="button" id="flipPrevBtn" class="btn flip-nav-btn flip-nav-prev no-print" title="Trang trước (←)">‹</button>
      <button type="button" id="flipNextBtn" class="btn flip-nav-btn flip-nav-next no-print" title="Trang sau (→)">›</button>

      <!-- Rendered Flipbook Stage -->
      <div class="notebook-book-wrap" id="notebookSpreadView">
        <div class="notebook-book" id="notebookBookStage"></div>
      </div>

      <!-- Hidden Source Templates for Each A5 Page -->
      <div id="a5PagesSource" class="d-none">
        @foreach($pages as $pageIdx => $page)
          <div class="a5-page-tpl" data-page-index="{{ $pageIdx }}" data-is-cover="{{ $page['type'] === 'cover' ? '1' : '0' }}">
            @if($page['type'] === 'cover')
              <div class="d-flex flex-column justify-content-between h-100">
                <div>
                  <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="badge rounded-pill px-3 py-1" style="background: rgba(99, 102, 241, 0.25); color: #c7d2fe; border: 1px solid rgba(165, 180, 252, 0.35); font-size: 10.5px;">
                      NOTEBOOK • KHỔ A5
                    </span>
                    <span style="font-size: 11px; color: #94a3b8;">{{ $generatedAt }}</span>
                  </div>

                  <div class="mt-4 mb-3">
                    <div style="font-size: 36px; line-height: 1;">📓</div>
                    <h3 class="fw-bold mt-3 mb-2" style="font-size: 22px; line-height: 1.3; color: #ffffff;">
                      {{ $page['title'] }}
                    </h3>
                    <p style="font-size: 12.5px; color: #cbd5e1; line-height: 1.5;">
                      {{ $page['subtitle'] }}
                    </p>
                  </div>

                  <div class="p-3 rounded-3 mt-4" style="background: rgba(255, 255, 255, 0.08); border: 1px solid rgba(255, 255, 255, 0.15);">
                    <div class="row g-2 text-center">
                      <div class="col-6">
                        <div class="fw-bold" style="font-size: 20px; color: #93c5fd;">{{ $stats['session_count'] }}</div>
                        <div style="font-size: 10.5px; color: #cbd5e1;">Phiên đã ôn</div>
                      </div>
                      <div class="col-6">
                        <div class="fw-bold" style="font-size: 20px; color: #86efac;">{{ $stats['accuracy_pct'] }}%</div>
                        <div style="font-size: 10.5px; color: #cbd5e1;">Tỷ lệ chính xác</div>
                      </div>
                      <div class="col-6 mt-2">
                        <div class="fw-bold" style="font-size: 18px; color: #fde68a;">{{ $stats['total_attempts'] }}</div>
                        <div style="font-size: 10.5px; color: #cbd5e1;">Lượt từ đã ôn</div>
                      </div>
                      <div class="col-6 mt-2">
                        <div class="fw-bold" style="font-size: 18px; color: #fca5a5;">{{ $stats['wrong_attempts'] }}</div>
                        <div style="font-size: 10.5px; color: #cbd5e1;">Lượt sai / bỏ qua</div>
                      </div>
                    </div>
                  </div>
                </div>

                <div class="mt-4 pt-3" style="border-top: 1px solid rgba(148, 163, 184, 0.25); font-size: 11.5px; color: #cbd5e1;">
                  <div>Học viên: <strong class="text-white">{{ $userName }}</strong></div>
                  <div class="mt-1">Tổng thời gian ôn: <strong class="text-white">{{ $stats['total_minutes'] }} phút {{ $stats['total_seconds_rem'] }} giây</strong></div>
                </div>
              </div>
              <div class="a5-footer">
                <span>GB EnglishHub</span>
                <span>Trang 1 / {{ $totalPages }}</span>
              </div>

            @elseif($page['type'] === 'sessions')
              <div class="a5-header">
                <strong style="font-size: 13px; color: #1d4ed8;">📑 {{ $page['title'] }}</strong>
                <span style="font-size: 10px; color: #64748b;">A5</span>
              </div>
              <div class="flex-grow-1">
                @foreach($page['sessions'] as $sess)
                  @php
                    $sMins = intdiv((int) $sess->duration_seconds, 60);
                    $sSecs = (int) $sess->duration_seconds % 60;
                    $sScore10 = $sess->total_words > 0 ? round(($sess->correct_count / $sess->total_words) * 10, 1) : 0;
                  @endphp
                  <div class="a5-session-row">
                    <div class="d-flex justify-content-between align-items-center gap-1">
                      <strong class="text-dark text-truncate" style="max-width: 240px;">{{ $sess->title }}</strong>
                      <span class="badge" style="background: {{ $sess->accuracy_percent >= 80 ? '#dcfce7' : '#fee2e2' }}; color: {{ $sess->accuracy_percent >= 80 ? '#166534' : '#991b1b' }}; font-size: 10px;">
                        {{ $sScore10 }}/10 ({{ $sess->accuracy_percent }}%)
                      </span>
                    </div>
                    <div class="d-flex justify-content-between text-muted mt-1" style="font-size: 10.5px;">
                      <span>✅ {{ $sess->correct_count }} • ❌ {{ $sess->wrong_count }} • ⏭ {{ $sess->skipped_count }}</span>
                      <span>⏱ {{ $sMins }}p{{ str_pad((string) $sSecs, 2, '0', STR_PAD_LEFT) }}s • {{ optional($sess->started_at)->format('d/m/Y') }}</span>
                    </div>
                  </div>
                @endforeach
              </div>
              <div class="a5-footer">
                <span>Mục lục phiên ôn</span>
                <span>Trang {{ $pageIdx + 1 }} / {{ $totalPages }}</span>
              </div>

            @elseif($page['type'] === 'words')
              <div class="a5-header">
                <div class="text-truncate" style="max-width: 265px;">
                  <strong style="font-size: 12px; color: #0f172a;">✍️ {{ $page['session_title'] }}</strong>
                </div>
                <span style="font-size: 10px; color: #64748b; white-space: nowrap;">{{ $page['part_label'] }}</span>
              </div>
              <div class="flex-grow-1">
                @foreach($page['items'] as $it)
                  <div class="a5-word-row">
                    <div style="min-width: 0; flex: 1;">
                      <div class="d-flex align-items-baseline gap-1">
                        <span class="font-monospace text-muted" style="font-size: 10px;">#{{ $it->item_order }}</span>
                        <strong class="text-dark" style="font-size: 12.5px;">{{ $it->expected_word }}</strong>
                      </div>
                      <div class="text-muted text-truncate" style="font-size: 11px;">
                        Nghĩa: <span class="text-dark">{{ $it->expected_meaning ?: '—' }}</span>
                      </div>
                      @if(trim((string) $it->typed_meaning) !== '' || trim((string) $it->typed_word) !== '')
                        <div style="font-size: 10.5px; color: #475569;">
                          Đã ghi: <em>{{ trim((string) $it->typed_word) !== '' ? $it->typed_word . ' — ' : '' }}{{ $it->typed_meaning ?: '—' }}</em>
                        </div>
                      @endif
                    </div>
                    <div class="text-end flex-shrink-0">
                      @if($it->result === 'correct')
                        <span class="badge" style="background: #dcfce7; color: #166534; font-size: 10px;">✓ Đúng</span>
                      @elseif($it->result === 'skipped')
                        <span class="badge" style="background: #fef3c7; color: #92400e; font-size: 10px;">⏭ Bỏ qua</span>
                      @else
                        <span class="badge" style="background: #fee2e2; color: #991b1b; font-size: 10px;">✗ Sai</span>
                      @endif
                    </div>
                  </div>
                @endforeach
              </div>
              <div class="a5-footer">
                <span>{{ $page['session_date'] }}</span>
                <span>Trang {{ $pageIdx + 1 }} / {{ $totalPages }}</span>
              </div>

            @else
              <div class="d-flex flex-column align-items-center justify-content-center h-100 text-center text-muted">
                <div style="font-size: 40px;" class="mb-2">📭</div>
                <strong class="text-dark">{{ $page['title'] }}</strong>
                <p class="small mt-1 mb-0">Hãy hoàn thành một vài từ trong phiên ôn để sổ tay ghi lại lịch sử của bạn!</p>
              </div>
              <div class="a5-footer">
                <span>Sổ tay lịch sử</span>
                <span>Trang {{ $pageIdx + 1 }} / {{ $totalPages }}</span>
              </div>
            @endif
          </div>
        @endforeach
      </div>

      <!-- Print-only Container (renders all A5 pages when printing) -->
      <div id="printAllPagesContainer" class="d-none"></div>

      <!-- Bottom Flip Controls -->
      <div class="d-flex flex-wrap justify-content-center align-items-center gap-3 mt-4 no-print">
        <button type="button" id="flipFirstBtn" class="btn btn-sm fw-semibold"
                style="border-radius: 8px; background: #ffffff !important; color: #334155 !important; border: 1px solid #cbd5e1 !important;">
          « Trang bìa
        </button>
        <button type="button" id="flipPrevBarBtn" class="btn btn-sm fw-semibold"
                style="border-radius: 8px; background: #ffffff !important; color: #334155 !important; border: 1px solid #cbd5e1 !important;">
          ‹ Lật trang trước
        </button>
        <div class="d-flex align-items-center gap-2 px-3 py-1 rounded-pill bg-white border shadow-sm small">
          <span class="text-muted">Đang xem:</span>
          <strong id="pageIndicatorText" class="text-primary">Trang 1 / {{ $totalPages }}</strong>
          <select id="pageJumpSelect" class="form-select form-select-sm border-0 py-0 ps-1 pe-4 fw-semibold" style="width: auto; font-size: 12px;">
            @for($p = 1; $p <= $totalPages; $p++)
              <option value="{{ $p - 1 }}">Tới trang {{ $p }}</option>
            @endfor
          </select>
        </div>
        <button type="button" id="flipNextBarBtn" class="btn btn-sm fw-semibold"
                style="border-radius: 8px; background: #2563eb !important; color: #ffffff !important; border: none !important;">
          Lật trang sau ›
        </button>
      </div>
      <div class="text-muted mt-2 no-print" style="font-size: 11.5px;">
        💡 Mẹo: Dùng phím mũi tên <code>←</code> / <code>→</code> trên bàn phím hoặc bấm trực tiếp vào mép trang để lật sổ tay!
      </div>
    </div>
  </div>

  <script>
    (function () {
      const pageTemplates = Array.from(document.querySelectorAll('#a5PagesSource .a5-page-tpl'));
      const totalPages = pageTemplates.length;
      const stage = document.getElementById('notebookBookStage');
      const printContainer = document.getElementById('printAllPagesContainer');

      const flipPrevBtn = document.getElementById('flipPrevBtn');
      const flipNextBtn = document.getElementById('flipNextBtn');
      const flipPrevBarBtn = document.getElementById('flipPrevBarBtn');
      const flipNextBarBtn = document.getElementById('flipNextBarBtn');
      const flipFirstBtn = document.getElementById('flipFirstBtn');
      const pageIndicatorText = document.getElementById('pageIndicatorText');
      const pageJumpSelect = document.getElementById('pageJumpSelect');
      const viewSpreadBtn = document.getElementById('viewSpreadBtn');
      const viewSingleBtn = document.getElementById('viewSingleBtn');

      let isSpreadMode = window.innerWidth >= 992;
      let currentPage = 0;

      // Populate print container once
      pageTemplates.forEach(tpl => {
        const div = document.createElement('div');
        div.className = 'a5-page' + (tpl.dataset.isCover === '1' ? ' is-cover' : '');
        div.innerHTML = tpl.innerHTML;
        printContainer.appendChild(div);
      });

      function buildPageEl(idx, sideClass) {
        const el = document.createElement('div');
        if (idx >= totalPages) {
          el.className = 'a5-page ' + sideClass;
          el.innerHTML =
            '<div class="d-flex flex-column align-items-center justify-content-center h-100 text-muted opacity-50">' +
              '<div style="font-size: 28px;">✨</div>' +
              '<div class="small mt-2">Trang ghi chú trống</div>' +
            '</div>';
          return el;
        }
        const tpl = pageTemplates[idx];
        el.className = 'a5-page ' + sideClass + (tpl.dataset.isCover === '1' ? ' is-cover' : '');
        el.innerHTML = tpl.innerHTML;
        return el;
      }

      function buildSpineEl() {
        const spine = document.createElement('div');
        spine.className = 'notebook-spine';
        for (let i = 0; i < 12; i++) {
          const ring = document.createElement('div');
          ring.className = 'spine-ring';
          spine.appendChild(ring);
        }
        return spine;
      }

      function renderBook(direction) {
        stage.innerHTML = '';
        stage.classList.remove('flip-next', 'flip-prev');
        void stage.offsetWidth;
        if (direction === 'next') stage.classList.add('flip-next');
        else if (direction === 'prev') stage.classList.add('flip-prev');

        const step = isSpreadMode ? 2 : 1;
        if (isSpreadMode) {
          if (currentPage % 2 !== 0) currentPage = Math.max(0, currentPage - 1);
          const leftEl = buildPageEl(currentPage, 'page-left');
          const rightEl = buildPageEl(currentPage + 1, 'page-right');

          leftEl.style.cursor = currentPage > 0 ? 'pointer' : 'default';
          rightEl.style.cursor = (currentPage + 2 < totalPages) ? 'pointer' : 'default';
          leftEl.addEventListener('click', () => { if (currentPage > 0) flipPrev(); });
          rightEl.addEventListener('click', () => { if (currentPage + 2 < totalPages) flipNext(); });

          stage.appendChild(leftEl);
          stage.appendChild(buildSpineEl());
          stage.appendChild(rightEl);

          const endPage = Math.min(totalPages, currentPage + 2);
          pageIndicatorText.textContent = (currentPage + 1 === endPage)
            ? ('Trang ' + (currentPage + 1) + ' / ' + totalPages)
            : ('Trang ' + (currentPage + 1) + '–' + endPage + ' / ' + totalPages);
        } else {
          const singleEl = buildPageEl(currentPage, 'page-single');
          stage.appendChild(singleEl);
          pageIndicatorText.textContent = 'Trang ' + (currentPage + 1) + ' / ' + totalPages;
        }

        const atStart = currentPage <= 0;
        const atEnd = currentPage + step >= totalPages;
        flipPrevBtn.disabled = atStart;
        flipPrevBarBtn.disabled = atStart;
        flipFirstBtn.disabled = atStart;
        flipNextBtn.disabled = atEnd;
        flipNextBarBtn.disabled = atEnd;
        pageJumpSelect.value = String(currentPage);

        // Update toggle button styling
        if (isSpreadMode) {
          viewSpreadBtn.style.setProperty('background', '#2563eb', 'important');
          viewSpreadBtn.style.setProperty('color', '#ffffff', 'important');
          viewSingleBtn.style.setProperty('background', '#ffffff', 'important');
          viewSingleBtn.style.setProperty('color', '#334155', 'important');
        } else {
          viewSingleBtn.style.setProperty('background', '#2563eb', 'important');
          viewSingleBtn.style.setProperty('color', '#ffffff', 'important');
          viewSpreadBtn.style.setProperty('background', '#ffffff', 'important');
          viewSpreadBtn.style.setProperty('color', '#334155', 'important');
        }
      }

      function flipNext() {
        const step = isSpreadMode ? 2 : 1;
        if (currentPage + step < totalPages) {
          currentPage += step;
          renderBook('next');
        }
      }

      function flipPrev() {
        const step = isSpreadMode ? 2 : 1;
        if (currentPage > 0) {
          currentPage = Math.max(0, currentPage - step);
          renderBook('prev');
        }
      }

      flipNextBtn.addEventListener('click', flipNext);
      flipNextBarBtn.addEventListener('click', flipNext);
      flipPrevBtn.addEventListener('click', flipPrev);
      flipPrevBarBtn.addEventListener('click', flipPrev);
      flipFirstBtn.addEventListener('click', () => {
        if (currentPage !== 0) {
          currentPage = 0;
          renderBook('prev');
        }
      });

      pageJumpSelect.addEventListener('change', () => {
        const target = parseInt(pageJumpSelect.value, 10) || 0;
        const dir = target >= currentPage ? 'next' : 'prev';
        currentPage = target;
        renderBook(dir);
      });

      viewSpreadBtn.addEventListener('click', () => {
        isSpreadMode = true;
        renderBook();
      });
      viewSingleBtn.addEventListener('click', () => {
        isSpreadMode = false;
        renderBook();
      });

      document.addEventListener('keydown', (e) => {
        if (e.target && ['INPUT', 'TEXTAREA', 'SELECT'].includes(e.target.tagName)) return;
        if (e.key === 'ArrowRight') {
          e.preventDefault();
          flipNext();
        } else if (e.key === 'ArrowLeft') {
          e.preventDefault();
          flipPrev();
        }
      });

      renderBook();
    })();
  </script>
@endsection
