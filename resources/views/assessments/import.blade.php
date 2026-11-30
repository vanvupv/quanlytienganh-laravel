@extends('assessments.app')

@section('title', 'Import Đề Thi (Excel / Word / PDF)')

@section('content')
<div class="container py-4" style="max-width: 1140px;">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
      <h1 class="h3 fw-bold mb-1"><i class="bi bi-cloud-arrow-up text-primary me-2"></i>Import Đề Thi (Excel / Word / PDF)</h1>
      <p class="text-muted mb-0">Hỗ trợ tải lên file <code>.xlsx</code>, <code>.csv</code>, <code>.docx</code> hoặc <code>.pdf</code> — tự động phân tích & xem trước trước khi lưu.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
      <a href="{{ route('assessments.template') }}" class="btn btn-success">
        <i class="bi bi-file-earmark-excel me-1"></i> Excel mẫu (.xlsx)
      </a>
      <a href="{{ route('assessments.template.word') }}" class="btn btn-primary">
        <i class="bi bi-file-earmark-word me-1"></i> Word mẫu (.docx)
      </a>
      <a href="{{ route('assessments.index') }}" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> Quay lại Kho đề
      </a>
    </div>
  </div>

  @if(session('error'))
    <div class="alert alert-danger"><i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}</div>
  @endif
  @if($errors->any())
    <div class="alert alert-danger">
      <ul class="mb-0">
        @foreach($errors->all() as $err)
          <li>{{ $err }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  <div class="row g-4">
    {{-- Form Upload --}}
    <div class="col-lg-7">
      <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3">
          <h5 class="fw-bold mb-0"><i class="bi bi-sliders text-primary me-2"></i>Bước 1: Thông tin đề thi & Chọn file Excel</h5>
        </div>
        <div class="card-body">
          <form action="{{ route('assessments.import.preview') }}" method="POST" enctype="multipart/form-data">
            @csrf

            <div class="mb-3">
              <label class="form-label fw-semibold">Tên đề thi <span class="text-danger">*</span></label>
              <input type="text" name="title" value="{{ old('title') }}" class="form-control"
                     placeholder="VD: Đề kiểm tra TOEIC Mini Test #01" required>
            </div>

            <div class="row g-3 mb-3">
              <div class="col-md-6">
                <label class="form-label fw-semibold">Danh mục đề thi</label>
                <select name="category_id" class="form-select">
                  <option value="">-- Tự động / Tổng hợp --</option>
                  @foreach($categories as $cat)
                    <option value="{{ $cat->id }}" {{ (string) old('category_id') === (string) $cat->id ? 'selected' : '' }}>
                      {{ $cat->name }}
                    </option>
                  @endforeach
                </select>
              </div>
              <div class="col-md-3">
                <label class="form-label fw-semibold">Thời gian (phút) <span class="text-danger">*</span></label>
                <input type="number" name="duration" value="{{ old('duration', 30) }}" min="1" max="360" class="form-control" required>
              </div>
              <div class="col-md-3">
                <label class="form-label fw-semibold">Điểm đạt (%) <span class="text-danger">*</span></label>
                <input type="number" name="passing_score" value="{{ old('passing_score', 50) }}" min="0" max="100" class="form-control" required>
              </div>
            </div>

            <div class="mb-3">
              <label class="form-label fw-semibold">Gắn vào chặng lộ trình học (tùy chọn)</label>
              <select name="roadmap_step_id" class="form-select">
                <option value="">-- Không gắn lộ trình --</option>
                @foreach($roadmapSteps as $rStep)
                  <option value="{{ $rStep['id'] }}" {{ (string) old('roadmap_step_id') === (string) $rStep['id'] ? 'selected' : '' }}>
                    {{ $rStep['icon'] }} {{ $rStep['title'] }}
                  </option>
                @endforeach
              </select>
              <div class="form-text">Đề thi sau khi lưu sẽ hiển thị trực tiếp trong chặng lộ trình bạn chọn tại <code>/roadmap</code>.</div>
            </div>

            <div class="mb-3">
              <label class="form-label fw-semibold">Mô tả ngắn</label>
              <textarea name="description" rows="2" class="form-control" placeholder="Mục tiêu, phạm vi kiến thức của đề thi...">{{ old('description') }}</textarea>
            </div>

            <div class="mb-3">
              <label class="form-label fw-semibold">File đề thi (<code>.xlsx</code>, <code>.csv</code>, <code>.docx</code> hoặc <code>.pdf</code>) <span class="text-danger">*</span></label>
              <input type="file" name="excel_file" accept=".xlsx,.csv,.docx,.pdf" class="form-control form-control-lg" required>
              <div class="form-text">
                Dung lượng tối đa 15MB. Với Word nên dùng định dạng <code>.docx</code>; với PDF cần là file văn bản (có thể copy chữ, không phải ảnh scan).
              </div>
            </div>

            <div class="form-check mb-4">
              <input class="form-check-input" type="checkbox" name="allow_retake" value="1" id="allowRetake" checked>
              <label class="form-check-label" for="allowRetake">
                Cho phép làm lại đề thi nhiều lần & lưu lịch sử từng lần thi
              </label>
            </div>

            <button type="submit" class="btn btn-primary btn-lg w-100 fw-semibold">
              <i class="bi bi-eye me-2"></i>Phân tích & Xem trước Đề thi
            </button>
          </form>
        </div>
      </div>
    </div>

    {{-- Guide --}}
    <div class="col-lg-5">
      <div class="card border-0 shadow-sm mb-3">
        <div class="card-header bg-white py-3">
          <h6 class="fw-bold mb-0"><i class="bi bi-ui-checks-grid text-info me-2"></i>7 Loại câu hỏi hỗ trợ (<code>question_type</code>)</h6>
        </div>
        <div class="list-group list-group-flush small">
          <div class="list-group-item">
            <code>single_choice</code> — <strong>Trắc nghiệm 1 đáp án</strong><br>
            <span class="text-muted">Điền A/B/C/D vào <code>option_a..d</code>. Đáp án VD: <code>B</code></span>
          </div>
          <div class="list-group-item">
            <code>multiple_choice</code> — <strong>Trắc nghiệm nhiều đáp án</strong><br>
            <span class="text-muted">Đáp án cách nhau bằng dấu phẩy. VD: <code>A,C</code></span>
          </div>
          <div class="list-group-item">
            <code>true_false</code> — <strong>Đúng / Sai (T/F/NG)</strong><br>
            <span class="text-muted">Mặc định True/False (thêm <code>Not Given</code> ở <code>option_c</code> nếu cần).</span>
          </div>
          <div class="list-group-item">
            <code>fill_blank</code> — <strong>Điền vào chỗ trống</strong><br>
            <span class="text-muted">Nhiều đáp án chấp nhận cách nhau bằng <code>|</code>. VD: <code>had left|left</code></span>
          </div>
          <div class="list-group-item">
            <code>matching</code> — <strong>Nối cặp</strong><br>
            <span class="text-muted"><code>option_a</code>: <code>1:Apple; 2:Book</code> | <code>option_b</code>: <code>A:Táo; B:Sách</code> | Đáp án: <code>1-A, 2-B</code></span>
          </div>
          <div class="list-group-item">
            <code>reading_group</code> — <strong>Đọc hiểu theo đoạn văn</strong><br>
            <span class="text-muted">Cùng <code>passage_group</code> (VD: <code>PASSAGE_1</code>) sẽ ghép chung khung 2 cột.</span>
          </div>
          <div class="list-group-item">
            <code>essay</code> — <strong>Tự luận / Viết câu</strong><br>
            <span class="text-muted"><code>correct_answer</code> là gợi ý chấm điểm. Cho phép tự chấm sau khi nộp.</span>
          </div>
        </div>
      </div>

      <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3">
          <h6 class="fw-bold mb-0"><i class="bi bi-file-earmark-word text-primary me-2"></i>Cấu trúc khi Import từ Word (<code>.docx</code>) / PDF</h6>
        </div>
        <div class="card-body small">
          <pre class="bg-light p-2 rounded border mb-2" style="font-size:0.78rem;white-space:pre-wrap;">Part 1: Từ vựng & Ngữ pháp
Câu 1 [single_choice] [1đ]: Choose the synonym of "abundant":
A. Scarce
B. Plentiful
C. Tiny
D. Fragile
Đáp án: B
Giải thích: Abundant = Plentiful (dồi dào).</pre>
          <div class="text-muted">
            Hệ thống tự nhận diện <code>Part N:</code>, <code>Passage [CODE]:</code>, <code>Câu N:</code> / <code>Question N:</code> / <code>1.</code>, <code>A. B. C. D.</code>, <code>Left:</code> / <code>Right:</code>, <code>Đáp án:</code> / <code>Answer:</code>, <code>Giải thích:</code>. File Word xuất ra từ hệ thống (bản có đáp án) có thể Import ngược lại nguyên vẹn!
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection
