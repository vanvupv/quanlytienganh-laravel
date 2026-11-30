<form action="{{ route('grammar.lessons.submit-review', $lesson->id) }}" method="POST" id="review-submission-form">
  @csrf
  <input type="hidden" name="review_mode" value="copy_diff">
  <input type="hidden" name="duration_seconds" id="duration_seconds" value="0">

  <div class="gr-banner-copy mb-4 d-flex justify-content-between align-items-center flex-wrap gap-3">
    <div class="d-flex align-items-start gap-2.5" style="max-width: 680px;">
      <span class="fs-5">✍️</span>
      <div class="small" style="line-height: 1.5;">
        <strong class="d-block mb-0.5">Phương pháp Chép tài liệu & Đối chiếu:</strong>
        Chép lại toàn bộ kiến thức của bài vào khung ở giữa. Bật <strong>Tài liệu gốc</strong> hoặc <strong>Đối chiếu thử</strong> để tự động chia 2–3 cột song song trên cùng 1 hàng, đối chiếu rõ ràng theo từng dòng.
      </div>
    </div>

    <div class="form-check form-switch bg-white px-3 py-2 rounded-3 border shadow-sm mb-0" style="padding-left: 2.8rem;">
      <input class="form-check-input" type="checkbox" role="switch" id="toggleExcludeExamples" name="exclude_examples" value="1" checked>
      <label class="form-check-label fw-bold text-dark small" for="toggleExcludeExamples">
        Bỏ qua ví dụ <span class="text-muted fw-normal">(chuẩn GĐ 1)</span>
      </label>
    </div>
  </div>

  @forelse($copyDocuments as $docIdx => $doc)
    <div class="card border-0 shadow-sm p-4 mb-4 rounded-4 bg-white copy-doc-card"
         data-doc-id="{{ $doc['id'] }}"
         style="border-left: 4px solid #10b981 !important;">
      <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3 border-bottom pb-2.5">
        <div>
          <h4 class="fw-bold text-dark mb-0.5" style="font-size: 16.5px;">
            📄 Phần {{ $docIdx + 1 }}: {{ $doc['title'] }}
          </h4>
          <div class="small text-muted">
            Mục tiêu: <strong class="text-dark js-target-word-count" data-full="{{ $doc['full_word_count'] }}" data-noex="{{ $doc['no_example_word_count'] }}">{{ $doc['no_example_word_count'] }}</strong> từ
            <span class="mx-1">•</span>
            Đã viết: <strong class="text-primary js-written-word-count">0</strong> từ
          </div>
        </div>

        <div class="d-flex align-items-center gap-2">
          <button type="button" class="btn btn-sm btn-outline-secondary fw-semibold js-toggle-ref" style="border-radius: 8px; font-size: 12px;">
            👁️ Xem tài liệu gốc
          </button>
          <button type="button" class="btn btn-sm btn-outline-success fw-semibold js-preview-diff" style="border-radius: 8px; font-size: 12px;">
            🔍 Đối chiếu thử
          </button>
        </div>
      </div>

      <!-- Smart 1 / 2 / 3-Column Horizontal Workspace -->
      <div class="gr-copy-grid js-copy-grid" data-cols="1">
        <!-- Cột 1: Tài liệu gốc -->
        <div class="js-ref-box d-none gr-pane gr-pane-ref">
          <div class="gr-pane-header">
            <span class="fw-bold text-dark small">📖 Tài liệu gốc</span>
            <span class="badge bg-white text-secondary border js-ref-mode-badge" style="font-size: 10.5px;">Đã lọc bỏ ví dụ</span>
          </div>
          <pre class="gr-pane-body gr-ref-pre js-ref-text-display mb-0"></pre>
          <textarea class="d-none js-ref-full">{{ $doc['full_text'] }}</textarea>
          <textarea class="d-none js-ref-noex">{{ $doc['no_example_text'] }}</textarea>
        </div>

        <!-- Cột 2: Bản chép của bạn -->
        <div class="gr-pane gr-pane-editor">
          <div class="gr-pane-header">
            <span class="fw-bold text-primary small">✍️ Bản chép của bạn</span>
            <span class="badge bg-primary-subtle text-primary" style="font-size: 10.5px;">Tự gõ lại</span>
          </div>
          <textarea name="copy_answers[{{ $doc['id'] }}]"
                    class="form-control border-0 shadow-none js-copy-input gr-pane-body gr-editor-textarea"
                    rows="12"
                    placeholder="Bắt đầu chép lại kiến thức phần này tại đây (công thức, cách dùng, dấu hiệu nhận biết, lưu ý...)"></textarea>
        </div>

        <!-- Cột 3: Đối chiếu trực quan (Line-by-line clean diff) -->
        <div class="js-live-diff-box d-none gr-pane gr-pane-diff">
          <div class="gr-pane-header">
            <span class="fw-bold text-dark small">🔍 Đối chiếu trực quan</span>
            <div class="d-flex align-items-center gap-2">
              <span class="gr-diff-stats small text-muted js-live-diff-stats"></span>
              <span class="gr-score-pill js-live-diff-score">0%</span>
            </div>
          </div>
          <div class="gr-diff-legend">
            <span class="gr-legend-item"><i class="gr-dot gr-dot-match"></i> Đúng</span>
            <span class="gr-legend-item"><i class="gr-dot gr-dot-missing"></i> Còn thiếu</span>
            <span class="gr-legend-item"><i class="gr-dot gr-dot-extra"></i> Dư / sai</span>
          </div>
          <div class="gr-pane-body gr-diff-canvas js-live-diff-output"></div>
        </div>
      </div>
    </div>
  @empty
    <div class="card border-0 shadow-sm p-5 text-center rounded-4 mb-4">
      <p class="text-muted mb-0">Bài học này chưa có nội dung văn bản để chép.</p>
    </div>
  @endforelse

  @if(count($copyDocuments) > 0)
    <div class="card border-0 shadow-sm p-4 text-center rounded-4 mb-5" style="background: linear-gradient(135deg, #1e293b, #0f172a); color: white;">
      <h5 class="fw-bold mb-2" style="font-size: 16px;">Hoàn tất bản chép & Đối chiếu?</h5>
      <p class="small mb-3" style="color: #94a3b8;">Hệ thống sẽ chấm điểm độ khớp từng phần, lưu báo cáo đối chiếu chi tiết và cập nhật tiến độ bài học.</p>
      <div class="d-flex justify-content-center gap-3 flex-wrap">
        <a href="{{ route('grammar.lesson.show', $lesson->id) }}" class="btn btn-outline-light px-4 py-2" style="border-radius: 8px;">Hủy bỏ</a>
        <button type="submit" class="btn btn-success px-5 py-2 fw-bold d-flex align-items-center gap-2 shadow" style="border-radius: 8px; background-color: #10b981; border-color: #10b981;">
          🚀 Nộp Bài & Đối Chiếu Điểm
        </button>
      </div>
    </div>
  @endif
</form>
