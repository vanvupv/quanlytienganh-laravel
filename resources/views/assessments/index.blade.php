@extends('assessments.app')

@section('title', 'Kho Đề Thi & Đánh Giá Năng Lực')

@section('content')
<style>
  .exam-hub-wrap { padding: 24px 28px 48px; max-width: 1380px; margin: 0 auto; }
  .exam-stat-card {
    background: #fff;
    border-radius: 14px;
    padding: 18px 20px;
    border: 1px solid #e2e8f0;
    box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
    transition: transform .15s ease;
  }
  .exam-stat-card:hover { transform: translateY(-2px); }
  .exam-stat-icon {
    width: 44px; height: 44px; border-radius: 12px;
    display: inline-flex; align-items: center; justify-content: center;
    font-size: 1.25rem;
  }
  .exam-card {
    background: #fff;
    border-radius: 14px;
    border: 1px solid #e2e8f0;
    box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
    transition: all .18s ease;
    height: 100%;
    display: flex;
    flex-direction: column;
  }
  .exam-card:hover {
    border-color: #93c5fd;
    box-shadow: 0 8px 24px rgba(37, 99, 235, 0.09);
  }
  .exam-card-body { padding: 18px 20px; flex: 1; }
  .exam-card-footer {
    padding: 12px 20px;
    border-top: 1px solid #f1f5f9;
    background: #f8fafc;
    border-radius: 0 0 14px 14px;
  }
  .type-pill {
    display: inline-flex; align-items: center; gap: 4px;
    font-size: 0.74rem; padding: 3px 8px; border-radius: 999px;
    background: #f1f5f9; color: #334155; font-weight: 500;
  }
</style>

<div class="exam-hub-wrap">
  {{-- Header + Action Toolbar --}}
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
      <h1 class="h3 fw-bold mb-1 text-dark">
        <i class="bi bi-journal-check text-primary me-2"></i>Tài liệu Đề thi & Đánh giá
      </h1>
      <p class="text-muted mb-0">Import đề thi từ Excel, làm bài theo từng dạng câu hỏi, chấm điểm tự động và theo dõi lịch sử tiến bộ.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
      <a href="{{ route('assessments.template') }}" class="btn btn-outline-success">
        <i class="bi bi-file-earmark-excel me-1"></i> Excel mẫu
      </a>
      <a href="{{ route('assessments.template.word') }}" class="btn btn-outline-primary">
        <i class="bi bi-file-earmark-word me-1"></i> Word mẫu
      </a>
      <a href="{{ route('assessments.import.form') }}" class="btn btn-primary">
        <i class="bi bi-cloud-arrow-up me-1"></i> Import Đề (Excel / Word / PDF)
      </a>
      <a href="{{ route('assessments.categories.index') }}" class="btn btn-outline-secondary">
        <i class="bi bi-tags me-1"></i> Danh mục câu hỏi
      </a>
      <a href="{{ route('assessments.history.all') }}" class="btn btn-outline-dark">
        <i class="bi bi-clock-history me-1"></i> Lịch sử thi
      </a>
    </div>
  </div>

  {{-- Flash Messages --}}
  @if(session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
      <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  @endif
  @if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
      <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  @endif
  @if(session('info'))
    <div class="alert alert-info alert-dismissible fade show" role="alert">
      <i class="bi bi-info-circle-fill me-2"></i>{{ session('info') }}
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  @endif

  {{-- Summary Cards --}}
  <div class="row g-3 mb-4">
    <div class="col-md-3 col-sm-6">
      <div class="exam-stat-card d-flex align-items-center gap-3">
        <div class="exam-stat-icon bg-primary bg-opacity-10 text-primary">
          <i class="bi bi-collection"></i>
        </div>
        <div>
          <div class="text-muted small">Tổng số đề thi</div>
          <div class="fs-4 fw-bold text-dark">{{ $totalExamsCount }}</div>
          <div class="small text-muted">{{ $excelExamsCount }} đề từ Excel</div>
        </div>
      </div>
    </div>
    <div class="col-md-3 col-sm-6">
      <div class="exam-stat-card d-flex align-items-center gap-3">
        <div class="exam-stat-icon bg-success bg-opacity-10 text-success">
          <i class="bi bi-check2-all"></i>
        </div>
        <div>
          <div class="text-muted small">Tổng lượt đã thi</div>
          <div class="fs-4 fw-bold text-dark">{{ $totalAttemptsCount }}</div>
          <div class="small text-success">{{ $passedAttemptsCount }} lượt đạt chuẩn</div>
        </div>
      </div>
    </div>
    <div class="col-md-3 col-sm-6">
      <div class="exam-stat-card d-flex align-items-center gap-3">
        <div class="exam-stat-icon bg-info bg-opacity-10 text-info">
          <i class="bi bi-graph-up-arrow"></i>
        </div>
        <div>
          <div class="text-muted small">Điểm trung bình</div>
          <div class="fs-4 fw-bold text-dark">{{ $avgUserPercent }}%</div>
          <div class="small text-muted">Trên tất cả các lần thi</div>
        </div>
      </div>
    </div>
    <div class="col-md-3 col-sm-6">
      <div class="exam-stat-card d-flex align-items-center gap-3">
        <div class="exam-stat-icon bg-warning bg-opacity-10 text-warning">
          <i class="bi bi-stopwatch"></i>
        </div>
        <div>
          <div class="text-muted small">Tổng thời gian đã làm</div>
          <div class="fs-4 fw-bold text-dark">{{ $totalStudyDurationFormatted }}</div>
          <div class="small text-muted">TB: {{ $avgAttemptDurationFormatted }} / lần</div>
        </div>
      </div>
    </div>
  </div>

  {{-- Filter Bar --}}
  <div class="card border-0 shadow-sm mb-4">
    <div class="card-body py-3">
      <form method="GET" action="{{ route('assessments.index') }}" class="row g-2 align-items-end">
        <div class="col-md-3">
          <label class="form-label small text-muted mb-1">Tìm kiếm đề thi</label>
          <div class="input-group">
            <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
            <input type="text" name="q" value="{{ $search }}" class="form-control" placeholder="Tên đề thi, mô tả...">
          </div>
        </div>
        <div class="col-md-3">
          <label class="form-label small text-muted mb-1">Danh mục</label>
          <select name="category_id" class="form-select">
            <option value="">-- Tất cả danh mục --</option>
            @foreach($categories as $cat)
              <option value="{{ $cat->id }}" {{ (string) $categoryId === (string) $cat->id ? 'selected' : '' }}>
                {{ $cat->name }} ({{ $cat->assessments_count }})
              </option>
            @endforeach
          </select>
        </div>
        <div class="col-md-2">
          <label class="form-label small text-muted mb-1">Chặng lộ trình</label>
          <select name="roadmap_step_id" class="form-select">
            <option value="">-- Tất cả lộ trình --</option>
            @foreach($roadmapSteps as $rStep)
              <option value="{{ $rStep['id'] }}" {{ (string) $roadmapStepFilter === (string) $rStep['id'] ? 'selected' : '' }}>
                {{ $rStep['icon'] }} {{ \Illuminate\Support\Str::limit($rStep['title'], 28) }}
              </option>
            @endforeach
          </select>
        </div>
        <div class="col-md-2">
          <label class="form-label small text-muted mb-1">Nguồn đề</label>
          <select name="source" class="form-select">
            <option value="">Tất cả</option>
            <option value="excel" {{ $sourceFilter === 'excel' ? 'selected' : '' }}>Import Excel</option>
            <option value="word" {{ $sourceFilter === 'word' ? 'selected' : '' }}>Import Word (.docx)</option>
            <option value="pdf" {{ $sourceFilter === 'pdf' ? 'selected' : '' }}>Import PDF</option>
            <option value="manual" {{ $sourceFilter === 'manual' ? 'selected' : '' }}>Tạo thủ công</option>
          </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
          <button type="submit" class="btn btn-primary flex-fill">Lọc</button>
          @if($search || $categoryId || $sourceFilter || $roadmapStepFilter)
            <a href="{{ route('assessments.index') }}" class="btn btn-outline-secondary" title="Xóa bộ lọc">
              <i class="bi bi-x-lg"></i>
            </a>
          @endif
        </div>
      </form>
    </div>
  </div>

  {{-- Exam Cards Grid --}}
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="fw-bold mb-0">Kho đề thi ({{ $allExams->count() }})</h5>
  </div>

  @if($allExams->isEmpty())
    <div class="card border-0 shadow-sm text-center py-5 mb-4">
      <div class="card-body">
        <i class="bi bi-file-earmark-spreadsheet display-4 text-muted mb-3 d-block"></i>
        <h5 class="fw-bold">Chưa có đề thi nào</h5>
        <p class="text-muted mb-4">Hãy tải file Excel mẫu (đã có sẵn ví dụ cho cả 7 dạng câu hỏi) và Import để trải nghiệm ngay!</p>
        <div class="d-flex justify-content-center gap-2">
          <a href="{{ route('assessments.template') }}" class="btn btn-outline-success">
            <i class="bi bi-download me-1"></i> Tải Excel mẫu
          </a>
          <a href="{{ route('assessments.import.form') }}" class="btn btn-primary">
            <i class="bi bi-cloud-arrow-up me-1"></i> Import Đề thi đầu tiên
          </a>
        </div>
      </div>
    </div>
  @else
    @php $typeMeta = \App\Models\AssessmentDetail::QUESTION_TYPES; @endphp
    <div class="row g-3 mb-5">
      @foreach($allExams as $exam)
        <div class="col-lg-4 col-md-6">
          <div class="exam-card">
            <div class="exam-card-body">
              <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                <div class="d-flex flex-wrap gap-1">
                  @if($exam->category)
                    <span class="badge" style="background-color: {{ $exam->category->color }};">
                      <i class="bi {{ $exam->category->icon }} me-1"></i>{{ $exam->category->name }}
                    </span>
                  @else
                    <span class="badge bg-secondary">Tổng hợp</span>
                  @endif

                  @if($exam->source === 'excel')
                    <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25">
                      <i class="bi bi-file-earmark-excel me-1"></i>Excel
                    </span>
                  @elseif($exam->source === 'word')
                    <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25">
                      <i class="bi bi-file-earmark-word me-1"></i>Word
                    </span>
                  @elseif($exam->source === 'pdf')
                    <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25">
                      <i class="bi bi-file-earmark-pdf me-1"></i>PDF
                    </span>
                  @endif
                </div>

                <form action="{{ route('assessments.destroy', $exam->id) }}" method="POST"
                      onsubmit="return confirm('Bạn có chắc muốn xóa đề thi này cùng toàn bộ lịch sử làm bài?');">
                  @csrf
                  @method('DELETE')
                  <button type="submit" class="btn btn-sm btn-link text-danger p-0" title="Xóa đề thi">
                    <i class="bi bi-trash"></i>
                  </button>
                </form>
              </div>

              <h5 class="fw-bold mb-1 text-dark">{{ $exam->title }}</h5>
              @if($exam->description)
                <p class="text-muted small mb-2">{{ \Illuminate\Support\Str::limit($exam->description, 100) }}</p>
              @endif

              <div class="d-flex flex-wrap gap-3 small text-muted my-2">
                <span><i class="bi bi-list-ol me-1"></i><strong>{{ $exam->details_count }}</strong> câu</span>
                <span><i class="bi bi-clock me-1"></i><strong>{{ $exam->duration }}</strong> phút</span>
                <span><i class="bi bi-award me-1"></i>Đạt ≥ <strong>{{ (int) ($exam->passing_score ?: 50) }}%</strong></span>
              </div>

              {{-- Question type pills --}}
              @if(!empty($exam->question_type_counts))
                <div class="d-flex flex-wrap gap-1 mt-2">
                  @foreach($exam->question_type_counts as $qType => $qCount)
                    @php $meta = $typeMeta[$qType] ?? ['label' => $qType, 'icon' => 'bi-question-circle']; @endphp
                    <span class="type-pill">
                      <i class="bi {{ $meta['icon'] }}"></i>
                      {{ $meta['label'] }} ({{ $qCount }})
                    </span>
                  @endforeach
                </div>
              @endif

              {{-- Linked Roadmap Steps --}}
              @if(!empty($exam->linked_roadmap_steps))
                <div class="d-flex flex-wrap align-items-center gap-1 mt-2">
                  @foreach($exam->linked_roadmap_steps as $lStep)
                    <span class="badge bg-info bg-opacity-10 text-info-emphasis border border-info border-opacity-25 d-inline-flex align-items-center gap-1">
                      <a href="{{ route('roadmap.index') }}" class="text-decoration-none text-reset">
                        {{ $lStep['icon'] }} {{ \Illuminate\Support\Str::limit($lStep['title'], 24) }}
                      </a>
                      <form action="{{ route('assessments.roadmap.detach') }}" method="POST" class="d-inline m-0">
                        @csrf
                        @method('DELETE')
                        <input type="hidden" name="roadmap_step_id" value="{{ $lStep['id'] }}">
                        <input type="hidden" name="assessment_id" value="{{ $exam->id }}">
                        <button type="submit" class="btn btn-link p-0 text-danger text-decoration-none" style="font-size:0.8rem;line-height:1;" title="Gỡ khỏi lộ trình">×</button>
                      </form>
                    </span>
                  @endforeach
                </div>
              @endif

              {{-- User attempt status --}}
              <div class="mt-3 pt-2 border-top d-flex justify-content-between align-items-center small">
                @if($exam->user_attempt_count > 0)
                  <span class="text-muted">
                    Đã thi <strong>{{ $exam->user_attempt_count }}</strong> lần • <i class="bi bi-clock"></i> {{ $exam->user_total_duration_formatted }}
                  </span>
                  <span class="fw-bold {{ ($exam->user_best_percent ?? 0) >= ($exam->passing_score ?: 50) ? 'text-success' : 'text-danger' }}">
                    Cao nhất: {{ round((float) $exam->user_best_percent, 1) }}%
                  </span>
                @else
                  <span class="text-muted fst-italic">Chưa thi lần nào</span>
                  <span class="badge bg-light text-dark border">Mới</span>
                @endif
              </div>
            </div>

            <div class="exam-card-footer d-flex flex-wrap gap-2">
              @if($exam->user_in_progress)
                <a href="{{ route('assessments.do', $exam->id) }}" class="btn btn-sm btn-warning flex-fill fw-semibold">
                  <i class="bi bi-play-fill me-1"></i>Tiếp tục làm (Lần #{{ $exam->user_in_progress->attempt_number }})
                </a>
              @elseif($exam->user_attempt_count > 0)
                <a href="{{ route('assessments.do', ['id' => $exam->id, 'retake' => 1]) }}" class="btn btn-sm btn-primary flex-fill fw-semibold">
                  <i class="bi bi-arrow-repeat me-1"></i>Làm lại đề
                </a>
                <a href="{{ route('assessments.result', ['id' => $exam->id, 'attempt' => $exam->user_latest_attempt->id]) }}"
                   class="btn btn-sm btn-outline-success" title="Xem kết quả gần nhất">
                  <i class="bi bi-eye"></i>
                </a>
              @else
                <a href="{{ route('assessments.do', ['id' => $exam->id, 'retake' => 1]) }}" class="btn btn-sm btn-primary flex-fill fw-semibold">
                  <i class="bi bi-play-circle me-1"></i>Bắt đầu làm bài
                </a>
              @endif

              <a href="{{ route('assessments.history.exam', $exam->id) }}" class="btn btn-sm btn-outline-secondary" title="Lịch sử các lần thi">
                <i class="bi bi-clock-history"></i>
              </a>

              <div class="dropdown">
                <button class="btn btn-sm btn-outline-info dropdown-toggle" type="button" data-bs-toggle="dropdown" title="Gắn đề này vào chặng lộ trình">
                  <i class="bi bi-signpost-split"></i>
                </button>
                <div class="dropdown-menu dropdown-menu-end shadow-sm p-2" style="min-width: 240px;">
                  <div class="small fw-bold text-muted px-2 mb-1">Gắn vào chặng lộ trình:</div>
                  @foreach($roadmapSteps as $rStep)
                    <form action="{{ route('assessments.roadmap.attach') }}" method="POST" class="m-0">
                      @csrf
                      <input type="hidden" name="roadmap_step_id" value="{{ $rStep['id'] }}">
                      <input type="hidden" name="assessment_id" value="{{ $exam->id }}">
                      <button type="submit" class="dropdown-item small py-1">
                        {{ $rStep['icon'] }} {{ \Illuminate\Support\Str::limit($rStep['title'], 30) }}
                      </button>
                    </form>
                  @endforeach
                  <div class="dropdown-divider"></div>
                  <a href="{{ route('roadmap.index') }}" class="dropdown-item small text-primary fw-semibold">
                    <i class="bi bi-arrow-right-circle me-1"></i>Mở trang Lộ trình
                  </a>
                </div>
              </div>

              <div class="dropdown">
                <button class="btn btn-sm btn-outline-dark dropdown-toggle" type="button" data-bs-toggle="dropdown" title="Xuất file PDF / Word">
                  <i class="bi bi-download"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                  <li><h6 class="dropdown-header small">Xuất PDF (.pdf)</h6></li>
                  <li>
                    <a class="dropdown-item small" href="{{ route('assessments.export.pdf', $exam->id) }}">
                      <i class="bi bi-file-earmark-pdf text-danger me-1"></i> Bản đề thi (không đáp án)
                    </a>
                  </li>
                  <li>
                    <a class="dropdown-item small" href="{{ route('assessments.export.pdf', ['id' => $exam->id, 'answers' => 1]) }}">
                      <i class="bi bi-file-earmark-pdf-fill text-danger me-1"></i> Bản có đáp án & lời giải
                    </a>
                  </li>
                  <li><hr class="dropdown-divider"></li>
                  <li><h6 class="dropdown-header small">Xuất Word (.docx)</h6></li>
                  <li>
                    <a class="dropdown-item small" href="{{ route('assessments.export.docx', $exam->id) }}">
                      <i class="bi bi-file-earmark-word text-primary me-1"></i> Bản đề thi (không đáp án)
                    </a>
                  </li>
                  <li>
                    <a class="dropdown-item small" href="{{ route('assessments.export.docx', ['id' => $exam->id, 'answers' => 1]) }}">
                      <i class="bi bi-file-earmark-word-fill text-primary me-1"></i> Bản có đáp án & lời giải
                    </a>
                  </li>
                </ul>
              </div>
            </div>
          </div>
        </div>
      @endforeach
    </div>
  @endif

  {{-- Recent Attempts Table --}}
  @if($recentAttempts->isNotEmpty())
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
        <h5 class="fw-bold mb-0"><i class="bi bi-clock-history text-primary me-2"></i>Các lần thi gần đây của bạn</h5>
        <a href="{{ route('assessments.history.all') }}" class="btn btn-sm btn-outline-primary">Xem tất cả</a>
      </div>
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
            @foreach($recentAttempts as $att)
              <tr>
                <td>
                  <div class="fw-semibold">{{ $att->assessment->title ?? 'Đề thi đã xóa' }}</div>
                  @if($att->assessment && $att->assessment->category)
                    <span class="badge small" style="background-color: {{ $att->assessment->category->color }};">
                      {{ $att->assessment->category->name }}
                    </span>
                  @endif
                </td>
                <td class="text-center"><span class="badge bg-light text-dark border">#{{ $att->attempt_number }}</span></td>
                <td class="text-center">
                  @if($att->mode === 'wrong_only')
                    <span class="badge bg-warning text-dark">Ôn câu sai</span>
                  @else
                    <span class="badge bg-primary bg-opacity-10 text-primary">Toàn bộ đề</span>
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
                    <a href="{{ route('assessments.result', ['id' => $att->assessment_id, 'attempt' => $att->id]) }}"
                       class="btn btn-sm btn-outline-primary">
                      Xem chi tiết
                    </a>
                  @endif
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>
  @endif
</div>
@endsection
