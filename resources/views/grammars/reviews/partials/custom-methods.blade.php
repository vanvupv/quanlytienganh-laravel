<!-- Danh sách các phương pháp tùy chỉnh đã xây dựng cho bài học này -->
<div class="card border-0 shadow-sm p-4 mb-4 rounded-4 bg-white">
  <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <div>
      <h5 class="fw-bold text-dark mb-0.5" style="font-size: 16px;">🛠️ Kho phương pháp ôn tập tùy chỉnh của bài này</h5>
      <div class="small text-muted">Mỗi bài học có thể tự thiết kế nhiều bộ ôn tập riêng (ví dụ: Ôn nhanh công thức, Luyện bẫy hay sai, Tự luận đối chiếu...).</div>
    </div>
    <button type="button" class="btn btn-primary btn-sm fw-bold px-3 py-2" id="btnCreateCustomMethodInline" style="border-radius: 9px; background: #7c3aed; border-color: #7c3aed;">
      ➕ Thêm phương pháp mới
    </button>
  </div>

  @if($customMethods->isEmpty())
    <div class="p-4 rounded-3 border text-center" style="background: #faf5ff; border-color: #d8b4fe !important; border-style: dashed !important;">
      <div class="fs-3 mb-2">🧩</div>
      <h6 class="fw-bold text-dark mb-1">Bài học này chưa có phương pháp ôn tập tùy chỉnh nào</h6>
      <p class="small text-muted mb-3">Bạn có thể tự thêm các câu hỏi điền đáp án, chép tự luận đối chiếu, dịch câu hoặc checklist ý chính riêng cho bài <strong>{{ $lesson->title }}</strong>.</p>
      <button type="button" class="btn btn-dark fw-bold px-4 py-2 js-trigger-create-custom" style="border-radius: 10px;">
        ✨ Xây dựng phương pháp đầu tiên
      </button>
    </div>
  @else
    <div class="row g-3">
      @foreach($customMethods as $m)
        @php
          $isActiveM = $activeCustomMethod && $activeCustomMethod->id === $m->id;
          $mItemsCount = is_array($m->items) ? count($m->items) : 0;
        @endphp
        <div class="col-md-6">
          <div class="p-3 rounded-3 border h-100 d-flex flex-column justify-content-between {{ $isActiveM ? 'shadow-sm' : '' }}"
               style="background: {{ $isActiveM ? '#faf5ff' : '#f8fafc' }}; border-color: {{ $isActiveM ? '#7c3aed' : '#e2e8f0' }} !important; border-width: {{ $isActiveM ? '2px' : '1px' }} !important;">
            <div>
              <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                <h6 class="fw-bold text-dark mb-0" style="font-size: 14.5px;">{{ $m->name }}</h6>
                <span class="badge rounded-pill" style="background: #ede9fe; color: #6d28d9; font-size: 11px;">
                  {{ $mItemsCount }} mục · Đạt ≥ {{ $m->passing_score }}%
                </span>
              </div>
              @if($m->description)
                <p class="small text-muted mb-2.5" style="font-size: 12px;">{{ $m->description }}</p>
              @endif
            </div>

            <div class="d-flex align-items-center justify-content-between gap-2 pt-2 border-top mt-2">
              <a href="{{ route('grammar.lessons.review', ['id' => $lesson->id, 'mode' => 'custom', 'method' => $m->id]) }}"
                 class="btn btn-sm {{ $isActiveM ? 'btn-primary' : 'btn-outline-primary' }} fw-bold px-3"
                 style="border-radius: 8px; font-size: 12px; {{ $isActiveM ? 'background:#7c3aed; border-color:#7c3aed;' : '' }}">
                {{ $isActiveM ? '✓ Đang chọn ôn' : '▶️ Vào ôn bộ này' }}
              </a>

              <div class="d-flex gap-1.5">
                <button type="button"
                        class="btn btn-sm btn-outline-secondary fw-semibold js-edit-custom-method"
                        data-method='@json($m)'
                        style="border-radius: 8px; font-size: 12px;">
                  ✏️ Sửa
                </button>
                <form action="{{ route('grammar.lessons.custom-methods.destroy', ['id' => $lesson->id, 'methodId' => $m->id]) }}"
                      method="POST"
                      onsubmit="return confirm('Xóa phương pháp ôn tập này?');"
                      class="d-inline">
                  @csrf
                  @method('DELETE')
                  <button type="submit" class="btn btn-sm btn-outline-danger fw-semibold" style="border-radius: 8px; font-size: 12px;">
                    🗑️
                  </button>
                </form>
              </div>
            </div>
          </div>
        </div>
      @endforeach
    </div>
  @endif
</div>

<!-- Form làm bài của Phương pháp tùy chỉnh đang chọn -->
@if($activeCustomMethod)
  <form action="{{ route('grammar.lessons.submit-review', $lesson->id) }}" method="POST" id="review-submission-form">
    @csrf
    <input type="hidden" name="review_mode" value="custom">
    <input type="hidden" name="custom_method_id" value="{{ $activeCustomMethod->id }}">
    <input type="hidden" name="duration_seconds" id="duration_seconds" value="0">

    <div class="card border-0 shadow-sm p-4 mb-4 rounded-4 bg-white" style="border-left: 4px solid #7c3aed !important;">
      <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 border-bottom pb-3 mb-4">
        <div>
          <h4 class="fw-bold text-dark mb-1" style="font-size: 18px;">🚀 Đang ôn: {{ $activeCustomMethod->name }}</h4>
          @if($activeCustomMethod->description)
            <div class="small text-muted">{{ $activeCustomMethod->description }}</div>
          @endif
        </div>
        <span class="badge px-3 py-2 rounded-pill fw-bold" style="background: #f3e8ff; color: #6d28d9; font-size: 12px;">
          Điểm đạt: ≥ {{ $activeCustomMethod->passing_score }}%
        </span>
      </div>

      @php
        $typeLabels = [
          'short_answer' => ['label' => 'Điền đáp án / Công thức', 'badge' => 'bg-primary-subtle text-primary'],
          'essay' => ['label' => 'Chép / Tự luận & Đối chiếu', 'badge' => 'bg-success-subtle text-success'],
          'translation' => ['label' => 'Dịch Việt → Anh', 'badge' => 'bg-warning-subtle text-warning-emphasis'],
          'checklist' => ['label' => 'Checklist tự xác nhận', 'badge' => 'bg-secondary-subtle text-secondary'],
        ];
      @endphp

      <div class="d-flex flex-column gap-4">
        @foreach(($activeCustomMethod->items ?? []) as $qIdx => $item)
          @php
            $itemId = $item['id'] ?? ('item_' . $qIdx);
            $itemType = $item['type'] ?? 'short_answer';
            $meta = $typeLabels[$itemType] ?? $typeLabels['short_answer'];
          @endphp
          <div class="p-3.5 rounded-3 border" style="background: #f8fafc; border-color: #e2e8f0 !important;">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
              <div class="fw-bold text-dark" style="font-size: 14.5px;">
                <span class="badge bg-dark me-1.5">{{ $qIdx + 1 }}</span>
                {{ $item['prompt'] ?? '' }}
              </div>
              <div class="d-flex align-items-center gap-1.5">
                <span class="badge {{ $meta['badge'] }} border" style="font-size: 11px;">{{ $meta['label'] }}</span>
                <span class="badge bg-white text-muted border" style="font-size: 11px;">{{ $item['weight'] ?? 10 }}đ</span>
              </div>
            </div>

            @if(!empty($item['hint']))
              <div class="mb-2">
                <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none fw-semibold js-toggle-hint" style="font-size: 12px;">
                  💡 Xem gợi ý
                </button>
                <div class="js-hint-text d-none mt-1 p-2 rounded bg-warning-subtle text-dark small" style="font-size: 12.5px;">
                  💡 {{ $item['hint'] }}
                </div>
              </div>
            @endif

            @if($itemType === 'checklist')
              <div class="p-3 bg-white rounded-3 border d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="small text-muted">
                  @if(!empty($item['expected_answer']))
                    <button type="button" class="btn btn-sm btn-outline-secondary py-0.5 px-2 me-2 js-toggle-hint" style="font-size: 11.5px;">👁️ Xem đáp án đối chiếu</button>
                    <div class="js-hint-text d-none mt-2 p-2 bg-light rounded text-dark" style="white-space: pre-wrap;">{{ $item['expected_answer'] }}</div>
                  @else
                    Tự kiểm tra trong đầu xem bạn đã thuộc chắc ý này chưa.
                  @endif
                </div>
                <div class="form-check form-switch mb-0">
                  <input type="hidden" name="custom_answers[{{ $itemId }}]" value="0">
                  <input class="form-check-input" type="checkbox" role="switch" id="chk_{{ $itemId }}" name="custom_answers[{{ $itemId }}]" value="1">
                  <label class="form-check-label fw-bold text-success small" for="chk_{{ $itemId }}">Đã thuộc chắc</label>
                </div>
              </div>
            @elseif($itemType === 'essay')
              <textarea name="custom_answers[{{ $itemId }}]"
                        class="form-control bg-white"
                        rows="4"
                        placeholder="Viết lại kiến thức / câu trả lời của bạn để hệ thống đối chiếu..."
                        style="border-radius: 8px; font-size: 14px;"></textarea>
            @else
              <input type="text"
                     name="custom_answers[{{ $itemId }}]"
                     class="form-control bg-white font-monospace"
                     placeholder="{{ $itemType === 'translation' ? 'Nhập câu dịch Tiếng Anh...' : 'Nhập công thức / đáp án...' }}"
                     style="border-radius: 8px; font-size: 14px;">
            @endif
          </div>
        @endforeach
      </div>
    </div>

    <div class="card border-0 shadow-sm p-4 text-center rounded-4 mb-5" style="background: linear-gradient(135deg, #2e1065, #1e1b4b); color: white;">
      <h5 class="fw-bold mb-2" style="font-size: 16px;">Nộp bài ôn tập tùy chỉnh?</h5>
      <p class="small mb-3" style="color: #c4b5fd;">Hệ thống sẽ chấm điểm tự động theo trọng số bạn đã thiết lập và lưu vào lịch sử ôn tập.</p>
      <div class="d-flex justify-content-center gap-3 flex-wrap">
        <a href="{{ route('grammar.lesson.show', $lesson->id) }}" class="btn btn-outline-light px-4 py-2" style="border-radius: 8px;">Hủy bỏ</a>
        <button type="submit" class="btn btn-success px-5 py-2 fw-bold d-flex align-items-center gap-2 shadow" style="border-radius: 8px; background-color: #10b981; border-color: #10b981;">
          🚀 Nộp Bài & Chấm Điểm
        </button>
      </div>
    </div>
  </form>
@endif
