@php
  $qType = $q->question_type ?: 'fill_blank';
  $meta = $questionTypes[$qType] ?? ['label' => $qType, 'icon' => 'bi-question-circle'];
@endphp

<div class="question-card card border-0 shadow-sm mb-3 text-start" id="question-{{ $q->id }}" data-qid="{{ $q->id }}" data-index="{{ $q->display_index }}">
  <div class="card-body p-4">
    {{-- Question Header --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
      <div class="d-flex flex-wrap align-items-center gap-2">
        <span class="badge bg-primary fs-6 px-3 py-2">Câu {{ $q->display_index }}</span>
        <span class="badge bg-light text-dark border">
          <i class="bi {{ $meta['icon'] }} text-primary me-1"></i>{{ $meta['label'] }}
        </span>
        @if($q->category)
          <span class="badge" style="background-color: {{ $q->category->color }};">{{ $q->category->name }}</span>
        @elseif($q->skill)
          <span class="badge bg-secondary bg-opacity-10 text-secondary">{{ $q->skill }}</span>
        @endif
      </div>
      <div class="d-flex align-items-center gap-2">
        <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25">
          {{ $q->point }} điểm
        </span>
        <button type="button" class="btn btn-sm btn-outline-warning flag-btn" data-qid="{{ $q->id }}" title="Đánh dấu xem lại" style="background:#fff;color:#d97706;border:1px solid #f59e0b;">
          <i class="bi bi-flag me-1"></i>Đánh dấu
        </button>
      </div>
    </div>

    {{-- Question Prompt --}}
    <div class="fs-6 fw-semibold text-dark mb-3 lh-base">
      {!! nl2br(e($q->question)) !!}
    </div>

    {{-- Question Input by Type --}}
    @if($qType === 'single_choice' || ($qType === 'reading_group' && is_array($q->options) && !empty($q->options)))
      <div class="d-flex flex-column gap-2">
        @foreach($q->options ?? [] as $opt)
          @php $optKey = $opt['key'] ?? ''; $optText = $opt['text'] ?? ''; @endphp
          <label class="option-tile d-flex align-items-center gap-3 p-3 rounded border" style="cursor:pointer;">
            <input type="radio"
                   class="form-check-input mt-0 answer-input"
                   name="answers[{{ $q->id }}]"
                   value="{{ $optKey }}"
                   data-qid="{{ $q->id }}">
            <span class="badge bg-light text-dark border fw-bold">{{ $optKey }}</span>
            <span class="flex-fill">{{ $optText }}</span>
          </label>
        @endforeach
      </div>

    @elseif($qType === 'multiple_choice')
      <div class="small text-muted mb-2"><i class="bi bi-info-circle me-1"></i>Có thể chọn nhiều đáp án đúng.</div>
      <div class="d-flex flex-column gap-2">
        @foreach($q->options ?? [] as $opt)
          @php $optKey = $opt['key'] ?? ''; $optText = $opt['text'] ?? ''; @endphp
          <label class="option-tile d-flex align-items-center gap-3 p-3 rounded border" style="cursor:pointer;">
            <input type="checkbox"
                   class="form-check-input mt-0 answer-input"
                   name="answers[{{ $q->id }}][]"
                   value="{{ $optKey }}"
                   data-qid="{{ $q->id }}">
            <span class="badge bg-light text-dark border fw-bold">{{ $optKey }}</span>
            <span class="flex-fill">{{ $optText }}</span>
          </label>
        @endforeach
      </div>

    @elseif($qType === 'true_false')
      @php $tfOpts = is_array($q->options) && !empty($q->options) ? $q->options : ['True', 'False']; @endphp
      <div class="d-flex flex-wrap gap-2">
        @foreach($tfOpts as $tfOpt)
          <label class="option-tile tf-tile d-flex align-items-center gap-2 px-4 py-3 rounded border fw-semibold" style="cursor:pointer;">
            <input type="radio"
                   class="form-check-input mt-0 answer-input"
                   name="answers[{{ $q->id }}]"
                   value="{{ $tfOpt }}"
                   data-qid="{{ $q->id }}">
            <span>{{ $tfOpt }}</span>
          </label>
        @endforeach
      </div>

    @elseif($qType === 'matching')
      @php
        $leftItems = $q->options['left'] ?? [];
        $rightItems = $q->options['right'] ?? [];
      @endphp
      <div class="row g-3">
        <div class="col-md-7">
          <div class="small fw-semibold text-muted mb-2">Chọn đáp án cột phải tương ứng cho từng mục:</div>
          @foreach($leftItems as $lItem)
            <div class="d-flex align-items-center gap-2 mb-2 p-2 rounded bg-light border">
              <span class="badge bg-primary">{{ $lItem['key'] }}</span>
              <span class="flex-fill fw-medium">{{ $lItem['text'] }}</span>
              <select name="answers[{{ $q->id }}][{{ $lItem['key'] }}]"
                      class="form-select form-select-sm w-auto answer-input matching-select"
                      data-qid="{{ $q->id }}">
                <option value="">-- Chọn --</option>
                @foreach($rightItems as $rItem)
                  <option value="{{ $rItem['key'] }}">{{ $rItem['key'] }} — {{ \Illuminate\Support\Str::limit($rItem['text'], 35) }}</option>
                @endforeach
              </select>
            </div>
          @endforeach
        </div>
        <div class="col-md-5">
          <div class="p-3 rounded bg-light border h-100">
            <div class="small fw-bold text-primary mb-2">Danh sách cột phải:</div>
            @foreach($rightItems as $rItem)
              <div class="small mb-1 matching-right-item" data-matching-right-key="{{ $rItem['key'] }}">
                <strong>{{ $rItem['key'] }}.</strong> {{ $rItem['text'] }}
              </div>
            @endforeach
          </div>
        </div>
      </div>

    @elseif($qType === 'essay')
      <div>
        <textarea name="answers[{{ $q->id }}]"
                  rows="5"
                  class="form-control answer-input essay-textarea"
                  data-qid="{{ $q->id }}"
                  placeholder="Nhập câu trả lời tự luận của bạn..."></textarea>
        <div class="d-flex justify-content-between small text-muted mt-1">
          <span>Câu tự luận sẽ cho phép bạn đối chiếu đáp án gợi ý và tự chấm điểm sau khi nộp bài.</span>
          <span class="word-counter" data-for="{{ $q->id }}">0 từ</span>
        </div>
      </div>

    @else
      {{-- fill_blank or reading_group without options --}}
      <div>
        <input type="text"
               name="answers[{{ $q->id }}]"
               class="form-control form-control-lg answer-input"
               data-qid="{{ $q->id }}"
               placeholder="Nhập đáp án điền vào chỗ trống...">
      </div>
    @endif

    {{-- Quick Navigation Footer (Câu trước / Câu tiếp theo) --}}
    <div class="question-nav-bar d-flex flex-wrap justify-content-between align-items-center gap-2 mt-4 pt-3 border-top">
      <div class="d-flex align-items-center gap-2">
        @if($q->display_index > 1)
          <button type="button" class="btn btn-sm btn-outline-secondary prev-question-btn" data-qid="{{ $q->id }}">
            <i class="bi bi-arrow-up me-1"></i>Câu trước
          </button>
        @endif

        @if($q->display_index < $questions->count())
          <button type="button" class="btn btn-sm btn-outline-primary next-question-btn fw-semibold" data-qid="{{ $q->id }}">
            Câu tiếp theo <i class="bi bi-arrow-down ms-1"></i>
          </button>
        @else
          <button type="button" class="btn btn-sm btn-outline-success next-question-btn fw-semibold" data-qid="{{ $q->id }}" data-last="1">
            Tới nút Nộp bài <i class="bi bi-check2-circle ms-1"></i>
          </button>
        @endif
      </div>

      <span class="small text-muted answer-status-hint" data-hint-for="{{ $q->id }}">Chưa trả lời</span>
    </div>
  </div>
</div>
