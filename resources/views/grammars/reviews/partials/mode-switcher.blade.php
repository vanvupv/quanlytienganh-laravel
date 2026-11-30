<div class="card border-0 shadow-sm p-3 mb-4 rounded-4 bg-white">
  <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2.5">
    <span class="fw-bold text-secondary small text-uppercase" style="font-size: 11px; letter-spacing: 0.5px;">
      🎯 Chọn phương pháp ôn tập cho bài học này
    </span>
    <button type="button" class="btn btn-sm btn-dark fw-bold px-3 py-1.5 d-inline-flex align-items-center gap-1.5"
            id="btnOpenCreateCustomMethod" style="border-radius: 8px; font-size: 12px;">
      ➕ Tạo phương pháp tùy chỉnh mới
    </button>
  </div>

  <div class="row g-2.5">
    <div class="col-md-4">
      <a href="{{ route('grammar.lessons.review', ['id' => $lesson->id, 'mode' => 'copy_diff']) }}"
         class="gr-mode-card d-block text-decoration-none p-3 rounded-3 h-100 border {{ $requestedMode === 'copy_diff' ? 'gr-mode-active-green' : 'bg-light text-dark' }}">
        <div class="d-flex align-items-center justify-content-between mb-1">
          <span class="fw-bold" style="font-size: 13.5px;">✍️ Chép tài liệu & Đối chiếu</span>
          <span class="badge rounded-pill" style="font-size: 10px; background: #dcfce7; color: #15803d;">Mặc định 1</span>
        </div>
        <div class="small text-muted" style="font-size: 11.5px; line-height: 1.4;">
          Chép lại toàn bộ lý thuyết (có tùy chọn bỏ qua ví dụ) rồi đối chiếu theo từng dòng.
        </div>
      </a>
    </div>

    <div class="col-md-4">
      <a href="{{ route('grammar.lessons.review', ['id' => $lesson->id, 'mode' => 'structured_recall']) }}"
         class="gr-mode-card d-block text-decoration-none p-3 rounded-3 h-100 border {{ $requestedMode === 'structured_recall' ? 'gr-mode-active-blue' : 'bg-light text-dark' }}">
        <div class="d-flex align-items-center justify-content-between mb-1">
          <span class="fw-bold" style="font-size: 13.5px;">📋 Tái hiện theo khung</span>
          <span class="badge rounded-pill" style="font-size: 10px; background: #dbeafe; color: #1d4ed8;">Mặc định 2</span>
        </div>
        <div class="small text-muted" style="font-size: 11.5px; line-height: 1.4;">
          Điền lại Công thức (+/−/?), Cách dùng và Dịch câu ví dụ theo cấu trúc bài học.
        </div>
      </a>
    </div>

    <div class="col-md-4">
      <a href="{{ route('grammar.lessons.review', ['id' => $lesson->id, 'mode' => 'custom']) }}"
         class="gr-mode-card d-block text-decoration-none p-3 rounded-3 h-100 border {{ $requestedMode === 'custom' ? 'gr-mode-active-purple' : 'bg-light text-dark' }}">
        <div class="d-flex align-items-center justify-content-between mb-1">
          <span class="fw-bold" style="font-size: 13.5px;">🛠️ Phương pháp tùy chỉnh</span>
          <span class="badge rounded-pill" style="font-size: 10px; background: #f3e8ff; color: #7c3aed;">{{ $customMethods->count() }} bộ</span>
        </div>
        <div class="small text-muted" style="font-size: 11.5px; line-height: 1.4;">
          Tự thiết kế bộ câu hỏi, chép tự luận, dịch câu hoặc checklist riêng cho bài này.
        </div>
      </a>
    </div>
  </div>
</div>
