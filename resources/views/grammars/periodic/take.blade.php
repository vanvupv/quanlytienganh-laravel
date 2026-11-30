@extends('grammars.grammar')

@section('title', 'Làm bài: ' . $title)

@section('content_grammar')
  <style>
    .periodic-take-wrap {
      font-family: 'Outfit', 'Inter', sans-serif;
      text-align: left;
    }
    .periodic-take-wrap h1,
    .periodic-take-wrap h2,
    .periodic-take-wrap h3,
    .periodic-take-wrap h4 {
      text-align: left !important;
    }
    .periodic-sticky-bar {
      position: sticky;
      top: 76px;
      z-index: 20;
      background: #ffffff;
      border: 1px solid #e2e8f0;
      border-radius: 14px;
      box-shadow: 0 4px 14px rgba(15, 23, 42, 0.06);
    }
    .periodic-lesson-block {
      border: 1px solid #e2e8f0;
      border-radius: 16px;
      background: #ffffff;
      box-shadow: 0 2px 8px rgba(15, 23, 42, 0.03);
      overflow: hidden;
    }
  </style>

  <div class="p-0 periodic-take-wrap">
    <form action="{{ route('grammar.periodic.submit') }}" method="POST" id="periodicExamForm">
      @csrf
      <input type="hidden" name="title" value="{{ $title }}">
      <input type="hidden" name="period_type" value="{{ $periodType }}">
      <input type="hidden" name="period_label" value="{{ $periodLabel }}">
      <input type="hidden" name="scope_type" value="{{ $scopeType }}">
      <input type="hidden" name="passing_score" value="{{ $passingScore }}">
      <input type="hidden" name="duration_seconds" id="inputDurationSeconds" value="0">

      <!-- Sticky Top Bar -->
      <div class="periodic-sticky-bar p-3 p-md-4 mb-4 d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
          <div class="d-flex align-items-center gap-2 mb-1">
            <span class="badge rounded-pill px-2.5 py-1 fw-bold"
                  style="background: {{ $periodType === 'monthly' ? '#f3e8ff' : '#eff6ff' }}; color: {{ $periodType === 'monthly' ? '#7e22ce' : '#1d4ed8' }}; font-size: 11.5px;">
              {{ $periodType === 'monthly' ? '🗓️ Đánh giá Tháng' : '📅 Đánh giá Tuần' }}
            </span>
            <span class="text-muted small fw-semibold">{{ count($lessonBlocks) }} bài ngữ pháp · {{ $totalQuestions }} câu hỏi · Đạt ≥ {{ $passingScore }}%</span>
          </div>
          <h2 class="fw-bold text-dark mb-0" style="font-size: 20px;">🎯 {{ $title }}</h2>
        </div>

        <div class="d-flex align-items-center gap-3 flex-wrap">
          <div class="px-3 py-2 rounded-3 d-flex align-items-center gap-2" style="background: #f8fafc; border: 1px solid #e2e8f0;">
            <span class="small text-muted fw-semibold">Đã điền:</span>
            <strong class="text-primary" id="filledCountDisplay">0 / {{ $totalQuestions }}</strong>
          </div>
          <div class="px-3 py-2 rounded-3 d-flex align-items-center gap-2 font-monospace" style="background: #fffbeb; border: 1px solid #fde68a; color: #b45309;">
            <span>⏱️</span>
            <strong id="periodicTimerDisplay">00:00</strong>
          </div>
          <a href="{{ route('grammar.periodic.index') }}"
             class="btn btn-light border fw-semibold px-3 py-2 text-decoration-none"
             style="border-radius: 10px; font-size: 13px;"
             onclick="return confirm('Bạn muốn hủy buổi đánh giá đang làm?');">
            Hủy
          </a>
          <button type="submit"
                  class="btn btn-primary fw-bold px-4 py-2 shadow-sm"
                  style="border-radius: 10px; font-size: 13.5px; color: #ffffff !important;">
            ✅ Nộp bài đánh giá
          </button>
        </div>
      </div>

      <!-- Lesson Blocks -->
      <div class="d-flex flex-column gap-4 mb-4">
        @foreach($lessonBlocks as $block)
          @php $les = $block['lesson']; @endphp
          <input type="hidden" name="lesson_ids[]" value="{{ $les->id }}">

          <section class="periodic-lesson-block">
            <div class="px-4 py-3 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2" style="background: #f8fafc;">
              <div>
                <span class="badge rounded-pill px-2.5 py-1 fw-bold me-1" style="background: #eff6ff; color: #1d4ed8; font-size: 11px;">
                  Bài {{ $loop->iteration }}
                </span>
                <span class="fw-bold text-dark" style="font-size: 16px;">{{ $les->title }}</span>
                <div class="text-muted small mt-0.5">{{ $les->topic->title ?? '' }}</div>
              </div>
              <span class="badge bg-white border text-secondary rounded-pill px-2.5 py-1 fw-semibold" style="font-size: 11.5px;">
                {{ count($block['questions']) }} câu hỏi
              </span>
            </div>

            <div class="p-4 d-flex flex-column gap-3">
              @foreach($block['questions'] as $q)
                @php
                  $typeBg = '#f1f5f9'; $typeColor = '#475569';
                  if ($q['type'] === 'Công thức') { $typeBg = '#fef2f2'; $typeColor = '#dc2626'; }
                  elseif ($q['type'] === 'Cách dùng') { $typeBg = '#eff6ff'; $typeColor = '#1d4ed8'; }
                  elseif ($q['type'] === 'Ví dụ') { $typeBg = '#dcfce7'; $typeColor = '#15803d'; }
                @endphp
                <div class="p-3 rounded-3" style="background: #f8fafc; border: 1px solid #e2e8f0;">
                  <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
                    <div class="d-flex align-items-center gap-2">
                      <span class="badge rounded-pill px-2 py-0.5 fw-bold" style="background: {{ $typeBg }}; color: {{ $typeColor }}; font-size: 11px;">
                        {{ $q['type'] }}
                      </span>
                      <span class="fw-bold text-dark" style="font-size: 14px;">{{ $q['label'] }}</span>
                    </div>
                    @if(!empty($q['hint']))
                      <small class="text-muted">{{ $q['hint'] }}</small>
                    @endif
                  </div>
                  <input type="text"
                         name="answers[{{ $les->id }}][{{ $q['key'] }}]"
                         class="form-control bg-white js-periodic-answer"
                         placeholder="Tự nhớ và nhập lại câu trả lời của bạn (không mở tài liệu)..."
                         autocomplete="off"
                         style="border-radius: 9px; font-size: 14px; padding: 10px 12px;">
                </div>
              @endforeach
            </div>
          </section>
        @endforeach
      </div>

      <!-- Optional reflection note before submit -->
      <div class="periodic-lesson-block p-4 mb-4">
        <label for="periodicNotes" class="form-label fw-bold text-dark mb-1" style="font-size: 14.5px;">📝 Ghi chú nhanh trong buổi đánh giá (tùy chọn)</label>
        <textarea name="notes" id="periodicNotes" rows="2" class="form-control" placeholder="Ví dụ: Phần thì hiện tại hoàn thành còn hay nhầm dấu hiệu với quá khứ đơn..." style="border-radius: 10px; font-size: 13.5px;"></textarea>
      </div>

      <div class="d-flex justify-content-end gap-2">
        <button type="submit" class="btn btn-primary fw-bold px-5 py-2.5 shadow-sm" style="border-radius: 10px; font-size: 14.5px; color: #ffffff !important;">
          ✅ Hoàn thành &amp; Chấm điểm
        </button>
      </div>
    </form>
  </div>

  <script>
    document.addEventListener('DOMContentLoaded', function () {
      let elapsedSeconds = 0;
      const timerEl = document.getElementById('periodicTimerDisplay');
      const durationInput = document.getElementById('inputDurationSeconds');
      const filledEl = document.getElementById('filledCountDisplay');
      const inputs = Array.from(document.querySelectorAll('.js-periodic-answer'));
      const totalQ = inputs.length;

      function formatTime(sec) {
        const m = String(Math.floor(sec / 60)).padStart(2, '0');
        const s = String(sec % 60).padStart(2, '0');
        return m + ':' + s;
      }

      setInterval(function () {
        elapsedSeconds++;
        if (timerEl) timerEl.textContent = formatTime(elapsedSeconds);
        if (durationInput) durationInput.value = elapsedSeconds;
      }, 1000);

      function updateFilledCount() {
        const count = inputs.filter(i => i.value.trim() !== '').length;
        if (filledEl) filledEl.textContent = count + ' / ' + totalQ;
      }

      inputs.forEach(i => i.addEventListener('input', updateFilledCount));
      updateFilledCount();
    });
  </script>
@endsection
