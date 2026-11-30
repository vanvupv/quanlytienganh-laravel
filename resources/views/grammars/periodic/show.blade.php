@extends('grammars.grammar')

@section('title', 'Kết quả: ' . $assessment->title)

@section('content_grammar')
  <style>
    .periodic-show-wrap {
      font-family: 'Outfit', 'Inter', sans-serif;
      text-align: left;
    }
    .periodic-show-wrap h1,
    .periodic-show-wrap h2,
    .periodic-show-wrap h3,
    .periodic-show-wrap h4 {
      text-align: left !important;
    }
    .periodic-card {
      border: 1px solid #e2e8f0;
      border-radius: 16px;
      background: #ffffff;
      box-shadow: 0 2px 8px rgba(15, 23, 42, 0.03);
    }
  </style>

  @php
    $details = is_array($assessment->details) ? $assessment->details : [];
    $weakIds = is_array($assessment->weak_lesson_ids) ? $assessment->weak_lesson_ids : [];
    $mins = floor($assessment->duration_seconds / 60);
    $secs = $assessment->duration_seconds % 60;
  @endphp

  <div class="p-0 periodic-show-wrap">
    <!-- Top Back Bar -->
    <div class="mb-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
      <a href="{{ route('grammar.periodic.index') }}"
         class="btn btn-light border fw-semibold px-3 py-2 text-decoration-none"
         style="border-radius: 10px; font-size: 13px;">
        ← Quay lại Đánh giá định kỳ
      </a>
      <span class="text-muted small">
        Hoàn thành lúc: <strong class="text-dark">{{ $assessment->completed_at?->format('H:i - d/m/Y') ?? '—' }}</strong>
      </span>
    </div>

    @if(session('success'))
      <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-4" role="alert" style="border-radius: 12px; background-color: #ecfdf5; color: #065f46;">
        <strong>🎉 Thành công!</strong> {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>
    @endif

    <!-- Result Summary Banner -->
    <div class="periodic-card p-4 mb-4" style="border-left: 5px solid {{ $assessment->passed ? '#10b981' : '#ef4444' }};">
      <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
          <div class="d-flex align-items-center gap-2 mb-1">
            <span class="badge rounded-pill px-2.5 py-1 fw-bold"
                  style="background: {{ $assessment->period_type === 'monthly' ? '#f3e8ff' : '#eff6ff' }}; color: {{ $assessment->period_type === 'monthly' ? '#7e22ce' : '#1d4ed8' }}; font-size: 11.5px;">
              {{ $assessment->period_type === 'monthly' ? '🗓️ Đánh giá Tháng' : '📅 Đánh giá Tuần' }}
            </span>
            <span class="badge rounded-pill px-2.5 py-1 fw-bold"
                  style="background: {{ $assessment->passed ? '#dcfce7' : '#fef2f2' }}; color: {{ $assessment->passed ? '#15803d' : '#dc2626' }}; font-size: 11.5px;">
              {{ $assessment->passed ? '✓ ĐẠT CHUẨN' : '✗ CHƯA ĐẠT' }} (Mốc {{ $assessment->passing_score }}đ)
            </span>
          </div>
          <h1 class="fw-bold text-dark mb-1" style="font-size: 24px;">{{ $assessment->title }}</h1>
          <p class="text-muted small mb-0">
            Đúng <strong>{{ $assessment->correct_questions }}/{{ $assessment->total_questions }}</strong> câu hỏi · Thời gian làm: <strong>{{ $mins > 0 ? $mins . ' phút ' : '' }}{{ $secs }} giây</strong> · Bài còn yếu: <strong class="{{ count($weakIds) > 0 ? 'text-danger' : 'text-success' }}">{{ count($weakIds) }} bài</strong>
          </p>
        </div>

        <div class="text-center px-4 py-3 rounded-4" style="background: {{ $assessment->passed ? '#ecfdf5' : '#fef2f2' }}; min-width: 130px;">
          <div class="small fw-semibold text-muted">Điểm tổng kết</div>
          <div class="fw-bold {{ $assessment->passed ? 'text-success' : 'text-danger' }}" style="font-size: 32px; line-height: 1.1;">
            {{ $assessment->score }}<span style="font-size: 16px;">/100</span>
          </div>
        </div>
      </div>
    </div>

    <!-- Per-Lesson Breakdown -->
    <div class="periodic-card p-4 mb-4">
      <h2 class="fw-bold text-dark mb-3" style="font-size: 17px;">📊 Kết Quả Theo Từng Bài Ngữ Pháp</h2>
      <div class="row g-3">
        @foreach($details as $d)
          <div class="col-md-6">
            <div class="p-3 rounded-3 h-100 d-flex flex-column justify-content-between"
                 style="background: #f8fafc; border: 1px solid {{ !empty($d['passed']) ? '#bbf7d0' : '#fecaca' }};">
              <div>
                <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                  <div class="fw-bold text-dark" style="font-size: 14.5px;">{{ $d['lesson_title'] ?? '' }}</div>
                  <span class="badge rounded-pill px-2.5 py-1 fw-bold flex-shrink-0"
                        style="background: {{ !empty($d['passed']) ? '#dcfce7' : '#fef2f2' }}; color: {{ !empty($d['passed']) ? '#15803d' : '#dc2626' }}; font-size: 11.5px;">
                    {{ $d['score'] ?? 0 }}đ ({{ $d['correct'] ?? 0 }}/{{ $d['total'] ?? 0 }})
                  </span>
                </div>
                <div class="text-muted small mb-2">{{ $d['topic_title'] ?? '' }}</div>
                <div class="progress mb-3" style="height: 6px; border-radius: 999px; background: #e2e8f0;">
                  <div class="progress-bar {{ !empty($d['passed']) ? 'bg-success' : 'bg-danger' }}" style="width: {{ $d['score'] ?? 0 }}%;"></div>
                </div>
              </div>
              <div class="d-flex gap-2">
                <a href="{{ route('grammar.lesson.show', $d['lesson_id']) }}"
                   class="btn btn-sm btn-light border fw-semibold flex-grow-1 text-decoration-none"
                   style="border-radius: 8px; font-size: 12px;">
                  📖 Xem lý thuyết
                </a>
                @if(empty($d['passed']))
                  <a href="{{ route('grammar.lessons.review', $d['lesson_id']) }}"
                     class="btn btn-sm btn-warning fw-bold flex-grow-1 text-dark text-decoration-none"
                     style="border-radius: 8px; font-size: 12px;">
                    🔄 Ôn lại ngay
                  </a>
                @endif
              </div>
            </div>
          </div>
        @endforeach
      </div>
    </div>

    <!-- Self-Reflection Note -->
    <div class="periodic-card p-4 mb-4">
      <h2 class="fw-bold text-dark mb-2" style="font-size: 17px;">📝 Ghi Chú Rút Kinh Nghiệm</h2>
      <form action="{{ route('grammar.periodic.note', $assessment->id) }}" method="POST">
        @csrf
        <textarea name="notes" rows="3" class="form-control mb-2" placeholder="Ghi lại những lỗi hay nhầm hoặc chủ đề cần ưu tiên ôn lại trong tuần tới..." style="border-radius: 10px; font-size: 13.5px;">{{ $assessment->notes }}</textarea>
        <div class="d-flex justify-content-end">
          <button type="submit" class="btn btn-sm btn-primary fw-semibold px-3" style="border-radius: 8px; color: #ffffff !important;">
            💾 Lưu ghi chú
          </button>
        </div>
      </form>
    </div>

    <!-- Detailed Answer Review -->
    <div class="d-flex flex-column gap-3">
      @foreach($details as $d)
        <div class="periodic-card overflow-hidden">
          <div class="px-4 py-3 border-bottom d-flex justify-content-between align-items-center" style="background: #f8fafc;">
            <span class="fw-bold text-dark" style="font-size: 15px;">{{ $loop->iteration }}. {{ $d['lesson_title'] ?? '' }}</span>
            <span class="badge rounded-pill px-2.5 py-1 fw-bold"
                  style="background: {{ !empty($d['passed']) ? '#dcfce7' : '#fef2f2' }}; color: {{ !empty($d['passed']) ? '#15803d' : '#dc2626' }}; font-size: 11.5px;">
              {{ $d['score'] ?? 0 }}/100đ
            </span>
          </div>
          <div class="p-4 d-flex flex-column gap-2.5">
            @foreach(($d['items'] ?? []) as $item)
              <div class="p-3 rounded-3" style="background: {{ !empty($item['is_correct']) ? '#f0fdf4' : '#fef2f2' }}; border: 1px solid {{ !empty($item['is_correct']) ? '#bbf7d0' : '#fecaca' }};">
                <div class="d-flex justify-content-between align-items-center mb-1">
                  <span class="fw-bold text-dark small">[{{ $item['type'] ?? '' }}] {{ $item['label'] ?? '' }}</span>
                  <span class="badge rounded-pill {{ !empty($item['is_correct']) ? 'bg-success' : 'bg-danger' }}" style="font-size: 10.5px;">
                    {{ !empty($item['is_correct']) ? '✓ Đúng' : '✗ Sai' }}
                  </span>
                </div>
                <div class="small mb-1">
                  <span class="text-muted">Bạn viết:</span>
                  <strong class="{{ !empty($item['is_correct']) ? 'text-success' : 'text-danger' }}">
                    {{ !empty($item['student']) ? $item['student'] : '(Bỏ trống)' }}
                  </strong>
                </div>
                @if(empty($item['is_correct']))
                  <div class="small">
                    <span class="text-muted">Đáp án chuẩn:</span>
                    <strong class="text-dark">{{ $item['expected'] ?? '' }}</strong>
                  </div>
                @endif
              </div>
            @endforeach
          </div>
        </div>
      @endforeach
    </div>
  </div>
@endsection
