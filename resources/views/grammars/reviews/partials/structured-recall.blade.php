<form action="{{ route('grammar.lessons.submit-review', $lesson->id) }}" method="POST" id="review-submission-form">
  @csrf
  <input type="hidden" name="review_mode" value="structured_recall">
  <input type="hidden" name="duration_seconds" id="duration_seconds" value="0">

  <div class="alert alert-warning border-0 shadow-sm p-3 mb-4 rounded-3 d-flex align-items-start gap-2.5" style="background-color: #fffbeb; color: #b45309;">
    <span class="fs-5" style="margin-top: -2px;">💡</span>
    <div class="small">
      <strong class="d-block mb-1">Hướng dẫn làm bài ôn tập tái hiện theo khung:</strong>
      Hệ thống sẽ dựa vào nội dung bài học để xây dựng khung bài ôn. Bạn cần ghi nhớ và điền lại công thức, diễn đạt lại các cách dùng, và dịch chính xác các câu ví dụ từ Tiếng Việt sang Tiếng Anh.
    </div>
  </div>

  @if($isHtmlFormat && isset($sections))
    @php $hasAnyStructured = false; @endphp
    @foreach($sections as $secIndex => $sec)
      @php
        $secId = $sec['id'];
        $parsed = $questionsBySection[$secId] ?? null;
        $hasFormula = $parsed && !empty($parsed['formulas']);
        $hasUsage = $parsed && !empty($parsed['usages']);
        $hasExample = $parsed && !empty($parsed['examples']);
        if ($hasFormula || $hasUsage || $hasExample) $hasAnyStructured = true;
      @endphp

      @if($hasFormula || $hasUsage || $hasExample)
        <div class="card border-0 shadow-sm p-4 mb-4 rounded-4 bg-white" style="border-left: 4px solid #3b82f6 !important;">
          <h3 class="fw-bold text-dark mb-4 border-bottom pb-2" style="font-size: 17px; text-align: left;">
            📚 Phần {{ $secIndex + 1 }}: {{ $sec['title'] }}
          </h3>

          @if($hasFormula)
            <div class="mb-4 p-3 rounded-3" style="background-color: #f8fafc; border: 1px solid #e2e8f0;">
              <h4 class="fw-bold text-primary mb-2" style="font-size: 14px;">🔹 1. Tái Hiện Công Thức (Formula Recall)</h4>
              <div class="row g-3">
                @if(isset($parsed['formulas']['affirmative']) && trim($parsed['formulas']['affirmative']) !== '')
                  <div class="col-12">
                    <label class="form-label fw-bold text-secondary small">Thể khẳng định (+) <span class="text-danger">*</span></label>
                    <input type="text" class="form-control font-monospace border-primary-subtle" name="answers_formula[{{ $secId }}][affirmative]" placeholder="Ví dụ: S + V..." required style="border-radius: 8px;">
                  </div>
                @endif
                @if(isset($parsed['formulas']['negative']) && trim($parsed['formulas']['negative']) !== '')
                  <div class="col-12">
                    <label class="form-label fw-bold text-secondary small">Thể phủ định (-) <span class="text-danger">*</span></label>
                    <input type="text" class="form-control font-monospace border-danger-subtle" name="answers_formula[{{ $secId }}][negative]" placeholder="Ví dụ: S + not..." required style="border-radius: 8px;">
                  </div>
                @endif
                @if(isset($parsed['formulas']['question']) && trim($parsed['formulas']['question']) !== '')
                  <div class="col-12">
                    <label class="form-label fw-bold text-secondary small">Thể nghi vấn (?) <span class="text-danger">*</span></label>
                    <input type="text" class="form-control font-monospace border-success-subtle" name="answers_formula[{{ $secId }}][question]" placeholder="Ví dụ: Auxiliary + S + V...?" required style="border-radius: 8px;">
                  </div>
                @endif
              </div>
            </div>
          @endif

          @if($hasUsage)
            <div class="mb-4 p-3 rounded-3" style="background-color: #f8fafc; border: 1px solid #e2e8f0;">
              <h4 class="fw-bold mb-2" style="font-size: 14px; color: #7c3aed !important;">📘 2. Diễn Đạt Quy Tắc & Cách Dùng (Usage Recall)</h4>
              <div class="d-flex flex-column gap-3">
                @foreach($parsed['usages'] as $i => $u)
                  <div>
                    <label class="form-label fw-semibold text-secondary small">Cách dùng thứ {{ $i + 1 }} <span class="text-danger">*</span></label>
                    <textarea name="answers_usage[{{ $secId }}][]" class="form-control" rows="2" placeholder="Ví dụ: Diễn tả..." required style="border-radius: 8px;"></textarea>
                  </div>
                @endforeach
              </div>
            </div>
          @endif

          @if($hasExample)
            <div class="p-3 rounded-3" style="background-color: #f8fafc; border: 1px solid #e2e8f0;">
              <h4 class="fw-bold text-success mb-2" style="font-size: 14px;">✏️ 3. Thử Thách Dịch Thuật Câu Ví Dụ (Example Translation)</h4>
              <div class="d-flex flex-column gap-3">
                @foreach($parsed['examples'] as $index => $ex)
                  <div class="p-3 bg-white rounded-3 border" style="border-color: #e2e8f0 !important;">
                    <div class="fw-bold text-dark mb-2 small d-flex justify-content-between">
                      <span>Câu số {{ $index + 1 }}</span>
                      <span class="text-muted fw-normal">Ngữ cảnh: {{ $ex['note'] ?? 'Thông thường' }}</span>
                    </div>
                    <input type="text" class="form-control font-monospace border-success-subtle shadow-sm" name="answers_example[{{ $secId }}][]" placeholder="Dịch câu Tiếng Anh tương ứng..." required style="border-radius: 8px; background-color: #fafafa;">
                  </div>
                @endforeach
              </div>
            </div>
          @endif
        </div>
      @endif
    @endforeach

    @if(!$hasAnyStructured)
      <div class="card border-0 shadow-sm p-4 mb-4 text-center rounded-4 bg-white">
        <p class="text-muted mb-2">Bài học này chưa tô màu đánh dấu Công thức / Cách dùng / Ví dụ trong giáo trình.</p>
        <div class="d-flex justify-content-center gap-2 flex-wrap">
          <a href="{{ route('grammar.lessons.review', ['id' => $lesson->id, 'mode' => 'copy_diff']) }}" class="btn btn-success btn-sm fw-bold">✍️ Dùng Chép & Đối chiếu</a>
          <a href="{{ route('grammar.lessons.review', ['id' => $lesson->id, 'mode' => 'custom']) }}" class="btn btn-dark btn-sm fw-bold">🛠️ Tạo phương pháp tùy chỉnh</a>
        </div>
      </div>
    @endif
  @else
    <div class="card border-0 shadow-sm p-4 mb-4 rounded-4 bg-white" style="border-left: 4px solid #3b82f6 !important;">
      <h4 class="fw-bold text-primary mb-3 d-flex align-items-center gap-2" style="font-size: 16px;">
        <span>🔹 1. Tái Hiện Công Thức (Formula Recall)</span>
        <span class="badge bg-primary-subtle text-primary border px-2 py-1 rounded ms-auto" style="font-size: 11px;">Tối đa: 30 điểm</span>
      </h4>
      <div class="row g-3">
        <div class="col-12">
          <label class="form-label fw-bold text-secondary small">Thể khẳng định (+) <span class="text-danger">*</span></label>
          <input type="text" class="form-control font-monospace border-primary-subtle" name="answers_affirmative" required style="border-radius: 8px;">
        </div>
        <div class="col-12">
          <label class="form-label fw-bold text-secondary small">Thể phủ định (-) <span class="text-danger">*</span></label>
          <input type="text" class="form-control font-monospace border-danger-subtle" name="answers_negative" required style="border-radius: 8px;">
        </div>
        <div class="col-12">
          <label class="form-label fw-bold text-secondary small">Thể nghi vấn (?) <span class="text-danger">*</span></label>
          <input type="text" class="form-control font-monospace border-success-subtle" name="answers_question" required style="border-radius: 8px;">
        </div>
      </div>
    </div>

    <div class="card border-0 shadow-sm p-4 mb-4 rounded-4 bg-white" style="border-left: 4px solid #8b5cf6 !important;">
      <h4 class="fw-bold mb-3 d-flex align-items-center gap-2" style="font-size: 16px; color: #7c3aed !important;">
        <span>📘 2. Diễn Đạt Quy Tắc & Cách Dùng (Usage Recall)</span>
        <span class="badge border px-2 py-1 rounded ms-auto" style="font-size: 11px; background-color: #f3e8ff; border-color: #e9d5ff !important; color: #7c3aed !important;">Tối đa: 30 điểm</span>
      </h4>
      <div class="d-flex flex-column gap-3">
        @php $usagesCount = count($content['usage'] ?? [1]); @endphp
        @for($i = 0; $i < $usagesCount; $i++)
          <div>
            <label class="form-label fw-semibold text-secondary small">Cách dùng thứ {{ $i + 1 }} <span class="text-danger">*</span></label>
            <textarea name="answers_usage[]" class="form-control" rows="2" required style="border-radius: 8px;"></textarea>
          </div>
        @endfor
      </div>
    </div>

    <div class="card border-0 shadow-sm p-4 mb-4 rounded-4 bg-white" style="border-left: 4px solid #10b981 !important;">
      <h4 class="fw-bold text-success mb-3 d-flex align-items-center gap-2" style="font-size: 16px;">
        <span>✏️ 3. Thử Thách Dịch Thuật Câu Ví Dụ (Example Translation)</span>
        <span class="badge border px-2 py-1 rounded ms-auto" style="font-size: 11px; background-color: #ecfdf5; border-color: #a7f3d0 !important; color: #047857 !important;">Tối đa: 40 điểm</span>
      </h4>
      <div class="d-flex flex-column gap-3">
        @foreach($examples as $index => $ex)
          <div class="p-3 bg-light rounded-3 border" style="border-color: #e2e8f0 !important;">
            <div class="fw-bold text-dark mb-2 small d-flex justify-content-between">
              <span>Câu số {{ $index + 1 }}</span>
              <span class="text-muted fw-normal">Ngữ cảnh: {{ $ex['note'] ?? 'Thông thường' }}</span>
            </div>
            <input type="text" class="form-control font-monospace border-success-subtle shadow-sm" name="answers_example[]" required style="border-radius: 8px; background-color: #fafafa;">
          </div>
        @endforeach
      </div>
    </div>
  @endif

  <div class="card border-0 shadow-sm p-4 text-center rounded-4 mb-5" style="background: linear-gradient(135deg, #1e293b, #0f172a); color: white;">
    <h5 class="fw-bold mb-2" style="font-size: 16px;">Sẵn sàng hoàn thành bài ôn tập?</h5>
    <p class="small mb-3" style="color: #94a3b8;">Hãy kiểm tra kỹ các câu trả lời trước khi nộp. Hệ thống sẽ so sánh tự động ngay lập tức.</p>
    <div class="d-flex justify-content-center gap-3 flex-wrap">
      <a href="{{ route('grammar.lesson.show', $lesson->id) }}" class="btn btn-outline-light px-4 py-2" style="border-radius: 8px;">Hủy bỏ</a>
      <button type="submit" class="btn btn-success px-5 py-2 fw-bold d-flex align-items-center gap-2 shadow" style="border-radius: 8px; background-color: #10b981; border-color: #10b981;">
        🚀 Nộp Bài & Chấm Điểm
      </button>
    </div>
  </div>
</form>
