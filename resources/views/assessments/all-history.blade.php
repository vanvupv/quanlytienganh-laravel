@extends('assessments.app')

@section('title', 'Lịch sử thi tổng hợp')

@section('content')
<div class="container py-4" style="max-width: 1200px;">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
      <h1 class="h3 fw-bold mb-1"><i class="bi bi-clock-history text-primary me-2"></i>Lịch sử thi tổng hợp</h1>
      <p class="text-muted mb-0">Theo dõi toàn bộ các lượt làm đề thi của bạn và xem lại kết quả bất kỳ lúc nào.</p>
    </div>
    <a href="{{ route('assessments.index') }}" class="btn btn-outline-secondary">
      <i class="bi bi-arrow-left me-1"></i> Quay lại Kho đề thi
    </a>
  </div>

  {{-- Summary Cards --}}
  <div class="row row-cols-2 row-cols-md-5 g-3 mb-4">
    <div class="col">
      <div class="card border-0 shadow-sm text-center p-3 h-100">
        <div class="small text-muted">Tổng lượt thi</div>
        <div class="fs-3 fw-bold text-primary">{{ $stats['total_attempts'] }}</div>
      </div>
    </div>
    <div class="col">
      <div class="card border-0 shadow-sm text-center p-3 h-100">
        <div class="small text-muted">Số đề đã thi</div>
        <div class="fs-3 fw-bold text-dark">{{ $stats['unique_exams'] }}</div>
      </div>
    </div>
    <div class="col">
      <div class="card border-0 shadow-sm text-center p-3 h-100">
        <div class="small text-muted">Điểm trung bình</div>
        <div class="fs-3 fw-bold text-info">{{ $stats['avg_percent'] }}%</div>
      </div>
    </div>
    <div class="col">
      <div class="card border-0 shadow-sm text-center p-3 h-100">
        <div class="small text-muted">Lượt đạt chuẩn</div>
        <div class="fs-3 fw-bold text-success">{{ $stats['passed_count'] }}</div>
      </div>
    </div>
    <div class="col">
      <div class="card border-0 shadow-sm text-center p-3 h-100">
        <div class="small text-muted">Tổng thời gian làm</div>
        <div class="fs-4 fw-bold text-warning mt-1">{{ $stats['total_duration_formatted'] }}</div>
        <div class="small text-muted">TB: {{ $stats['avg_duration_formatted'] }} / lần</div>
      </div>
    </div>
  </div>

  {{-- Filter by Exam --}}
  <div class="card border-0 shadow-sm mb-4">
    <div class="card-body py-3">
      <form method="GET" action="{{ route('assessments.history.all') }}" class="row g-2 align-items-center">
        <div class="col-md-6">
          <select name="assessment_id" class="form-select">
            <option value="">-- Tất cả đề thi --</option>
            @foreach($exams as $ex)
              <option value="{{ $ex->id }}" {{ (string) $assessmentId === (string) $ex->id ? 'selected' : '' }}>
                {{ $ex->title }}
              </option>
            @endforeach
          </select>
        </div>
        <div class="col-md-3">
          <button type="submit" class="btn btn-primary">Lọc lịch sử</button>
          @if($assessmentId)
            <a href="{{ route('assessments.history.all') }}" class="btn btn-outline-secondary ms-1">Bỏ lọc</a>
          @endif
        </div>
      </form>
    </div>
  </div>

  {{-- Table --}}
  <div class="card border-0 shadow-sm">
    @if($attempts->isEmpty())
      <div class="card-body text-center py-5 text-muted">
        Chưa có lượt thi nào được ghi nhận.
      </div>
    @else
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th>Đề thi</th>
              <th class="text-center">Lần thi</th>
              <th class="text-center">Chế độ</th>
              <th class="text-center">Đúng / Tổng</th>
              <th class="text-center">Điểm (%)</th>
              <th class="text-center">Thời gian làm</th>
              <th>Hoàn thành lúc</th>
              <th class="text-end">Thao tác</th>
            </tr>
          </thead>
          <tbody>
            @foreach($attempts as $att)
              <tr>
                <td>
                  <div class="fw-semibold">{{ $att->assessment->title ?? 'Đề thi đã xóa' }}</div>
                  @if($att->assessment && $att->assessment->category)
                    <span class="badge small" style="background-color: {{ $att->assessment->category->color }};">
                      {{ $att->assessment->category->name }}
                    </span>
                  @endif
                </td>
                <td class="text-center"><span class="badge bg-dark">#{{ $att->attempt_number }}</span></td>
                <td class="text-center">
                  @if($att->mode === 'wrong_only')
                    <span class="badge bg-warning text-dark">Ôn câu sai</span>
                  @else
                    <span class="badge bg-primary bg-opacity-10 text-primary">Toàn bộ</span>
                  @endif
                </td>
                <td class="text-center fw-semibold">{{ $att->correct_count }} / {{ $att->total_questions }}</td>
                <td class="text-center">
                  <span class="badge {{ $att->is_passed ? 'bg-success' : 'bg-danger' }}">
                    {{ round((float) $att->percentage, 1) }}%
                  </span>
                </td>
                <td class="text-center small text-muted">{{ $att->duration_formatted }}</td>
                <td class="small text-muted">{{ $att->finished_at ? $att->finished_at->format('d/m/Y H:i') : '-' }}</td>
                <td class="text-end">
                  @if($att->assessment)
                    <div class="btn-group btn-group-sm">
                      <a href="{{ route('assessments.result', ['id' => $att->assessment_id, 'attempt' => $att->id]) }}"
                         class="btn btn-outline-primary">Xem kết quả</a>
                      <a href="{{ route('assessments.history.exam', $att->assessment_id) }}"
                         class="btn btn-outline-secondary">Lịch sử đề</a>
                    </div>
                  @endif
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
