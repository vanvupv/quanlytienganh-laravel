@extends('assessments.app')

@section('title', 'Danh Mục Câu Hỏi')

@section('content')
<div class="container py-4" style="max-width: 1180px;">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
      <h1 class="h3 fw-bold mb-1"><i class="bi bi-tags text-primary me-2"></i>Danh mục Câu hỏi & Phân loại Dạng đề</h1>
      <p class="text-muted mb-0">Quản lý các danh mục kỹ năng/chủ đề và theo dõi số lượng câu hỏi theo từng dạng giao diện.</p>
    </div>
    <a href="{{ route('assessments.index') }}" class="btn btn-outline-secondary">
      <i class="bi bi-arrow-left me-1"></i> Quay lại Kho đề
    </a>
  </div>

  @if(session('success'))
    <div class="alert alert-success alert-dismissible fade show">
      <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  @endif

  {{-- 7 Question Types Overview --}}
  <div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white py-3">
      <h6 class="fw-bold mb-0"><i class="bi bi-ui-checks-grid text-info me-2"></i>7 Loại câu hỏi hệ thống hỗ trợ</h6>
    </div>
    <div class="card-body">
      <div class="row g-2">
        @foreach($questionTypes as $typeKey => $meta)
          <div class="col-md-3 col-sm-6">
            <div class="p-3 rounded border bg-light h-100 d-flex align-items-center justify-content-between">
              <div>
                <div class="fw-semibold small"><i class="bi {{ $meta['icon'] }} text-primary me-1"></i>{{ $meta['label'] }}</div>
                <div class="text-muted" style="font-size: 0.75rem;"><code>{{ $typeKey }}</code></div>
              </div>
              <span class="badge bg-primary rounded-pill">{{ $typeStats[$typeKey] ?? 0 }}</span>
            </div>
          </div>
        @endforeach
      </div>
    </div>
  </div>

  <div class="row g-4">
    {{-- Add Category Form --}}
    <div class="col-lg-4">
      <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3">
          <h6 class="fw-bold mb-0"><i class="bi bi-plus-circle text-success me-1"></i>Thêm danh mục mới</h6>
        </div>
        <div class="card-body">
          <form action="{{ route('assessments.categories.store') }}" method="POST">
            @csrf
            <div class="mb-3">
              <label class="form-label small fw-semibold">Tên danh mục <span class="text-danger">*</span></label>
              <input type="text" name="name" class="form-control" placeholder="VD: TOEIC Part 5" required>
            </div>
            <div class="mb-3">
              <label class="form-label small fw-semibold">Mô tả</label>
              <textarea name="description" rows="2" class="form-control" placeholder="Mô tả ngắn về danh mục..."></textarea>
            </div>
            <div class="row g-2 mb-3">
              <div class="col-6">
                <label class="form-label small fw-semibold">Màu badge</label>
                <input type="color" name="color" value="#2563eb" class="form-control form-control-color w-100">
              </div>
              <div class="col-6">
                <label class="form-label small fw-semibold">Thứ tự</label>
                <input type="number" name="sort_order" value="10" min="0" class="form-control">
              </div>
            </div>
            <div class="mb-3">
              <label class="form-label small fw-semibold">Icon (Bootstrap Icons)</label>
              <input type="text" name="icon" value="bi-bookmark-star" class="form-control" placeholder="bi-book, bi-award...">
            </div>
            <button type="submit" class="btn btn-primary w-100 fw-semibold">
              <i class="bi bi-plus-lg me-1"></i> Thêm danh mục
            </button>
          </form>
        </div>
      </div>
    </div>

    {{-- Categories Table --}}
    <div class="col-lg-8">
      <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3">
          <h6 class="fw-bold mb-0">Danh sách danh mục ({{ $categories->count() }})</h6>
        </div>
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>Danh mục</th>
                <th>Mã (Slug)</th>
                <th class="text-center">Số đề</th>
                <th class="text-center">Số câu hỏi</th>
                <th class="text-end">Thao tác</th>
              </tr>
            </thead>
            <tbody>
              @foreach($categories as $cat)
                <tr>
                  <td>
                    <span class="badge me-2" style="background-color: {{ $cat->color }};">
                      <i class="bi {{ $cat->icon }}"></i>
                    </span>
                    <strong>{{ $cat->name }}</strong>
                    @if($cat->description)
                      <div class="small text-muted">{{ $cat->description }}</div>
                    @endif
                  </td>
                  <td><code>{{ $cat->slug }}</code></td>
                  <td class="text-center">{{ $cat->assessments_count }}</td>
                  <td class="text-center">{{ $cat->questions_count }}</td>
                  <td class="text-end">
                    <form action="{{ route('assessments.categories.destroy', $cat->id) }}" method="POST" class="d-inline"
                          onsubmit="return confirm('Xóa danh mục {{ $cat->name }}? Các đề thi cũ vẫn được giữ lại.');">
                      @csrf
                      @method('DELETE')
                      <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                    </form>
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection
