@extends('grammars.grammar')

@section('title', 'Ôn Tập Ngữ Pháp: ' . $lesson->title)

@section('content_grammar')
  <link rel="stylesheet" href="{{ asset('assets/css/grammar-review.css') }}?v={{ time() }}">

  <div class="container-fluid py-4 px-3 px-lg-4 gr-shell {{ $requestedMode === 'copy_diff' ? 'gr-shell-wide' : 'gr-shell-narrow' }}"
       id="grammarReviewApp"
       data-store-url="{{ route('grammar.lessons.custom-methods.store', $lesson->id) }}"
       data-update-url-template="{{ route('grammar.lessons.custom-methods.update', ['id' => $lesson->id, 'methodId' => '__ID__']) }}">

    <!-- Header & Live Stopwatch -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
      <div>
        <a href="{{ route('grammar.lesson.show', $lesson->id) }}" class="text-decoration-none text-muted fw-bold small d-inline-flex align-items-center gap-1">
          ← Quay lại bài học
        </a>
        <h1 class="fw-bold text-dark mt-2 mb-1" style="font-size: 24px; letter-spacing: -0.4px;">🔄 Ôn Tập & Củng Cố Ngữ Pháp</h1>
        <p class="text-muted mb-0 small">
          Bài học: <span class="fw-semibold text-primary">{{ $lesson->title }}</span>
          <span class="mx-1.5 text-secondary">•</span>
          Điểm đạt chuẩn: <span class="fw-bold text-success">{{ $lesson->passing_score }}%</span>
        </p>
      </div>

      <div class="d-flex align-items-center gap-2.5 flex-wrap">
        <button type="button"
                class="btn btn-outline-dark fw-bold px-3 py-2 d-inline-flex align-items-center gap-1.5"
                data-bs-toggle="modal"
                data-bs-target="#lessonHubReviewHistoryModal"
                style="border-radius: 10px; font-size: 13px;">
          📜 Lịch sử ôn ({{ $lesson->reviews->count() }})
        </button>

        <div class="gr-timer-card">
          <div class="gr-timer-label">Thời gian ôn tập</div>
          <div class="gr-timer-value font-monospace" id="live-timer">00:00</div>
        </div>
      </div>
    </div>

    @if(session('success'))
      <div class="alert alert-success border-0 shadow-sm rounded-3 mb-4 d-flex align-items-center justify-content-between">
        <span>✅ {{ session('success') }}</span>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>
    @endif

    @if($errors->any())
      <div class="alert alert-danger border-0 shadow-sm rounded-3 mb-4">
        <strong class="d-block mb-1">⚠️ Vui lòng kiểm tra lại dữ liệu:</strong>
        <ul class="mb-0 small">
          @foreach($errors->all() as $err)
            <li>{{ $err }}</li>
          @endforeach
        </ul>
      </div>
    @endif

    <!-- Mode Switcher Module -->
    @include('grammars.reviews.partials.mode-switcher')

    <!-- Active Review Mode Module -->
    @if($requestedMode === 'copy_diff')
      @include('grammars.reviews.partials.copy-diff')
    @elseif($requestedMode === 'structured_recall')
      @include('grammars.reviews.partials.structured-recall')
    @elseif($requestedMode === 'custom')
      @include('grammars.reviews.partials.custom-methods')
    @endif
  </div>

  <!-- Custom Review Method Builder Modal Module -->
  @include('grammars.reviews.partials.custom-method-modal')

  <!-- Review History Modal Module -->
  @include('grammars.reviews.partials.review-history-modal')

  <script type="application/json" id="grammarSeedCustomItems">@json($seedCustomItems ?? [])</script>
  <script src="{{ asset('assets/js/grammar-review.js') }}?v={{ time() }}"></script>
@endsection
