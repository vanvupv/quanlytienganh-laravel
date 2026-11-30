<div class="modal fade" id="customMethodModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-scrollable">
    <div class="modal-content border-0 shadow-lg" style="border-radius: 18px;">
      <div class="modal-header text-white border-0 py-3 px-4" style="background: linear-gradient(135deg, #6d28d9, #4f46e5); border-top-left-radius: 18px; border-top-right-radius: 18px;">
        <div>
          <h5 class="modal-title fw-bold mb-0" id="customMethodModalTitle">🛠️ Tạo Phương Pháp Ôn Tập Tùy Chỉnh</h5>
          <div class="small text-white-50">Bài học: {{ $lesson->title }}</div>
        </div>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>

      <form id="customMethodForm" method="POST" action="{{ route('grammar.lessons.custom-methods.store', $lesson->id) }}">
        @csrf
        <input type="hidden" name="_method" id="customMethodHttpMethod" value="POST">

        <div class="modal-body p-4" style="background: #f8fafc;">
          <div class="card border-0 shadow-sm p-3.5 mb-4 rounded-3">
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label fw-bold small text-secondary">Tên phương pháp ôn tập <span class="text-danger">*</span></label>
                <input type="text" name="name" id="cm_name" class="form-control" required placeholder="VD: Ôn nhanh công thức & 5 câu bẫy hay sai" style="border-radius: 8px;">
              </div>
              <div class="col-md-3">
                <label class="form-label fw-bold small text-secondary">Điểm đạt (%)</label>
                <input type="number" name="passing_score" id="cm_passing_score" class="form-control" min="10" max="100" value="80" style="border-radius: 8px;">
              </div>
              <div class="col-md-3 d-flex align-items-end">
                <button type="button" class="btn btn-outline-primary w-100 fw-bold" id="btnSeedFromLesson" style="border-radius: 8px; font-size: 12.5px;">
                  ✨ Gợi ý từ nội dung bài
                </button>
              </div>
              <div class="col-12">
                <label class="form-label fw-bold small text-secondary">Mô tả / Ghi chú cách ôn</label>
                <input type="text" name="description" id="cm_description" class="form-control" placeholder="VD: Làm trong 10 phút không mở vở, tập trung các ngoại lệ..." style="border-radius: 8px;">
              </div>
            </div>
          </div>

          <div class="d-flex justify-content-between align-items-center mb-2.5 flex-wrap gap-2">
            <h6 class="fw-bold text-dark mb-0">📋 Danh sách các khối / câu hỏi ôn tập</h6>
            <div class="d-flex flex-wrap gap-1.5">
              <button type="button" class="btn btn-sm btn-outline-primary fw-semibold js-add-item" data-type="short_answer">+ Điền công thức / đáp án</button>
              <button type="button" class="btn btn-sm btn-outline-success fw-semibold js-add-item" data-type="essay">+ Chép tự luận & đối chiếu</button>
              <button type="button" class="btn btn-sm btn-outline-warning fw-semibold js-add-item text-dark" data-type="translation">+ Dịch Việt → Anh</button>
              <button type="button" class="btn btn-sm btn-outline-secondary fw-semibold js-add-item">+ Checklist ý chính</button>
            </div>
          </div>

          <div id="customItemsContainer" class="d-flex flex-column gap-3"></div>
        </div>

        <div class="modal-footer border-0 bg-white px-4 py-3" style="border-bottom-left-radius: 18px; border-bottom-right-radius: 18px;">
          <button type="button" class="btn btn-light border fw-bold px-4" data-bs-dismiss="modal" style="border-radius: 8px;">Hủy</button>
          <button type="submit" class="btn btn-primary fw-bold px-4" style="border-radius: 8px; background: #7c3aed; border-color: #7c3aed;">
            💾 Lưu phương pháp ôn tập
          </button>
        </div>
      </form>
    </div>
  </div>
</div>
