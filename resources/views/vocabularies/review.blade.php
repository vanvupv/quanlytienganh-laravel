@extends('vocabularies.vocabulary')

@section('title', 'Ôn Tập Từ Vựng')

@section('content_voca')
@php
    $savedAudios = $word->audios ?? collect();
    $propsWithExamples = $word->properties->filter(fn ($p) => !empty($p->example_sentence) && !empty($p->example_translation));
    $primaryProp = $primaryProperty ?? ($word->properties->firstWhere('is_primary', true) ?? $word->properties->first());
    $flashcardItems = $word->properties->map(function ($p) use ($word) {
        return [
            'id' => $p->id,
            'pos' => $p->part_of_speech,
            'stage' => $p->stage ? $p->stage->name : 'Giai đoạn 1',
            'word' => $word->word,
            'phonetic' => trim(($word->uk_phonetic ? 'UK: ' . $word->uk_phonetic : '') . ($word->us_phonetic ? ' · US: ' . $word->us_phonetic : '')),
            'meaning' => $p->meaning,
            'example' => $p->example_sentence ?? '',
            'translation' => $p->example_translation ?? '',
        ];
    })->values()->all();
@endphp

<style>
    .review-mode-card {
        border: 1.5px solid #e2e8f0;
        border-radius: 14px;
        background: #ffffff;
        padding: 14px;
        cursor: pointer;
        transition: all 0.18s ease;
        text-align: left;
        height: 100%;
    }
    .review-mode-card:hover {
        border-color: #93c5fd;
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(37, 99, 235, 0.08);
    }
    .review-mode-card.is-active {
        border-color: #2563eb;
        background: #eff6ff;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
    }
    .modular-part-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 7px 12px;
        border-radius: 10px;
        border: 1.5px solid #cbd5e1;
        background: #ffffff;
        font-size: 13px;
        font-weight: 600;
        color: #334155;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .modular-part-pill.is-checked {
        border-color: #2563eb;
        background: #eff6ff;
        color: #1d4ed8;
    }
    .flashcard-stage-box {
        min-height: 230px;
        border-radius: 16px;
        border: 2px solid #bfdbfe;
        background: linear-gradient(180deg, #ffffff 0%, #f8fbff 100%);
        cursor: pointer;
        transition: all 0.2s ease;
    }
    .flashcard-stage-box:hover {
        border-color: #2563eb;
        box-shadow: 0 6px 18px rgba(37, 99, 235, 0.1);
    }
    .review-ref-prose img,
    .review-ref-prose video {
        max-width: 100%;
        max-height: 240px;
        border-radius: 8px;
    }
</style>

<div class="p-0" style="font-family: 'Outfit', 'Inter', sans-serif;">
    <form action="{{ route('vocabulary.submit-review', $word->id) }}" method="POST" id="vocabQuizForm">
        @csrf
        <input type="hidden" name="duration_seconds" id="duration_seconds" value="0">
        <input type="hidden" name="review_mode" id="reviewModeInput" value="modular">
        <input type="hidden" name="blank_sheet_coverage" id="blankSheetCoverageInput" value="0">
        <input type="hidden" name="blank_sheet_matched" id="blankSheetMatchedInput" value="[]">
        <input type="hidden" name="blank_sheet_missed" id="blankSheetMissedInput" value="[]">
        <input type="hidden" name="flashcard_results" id="flashcardResultsInput" value="[]">

        <div class="row justify-content-center">
            <div class="col-12 col-xl-10">

                <!-- Header Banner + Live Stopwatch -->
                <div class="card border-0 shadow-sm p-4 mb-4" style="border-radius: 16px; background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 100%); color: white;">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                        <div style="text-align: left;">
                            <div class="d-flex align-items-center gap-2 mb-2 flex-wrap">
                                <a href="{{ route('vocabulary.show', $word->id) }}"
                                   class="btn btn-sm fw-semibold"
                                   style="border-radius: 8px; font-size: 12px; background: rgba(255,255,255,0.16) !important; color: #ffffff !important; border: 1px solid rgba(255,255,255,0.3) !important;">
                                    ← Quay lại Chi tiết từ
                                </a>
                                <span class="badge rounded-pill" style="background: rgba(16,185,129,0.9); color: #ffffff; font-size: 11px; padding: 5px 10px;">
                                    Active Recall · 4 Cấp độ ôn tập
                                </span>
                            </div>
                            <h2 class="fw-bold m-0 text-white" style="font-size: 24px; color: #ffffff !important;">
                                📝 Quy Trình Ôn Tập Từ Vựng
                            </h2>
                            <p class="small mb-0 mt-1" style="color: rgba(255,255,255,0.85);">
                                Từ gốc đang được ẩn để đảm bảo bạn gợi nhớ chủ động (Active Recall). Chọn cấp độ ôn phù hợp bên dưới.
                            </p>
                        </div>
                        <div class="text-center px-4 py-2 rounded-3" style="background: rgba(255,255,255,0.14); border: 1px solid rgba(255,255,255,0.28);">
                            <div class="small fw-semibold text-uppercase" style="font-size: 10px; letter-spacing: 0.6px; color: rgba(255,255,255,0.85);">Thời gian ôn</div>
                            <div class="fw-bold font-monospace text-warning" id="stopwatchDisplay" style="font-size: 26px; line-height: 1.1;">00:00</div>
                        </div>
                    </div>
                </div>

                <!-- 4-Level Review Mode Selector -->
                <div class="row g-3 mb-4">
                    <div class="col-6 col-lg-3">
                        <div class="review-mode-card is-active" data-mode="modular" role="button">
                            <div class="d-flex align-items-center justify-content-between mb-1">
                                <span class="badge rounded-pill" style="background: #dbeafe; color: #1d4ed8; font-size: 10px;">Cấp 1 · Cơ bản</span>
                                <span style="font-size: 18px;">🎯</span>
                            </div>
                            <div class="fw-bold text-dark" style="font-size: 14px;">Ôn theo từng phần</div>
                            <small class="text-muted d-block mt-1" style="font-size: 11.5px; line-height: 1.35;">
                                Tự chọn phần cần ôn: Từ + Nghĩa, Ví dụ, hoặc Nghe đa giọng.
                            </small>
                        </div>
                    </div>

                    <div class="col-6 col-lg-3">
                        <div class="review-mode-card" data-mode="outline_form" role="button">
                            <div class="d-flex align-items-center justify-content-between mb-1">
                                <span class="badge rounded-pill" style="background: #fef3c7; color: #b45309; font-size: 10px;">Cấp 2 · Trung bình</span>
                                <span style="font-size: 18px;">📋</span>
                            </div>
                            <div class="fw-bold text-dark" style="font-size: 14px;">Mục lục &amp; Form mẫu</div>
                            <small class="text-muted d-block mt-1" style="font-size: 11.5px; line-height: 1.35;">
                                Có sẵn khung mục lục chuẩn để bạn tự điền đầy đủ từng mục.
                            </small>
                        </div>
                    </div>

                    <div class="col-6 col-lg-3">
                        <div class="review-mode-card" data-mode="blank_sheet" role="button">
                            <div class="d-flex align-items-center justify-content-between mb-1">
                                <span class="badge rounded-pill" style="background: #fee2e2; color: #b91c1c; font-size: 10px;">Cấp 3 · Cao cấp nhất</span>
                                <span style="font-size: 18px;">🏆</span>
                            </div>
                            <div class="fw-bold text-dark" style="font-size: 14px;">Chép toàn bộ &amp; Đối chiếu</div>
                            <small class="text-muted d-block mt-1" style="font-size: 11.5px; line-height: 1.35;">
                                Tự chép nguyên bài học từ trí nhớ rồi so sánh 2 cột với tài liệu gốc.
                            </small>
                        </div>
                    </div>

                    <div class="col-6 col-lg-3">
                        <div class="review-mode-card" data-mode="flashcard" role="button">
                            <div class="d-flex align-items-center justify-content-between mb-1">
                                <span class="badge rounded-pill" style="background: #dcfce7; color: #166534; font-size: 10px;">Bổ sung · 30 giây</span>
                                <span style="font-size: 18px;">🃏</span>
                            </div>
                            <div class="fw-bold text-dark" style="font-size: 14px;">Flashcard lật nhanh</div>
                            <small class="text-muted d-block mt-1" style="font-size: 11.5px; line-height: 1.35;">
                                Lật thẻ kiểm tra nhanh từng nét nghĩa và tự đánh giá mức độ nhớ.
                            </small>
                        </div>
                    </div>
                </div>

                <!-- ========================================================= -->
                <!-- MODE 1 (MODULAR) & MODE 2 (OUTLINE FORM) SHARED CONTAINER -->
                <!-- ========================================================= -->
                <div id="modeStructuredContainer">
                    <!-- Thanh chọn phần ôn (chỉ hiện ở Cấp 1: Ôn từng phần) -->
                    <div id="modularPartsSelectorBar" class="card border-0 shadow-sm p-3 mb-4" style="border-radius: 14px; background: #ffffff; border: 1px solid #e2e8f0 !important;">
                        <div class="fw-bold text-dark small mb-2">🎯 Chọn các phần bạn muốn ôn tập trong lượt này:</div>
                        <div class="d-flex flex-wrap gap-2">
                            <label class="modular-part-pill is-checked mb-0">
                                <input type="checkbox" name="parts[]" value="spelling" class="form-check-input mt-0 modular-part-cb" checked>
                                <span>✍️ Chính tả từ vựng</span>
                            </label>
                            <label class="modular-part-pill is-checked mb-0">
                                <input type="checkbox" name="parts[]" value="meanings" class="form-check-input mt-0 modular-part-cb" checked>
                                <span>📖 Nghĩa của từ</span>
                            </label>
                            @if($propsWithExamples->isNotEmpty())
                                <label class="modular-part-pill mb-0">
                                    <input type="checkbox" name="parts[]" value="examples" class="form-check-input mt-0 modular-part-cb">
                                    <span>🌍 Ví dụ ngữ cảnh</span>
                                </label>
                            @endif
                            <label class="modular-part-pill mb-0">
                                <input type="checkbox" name="parts[]" value="listening" class="form-check-input mt-0 modular-part-cb">
                                <span>🎧 Nghe đa giọng (Ẩn chữ)</span>
                            </label>
                        </div>
                    </div>

                    <!-- Mục lục cố định (chỉ hiện ở Cấp 2: Mục lục & Form mẫu) -->
                    <div id="outlineTocCard" class="card border-0 shadow-sm p-3 mb-4 d-none" style="border-radius: 14px; background: #fffbeb; border: 1px solid #fde68a !important;">
                        <div class="fw-bold small mb-2" style="color: #92400e;">📋 MỤC LỤC BÀI HỌC CẦN TÁI HIỆN (Điền đầy đủ theo khung mẫu bên dưới):</div>
                        <div class="d-flex flex-wrap gap-2 small">
                            <a href="#blockSpelling" class="badge rounded-pill text-decoration-none px-3 py-2" style="background: #ffffff; color: #1e293b; border: 1px solid #fcd34d;">1. Từ gốc &amp; Phiên âm</a>
                            <a href="#blockMeanings" class="badge rounded-pill text-decoration-none px-3 py-2" style="background: #ffffff; color: #1e293b; border: 1px solid #fcd34d;">2. Các loại từ &amp; {{ $word->properties->count() }} nét nghĩa</a>
                            @if($propsWithExamples->isNotEmpty())
                                <a href="#blockExamples" class="badge rounded-pill text-decoration-none px-3 py-2" style="background: #ffffff; color: #1e293b; border: 1px solid #fcd34d;">3. {{ $propsWithExamples->count() }} câu ví dụ ngữ cảnh</a>
                            @endif
                            <a href="#blockOutlineExtra" class="badge rounded-pill text-decoration-none px-3 py-2" style="background: #ffffff; color: #1e293b; border: 1px solid #fcd34d;">4. Collocations &amp; Ghi chú mở rộng</a>
                        </div>
                    </div>

                    <!-- BLOCK A: Spelling Recall -->
                    <div id="blockSpelling" class="card border-0 shadow-sm p-4 mb-4" style="border-radius: 16px; background: white; text-align: left; border: 1px solid #e2e8f0 !important;">
                        <h5 class="fw-bold text-dark mb-3 d-flex align-items-center gap-2 border-bottom pb-2" style="font-size: 16px;">
                            ✍️ PHẦN 1: Tái Hiện Chính Tả Từ Vựng
                        </h5>
                        <div class="bg-light p-3 rounded-3 mb-3 d-flex align-items-center justify-content-between flex-wrap gap-2" style="border: 1px solid #e2e8f0;">
                            <div>
                                <div class="small text-muted fw-semibold">Nghĩa chính gợi ý:</div>
                                <div class="fw-bold text-primary" style="font-size: 18px;">
                                    {{ $primaryProp ? $primaryProp->meaning : 'Ý nghĩa nền tảng' }}
                                </div>
                            </div>
                            <div class="text-end">
                                @if($word->uk_phonetic)
                                    <span class="badge bg-secondary font-monospace px-2 py-1" style="font-size: 11.5px;">UK: {{ $word->uk_phonetic }}</span>
                                @endif
                                @if($word->us_phonetic)
                                    <span class="badge bg-secondary font-monospace px-2 py-1 ms-1" style="font-size: 11.5px;">US: {{ $word->us_phonetic }}</span>
                                @endif
                            </div>
                        </div>
                        <label class="form-label fw-bold text-secondary mb-1" style="font-size: 13px;">Gõ lại từ Tiếng Anh chính xác:</label>
                        <input type="text" name="spelling" id="spellingInput" class="form-control form-control-lg text-primary font-monospace fw-bold"
                               placeholder="Nhập từ Tiếng Anh..." autocomplete="off" style="border-radius: 10px; border: 2px solid #cbd5e1;">
                    </div>

                    <!-- BLOCK B: Meanings by Stage & POS -->
                    <div id="blockMeanings" class="card border-0 shadow-sm p-4 mb-4" style="border-radius: 16px; background: white; text-align: left; border: 1px solid #e2e8f0 !important;">
                        <h5 class="fw-bold text-dark mb-3 d-flex align-items-center gap-2 border-bottom pb-2" style="font-size: 16px;">
                            📖 PHẦN 2: Các Loại Từ &amp; Nghĩa Của Từ ({{ $word->properties->count() }} nét nghĩa)
                        </h5>
                        <div class="d-flex flex-column gap-3">
                            @foreach($word->properties as $prop)
                                <div class="p-3 rounded-3" style="background-color: #f8fafc; border: 1px solid #e2e8f0;">
                                    <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-1">
                                        <span class="badge bg-primary px-2 py-1" style="font-size: 10.5px;">
                                            {{ $prop->stage ? ($prop->stage->name . ' (' . $prop->stage->description . ')') : 'Giai đoạn 1' }}
                                        </span>
                                        <span class="badge bg-info text-dark font-monospace" style="font-size: 10.5px;">
                                            Loại từ: {{ $prop->part_of_speech }}
                                        </span>
                                    </div>
                                    <input type="text" name="meanings[{{ $prop->id }}]" class="form-control meaning-input"
                                           placeholder="Điền nghĩa tương ứng bạn nhớ..." autocomplete="off" style="border-radius: 8px;">
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <!-- BLOCK C: Contextual Examples -->
                    @if($propsWithExamples->isNotEmpty())
                        <div id="blockExamples" class="card border-0 shadow-sm p-4 mb-4 d-none" style="border-radius: 16px; background: white; text-align: left; border: 1px solid #e2e8f0 !important;">
                            <h5 class="fw-bold text-dark mb-3 d-flex align-items-center gap-2 border-bottom pb-2" style="font-size: 16px;">
                                🌍 PHẦN 3: Dịch Câu Ví Dụ Ngữ Cảnh
                            </h5>
                            <div class="d-flex flex-column gap-3">
                                @foreach($propsWithExamples as $prop)
                                    <div class="p-3 rounded-3" style="background-color: #fcf8f2; border: 1px solid #f5e6d3;">
                                        <div class="small text-muted fw-semibold mb-1">({{ $prop->part_of_speech }} · {{ $prop->stage->name ?? '' }}) Câu gợi ý Tiếng Việt:</div>
                                        <div class="fw-bold text-dark mb-2" style="font-size: 15px;">👉 "{{ $prop->example_translation }}"</div>
                                        <input type="text" name="examples[{{ $prop->id }}]" class="form-control font-monospace example-input"
                                               placeholder="Viết câu dịch Tiếng Anh hoàn chỉnh..." autocomplete="off" style="border-radius: 8px;">
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <!-- BLOCK D: Multi-Accent Listening Dictation (Bonus Idea 1) -->
                    <div id="blockListening" class="card border-0 shadow-sm p-4 mb-4 d-none" style="border-radius: 16px; background: white; text-align: left; border: 1px solid #e2e8f0 !important;">
                        <h5 class="fw-bold text-dark mb-2 d-flex align-items-center gap-2 border-bottom pb-2" style="font-size: 16px;">
                            🎧 PHẦN NGHE ĐA GIỌNG (Luyện phản xạ nghe thực tế)
                        </h5>
                        <p class="text-muted small mb-3">
                            Bấm nghe bản âm thanh (lấy từ Kho âm thanh đa giọng của từ này) ở chế độ ẩn chữ, sau đó gõ lại chính xác từ bạn nghe được:
                        </p>
                        <input type="hidden" name="listening_audio_label" id="listeningAudioLabelInput" value="{{ $savedAudios->first()?->label ?? 'Phát âm chuẩn' }}">
                        <div class="p-3 rounded-3 mb-3 d-flex align-items-center justify-content-between flex-wrap gap-2" style="background: #eff6ff; border: 1px solid #bfdbfe;">
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <button type="button" id="reviewPlayRandomAudioBtn" class="btn btn-primary fw-semibold px-4" style="border-radius: 10px;">
                                    🔊 Phát âm thanh
                                </button>
                                @if($savedAudios->count() > 1)
                                    <button type="button" id="reviewSwitchAccentBtn" class="btn btn-sm fw-semibold px-3" style="border-radius: 8px; background: #ffffff !important; color: #1d4ed8 !important; border: 1px solid #93c5fd !important;">
                                        🔀 Đổi giọng khác
                                    </button>
                                @endif
                            </div>
                            <span id="reviewActiveAccentBadge" class="badge rounded-pill" style="background: #ffffff; color: #1e293b; border: 1px solid #cbd5e1; font-size: 11.5px; padding: 6px 10px;">
                                🎙️ {{ $savedAudios->first()?->label ?? 'Giọng chuẩn (Web Speech / Dictionary)' }}
                            </span>
                        </div>
                        <input type="text" name="listening_answer" id="listeningAnswerInput" class="form-control form-control-lg font-monospace fw-bold text-primary"
                               placeholder="Gõ từ bạn vừa nghe được..." autocomplete="off" style="border-radius: 10px;">
                    </div>

                    <!-- BLOCK E: Extra Collocations / Notes (Outline Form Mode only) -->
                    <div id="blockOutlineExtra" class="card border-0 shadow-sm p-4 mb-4 d-none" style="border-radius: 16px; background: white; text-align: left; border: 1px solid #e2e8f0 !important;">
                        <h5 class="fw-bold text-dark mb-2 border-bottom pb-2" style="font-size: 16px;">
                            📝 PHẦN 4: Collocations &amp; Ghi Chú Mở Rộng (Tùy chọn)
                        </h5>
                        <p class="text-muted small mb-2">Ghi lại các cụm từ đi kèm (collocations), sắc thái nghĩa hoặc ghi chú bạn nhớ theo mục lục bài học:</p>
                        <textarea name="outline_extra_notes" rows="3" class="form-control" placeholder="VD: book a flight, fully booked, by the book..." style="border-radius: 10px;"></textarea>
                    </div>

                    <div class="d-flex justify-content-end">
                        <button type="submit" class="btn btn-primary px-5 py-2 fw-bold shadow-sm" style="border-radius: 10px; font-size: 15px;">
                            🚀 Nộp bài &amp; Xem kết quả
                        </button>
                    </div>
                </div>

                <!-- ========================================================= -->
                <!-- MODE 3 (HIGHEST): BLANK SHEET RECALL & SIDE-BY-SIDE DIFF  -->
                <!-- ========================================================= -->
                <div id="modeBlankSheetContainer" class="d-none">
                    <div class="card border-0 shadow-sm p-4 mb-4" style="border-radius: 16px; background: white; border: 1px solid #e2e8f0 !important;">
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3 pb-2 border-bottom">
                            <div>
                                <h5 class="fw-bold text-dark mb-0" style="font-size: 17px;">🏆 CẤP CAO NHẤT: Chép Lại Toàn Bộ Nội Dung Bài Học</h5>
                                <small class="text-muted">Tài liệu gốc đang được ẩn. Hãy tự chép lại tất cả những gì bạn nhớ (nghĩa, từ loại, ví dụ, collocations, ghi chú...)</small>
                            </div>
                            <span class="badge rounded-pill" style="background: #fee2e2; color: #b91c1c; font-size: 11px; padding: 5px 10px;">Blank-Sheet Recall</span>
                        </div>

                        <textarea name="blank_sheet_text"
                                  id="blankSheetTextarea"
                                  rows="9"
                                  class="form-control mb-3"
                                  placeholder="Tự viết lại toàn bộ nội dung bài học của từ này tại đây...&#10;- Từ vựng & phiên âm&#10;- Các loại từ & ý nghĩa&#10;- Ví dụ ngữ cảnh&#10;- Collocations & ghi chú mở rộng..."
                                  style="border-radius: 12px; font-size: 14.5px; line-height: 1.65; border-color: #cbd5e1;"></textarea>

                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <span class="small text-muted" id="blankSheetCharCount">0 ký tự</span>
                            <button type="button" id="compareBlankSheetBtn" class="btn btn-primary fw-bold px-4" style="border-radius: 10px;">
                                🔍 Đối chiếu với tài liệu hiện có
                            </button>
                        </div>
                    </div>

                    <!-- Side-by-Side Comparison Result -->
                    <div id="blankSheetCompareSection" class="d-none">
                        <div class="card border-0 shadow-sm p-4 mb-4" style="border-radius: 16px; background: #f8fafc; border: 1px solid #bfdbfe !important;">
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3 pb-2 border-bottom">
                                <h5 class="fw-bold text-dark mb-0" style="font-size: 16.5px;">⚖️ Đối Chiếu 2 Cột: Bài Bạn Chép vs Tài Liệu Hiện Có</h5>
                                <span id="blankSheetCoverageBadge" class="badge rounded-pill fs-6 px-3 py-2" style="background: #2563eb; color: #ffffff;">
                                    Độ khớp từ khóa: 0%
                                </span>
                            </div>

                            <!-- Keyword Coverage Chips -->
                            <div class="mb-3 p-3 rounded-3 bg-white border">
                                <div class="small fw-bold text-secondary mb-2">📌 Phân tích ý chính &amp; từ khóa quan trọng:</div>
                                <div id="blankSheetKeywordChips" class="d-flex flex-wrap gap-1"></div>
                            </div>

                            <!-- 2-Column Side by Side -->
                            <div class="row g-3 mb-3">
                                <div class="col-12 col-lg-6">
                                    <div class="p-3 rounded-3 bg-white border h-100">
                                        <div class="fw-bold text-primary small mb-2 pb-1 border-bottom">✍️ BÀI BẠN TỰ CHÉP LẠI</div>
                                        <div id="blankSheetStudentPreview" class="small text-dark" style="white-space: pre-wrap; line-height: 1.65;"></div>
                                    </div>
                                </div>
                                <div class="col-12 col-lg-6">
                                    <div class="p-3 rounded-3 bg-white border h-100">
                                        <div class="fw-bold text-success small mb-2 pb-1 border-bottom">📖 TÀI LIỆU BÀI HỌC HIỆN CÓ</div>
                                        <div class="small review-ref-prose" style="max-height: 360px; overflow-y: auto; line-height: 1.6;">
                                            {!! $activeLessonContent !!}
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Self-assessment score adjustment + Save -->
                            <div class="p-3 rounded-3 bg-white border d-flex justify-content-between align-items-center flex-wrap gap-3">
                                <div class="d-flex align-items-center gap-3 flex-wrap">
                                    <label for="blankSheetSelfScoreInput" class="fw-bold text-dark small mb-0">
                                        Điểm đánh giá phiên ôn (0–100đ):
                                    </label>
                                    <input type="number" name="blank_sheet_score" id="blankSheetSelfScoreInput" min="0" max="100" value="80"
                                           class="form-control form-control-sm fw-bold text-center text-primary" style="width: 90px; border-radius: 8px; font-size: 15px;">
                                    <small class="text-muted">(Gợi ý tự động theo độ phủ từ khóa, bạn có thể tự chỉnh)</small>
                                </div>
                                <button type="submit" class="btn btn-success fw-bold px-4" style="border-radius: 10px; background: #10b981 !important; border-color: #10b981 !important; color: #ffffff !important;">
                                    💾 Lưu kết quả đối chiếu
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ========================================================= -->
                <!-- MODE 4 (BONUS): QUICK FLASHCARD FLIP REVIEW               -->
                <!-- ========================================================= -->
                <div id="modeFlashcardContainer" class="d-none">
                    <div class="card border-0 shadow-sm p-4 mb-4" style="border-radius: 16px; background: white; border: 1px solid #e2e8f0 !important;">
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                            <h5 class="fw-bold text-dark mb-0" style="font-size: 17px;">🃏 Flashcard Ôn Nhanh Từng Nét Nghĩa</h5>
                            <span id="flashcardProgressBadge" class="badge rounded-pill" style="background: #eff6ff; color: #1d4ed8; font-size: 12px; padding: 5px 12px;">
                                Thẻ 1 / {{ count($flashcardItems) }}
                            </span>
                        </div>

                        <div id="flashcardStageBox" class="flashcard-stage-box p-4 d-flex flex-column justify-content-center align-items-center text-center mb-3">
                            <div id="flashcardFrontView">
                                <span id="flashcardFrontMeta" class="badge rounded-pill mb-2" style="background: #dbeafe; color: #1d4ed8; font-size: 11px;"></span>
                                <div class="text-muted small mb-1">Hãy nhớ lại nghĩa &amp; cách dùng của từ:</div>
                                <h2 class="fw-bold text-dark mb-2" style="font-size: 32px;" id="flashcardFrontWord">{{ $word->word }}</h2>
                                <div class="text-muted font-monospace small mb-3" id="flashcardFrontPhonetic"></div>
                                <span class="badge rounded-pill px-3 py-2" style="background: #f1f5f9; color: #475569; font-size: 12px;">
                                    👆 Nhấn vào thẻ để lật xem đáp án
                                </span>
                            </div>

                            <div id="flashcardBackView" class="d-none">
                                <span id="flashcardBackMeta" class="badge rounded-pill mb-2" style="background: #dcfce7; color: #166534; font-size: 11px;"></span>
                                <h3 class="fw-bold text-primary mb-2" style="font-size: 22px;" id="flashcardBackMeaning"></h3>
                                <div class="small text-dark mb-1" id="flashcardBackExample"></div>
                                <div class="small text-muted" id="flashcardBackTranslation"></div>
                            </div>
                        </div>

                        <div id="flashcardRatingBar" class="d-none">
                            <div class="text-center small text-muted mb-2">Bạn nhớ nét nghĩa này ở mức nào?</div>
                            <div class="d-flex justify-content-center gap-2 flex-wrap">
                                <button type="button" class="btn btn-sm fw-bold px-4 py-2 flashcard-rate-btn" data-score="0" data-label="Quên" style="border-radius: 10px; background: #fee2e2 !important; color: #b91c1c !important; border: 1px solid #fecaca !important;">
                                    🔴 Quên (0đ)
                                </button>
                                <button type="button" class="btn btn-sm fw-bold px-4 py-2 flashcard-rate-btn" data-score="60" data-label="Hơi nhớ" style="border-radius: 10px; background: #fef3c7 !important; color: #b45309 !important; border: 1px solid #fde68a !important;">
                                    🟡 Hơi nhớ (60đ)
                                </button>
                                <button type="button" class="btn btn-sm fw-bold px-4 py-2 flashcard-rate-btn" data-score="100" data-label="Nhớ rõ" style="border-radius: 10px; background: #dcfce7 !important; color: #166534 !important; border: 1px solid #bbf7d0 !important;">
                                    🟢 Nhớ rõ (100đ)
                                </button>
                            </div>
                        </div>

                        <div id="flashcardCompleteBox" class="d-none text-center py-3">
                            <div style="font-size: 36px;" class="mb-2">🎉</div>
                            <h5 class="fw-bold text-dark mb-1">Đã lật xong toàn bộ thẻ!</h5>
                            <p class="text-muted small mb-3" id="flashcardSummaryText"></p>
                            <button type="submit" class="btn btn-success fw-bold px-5 py-2" style="border-radius: 10px; background: #10b981 !important; border-color: #10b981 !important; color: #ffffff !important;">
                                💾 Lưu kết quả Flashcard
                            </button>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </form>
</div>

<script>
document.addEventListener("DOMContentLoaded", function () {
    // 1. Live Stopwatch
    const startTime = Date.now();
    const durationInput = document.getElementById("duration_seconds");
    const stopwatchDisplay = document.getElementById("stopwatchDisplay");
    const stopwatchInterval = setInterval(function () {
        const elapsedSec = Math.floor((Date.now() - startTime) / 1000);
        if (durationInput) durationInput.value = elapsedSec;
        const m = String(Math.floor(elapsedSec / 60)).padStart(2, '0');
        const s = String(elapsedSec % 60).padStart(2, '0');
        if (stopwatchDisplay) stopwatchDisplay.textContent = m + ":" + s;
    }, 1000);

    const form = document.getElementById("vocabQuizForm");
    if (form) {
        form.addEventListener("submit", function () {
            clearInterval(stopwatchInterval);
        });
    }

    // 2. Mode Switching (Modular / Outline Form / Blank Sheet / Flashcard)
    const reviewModeInput = document.getElementById("reviewModeInput");
    const modeCards = Array.from(document.querySelectorAll(".review-mode-card"));
    const structuredBox = document.getElementById("modeStructuredContainer");
    const blankSheetBox = document.getElementById("modeBlankSheetContainer");
    const flashcardBox = document.getElementById("modeFlashcardContainer");
    const modularBar = document.getElementById("modularPartsSelectorBar");
    const outlineToc = document.getElementById("outlineTocCard");
    const blockSpelling = document.getElementById("blockSpelling");
    const blockMeanings = document.getElementById("blockMeanings");
    const blockExamples = document.getElementById("blockExamples");
    const blockListening = document.getElementById("blockListening");
    const blockOutlineExtra = document.getElementById("blockOutlineExtra");
    const modularCbs = Array.from(document.querySelectorAll(".modular-part-cb"));

    function syncModularBlocks() {
        const mode = reviewModeInput ? reviewModeInput.value : "modular";
        if (mode === "outline_form") {
            if (blockSpelling) blockSpelling.classList.remove("d-none");
            if (blockMeanings) blockMeanings.classList.remove("d-none");
            if (blockExamples) blockExamples.classList.remove("d-none");
            if (blockListening) blockListening.classList.add("d-none");
            if (blockOutlineExtra) blockOutlineExtra.classList.remove("d-none");
            return;
        }
        if (blockOutlineExtra) blockOutlineExtra.classList.add("d-none");

        const checked = new Set(modularCbs.filter(c => c.checked).map(c => c.value));
        modularCbs.forEach(function (cb) {
            const pill = cb.closest(".modular-part-pill");
            if (pill) pill.classList.toggle("is-checked", cb.checked);
        });

        if (blockSpelling) blockSpelling.classList.toggle("d-none", !checked.has("spelling"));
        if (blockMeanings) blockMeanings.classList.toggle("d-none", !checked.has("meanings"));
        if (blockExamples) blockExamples.classList.toggle("d-none", !checked.has("examples"));
        if (blockListening) blockListening.classList.toggle("d-none", !checked.has("listening"));
    }

    function switchReviewMode(mode) {
        if (reviewModeInput) reviewModeInput.value = mode;
        modeCards.forEach(c => c.classList.toggle("is-active", c.dataset.mode === mode));

        const isStructured = (mode === "modular" || mode === "outline_form");
        if (structuredBox) structuredBox.classList.toggle("d-none", !isStructured);
        if (blankSheetBox) blankSheetBox.classList.toggle("d-none", mode !== "blank_sheet");
        if (flashcardBox) flashcardBox.classList.toggle("d-none", mode !== "flashcard");

        if (modularBar) modularBar.classList.toggle("d-none", mode !== "modular");
        if (outlineToc) outlineToc.classList.toggle("d-none", mode !== "outline_form");

        if (isStructured) syncModularBlocks();
        if (mode === "flashcard") renderFlashcard();
    }

    modeCards.forEach(function (card) {
        card.addEventListener("click", function () {
            switchReviewMode(card.dataset.mode);
        });
    });

    modularCbs.forEach(function (cb) {
        cb.addEventListener("change", function () {
            if (modularCbs.filter(c => c.checked).length === 0) {
                cb.checked = true;
            }
            syncModularBlocks();
        });
    });

    syncModularBlocks();

    // 3. Multi-Accent Listening Audio Player (for Modular Listening part)
    const savedAudioList = @json($savedAudios->map(fn ($a) => ['label' => $a->label, 'url' => $a->playable_url])->values());
    const targetWordText = @json($word->word);
    let currentAudioIdx = 0;
    let activeReviewAudio = null;

    const playAudioBtn = document.getElementById("reviewPlayRandomAudioBtn");
    const switchAccentBtn = document.getElementById("reviewSwitchAccentBtn");
    const activeAccentBadge = document.getElementById("reviewActiveAccentBadge");
    const audioLabelInput = document.getElementById("listeningAudioLabelInput");

    function playCurrentReviewAudio() {
        if (savedAudioList.length > 0 && savedAudioList[currentAudioIdx] && savedAudioList[currentAudioIdx].url) {
            const item = savedAudioList[currentAudioIdx];
            if (activeReviewAudio) {
                activeReviewAudio.pause();
                activeReviewAudio.currentTime = 0;
            }
            activeReviewAudio = new Audio(item.url);
            activeReviewAudio.play().catch(function () {
                speakFallback(targetWordText);
            });
            return;
        }
        speakFallback(targetWordText);
    }

    function speakFallback(text) {
        if (!('speechSynthesis' in window)) return;
        window.speechSynthesis.cancel();
        setTimeout(function () {
            const u = new SpeechSynthesisUtterance(text);
            u.lang = 'en-US';
            u.rate = 0.9;
            window.__reviewUtterance = u;
            window.speechSynthesis.speak(u);
        }, 60);
    }

    if (playAudioBtn) playAudioBtn.addEventListener("click", playCurrentReviewAudio);
    if (switchAccentBtn && savedAudioList.length > 1) {
        switchAccentBtn.addEventListener("click", function () {
            currentAudioIdx = (currentAudioIdx + 1) % savedAudioList.length;
            const item = savedAudioList[currentAudioIdx];
            if (activeAccentBadge) activeAccentBadge.textContent = "🎙️ " + item.label;
            if (audioLabelInput) audioLabelInput.value = item.label;
            playCurrentReviewAudio();
        });
    }

    // 4. Blank-Sheet Recall & Side-by-Side Keyword Comparison (Mode 3)
    const refKeywords = @json($referenceKeywords ?? []);
    const blankTextarea = document.getElementById("blankSheetTextarea");
    const blankCharCount = document.getElementById("blankSheetCharCount");
    const compareBtn = document.getElementById("compareBlankSheetBtn");
    const compareSection = document.getElementById("blankSheetCompareSection");
    const studentPreview = document.getElementById("blankSheetStudentPreview");
    const coverageBadge = document.getElementById("blankSheetCoverageBadge");
    const keywordChips = document.getElementById("blankSheetKeywordChips");
    const selfScoreInput = document.getElementById("blankSheetSelfScoreInput");
    const coverageHidden = document.getElementById("blankSheetCoverageInput");
    const matchedHidden = document.getElementById("blankSheetMatchedInput");
    const missedHidden = document.getElementById("blankSheetMissedInput");

    if (blankTextarea && blankCharCount) {
        blankTextarea.addEventListener("input", function () {
            blankCharCount.textContent = blankTextarea.value.trim().length + " ký tự";
        });
    }

    function normalizeTextForMatch(str) {
        return String(str || '')
            .toLowerCase()
            .replace(/[.,?!;:+\-_/*()'"“”`~<>?@#$%^&|\\]/g, ' ')
            .replace(/\s+/g, ' ')
            .trim();
    }

    if (compareBtn) {
        compareBtn.addEventListener("click", function () {
            const studentRaw = blankTextarea ? blankTextarea.value.trim() : "";
            if (!studentRaw) {
                alert("Hãy tự chép lại những gì bạn nhớ trước khi bấm Đối chiếu nhé!");
                return;
            }
            const studentNorm = normalizeTextForMatch(studentRaw);
            const matched = [];
            const missed = [];

            refKeywords.forEach(function (kw) {
                const kwNorm = normalizeTextForMatch(kw);
                if (!kwNorm) return;
                // Match either full phrase or majority of significant tokens (> 2 chars)
                let isHit = studentNorm.includes(kwNorm);
                if (!isHit) {
                    const tokens = kwNorm.split(' ').filter(t => t.length >= 2);
                    if (tokens.length >= 2) {
                        const hitTokens = tokens.filter(t => studentNorm.includes(t));
                        isHit = (hitTokens.length / tokens.length) >= 0.6;
                    }
                }
                if (isHit) matched.push(kw);
                else missed.push(kw);
            });

            const totalKw = matched.length + missed.length;
            const pct = totalKw > 0 ? Math.round((matched.length / totalKw) * 100) : 80;

            if (studentPreview) studentPreview.textContent = studentRaw;
            if (coverageBadge) {
                coverageBadge.textContent = "Độ khớp từ khóa: " + pct + "% (" + matched.length + "/" + totalKw + ")";
                coverageBadge.style.background = pct >= 80 ? "#059669" : (pct >= 50 ? "#d97706" : "#dc2626");
            }
            if (selfScoreInput) selfScoreInput.value = pct;
            if (coverageHidden) coverageHidden.value = pct;
            if (matchedHidden) matchedHidden.value = JSON.stringify(matched);
            if (missedHidden) missedHidden.value = JSON.stringify(missed);

            if (keywordChips) {
                let chipsHtml = "";
                matched.forEach(function (m) {
                    chipsHtml += '<span class="badge rounded-pill" style="background:#dcfce7;color:#166534;font-size:11px;padding:4px 9px;">✔ ' + m.replace(/</g, '&lt;') + '</span>';
                });
                missed.forEach(function (m) {
                    chipsHtml += '<span class="badge rounded-pill" style="background:#fee2e2;color:#991b1b;font-size:11px;padding:4px 9px;">✘ Thiếu: ' + m.replace(/</g, '&lt;') + '</span>';
                });
                keywordChips.innerHTML = chipsHtml;
            }

            if (compareSection) {
                compareSection.classList.remove("d-none");
                compareSection.scrollIntoView({ behavior: "smooth", block: "start" });
            }
        });
    }

    // 5. Quick Flashcard Flip Mode (Mode 4)
    const flashcards = @json($flashcardItems);
    let fcIndex = 0;
    let fcFlipped = false;
    const fcResults = [];

    const fcProgressBadge = document.getElementById("flashcardProgressBadge");
    const fcStageBox = document.getElementById("flashcardStageBox");
    const fcFront = document.getElementById("flashcardFrontView");
    const fcBack = document.getElementById("flashcardBackView");
    const fcFrontMeta = document.getElementById("flashcardFrontMeta");
    const fcFrontPhonetic = document.getElementById("flashcardFrontPhonetic");
    const fcBackMeta = document.getElementById("flashcardBackMeta");
    const fcBackMeaning = document.getElementById("flashcardBackMeaning");
    const fcBackExample = document.getElementById("flashcardBackExample");
    const fcBackTranslation = document.getElementById("flashcardBackTranslation");
    const fcRatingBar = document.getElementById("flashcardRatingBar");
    const fcCompleteBox = document.getElementById("flashcardCompleteBox");
    const fcSummaryText = document.getElementById("flashcardSummaryText");
    const fcResultsHidden = document.getElementById("flashcardResultsInput");

    function renderFlashcard() {
        if (flashcards.length === 0) return;
        if (fcIndex >= flashcards.length) {
            if (fcStageBox) fcStageBox.classList.add("d-none");
            if (fcRatingBar) fcRatingBar.classList.add("d-none");
            if (fcCompleteBox) fcCompleteBox.classList.remove("d-none");
            const avg = Math.round(fcResults.reduce((a, b) => a + b.score, 0) / fcResults.length);
            if (fcSummaryText) fcSummaryText.textContent = "Điểm trung bình tự đánh giá: " + avg + "đ (" + fcResults.length + " thẻ).";
            if (fcResultsHidden) fcResultsHidden.value = JSON.stringify(fcResults);
            return;
        }

        const card = flashcards[fcIndex];
        fcFlipped = false;
        if (fcProgressBadge) fcProgressBadge.textContent = "Thẻ " + (fcIndex + 1) + " / " + flashcards.length;
        if (fcFrontMeta) fcFrontMeta.textContent = card.pos + " · " + card.stage;
        if (fcFrontPhonetic) fcFrontPhonetic.textContent = card.phonetic;
        if (fcBackMeta) fcBackMeta.textContent = card.pos + " · " + card.stage;
        if (fcBackMeaning) fcBackMeaning.textContent = card.meaning;
        if (fcBackExample) fcBackExample.innerHTML = card.example ? ('<em>"' + card.example.replace(/</g, '&lt;') + '"</em>') : '';
        if (fcBackTranslation) fcBackTranslation.textContent = card.translation ? ("→ " + card.translation) : "";

        if (fcFront) fcFront.classList.remove("d-none");
        if (fcBack) fcBack.classList.add("d-none");
        if (fcRatingBar) fcRatingBar.classList.add("d-none");
    }

    if (fcStageBox) {
        fcStageBox.addEventListener("click", function () {
            if (fcIndex >= flashcards.length) return;
            fcFlipped = !fcFlipped;
            if (fcFront) fcFront.classList.toggle("d-none", fcFlipped);
            if (fcBack) fcBack.classList.toggle("d-none", !fcFlipped);
            if (fcRatingBar) fcRatingBar.classList.toggle("d-none", !fcFlipped);
        });
    }

    document.querySelectorAll(".flashcard-rate-btn").forEach(function (btn) {
        btn.addEventListener("click", function () {
            const card = flashcards[fcIndex];
            fcResults.push({
                pos: card.pos,
                meaning: card.meaning,
                score: Number(btn.dataset.score || 0),
                label: btn.dataset.label || ''
            });
            fcIndex++;
            renderFlashcard();
        });
    });
});
</script>
@endsection
