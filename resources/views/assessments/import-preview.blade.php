@extends('assessments.app')

@section('title', 'Xem trước Đề thi Import')

@section('content')
<div class="container py-4" style="max-width: 1180px;">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
      <h1 class="h3 fw-bold mb-1"><i class="bi bi-eye text-primary me-2"></i>Bước 2: Xem trước & Kiểm tra Đề thi</h1>
      <p class="text-muted mb-0">
        File: <strong>{{ $meta['original_filename'] }}</strong> — Đề thi: <strong>{{ $meta['title'] }}</strong>
      </p>
    </div>
    <a href="{{ route('assessments.import.form') }}" class="btn btn-outline-secondary">
      <i class="bi bi-arrow-left me-1"></i> Chọn file khác
    </a>
  </div>

  {{-- Errors & Warnings --}}
  @if(!empty($errorsList))
    <div class="alert alert-danger">
      <h6 class="fw-bold mb-2"><i class="bi bi-x-circle-fill me-1"></i>Phát hiện {{ count($errorsList) }} lỗi dòng dữ liệu (các dòng lỗi bị bỏ qua):</h6>
      <ul class="mb-0 small">
        @foreach($errorsList as $e)
          <li>{{ $e }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  @if(!empty($warningsList))
    <div class="alert alert-warning">
      <h6 class="fw-bold mb-2"><i class="bi bi-exclamation-triangle-fill me-1"></i>Lưu ý ({{ count($warningsList) }}):</h6>
      <ul class="mb-0 small">
        @foreach($warningsList as $w)
          <li>{{ $w }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  {{-- Summary Strip --}}
  <div class="row g-3 mb-4">
    <div class="col-md-3 col-6">
      <div class="card border-0 shadow-sm text-center p-3">
        <div class="small text-muted">Câu hỏi hợp lệ</div>
        <div class="fs-3 fw-bold text-primary">{{ $summary['total_questions'] }}</div>
      </div>
    </div>
    <div class="col-md-3 col-6">
      <div class="card border-0 shadow-sm text-center p-3">
        <div class="small text-muted">Tổng điểm</div>
        <div class="fs-3 fw-bold text-success">{{ $summary['total_points'] }}</div>
      </div>
    </div>
    <div class="col-md-3 col-6">
      <div class="card border-0 shadow-sm text-center p-3">
        <div class="small text-muted">Thời gian / Điểm đạt</div>
        <div class="fs-5 fw-bold text-dark mt-1">{{ $meta['duration'] }} phút / ≥ {{ $meta['passing_score'] }}%</div>
      </div>
    </div>
    <div class="col-md-3 col-6">
      <div class="card border-0 shadow-sm text-center p-3">
        <div class="small text-muted">Danh mục đề</div>
        <div class="fs-6 fw-bold text-dark mt-1">{{ $selectedCategory->name ?? 'Tổng hợp' }}</div>
      </div>
    </div>
  </div>

  {{-- Breakdown by Type --}}
  @if(!empty($summary['by_type']))
    <div class="card border-0 shadow-sm mb-4">
      <div class="card-body py-3 d-flex flex-wrap align-items-center gap-2">
        <span class="fw-semibold small text-muted me-2">Phân bổ dạng câu hỏi:</span>
        @foreach($summary['by_type'] as $tKey => $tCount)
          @php $tm = $questionTypes[$tKey] ?? ['label' => $tKey, 'icon' => 'bi-question-circle']; @endphp
          <span class="badge bg-light text-dark border px-3 py-2">
            <i class="bi {{ $tm['icon'] }} text-primary me-1"></i>{{ $tm['label'] }}: <strong>{{ $tCount }}</strong>
          </span>
        @endforeach
      </div>
    </div>
  @endif

  {{-- Confirm Actions --}}
  @if(!empty($questions))
    <div class="card border-primary border-opacity-25 bg-primary bg-opacity-10 mb-4">
      <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
          <div class="fw-bold text-primary">Dữ liệu đã sẵn sàng để lưu!</div>
          <div class="small text-muted">Kiểm tra nhanh danh sách câu hỏi bên dưới rồi bấm Lưu đề thi.</div>
        </div>
        <form action="{{ route('assessments.import.confirm') }}" method="POST" class="d-flex flex-wrap gap-2">
          @csrf
          <input type="hidden" name="preview_token" value="{{ $previewToken }}">
          <button type="submit" name="after_save" value="list" class="btn btn-outline-primary fw-semibold bg-white">
            <i class="bi bi-save me-1"></i> Lưu vào Kho đề
          </button>
          <button type="submit" name="after_save" value="do_now" class="btn btn-primary fw-semibold">
            <i class="bi bi-play-circle me-1"></i> Lưu & Làm bài ngay
          </button>
        </form>
      </div>
    </div>

    {{-- Questions Preview List --}}
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-white py-3">
        <h5 class="fw-bold mb-0">Xem trước {{ count($questions) }} câu hỏi</h5>
      </div>
      <div class="list-group list-group-flush">
        @foreach($questions as $idx => $q)
          @php $tm = $questionTypes[$q['question_type']] ?? ['label' => $q['question_type'], 'icon' => 'bi-question-circle']; @endphp
          <div class="list-group-item py-3">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
              <div class="d-flex flex-wrap align-items-center gap-2">
                <span class="badge bg-dark">Câu {{ $idx + 1 }}</span>
                <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25">
                  <i class="bi {{ $tm['icon'] }} me-1"></i>{{ $tm['label'] }}
                </span>
                <span class="badge bg-light text-dark border">{{ $q['section_title'] }}</span>
                <span class="badge bg-secondary bg-opacity-10 text-secondary">{{ $q['category'] }}</span>
              </div>
              <span class="small fw-semibold text-success">{{ $q['point'] }} điểm</span>
            </div>

            @if(!empty($q['passage_content']))
              <div class="p-2 px-3 mb-2 rounded bg-light border-start border-4 border-info small text-muted">
                <strong>Đoạn văn ({{ $q['passage_group'] }}):</strong> {{ \Illuminate\Support\Str::limit($q['passage_content'], 260) }}
              </div>
            @endif

            <div class="fw-semibold mb-2">{{ $q['question'] }}</div>

            @if($q['question_type'] === 'matching' && is_array($q['options']))
              <div class="row g-2 small mb-2">
                <div class="col-md-6">
                  <div class="p-2 rounded bg-light">
                    <strong>Cột trái:</strong>
                    @foreach($q['options']['left'] ?? [] as $it)
                      <div>{{ $it['key'] }}. {{ $it['text'] }}</div>
                    @endforeach
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="p-2 rounded bg-light">
                    <strong>Cột phải:</strong>
                    @foreach($q['options']['right'] ?? [] as $it)
                      <div>{{ $it['key'] }}. {{ $it['text'] }}</div>
                    @endforeach
                  </div>
                </div>
              </div>
            @elseif($q['question_type'] === 'true_false' && is_array($q['options']))
              <div class="d-flex gap-2 mb-2">
                @foreach($q['options'] as $opt)
                  <span class="badge bg-light text-dark border">{{ $opt }}</span>
                @endforeach
              </div>
            @elseif(is_array($q['options']) && !empty($q['options']))
              <div class="row g-2 small mb-2">
                @foreach($q['options'] as $opt)
                  <div class="col-md-6">
                    <div class="p-2 rounded bg-light border"><strong>{{ $opt['key'] ?? '' }}.</strong> {{ $opt['text'] ?? '' }}</div>
                  </div>
                @endforeach
              </div>
            @endif

            <div class="small">
              <span class="text-success fw-semibold"><i class="bi bi-check-circle me-1"></i>Đáp án:</span>
              <code>{{ $q['answer'] ?: '(Chưa có gợi ý)' }}</code>
              @if(!empty($q['explanation']))
                <span class="text-muted ms-3"><i class="bi bi-lightbulb text-warning me-1"></i>{{ $q['explanation'] }}</span>
              @endif
            </div>
          </div>
        @endforeach
      </div>
    </div>
  @else
    <div class="alert alert-warning">
      Không có câu hỏi hợp lệ nào để lưu. Vui lòng kiểm tra lại file Excel theo các lỗi ở trên và tải lên lại.
    </div>
  @endif
</div>
@endsection
