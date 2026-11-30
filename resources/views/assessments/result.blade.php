@extends('assessments.app')

@section('title', 'Kết quả bài thi: ' . $assessment->title)

@section('content')
<div class="container py-4" style="max-width: 1200px;">
  {{-- Top Navigation & Attempt Switcher --}}
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
      <h1 class="h4 fw-bold mb-1">
        <i class="bi bi-trophy text-warning me-2"></i>{{ $assessment->title }}
      </h1>
      <div class="small text-muted">
        Lần thi <strong>#{{ $attempt->attempt_number }}</strong>
        @if($attempt->mode === 'wrong_only')
          <span class="badge bg-warning text-dark ms-1">Chế độ ôn câu sai</span>
        @endif
        • Nộp lúc: {{ $attempt->finished_at ? $attempt->finished_at->format('d/m/Y H:i:s') : '-' }}
      </div>
    </div>

    <div class="d-flex flex-wrap align-items-center gap-2">
      @if($allAttempts->count() > 1)
        <select class="form-select form-select-sm w-auto" onchange="if(this.value) window.location.href=this.value;">
          @foreach($allAttempts as $att)
            <option value="{{ route('assessments.result', ['id' => $assessment->id, 'attempt' => $att->id]) }}"
                    {{ $att->id === $attempt->id ? 'selected' : '' }}>
              Lần #{{ $att->attempt_number }} — {{ round((float) $att->percentage, 1) }}% ({{ $att->finished_at ? $att->finished_at->format('d/m H:i') : '' }})
            </option>
          @endforeach
        </select>
      @endif

      <a href="{{ route('assessments.index') }}" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> Kho đề
      </a>
    </div>
  </div>

  @if(session('success'))
    <div class="alert alert-success alert-dismissible fade show">
      <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  @endif
  @if(session('error'))
    <div class="alert alert-danger">{{ session('error') }}</div>
  @endif

  {{-- Score Hero Card --}}
  <div class="card border-0 shadow-sm mb-4 overflow-hidden">
    <div class="card-body p-4" style="background: linear-gradient(135deg, {{ $attempt->is_passed ? '#ecfdf5' : '#fef2f2' }} 0%, #ffffff 70%);">
      <div class="row g-4 align-items-center">
        <div class="col-md-4 text-center border-end">
          <div class="display-4 fw-bold {{ $attempt->is_passed ? 'text-success' : 'text-danger' }}">
            {{ $correctPercent }}%
          </div>
          <div class="fs-5 fw-semibold text-dark mb-1">
            {{ $attempt->earned_points }} / {{ $attempt->max_points }} điểm
          </div>
          @if($attempt->is_passed)
            <span class="badge bg-success px-3 py-2 fs-6"><i class="bi bi-check-circle me-1"></i>ĐẠT YÊU CẦU (≥ {{ (int) ($assessment->passing_score ?: 50) }}%)</span>
          @else
            <span class="badge bg-danger px-3 py-2 fs-6"><i class="bi bi-x-circle me-1"></i>CHƯA ĐẠT (Yêu cầu ≥ {{ (int) ($assessment->passing_score ?: 50) }}%)</span>
          @endif
        </div>

        <div class="col-md-5">
          <div class="row g-2 text-center">
            <div class="col-4">
              <div class="p-3 rounded bg-white border">
                <div class="fs-4 fw-bold text-success">{{ $correctCount }}</div>
                <div class="small text-muted">Câu đúng</div>
              </div>
            </div>
            <div class="col-4">
              <div class="p-3 rounded bg-white border">
                <div class="fs-4 fw-bold text-danger">{{ $wrongCount }}</div>
                <div class="small text-muted">Câu sai</div>
              </div>
            </div>
            <div class="col-4">
              <div class="p-3 rounded bg-white border">
                <div class="fs-4 fw-bold text-secondary">{{ $blankCount }}</div>
                <div class="small text-muted">Bỏ trống</div>
              </div>
            </div>
          </div>
          <div class="d-flex justify-content-between small text-muted mt-3 px-1">
            <span><i class="bi bi-clock me-1"></i>Thời gian làm: <strong>{{ $actualDuration }}</strong></span>
            <span><i class="bi bi-list-ol me-1"></i>Tổng câu: <strong>{{ $total }}</strong></span>
          </div>
        </div>

        <div class="col-md-3 d-flex flex-column gap-2">
          <a href="{{ route('assessments.do', ['id' => $assessment->id, 'retake' => 1]) }}" class="btn btn-primary fw-semibold">
            <i class="bi bi-arrow-repeat me-1"></i> Làm lại toàn bộ đề
          </a>
          @if(($wrongCount + $blankCount) > 0)
            <a href="{{ route('assessments.do', ['id' => $assessment->id, 'retake' => 1, 'mode' => 'wrong_only']) }}"
               class="btn btn-warning fw-semibold text-dark">
              <i class="bi bi-bullseye me-1"></i> Chỉ làm lại {{ $wrongCount + $blankCount }} câu sai
            </a>
          @endif
          <a href="{{ route('assessments.history.exam', $assessment->id) }}" class="btn btn-outline-dark">
            <i class="bi bi-clock-history me-1"></i> Lịch sử các lần thi ({{ $allAttempts->count() }})
          </a>
        </div>
      </div>
    </div>
  </div>

  {{-- Category Breakdown --}}
  @if(!empty($categoryBreakdown))
    <div class="card border-0 shadow-sm mb-4">
      <div class="card-header bg-white py-3">
        <h6 class="fw-bold mb-0"><i class="bi bi-bar-chart text-primary me-2"></i>Phân tích kết quả theo Danh mục câu hỏi</h6>
      </div>
      <div class="card-body">
        <div class="row g-3">
          @foreach($categoryBreakdown as $catName => $stat)
            @php $pct = $stat['total'] > 0 ? round(($stat['correct'] / $stat['total']) * 100) : 0; @endphp
            <div class="col-md-4">
              <div class="p-3 rounded border bg-light">
                <div class="d-flex justify-content-between align-items-center mb-1">
                  <strong class="small">{{ $catName }}</strong>
                  <span class="small fw-bold {{ $pct >= 70 ? 'text-success' : ($pct >= 50 ? 'text-warning' : 'text-danger') }}">{{ $pct }}%</span>
                </div>
                <div class="progress mb-2" style="height: 8px;">
                  <div class="progress-bar {{ $pct >= 70 ? 'bg-success' : ($pct >= 50 ? 'bg-warning' : 'bg-danger') }}" style="width: {{ $pct }}%"></div>
                </div>
                <div class="small text-muted">
                  Đúng: <strong>{{ $stat['correct'] }}</strong> • Sai: <strong>{{ $stat['wrong'] }}</strong> • Trống: <strong>{{ $stat['blank'] }}</strong>
                </div>
              </div>
            </div>
          @endforeach
        </div>
      </div>
    </div>
  @endif

  {{-- Pending Essay Self-Grading Alert --}}
  @if($pendingEssayCount > 0)
    <div class="alert alert-warning d-flex align-items-center justify-content-between">
      <div>
        <i class="bi bi-pencil-square me-2"></i>
        Đề thi có <strong>{{ $pendingEssayCount }} câu tự luận</strong> đang chờ bạn đối chiếu đáp án gợi ý và tự chấm điểm bên dưới.
      </div>
    </div>
  @endif

  {{-- Filter Bar for Detailed Review --}}
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h5 class="fw-bold mb-0">Chi tiết bài làm & Lời giải</h5>
    <div class="btn-group btn-group-sm" role="group" id="resultFilterGroup">
      <button type="button" class="btn btn-dark active" data-filter="all">Tất cả ({{ $total }})</button>
      <button type="button" class="btn btn-outline-success" data-filter="correct">Đúng ({{ $correctCount }})</button>
      <button type="button" class="btn btn-outline-danger" data-filter="wrong">Sai ({{ $wrongCount }})</button>
      <button type="button" class="btn btn-outline-secondary" data-filter="blank">Bỏ trống ({{ $blankCount }})</button>
      @if($pendingEssayCount > 0)
        <button type="button" class="btn btn-outline-warning" data-filter="pending">Chờ tự chấm ({{ $pendingEssayCount }})</button>
      @endif
    </div>
  </div>

  {{-- Detailed Question Results (wrapped in self-grade form for essays) --}}
  <form action="{{ route('assessments.attempts.self-grade', $attempt->id) }}" method="POST">
    @csrf
    @php $hasAnyEssay = false; @endphp

    @foreach($questions as $idx => $q)
      @php
        $res = $resultsByDetail->get($q->id);
        $qType = $q->question_type ?: 'fill_blank';
        $meta = $questionTypes[$qType] ?? ['label' => $qType, 'icon' => 'bi-question-circle'];
        $isEssay = $qType === 'essay';
        if ($isEssay) $hasAnyEssay = true;

        $isBlank = !$res || $res->user_answer === null || trim((string) $res->user_answer) === '';
        if ($isEssay && $res && !$res->is_graded) {
            $statusKey = 'pending';
            $borderClass = 'border-warning';
            $badgeHtml = '<span class="badge bg-warning text-dark"><i class="bi bi-hourglass-split me-1"></i>Chờ tự chấm</span>';
        } elseif ($isBlank) {
            $statusKey = 'blank';
            $borderClass = 'border-secondary';
            $badgeHtml = '<span class="badge bg-secondary"><i class="bi bi-dash-circle me-1"></i>Bỏ trống</span>';
        } elseif ($res->is_correct) {
            $statusKey = 'correct';
            $borderClass = 'border-success';
            $badgeHtml = '<span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>Đúng (+' . $res->earned_point . 'đ)</span>';
        } else {
            $statusKey = 'wrong';
            $borderClass = 'border-danger';
            $badgeHtml = '<span class="badge bg-danger"><i class="bi bi-x-circle me-1"></i>Sai (' . $res->earned_point . '/' . $q->point . 'đ)</span>';
        }
      @endphp

      <div class="card shadow-sm mb-3 result-item border-start border-4 {{ $borderClass }}" data-status="{{ $statusKey }}">
        <div class="card-body">
          <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
            <div class="d-flex flex-wrap align-items-center gap-2">
              <span class="badge bg-dark">Câu {{ $idx + 1 }}</span>
              <span class="badge bg-light text-dark border">
                <i class="bi {{ $meta['icon'] }} text-primary me-1"></i>{{ $meta['label'] }}
              </span>
              @if($q->section_title)
                <span class="badge bg-secondary bg-opacity-10 text-secondary">{{ $q->section_title }}</span>
              @endif
            </div>
            <div>{!! $badgeHtml !!}</div>
          </div>

          <div class="fw-semibold text-dark mb-3">{!! nl2br(e($q->question)) !!}</div>

          {{-- Display Options if Choice --}}
          @if(in_array($qType, ['single_choice', 'multiple_choice', 'reading_group'], true) && is_array($q->options) && !empty($q->options))
            @php
              $userKeys = $res && $res->user_answer ? array_map('strtoupper', array_map('trim', explode(',', $res->user_answer))) : [];
              $correctKeys = array_map('strtoupper', array_map('trim', preg_split('/[,;|]+/', (string) $q->answer) ?: []));
            @endphp
            <div class="row g-2 mb-3 small">
              @foreach($q->options as $opt)
                @php
                  $k = strtoupper((string) ($opt['key'] ?? ''));
                  $isUserPicked = in_array($k, $userKeys, true);
                  $isCorrectOpt = in_array($k, $correctKeys, true);
                  $optClass = 'bg-light border';
                  if ($isCorrectOpt) $optClass = 'bg-success bg-opacity-10 border-success text-success-emphasis fw-semibold';
                  elseif ($isUserPicked && !$isCorrectOpt) $optClass = 'bg-danger bg-opacity-10 border-danger text-danger-emphasis';
                @endphp
                <div class="col-md-6">
                  <div class="p-2 px-3 rounded border {{ $optClass }} d-flex justify-content-between align-items-center">
                    <span><strong>{{ $opt['key'] }}.</strong> {{ $opt['text'] }}</span>
                    <span>
                      @if($isCorrectOpt)<i class="bi bi-check-circle-fill text-success"></i>@endif
                      @if($isUserPicked && !$isCorrectOpt)<i class="bi bi-x-circle-fill text-danger"></i>@endif
                    </span>
                  </div>
                </div>
              @endforeach
            </div>
          @endif

          {{-- User Answer vs Correct Answer --}}
          <div class="row g-2 small mb-2">
            <div class="col-md-6">
              <div class="p-2 px-3 rounded bg-light border">
                <span class="text-muted">Câu trả lời của bạn:</span>
                <div class="fw-semibold mt-1">
                  @if($isBlank)
                    <span class="text-muted fst-italic">(Chưa trả lời)</span>
                  @elseif($qType === 'matching')
                    @php $decoded = json_decode((string) $res->user_answer, true) ?: []; @endphp
                    @foreach($decoded as $lk => $rk)
                      <span class="badge bg-primary bg-opacity-10 text-primary me-1">{{ $lk }}-{{ $rk }}</span>
                    @endforeach
                  @else
                    {!! nl2br(e($res->user_answer)) !!}
                  @endif
                </div>
              </div>
            </div>
            <div class="col-md-6">
              <div class="p-2 px-3 rounded bg-success bg-opacity-10 border border-success border-opacity-25">
                <span class="text-success fw-semibold">{{ $isEssay ? 'Đáp án gợi ý / Tiêu chí chấm:' : 'Đáp án đúng:' }}</span>
                <div class="fw-semibold text-dark mt-1">{!! nl2br(e($q->answer ?: '(Không có)')) !!}</div>
              </div>
            </div>
          </div>

          {{-- Explanation --}}
          @if($q->explanation)
            <div class="p-2 px-3 rounded bg-warning bg-opacity-10 border border-warning border-opacity-25 small mt-2">
              <strong class="text-warning-emphasis"><i class="bi bi-lightbulb-fill me-1"></i>Giải thích:</strong>
              {{ $q->explanation }}
            </div>
          @endif

          {{-- Self-Grading Box for Essay --}}
          @if($isEssay && $res)
            <div class="mt-3 p-3 rounded bg-light border border-primary border-opacity-25">
              <div class="row g-2 align-items-end">
                <div class="col-md-3">
                  <label class="form-label small fw-bold text-primary mb-1">Tự chấm điểm (tối đa {{ $q->point }}đ)</label>
                  <input type="number"
                         step="0.25"
                         min="0"
                         max="{{ $q->point }}"
                         name="grades[{{ $res->id }}]"
                         value="{{ $res->is_graded ? $res->earned_point : '' }}"
                         class="form-control form-control-sm"
                         placeholder="VD: {{ $q->point }}">
                </div>
                <div class="col-md-9">
                  <label class="form-label small fw-semibold text-muted mb-1">Ghi chú tự đánh giá</label>
                  <input type="text"
                         name="notes[{{ $res->id }}]"
                         value="{{ $res->self_note }}"
                         class="form-control form-control-sm"
                         placeholder="VD: Đủ ý, cần sửa lại lỗi ngữ pháp câu 2...">
                </div>
              </div>
            </div>
          @endif
        </div>
      </div>
    @endforeach

    @if($hasAnyEssay)
      <div class="card border-primary border-opacity-25 bg-primary bg-opacity-10 mt-3">
        <div class="card-body d-flex justify-content-between align-items-center">
          <div class="small text-primary fw-semibold">
            <i class="bi bi-info-circle me-1"></i>Sau khi nhập điểm tự chấm cho câu tự luận, bấm nút bên phải để cập nhật lại tổng điểm lượt thi.
          </div>
          <button type="submit" class="btn btn-primary fw-semibold">
            <i class="bi bi-check2-square me-1"></i> Lưu điểm tự chấm
          </button>
        </div>
      </div>
    @endif
  </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  const buttons = document.querySelectorAll('#resultFilterGroup button');
  const items = document.querySelectorAll('.result-item');

  buttons.forEach(btn => {
    btn.addEventListener('click', function () {
      buttons.forEach(b => b.classList.remove('active'));
      this.classList.add('active');

      const filter = this.dataset.filter;
      items.forEach(it => {
        if (filter === 'all' || it.dataset.status === filter) {
          it.style.display = '';
        } else {
          it.style.display = 'none';
        }
      });
    });
  });
});
</script>
@endsection
