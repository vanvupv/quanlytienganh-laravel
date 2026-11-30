@extends('assessments.app')

@section('title', 'Làm bài thi: ' . $assessment->title)

@section('content')
<style>
  .exam-topbar {
    position: sticky; top: 0; z-index: 1020;
    background: rgba(255,255,255,0.96);
    backdrop-filter: blur(8px);
    border-bottom: 1px solid #e2e8f0;
    padding: 12px 24px;
  }
  .exam-body-wrap { padding: 20px 24px 60px; max-width: 1420px; margin: 0 auto; }
  .palette-sticky { position: sticky; top: 84px; }
  .palette-grid { display: grid; grid-template-columns: repeat(5, 1fr); gap: 8px; }
  .palette-btn {
    height: 38px; border-radius: 8px; font-weight: 600; font-size: 0.85rem;
    border: 1px solid #cbd5e1; background: #fff; color: #334155;
    display: flex; align-items: center; justify-content: center;
    cursor: pointer; transition: all .15s;
  }
  .palette-btn:hover { border-color: #2563eb; color: #2563eb; }
  .palette-btn.answered { background: #2563eb; color: #fff; border-color: #2563eb; }
  .palette-btn.flagged { background: #f59e0b; color: #fff; border-color: #d97706; }
  .option-tile { transition: all .15s; background: #fff; }
  .option-tile:hover { background: #f8fafc; border-color: #93c5fd !important; }
  .option-tile:has(input:checked) { background: #eff6ff; border-color: #2563eb !important; }
  .reading-passage-box {
    position: sticky; top: 88px;
    max-height: 75vh; overflow-y: auto;
    background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 12px;
    padding: 20px; line-height: 1.75;
  }
  .section-banner {
    background: linear-gradient(90deg, #1e3a8a, #2563eb);
    color: #fff; border-radius: 10px; padding: 12px 18px;
    margin: 20px 0 14px; font-weight: 700;
  }
  .question-card { transition: box-shadow .25s ease, border-color .25s ease; }
  .question-card.focus-highlight {
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.28) !important;
  }
  .prev-question-btn, .next-question-btn { white-space: nowrap; }
  .matching-right-item { transition: opacity .15s ease; }
  .next-question-btn.is-ready {
    background-color: #2563eb !important;
    border-color: #2563eb !important;
    color: #fff !important;
    box-shadow: 0 4px 12px rgba(37, 99, 235, 0.25);
  }
  .next-question-btn[data-last="1"].is-ready {
    background-color: #16a34a !important;
    border-color: #16a34a !important;
    color: #fff !important;
  }
</style>

{{-- Sticky Exam Header --}}
<div class="exam-topbar d-flex flex-wrap justify-content-between align-items-center gap-3">
  <div>
    <div class="d-flex align-items-center gap-2">
      <h1 class="h5 fw-bold mb-0 text-dark">{{ $assessment->title }}</h1>
      <span class="badge bg-primary">Lần thi #{{ $attempt->attempt_number }}</span>
      @if($attempt->mode === 'wrong_only')
        <span class="badge bg-warning text-dark">Chế độ: Ôn tập câu sai</span>
      @endif
    </div>
    <div class="small text-muted">
      Tổng {{ $questions->count() }} câu • Tổng điểm: {{ $attempt->max_points }} • Đạt ≥ {{ (int) ($assessment->passing_score ?: 50) }}%
    </div>
  </div>

  <div class="d-flex align-items-center gap-3">
    <div class="px-3 py-2 rounded bg-light border d-flex align-items-center gap-2">
      <i class="bi bi-check2-square text-primary"></i>
      <span class="small">Đã làm: <strong id="answeredCount">0</strong> / {{ $questions->count() }}</span>
    </div>
    <div class="px-3 py-2 rounded bg-light border d-flex align-items-center gap-2">
      <i class="bi bi-hourglass-split text-secondary"></i>
      <span class="small">Thời gian đã làm: <strong id="elapsedTimer">00:00</strong></span>
    </div>
    <div class="px-3 py-2 rounded bg-danger bg-opacity-10 border border-danger border-opacity-25 text-danger fw-bold d-flex align-items-center gap-2" title="Thời gian còn lại">
      <i class="bi bi-stopwatch"></i>
      <span id="examTimer">--:--</span>
    </div>
    <button type="button" id="topSubmitBtn" class="btn btn-success fw-semibold px-4">
      <i class="bi bi-send-check me-1"></i> Nộp bài
    </button>
  </div>
</div>

<div class="exam-body-wrap">
  @if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
  @endif
  @if(session('error'))
    <div class="alert alert-danger">{{ session('error') }}</div>
  @endif

  <form id="examForm" action="{{ route('assessments.submit', $assessment->id) }}" method="POST">
    @csrf
    <input type="hidden" name="attempt_id" value="{{ $attempt->id }}">

    <div class="row g-4">
      {{-- Left: Questions by Section --}}
      <div class="col-lg-9">
        @foreach($sections as $sec)
          <div class="section-banner d-flex justify-content-between align-items-center">
            <span><i class="bi bi-bookmark-fill me-2"></i>{{ $sec['title'] }}</span>
          </div>

          @foreach($sec['blocks'] as $block)
            @if($block['type'] === 'reading_group')
              {{-- Reading Group: 2 Columns --}}
              <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-info bg-opacity-10 border-bottom py-2 d-flex justify-content-between align-items-center">
                  <span class="fw-bold text-info-emphasis">
                    <i class="bi bi-file-earmark-text me-1"></i>Đoạn văn đọc hiểu ({{ $block['passage_group'] }})
                  </span>
                  <span class="badge bg-info text-dark">{{ count($block['questions']) }} câu hỏi</span>
                </div>
                <div class="card-body">
                  <div class="row g-4">
                    <div class="col-md-5">
                      <div class="reading-passage-box">
                        <h6 class="fw-bold text-primary mb-2">Reading Passage</h6>
                        <div class="text-dark">{!! nl2br(e($block['passage_content'] ?: '(Không có nội dung đoạn văn)')) !!}</div>
                      </div>
                    </div>
                    <div class="col-md-7">
                      @foreach($block['questions'] as $q)
                        @include('assessments.partials.question-input', ['q' => $q, 'questionTypes' => $questionTypes])
                      @endforeach
                    </div>
                  </div>
                </div>
              </div>
            @else
              @include('assessments.partials.question-input', ['q' => $block['question'], 'questionTypes' => $questionTypes])
            @endif
          @endforeach
        @endforeach

        <div class="card border-0 shadow-sm mt-4">
          <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
            <a href="{{ route('assessments.index') }}" class="btn btn-outline-secondary">
              <i class="bi bi-arrow-left me-1"></i> Thoát tạm (vẫn lưu phiên)
            </a>
            <button type="submit" class="btn btn-success btn-lg fw-semibold px-5" id="bottomSubmitBtn">
              <i class="bi bi-check-circle me-2"></i>Nộp bài & Chấm điểm
            </button>
          </div>
        </div>
      </div>

      {{-- Right: Question Palette --}}
      <div class="col-lg-3">
        <div class="palette-sticky">
          <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
              <h6 class="fw-bold mb-0"><i class="bi bi-grid-3x3-gap text-primary me-2"></i>Danh sách câu hỏi</h6>
            </div>
            <div class="card-body">
              <div class="palette-grid mb-3">
                @foreach($questions as $q)
                  <button type="button"
                          class="palette-btn"
                          id="palette-{{ $q->id }}"
                          data-target="#question-{{ $q->id }}">
                    {{ $q->display_index }}
                  </button>
                @endforeach
              </div>

              <div class="small text-muted d-flex flex-column gap-1 border-top pt-2">
                <div><span class="d-inline-block rounded me-2" style="width:12px;height:12px;background:#2563eb;"></span>Đã trả lời</div>
                <div><span class="d-inline-block rounded me-2" style="width:12px;height:12px;background:#f59e0b;"></span>Đánh dấu xem lại (Flag)</div>
                <div><span class="d-inline-block rounded border me-2" style="width:12px;height:12px;background:#fff;"></span>Chưa trả lời</div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  const form = document.getElementById('examForm');
  const answeredCountEl = document.getElementById('answeredCount');
  const totalQuestions = {{ $questions->count() }};
  const flaggedSet = new Set();

  function isQuestionAnswered(qid) {
    const inputs = form.querySelectorAll(`.answer-input[data-qid="${qid}"]`);
    for (const inp of inputs) {
      if (inp.type === 'radio' || inp.type === 'checkbox') {
        if (inp.checked) return true;
      } else if (inp.tagName === 'SELECT') {
        if (inp.value && inp.value.trim() !== '') return true;
      } else {
        if (inp.value && inp.value.trim() !== '') return true;
      }
    }
    return false;
  }

  const questionCards = Array.from(document.querySelectorAll('.question-card'));

  function scrollToCard(card) {
    if (!card) return;
    card.scrollIntoView({ behavior: 'smooth', block: 'center' });
    card.classList.add('focus-highlight');
    setTimeout(() => card.classList.remove('focus-highlight'), 900);
  }

  function refreshPalette() {
    let answered = 0;
    questionCards.forEach(card => {
      const qid = card.dataset.qid;
      const btn = document.getElementById(`palette-${qid}`);
      const hasAns = isQuestionAnswered(qid);
      if (hasAns) answered++;
      if (btn) {
        btn.classList.toggle('answered', hasAns && !flaggedSet.has(qid));
        btn.classList.toggle('flagged', flaggedSet.has(qid));
      }

      // Highlight nút "Câu tiếp theo" & cập nhật trạng thái ngay trên thẻ câu hỏi
      const nextBtn = card.querySelector('.next-question-btn');
      if (nextBtn) {
        nextBtn.classList.toggle('is-ready', hasAns);
      }
      const hint = card.querySelector(`.answer-status-hint[data-hint-for="${qid}"]`);
      if (hint) {
        if (hasAns) {
          hint.innerHTML = '<i class="bi bi-check-circle-fill text-success me-1"></i>Đã chọn đáp án';
          hint.classList.remove('text-muted');
          hint.classList.add('text-success', 'fw-semibold');
        } else {
          hint.textContent = 'Chưa trả lời';
          hint.classList.add('text-muted');
          hint.classList.remove('text-success', 'fw-semibold');
        }
      }
    });
    answeredCountEl.textContent = answered;
  }

  // Nút "Câu tiếp theo" & "Câu trước"
  document.querySelectorAll('.next-question-btn').forEach(btn => {
    btn.addEventListener('click', function () {
      const currentCard = this.closest('.question-card');
      const idx = questionCards.indexOf(currentCard);
      if (idx >= 0 && idx < questionCards.length - 1) {
        scrollToCard(questionCards[idx + 1]);
      } else {
        const submitBtn = document.getElementById('bottomSubmitBtn');
        if (submitBtn) submitBtn.scrollIntoView({ behavior: 'smooth', block: 'center' });
      }
    });
  });

  document.querySelectorAll('.prev-question-btn').forEach(btn => {
    btn.addEventListener('click', function () {
      const currentCard = this.closest('.question-card');
      const idx = questionCards.indexOf(currentCard);
      if (idx > 0) {
        scrollToCard(questionCards[idx - 1]);
      }
    });
  });

  // Loại bỏ các đáp án đã chọn khỏi các dropdown còn lại trong câu Matching
  function syncMatchingSelects(card) {
    const selects = Array.from(card.querySelectorAll('select.matching-select'));
    if (selects.length === 0) return;

    const usedValues = new Set();
    selects.forEach(sel => {
      if (sel.value && sel.value.trim() !== '') {
        usedValues.add(sel.value.trim());
      }
    });

    selects.forEach(sel => {
      const currentVal = sel.value ? sel.value.trim() : '';
      Array.from(sel.options).forEach(opt => {
        if (!opt.value) return; // giữ nguyên "-- Chọn --"
        const isUsedElsewhere = usedValues.has(opt.value) && opt.value !== currentVal;
        opt.hidden = isUsedElsewhere;
        opt.disabled = isUsedElsewhere;
      });
    });

    // Làm mờ + gạch ngang các mục đã chọn ở bảng Danh sách cột phải
    card.querySelectorAll('.matching-right-item').forEach(item => {
      const key = item.dataset.matchingRightKey;
      const isUsed = usedValues.has(key);
      item.classList.toggle('text-decoration-line-through', isUsed);
      item.classList.toggle('text-muted', isUsed);
      item.classList.toggle('opacity-50', isUsed);
    });
  }

  // Listen to all answer inputs
  form.querySelectorAll('.answer-input').forEach(inp => {
    const evt = (inp.type === 'text' || inp.tagName === 'TEXTAREA') ? 'input' : 'change';
    inp.addEventListener(evt, function () {
      if (this.classList.contains('matching-select')) {
        const card = this.closest('.question-card');
        if (card) syncMatchingSelects(card);
      }
      refreshPalette();
    });
  });

  // Đồng bộ trạng thái ban đầu cho tất cả câu Matching
  questionCards.forEach(card => syncMatchingSelects(card));

  // Word counter for essays
  form.querySelectorAll('.essay-textarea').forEach(ta => {
    ta.addEventListener('input', function () {
      const qid = this.dataset.qid;
      const words = this.value.trim() ? this.value.trim().split(/\s+/).length : 0;
      const counter = document.querySelector(`.word-counter[data-for="${qid}"]`);
      if (counter) counter.textContent = `${words} từ`;
    });
  });

  // Flag toggle
  document.querySelectorAll('.flag-btn').forEach(btn => {
    btn.addEventListener('click', function () {
      const qid = this.dataset.qid;
      if (flaggedSet.has(qid)) {
        flaggedSet.delete(qid);
        this.classList.remove('btn-warning', 'text-white');
        this.classList.add('btn-outline-warning');
      } else {
        flaggedSet.add(qid);
        this.classList.add('btn-warning', 'text-white');
        this.classList.remove('btn-outline-warning');
      }
      refreshPalette();
    });
  });

  // Palette jump scroll
  document.querySelectorAll('.palette-btn').forEach(btn => {
    btn.addEventListener('click', function () {
      const target = document.querySelector(this.dataset.target);
      if (target) {
        target.scrollIntoView({ behavior: 'smooth', block: 'center' });
      }
    });
  });

  // Confirm submit
  function handleSubmitConfirm(e) {
    const answered = parseInt(answeredCountEl.textContent, 10) || 0;
    const unanswered = totalQuestions - answered;
    const msg = unanswered > 0
      ? `Bạn còn ${unanswered} câu chưa trả lời. Bạn vẫn muốn nộp bài chứ?`
      : 'Bạn đã hoàn thành tất cả câu hỏi. Xác nhận nộp bài?';
    if (!confirm(msg)) {
      if (e) e.preventDefault();
      return false;
    }
    return true;
  }

  document.getElementById('topSubmitBtn').addEventListener('click', function () {
    if (handleSubmitConfirm()) {
      form.submit();
    }
  });

  form.addEventListener('submit', handleSubmitConfirm);

  // Countdown & Elapsed timer
  let remaining = {{ (int) $remainingSeconds }};
  let elapsed = Math.max(0, {{ (int) (($assessment->duration ?: 30) * 60) }} - remaining);
  const timerEl = document.getElementById('examTimer');
  const elapsedEl = document.getElementById('elapsedTimer');

  function formatClock(totalSecs) {
    const hrs = Math.floor(totalSecs / 3600);
    const mins = Math.floor((totalSecs % 3600) / 60);
    const secs = totalSecs % 60;
    if (hrs > 0) {
      return `${String(hrs).padStart(2, '0')}:${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;
    }
    return `${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;
  }

  function renderTimer() {
    timerEl.textContent = formatClock(remaining);
    if (elapsedEl) elapsedEl.textContent = formatClock(elapsed);
  }

  renderTimer();
  const interval = setInterval(() => {
    if (remaining <= 0) {
      clearInterval(interval);
      alert('Đã hết thời gian làm bài! Hệ thống sẽ tự động nộp bài của bạn.');
      form.removeEventListener('submit', handleSubmitConfirm);
      form.submit();
      return;
    }
    remaining--;
    elapsed++;
    renderTimer();
  }, 1000);
});
</script>
@endsection
