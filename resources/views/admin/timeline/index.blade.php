@extends('vocabularies.vocabulary')

@section('title', 'Timeline Dự Án (Chỉ Admin)')

@section('content_voca')
<style>
  .pt-page {
    background: #f8fafc;
    min-height: 100vh;
  }
  .pt-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 16px;
    box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
  }
  .pt-stat-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 16px;
    padding: 18px 20px;
    box-shadow: 0 2px 8px rgba(15, 23, 42, 0.03);
    transition: transform 0.15s ease, box-shadow 0.15s ease;
  }
  .pt-stat-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(15, 23, 42, 0.06);
  }
  .pt-date-header {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    background: #0f172a;
    color: #ffffff;
    padding: 8px 16px;
    border-radius: 999px;
    font-weight: 700;
    font-size: 14px;
    box-shadow: 0 4px 12px rgba(15, 23, 42, 0.14);
  }
  .pt-timeline-list {
    position: relative;
    padding-left: 34px;
    margin-top: 18px;
    margin-bottom: 34px;
  }
  .pt-timeline-list::before {
    content: '';
    position: absolute;
    left: 11px;
    top: 8px;
    bottom: 12px;
    width: 3px;
    background: linear-gradient(180deg, #cbd5e1 0%, #e2e8f0 100%);
    border-radius: 4px;
  }
  .pt-timeline-item {
    position: relative;
    margin-bottom: 18px;
  }
  .pt-timeline-item:last-child {
    margin-bottom: 0;
  }
  .pt-timeline-dot {
    position: absolute;
    left: -30px;
    top: 22px;
    width: 16px;
    height: 16px;
    border-radius: 50%;
    border: 3px solid #ffffff;
    box-shadow: 0 0 0 2px #cbd5e1;
  }
  .pt-item-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 16px;
    padding: 18px 20px;
    box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
    transition: border-color 0.2s ease, box-shadow 0.2s ease;
  }
  .pt-item-card:hover {
    border-color: #cbd5e1;
    box-shadow: 0 8px 22px rgba(15, 23, 42, 0.06);
  }
  .pt-pill {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    font-size: 12px;
    font-weight: 600;
    padding: 4px 10px;
    border-radius: 999px;
    line-height: 1.2;
  }
  .pt-detail-list {
    margin: 10px 0 0 0;
    padding-left: 18px;
    color: #334155;
    font-size: 13.5px;
  }
  .pt-detail-list li {
    margin-bottom: 5px;
    line-height: 1.5;
  }
  .pt-file-chip {
    display: inline-block;
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    font-size: 11.5px;
    background: #f1f5f9;
    color: #334155;
    border: 1px solid #e2e8f0;
    border-radius: 6px;
    padding: 2px 8px;
    margin: 2px 4px 2px 0;
  }
</style>

<div class="container-fluid py-4 px-4 pt-page text-start">
  <!-- Header -->
  <div class="d-flex justify-content-between align-items-start align-items-md-center flex-wrap gap-3 mb-4">
    <div>
      <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
        <h1 class="fw-bold text-dark mb-0" style="font-size: 28px; letter-spacing: -0.5px;">🗓️ Timeline Dự Án</h1>
        <span class="badge rounded-pill px-3 py-2" style="background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; font-size: 12px;">
          🔒 Chỉ tài khoản Admin nhìn thấy
        </span>
      </div>
      <p class="text-muted mb-0" style="font-size: 14px;">
        Nhật ký tiến độ và toàn bộ các hạng mục công việc đã triển khai trên hệ thống theo từng ngày.
      </p>
    </div>

    <div class="d-flex gap-2 flex-wrap">
      <button type="button" class="btn btn-primary fw-bold px-4 py-2 shadow-sm d-flex align-items-center gap-2"
              style="border-radius: 10px; background: #2563eb; border: none;"
              data-bs-toggle="modal" data-bs-target="#createTimelineModal">
        <span>➕</span> Ghi nhận công việc mới
      </button>
    </div>
  </div>

  <!-- Alerts -->
  @if(session('success'))
    <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-4" role="alert" style="border-radius: 12px; background: #ecfdf5; color: #065f46;">
      <strong>✅ Thành công!</strong> {{ session('success') }}
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
  @endif

  @if($errors->any())
    <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-4" role="alert" style="border-radius: 12px; background: #fef2f2; color: #991b1b;">
      <strong>⚠️ Vui lòng kiểm tra lại dữ liệu:</strong>
      <ul class="mb-0 mt-1 small">
        @foreach($errors->all() as $error)
          <li>{{ $error }}</li>
        @endforeach
      </ul>
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
  @endif

  <!-- KPI Stats -->
  <div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
      <div class="pt-stat-card">
        <div class="text-muted small fw-semibold mb-1">📋 Tổng mốc công việc</div>
        <div class="fs-3 fw-bold text-dark">{{ $stats['total'] }}</div>
      </div>
    </div>
    <div class="col-6 col-lg-3">
      <div class="pt-stat-card">
        <div class="text-muted small fw-semibold mb-1">✅ Đã hoàn thành</div>
        <div class="fs-3 fw-bold" style="color: #059669;">{{ $stats['completed'] }}</div>
      </div>
    </div>
    <div class="col-6 col-lg-3">
      <div class="pt-stat-card">
        <div class="text-muted small fw-semibold mb-1">🔥 Hôm nay ({{ \Carbon\Carbon::parse($todayStr)->format('d/m/Y') }})</div>
        <div class="fs-3 fw-bold" style="color: #2563eb;">{{ $stats['today_count'] }}</div>
      </div>
    </div>
    <div class="col-6 col-lg-3">
      <div class="pt-stat-card">
        <div class="text-muted small fw-semibold mb-1">📅 Số ngày ghi nhận</div>
        <div class="fs-3 fw-bold" style="color: #7c3aed;">{{ $stats['total_days'] }}</div>
      </div>
    </div>
  </div>

  <!-- Filter Bar -->
  <div class="pt-card p-3 p-md-4 mb-4">
    <form method="GET" action="{{ route('admin.timeline.index') }}" class="row g-2 align-items-end">
      <div class="col-md-4">
        <label class="form-label small fw-semibold text-muted mb-1">Tìm kiếm công việc</label>
        <input type="text" name="q" value="{{ $filters['q'] }}" class="form-control" placeholder="Nhập tiêu đề, mô tả hoặc chi tiết..." style="border-radius: 10px;">
      </div>
      <div class="col-6 col-md-2">
        <label class="form-label small fw-semibold text-muted mb-1">Ngày thực hiện</label>
        <select name="date" class="form-select" style="border-radius: 10px;">
          <option value="">Tất cả các ngày</option>
          @foreach($availableDates as $d)
            <option value="{{ $d }}" {{ $filters['date'] === $d ? 'selected' : '' }}>
              {{ \Carbon\Carbon::parse($d)->format('d/m/Y') }}
            </option>
          @endforeach
        </select>
      </div>
      <div class="col-6 col-md-2">
        <label class="form-label small fw-semibold text-muted mb-1">Phân hệ</label>
        <select name="module" class="form-select" style="border-radius: 10px;">
          <option value="">Tất cả phân hệ</option>
          @foreach($modules as $key => $meta)
            <option value="{{ $key }}" {{ $filters['module'] === $key ? 'selected' : '' }}>
              {{ $meta['icon'] }} {{ $meta['label'] }}
            </option>
          @endforeach
        </select>
      </div>
      <div class="col-6 col-md-2">
        <label class="form-label small fw-semibold text-muted mb-1">Trạng thái</label>
        <select name="status" class="form-select" style="border-radius: 10px;">
          <option value="">Tất cả trạng thái</option>
          @foreach($statuses as $key => $meta)
            <option value="{{ $key }}" {{ $filters['status'] === $key ? 'selected' : '' }}>
              {{ $meta['icon'] }} {{ $meta['label'] }}
            </option>
          @endforeach
        </select>
      </div>
      <div class="col-6 col-md-2 d-flex gap-2">
        <button type="submit" class="btn btn-dark fw-semibold w-100" style="border-radius: 10px;">🔍 Lọc</button>
        <a href="{{ route('admin.timeline.index') }}" class="btn btn-outline-secondary" style="border-radius: 10px;" title="Đặt lại bộ lọc">↺</a>
      </div>
    </form>
  </div>

  <!-- Timeline Grouped By Date -->
  @if($groupedTimelines->isEmpty())
    <div class="pt-card p-5 text-center">
      <div style="font-size: 42px;" class="mb-2">🗓️</div>
      <h5 class="fw-bold text-dark">Chưa có mốc công việc nào phù hợp</h5>
      <p class="text-muted small mb-3">Thử xóa bộ lọc hoặc bấm nút bên dưới để ghi nhận công việc mới vào Timeline dự án.</p>
      <button type="button" class="btn btn-primary fw-semibold px-4" style="border-radius: 10px;" data-bs-toggle="modal" data-bs-target="#createTimelineModal">
        ➕ Ghi nhận công việc mới
      </button>
    </div>
  @else
    @php
      $dayNames = [
        0 => 'Chủ Nhật',
        1 => 'Thứ Hai',
        2 => 'Thứ Ba',
        3 => 'Thứ Tư',
        4 => 'Thứ Năm',
        5 => 'Thứ Sáu',
        6 => 'Thứ Bảy',
      ];
    @endphp

    @foreach($groupedTimelines as $dateKey => $dayItems)
      @php
        $carbonDate = \Carbon\Carbon::parse($dateKey);
        $vnDay = $dayNames[$carbonDate->dayOfWeek] ?? '';
        $isToday = $dateKey === $todayStr;
      @endphp

      <div class="mb-4">
        <div class="d-flex align-items-center gap-2 flex-wrap">
          <div class="pt-date-header">
            <span>📅 {{ $vnDay }}, {{ $carbonDate->format('d/m/Y') }}</span>
            <span class="badge rounded-pill bg-primary" style="font-size: 11.5px;">{{ $dayItems->count() }} hạng mục</span>
          </div>
          @if($isToday)
            <span class="badge rounded-pill px-3 py-2 fw-bold" style="background: #dbeafe; color: #1d4ed8; font-size: 12px;">
              ✨ Hôm nay
            </span>
          @endif
        </div>

        <div class="pt-timeline-list">
          @foreach($dayItems as $item)
            @php
              $modMeta = $modules[$item->module] ?? $modules['general'];
              $stMeta  = $statuses[$item->status] ?? $statuses['completed'];
              $detailsList = is_array($item->details) ? $item->details : [];
              $filesList   = is_array($item->files_changed) ? $item->files_changed : [];
            @endphp

            <div class="pt-timeline-item">
              <div class="pt-timeline-dot" style="background: {{ $modMeta['color'] }}; box-shadow: 0 0 0 3px {{ $modMeta['bg'] }};"></div>

              <div class="pt-item-card">
                <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap">
                  <div class="d-flex align-items-center gap-2 flex-wrap">
                    @if($item->time_slot)
                      <span class="pt-pill" style="background: #f1f5f9; color: #0f172a; font-family: ui-monospace, monospace;">
                        🕒 {{ $item->time_slot }}
                      </span>
                    @endif
                    <span class="pt-pill" style="background: {{ $modMeta['bg'] }}; color: {{ $modMeta['color'] }};">
                      {{ $modMeta['icon'] }} {{ $modMeta['label'] }}
                    </span>
                    <span class="pt-pill" style="background: {{ $stMeta['bg'] }}; color: {{ $stMeta['color'] }};">
                      {{ $stMeta['icon'] }} {{ $stMeta['label'] }}
                    </span>
                    @if($item->priority === 'high')
                      <span class="pt-pill" style="background: #fef2f2; color: #dc2626;">🔥 Trọng tâm</span>
                    @endif
                  </div>

                  <div class="d-flex align-items-center gap-1">
                    <button type="button"
                            class="btn btn-sm btn-outline-secondary px-2 py-1 edit-timeline-btn"
                            style="border-radius: 8px; font-size: 12px;"
                            data-bs-toggle="modal"
                            data-bs-target="#editTimelineModal"
                            data-id="{{ $item->id }}"
                            data-work-date="{{ $item->work_date->format('Y-m-d') }}"
                            data-time-slot="{{ $item->time_slot }}"
                            data-module="{{ $item->module }}"
                            data-title="{{ $item->title }}"
                            data-summary="{{ $item->summary }}"
                            data-details="{{ implode("\n", $detailsList) }}"
                            data-files="{{ implode("\n", $filesList) }}"
                            data-status="{{ $item->status }}"
                            data-priority="{{ $item->priority }}"
                            data-sort-order="{{ $item->sort_order }}">
                      ✏️ Sửa
                    </button>
                    <form action="{{ route('admin.timeline.destroy', $item->id) }}" method="POST" class="d-inline"
                          onsubmit="return confirm('Xóa mốc công việc này khỏi Timeline dự án?');">
                      @csrf
                      @method('DELETE')
                      <button type="submit" class="btn btn-sm btn-outline-danger px-2 py-1" style="border-radius: 8px; font-size: 12px;">
                        🗑️
                      </button>
                    </form>
                  </div>
                </div>

                <h5 class="fw-bold text-dark mt-2 mb-1" style="font-size: 17px; line-height: 1.4;">
                  {{ $item->title }}
                </h5>

                @if($item->summary)
                  <p class="text-muted mb-2" style="font-size: 13.5px; line-height: 1.55;">
                    {{ $item->summary }}
                  </p>
                @endif

                @if(count($detailsList) > 0)
                  <ul class="pt-detail-list">
                    @foreach($detailsList as $detailLine)
                      <li>{{ $detailLine }}</li>
                    @endforeach
                  </ul>
                @endif

                @if(count($filesList) > 0)
                  <div class="mt-3 pt-2 border-top" style="border-color: #f1f5f9 !important;">
                    <div class="small text-muted fw-semibold mb-1" style="font-size: 11.5px;">📁 Tệp / Bảng liên quan:</div>
                    <div>
                      @foreach($filesList as $filePath)
                        <span class="pt-file-chip">{{ $filePath }}</span>
                      @endforeach
                    </div>
                  </div>
                @endif

                @if($item->creator)
                  <div class="mt-2 text-end">
                    <span class="text-muted" style="font-size: 11.5px;">
                      Ghi nhận bởi: <strong>{{ $item->creator->name }}</strong>
                    </span>
                  </div>
                @endif
              </div>
            </div>
          @endforeach
        </div>
      </div>
    @endforeach
  @endif
</div>

<!-- MODAL: THÊM MỚI -->
<div class="modal fade" id="createTimelineModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content border-0 shadow-lg" style="border-radius: 18px;">
      <div class="modal-header border-bottom px-4 py-3">
        <h5 class="modal-title fw-bold">➕ Ghi nhận công việc mới vào Timeline</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form action="{{ route('admin.timeline.store') }}" method="POST">
        @csrf
        <div class="modal-body px-4 py-3">
          <div class="row g-3">
            <div class="col-md-4">
              <label class="form-label small fw-semibold">Ngày thực hiện <span class="text-danger">*</span></label>
              <input type="date" name="work_date" class="form-control" value="{{ $todayStr }}" required style="border-radius: 10px;">
            </div>
            <div class="col-md-4">
              <label class="form-label small fw-semibold">Mốc giờ (VD: 14:30)</label>
              <input type="text" name="time_slot" class="form-control" placeholder="VD: 14:30" style="border-radius: 10px;">
            </div>
            <div class="col-md-4">
              <label class="form-label small fw-semibold">Phân hệ <span class="text-danger">*</span></label>
              <select name="module" class="form-select" required style="border-radius: 10px;">
                @foreach($modules as $key => $meta)
                  <option value="{{ $key }}">{{ $meta['icon'] }} {{ $meta['label'] }}</option>
                @endforeach
              </select>
            </div>

            <div class="col-12">
              <label class="form-label small fw-semibold">Tiêu đề công việc <span class="text-danger">*</span></label>
              <input type="text" name="title" class="form-control" placeholder="VD: Hoàn thiện chức năng..." required style="border-radius: 10px;">
            </div>

            <div class="col-12">
              <label class="form-label small fw-semibold">Mô tả tóm tắt</label>
              <textarea name="summary" rows="2" class="form-control" placeholder="Tóm tắt ngắn mục tiêu & kết quả..." style="border-radius: 10px;"></textarea>
            </div>

            <div class="col-12">
              <label class="form-label small fw-semibold">Chi tiết các đầu việc (mỗi dòng 1 ý)</label>
              <textarea name="details_text" rows="4" class="form-control" placeholder="- Tạo bảng CSDL...&#10;- Thiết kế giao diện...&#10;- Kiểm thử chức năng..." style="border-radius: 10px;"></textarea>
            </div>

            <div class="col-12">
              <label class="form-label small fw-semibold">Tệp / Bảng liên quan (mỗi dòng 1 đường dẫn)</label>
              <textarea name="files_text" rows="2" class="form-control font-monospace" placeholder="app/Http/Controllers/...&#10;resources/views/..." style="border-radius: 10px; font-size: 12.5px;"></textarea>
            </div>

            <div class="col-md-4">
              <label class="form-label small fw-semibold">Trạng thái</label>
              <select name="status" class="form-select" required style="border-radius: 10px;">
                @foreach($statuses as $key => $meta)
                  <option value="{{ $key }}">{{ $meta['icon'] }} {{ $meta['label'] }}</option>
                @endforeach
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label small fw-semibold">Mức độ ưu tiên</label>
              <select name="priority" class="form-select" required style="border-radius: 10px;">
                <option value="normal">Bình thường</option>
                <option value="high">🔥 Trọng tâm</option>
                <option value="low">Thấp</option>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label small fw-semibold">Thứ tự trong ngày</label>
              <input type="number" name="sort_order" min="0" class="form-control" placeholder="Tự động" style="border-radius: 10px;">
            </div>
          </div>
        </div>
        <div class="modal-footer border-top px-4 py-3">
          <button type="button" class="btn btn-light fw-semibold" data-bs-dismiss="modal" style="border-radius: 10px;">Hủy</button>
          <button type="submit" class="btn btn-primary fw-bold px-4" style="border-radius: 10px; background: #2563eb; border: none;">💾 Lưu vào Timeline</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- MODAL: CHỈNH SỬA -->
<div class="modal fade" id="editTimelineModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content border-0 shadow-lg" style="border-radius: 18px;">
      <div class="modal-header border-bottom px-4 py-3">
        <h5 class="modal-title fw-bold">✏️ Chỉnh sửa mốc công việc</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form id="editTimelineForm" method="POST">
        @csrf
        <div class="modal-body px-4 py-3">
          <div class="row g-3">
            <div class="col-md-4">
              <label class="form-label small fw-semibold">Ngày thực hiện <span class="text-danger">*</span></label>
              <input type="date" name="work_date" id="edit_work_date" class="form-control" required style="border-radius: 10px;">
            </div>
            <div class="col-md-4">
              <label class="form-label small fw-semibold">Mốc giờ</label>
              <input type="text" name="time_slot" id="edit_time_slot" class="form-control" style="border-radius: 10px;">
            </div>
            <div class="col-md-4">
              <label class="form-label small fw-semibold">Phân hệ <span class="text-danger">*</span></label>
              <select name="module" id="edit_module" class="form-select" required style="border-radius: 10px;">
                @foreach($modules as $key => $meta)
                  <option value="{{ $key }}">{{ $meta['icon'] }} {{ $meta['label'] }}</option>
                @endforeach
              </select>
            </div>

            <div class="col-12">
              <label class="form-label small fw-semibold">Tiêu đề công việc <span class="text-danger">*</span></label>
              <input type="text" name="title" id="edit_title" class="form-control" required style="border-radius: 10px;">
            </div>

            <div class="col-12">
              <label class="form-label small fw-semibold">Mô tả tóm tắt</label>
              <textarea name="summary" id="edit_summary" rows="2" class="form-control" style="border-radius: 10px;"></textarea>
            </div>

            <div class="col-12">
              <label class="form-label small fw-semibold">Chi tiết các đầu việc (mỗi dòng 1 ý)</label>
              <textarea name="details_text" id="edit_details_text" rows="4" class="form-control" style="border-radius: 10px;"></textarea>
            </div>

            <div class="col-12">
              <label class="form-label small fw-semibold">Tệp / Bảng liên quan (mỗi dòng 1 đường dẫn)</label>
              <textarea name="files_text" id="edit_files_text" rows="2" class="form-control font-monospace" style="border-radius: 10px; font-size: 12.5px;"></textarea>
            </div>

            <div class="col-md-4">
              <label class="form-label small fw-semibold">Trạng thái</label>
              <select name="status" id="edit_status" class="form-select" required style="border-radius: 10px;">
                @foreach($statuses as $key => $meta)
                  <option value="{{ $key }}">{{ $meta['icon'] }} {{ $meta['label'] }}</option>
                @endforeach
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label small fw-semibold">Mức độ ưu tiên</label>
              <select name="priority" id="edit_priority" class="form-select" required style="border-radius: 10px;">
                <option value="normal">Bình thường</option>
                <option value="high">🔥 Trọng tâm</option>
                <option value="low">Thấp</option>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label small fw-semibold">Thứ tự trong ngày</label>
              <input type="number" name="sort_order" id="edit_sort_order" min="0" class="form-control" style="border-radius: 10px;">
            </div>
          </div>
        </div>
        <div class="modal-footer border-top px-4 py-3">
          <button type="button" class="btn btn-light fw-semibold" data-bs-dismiss="modal" style="border-radius: 10px;">Hủy</button>
          <button type="submit" class="btn btn-primary fw-bold px-4" style="border-radius: 10px; background: #2563eb; border: none;">💾 Lưu thay đổi</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
  document.addEventListener('DOMContentLoaded', function () {
    const updateUrlTemplate = "{{ route('admin.timeline.update', ['id' => '__ID__']) }}";
    const form = document.getElementById('editTimelineForm');

    document.querySelectorAll('.edit-timeline-btn').forEach(function (btn) {
      btn.addEventListener('click', function () {
        const id = this.getAttribute('data-id');
        form.action = updateUrlTemplate.replace('__ID__', id);

        document.getElementById('edit_work_date').value = this.getAttribute('data-work-date') || '';
        document.getElementById('edit_time_slot').value = this.getAttribute('data-time-slot') || '';
        document.getElementById('edit_module').value = this.getAttribute('data-module') || 'general';
        document.getElementById('edit_title').value = this.getAttribute('data-title') || '';
        document.getElementById('edit_summary').value = this.getAttribute('data-summary') || '';
        document.getElementById('edit_details_text').value = this.getAttribute('data-details') || '';
        document.getElementById('edit_files_text').value = this.getAttribute('data-files') || '';
        document.getElementById('edit_status').value = this.getAttribute('data-status') || 'completed';
        document.getElementById('edit_priority').value = this.getAttribute('data-priority') || 'normal';
        document.getElementById('edit_sort_order').value = this.getAttribute('data-sort-order') || '0';
      });
    });
  });
</script>
@endsection
