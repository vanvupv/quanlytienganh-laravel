@extends('vocabularies.vocabulary')

@section('title', 'Chi tiết từ vựng: ' . $activeWord->word)

@section('content_voca')
  @php
    $savedAudios = $activeWord->audios ?? collect();
    $defaultAudio = $savedAudios->firstWhere('is_default', true) ?? $savedAudios->first();
    $accentLabels = [
      'US' => ['name' => 'US · Anh Mỹ', 'bg' => '#eff6ff', 'color' => '#1d4ed8'],
      'UK' => ['name' => 'UK · Anh Anh', 'bg' => '#fef2f2', 'color' => '#b91c1c'],
      'AU' => ['name' => 'AU · Anh Úc', 'bg' => '#ecfdf5', 'color' => '#047857'],
      'IN' => ['name' => 'IN · Anh Ấn', 'bg' => '#fff7ed', 'color' => '#c2410c'],
      'SG' => ['name' => 'SG · Singapore', 'bg' => '#f5f3ff', 'color' => '#6d28d9'],
      'CA' => ['name' => 'CA · Canada', 'bg' => '#fefce8', 'color' => '#a16207'],
      'EU' => ['name' => 'EU · Châu Âu', 'bg' => '#f0f9ff', 'color' => '#0369a1'],
      'AS' => ['name' => 'AS · Châu Á', 'bg' => '#fdf2f8', 'color' => '#be185d'],
      'Other' => ['name' => 'Khác', 'bg' => '#f1f5f9', 'color' => '#475569'],
    ];
    $genderLabels = [
      'male' => '♂ Nam',
      'female' => '♀ Nữ',
      'other' => 'Khác',
    ];
    $sourceLabels = [
      'upload' => '📁 File tải lên',
      'record' => '🎙️ Ghi âm',
      'url' => '🔗 Link URL',
    ];
  @endphp

  <style>
    .vocab-audio-card {
      border: 1px solid #e2e8f0;
      border-radius: 14px;
      background: #ffffff;
      transition: all 0.2s ease;
    }
    .vocab-audio-card:hover {
      border-color: #bfdbfe;
      box-shadow: 0 4px 12px rgba(37, 99, 235, 0.08);
    }
    .vocab-audio-card.is-playing {
      border-color: #2563eb;
      background: #f8fbff;
      box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.14);
    }
    .vocab-audio-play-btn {
      width: 40px;
      height: 40px;
      border-radius: 50%;
      border: none;
      background: #eff6ff;
      color: #2563eb;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      font-size: 15px;
      flex-shrink: 0;
      cursor: pointer;
      transition: all 0.18s ease;
    }
    .vocab-audio-play-btn:hover,
    .vocab-audio-card.is-playing .vocab-audio-play-btn {
      background: #2563eb;
      color: #ffffff;
    }
    .audio-source-pill {
      cursor: pointer;
      border: 1px solid #cbd5e1;
      border-radius: 10px;
      padding: 8px 12px;
      font-size: 13px;
      font-weight: 600;
      background: #ffffff;
      color: #475569;
      transition: all 0.18s ease;
      text-align: center;
    }
    .audio-source-pill.active {
      border-color: #2563eb;
      background: #eff6ff;
      color: #1d4ed8;
    }
    .record-pulse-dot {
      width: 10px;
      height: 10px;
      border-radius: 50%;
      background: #dc2626;
      display: inline-block;
      animation: vocabRecordPulse 1s infinite;
    }
    @keyframes vocabRecordPulse {
      0%, 100% { opacity: 1; transform: scale(1); }
      50% { opacity: 0.35; transform: scale(1.25); }
    }
    .vocab-lesson-prose {
      font-size: 14.5px;
      line-height: 1.75;
      color: #1e293b;
    }
    .vocab-lesson-prose h3,
    .vocab-lesson-prose h4,
    .vocab-lesson-prose h5 {
      font-weight: 700;
      color: #0f172a;
      margin-top: 1rem;
      margin-bottom: 0.5rem;
    }
    .vocab-lesson-prose ul,
    .vocab-lesson-prose ol {
      padding-left: 1.35rem;
      margin-bottom: 0.75rem;
    }
    .vocab-lesson-prose blockquote {
      border-left: 3px solid #2563eb;
      background: #f8fafc;
      padding: 10px 14px;
      border-radius: 0 8px 8px 0;
      color: #334155;
      margin: 0.75rem 0;
    }
    .vocab-editor-toolbar {
      display: flex;
      flex-wrap: wrap;
      gap: 6px;
      padding: 8px 10px;
      background: #f8fafc;
      border: 1px solid #cbd5e1;
      border-bottom: none;
      border-radius: 10px 10px 0 0;
    }
    .lesson-toolbar-btn {
      border: 1px solid #cbd5e1;
      background: #ffffff;
      color: #334155;
      border-radius: 6px;
      padding: 4px 10px;
      font-size: 12.5px;
      font-weight: 600;
      cursor: pointer;
      transition: all 0.15s ease;
    }
    .lesson-toolbar-btn:hover {
      background: #eff6ff;
      border-color: #93c5fd;
      color: #1d4ed8;
    }
    .vocab-editor-surface {
      min-height: 220px;
      padding: 14px 16px;
      border: 1px solid #cbd5e1;
      border-radius: 0 0 10px 10px;
      background: #ffffff;
      outline: none;
    }
    .vocab-editor-surface:focus {
      border-color: #2563eb;
      box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
    }
    /* Horizontal Kanban / Timeline Stage Track */
    .vocab-stage-track {
      display: flex;
      flex-wrap: nowrap;
      align-items: stretch;
      gap: 10px;
      overflow-x: auto;
      scroll-behavior: smooth;
      padding: 4px 2px 12px;
      scrollbar-width: thin;
      scrollbar-color: #cbd5e1 transparent;
    }
    .vocab-stage-track::-webkit-scrollbar {
      height: 7px;
    }
    .vocab-stage-track::-webkit-scrollbar-thumb {
      background: #cbd5e1;
      border-radius: 999px;
    }
    .vocab-stage-track::-webkit-scrollbar-track {
      background: transparent;
    }
    .vocab-stage-item {
      flex: 1 1 0;
      min-width: 265px;
      display: flex;
    }
    .vocab-stage-track.is-scrollable .vocab-stage-item {
      flex: 0 0 295px;
      min-width: 295px;
      max-width: 310px;
    }
    .vocab-stage-item .word-stage {
      width: 100%;
    }
    .vocab-stage-arrow {
      flex: 0 0 auto;
      align-self: center;
      width: 26px;
      height: 26px;
      border-radius: 50%;
      background: #ffffff;
      border: 1px solid #cbd5e1;
      color: #64748b;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      font-size: 13px;
      font-weight: 700;
      box-shadow: 0 1px 3px rgba(15, 23, 42, 0.06);
    }
    .word-stage.stage-4 {
      border-color: #8b5cf6 !important;
    }
    .word-stage.stage-5 {
      border-color: #10b981 !important;
    }
    .word-stage.stage-6 {
      border-color: #f97316 !important;
    }
    .vocab-stage-nav-btn {
      width: 30px;
      height: 30px;
      border-radius: 8px;
      border: 1px solid #cbd5e1 !important;
      background: #ffffff !important;
      color: #334155 !important;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      font-size: 13px;
      font-weight: 700;
      cursor: pointer;
      padding: 0;
      transition: all 0.15s ease;
    }
    .vocab-stage-nav-btn:hover:not(:disabled) {
      background: #eff6ff !important;
      border-color: #93c5fd !important;
      color: #1d4ed8 !important;
    }
    .vocab-stage-nav-btn:disabled {
      opacity: 0.4;
      cursor: not-allowed;
    }
    /* Embedded media (Image, GIF, Video, YouTube) inside Lesson Content */
    .vocab-lesson-prose figure.vocab-media-block {
      margin: 12px 0;
      padding: 10px;
      background: #f8fafc;
      border: 1px solid #e2e8f0;
      border-radius: 12px;
      display: inline-block;
      max-width: 100%;
    }
    .vocab-lesson-prose img {
      max-width: 100%;
      max-height: 360px;
      height: auto;
      border-radius: 10px;
      display: block;
    }
    .vocab-lesson-prose video {
      max-width: 100%;
      max-height: 360px;
      border-radius: 10px;
      display: block;
      background: #0f172a;
    }
    .vocab-lesson-prose .vocab-video-embed-wrap {
      position: relative;
      width: 520px;
      max-width: 100%;
      aspect-ratio: 16 / 9;
      border-radius: 10px;
      overflow: hidden;
      background: #0f172a;
    }
    .vocab-lesson-prose .vocab-video-embed-wrap iframe {
      position: absolute;
      inset: 0;
      width: 100%;
      height: 100%;
      border: 0;
    }
    .vocab-lesson-prose figcaption {
      margin-top: 6px;
      font-size: 12.5px;
      color: #64748b;
      font-style: italic;
    }
    .primary-meaning-banner {
      background: #f8fafc;
      border: 1px solid #e2e8f0;
      border-left: 4px solid #2563eb;
      border-radius: 12px;
      padding: 12px 16px;
      flex: 1 1 300px;
      min-width: 240px;
      max-width: 560px;
    }
    /* Guided Study 5-Step Checklist & Stepper */
    .study-checklist-item {
      display: flex;
      align-items: center;
      gap: 8px;
      padding: 5px 8px;
      border-radius: 8px;
      font-size: 12px;
      background: #ffffff;
      border: 1px solid #e0f2fe;
      cursor: pointer;
      transition: all 0.15s ease;
    }
    .study-checklist-item:hover {
      border-color: #7dd3fc;
      background: #f8fcff;
    }
    .study-checklist-item.is-done {
      background: #ecfdf5;
      border-color: #a7f3d0;
      color: #065f46;
      text-decoration: line-through;
    }
    .guided-step-pill {
      flex: 1 1 0;
      padding: 8px 6px;
      border-radius: 10px;
      border: 1px solid #e2e8f0;
      background: #f8fafc;
      color: #64748b;
      font-size: 11.5px;
      font-weight: 600;
      text-align: center;
      cursor: pointer;
      transition: all 0.15s ease;
    }
    .guided-step-pill.is-active {
      background: #eff6ff;
      border-color: #2563eb;
      color: #1d4ed8;
      box-shadow: 0 2px 6px rgba(37, 99, 235, 0.12);
    }
    .guided-step-pill.is-completed {
      background: #ecfdf5;
      border-color: #10b981;
      color: #047857;
    }
  </style>

  <div class="p-0" style="font-family: 'Outfit', 'Inter', sans-serif;">

    <!-- Top Navigation & Word Header -->
    @php
      $primaryProperty = $primaryProperty ?? ($activeWord->properties->firstWhere('is_primary', true) ?? $activeWord->properties->first());
      $allWordProperties = $activeWord->properties ?? collect();
      $frequencyOptions = \App\Models\Vocabulary\VocabWord::frequencyOptions();
      $freqMeta = $activeWord->frequency_meta;
      $autoStudyMinutes = $activeWord->calculateAutoStudyMinutes();
      $estimatedStudyMinutes = $activeWord->effective_study_minutes;
      $isCustomStudyEstimate = !empty($activeWord->estimated_study_minutes);
    @endphp
    <div class="mb-4 p-4 rounded-4 bg-white d-flex justify-content-between align-items-center flex-wrap gap-3"
         style="border: 1px solid #e2e8f0; box-shadow: 0 4px 6px -1px rgba(15, 23, 42, 0.04);">
      <div>
        <div class="mb-2 d-flex align-items-center gap-2 flex-wrap">
          <a href="{{ route('vocabulary.index') }}"
             class="btn btn-sm btn-outline-secondary fw-semibold d-inline-flex align-items-center gap-1"
             style="border-radius: 8px; font-size: 13px;">
            ← Quay lại Từ vựng của tôi
          </a>
          <button type="button"
                  data-bs-toggle="modal"
                  data-bs-target="#selectFrequencyModal"
                  class="btn btn-sm fw-semibold d-inline-flex align-items-center gap-1"
                  title="{{ $freqMeta ? $freqMeta['advice'] . ' (Bấm để đổi)' : 'Bấm để gắn mức độ thông dụng cho từ này' }}"
                  style="border-radius: 999px; font-size: 12px; padding: 4px 11px; background: {{ $freqMeta ? $freqMeta['bg'] : '#f8fafc' }} !important; color: {{ $freqMeta ? $freqMeta['color'] : '#64748b' }} !important; border: 1px solid {{ $freqMeta ? $freqMeta['border'] : '#cbd5e1' }} !important;">
            @if($freqMeta)
              <span>{{ $freqMeta['icon'] }} {{ $freqMeta['label'] }}</span>
              <span style="opacity: 0.75; font-weight: 500;">· {{ $freqMeta['short'] }}</span>
            @else
              <span>📊 + Độ thông dụng</span>
            @endif
          </button>
          <button type="button"
                  data-bs-toggle="modal"
                  data-bs-target="#editStudyEstimateModal"
                  class="btn btn-sm fw-semibold d-inline-flex align-items-center gap-1"
                  title="Thời gian học dự kiến ({{ $isCustomStudyEstimate ? 'Tùy chỉnh' : 'Tự ước tính theo độ dài từ & số nét nghĩa' }}). Bấm để điều chỉnh."
                  style="border-radius: 999px; font-size: 12px; padding: 4px 11px; background: #eff6ff !important; color: #1d4ed8 !important; border: 1px solid #bfdbfe !important;">
            ⏱️ Dự kiến học: {{ $estimatedStudyMinutes }} phút
          </button>

          <!-- Tag trạng thái vòng lặp Spaced Repetition (SRS) -->
          @php
            $headerSrs = $wordSrsProfile['srs'] ?? ['box' => 0, 'is_due' => false, 'days_until_due' => null, 'total_attempts' => 0, 'next_review_date_short' => null];
            $headerSrsBox = (int) ($headerSrs['box'] ?? 0);
            $headerSrsDue = (bool) ($headerSrs['is_due'] ?? false);
          @endphp
          @if($headerSrsBox > 0 && !$headerSrsDue)
            <button type="button"
                    data-bs-toggle="modal"
                    data-bs-target="#srsFullTimelineModal"
                    class="btn btn-sm fw-semibold d-inline-flex align-items-center gap-1"
                    title="Từ này đã vào vòng lặp Spaced Repetition (chưa đến hạn ôn) — hãy ưu tiên ôn các từ chưa vào vòng SRS trước để tránh ôn thừa!"
                    style="border-radius: 999px; font-size: 12px; padding: 4px 11px; background: #faf5ff !important; color: #7e22ce !important; border: 1px solid #d8b4fe !important;">
              🧠 Đã vào vòng SRS • Box {{ $headerSrsBox }} ({{ $headerSrs['days_until_due'] }}n nữa)
            </button>
          @elseif($headerSrsBox > 0 && $headerSrsDue)
            <button type="button"
                    data-bs-toggle="modal"
                    data-bs-target="#srsFullTimelineModal"
                    class="btn btn-sm fw-semibold d-inline-flex align-items-center gap-1"
                    title="Từ này đang trong vòng lặp Spaced Repetition và đã đến hạn ôn lại hôm nay!"
                    style="border-radius: 999px; font-size: 12px; padding: 4px 11px; background: #fef2f2 !important; color: #dc2626 !important; border: 1px solid #fca5a5 !important;">
              🔔 Trong vòng SRS • Đến hạn ôn (Box {{ $headerSrsBox }})
            </button>
          @else
            <a href="{{ route('vocabulary.sessions.index') }}"
               class="btn btn-sm fw-semibold d-inline-flex align-items-center gap-1"
               title="Từ này chưa vào vòng lặp Spaced Repetition — nên ưu tiên đưa vào phiên ôn!"
               style="border-radius: 999px; font-size: 12px; padding: 4px 11px; background: #f8fafc !important; color: #64748b !important; border: 1px dashed #94a3b8 !important;">
              ⚪ Chưa vào vòng SRS
            </a>
          @endif
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
          <h1 class="fw-bold text-dark mb-0" style="font-size: 30px; letter-spacing: -0.5px;">
            {{ $activeWord->word }}
          </h1>
          <button type="button"
                  id="speakActiveWordBtn"
                  data-word="{{ $activeWord->word }}"
                  data-default-audio-url="{{ $defaultAudio?->playable_url ?? '' }}"
                  data-default-audio-label="{{ $defaultAudio?->label ?? '' }}"
                  class="btn btn-sm btn-light border d-inline-flex align-items-center gap-1"
                  title="{{ $defaultAudio ? 'Phát âm thanh mặc định: ' . $defaultAudio->label : 'Nghe phát âm' }}"
                  style="border-radius: 8px; font-size: 13px;">
            🔊 Phát âm
          </button>
          <button type="button"
                  id="openVocabAudioPopupBtn"
                  data-bs-toggle="modal"
                  data-bs-target="#addVocabAudioModal"
                  class="btn btn-sm d-inline-flex align-items-center gap-1 fw-semibold"
                  title="Quản lý & thêm nhiều âm thanh phát âm (đa giọng)"
                  style="border-radius: 8px; font-size: 13px; background: #f1f5f9 !important; color: #1e293b !important; border: 1px solid #cbd5e1 !important;">
            🎧 Kho âm thanh
            <span class="badge rounded-pill ms-1" style="background: #2563eb; color: #ffffff; font-size: 11px; padding: 2px 7px;">
              {{ $savedAudios->count() }}
            </span>
          </button>
        </div>
        @if($activeWord->uk_phonetic || $activeWord->us_phonetic)
          <div class="d-flex align-items-center gap-3 mt-2 text-muted font-monospace" style="font-size: 14px;">
            @if($activeWord->uk_phonetic)
              <span><strong>UK:</strong> {{ $activeWord->uk_phonetic }}</span>
            @endif
            @if($activeWord->us_phonetic)
              <span><strong>US:</strong> {{ $activeWord->us_phonetic }}</span>
            @endif
          </div>
        @endif
      </div>

      <!-- Nghĩa chính (Mặc định) ngay giữa Header -->
      @if($primaryProperty)
        <div class="primary-meaning-banner">
          <div class="d-flex align-items-center justify-content-between gap-2 mb-1 flex-wrap">
            <div class="d-flex align-items-center gap-1 flex-wrap">
              <span class="badge rounded-pill fw-semibold" style="background: #fef3c7; color: #b45309; font-size: 10.5px; padding: 3px 8px;">
                ★ Nghĩa chính
              </span>
              @if($primaryProperty->part_of_speech)
                <span class="badge rounded-pill fw-semibold" style="background: #dbeafe; color: #1d4ed8; font-size: 10.5px; padding: 3px 8px;">
                  {{ $primaryProperty->part_of_speech }}
                </span>
              @endif
            </div>
            @if($allWordProperties->count() > 1)
              <button type="button"
                      data-bs-toggle="modal"
                      data-bs-target="#selectPrimaryMeaningModal"
                      class="btn btn-sm py-0 px-2 fw-semibold"
                      title="Chọn nghĩa chính mặc định khác"
                      style="border-radius: 6px; font-size: 11px; background: #ffffff !important; color: #475569 !important; border: 1px solid #cbd5e1 !important;">
                ⚙️ Đổi nghĩa chính
              </button>
            @endif
          </div>
          <div class="fw-bold text-dark" style="font-size: 16.5px; line-height: 1.35;">
            {{ $primaryProperty->meaning }}
          </div>
          @if($primaryProperty->example_sentence)
            <div class="text-muted mt-1" style="font-size: 12.5px; line-height: 1.4;">
              <em class="text-primary">"{{ $primaryProperty->example_sentence }}"</em>
              @if($primaryProperty->example_translation)
                <span class="d-block text-muted">→ {{ $primaryProperty->example_translation }}</span>
              @endif
            </div>
          @endif
        </div>
      @endif

      <div class="d-flex align-items-center gap-2">
        <a href="{{ route('vocabulary.review', $activeWord->id) }}"
           class="btn btn-success fw-bold d-flex align-items-center gap-2 px-4 py-2 shadow-sm"
           style="border-radius: 10px; font-size: 14px; color: white !important; background-color: #198754; border-color: #198754;">
          📝 Vào Ôn Tập Từ Vựng
        </a>
      </div>
    </div>

    <!-- Alert Success -->
    @if(session('success'))
      <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-4" role="alert" style="border-radius: 12px; background-color: #ecfdf5; color: #065f46;">
        <strong>🎉 Thành công!</strong> {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>
    @endif

    <!-- Alert Validation Errors -->
    @if($errors->any())
      <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-4" role="alert" style="border-radius: 12px; background-color: #fef2f2; color: #991b1b;">
        <strong>⚠️ Vui lòng kiểm tra lại:</strong>
        <ul class="mb-0 mt-1 ps-3">
          @foreach($errors->all() as $err)
            <li>{{ $err }}</li>
          @endforeach
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>
    @endif

    <!-- Bố cục 2 cột: Trái (Nội dung bài học + Cây tiến trình) | Phải (Sidebar Thống kê & Tiến trình ôn tập) -->
    @php
      $userVersions = $userVersions ?? collect();
      $adminVersions = $adminVersions ?? collect();
      $currentUserVersion = $currentUserVersion ?? null;
      $isAdminUser = $isAdminUser ?? false;
      $activeLessonContent = $activeLessonContent ?? ($activeWord->lesson_content ?? '');
      $adminBaseContent = $adminBaseContent ?? ($activeWord->lesson_content ?? '');
      $totalVersionsCount = $userVersions->count();
    @endphp
    <div class="row g-4">
      <!-- Cột trái: Nội dung chính -->
      <div class="col-12 col-lg-8 col-xl-9">

        <!-- Section: Nội dung toàn bộ bài học của từ vựng (Admin gốc + Phiên bản người dùng) -->
        <div class="card border-0 shadow-sm p-4 mb-4" style="border-radius: 16px; background: white; border: 1px solid #e2e8f0 !important;">
      <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 pb-3 mb-3 border-bottom">
        <div class="d-flex align-items-center gap-2 flex-wrap">
          <h3 class="fw-bold text-dark mb-0 d-flex align-items-center gap-2" style="font-size: 18px;">
            📖 NỘI DUNG BÀI HỌC: <span class="text-primary font-monospace">{{ $activeWord->word }}</span>
          </h3>
          @if($currentUserVersion)
            <span class="badge rounded-pill fw-semibold" style="background: #f5f3ff; color: #6d28d9; border: 1px solid #ddd6fe; font-size: 11.5px; padding: 4px 10px;">
              ✨ Phiên bản v{{ $currentUserVersion->version_number }} (Cá nhân)
            </span>
          @else
            <span class="badge rounded-pill fw-semibold" style="background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; font-size: 11.5px; padding: 4px 10px;">
              🏛️ Bản gốc (Admin)
            </span>
          @endif
        </div>

        <div class="d-flex align-items-center gap-2 flex-wrap">
          <button type="button"
                  data-bs-toggle="modal"
                  data-bs-target="#vocabLessonVersionsModal"
                  class="btn btn-sm fw-semibold d-inline-flex align-items-center gap-1 px-3"
                  title="Xem & khôi phục các phiên bản chỉnh sửa"
                  style="border-radius: 8px; font-size: 13px; background: #ffffff !important; color: #334155 !important; border: 1px solid #cbd5e1 !important;">
            🕘 Lịch sử phiên bản
            <span class="badge rounded-pill ms-1" style="background: #e2e8f0; color: #1e293b; font-size: 11px; padding: 2px 6px;">
              {{ $totalVersionsCount }}
            </span>
          </button>
          <button type="button"
                  id="toggleLessonEditorBtn"
                  class="btn btn-sm fw-semibold d-inline-flex align-items-center gap-1 px-3"
                  style="border-radius: 8px; font-size: 13px; background: #2563eb !important; color: #ffffff !important; border: 1px solid #2563eb !important;">
            ✏️ Chỉnh sửa bài học
          </button>
        </div>
      </div>

      <!-- Chế độ Xem (Toàn bộ bài học) -->
      <div id="lessonContentViewMode">
        <div class="p-4 rounded-3 vocab-lesson-prose" style="background: #fcfdff; border: 1px solid #e2e8f0;">
          {!! $activeLessonContent !!}
        </div>
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-2 text-muted" style="font-size: 12px;">
          <span>
            @if($currentUserVersion)
              Cập nhật gần nhất: <strong>{{ $currentUserVersion->created_at->format('d/m/Y H:i') }}</strong>
              @if($currentUserVersion->change_note)
                — <em>{{ $currentUserVersion->change_note }}</em>
              @endif
            @else
              Đang hiển thị <strong>Bản gốc bài học do Admin xây dựng</strong>. Bấm <strong>Chỉnh sửa bài học</strong> để bổ sung thêm nghĩa, ví dụ hoặc ghi chú của riêng bạn.
            @endif
          </span>
        </div>
      </div>

      <!-- Chế độ Chỉnh sửa Toàn bộ bài học (Rich Text Editor) -->
      <div id="lessonContentEditMode" class="d-none">
        <form id="vocabLessonContentForm" action="{{ route('vocabulary.lesson-content.save', $activeWord->id) }}" method="POST">
          @csrf
          <div class="vocab-editor-toolbar">
            <button type="button" class="lesson-toolbar-btn" data-cmd="bold" title="In đậm"><strong>B</strong></button>
            <button type="button" class="lesson-toolbar-btn" data-cmd="italic" title="In nghiêng"><em>I</em></button>
            <button type="button" class="lesson-toolbar-btn" data-cmd="underline" title="Gạch chân"><u>U</u></button>
            <button type="button" class="lesson-toolbar-btn" data-cmd="formatBlock" data-val="H3" title="Tiêu đề lớn">H3</button>
            <button type="button" class="lesson-toolbar-btn" data-cmd="formatBlock" data-val="H4" title="Tiêu đề mục">H4</button>
            <button type="button" class="lesson-toolbar-btn" data-cmd="insertUnorderedList" title="Danh sách chấm">• Danh sách</button>
            <button type="button" class="lesson-toolbar-btn" data-cmd="insertOrderedList" title="Danh sách số">1. Đánh số</button>
            <button type="button" class="lesson-toolbar-btn" data-cmd="formatBlock" data-val="BLOCKQUOTE" title="Trích dẫn / Ví dụ">❝ Trích dẫn</button>
            <button type="button" class="lesson-toolbar-btn" data-cmd="hiliteColor" data-val="#fef08a" title="Tô sáng vàng">🖍 Highlight</button>
            <button type="button" class="lesson-toolbar-btn" id="openInsertImageGifBtn" title="Chèn Hình ảnh hoặc ảnh động GIF minh họa" style="border-color: #93c5fd; color: #1d4ed8; background: #eff6ff;">🖼️ Ảnh / GIF</button>
            <button type="button" class="lesson-toolbar-btn" id="openInsertVideoBtn" title="Chèn Video ngắn hoặc YouTube minh họa hành động" style="border-color: #c4b5fd; color: #6d28d9; background: #f5f3ff;">🎬 Video</button>
            <button type="button" class="lesson-toolbar-btn" data-cmd="removeFormat" title="Xóa định dạng">✕ Xóa định dạng</button>
          </div>
          <div id="vocabLessonEditorSurface"
               class="vocab-editor-surface vocab-lesson-prose"
               style="min-height: 300px;"
               contenteditable="true">{!! $activeLessonContent !!}</div>
          <textarea name="lesson_content" id="vocabLessonContentHidden" class="d-none"></textarea>

          <div class="row g-2 align-items-center mt-3">
            <div class="col-12 col-md-7">
              <input type="text"
                     name="change_note"
                     maxlength="255"
                     class="form-control form-control-sm"
                     placeholder="📝 Ghi chú cho phiên bản này (VD: Bổ sung thêm nghĩa chuyên ngành & 2 ví dụ...)"
                     style="border-radius: 8px; padding: 8px 12px; font-size: 13px; border-color: #cbd5e1;">
            </div>
            <div class="col-12 col-md-5 d-flex justify-content-md-end align-items-center gap-2 flex-wrap">
              @if($isAdminUser)
                <div class="form-check me-2 mb-0">
                  <input class="form-check-input" type="checkbox" value="1" id="saveLessonAsAdminCheck" name="save_as_admin">
                  <label class="form-check-label small fw-semibold text-primary" for="saveLessonAsAdminCheck">
                    🏛️ Lưu làm Bản gốc Admin
                  </label>
                </div>
              @endif
              <button type="button"
                      id="cancelLessonEditorBtn"
                      class="btn btn-sm fw-semibold px-3"
                      style="border-radius: 8px; background: #f1f5f9 !important; color: #334155 !important; border: 1px solid #cbd5e1 !important;">
                Hủy
              </button>
              <button type="submit"
                      class="btn btn-sm btn-primary fw-semibold px-4"
                      style="border-radius: 8px;">
                💾 Lưu phiên bản mới
              </button>
            </div>
          </div>
        </form>
      </div>
    </div>

    <!-- Modal: Lịch sử phiên bản chỉnh sửa bài học -->
    <div class="modal fade" id="vocabLessonVersionsModal" tabindex="-1" aria-labelledby="vocabLessonVersionsModalLabel" aria-hidden="true">
      <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 18px; overflow: hidden;">
          <div class="modal-header border-bottom px-4 py-3" style="background: #f8fafc;">
            <div>
              <h5 class="modal-title fw-bold text-dark mb-0" id="vocabLessonVersionsModalLabel" style="font-size: 17px;">
                🕘 Lịch sử phiên bản bài học: "{{ $activeWord->word }}"
              </h5>
              <small class="text-muted">Mỗi lần bạn chỉnh sửa/bổ sung kiến thức đều được lưu thành 1 phiên bản riêng, không làm mất bản gốc của Admin</small>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>

          <div class="modal-body px-4 py-3">
            <!-- 1. Bản gốc Admin -->
            <div class="mb-4">
              <div class="text-uppercase fw-bold text-muted mb-2" style="font-size: 11px; letter-spacing: 0.6px;">
                🏛️ Bản gốc bài học (Admin xây dựng)
              </div>
              <div class="p-3 rounded-3" style="background: #eff6ff; border: 1px solid #bfdbfe;">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                  <div>
                    <div class="fw-bold text-dark" style="font-size: 14px;">
                      Bản gốc chuẩn từ hệ thống (Admin)
                      @if(!$currentUserVersion)
                        <span class="badge bg-primary ms-1" style="font-size: 10.5px;">Đang hiển thị</span>
                      @endif
                    </div>
                    <small class="text-muted">
                      @if($adminVersions->isNotEmpty())
                        Cập nhật lần cuối: {{ $adminVersions->first()->created_at->format('d/m/Y H:i') }}
                        @if($adminVersions->first()->change_note)
                          — {{ $adminVersions->first()->change_note }}
                        @endif
                      @else
                        Nội dung chuẩn mặc định của từ "{{ $activeWord->word }}"
                      @endif
                    </small>
                  </div>
                  <div class="d-flex align-items-center gap-2">
                    <button type="button"
                            class="btn btn-sm fw-semibold toggle-version-preview-btn"
                            data-preview-target="versionPreviewAdminBase"
                            style="border-radius: 7px; font-size: 12px; background: #ffffff !important; color: #1d4ed8 !important; border: 1px solid #93c5fd !important;">
                      👁️ Xem trước
                    </button>
                    @if($currentUserVersion)
                      <form action="{{ route('vocabulary.lesson-versions.reset-admin', $activeWord->id) }}"
                            method="POST"
                            class="d-inline"
                            onsubmit="return confirm('Khôi phục bài học của bạn về Bản gốc Admin? Các phiên bản cũ của bạn vẫn được giữ nguyên trong lịch sử.');">
                        @csrf
                        <button type="submit"
                                class="btn btn-sm btn-primary fw-semibold"
                                style="border-radius: 7px; font-size: 12px;">
                          🔄 Về bản gốc
                        </button>
                      </form>
                    @endif
                  </div>
                </div>
                <div id="versionPreviewAdminBase" class="d-none mt-3 p-3 rounded-3 bg-white border vocab-lesson-prose" style="max-height: 260px; overflow-y: auto; font-size: 13.5px;">
                  {!! $adminBaseContent !!}
                </div>
              </div>
            </div>

            <!-- 2. Các phiên bản chỉnh sửa của người dùng -->
            <div class="mb-2">
              <div class="text-uppercase fw-bold text-muted mb-2" style="font-size: 11px; letter-spacing: 0.6px;">
                ✨ Các phiên bản chỉnh sửa của bạn ({{ $userVersions->count() }} phiên bản)
              </div>

              @if($userVersions->isEmpty())
                <div class="text-center py-4 px-3 rounded-3 text-muted small" style="background: #f8fafc; border: 1px dashed #cbd5e1;">
                  Bạn chưa có phiên bản chỉnh sửa cá nhân nào cho từ này. Hãy bấm <strong>✏️ Chỉnh sửa bài học</strong> để bổ sung kiến thức và tạo phiên bản đầu tiên!
                </div>
              @else
                <div class="d-flex flex-column gap-2">
                  @foreach($userVersions as $ver)
                    <div class="p-3 rounded-3" style="background: {{ $ver->is_current ? '#faf5ff' : '#ffffff' }}; border: 1px solid {{ $ver->is_current ? '#c4b5fd' : '#e2e8f0' }};">
                      <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div>
                          <div class="d-flex align-items-center gap-2 flex-wrap">
                            <span class="badge rounded-pill fw-bold" style="background: #6d28d9; color: #ffffff; font-size: 11px; padding: 3px 9px;">
                              v{{ $ver->version_number }}
                            </span>
                            <span class="fw-bold text-dark" style="font-size: 14px;">
                              {{ $ver->change_note ?: 'Chỉnh sửa & bổ sung nội dung bài học' }}
                            </span>
                            @if($ver->is_current)
                              <span class="badge rounded-pill" style="background: #dcfce7; color: #166534; font-size: 10.5px;">
                                ✓ Đang dùng
                              </span>
                            @endif
                          </div>
                          <small class="text-muted">
                            🕒 {{ $ver->created_at->format('d/m/Y H:i') }}
                            @if($ver->user)
                              · 👤 {{ $ver->user->name }}
                            @endif
                          </small>
                        </div>

                        <div class="d-flex align-items-center gap-2">
                          <button type="button"
                                  class="btn btn-sm fw-semibold toggle-version-preview-btn"
                                  data-preview-target="versionPreviewUser{{ $ver->id }}"
                                  style="border-radius: 7px; font-size: 12px; background: #f8fafc !important; color: #334155 !important; border: 1px solid #cbd5e1 !important;">
                            👁️ Xem trước
                          </button>
                          @if(!$ver->is_current)
                            <form action="{{ route('vocabulary.lesson-versions.restore', [$activeWord->id, $ver->id]) }}"
                                  method="POST"
                                  class="d-inline"
                                  onsubmit="return confirm('Khôi phục nội dung từ Phiên bản v{{ $ver->version_number }}? Hệ thống sẽ tạo thêm 1 phiên bản mới và vẫn giữ toàn bộ lịch sử cũ.');">
                              @csrf
                              <button type="submit"
                                      class="btn btn-sm btn-primary fw-semibold"
                                      style="border-radius: 7px; font-size: 12px;">
                                ↩️ Khôi phục
                              </button>
                            </form>
                          @endif
                        </div>
                      </div>

                      <div id="versionPreviewUser{{ $ver->id }}" class="d-none mt-3 p-3 rounded-3 bg-white border vocab-lesson-prose" style="max-height: 260px; overflow-y: auto; font-size: 13.5px;">
                        {!! $ver->content !!}
                      </div>
                    </div>
                  @endforeach
                </div>
              @endif
            </div>
          </div>

          <div class="modal-footer border-top px-4 py-2" style="background: #f8fafc;">
            <button type="button" class="btn btn-sm btn-primary fw-semibold px-3" data-bs-dismiss="modal" style="border-radius: 8px;">
              Đóng
            </button>
          </div>
        </div>
      </div>
    </div>

        <!-- Cây Tiến Trình Học Từ Vựng (Hàng ngang cuộn mượt Kanban/Timeline) -->
        @php
          $stageCount = $stages->count();
          $isScrollableStages = $stageCount > 3;
        @endphp
        <div class="card border-0 shadow-sm p-4" style="border-radius: 16px; background: white; border: 1px solid #e2e8f0 !important;">
          <div class="section__tuvung">
            <div class="p-4 rounded-4 shadow-sm" style="background: #fafbfe; border: 1px solid #e4e9f3; border-radius: 16px;">
              <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <div class="d-flex align-items-center gap-2 flex-wrap">
                  <h3 class="fw-bold text-dark m-0 d-flex align-items-center gap-2" style="font-size: 18px;">
                    🌳 TIẾN TRÌNH HỌC TỪ VỰNG: <span class="text-primary font-monospace">{{ $activeWord->word }}</span>
                  </h3>
                  <span class="badge rounded-pill fw-semibold" style="background: #eff6ff; color: #1d4ed8; font-size: 11.5px; padding: 4px 10px;">
                    {{ $stageCount }} giai đoạn
                  </span>
                </div>
                <div class="d-flex gap-2 align-items-center flex-wrap">
                  <span class="badge" style="background-color: #fdecea; color: #c0392b; border: 1px solid #f5c2c2; font-size: 11px; font-weight: 600; padding: 6px 10px; border-radius: 8px;">
                    🔴 Nút Đỏ: Kiến thức MỚI (NEW)
                  </span>
                  <span class="badge" style="background-color: #eafaf1; color: #27ae60; border: 1px solid #c2f5d9; font-size: 11px; font-weight: 600; padding: 6px 10px; border-radius: 8px;">
                    🟢 Nút Xanh: Kiến thức CŨ (OLD)
                  </span>
                  <div class="d-inline-flex align-items-center gap-1 ms-1" id="vocabStageNavControls">
                    <button type="button" id="vocabStageScrollLeftBtn" class="vocab-stage-nav-btn" title="Cuộn sang trái" aria-label="Cuộn sang trái">◀</button>
                    <button type="button" id="vocabStageScrollRightBtn" class="vocab-stage-nav-btn" title="Cuộn sang phải" aria-label="Cuộn sang phải">▶</button>
                  </div>
                </div>
              </div>

              <!-- Hàng ngang các giai đoạn nối tiếp (GĐ 1 → GĐ 2 → GĐ 3 → GĐ 4...) -->
              <div class="vocab-stage-track {{ $isScrollableStages ? 'is-scrollable' : '' }}" id="vocabStageTrack">
                @foreach($stages as $stageIndex => $stage)
                  @php
                    $stageTree = $growthTree[$stage->id];
                    $accumulatedProps = $stageTree['properties'];
                    $groupedByPOS = $accumulatedProps->groupBy('part_of_speech');
                    $stageColorIndex = (($stage->order - 1) % 6) + 1;
                    $currentStageProps = $accumulatedProps->where('stage_id', $stage->id);
                  @endphp
                  @if($stageIndex > 0)
                    <div class="vocab-stage-arrow" aria-hidden="true">→</div>
                  @endif
                  <div class="vocab-stage-item">
                    <div class="word-stage stage-{{ $stageColorIndex }} h-100 shadow-sm border-2" style="background: white !important;">
                      <h5 class="fw-bold fs-5 text-center mb-3">
                        {{ $stage->name }} <br>
                        <small class="text-muted" style="font-size: 13px; font-weight: normal;">({{ $stage->description }})</small>
                      </h5>

                      <!-- Từ gốc -->
                      <div class="field mb-2" style="font-size: 13.5px;">
                        <b class="text-secondary small">Word:</b>
                        <span class="{{ $stage->order == 1 ? 'new' : 'old' }} fw-bold">{{ $activeWord->word }}</span>
                      </div>

                      <!-- Phiên âm -->
                      <div class="field mb-2" style="font-size: 13.5px;">
                        <b class="text-secondary small">Phonetics:</b>
                        @if($stage->order == 1)
                          <span class="new font-monospace">{{ $activeWord->uk_phonetic }}</span>
                        @else
                          <span class="{{ $stage->order == 2 ? 'new' : 'old' }} font-monospace d-block mb-1">UK: {{ $activeWord->uk_phonetic }}</span>
                          <span class="{{ $stage->order == 2 ? 'new' : 'old' }} font-monospace d-block">US: {{ $activeWord->us_phonetic }}</span>
                        @endif
                      </div>

                      <!-- Các từ loại & Nghĩa phát triển dưới dạng Cây -->
                      <div class="field mb-2" style="font-size: 13.5px;">
                        <b class="text-secondary small">Parts of Speech &amp; Meanings:</b>
                        <ul class="tree text-start ps-3" style="border-left: 2px solid #e2e8f0; list-style-type: none; margin-top: 5px;">
                          @forelse($groupedByPOS as $pos => $props)
                            @php
                              $isPosNew = $props->contains('status', 'new');
                            @endphp
                            <li class="mb-2 position-relative">
                              <span class="{{ $isPosNew ? 'new' : 'old' }} fw-bold" style="font-size: 11px;">{{ $pos }}</span>
                              <ul class="tree ps-3 mt-1" style="border-left: 1px dashed #cbd5e1; list-style-type: none;">
                                @foreach($props as $prop)
                                  <li class="mb-1">
                                    <span class="{{ $prop->status }}" style="font-size: 11.5px;">{{ $prop->meaning }}</span>
                                  </li>
                                @endforeach
                              </ul>
                            </li>
                          @empty
                            <li class="text-muted small italic">Chưa có thông tin nghĩa của từ ở giai đoạn này.</li>
                          @endforelse
                        </ul>
                      </div>

                      <!-- Hiển thị Ví dụ nâng cao & Chủ đề, Reference từ Giai đoạn 3 trở đi -->
                      @if($stage->order >= 3 && $currentStageProps->isNotEmpty())
                        @php
                          $hasExamples = $currentStageProps->contains(fn ($p) => !empty($p->example_sentence));
                          $hasTopics = $currentStageProps->contains(fn ($p) => !empty($p->topic));
                          $hasRefs = $currentStageProps->contains(fn ($p) => !empty($p->reference));
                        @endphp
                        @if($hasExamples)
                          <div class="field border-top pt-2 mt-2" style="font-size: 13px;">
                            <b class="text-secondary small d-block mb-1">Example (Contextual):</b>
                            @foreach($currentStageProps as $prop)
                              @if($prop->example_sentence)
                                <div class="p-2 mb-2 rounded bg-light border" style="font-size: 11.5px; line-height: 1.4;">
                                  <span class="new d-block mb-1 font-monospace" style="font-size: 11px;">"{{ $prop->example_sentence }}"</span>
                                  <span class="text-muted d-block">👉 {{ $prop->example_translation }}</span>
                                </div>
                              @endif
                            @endforeach
                          </div>
                        @endif

                        @if($hasTopics)
                          <div class="field mb-2" style="font-size: 13px;">
                            <b class="text-secondary small">Topic:</b>
                            <div class="d-flex flex-wrap gap-1 mt-1">
                              @foreach($currentStageProps as $prop)
                                @if($prop->topic)
                                  <span class="new" style="font-size: 10px; padding: 2px 5px;">{{ $prop->topic }}</span>
                                @endif
                              @endforeach
                            </div>
                          </div>
                        @endif

                        @if($hasRefs)
                          <div class="field" style="font-size: 13px;">
                            <b class="text-secondary small">Reference:</b>
                            <div class="d-flex flex-wrap gap-1 mt-1">
                              @foreach($currentStageProps as $prop)
                                @if($prop->reference)
                                  <span class="new" style="font-size: 10px; padding: 2px 5px;">{{ $prop->reference }}</span>
                                @endif
                              @endforeach
                            </div>
                          </div>
                        @endif
                      @endif

                    </div>
                  </div>
                @endforeach
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Cột phải: Sidebar Cố Định (Thống kê & Tiến trình ôn tập) -->
      <aside class="col-12 col-lg-4 col-xl-3">
        <div class="card border-0 shadow-sm p-4 vocab-sticky-sidebar"
             style="border-radius: 16px; background: white; border: 1px solid #e2e8f0 !important; text-align: left; max-height: calc(100vh - 108px); overflow-y: auto;">
          <h5 class="fw-bold text-dark mb-3 pb-2 border-bottom d-flex align-items-center gap-2" style="font-size: 15px;">
            📊 THỐNG KÊ &amp; TIẾN TRÌNH ÔN TẬP
          </h5>

          <!-- Summary Stats Grid (2x2: Số lần ôn, Điểm cao nhất, Thời gian học, Thời gian ôn) -->
          @php
            $sortedReviews = $activeWord->reviews->sortByDesc('created_at')->values();
            $totalReviews = $sortedReviews->count();
            $totalStudyMinutes = (int) $activeWord->studyLogs->sum('study_time_minutes');
            $totalReviewMinutes = (int) $activeWord->studyLogs->sum('review_time_minutes');
            $totalInvestedMinutes = $totalStudyMinutes + $totalReviewMinutes;
            $studyPct = $totalInvestedMinutes > 0 ? round(($totalStudyMinutes / $totalInvestedMinutes) * 100) : 0;
            $reviewPct = $totalInvestedMinutes > 0 ? max(0, 100 - $studyPct) : 0;
            $latestReview = $sortedReviews->first();
            $bestScore = $totalReviews > 0 ? $sortedReviews->max('score') : null;
            $studyGoalPct = $estimatedStudyMinutes > 0 ? min(100, (int) round(($totalStudyMinutes / $estimatedStudyMinutes) * 100)) : 0;
            $studyGoalReached = $totalStudyMinutes >= $estimatedStudyMinutes;
          @endphp

          <!-- Bộ bấm giờ & Tiến độ Thời gian học (Tách biệt hoàn toàn với Ôn tập) -->
          <div class="p-3 rounded-3 mb-3" style="background: #f0f9ff; border: 1px solid #bae6fd;">
            <div class="d-flex justify-content-between align-items-center gap-1 mb-1">
              <span class="fw-bold" style="font-size: 12px; color: #0369a1; letter-spacing: 0.3px;">
                ⏱️ THỜI GIAN HỌC TỪ NÀY
              </span>
              <button type="button"
                      data-bs-toggle="modal"
                      data-bs-target="#editStudyEstimateModal"
                      class="btn btn-sm py-0 px-2"
                      title="Chỉnh thời gian học dự kiến"
                      style="border-radius: 6px; font-size: 11px; background: #ffffff !important; color: #0369a1 !important; border: 1px solid #bae6fd !important;">
                ✏️ Dự kiến
              </button>
            </div>

            <div class="d-flex justify-content-between align-items-baseline mb-1" style="font-size: 12.5px;">
              <span class="text-dark">
                Đã học: <strong class="text-primary">{{ $totalStudyMinutes }}p</strong>
                <span class="text-muted">/ {{ $estimatedStudyMinutes }}p dự kiến</span>
              </span>
              <span class="badge rounded-pill" style="background: {{ $studyGoalReached ? '#dcfce7' : '#dbeafe' }}; color: {{ $studyGoalReached ? '#166534' : '#1d4ed8' }}; font-size: 10.5px;">
                {{ $studyGoalReached ? '✓ Đạt' : ($studyGoalPct . '%') }}
              </span>
            </div>

            <div class="progress mb-2" style="height: 6px; border-radius: 999px; background: #e0f2fe;">
              <div class="progress-bar" role="progressbar"
                   style="width: {{ $studyGoalPct }}%; background: {{ $studyGoalReached ? '#10b981' : '#0284c7' }}; border-radius: 999px;"></div>
            </div>

            <!-- Đồng hồ bấm giờ phiên học -->
            <form id="vocabStudySessionForm" action="{{ route('vocabulary.study-time.log', $activeWord->id) }}" method="POST" class="mt-2 pt-2 border-top" style="border-color: #bae6fd !important;">
              @csrf
              <input type="hidden" name="duration_seconds" id="studySessionSecondsInput" value="0">
              <input type="hidden" name="completed_steps" id="studyCompletedStepsInput" value="0">
              <input type="hidden" name="total_steps" id="studyTotalStepsInput" value="5">
              <input type="hidden" name="study_mode" id="studyModeHiddenInput" value="manual">
              <input type="hidden" name="completed_step_keys" id="studyStepKeysHiddenInput" value="">
              <input type="hidden" name="personal_example" id="studyPersonalExampleHidden" value="">
              <input type="hidden" name="save_example_to_lesson" id="studySaveExampleHidden" value="0">
              <input type="hidden" name="session_details" id="studySessionDetailsHidden" value="">

              <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="small text-muted" style="font-size: 11.5px;">Phiên học hiện tại:</span>
                <span id="vocabStudyTimerDisplay" class="fw-bold font-monospace px-2 py-0 rounded" style="font-size: 14px; background: #ffffff; color: #0f172a; border: 1px solid #cbd5e1;">
                  00:00
                </span>
              </div>
              <div class="d-flex gap-1 mb-2">
                <button type="button"
                        id="vocabStudyStartPauseBtn"
                        class="btn btn-sm fw-semibold flex-grow-1"
                        style="border-radius: 8px; font-size: 12px; background: #0284c7 !important; color: #ffffff !important; border: none !important;">
                  ▶ Bắt đầu học
                </button>
                <button type="submit"
                        id="vocabStudySaveBtn"
                        disabled
                        class="btn btn-sm fw-semibold"
                        title="Lưu thời gian phiên học vào Thời gian học"
                        style="border-radius: 8px; font-size: 12px; background: #10b981 !important; color: #ffffff !important; border: none !important; opacity: 0.5;">
                  💾 Lưu
                </button>
                <button type="button"
                        id="vocabStudyResetBtn"
                        class="btn btn-sm fw-semibold d-none"
                        title="Đặt lại đồng hồ"
                        style="border-radius: 8px; font-size: 12px; background: #ffffff !important; color: #475569 !important; border: 1px solid #cbd5e1 !important;">
                  ↺
                </button>
              </div>

              <!-- Phương án A trigger: Popup Học theo hướng dẫn 5 bước -->
              <button type="button"
                      id="openGuidedStudyModalBtn"
                      data-bs-toggle="modal"
                      data-bs-target="#guidedStudyModal"
                      class="btn btn-sm fw-semibold w-100 d-flex align-items-center justify-content-center gap-1 mb-2"
                      style="border-radius: 8px; font-size: 12px; background: #ffffff !important; color: #1d4ed8 !important; border: 1px solid #93c5fd !important;">
                🧭 Học theo hướng dẫn (5 bước)
              </button>

              <!-- Phương án B: Checklist 5 bước ngay trong Sidebar phải (đồng bộ với Popup) -->
              <div class="pt-2 border-top" style="border-color: #bae6fd !important;">
                <div class="d-flex justify-content-between align-items-center mb-1">
                  <span class="fw-bold" style="font-size: 11px; color: #0369a1;">📋 QUY TRÌNH HỌC 5 BƯỚC</span>
                  <span id="sidebarStudyStepsBadge" class="badge rounded-pill" style="background: #dbeafe; color: #1d4ed8; font-size: 10px;">
                    0/5 bước
                  </span>
                </div>
                <div class="d-flex flex-column gap-1" id="sidebarStudyChecklist">
                  <label class="study-checklist-item mb-0" data-step="1">
                    <input type="checkbox" class="form-check-input mt-0 sidebar-step-checkbox" data-step="1">
                    <span>1. 🎧 Nghe &amp; nhại phát âm</span>
                  </label>
                  <label class="study-checklist-item mb-0" data-step="2">
                    <input type="checkbox" class="form-check-input mt-0 sidebar-step-checkbox" data-step="2">
                    <span>2. 🖼️ Nắm nghĩa &amp; hình ảnh</span>
                  </label>
                  <label class="study-checklist-item mb-0" data-step="3">
                    <input type="checkbox" class="form-check-input mt-0 sidebar-step-checkbox" data-step="3">
                    <span>3. ✍️ Luyện gõ chính tả</span>
                  </label>
                  <label class="study-checklist-item mb-0" data-step="4">
                    <input type="checkbox" class="form-check-input mt-0 sidebar-step-checkbox" data-step="4">
                    <span>4. 💬 Tự đặt câu ví dụ</span>
                  </label>
                  <label class="study-checklist-item mb-0" data-step="5">
                    <input type="checkbox" class="form-check-input mt-0 sidebar-step-checkbox" data-step="5">
                    <span>5. ✅ Gợi nhớ nhanh &amp; lưu</span>
                  </label>
                </div>
              </div>
            </form>
          </div>

          <div class="row g-2 text-center mb-3">
            <div class="col-6">
              <div class="p-2 rounded-3 border" style="background-color: #f8fafc; border-color: #e2e8f0 !important;">
                <span class="text-muted d-block" style="font-size: 11px;">Tổng Số Lần Ôn</span>
                <strong class="text-primary font-monospace" style="font-size: 16.5px;">{{ $totalReviews }} lần</strong>
              </div>
            </div>

            <div class="col-6">
              <div class="p-2 rounded-3 border" style="background-color: #f8fafc; border-color: #e2e8f0 !important;">
                <span class="text-muted d-block" style="font-size: 11px;">Điểm Cao Nhất</span>
                <strong class="font-monospace" style="font-size: 16.5px; color: #059669;">
                  {{ $bestScore !== null ? $bestScore . 'đ' : '—' }}
                </strong>
              </div>
            </div>

            <div class="col-6">
              <div class="p-2 rounded-3 border" style="background-color: #eff6ff; border-color: #bfdbfe !important;">
                <span class="d-block fw-semibold" style="font-size: 11px; color: #1d4ed8;">📘 Thời Gian Học</span>
                <strong class="font-monospace" style="font-size: 16.5px; color: #1e40af;">{{ $totalStudyMinutes }} phút</strong>
              </div>
            </div>

            <div class="col-6">
              <div class="p-2 rounded-3 border" style="background-color: #f5f3ff; border-color: #ddd6fe !important;">
                <span class="d-block fw-semibold" style="font-size: 11px; color: #6d28d9;">🔄 Thời Gian Ôn</span>
                <strong class="font-monospace" style="font-size: 16.5px; color: #5b21b6;">{{ $totalReviewMinutes }} phút</strong>
              </div>
            </div>
          </div>

          @if($totalInvestedMinutes > 0)
            <div class="mb-3 px-1">
              <div class="d-flex justify-content-between align-items-center mb-1" style="font-size: 11.5px;">
                <span class="text-muted">Tổng thời gian đầu tư:</span>
                <strong class="text-dark">{{ $totalInvestedMinutes }} phút</strong>
              </div>
              <div class="progress" style="height: 6px; border-radius: 999px; background: #e2e8f0;">
                <div class="progress-bar" role="progressbar" style="width: {{ $studyPct }}%; background: #2563eb;" title="Thời gian học: {{ $totalStudyMinutes }} phút ({{ $studyPct }}%)"></div>
                <div class="progress-bar" role="progressbar" style="width: {{ $reviewPct }}%; background: #7c3aed;" title="Thời gian ôn: {{ $totalReviewMinutes }} phút ({{ $reviewPct }}%)"></div>
              </div>
            </div>
          @endif

          <!-- Latest Attempt status -->
          @if($latestReview)
            <div class="p-2 rounded mb-3 d-flex justify-content-between align-items-center"
                 style="background-color: {{ $latestReview->passed ? '#eafaf1' : '#fdecea' }}; border: 1px solid {{ $latestReview->passed ? '#c2f5d9' : '#f5c2c2' }}; padding: 8px 12px; border-radius: 10px;">
              <span class="small fw-semibold text-secondary" style="font-size: 12px;">Gần nhất:</span>
              <span class="badge {{ $latestReview->passed ? 'bg-success' : 'bg-danger' }} px-2 py-1" style="font-size: 10px; border-radius: 6px;">
                {{ $latestReview->passed ? 'ĐẠT (' . $latestReview->score . 'đ)' : 'CHƯA ĐẠT (' . $latestReview->score . 'đ)' }}
              </span>
            </div>
          @else
            <div class="p-2 rounded bg-light border text-muted small text-center mb-3" style="padding: 10px; border-radius: 10px;">
              Từ vựng này chưa có lượt ôn tập nào.
            </div>
          @endif

          <!-- 2-Tab History: Lịch sử học & Lịch sử ôn tập -->
          @php
            $studySessionsList = ($activeWord->studySessions ?? collect())->sortByDesc('created_at')->values();
            $studyModeLabels = [
              'guided' => ['label' => '🧭 5 bước', 'bg' => '#eff6ff', 'color' => '#1d4ed8'],
              'quick' => ['label' => '⚡ Học nhanh', 'bg' => '#fef3c7', 'color' => '#b45309'],
              'manual' => ['label' => '⏱️ Tự học', 'bg' => '#f1f5f9', 'color' => '#475569'],
            ];
          @endphp
          <ul class="nav nav-pills nav-fill gap-1 mb-2 p-1 rounded-3" id="vocabSidebarHistoryTabs" role="tablist" style="background: #f1f5f9;">
            <li class="nav-item" role="presentation">
              <button class="nav-link active fw-semibold py-1 px-2"
                      id="tabStudyHistoryBtn"
                      data-bs-toggle="tab"
                      data-bs-target="#tabStudyHistoryPane"
                      type="button"
                      role="tab"
                      style="border-radius: 8px; font-size: 11.5px;">
                📘 Lịch sử học ({{ $studySessionsList->count() }})
              </button>
            </li>
            <li class="nav-item" role="presentation">
              <button class="nav-link fw-semibold py-1 px-2"
                      id="tabReviewHistoryBtn"
                      data-bs-toggle="tab"
                      data-bs-target="#tabReviewHistoryPane"
                      type="button"
                      role="tab"
                      style="border-radius: 8px; font-size: 11.5px;">
                🔄 Ôn ({{ $totalReviews }})
              </button>
            </li>
            <li class="nav-item" role="presentation">
              <button class="nav-link fw-semibold py-1 px-2"
                      id="tabSrsHistoryBtn"
                      data-bs-toggle="tab"
                      data-bs-target="#tabSrsHistoryPane"
                      type="button"
                      role="tab"
                      style="border-radius: 8px; font-size: 11.5px;">
                🧠 SRS ({{ $wordSrsProfile['srs']['total_attempts'] ?? 0 }})
              </button>
            </li>
          </ul>

          <div class="tab-content" id="vocabSidebarHistoryTabContent">
            <!-- Tab 1: Lịch sử các phiên học -->
            <div class="tab-pane fade show active" id="tabStudyHistoryPane" role="tabpanel" aria-labelledby="tabStudyHistoryBtn">
              <div class="overflow-auto pe-1 d-flex flex-column gap-2" style="max-height: 360px;">
                @forelse($studySessionsList as $sess)
                  @php
                    $mMeta = $studyModeLabels[$sess->study_mode] ?? $studyModeLabels['manual'];
                    $sMin = floor($sess->duration_seconds / 60);
                    $sSec = $sess->duration_seconds % 60;
                    $durText = sprintf('%02d:%02d', $sMin, $sSec);
                    $sessPayload = [
                      'date' => $sess->created_at ? $sess->created_at->format('d/m/Y H:i') : '',
                      'duration_text' => $durText,
                      'duration_minutes' => $sess->duration_minutes,
                      'mode_label' => $mMeta['label'],
                      'mode_key' => $sess->study_mode,
                      'completed_steps' => $sess->completed_steps,
                      'total_steps' => $sess->total_steps ?: 5,
                      'step_keys' => $sess->completed_step_keys ?: [],
                      'personal_example' => $sess->personal_example ?: '',
                      'details' => $sess->details ?: [],
                    ];
                  @endphp
                  <div class="p-2 rounded border view-study-session-card"
                       role="button"
                       data-bs-toggle="modal"
                       data-bs-target="#studySessionDetailModal"
                       data-session='@json($sessPayload)'
                       title="Nhấn để xem chi tiết phiên học này"
                       style="font-size: 12px; background: #fafcff; border-color: #dbeafe !important; border-radius: 8px; cursor: pointer; transition: all 0.15s;">
                    <div class="d-flex justify-content-between align-items-center gap-1 mb-1">
                      <span class="text-dark fw-bold" style="font-size: 11.5px;">
                        {{ $sess->created_at ? $sess->created_at->format('d/m/Y H:i') : '' }}
                      </span>
                      <div class="d-flex align-items-center gap-1">
                        <span class="badge rounded-pill fw-semibold" style="background: #dcfce7; color: #166534; font-size: 10.5px;">
                          +{{ $sess->duration_minutes }}p
                        </span>
                        <span class="btn btn-sm p-0 d-inline-flex align-items-center justify-content-center"
                              style="border-radius: 5px; width: 22px; height: 22px; font-size: 10.5px; background: #eff6ff !important; color: #1d4ed8 !important; border: 1px solid #bfdbfe !important;">
                          🔍
                        </span>
                      </div>
                    </div>
                    <div class="d-flex align-items-center gap-1 flex-wrap mb-1">
                      <span class="badge rounded-pill" style="background: {{ $mMeta['bg'] }}; color: {{ $mMeta['color'] }}; font-size: 10px;">
                        {{ $mMeta['label'] }}
                      </span>
                      @if($sess->completed_steps > 0)
                        <span class="badge rounded-pill" style="background: #f0fdf4; color: #15803d; border: 1px solid #bbf7d0; font-size: 10px;">
                          ✓ {{ $sess->completed_steps }}/{{ $sess->total_steps ?: 5 }} bước
                        </span>
                      @endif
                      <span class="text-muted" style="font-size: 10.5px;">⏱️ {{ $durText }}</span>
                    </div>
                    @if($sess->personal_example)
                      <div class="mt-1 pt-1 border-top text-muted text-truncate" style="font-size: 11px; line-height: 1.35;">
                        💬 <em>"{{ $sess->personal_example }}"</em>
                      </div>
                    @endif
                  </div>
                @empty
                  <div class="text-muted small italic text-center py-4">
                    Chưa có lịch sử phiên học nào. Hãy bấm <strong>▶ Bắt đầu học</strong> hoặc <strong>🧭 Học theo hướng dẫn</strong>!
                  </div>
                @endforelse
              </div>
            </div>

            <!-- Tab 2: Lịch sử các lần ôn tập -->
            <div class="tab-pane fade" id="tabReviewHistoryPane" role="tabpanel" aria-labelledby="tabReviewHistoryBtn">
              <div class="overflow-auto pe-1 d-flex flex-column gap-2" style="max-height: 360px;">
                @forelse($sortedReviews as $rev)
                  <div class="p-2 rounded border d-flex justify-content-between align-items-center"
                       style="font-size: 12.5px; background: #fafbfc; border-color: #e2e8f0; border-radius: 8px; padding: 10px;">
                    <div style="text-align: left;">
                      <span class="text-dark fw-bold d-block" style="font-size: 12px;">
                        {{ $rev->created_at->format('d/m/Y H:i') }}
                      </span>
                      <span class="text-muted small" style="font-size: 11px;">Thời gian: {{ $rev->duration_seconds }}s</span>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                      <span class="badge {{ $rev->passed ? 'bg-success' : 'bg-danger' }} font-monospace" style="font-size: 11px; min-width: 40px; text-align: center; padding: 4px 6px;">
                        {{ $rev->score }}đ
                      </span>
                      <a href="{{ route('vocabulary.reviews.show', $rev->id) }}" class="btn btn-sm btn-outline-primary p-1 d-flex align-items-center justify-content-center" title="Xem chi tiết bài làm" style="border-radius: 5px; width: 24px; height: 24px; font-size: 11px; padding: 0 !important;">
                        🔍
                      </a>
                    </div>
                  </div>
                @empty
                  <div class="text-muted small italic text-center py-4">Chưa có lịch sử làm bài ôn tập.</div>
                @endforelse
              </div>
            </div>

            <!-- Tab 3: Timeline & Spaced Repetition (Ôn theo Phiên GĐ 1) -->
            @php
              $srsInfo = $wordSrsProfile['srs'] ?? ['box' => 0, 'box_label' => 'Chưa ôn', 'streak' => 0, 'total_attempts' => 0, 'correct_attempts' => 0, 'accuracy_pct' => 0, 'avg_seconds' => 0, 'is_due' => false, 'next_interval_days' => 1, 'next_review_date_short' => null, 'next_review_text' => 'Chưa bắt đầu'];
              $srsTimeline = $wordSrsProfile['progression'] ?? [];
              $srsBox = (int) ($srsInfo['box'] ?? 0);
              $srsBoxColors = [
                1 => '#ef4444',
                2 => '#f97316',
                3 => '#3b82f6',
                4 => '#22c55e',
                5 => '#9333ea',
              ];
            @endphp
            <div class="tab-pane fade" id="tabSrsHistoryPane" role="tabpanel" aria-labelledby="tabSrsHistoryBtn">
              <!-- Memory Strength 5-Box Meter -->
              <div class="p-2 px-3 rounded-3 mb-3 border" style="background: linear-gradient(135deg, #faf5ff 0%, #eff6ff 100%); border-color: #ddd6fe !important; font-size: 11.5px;">
                <div class="d-flex justify-content-between align-items-center mb-1">
                  <strong style="color: #6d28d9; font-size: 12px;">{{ $srsInfo['box_label'] }}</strong>
                  <span class="badge rounded-pill" style="background: {{ $srsInfo['is_due'] ? '#fee2e2' : '#dcfce7' }}; color: {{ $srsInfo['is_due'] ? '#b91c1c' : '#166534' }}; font-size: 10px;">
                    {{ $srsInfo['next_review_text'] }}
                  </span>
                </div>
                <!-- 5-Box Progress Segments -->
                <div class="d-flex gap-1 my-2" title="Cấp độ ghi nhớ Box 1 (1n) → Box 2 (3n) → Box 3 (7n) → Box 4 (14n) → Box 5 (30n)">
                  @foreach([1 => '1n', 2 => '3n', 3 => '7n', 4 => '14n', 5 => '30n'] as $bNum => $bCycle)
                    @php $filled = $srsBox >= $bNum; @endphp
                    <div class="flex-fill text-center">
                      <div style="height: 6px; border-radius: 99px; background: {{ $filled ? $srsBoxColors[$bNum] : '#e2e8f0' }};"></div>
                      <div style="font-size: 9.5px; margin-top: 2px; color: {{ $filled ? '#334155' : '#94a3b8' }}; font-weight: {{ $srsBox === $bNum ? '700' : '500' }};">{{ $bCycle }}</div>
                    </div>
                  @endforeach
                </div>
                <div class="text-muted d-flex justify-content-between" style="font-size: 11px;">
                  <span>Đúng: <strong class="text-dark">{{ $srsInfo['correct_attempts'] }}/{{ $srsInfo['total_attempts'] }}</strong> ({{ $srsInfo['accuracy_pct'] }}%)</span>
                  <span>TB: <strong class="text-dark">{{ $srsInfo['avg_seconds'] > 0 ? $srsInfo['avg_seconds'] . 's' : '—' }}</strong></span>
                </div>
              </div>

              <!-- Visual Vertical Spaced-Repetition Timeline -->
              <div class="overflow-auto pe-1" style="max-height: 330px;">
                @if(empty($srsTimeline))
                  <div class="text-muted small italic text-center py-3">
                    Từ này chưa có mốc ôn Spaced Repetition nào.
                  </div>
                @else
                  <div class="position-relative ps-3 ms-2" style="border-left: 2px solid #cbd5e1;">
                    @foreach($srsTimeline as $tIdx => $att)
                      @if($tIdx > 0)
                        @php
                          $gapStyle = match ($att['spacing_status'] ?? 'on_track') {
                              'overdue' => 'background: #fef2f2; color: #b91c1c; border-color: #fca5a5;',
                              'early' => 'background: #fffbeb; color: #b45309; border-color: #fcd34d;',
                              default => 'background: #eff6ff; color: #1d4ed8; border-color: #bfdbfe;',
                          };
                        @endphp
                        <!-- Interval Spacing Connector Badge -->
                        <div class="my-2 position-relative">
                          <span class="badge rounded-pill border fw-semibold"
                                style="font-size: 10px; padding: 2px 8px !important; {{ $gapStyle }}">
                            ⏱ Cách {{ $att['gap_label'] }}
                          </span>
                        </div>
                      @endif

                      @php
                        $dotColor = $att['is_ok'] ? '#16a34a' : '#dc2626';
                        $bCol = $srsBoxColors[$att['box_after']] ?? '#64748b';
                      @endphp
                      <div class="position-relative mb-2">
                        <!-- Timeline Node Dot -->
                        <span class="position-absolute rounded-circle border border-2 border-white shadow-sm"
                              style="width: 12px; height: 12px; background: {{ $dotColor }}; left: -23px; top: 10px;"></span>

                        <a href="{{ $att['summary_url'] }}" class="d-block p-2 rounded-3 border text-decoration-none"
                           style="background: #ffffff; border-color: {{ $att['is_ok'] ? '#bbf7d0' : '#fecaca' }} !important; font-size: 11.5px;">
                          <div class="d-flex justify-content-between align-items-center">
                            <span class="fw-bold text-dark">L{{ $att['attempt_no'] }} • {{ $att['round_label'] }}</span>
                            <span class="badge rounded-pill" style="background: {{ $bCol }}18; color: {{ $bCol }}; border: 1px solid {{ $bCol }}55; font-size: 10px;">
                              {{ $att['is_ok'] ? '✓' : '✗' }} Box {{ $att['box_after'] }}
                            </span>
                          </div>
                          <div class="d-flex justify-content-between text-muted mt-1" style="font-size: 10.5px;">
                            <span>📅 {{ $att['date_full'] }}</span>
                            <span>⏱ {{ $att['time_spent_seconds'] }}s</span>
                          </div>
                          @if(!empty($att['typed_word']))
                            <div class="mt-1 font-monospace {{ $att['is_ok'] ? 'text-success' : 'text-danger' }}" style="font-size: 10.5px;">
                              Gõ: "{{ $att['typed_word'] }}"
                            </div>
                          @endif
                        </a>
                      </div>
                    @endforeach

                    <!-- Future Scheduled Spaced-Repetition Node -->
                    <div class="my-2">
                      <span class="badge rounded-pill border fw-semibold"
                            style="font-size: 10px; padding: 2px 8px !important; background: #faf5ff; color: #7e22ce; border-color: #d8b4fe;">
                        🔮 Lặp lại sau +{{ $srsInfo['next_interval_days'] ?? 1 }} ngày
                      </span>
                    </div>
                    <div class="position-relative pb-1">
                      <span class="position-absolute rounded-circle bg-white"
                            style="width: 12px; height: 12px; border: 2px dashed #9333ea; left: -23px; top: 8px;"></span>
                      <div class="p-2 rounded-3" style="background: #faf5ff; border: 1px dashed #c084fc; font-size: 11px;">
                        <div class="fw-bold" style="color: #7e22ce;">
                          L{{ count($srsTimeline) + 1 }} • Dự kiến {{ $srsInfo['next_review_date_short'] ?? 'Hôm nay' }}
                        </div>
                        <div class="text-muted" style="font-size: 10.5px;">
                          {{ $srsInfo['is_due'] ? '🔴 Đã đến hạn ôn ngay hôm nay' : 'Mục tiêu lên Box ' . min(5, $srsBox + 1) . ' (' . $srsInfo['next_review_text'] . ')' }}
                        </div>
                      </div>
                    </div>
                  </div>
                @endif
              </div>

              <div class="mt-2 d-flex flex-column gap-1">
                @if(!empty($srsTimeline))
                  <button type="button" class="btn btn-sm fw-semibold w-100"
                          data-bs-toggle="modal" data-bs-target="#srsFullTimelineModal"
                          style="border-radius: 8px; padding: 5px 10px !important; font-size: 11.5px; background: #faf5ff !important; color: #7e22ce !important; border: 1px solid #d8b4fe !important;">
                    📈 Xem Biểu đồ & Timeline ngang
                  </button>
                @endif
                <a href="{{ route('vocabulary.sessions.master-review', ['q' => $activeWord->word]) }}"
                   class="text-center small fw-semibold text-decoration-none mt-1" style="color: #2563eb; font-size: 11.5px;">
                  🧠 Mở trong Bảng Tổng Ôn (SRS) →
                </a>
              </div>
            </div>
          </div>
        </div>
      </aside>
    </div>
  </div>

  <!-- Modal: Biểu đồ Đường cong & Timeline Spaced Repetition ngang cho từ này -->
  @if(!empty($srsTimeline))
    <div class="modal fade" id="srsFullTimelineModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 18px; overflow: hidden;">
          <div class="modal-header border-bottom px-4 py-3" style="background: #f8fafc;">
            <div>
              <h5 class="modal-title fw-bold text-dark mb-0" style="font-size: 17px;">
                📈 Timeline & Đường cong Spaced Repetition: "{{ $activeWord->word }}"
              </h5>
              <div class="small text-muted">
                Chu kỳ giãn cách trí nhớ chuẩn: <strong>1 ngày → 3 ngày → 7 ngày → 14 ngày → 30 ngày</strong>
              </div>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body p-4">
            @php
              $ptCount = count($srsTimeline) + 1;
              $svgW = max(560, $ptCount * 135);
              $svgH = 195;
              $padX = 55;
              $stepX = $ptCount > 1 ? ($svgW - $padX * 2) / ($ptCount - 1) : 0;
              $boxY = fn ($b) => 155 - (($b - 1) * 28);
            @endphp
            <div class="p-3 rounded-4 border mb-4 overflow-auto" style="background: #ffffff;">
              <svg width="{{ $svgW }}" height="{{ $svgH }}" viewBox="0 0 {{ $svgW }} {{ $svgH }}" style="display: block; margin: 0 auto;">
                @foreach([1, 2, 3, 4, 5] as $gBox)
                  @php $gy = $boxY($gBox); @endphp
                  <line x1="36" y1="{{ $gy }}" x2="{{ $svgW - 20 }}" y2="{{ $gy }}" stroke="#e2e8f0" stroke-dasharray="4 4" />
                  <text x="6" y="{{ $gy + 4 }}" font-size="10" fill="#94a3b8" font-weight="600">B{{ $gBox }}</text>
                @endforeach

                @for($i = 0; $i < count($srsTimeline); $i++)
                  @php
                    $x1 = $padX + ($i * $stepX);
                    $y1 = $boxY($srsTimeline[$i]['box_after']);
                    $isLast = ($i === count($srsTimeline) - 1);
                    $x2 = $padX + (($i + 1) * $stepX);
                    $y2 = $isLast ? $boxY(min(5, $srsBox + 1)) : $boxY($srsTimeline[$i + 1]['box_after']);
                    $midX = ($x1 + $x2) / 2;
                    $midY = ($y1 + $y2) / 2;
                    $lbl = $isLast ? ('+' . ($srsInfo['next_interval_days'] ?? 1) . ' ngày') : $srsTimeline[$i + 1]['gap_label'];
                  @endphp
                  <line x1="{{ $x1 }}" y1="{{ $y1 }}" x2="{{ $x2 }}" y2="{{ $y2 }}"
                        stroke="{{ $isLast ? '#a855f7' : '#2563eb' }}"
                        stroke-width="2.5"
                        {{ $isLast ? 'stroke-dasharray="6 4"' : '' }} />
                  <rect x="{{ $midX - 30 }}" y="{{ $midY - 12 }}" width="60" height="18" rx="9"
                        fill="{{ $isLast ? '#faf5ff' : '#eff6ff' }}" stroke="{{ $isLast ? '#c084fc' : '#93c5fd' }}" />
                  <text x="{{ $midX }}" y="{{ $midY + 1 }}" text-anchor="middle" font-size="9.5" font-weight="700"
                        fill="{{ $isLast ? '#7e22ce' : '#1d4ed8' }}">{{ $lbl }}</text>
                @endfor

                @foreach($srsTimeline as $i => $att)
                  @php
                    $cx = $padX + ($i * $stepX);
                    $cy = $boxY($att['box_after']);
                    $col = $att['is_ok'] ? '#16a34a' : '#dc2626';
                  @endphp
                  <circle cx="{{ $cx }}" cy="{{ $cy }}" r="9" fill="{{ $col }}" stroke="#ffffff" stroke-width="2.5" />
                  <text x="{{ $cx }}" y="{{ $cy + 3.5 }}" text-anchor="middle" font-size="9" font-weight="700" fill="#ffffff">{{ $att['is_ok'] ? '✓' : '✗' }}</text>
                  <text x="{{ $cx }}" y="180" text-anchor="middle" font-size="10.5" font-weight="700" fill="#334155">L{{ $att['attempt_no'] }} ({{ $att['date_short'] }})</text>
                @endforeach

                @php
                  $fx = $padX + (count($srsTimeline) * $stepX);
                  $fy = $boxY(min(5, $srsBox + 1));
                @endphp
                <circle cx="{{ $fx }}" cy="{{ $fy }}" r="9" fill="#faf5ff" stroke="#9333ea" stroke-width="2.5" stroke-dasharray="3 2" />
                <text x="{{ $fx }}" y="{{ $fy + 3.5 }}" text-anchor="middle" font-size="9" font-weight="700" fill="#7e22ce">?</text>
                <text x="{{ $fx }}" y="180" text-anchor="middle" font-size="10.5" font-weight="700" fill="#7e22ce">Dự kiến ({{ $srsInfo['next_review_date_short'] ?? 'Nay' }})</text>
              </svg>
            </div>

            <div class="table-responsive">
              <table class="table table-sm table-hover align-middle mb-0" style="font-size: 12.5px;">
                <thead>
                  <tr>
                    <th class="text-center">Lần</th>
                    <th>Thời điểm & Phiên</th>
                    <th class="text-center">Khoảng cách lặp lại</th>
                    <th>Từ đã gõ</th>
                    <th class="text-center">Tốc độ</th>
                    <th class="text-center">Kết quả & Box</th>
                  </tr>
                </thead>
                <tbody>
                  @foreach($srsTimeline as $att)
                    <tr>
                      <td class="text-center fw-bold">L{{ $att['attempt_no'] }}</td>
                      <td>
                        <div class="fw-semibold text-dark">{{ $att['date_full'] }}</div>
                        <a href="{{ $att['summary_url'] }}" class="small text-decoration-none">{{ $att['session_title'] }}</a>
                      </td>
                      <td class="text-center">
                        <span class="badge rounded-pill" style="background: #eff6ff; color: #1d4ed8;">{{ $att['gap_label'] }}</span>
                      </td>
                      <td class="font-monospace {{ $att['is_ok'] ? 'text-success' : 'text-danger' }}">{{ $att['typed_word'] ?: '—' }}</td>
                      <td class="text-center font-monospace">{{ $att['time_spent_seconds'] }}s</td>
                      <td class="text-center">
                        <span class="badge" style="background: {{ $att['is_ok'] ? '#dcfce7' : '#fee2e2' }}; color: {{ $att['is_ok'] ? '#166534' : '#991b1b' }};">
                          {{ $att['is_ok'] ? '✅ Đúng' : '❌ Sai' }} • Box {{ $att['box_after'] }}
                        </span>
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
  @endif

  <!-- Modal: Kho âm thanh & Thêm âm thanh phát âm -->
  @php
    $defaultOpenAddTab = $savedAudios->isEmpty() || $errors->any();
  @endphp
  <div class="modal fade" id="addVocabAudioModal" tabindex="-1" aria-labelledby="addVocabAudioModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
      <div class="modal-content border-0 shadow-lg" style="border-radius: 18px; overflow: hidden;">
        <div class="modal-header border-bottom px-4 py-3" style="background: #f8fafc;">
          <div>
            <h5 class="modal-title fw-bold text-dark mb-0" id="addVocabAudioModalLabel" style="font-size: 17px;">
              🎧 Kho âm thanh: "{{ $activeWord->word }}"
            </h5>
            <small class="text-muted">Lưu trữ &amp; nghe nhiều giọng đọc khác nhau (Anh-Mỹ, Anh-Anh, Úc, Ấn Độ, đồng nghiệp, khách hàng...)</small>
          </div>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>

        <!-- Tabs chuyển đổi Danh sách / Thêm mới -->
        <div class="px-4 pt-3 pb-2 border-bottom bg-white">
          <ul class="nav nav-pills gap-2" id="vocabAudioModalTabs" role="tablist">
            <li class="nav-item" role="presentation">
              <button class="nav-link fw-semibold py-2 px-3 {{ !$defaultOpenAddTab ? 'active' : '' }}"
                      id="audioModalTabListBtn"
                      data-bs-toggle="tab"
                      data-bs-target="#audioModalTabList"
                      type="button"
                      role="tab"
                      aria-controls="audioModalTabList"
                      aria-selected="{{ !$defaultOpenAddTab ? 'true' : 'false' }}"
                      style="border-radius: 10px; font-size: 13.5px;">
                📋 Đã lưu ({{ $savedAudios->count() }})
              </button>
            </li>
            <li class="nav-item" role="presentation">
              <button class="nav-link fw-semibold py-2 px-3 {{ $defaultOpenAddTab ? 'active' : '' }}"
                      id="audioModalTabAddBtn"
                      data-bs-toggle="tab"
                      data-bs-target="#audioModalTabAdd"
                      type="button"
                      role="tab"
                      aria-controls="audioModalTabAdd"
                      aria-selected="{{ $defaultOpenAddTab ? 'true' : 'false' }}"
                      style="border-radius: 10px; font-size: 13.5px;">
                ➕ Thêm âm thanh
              </button>
            </li>
          </ul>
        </div>

        <div class="modal-body px-4 py-3">
          <div class="tab-content" id="vocabAudioModalTabContent">

            <!-- TAB 1: DANH SÁCH ÂM THANH ĐÃ LƯU -->
            <div class="tab-pane fade {{ !$defaultOpenAddTab ? 'show active' : '' }}"
                 id="audioModalTabList"
                 role="tabpanel"
                 aria-labelledby="audioModalTabListBtn">
              @if($savedAudios->isEmpty())
                <div class="text-center py-4 px-3 rounded-4" style="background: #f8fafc; border: 1px dashed #cbd5e1;">
                  <div style="font-size: 32px;" class="mb-1">🎙️</div>
                  <div class="fw-semibold text-dark mb-1" style="font-size: 14.5px;">Chưa có bản âm thanh nào được lưu</div>
                  <p class="text-muted small mb-3">
                    Chuyển sang tab <strong>➕ Thêm âm thanh</strong> để tải file, ghi âm trực tiếp hoặc dán URL.
                  </p>
                  <button type="button"
                          id="switchToAddAudioTabBtn"
                          class="btn btn-sm btn-primary fw-semibold px-3"
                          style="border-radius: 8px;">
                    ➕ Thêm âm thanh ngay
                  </button>
                </div>
              @else
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                  <span class="small text-muted fw-semibold">
                    Tổng cộng {{ $savedAudios->count() }} bản âm thanh đã lưu
                  </span>
                  <div class="d-flex align-items-center gap-2">
                    <select id="vocabAudioPlaybackRate"
                            class="form-select form-select-sm"
                            title="Tốc độ phát âm thanh"
                            style="width: auto; border-radius: 8px; font-size: 12.5px; border-color: #cbd5e1;">
                      <option value="0.75">0.75x Chậm</option>
                      <option value="1" selected>1.0x Chuẩn</option>
                      <option value="1.25">1.25x Nhanh</option>
                    </select>
                    <button type="button"
                            id="playAllVocabAudiosBtn"
                            class="btn btn-sm btn-outline-primary fw-semibold d-inline-flex align-items-center gap-1"
                            style="border-radius: 8px; font-size: 12.5px;">
                      ▶ Nghe lần lượt
                    </button>
                  </div>
                </div>

                <div class="row g-3" id="vocabAudioGrid">
                  @foreach($savedAudios as $audio)
                    @php
                      $accentKey = $audio->accent && isset($accentLabels[$audio->accent]) ? $audio->accent : ($audio->accent ? 'Other' : null);
                      $accentMeta = $accentKey ? $accentLabels[$accentKey] : null;
                      $accentDisplay = $audio->accent && isset($accentLabels[$audio->accent])
                        ? $accentLabels[$audio->accent]['name']
                        : ($audio->accent ?: null);
                    @endphp
                    <div class="col-12 col-md-6">
                      <div class="vocab-audio-card p-3 h-100 d-flex flex-column justify-content-between gap-2"
                           data-audio-card-id="{{ $audio->id }}"
                           data-audio-url="{{ $audio->playable_url }}">
                        <div class="d-flex align-items-start gap-3">
                          <button type="button"
                                  class="vocab-audio-play-btn"
                                  data-audio-id="{{ $audio->id }}"
                                  data-audio-url="{{ $audio->playable_url }}"
                                  title="Nghe bản âm thanh này">
                            ▶
                          </button>
                          <div style="min-width: 0; flex: 1;">
                            <div class="d-flex align-items-center gap-1 flex-wrap mb-1">
                              <span class="fw-bold text-dark text-truncate" style="font-size: 14.5px;" title="{{ $audio->label }}">
                                {{ $audio->label }}
                              </span>
                              @if($audio->is_default)
                                <span class="badge rounded-pill" style="background: #fef3c7; color: #b45309; font-size: 10.5px; padding: 3px 7px;">
                                  ★ Mặc định
                                </span>
                              @endif
                            </div>

                            <div class="d-flex align-items-center gap-1 flex-wrap mb-1">
                              @if($accentDisplay && $accentMeta)
                                <span class="badge rounded-pill fw-semibold"
                                      style="background: {{ $accentMeta['bg'] }}; color: {{ $accentMeta['color'] }}; font-size: 11px; padding: 3px 8px;">
                                  {{ $accentDisplay }}
                                </span>
                              @endif
                              @if($audio->speaker_gender && isset($genderLabels[$audio->speaker_gender]))
                                <span class="badge rounded-pill" style="background: #f1f5f9; color: #334155; font-size: 11px; padding: 3px 8px;">
                                  {{ $genderLabels[$audio->speaker_gender] }}
                                </span>
                              @endif
                              <span class="badge rounded-pill" style="background: #f8fafc; color: #64748b; border: 1px solid #e2e8f0; font-size: 10.5px; padding: 2px 7px;">
                                {{ $sourceLabels[$audio->source_type] ?? '📁 Audio' }}
                              </span>
                            </div>

                            @if($audio->note)
                              <p class="text-muted small mb-0 mt-1" style="font-size: 12.5px; line-height: 1.4;">
                                💬 {{ $audio->note }}
                              </p>
                            @endif
                          </div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center pt-2 mt-1 border-top">
                          <small class="text-muted" style="font-size: 11px;">
                            {{ $audio->created_at ? $audio->created_at->format('d/m/Y H:i') : '' }}
                          </small>
                          <div class="d-flex align-items-center gap-1">
                            @if(!$audio->is_default)
                              <form action="{{ route('vocabulary.audios.default', [$activeWord->id, $audio->id]) }}" method="POST" class="d-inline">
                                @csrf
                                <button type="submit"
                                        class="btn btn-sm py-0 px-2"
                                        title="Đặt làm âm thanh mặc định"
                                        style="border-radius: 6px; font-size: 11.5px; background: #fffbeb !important; color: #b45309 !important; border: 1px solid #fde68a !important;">
                                  ★ Mặc định
                                </button>
                              </form>
                            @endif
                            <button type="button"
                                    class="btn btn-sm py-0 px-2 edit-vocab-audio-btn"
                                    title="Sửa thông tin âm thanh"
                                    data-bs-dismiss="modal"
                                    data-bs-toggle="modal"
                                    data-bs-target="#editVocabAudioModal"
                                    data-action="{{ route('vocabulary.audios.update', [$activeWord->id, $audio->id]) }}"
                                    data-label="{{ $audio->label }}"
                                    data-accent="{{ $audio->accent ?? '' }}"
                                    data-gender="{{ $audio->speaker_gender ?? '' }}"
                                    data-note="{{ $audio->note ?? '' }}"
                                    data-default="{{ $audio->is_default ? '1' : '0' }}"
                                    data-source-type="{{ $audio->source_type }}"
                                    data-audio-url="{{ $audio->audio_url ?? '' }}"
                                    style="border-radius: 6px; font-size: 11.5px; background: #f8fafc !important; color: #334155 !important; border: 1px solid #cbd5e1 !important;">
                              ✏️
                            </button>
                            <form action="{{ route('vocabulary.audios.destroy', [$activeWord->id, $audio->id]) }}"
                                  method="POST"
                                  class="d-inline"
                                  onsubmit="return confirm('Bạn có chắc muốn xóa bản âm thanh \"{{ addslashes($audio->label) }}\"?');">
                              @csrf
                              @method('DELETE')
                              <button type="submit"
                                      class="btn btn-sm py-0 px-2"
                                      title="Xóa bản âm thanh"
                                      style="border-radius: 6px; font-size: 11.5px; background: #fef2f2 !important; color: #dc2626 !important; border: 1px solid #fecaca !important;">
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

            <!-- TAB 2: FORM THÊM ÂM THANH MỚI -->
            <div class="tab-pane fade {{ $defaultOpenAddTab ? 'show active' : '' }}"
                 id="audioModalTabAdd"
                 role="tabpanel"
                 aria-labelledby="audioModalTabAddBtn">
              <form id="addVocabAudioForm" action="{{ route('vocabulary.audios.store', $activeWord->id) }}" method="POST" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="source_type" id="audioSourceTypeInput" value="upload">

                <!-- Chọn phương thức thêm -->
                <div class="mb-3">
                  <label class="form-label fw-semibold small text-dark mb-2">Chọn nguồn âm thanh</label>
                  <div class="row g-2">
                    <div class="col-4">
                      <div class="audio-source-pill active" data-source="upload">📁 Tải file</div>
                    </div>
                    <div class="col-4">
                      <div class="audio-source-pill" data-source="record">🎙️ Ghi âm</div>
                    </div>
                    <div class="col-4">
                      <div class="audio-source-pill" data-source="url">🔗 Link URL</div>
                    </div>
                  </div>
                </div>

                <!-- Panel 1: Tải file lên -->
                <div id="audioPanelUpload" class="mb-3 p-3 rounded-3" style="background: #f8fafc; border: 1px solid #e2e8f0;">
                  <label for="vocabAudioFileInput" class="form-label fw-semibold small text-dark mb-1">
                    Chọn tệp âm thanh <span class="text-danger">*</span>
                  </label>
                  <input type="file"
                         class="form-control form-control-sm"
                         id="vocabAudioFileInput"
                         name="audio_file"
                         accept="audio/*,.mp3,.wav,.m4a,.ogg,.webm,.aac"
                         style="border-radius: 8px;">
                  <div class="form-text small">Hỗ trợ MP3, WAV, M4A, OGG, WEBM, AAC (tối đa 15MB).</div>
                  <audio id="uploadAudioPreview" controls class="w-100 mt-2 d-none" style="height: 36px;"></audio>
                </div>

                <!-- Panel 2: Ghi âm trực tiếp -->
                <div id="audioPanelRecord" class="mb-3 p-3 rounded-3 d-none" style="background: #f8fafc; border: 1px solid #e2e8f0;">
                  <div class="d-flex align-items-center justify-content-between gap-2 flex-wrap mb-2">
                    <div class="d-flex align-items-center gap-2">
                      <button type="button" id="startRecordAudioBtn" class="btn btn-sm btn-danger fw-semibold px-3" style="border-radius: 8px;">
                        🔴 Bắt đầu ghi âm
                      </button>
                      <button type="button" id="stopRecordAudioBtn" class="btn btn-sm btn-dark fw-semibold px-3 d-none" style="border-radius: 8px;">
                        ⏹ Dừng ghi âm
                      </button>
                    </div>
                    <span id="recordStatusBadge" class="small fw-semibold text-muted">Sẵn sàng ghi âm</span>
                  </div>
                  <audio id="recordedAudioPreview" controls class="w-100 mt-2 d-none" style="height: 36px;"></audio>
                  <div class="form-text small mt-1">Trình duyệt sẽ xin quyền truy cập micro ở lần đầu sử dụng.</div>
                </div>

                <!-- Panel 3: Link URL -->
                <div id="audioPanelUrl" class="mb-3 p-3 rounded-3 d-none" style="background: #f8fafc; border: 1px solid #e2e8f0;">
                  <label for="vocabAudioUrlInput" class="form-label fw-semibold small text-dark mb-1">
                    Đường dẫn URL file âm thanh <span class="text-danger">*</span>
                  </label>
                  <input type="url"
                         class="form-control form-control-sm"
                         id="vocabAudioUrlInput"
                         name="audio_url"
                         placeholder="https://.../pronunciation.mp3"
                         style="border-radius: 8px;">
                  <div class="form-text small">Dán link trực tiếp đến tệp `.mp3`, `.wav`, `.ogg`...</div>
                </div>

                <!-- Nhãn / Người nói -->
                <div class="mb-3">
                  <label for="vocabAudioLabelInput" class="form-label fw-semibold small text-dark mb-1">
                    Nhãn / Tên người nói <span class="text-danger">*</span>
                  </label>
                  <input type="text"
                         class="form-control form-control-sm"
                         id="vocabAudioLabelInput"
                         name="label"
                         required
                         maxlength="120"
                         placeholder="VD: Giọng Mỹ chuẩn, Khách hàng Ấn Độ, Sếp John, Nữ nói nhanh..."
                         style="border-radius: 8px; padding: 8px 10px;">
                </div>

                <!-- Accent & Giới tính -->
                <div class="row g-2 mb-3">
                  <div class="col-7">
                    <label for="vocabAudioAccentInput" class="form-label fw-semibold small text-dark mb-1">
                      Giọng (Accent)
                    </label>
                    <select id="vocabAudioAccentInput" name="accent" class="form-select form-select-sm" style="border-radius: 8px; padding: 8px 10px;">
                      <option value="">-- Chọn giọng --</option>
                      <option value="US">US · Anh Mỹ</option>
                      <option value="UK">UK · Anh Anh</option>
                      <option value="AU">AU · Anh Úc</option>
                      <option value="IN">IN · Anh Ấn Độ</option>
                      <option value="SG">SG · Anh Singapore</option>
                      <option value="CA">CA · Anh Canada</option>
                      <option value="EU">EU · Giọng Châu Âu</option>
                      <option value="AS">AS · Giọng Châu Á</option>
                      <option value="Other">Khác</option>
                    </select>
                  </div>
                  <div class="col-5">
                    <label for="vocabAudioGenderInput" class="form-label fw-semibold small text-dark mb-1">
                      Giới tính giọng
                    </label>
                    <select id="vocabAudioGenderInput" name="speaker_gender" class="form-select form-select-sm" style="border-radius: 8px; padding: 8px 10px;">
                      <option value="">Không chọn</option>
                      <option value="male">♂ Nam</option>
                      <option value="female">♀ Nữ</option>
                      <option value="other">Khác</option>
                    </select>
                  </div>
                </div>

                <!-- Ghi chú đặc điểm phát âm -->
                <div class="mb-3">
                  <label for="vocabAudioNoteInput" class="form-label fw-semibold small text-dark mb-1">
                    Ghi chú đặc điểm phát âm
                  </label>
                  <textarea id="vocabAudioNoteInput"
                            name="note"
                            rows="2"
                            maxlength="500"
                            class="form-control form-control-sm"
                            placeholder="VD: Nuốt âm /t/ cuối, nói rất nhanh trong cuộc họp, nhấn mạnh âm 2..."
                            style="border-radius: 8px;"></textarea>
                </div>

                <!-- Mặc định -->
                <div class="form-check mb-3">
                  <input class="form-check-input" type="checkbox" value="1" id="vocabAudioDefaultCheck" name="is_default">
                  <label class="form-check-label small fw-semibold text-dark" for="vocabAudioDefaultCheck">
                    Đặt làm âm thanh mặc định (phát khi bấm nút "🔊 Phát âm" ở đầu trang)
                  </label>
                </div>

                <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                  <button type="button" class="btn btn-sm fw-semibold px-3" data-bs-dismiss="modal" style="border-radius: 8px; background: #f1f5f9 !important; color: #334155 !important; border: 1px solid #cbd5e1 !important;">Hủy</button>
                  <button type="submit" id="submitVocabAudioBtn" class="btn btn-sm btn-primary fw-semibold px-4" style="border-radius: 8px;">
                    💾 Lưu âm thanh
                  </button>
                </div>
              </form>
            </div>

          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Modal: Sửa thông tin âm thanh -->
  <div class="modal fade" id="editVocabAudioModal" tabindex="-1" aria-labelledby="editVocabAudioModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content border-0 shadow-lg" style="border-radius: 18px; overflow: hidden;">
        <div class="modal-header border-bottom px-4 py-3" style="background: #f8fafc;">
          <h5 class="modal-title fw-bold text-dark mb-0" id="editVocabAudioModalLabel" style="font-size: 17px;">
            ✏️ Sửa thông tin âm thanh
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>

        <form id="editVocabAudioForm" method="POST">
          @csrf
          <div class="modal-body px-4 py-3">
            <div class="mb-3">
              <label for="editAudioLabelInput" class="form-label fw-semibold small text-dark mb-1">
                Nhãn / Tên người nói <span class="text-danger">*</span>
              </label>
              <input type="text" class="form-control form-control-sm" id="editAudioLabelInput" name="label" required maxlength="120" style="border-radius: 8px; padding: 8px 10px;">
            </div>

            <div class="mb-3 d-none" id="editAudioUrlWrap">
              <label for="editAudioUrlInput" class="form-label fw-semibold small text-dark mb-1">
                Đường dẫn URL âm thanh <span class="text-danger">*</span>
              </label>
              <input type="url" class="form-control form-control-sm" id="editAudioUrlInput" name="audio_url" maxlength="1000" style="border-radius: 8px; padding: 8px 10px;">
            </div>

            <div class="row g-2 mb-3">
              <div class="col-7">
                <label for="editAudioAccentInput" class="form-label fw-semibold small text-dark mb-1">Giọng (Accent)</label>
                <select id="editAudioAccentInput" name="accent" class="form-select form-select-sm" style="border-radius: 8px; padding: 8px 10px;">
                  <option value="">-- Chọn giọng --</option>
                  <option value="US">US · Anh Mỹ</option>
                  <option value="UK">UK · Anh Anh</option>
                  <option value="AU">AU · Anh Úc</option>
                  <option value="IN">IN · Anh Ấn Độ</option>
                  <option value="SG">SG · Anh Singapore</option>
                  <option value="CA">CA · Anh Canada</option>
                  <option value="EU">EU · Giọng Châu Âu</option>
                  <option value="AS">AS · Giọng Châu Á</option>
                  <option value="Other">Khác</option>
                </select>
              </div>
              <div class="col-5">
                <label for="editAudioGenderInput" class="form-label fw-semibold small text-dark mb-1">Giới tính giọng</label>
                <select id="editAudioGenderInput" name="speaker_gender" class="form-select form-select-sm" style="border-radius: 8px; padding: 8px 10px;">
                  <option value="">Không chọn</option>
                  <option value="male">♂ Nam</option>
                  <option value="female">♀ Nữ</option>
                  <option value="other">Khác</option>
                </select>
              </div>
            </div>

            <div class="mb-3">
              <label for="editAudioNoteInput" class="form-label fw-semibold small text-dark mb-1">Ghi chú đặc điểm phát âm</label>
              <textarea id="editAudioNoteInput" name="note" rows="2" maxlength="500" class="form-control form-control-sm" style="border-radius: 8px;"></textarea>
            </div>

            <div class="form-check">
              <input class="form-check-input" type="checkbox" value="1" id="editAudioDefaultCheck" name="is_default">
              <label class="form-check-label small fw-semibold text-dark" for="editAudioDefaultCheck">
                Đặt làm âm thanh mặc định
              </label>
            </div>
          </div>

          <div class="modal-footer border-top px-4 py-3" style="background: #f8fafc;">
            <button type="button" class="btn btn-sm btn-light border fw-semibold px-3" data-bs-dismiss="modal" style="border-radius: 8px;">Hủy</button>
            <button type="submit" class="btn btn-sm btn-primary fw-semibold px-4" style="border-radius: 8px;">
              💾 Lưu thay đổi
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Modal: Chọn Nghĩa Chính Mặc Định (Header) -->
  <div class="modal fade" id="selectPrimaryMeaningModal" tabindex="-1" aria-labelledby="selectPrimaryMeaningModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content border-0 shadow-lg" style="border-radius: 18px; overflow: hidden;">
        <div class="modal-header border-bottom px-4 py-3" style="background: #f8fafc;">
          <div>
            <h5 class="modal-title fw-bold text-dark mb-0" id="selectPrimaryMeaningModalLabel" style="font-size: 16.5px;">
              ★ Chọn nghĩa chính mặc định: "{{ $activeWord->word }}"
            </h5>
            <small class="text-muted">Nghĩa được chọn sẽ hiển thị nổi bật ngay đầu trang</small>
          </div>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body px-4 py-3">
          <div class="d-flex flex-column gap-2">
            @foreach($allWordProperties as $propItem)
              @php
                $isCurrentPrimary = $primaryProperty && $primaryProperty->id === $propItem->id;
              @endphp
              <div class="p-3 rounded-3 d-flex justify-content-between align-items-start gap-2"
                   style="background: {{ $isCurrentPrimary ? '#fffbeb' : '#ffffff' }}; border: 1px solid {{ $isCurrentPrimary ? '#fcd34d' : '#e2e8f0' }};">
                <div style="min-width: 0; flex: 1;">
                  <div class="d-flex align-items-center gap-1 flex-wrap mb-1">
                    <span class="badge rounded-pill fw-semibold" style="background: #dbeafe; color: #1d4ed8; font-size: 10.5px;">
                      {{ $propItem->part_of_speech }}
                    </span>
                    @if($propItem->stage)
                      <span class="badge rounded-pill" style="background: #f1f5f9; color: #475569; font-size: 10.5px;">
                        {{ $propItem->stage->name }}
                      </span>
                    @endif
                    @if($isCurrentPrimary)
                      <span class="badge rounded-pill" style="background: #fef3c7; color: #b45309; font-size: 10.5px;">
                        ★ Đang là nghĩa chính
                      </span>
                    @endif
                  </div>
                  <div class="fw-bold text-dark" style="font-size: 14px;">{{ $propItem->meaning }}</div>
                  @if($propItem->example_sentence)
                    <small class="text-muted d-block mt-1"><em>"{{ $propItem->example_sentence }}"</em></small>
                  @endif
                </div>
                @if(!$isCurrentPrimary)
                  <form action="{{ route('vocabulary.properties.primary', [$activeWord->id, $propItem->id]) }}" method="POST" class="flex-shrink-0">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-primary fw-semibold px-3" style="border-radius: 8px; font-size: 12px;">
                      Chọn
                    </button>
                  </form>
                @endif
              </div>
            @endforeach
          </div>
        </div>
        <div class="modal-footer border-top px-4 py-2" style="background: #f8fafc;">
          <button type="button" class="btn btn-sm fw-semibold px-3" data-bs-dismiss="modal" style="border-radius: 8px; background: #f1f5f9 !important; color: #334155 !important; border: 1px solid #cbd5e1 !important;">Đóng</button>
        </div>
      </div>
    </div>
  </div>

  <!-- Modal: Chọn Độ Thông Dụng Của Từ -->
  <div class="modal fade" id="selectFrequencyModal" tabindex="-1" aria-labelledby="selectFrequencyModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content border-0 shadow-lg" style="border-radius: 18px; overflow: hidden;">
        <div class="modal-header border-bottom px-4 py-3" style="background: #f8fafc;">
          <div>
            <h5 class="modal-title fw-bold text-dark mb-0" id="selectFrequencyModalLabel" style="font-size: 16.5px;">
              📊 Độ thông dụng của từ "{{ $activeWord->word }}"
            </h5>
            <small class="text-muted">Giúp ưu tiên thời gian học cho nhóm 2.000–4.000 từ cốt lõi</small>
          </div>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body px-4 py-3">
          <div class="d-flex flex-column gap-2">
            @foreach($frequencyOptions as $fKey => $fOpt)
              @php
                $isCurrentFreq = $activeWord->frequency_level === $fKey;
              @endphp
              <form action="{{ route('vocabulary.frequency.update', $activeWord->id) }}" method="POST" class="m-0">
                @csrf
                <input type="hidden" name="frequency_level" value="{{ $fKey }}">
                <button type="submit"
                        class="w-100 text-start p-3 rounded-3 d-flex justify-content-between align-items-center gap-2"
                        style="background: {{ $isCurrentFreq ? $fOpt['bg'] : '#ffffff' }} !important; border: 1.5px solid {{ $isCurrentFreq ? $fOpt['color'] : '#e2e8f0' }} !important; cursor: pointer; transition: all 0.15s;">
                  <div>
                    <div class="d-flex align-items-center gap-2 mb-1">
                      <span class="fw-bold" style="font-size: 14.5px; color: {{ $fOpt['color'] }};">
                        {{ $fOpt['icon'] }} {{ $fOpt['label'] }}
                      </span>
                      <span class="badge rounded-pill" style="background: {{ $fOpt['bg'] }}; color: {{ $fOpt['color'] }}; border: 1px solid {{ $fOpt['border'] }}; font-size: 10.5px;">
                        {{ $fOpt['short'] }}
                      </span>
                    </div>
                    <div class="text-muted" style="font-size: 12.5px; line-height: 1.4;">
                      {{ $fOpt['advice'] }}
                    </div>
                  </div>
                  @if($isCurrentFreq)
                    <span class="badge rounded-pill flex-shrink-0" style="background: {{ $fOpt['color'] }}; color: #ffffff; font-size: 11px; padding: 4px 9px;">
                      ✓ Đang chọn
                    </span>
                  @endif
                </button>
              </form>
            @endforeach
          </div>
        </div>
        <div class="modal-footer border-top px-4 py-2 d-flex justify-content-between align-items-center" style="background: #f8fafc;">
          @if($activeWord->frequency_level)
            <form action="{{ route('vocabulary.frequency.update', $activeWord->id) }}" method="POST" class="m-0">
              @csrf
              <input type="hidden" name="frequency_level" value="">
              <button type="submit" class="btn btn-sm btn-link text-decoration-none text-secondary fw-semibold p-0" style="background: transparent !important; color: #64748b !important;">
                Bỏ gắn nhãn
              </button>
            </form>
          @else
            <span></span>
          @endif
          <button type="button" class="btn btn-sm fw-semibold px-3" data-bs-dismiss="modal" style="border-radius: 8px; background: #f1f5f9 !important; color: #334155 !important; border: 1px solid #cbd5e1 !important;">Đóng</button>
        </div>
      </div>
    </div>
  </div>

  <!-- Modal: Chỉnh Thời Gian Học Dự Kiến -->
  @php
    $wordCharLen = mb_strlen(preg_replace('/\s+/u', '', (string) $activeWord->word), 'UTF-8');
    $wordMeaningsCount = $allWordProperties->count();
  @endphp
  <div class="modal fade" id="editStudyEstimateModal" tabindex="-1" aria-labelledby="editStudyEstimateModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content border-0 shadow-lg" style="border-radius: 18px; overflow: hidden;">
        <div class="modal-header border-bottom px-4 py-3" style="background: #f8fafc;">
          <div>
            <h5 class="modal-title fw-bold text-dark mb-0" id="editStudyEstimateModalLabel" style="font-size: 16.5px;">
              ⏱️ Thời gian học dự kiến: "{{ $activeWord->word }}"
            </h5>
            <small class="text-muted">Thời gian học được tách biệt hoàn toàn với thời gian ôn tập</small>
          </div>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>

        <form action="{{ route('vocabulary.study-time.estimate', $activeWord->id) }}" method="POST">
          @csrf
          <div class="modal-body px-4 py-3">
            <div class="p-3 rounded-3 mb-3 small" style="background: #f0f9ff; border: 1px solid #bae6fd; color: #0c4a6e;">
              <div class="fw-bold mb-1">💡 Ước tính tự động cho từ này: {{ $autoStudyMinutes }} phút</div>
              <div>
                • Độ dài từ: <strong>{{ $wordCharLen }} ký tự</strong><br>
                • Số nét nghĩa: <strong>{{ $wordMeaningsCount }} nghĩa</strong> (+2 phút cho mỗi nghĩa mở rộng)
              </div>
            </div>

            <div class="mb-2">
              <label for="estimatedStudyMinutesInput" class="form-label fw-semibold small text-dark mb-1">
                Đặt thời gian học dự kiến riêng (phút)
              </label>
              <input type="number"
                     min="1"
                     max="300"
                     class="form-control"
                     id="estimatedStudyMinutesInput"
                     name="estimated_study_minutes"
                     value="{{ $activeWord->estimated_study_minutes ?? '' }}"
                     placeholder="Để trống để dùng tự động ({{ $autoStudyMinutes }} phút)"
                     style="border-radius: 8px;">
              <div class="form-text small">Để trống và bấm Lưu nếu muốn quay lại mức tự động ước tính.</div>
            </div>
          </div>

          <div class="modal-footer border-top px-4 py-2 d-flex justify-content-end gap-2" style="background: #f8fafc;">
            <button type="button" class="btn btn-sm fw-semibold px-3" data-bs-dismiss="modal" style="border-radius: 8px; background: #f1f5f9 !important; color: #334155 !important; border: 1px solid #cbd5e1 !important;">Hủy</button>
            <button type="submit" class="btn btn-sm btn-primary fw-semibold px-4" style="border-radius: 8px;">
              💾 Lưu dự kiến
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Modal: Phương án A — Phiên Học Có Hướng Dẫn (5 bước chủ động) -->
  @php
    $isRareWord = ($activeWord->frequency_level === 'rare');
    $modelExamples = $allWordProperties->filter(fn ($p) => !empty($p->example_sentence))->take(2);
  @endphp
  <div class="modal fade" id="guidedStudyModal" tabindex="-1" aria-labelledby="guidedStudyModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
      <div class="modal-content border-0 shadow-lg" style="border-radius: 18px; overflow: hidden;">
        <div class="modal-header border-bottom px-4 py-3" style="background: #f8fafc;">
          <div class="d-flex align-items-center gap-2 flex-wrap">
            <h5 class="modal-title fw-bold text-dark mb-0" id="guidedStudyModalLabel" style="font-size: 17px;">
              🧭 Phiên học có hướng dẫn
            </h5>
            @if($freqMeta)
              <span class="badge rounded-pill" style="background: {{ $freqMeta['bg'] }}; color: {{ $freqMeta['color'] }}; border: 1px solid {{ $freqMeta['border'] }}; font-size: 11px;">
                {{ $freqMeta['icon'] }} {{ $freqMeta['label'] }}
              </span>
            @endif
          </div>
          <div class="d-flex align-items-center gap-2 ms-auto me-2">
            <span class="badge rounded-pill fw-bold font-monospace px-3 py-2" style="background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; font-size: 13px;">
              ⏱️ <span id="guidedStudyTimerMirror">00:00</span>
            </span>
          </div>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>

        <!-- Stepper Navigation (5 bước + Chế độ Học nhanh 2 bước cho từ ít gặp) -->
        <div class="px-4 pt-3 pb-2 border-bottom bg-white">
          <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
            <small class="text-muted">
              @if($isRareWord)
                💡 Từ này thuộc nhóm <strong>Ít gặp</strong> — bạn có thể bật <em>Học nhanh 2 bước</em> để tiết kiệm thời gian.
              @else
                🎯 Khuyến nghị đi đủ <strong>5 bước</strong> để ghi nhớ sâu và dùng chủ động cả 4 kỹ năng.
              @endif
            </small>
            <div class="form-check form-switch mb-0">
              <input class="form-check-input" type="checkbox" role="switch" id="guidedQuickModeSwitch" {{ $isRareWord ? 'checked' : '' }}>
              <label class="form-check-label small fw-semibold text-secondary" for="guidedQuickModeSwitch" style="font-size: 12px;">
                ⚡ Học nhanh (2 bước)
              </label>
            </div>
          </div>

          <div class="d-flex gap-2" id="guidedStepPillsRow">
            <div class="guided-step-pill is-active" data-goto-step="1">1. 🎧 Nghe âm</div>
            <div class="guided-step-pill" data-goto-step="2">2. 🖼️ Nghĩa &amp; Ảnh</div>
            <div class="guided-step-pill guided-full-only" data-goto-step="3">3. ✍️ Chính tả</div>
            <div class="guided-step-pill guided-full-only" data-goto-step="4">4. 💬 Đặt câu</div>
            <div class="guided-step-pill guided-full-only" data-goto-step="5">5. ✅ Gợi nhớ</div>
          </div>
        </div>

        <div class="modal-body px-4 py-4">
          <!-- BƯỚC 1: Nghe & Nhại phát âm -->
          <div class="guided-step-pane" data-step-pane="1">
            <div class="text-center p-4 rounded-4 mb-3" style="background: #f8fafc; border: 1px solid #e2e8f0;">
              <span class="badge rounded-pill mb-2" style="background: #dbeafe; color: #1d4ed8; font-size: 11px;">BƯỚC 1 · NẠP ÂM THANH TRƯỚC</span>
              <h2 class="fw-bold text-dark mb-1" style="font-size: 34px;">{{ $activeWord->word }}</h2>
              @if($activeWord->uk_phonetic || $activeWord->us_phonetic)
                <div class="text-muted font-monospace mb-3" style="font-size: 15px;">
                  @if($activeWord->uk_phonetic) <span class="me-3"><strong>UK:</strong> {{ $activeWord->uk_phonetic }}</span> @endif
                  @if($activeWord->us_phonetic) <span><strong>US:</strong> {{ $activeWord->us_phonetic }}</span> @endif
                </div>
              @endif

              <div class="d-flex justify-content-center gap-2 flex-wrap mb-3">
                <button type="button"
                        id="guidedPlayMainAudioBtn"
                        class="btn btn-primary fw-semibold px-4 py-2"
                        style="border-radius: 10px; font-size: 14px;">
                  🔊 Nghe phát âm chuẩn
                </button>
                @foreach($savedAudios->take(4) as $gAudio)
                  <button type="button"
                          class="btn btn-sm fw-semibold guided-play-saved-audio-btn px-3 py-2"
                          data-audio-url="{{ $gAudio->playable_url }}"
                          style="border-radius: 10px; font-size: 12.5px; background: #ffffff !important; color: #1e293b !important; border: 1px solid #cbd5e1 !important;">
                    ▶ {{ $gAudio->label }}
                  </button>
                @endforeach
              </div>

              <div class="small text-muted">
                👉 Hãy nghe và <strong>đọc to nhại lại 2–3 lần</strong> để miệng quen khẩu hình.
                <span id="guidedListenCounterBadge" class="badge rounded-pill ms-1" style="background: #e0f2fe; color: #0369a1;">Đã nghe: 0 lần</span>
              </div>
            </div>
          </div>

          <!-- BƯỚC 2: Nắm nghĩa & Hình ảnh minh họa -->
          <div class="guided-step-pane d-none" data-step-pane="2">
            <span class="badge rounded-pill mb-2" style="background: #dbeafe; color: #1d4ed8; font-size: 11px;">BƯỚC 2 · GẮN NGHĨA &amp; HÌNH ẢNH TRỰC QUAN</span>
            @if($primaryProperty)
              <div class="p-3 rounded-3 mb-3" style="background: #fffbeb; border: 1px solid #fde68a;">
                <div class="small fw-bold" style="color: #b45309;">★ NGHĨA CHÍNH ({{ $primaryProperty->part_of_speech }})</div>
                <div class="fw-bold text-dark" style="font-size: 18px;">{{ $primaryProperty->meaning }}</div>
                @if($primaryProperty->example_sentence)
                  <div class="small text-primary mt-1"><em>"{{ $primaryProperty->example_sentence }}"</em></div>
                  @if($primaryProperty->example_translation)
                    <div class="small text-muted">→ {{ $primaryProperty->example_translation }}</div>
                  @endif
                @endif
              </div>
            @endif
            <div class="p-3 rounded-3 vocab-lesson-prose" style="background: #fcfdff; border: 1px solid #e2e8f0; max-height: 320px; overflow-y: auto;">
              {!! $activeLessonContent !!}
            </div>
          </div>

          <!-- BƯỚC 3: Luyện gõ chính tả (Ẩn từ gốc) -->
          <div class="guided-step-pane d-none" data-step-pane="3">
            <div class="p-4 rounded-4 text-center" style="background: #f8fafc; border: 1px solid #e2e8f0;">
              <span class="badge rounded-pill mb-2" style="background: #dbeafe; color: #1d4ed8; font-size: 11px;">BƯỚC 3 · LUYỆN CHÍNH TẢ CHỦ ĐỘNG</span>
              <h5 class="fw-bold text-dark mb-1">Gõ lại chính xác từ tiếng Anh bạn vừa học</h5>
              @if($primaryProperty)
                <p class="text-muted small mb-3">Nghĩa chính: <strong class="text-dark">{{ $primaryProperty->meaning }}</strong></p>
              @endif

              <div class="d-flex justify-content-center gap-2 mb-3">
                <button type="button" id="guidedStep3ListenBtn" class="btn btn-sm fw-semibold px-3" style="border-radius: 8px; background: #eff6ff !important; color: #1d4ed8 !important; border: 1px solid #bfdbfe !important;">
                  🔊 Nghe gợi ý âm thanh
                </button>
                <button type="button" id="guidedStep3HintBtn" class="btn btn-sm fw-semibold px-3" style="border-radius: 8px; background: #ffffff !important; color: #475569 !important; border: 1px solid #cbd5e1 !important;">
                  💡 Hiện chữ cái đầu
                </button>
              </div>

              <div id="guidedStep3HintText" class="font-monospace fw-bold text-primary mb-2 d-none" style="font-size: 18px; letter-spacing: 4px;"></div>

              <div class="mx-auto" style="max-width: 380px;">
                <div class="input-group">
                  <input type="text"
                         id="guidedSpellingInput"
                         class="form-control text-center fw-bold"
                         autocomplete="off"
                         placeholder="Nhập từ tiếng Anh..."
                         style="border-radius: 10px 0 0 10px; font-size: 16px; padding: 10px;">
                  <button type="button" id="guidedCheckSpellingBtn" class="btn btn-primary fw-semibold px-3" style="border-radius: 0 10px 10px 0;">
                    Kiểm tra
                  </button>
                </div>
                <div id="guidedSpellingFeedback" class="mt-2 small fw-semibold"></div>
              </div>
            </div>
          </div>

          <!-- BƯỚC 4: Tự đặt câu ví dụ của riêng bạn -->
          <div class="guided-step-pane d-none" data-step-pane="4">
            <span class="badge rounded-pill mb-2" style="background: #dbeafe; color: #1d4ed8; font-size: 11px;">BƯỚC 4 · TỰ ĐẶT CÂU GẮN VỚI THỰC TẾ</span>
            <h5 class="fw-bold text-dark mb-1">Viết 1 câu ví dụ có chứa từ "<span class="text-primary">{{ $activeWord->word }}</span>"</h5>
            <p class="text-muted small mb-3">Gắn từ vào tình huống công việc hoặc đời sống hằng ngày của chính bạn để nhớ lâu nhất.</p>

            @if($modelExamples->isNotEmpty())
              <div class="p-3 rounded-3 mb-3 small" style="background: #f8fafc; border: 1px solid #e2e8f0;">
                <div class="fw-bold text-secondary mb-1">📌 Ví dụ mẫu tham khảo:</div>
                @foreach($modelExamples as $mEx)
                  <div class="mb-1">
                    • <em class="text-primary">"{{ $mEx->example_sentence }}"</em>
                    @if($mEx->example_translation)
                      <span class="text-muted">({{ $mEx->example_translation }})</span>
                    @endif
                  </div>
                @endforeach
              </div>
            @endif

            <div class="mb-2">
              <textarea id="guidedPersonalExampleInput"
                        rows="3"
                        maxlength="600"
                        class="form-control"
                        placeholder="VD: I need to book a meeting room for tomorrow morning..."
                        style="border-radius: 10px; font-size: 14px;"></textarea>
              <div id="guidedExampleHintFeedback" class="form-text small mt-1">
                Hãy gõ ít nhất 1 câu hoàn chỉnh có chứa từ <strong>{{ $activeWord->word }}</strong>.
              </div>
            </div>

            <div class="form-check mt-2">
              <input class="form-check-input" type="checkbox" id="guidedSaveExampleToLessonCheck" checked>
              <label class="form-check-label small fw-semibold text-dark" for="guidedSaveExampleToLessonCheck">
                💾 Tự động lưu câu ví dụ này vào <strong>Nội dung bài học cá nhân</strong> (tạo phiên bản mới) khi hoàn thành phiên học
              </label>
            </div>
          </div>

          <!-- BƯỚC 5: Gợi nhớ nhanh & Hoàn tất -->
          <div class="guided-step-pane d-none" data-step-pane="5">
            <div class="p-4 rounded-4 text-center" style="background: #f0fdf4; border: 1px solid #bbf7d0;">
              <span class="badge rounded-pill mb-2" style="background: #dcfce7; color: #166534; font-size: 11px;">BƯỚC 5 · GỢI NHỚ NHANH &amp; KHÓA KIẾN THỨC</span>
              <h5 class="fw-bold text-dark mb-1">Nhìn nghĩa tiếng Việt và nhớ lại từ tiếng Anh</h5>
              <div class="p-3 rounded-3 bg-white border my-3 mx-auto" style="max-width: 440px;">
                <div class="text-muted small">Nghĩa tiếng Việt:</div>
                <div class="fw-bold text-dark" style="font-size: 18px;">
                  {{ $primaryProperty ? $primaryProperty->meaning : 'Từ vựng bạn vừa học' }}
                </div>
              </div>

              <div class="mx-auto" style="max-width: 380px;">
                <div class="input-group">
                  <input type="text"
                         id="guidedRecallInput"
                         class="form-control text-center fw-bold"
                         autocomplete="off"
                         placeholder="Gõ từ tiếng Anh tương ứng..."
                         style="border-radius: 10px 0 0 10px; font-size: 16px; padding: 10px;">
                  <button type="button" id="guidedCheckRecallBtn" class="btn btn-success fw-semibold px-3" style="border-radius: 0 10px 10px 0;">
                    Xác nhận
                  </button>
                </div>
                <div id="guidedRecallFeedback" class="mt-2 small fw-semibold"></div>
              </div>
            </div>
          </div>
        </div>

        <div class="modal-footer border-top px-4 py-3 d-flex justify-content-between align-items-center" style="background: #f8fafc;">
          <button type="button" id="guidedPrevStepBtn" class="btn btn-sm fw-semibold px-3" style="border-radius: 8px; background: #ffffff !important; color: #334155 !important; border: 1px solid #cbd5e1 !important;">
            ← Bước trước
          </button>
          <div class="d-flex align-items-center gap-2">
            <button type="button" id="guidedNextStepBtn" class="btn btn-sm btn-primary fw-semibold px-4" style="border-radius: 8px;">
              Bước tiếp theo →
            </button>
            <button type="button" id="guidedFinishSaveBtn" class="btn btn-sm btn-success fw-bold px-4 d-none" style="border-radius: 8px; background: #10b981 !important; border-color: #10b981 !important; color: #ffffff !important;">
              🎉 Hoàn thành &amp; Lưu phiên học
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Modal: Xem Chi Tiết 1 Phiên Học -->
  <div class="modal fade" id="studySessionDetailModal" tabindex="-1" aria-labelledby="studySessionDetailModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
      <div class="modal-content border-0 shadow-lg" style="border-radius: 18px; overflow: hidden;">
        <div class="modal-header border-bottom px-4 py-3" style="background: #f8fafc;">
          <div>
            <h5 class="modal-title fw-bold text-dark mb-0" id="studySessionDetailModalLabel" style="font-size: 16.5px;">
              📘 Chi tiết phiên học: "{{ $activeWord->word }}"
            </h5>
            <small class="text-muted" id="studySessionDetailDate">—</small>
          </div>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>

        <div class="modal-body px-4 py-3">
          <!-- Tổng quan phiên học -->
          <div class="row g-2 text-center mb-3">
            <div class="col-4">
              <div class="p-2 rounded-3" style="background: #eff6ff; border: 1px solid #bfdbfe;">
                <span class="d-block text-muted" style="font-size: 10.5px;">Chế độ</span>
                <strong id="studySessionDetailMode" style="font-size: 12.5px; color: #1d4ed8;">—</strong>
              </div>
            </div>
            <div class="col-4">
              <div class="p-2 rounded-3" style="background: #ecfdf5; border: 1px solid #a7f3d0;">
                <span class="d-block text-muted" style="font-size: 10.5px;">Thời lượng</span>
                <strong id="studySessionDetailDuration" style="font-size: 12.5px; color: #047857;">—</strong>
              </div>
            </div>
            <div class="col-4">
              <div class="p-2 rounded-3" style="background: #f5f3ff; border: 1px solid #ddd6fe;">
                <span class="d-block text-muted" style="font-size: 10.5px;">Tiến độ</span>
                <strong id="studySessionDetailSteps" style="font-size: 12.5px; color: #6d28d9;">—</strong>
              </div>
            </div>
          </div>

          <!-- Chi tiết từng bước trong quy trình 5 bước -->
          <div class="text-uppercase fw-bold text-muted mb-2" style="font-size: 11px; letter-spacing: 0.5px;">
            📋 Chi tiết kết quả từng bước học
          </div>
          <div class="d-flex flex-column gap-2" id="studySessionDetailStepsList"></div>
        </div>

        <div class="modal-footer border-top px-4 py-2 d-flex justify-content-end" style="background: #f8fafc;">
          <button type="button" class="btn btn-sm btn-primary fw-semibold px-3" data-bs-dismiss="modal" style="border-radius: 8px;">Đóng</button>
        </div>
      </div>
    </div>
  </div>

  <!-- Modal: Chèn Ảnh / GIF / Video vào Nội dung bài học -->
  <div class="modal fade" id="insertLessonMediaModal" tabindex="-1" aria-labelledby="insertLessonMediaModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content border-0 shadow-lg" style="border-radius: 18px; overflow: hidden;">
        <div class="modal-header border-bottom px-4 py-3" style="background: #f8fafc;">
          <div>
            <h5 class="modal-title fw-bold text-dark mb-0" id="insertLessonMediaModalLabel" style="font-size: 17px;">
              🖼️ Chèn Ảnh / GIF minh họa vào bài học
            </h5>
            <small class="text-muted" id="insertLessonMediaSubtitle">Sẽ được chèn ngay tại vị trí con trỏ trong nội dung bài học</small>
          </div>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>

        <div class="modal-body px-4 py-3">
          <div class="row g-2 mb-3">
            <div class="col-6">
              <div class="audio-source-pill active" id="mediaModeUploadPill" data-media-source="upload">📁 Tải file lên</div>
            </div>
            <div class="col-6">
              <div class="audio-source-pill" id="mediaModeUrlPill" data-media-source="url">🔗 Dán link URL</div>
            </div>
          </div>

          <!-- Upload panel -->
          <div id="lessonMediaUploadPanel" class="mb-3 p-3 rounded-3" style="background: #f8fafc; border: 1px solid #e2e8f0;">
            <label for="lessonMediaFileInput" class="form-label fw-semibold small text-dark mb-1" id="lessonMediaFileLabel">
              Chọn tệp ảnh / GIF <span class="text-danger">*</span>
            </label>
            <input type="file"
                   class="form-control form-control-sm"
                   id="lessonMediaFileInput"
                   accept="image/jpeg,image/png,image/webp,image/gif"
                   style="border-radius: 8px;">
            <div class="form-text small" id="lessonMediaFileHelp">Hỗ trợ JPG, PNG, WEBP, GIF (tối đa 30MB).</div>
          </div>

          <!-- URL panel -->
          <div id="lessonMediaUrlPanel" class="mb-3 p-3 rounded-3 d-none" style="background: #f8fafc; border: 1px solid #e2e8f0;">
            <label for="lessonMediaUrlInput" class="form-label fw-semibold small text-dark mb-1" id="lessonMediaUrlLabel">
              Đường dẫn URL ảnh / GIF <span class="text-danger">*</span>
            </label>
            <input type="url"
                   class="form-control form-control-sm"
                   id="lessonMediaUrlInput"
                   placeholder="https://.../example.gif"
                   style="border-radius: 8px;">
            <div class="form-text small" id="lessonMediaUrlHelp">Dán link trực tiếp tới ảnh/GIF (.jpg, .png, .webp, .gif).</div>
          </div>

          <!-- Caption -->
          <div class="mb-2">
            <label for="lessonMediaCaptionInput" class="form-label fw-semibold small text-dark mb-1">
              Chú thích minh họa (tùy chọn)
            </label>
            <input type="text"
                   class="form-control form-control-sm"
                   id="lessonMediaCaptionInput"
                   maxlength="200"
                   placeholder="VD: Hành động đặt phòng khách sạn, Hình ảnh sổ cái kế toán..."
                   style="border-radius: 8px; padding: 8px 10px;">
          </div>

          <div id="lessonMediaErrorBox" class="alert alert-danger py-2 px-3 small d-none mb-0 mt-2" style="border-radius: 8px;"></div>
        </div>

        <div class="modal-footer border-top px-4 py-3" style="background: #f8fafc;">
          <button type="button" class="btn btn-sm fw-semibold px-3" data-bs-dismiss="modal" style="border-radius: 8px; background: #f1f5f9 !important; color: #334155 !important; border: 1px solid #cbd5e1 !important;">Hủy</button>
          <button type="button" id="confirmInsertLessonMediaBtn" class="btn btn-sm btn-primary fw-semibold px-4" style="border-radius: 8px;">
            ➕ Chèn vào bài học
          </button>
        </div>
      </div>
    </div>
  </div>

  <script>
    document.addEventListener('DOMContentLoaded', function () {
      const speakBtn = document.getElementById('speakActiveWordBtn');
      const playbackRateSelect = document.getElementById('vocabAudioPlaybackRate');
      const playAllBtn = document.getElementById('playAllVocabAudiosBtn');

      let activeAudio = null;
      let activeCardId = null;
      let isPlayingAll = false;
      let playAllTimer = null;
      let cachedAudioUrl = null;
      let audioFetchAttempted = false;
      let cachedVoices = [];

      function getPlaybackRate() {
        const val = parseFloat(playbackRateSelect ? playbackRateSelect.value : '1');
        return isNaN(val) ? 1 : val;
      }

      function clearCardPlayingUI() {
        document.querySelectorAll('.vocab-audio-card.is-playing').forEach(function (card) {
          card.classList.remove('is-playing');
        });
        document.querySelectorAll('.vocab-audio-play-btn').forEach(function (btn) {
          btn.textContent = '▶';
        });
        activeCardId = null;
      }

      function stopAllAudioPlayback() {
        isPlayingAll = false;
        if (playAllTimer) {
          clearTimeout(playAllTimer);
          playAllTimer = null;
        }
        if (playAllBtn) {
          playAllBtn.textContent = '▶ Nghe lần lượt';
          playAllBtn.classList.remove('btn-danger');
          playAllBtn.classList.add('btn-outline-primary');
        }
        if (activeAudio) {
          try {
            activeAudio.pause();
            activeAudio.currentTime = 0;
          } catch (e) {}
          activeAudio = null;
        }
        clearCardPlayingUI();
      }

      // =====================================================
      // 1. Header "🔊 Phát âm" button (Default saved -> Dict API -> Web Speech)
      // =====================================================
      if (speakBtn) {
        const word = (speakBtn.dataset.word || '').trim();
        const defaultSavedUrl = (speakBtn.dataset.defaultAudioUrl || '').trim();
        const defaultBtnHtml = speakBtn.innerHTML;

        function loadVoices() {
          if (!('speechSynthesis' in window)) return [];
          cachedVoices = window.speechSynthesis.getVoices() || [];
          return cachedVoices;
        }

        if ('speechSynthesis' in window) {
          loadVoices();
          window.speechSynthesis.onvoiceschanged = loadVoices;
        }

        function fetchDictionaryAudio(targetWord) {
          if (!targetWord) return Promise.resolve(null);
          const cleanWord = targetWord.toLowerCase().trim();
          return fetch('https://api.dictionaryapi.dev/api/v2/entries/en/' + encodeURIComponent(cleanWord))
            .then(function (res) {
              if (!res.ok) return null;
              return res.json();
            })
            .then(function (data) {
              if (!Array.isArray(data)) return null;
              let fallbackUrl = null;
              for (const entry of data) {
                if (!Array.isArray(entry.phonetics)) continue;
                for (const ph of entry.phonetics) {
                  if (ph && ph.audio) {
                    const url = ph.audio.startsWith('//') ? 'https:' + ph.audio : ph.audio;
                    if (url.includes('-us.') || url.includes('us.mp3')) {
                      return url;
                    }
                    if (!fallbackUrl) fallbackUrl = url;
                  }
                }
              }
              return fallbackUrl;
            })
            .catch(function () {
              return null;
            });
        }

        const preloadPromise = defaultSavedUrl
          ? Promise.resolve(defaultSavedUrl)
          : fetchDictionaryAudio(word).then(function (url) {
              cachedAudioUrl = url;
              audioFetchAttempted = true;
              return url;
            });

        function setSpeakingState(isSpeaking) {
          speakBtn.disabled = false;
          speakBtn.innerHTML = isSpeaking ? '🔊 Đang phát...' : defaultBtnHtml;
        }

        function speakWithWebSpeech(targetWord) {
          if (!('speechSynthesis' in window)) {
            setSpeakingState(false);
            alert('Trình duyệt của bạn không hỗ trợ phát âm (Web Speech API).');
            return;
          }

          const synth = window.speechSynthesis;
          const voices = loadVoices();
          const selectedVoice =
            voices.find(v => v.lang && v.lang.toLowerCase() === 'en-us') ||
            voices.find(v => v.lang && v.lang.toLowerCase().startsWith('en-')) ||
            voices.find(v => v.lang && v.lang.toLowerCase().startsWith('en')) ||
            null;

          try {
            if (synth.speaking || synth.pending) synth.cancel();
            if (synth.paused) synth.resume();
          } catch (e) {}

          setTimeout(function () {
            const utterance = new SpeechSynthesisUtterance(targetWord);
            utterance.lang = selectedVoice ? selectedVoice.lang : 'en-US';
            if (selectedVoice) utterance.voice = selectedVoice;
            utterance.rate = 0.9;
            utterance.volume = 1;
            window.__activeVocabUtterance = utterance;

            utterance.onstart = function () { setSpeakingState(true); };
            utterance.onend = function () { setSpeakingState(false); };
            utterance.onerror = function () { setSpeakingState(false); };

            try {
              if (synth.paused) synth.resume();
              synth.speak(utterance);
              setTimeout(function () {
                if (!synth.speaking) setSpeakingState(false);
              }, 3000);
            } catch (e) {
              setSpeakingState(false);
            }
          }, 60);
        }

        function playHeaderAudioUrl(url, targetWord) {
          try {
            stopAllAudioPlayback();
            activeAudio = new Audio(url);
            activeAudio.playbackRate = getPlaybackRate();
            activeAudio.onended = function () {
              setSpeakingState(false);
            };
            activeAudio.onerror = function () {
              speakWithWebSpeech(targetWord);
            };
            setSpeakingState(true);
            const playPromise = activeAudio.play();
            if (playPromise && typeof playPromise.catch === 'function') {
              playPromise.catch(function () {
                speakWithWebSpeech(targetWord);
              });
            }
          } catch (e) {
            speakWithWebSpeech(targetWord);
          }
        }

        speakBtn.addEventListener('click', function () {
          if (!word) return;

          if (defaultSavedUrl) {
            playHeaderAudioUrl(defaultSavedUrl, word);
            return;
          }

          if (cachedAudioUrl) {
            playHeaderAudioUrl(cachedAudioUrl, word);
            return;
          }

          if (!audioFetchAttempted) {
            setSpeakingState(true);
            preloadPromise.then(function (url) {
              if (url) {
                playHeaderAudioUrl(url, word);
              } else {
                speakWithWebSpeech(word);
              }
            });
            return;
          }

          speakWithWebSpeech(word);
        });
      }

      // =====================================================
      // 2. Multi-Accent Audio Cards Player + Sequential Play All
      // =====================================================
      function playCardAudio(audioId, url, onComplete) {
        if (!url) {
          if (typeof onComplete === 'function') onComplete();
          return;
        }

        if (activeAudio) {
          try {
            activeAudio.pause();
            activeAudio.currentTime = 0;
          } catch (e) {}
          activeAudio = null;
        }
        clearCardPlayingUI();

        const card = document.querySelector('.vocab-audio-card[data-audio-card-id="' + audioId + '"]');
        const playBtn = card ? card.querySelector('.vocab-audio-play-btn') : null;

        activeAudio = new Audio(url);
        activeAudio.playbackRate = getPlaybackRate();
        activeCardId = String(audioId);

        if (card) card.classList.add('is-playing');
        if (playBtn) playBtn.textContent = '⏸';

        activeAudio.onended = function () {
          clearCardPlayingUI();
          activeAudio = null;
          if (typeof onComplete === 'function') onComplete();
        };

        activeAudio.onerror = function () {
          clearCardPlayingUI();
          activeAudio = null;
          if (typeof onComplete === 'function') {
            onComplete();
          } else {
            alert('Không thể phát tệp âm thanh này. Vui lòng kiểm tra lại định dạng tệp hoặc đường dẫn URL.');
          }
        };

        const p = activeAudio.play();
        if (p && typeof p.catch === 'function') {
          p.catch(function () {
            clearCardPlayingUI();
            activeAudio = null;
            if (typeof onComplete === 'function') onComplete();
          });
        }
      }

      document.querySelectorAll('.vocab-audio-play-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
          const audioId = btn.dataset.audioId;
          const url = btn.dataset.audioUrl;

          if (activeCardId === String(audioId) && activeAudio && !activeAudio.paused) {
            stopAllAudioPlayback();
            return;
          }

          stopAllAudioPlayback();
          playCardAudio(audioId, url);
        });
      });

      if (playbackRateSelect) {
        playbackRateSelect.addEventListener('change', function () {
          if (activeAudio) {
            activeAudio.playbackRate = getPlaybackRate();
          }
        });
      }

      if (playAllBtn) {
        playAllBtn.addEventListener('click', function () {
          if (isPlayingAll) {
            stopAllAudioPlayback();
            return;
          }

          const cards = Array.from(document.querySelectorAll('#vocabAudioGrid .vocab-audio-card'));
          if (cards.length === 0) return;

          stopAllAudioPlayback();
          isPlayingAll = true;
          playAllBtn.textContent = '⏹ Dừng phát';
          playAllBtn.classList.remove('btn-outline-primary');
          playAllBtn.classList.add('btn-danger');

          let idx = 0;
          function playNext() {
            if (!isPlayingAll || idx >= cards.length) {
              stopAllAudioPlayback();
              return;
            }
            const card = cards[idx++];
            const audioId = card.dataset.audioCardId;
            const url = card.dataset.audioUrl;
            playCardAudio(audioId, url, function () {
              if (!isPlayingAll) return;
              playAllTimer = setTimeout(playNext, 600);
            });
          }

          playNext();
        });
      }

      // =====================================================
      // 3. Add Audio Modal: Source Tabs, File Preview, Mic Recorder
      // =====================================================
      const sourcePills = document.querySelectorAll('#addVocabAudioModal .audio-source-pill');
      const sourceTypeInput = document.getElementById('audioSourceTypeInput');
      const panelUpload = document.getElementById('audioPanelUpload');
      const panelRecord = document.getElementById('audioPanelRecord');
      const panelUrl = document.getElementById('audioPanelUrl');
      const fileInput = document.getElementById('vocabAudioFileInput');
      const urlInput = document.getElementById('vocabAudioUrlInput');
      const uploadPreview = document.getElementById('uploadAudioPreview');

      function switchAudioSource(source) {
        if (sourceTypeInput) sourceTypeInput.value = source;
        sourcePills.forEach(function (p) {
          p.classList.toggle('active', p.dataset.source === source);
        });
        if (panelUpload) panelUpload.classList.toggle('d-none', source !== 'upload');
        if (panelRecord) panelRecord.classList.toggle('d-none', source !== 'record');
        if (panelUrl) panelUrl.classList.toggle('d-none', source !== 'url');
      }

      sourcePills.forEach(function (pill) {
        pill.addEventListener('click', function () {
          switchAudioSource(pill.dataset.source);
        });
      });

      if (fileInput && uploadPreview) {
        fileInput.addEventListener('change', function () {
          const f = fileInput.files && fileInput.files[0];
          if (!f) {
            uploadPreview.classList.add('d-none');
            uploadPreview.src = '';
            return;
          }
          uploadPreview.src = URL.createObjectURL(f);
          uploadPreview.classList.remove('d-none');
        });
      }

      // Direct browser microphone recording (MediaRecorder)
      const startRecBtn = document.getElementById('startRecordAudioBtn');
      const stopRecBtn = document.getElementById('stopRecordAudioBtn');
      const recStatusBadge = document.getElementById('recordStatusBadge');
      const recPreview = document.getElementById('recordedAudioPreview');
      const addAudioForm = document.getElementById('addVocabAudioForm');
      let mediaRecorder = null;
      let mediaStream = null;
      let recordedChunks = [];
      let recordedFile = null;
      let recInterval = null;
      let recSeconds = 0;

      function formatRecTime(sec) {
        const m = String(Math.floor(sec / 60)).padStart(2, '0');
        const s = String(sec % 60).padStart(2, '0');
        return m + ':' + s;
      }

      function stopMicStream() {
        if (mediaStream) {
          mediaStream.getTracks().forEach(function (t) { t.stop(); });
          mediaStream = null;
        }
        if (recInterval) {
          clearInterval(recInterval);
          recInterval = null;
        }
      }

      if (startRecBtn && stopRecBtn) {
        startRecBtn.addEventListener('click', async function () {
          if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            alert('Trình duyệt không hỗ trợ ghi âm trực tiếp hoặc cần truy cập qua HTTPS / localhost.');
            return;
          }

          try {
            mediaStream = await navigator.mediaDevices.getUserMedia({ audio: true });
            recordedChunks = [];
            recordedFile = null;

            const mimeCandidates = ['audio/webm;codecs=opus', 'audio/webm', 'audio/ogg;codecs=opus', 'audio/mp4'];
            let chosenMime = '';
            if (window.MediaRecorder && typeof MediaRecorder.isTypeSupported === 'function') {
              chosenMime = mimeCandidates.find(m => MediaRecorder.isTypeSupported(m)) || '';
            }

            mediaRecorder = chosenMime
              ? new MediaRecorder(mediaStream, { mimeType: chosenMime })
              : new MediaRecorder(mediaStream);

            mediaRecorder.ondataavailable = function (e) {
              if (e.data && e.data.size > 0) recordedChunks.push(e.data);
            };

            mediaRecorder.onstop = function () {
              stopMicStream();
              const mime = (mediaRecorder && mediaRecorder.mimeType) || chosenMime || 'audio/webm';
              const ext = mime.includes('ogg') ? 'ogg' : (mime.includes('mp4') ? 'm4a' : 'webm');
              const blob = new Blob(recordedChunks, { type: mime });
              recordedFile = new File([blob], 'recording-' + Date.now() + '.' + ext, { type: mime });

              if (recPreview) {
                recPreview.src = URL.createObjectURL(blob);
                recPreview.classList.remove('d-none');
              }

              // Attach recorded file to the file input using DataTransfer
              if (fileInput && typeof DataTransfer !== 'undefined') {
                const dt = new DataTransfer();
                dt.items.add(recordedFile);
                fileInput.files = dt.files;
              }

              if (recStatusBadge) {
                recStatusBadge.innerHTML = '✅ Đã ghi xong (' + formatRecTime(recSeconds) + ')';
              }
              startRecBtn.classList.remove('d-none');
              startRecBtn.textContent = '🔄 Ghi âm lại';
              stopRecBtn.classList.add('d-none');
            };

            recSeconds = 0;
            mediaRecorder.start();
            startRecBtn.classList.add('d-none');
            stopRecBtn.classList.remove('d-none');
            if (recPreview) recPreview.classList.add('d-none');
            if (recStatusBadge) {
              recStatusBadge.innerHTML = '<span class="record-pulse-dot me-1"></span> Đang ghi: 00:00';
            }

            recInterval = setInterval(function () {
              recSeconds++;
              if (recStatusBadge) {
                recStatusBadge.innerHTML = '<span class="record-pulse-dot me-1"></span> Đang ghi: ' + formatRecTime(recSeconds);
              }
            }, 1000);
          } catch (err) {
            stopMicStream();
            alert('Không thể truy cập micro. Vui lòng cấp quyền micro cho trình duyệt và thử lại.');
          }
        });

        stopRecBtn.addEventListener('click', function () {
          if (mediaRecorder && mediaRecorder.state === 'recording') {
            mediaRecorder.stop();
          }
        });
      }

      if (addAudioForm) {
        addAudioForm.addEventListener('submit', function (e) {
          const mode = sourceTypeInput ? sourceTypeInput.value : 'upload';
          if (mode === 'upload' && (!fileInput || !fileInput.files || fileInput.files.length === 0)) {
            e.preventDefault();
            alert('Vui lòng chọn một tệp âm thanh để tải lên.');
            return;
          }
          if (mode === 'record') {
            if (mediaRecorder && mediaRecorder.state === 'recording') {
              e.preventDefault();
              alert('Vui lòng bấm "Dừng ghi âm" trước khi lưu.');
              return;
            }
            if (!recordedFile || !fileInput || !fileInput.files || fileInput.files.length === 0) {
              e.preventDefault();
              alert('Vui lòng ghi âm trước khi lưu.');
              return;
            }
          }
          if (mode === 'url' && (!urlInput || !urlInput.value.trim())) {
            e.preventDefault();
            alert('Vui lòng nhập đường dẫn URL âm thanh.');
          }
        });
      }

      const switchToAddTabBtn = document.getElementById('switchToAddAudioTabBtn');
      const audioModalTabAddBtn = document.getElementById('audioModalTabAddBtn');
      if (switchToAddTabBtn && audioModalTabAddBtn) {
        switchToAddTabBtn.addEventListener('click', function () {
          audioModalTabAddBtn.click();
        });
      }

      const addModalEl = document.getElementById('addVocabAudioModal');
      if (addModalEl) {
        addModalEl.addEventListener('hidden.bs.modal', function () {
          stopAllAudioPlayback();
          if (mediaRecorder && mediaRecorder.state === 'recording') {
            mediaRecorder.stop();
          }
          stopMicStream();
        });
      }

      // =====================================================
      // 4. Edit Audio Modal Population
      // =====================================================
      const editForm = document.getElementById('editVocabAudioForm');
      const editLabel = document.getElementById('editAudioLabelInput');
      const editAccent = document.getElementById('editAudioAccentInput');
      const editGender = document.getElementById('editAudioGenderInput');
      const editNote = document.getElementById('editAudioNoteInput');
      const editDefault = document.getElementById('editAudioDefaultCheck');
      const editUrlWrap = document.getElementById('editAudioUrlWrap');
      const editUrlInput = document.getElementById('editAudioUrlInput');

      document.querySelectorAll('.edit-vocab-audio-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
          if (editForm) editForm.action = btn.dataset.action || '';
          if (editLabel) editLabel.value = btn.dataset.label || '';
          if (editAccent) editAccent.value = btn.dataset.accent || '';
          if (editGender) editGender.value = btn.dataset.gender || '';
          if (editNote) editNote.value = btn.dataset.note || '';
          if (editDefault) editDefault.checked = btn.dataset.default === '1';

          const isUrl = btn.dataset.sourceType === 'url';
          if (editUrlWrap) editUrlWrap.classList.toggle('d-none', !isUrl);
          if (editUrlInput) {
            editUrlInput.required = isUrl;
            editUrlInput.value = isUrl ? (btn.dataset.audioUrl || '') : '';
          }
        });
      });

      // =====================================================
      // 5. Lesson Content Inline Rich-Text Editor
      // =====================================================
      const toggleLessonBtn = document.getElementById('toggleLessonEditorBtn');
      const openLessonEmptyBtn = document.getElementById('openLessonEditorEmptyBtn');
      const cancelLessonBtn = document.getElementById('cancelLessonEditorBtn');
      const lessonViewMode = document.getElementById('lessonContentViewMode');
      const lessonEditMode = document.getElementById('lessonContentEditMode');
      const lessonEditorSurface = document.getElementById('vocabLessonEditorSurface');
      const lessonHiddenInput = document.getElementById('vocabLessonContentHidden');
      const lessonForm = document.getElementById('vocabLessonContentForm');

      function openLessonEditor() {
        if (!lessonViewMode || !lessonEditMode) return;
        lessonViewMode.classList.add('d-none');
        lessonEditMode.classList.remove('d-none');
        if (lessonEditorSurface) {
          lessonEditorSurface.focus();
        }
      }

      function closeLessonEditor() {
        if (!lessonViewMode || !lessonEditMode) return;
        lessonEditMode.classList.add('d-none');
        lessonViewMode.classList.remove('d-none');
      }

      if (toggleLessonBtn) {
        toggleLessonBtn.addEventListener('click', function () {
          if (lessonEditMode && lessonEditMode.classList.contains('d-none')) {
            openLessonEditor();
          } else {
            closeLessonEditor();
          }
        });
      }

      if (openLessonEmptyBtn) {
        openLessonEmptyBtn.addEventListener('click', openLessonEditor);
      }

      if (cancelLessonBtn) {
        cancelLessonBtn.addEventListener('click', closeLessonEditor);
      }

      document.querySelectorAll('.lesson-toolbar-btn').forEach(function (btn) {
        btn.addEventListener('mousedown', function (e) {
          e.preventDefault(); // Keep text selection inside contenteditable
        });
        btn.addEventListener('click', function () {
          if (!lessonEditorSurface) return;
          lessonEditorSurface.focus();
          const cmd = btn.dataset.cmd;
          const val = btn.dataset.val || null;
          if (cmd) {
            document.execCommand(cmd, false, val);
          }
        });
      });

      if (lessonForm && lessonEditorSurface && lessonHiddenInput) {
        lessonForm.addEventListener('submit', function () {
          lessonHiddenInput.value = lessonEditorSurface.innerHTML;
        });
      }

      document.querySelectorAll('.toggle-version-preview-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
          const targetId = btn.dataset.previewTarget;
          if (!targetId) return;
          const el = document.getElementById(targetId);
          if (!el) return;
          const isHidden = el.classList.toggle('d-none');
          btn.textContent = isHidden ? '👁️ Xem trước' : '🙈 Ẩn xem trước';
        });
      });

      // =====================================================
      // 6. Horizontal Kanban/Timeline Stage Track Scroll Controls
      // =====================================================
      const stageTrack = document.getElementById('vocabStageTrack');
      const stageLeftBtn = document.getElementById('vocabStageScrollLeftBtn');
      const stageRightBtn = document.getElementById('vocabStageScrollRightBtn');
      const stageNavWrap = document.getElementById('vocabStageNavControls');

      function updateStageNavButtons() {
        if (!stageTrack || !stageLeftBtn || !stageRightBtn) return;
        const canScroll = stageTrack.scrollWidth > stageTrack.clientWidth + 4;
        if (stageNavWrap) {
          stageNavWrap.classList.toggle('d-none', !canScroll);
        }
        stageLeftBtn.disabled = stageTrack.scrollLeft <= 2;
        stageRightBtn.disabled = stageTrack.scrollLeft + stageTrack.clientWidth >= stageTrack.scrollWidth - 2;
      }

      if (stageTrack && stageLeftBtn && stageRightBtn) {
        stageLeftBtn.addEventListener('click', function () {
          stageTrack.scrollBy({ left: -330, behavior: 'smooth' });
        });
        stageRightBtn.addEventListener('click', function () {
          stageTrack.scrollBy({ left: 330, behavior: 'smooth' });
        });
        stageTrack.addEventListener('scroll', updateStageNavButtons);
        window.addEventListener('resize', updateStageNavButtons);
        updateStageNavButtons();
      }

      // =====================================================
      // 7. Insert Image / GIF / Video / YouTube into Lesson Editor
      // =====================================================
      const openImgGifBtn = document.getElementById('openInsertImageGifBtn');
      const openVideoBtn = document.getElementById('openInsertVideoBtn');
      const mediaModalEl = document.getElementById('insertLessonMediaModal');
      const mediaModalTitle = document.getElementById('insertLessonMediaModalLabel');
      const mediaModeUploadPill = document.getElementById('mediaModeUploadPill');
      const mediaModeUrlPill = document.getElementById('mediaModeUrlPill');
      const mediaUploadPanel = document.getElementById('lessonMediaUploadPanel');
      const mediaUrlPanel = document.getElementById('lessonMediaUrlPanel');
      const mediaFileInput = document.getElementById('lessonMediaFileInput');
      const mediaFileLabel = document.getElementById('lessonMediaFileLabel');
      const mediaFileHelp = document.getElementById('lessonMediaFileHelp');
      const mediaUrlInput = document.getElementById('lessonMediaUrlInput');
      const mediaUrlLabel = document.getElementById('lessonMediaUrlLabel');
      const mediaUrlHelp = document.getElementById('lessonMediaUrlHelp');
      const mediaCaptionInput = document.getElementById('lessonMediaCaptionInput');
      const mediaErrorBox = document.getElementById('lessonMediaErrorBox');
      const confirmInsertMediaBtn = document.getElementById('confirmInsertLessonMediaBtn');
      const uploadMediaEndpoint = "{{ route('vocabulary.lesson-media.upload', $activeWord->id) }}";
      const csrfToken = "{{ csrf_token() }}";

      let currentMediaKind = 'image'; // 'image' | 'video'
      let currentMediaSource = 'upload'; // 'upload' | 'url'
      let savedEditorRange = null;

      function saveEditorSelection() {
        const sel = window.getSelection();
        if (sel && sel.rangeCount > 0 && lessonEditorSurface && lessonEditorSurface.contains(sel.anchorNode)) {
          savedEditorRange = sel.getRangeAt(0).cloneRange();
        }
      }

      function showMediaError(msg) {
        if (!mediaErrorBox) return;
        if (!msg) {
          mediaErrorBox.classList.add('d-none');
          mediaErrorBox.textContent = '';
        } else {
          mediaErrorBox.textContent = msg;
          mediaErrorBox.classList.remove('d-none');
        }
      }

      function switchLessonMediaSource(src) {
        currentMediaSource = src;
        if (mediaModeUploadPill) mediaModeUploadPill.classList.toggle('active', src === 'upload');
        if (mediaModeUrlPill) mediaModeUrlPill.classList.toggle('active', src === 'url');
        if (mediaUploadPanel) mediaUploadPanel.classList.toggle('d-none', src !== 'upload');
        if (mediaUrlPanel) mediaUrlPanel.classList.toggle('d-none', src !== 'url');
        showMediaError('');
      }

      function openLessonMediaModal(kind) {
        saveEditorSelection();
        currentMediaKind = kind;
        switchLessonMediaSource('upload');
        if (mediaFileInput) mediaFileInput.value = '';
        if (mediaUrlInput) mediaUrlInput.value = '';
        if (mediaCaptionInput) mediaCaptionInput.value = '';
        showMediaError('');

        if (kind === 'video') {
          if (mediaModalTitle) mediaModalTitle.textContent = '🎬 Chèn Video minh họa hành động vào bài học';
          if (mediaFileInput) mediaFileInput.setAttribute('accept', 'video/mp4,video/webm,video/ogg,video/quicktime,.mp4,.webm,.ogg,.mov');
          if (mediaFileLabel) mediaFileLabel.innerHTML = 'Chọn tệp video ngắn <span class="text-danger">*</span>';
          if (mediaFileHelp) mediaFileHelp.textContent = 'Hỗ trợ MP4, WEBM, OGG, MOV (tối đa 30MB).';
          if (mediaUrlLabel) mediaUrlLabel.innerHTML = 'Link YouTube hoặc URL video (.mp4 / .webm) <span class="text-danger">*</span>';
          if (mediaUrlInput) mediaUrlInput.placeholder = 'https://www.youtube.com/watch?v=... hoặc https://.../action.mp4';
          if (mediaUrlHelp) mediaUrlHelp.textContent = 'Tự động nhúng trình phát cho link YouTube, YouTube Shorts hoặc file MP4/WEBM.';
        } else {
          if (mediaModalTitle) mediaModalTitle.textContent = '🖼️ Chèn Hình ảnh / ảnh động GIF vào bài học';
          if (mediaFileInput) mediaFileInput.setAttribute('accept', 'image/jpeg,image/png,image/webp,image/gif,.jpg,.jpeg,.png,.webp,.gif');
          if (mediaFileLabel) mediaFileLabel.innerHTML = 'Chọn tệp hình ảnh / GIF <span class="text-danger">*</span>';
          if (mediaFileHelp) mediaFileHelp.textContent = 'Hỗ trợ JPG, PNG, WEBP, GIF động (tối đa 30MB).';
          if (mediaUrlLabel) mediaUrlLabel.innerHTML = 'Đường dẫn URL hình ảnh / GIF <span class="text-danger">*</span>';
          if (mediaUrlInput) mediaUrlInput.placeholder = 'https://.../illustration.gif';
          if (mediaUrlHelp) mediaUrlHelp.textContent = 'Dán link trực tiếp tới ảnh tĩnh hoặc ảnh động GIF.';
        }

        if (mediaModalEl && window.bootstrap) {
          const modal = window.bootstrap.Modal.getInstance(mediaModalEl) || new window.bootstrap.Modal(mediaModalEl);
          modal.show();
        }
      }

      function escapeHtmlStr(str) {
        return String(str || '')
          .replace(/&/g, '&amp;')
          .replace(/</g, '&lt;')
          .replace(/>/g, '&gt;')
          .replace(/"/g, '&quot;');
      }

      function extractYouTubeId(url) {
        const match = String(url || '').match(
          /(?:youtube\.com\/(?:watch\?v=|shorts\/|embed\/)|youtu\.be\/)([A-Za-z0-9_-]{11})/
        );
        return match ? match[1] : null;
      }

      function insertHtmlAtEditorCursor(html) {
        if (!lessonEditorSurface) return;
        lessonEditorSurface.focus();
        const sel = window.getSelection();
        if (savedEditorRange && sel) {
          sel.removeAllRanges();
          sel.addRange(savedEditorRange);
        }
        document.execCommand('insertHTML', false, html);
        savedEditorRange = null;
      }

      function buildMediaFigureHtml(url, kind, caption) {
        const safeUrl = escapeHtmlStr(url);
        const safeCaption = escapeHtmlStr(caption);
        const captionTag = safeCaption ? '<figcaption>' + safeCaption + '</figcaption>' : '';

        if (kind === 'video') {
          const ytId = extractYouTubeId(url);
          if (ytId) {
            return (
              '<figure class="vocab-media-block" contenteditable="false">' +
                '<div class="vocab-video-embed-wrap">' +
                  '<iframe src="https://www.youtube.com/embed/' + ytId + '" allowfullscreen loading="lazy"></iframe>' +
                '</div>' +
                captionTag +
              '</figure><p><br></p>'
            );
          }
          return (
            '<figure class="vocab-media-block" contenteditable="false">' +
              '<video controls playsinline preload="metadata" src="' + safeUrl + '"></video>' +
              captionTag +
            '</figure><p><br></p>'
          );
        }

        return (
          '<figure class="vocab-media-block" contenteditable="false">' +
            '<img src="' + safeUrl + '" alt="' + (safeCaption || 'Minh họa từ vựng') + '" loading="lazy">' +
            captionTag +
          '</figure><p><br></p>'
        );
      }

      if (openImgGifBtn) {
        openImgGifBtn.addEventListener('mousedown', function (e) { e.preventDefault(); });
        openImgGifBtn.addEventListener('click', function () { openLessonMediaModal('image'); });
      }
      if (openVideoBtn) {
        openVideoBtn.addEventListener('mousedown', function (e) { e.preventDefault(); });
        openVideoBtn.addEventListener('click', function () { openLessonMediaModal('video'); });
      }
      if (mediaModeUploadPill) {
        mediaModeUploadPill.addEventListener('click', function () { switchLessonMediaSource('upload'); });
      }
      if (mediaModeUrlPill) {
        mediaModeUrlPill.addEventListener('click', function () { switchLessonMediaSource('url'); });
      }

      if (confirmInsertMediaBtn) {
        confirmInsertMediaBtn.addEventListener('click', async function () {
          showMediaError('');
          const caption = mediaCaptionInput ? mediaCaptionInput.value.trim() : '';

          if (currentMediaSource === 'url') {
            const url = mediaUrlInput ? mediaUrlInput.value.trim() : '';
            if (!url || !/^https?:\/\//i.test(url)) {
              showMediaError('Vui lòng nhập đường dẫn URL hợp lệ bắt đầu bằng http:// hoặc https://');
              return;
            }
            const html = buildMediaFigureHtml(url, currentMediaKind, caption);
            if (mediaModalEl && window.bootstrap) {
              const modal = window.bootstrap.Modal.getInstance(mediaModalEl);
              if (modal) modal.hide();
            }
            setTimeout(function () { insertHtmlAtEditorCursor(html); }, 120);
            return;
          }

          // Upload file via AJAX
          const file = mediaFileInput && mediaFileInput.files ? mediaFileInput.files[0] : null;
          if (!file) {
            showMediaError('Vui lòng chọn tệp để tải lên.');
            return;
          }

          const formData = new FormData();
          formData.append('media_file', file);
          formData.append('_token', csrfToken);

          confirmInsertMediaBtn.disabled = true;
          const prevLabel = confirmInsertMediaBtn.textContent;
          confirmInsertMediaBtn.textContent = '⏳ Đang tải lên...';

          try {
            const res = await fetch(uploadMediaEndpoint, {
              method: 'POST',
              headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
              body: formData,
            });
            const data = await res.json();
            if (!res.ok) {
              const errMsg = (data && data.errors && data.errors.media_file && data.errors.media_file[0])
                || (data && data.message)
                || 'Tải tệp thất bại. Vui lòng thử lại.';
              showMediaError(errMsg);
              return;
            }

            const html = buildMediaFigureHtml(data.url, data.type || currentMediaKind, caption);
            if (mediaModalEl && window.bootstrap) {
              const modal = window.bootstrap.Modal.getInstance(mediaModalEl);
              if (modal) modal.hide();
            }
            setTimeout(function () { insertHtmlAtEditorCursor(html); }, 120);
          } catch (err) {
            showMediaError('Có lỗi kết nối khi tải tệp lên. Vui lòng thử lại.');
          } finally {
            confirmInsertMediaBtn.disabled = false;
            confirmInsertMediaBtn.textContent = prevLabel;
          }
        });
      }

      // =====================================================
      // 8. Real-time Study Session Stopwatch + Guided 5-Step Flow (A + B Synced)
      // =====================================================
      const studyDisplay = document.getElementById('vocabStudyTimerDisplay');
      const guidedTimerMirror = document.getElementById('guidedStudyTimerMirror');
      const studyStartPauseBtn = document.getElementById('vocabStudyStartPauseBtn');
      const studySaveBtn = document.getElementById('vocabStudySaveBtn');
      const studyResetBtn = document.getElementById('vocabStudyResetBtn');
      const studySecondsInput = document.getElementById('studySessionSecondsInput');
      const studyCompletedStepsInput = document.getElementById('studyCompletedStepsInput');
      const studyTotalStepsInput = document.getElementById('studyTotalStepsInput');
      const studyModeHiddenInput = document.getElementById('studyModeHiddenInput');
      const studyStepKeysHiddenInput = document.getElementById('studyStepKeysHiddenInput');
      const studyPersonalExampleHidden = document.getElementById('studyPersonalExampleHidden');
      const studySaveExampleHidden = document.getElementById('studySaveExampleHidden');
      const studyForm = document.getElementById('vocabStudySessionForm');
      const sidebarStepsBadge = document.getElementById('sidebarStudyStepsBadge');
      const sidebarCheckboxes = Array.from(document.querySelectorAll('.sidebar-step-checkbox'));

      const targetWordLower = "{{ mb_strtolower(trim($activeWord->word), 'UTF-8') }}";
      const targetWordRaw = "{{ trim($activeWord->word) }}";

      let studyElapsedSec = 0;
      let studyTimerHandle = null;
      let isStudyRunning = false;
      const completedStudySteps = new Set();

      function formatStudyTime(sec) {
        const hrs = Math.floor(sec / 3600);
        const mins = Math.floor((sec % 3600) / 60);
        const secs = sec % 60;
        return hrs > 0
          ? String(hrs).padStart(2, '0') + ':' + String(mins).padStart(2, '0') + ':' + String(secs).padStart(2, '0')
          : String(mins).padStart(2, '0') + ':' + String(secs).padStart(2, '0');
      }

      function renderStudyTimer() {
        const formatted = formatStudyTime(studyElapsedSec);
        if (studyDisplay) studyDisplay.textContent = formatted;
        if (guidedTimerMirror) guidedTimerMirror.textContent = formatted;
        if (studySecondsInput) studySecondsInput.value = String(studyElapsedSec);
        if (studySaveBtn) {
          const canSave = studyElapsedSec > 0;
          studySaveBtn.disabled = !canSave;
          studySaveBtn.style.opacity = canSave ? '1' : '0.5';
        }
        if (studyResetBtn) {
          studyResetBtn.classList.toggle('d-none', studyElapsedSec === 0);
        }
      }

      function startStudyTimer() {
        if (isStudyRunning) return;
        isStudyRunning = true;
        if (studyStartPauseBtn) {
          studyStartPauseBtn.textContent = '⏸ Tạm dừng';
          studyStartPauseBtn.style.setProperty('background', '#d97706', 'important');
        }
        studyTimerHandle = setInterval(function () {
          studyElapsedSec++;
          renderStudyTimer();
        }, 1000);
      }

      function pauseStudyTimer() {
        isStudyRunning = false;
        if (studyTimerHandle) {
          clearInterval(studyTimerHandle);
          studyTimerHandle = null;
        }
        if (studyStartPauseBtn) {
          studyStartPauseBtn.textContent = studyElapsedSec > 0 ? '▶ Tiếp tục học' : '▶ Bắt đầu học';
          studyStartPauseBtn.style.setProperty('background', '#0284c7', 'important');
        }
      }

      function syncStepProgressUI() {
        const count = completedStudySteps.size;
        if (sidebarStepsBadge) sidebarStepsBadge.textContent = count + '/5 bước';
        if (studyCompletedStepsInput) studyCompletedStepsInput.value = String(count);

        sidebarCheckboxes.forEach(function (cb) {
          const st = Number(cb.dataset.step);
          const done = completedStudySteps.has(st);
          cb.checked = done;
          const labelEl = cb.closest('.study-checklist-item');
          if (labelEl) labelEl.classList.toggle('is-done', done);
        });

        document.querySelectorAll('#guidedStepPillsRow .guided-step-pill').forEach(function (pill) {
          const st = Number(pill.dataset.gotoStep);
          pill.classList.toggle('is-completed', completedStudySteps.has(st));
        });
      }

      function markStepDone(stepNum, isDone) {
        if (isDone) completedStudySteps.add(stepNum);
        else completedStudySteps.delete(stepNum);
        syncStepProgressUI();
      }

      sidebarCheckboxes.forEach(function (cb) {
        cb.addEventListener('change', function () {
          const st = Number(cb.dataset.step);
          if (cb.checked && !isStudyRunning && studyElapsedSec === 0) {
            startStudyTimer();
          }
          markStepDone(st, cb.checked);
        });
      });

      if (studyStartPauseBtn) {
        studyStartPauseBtn.addEventListener('click', function () {
          if (isStudyRunning) pauseStudyTimer();
          else startStudyTimer();
        });
      }

      if (studyResetBtn) {
        studyResetBtn.addEventListener('click', function () {
          pauseStudyTimer();
          studyElapsedSec = 0;
          completedStudySteps.clear();
          syncStepProgressUI();
          renderStudyTimer();
        });
      }

      if (studyForm) {
        studyForm.addEventListener('submit', function (e) {
          if (studyElapsedSec <= 0) {
            e.preventDefault();
            return;
          }
          pauseStudyTimer();
          if (studySecondsInput) studySecondsInput.value = String(studyElapsedSec);
          if (studyCompletedStepsInput) studyCompletedStepsInput.value = String(completedStudySteps.size);
          if (studyStepKeysHiddenInput) studyStepKeysHiddenInput.value = Array.from(completedStudySteps).sort((a, b) => a - b).join(',');
        });
      }

      // --- Guided Study Modal (Phương án A) ---
      const guidedModalEl = document.getElementById('guidedStudyModal');
      const guidedQuickSwitch = document.getElementById('guidedQuickModeSwitch');
      const guidedPrevBtn = document.getElementById('guidedPrevStepBtn');
      const guidedNextBtn = document.getElementById('guidedNextStepBtn');
      const guidedFinishBtn = document.getElementById('guidedFinishSaveBtn');
      const guidedPills = Array.from(document.querySelectorAll('#guidedStepPillsRow .guided-step-pill'));
      const guidedPanes = Array.from(document.querySelectorAll('#guidedStudyModal .guided-step-pane'));

      let currentGuidedStep = 1;
      let listenCount = 0;

      function getMaxGuidedStep() {
        return (guidedQuickSwitch && guidedQuickSwitch.checked) ? 2 : 5;
      }

      function renderGuidedStep() {
        const maxStep = getMaxGuidedStep();
        if (currentGuidedStep > maxStep) currentGuidedStep = maxStep;

        document.querySelectorAll('.guided-full-only').forEach(function (el) {
          el.classList.toggle('d-none', maxStep === 2);
        });

        guidedPills.forEach(function (pill) {
          const st = Number(pill.dataset.gotoStep);
          pill.classList.toggle('is-active', st === currentGuidedStep);
        });

        guidedPanes.forEach(function (pane) {
          const st = Number(pane.dataset.stepPane);
          pane.classList.toggle('d-none', st !== currentGuidedStep);
        });

        if (guidedPrevBtn) guidedPrevBtn.disabled = currentGuidedStep <= 1;
        const isLast = currentGuidedStep >= maxStep;
        if (guidedNextBtn) guidedNextBtn.classList.toggle('d-none', isLast);
        if (guidedFinishBtn) guidedFinishBtn.classList.toggle('d-none', !isLast);

        // Auto-mark Step 2 when viewed
        if (currentGuidedStep === 2) {
          markStepDone(2, true);
        }
      }

      if (guidedModalEl) {
        guidedModalEl.addEventListener('shown.bs.modal', function () {
          startStudyTimer();
          renderGuidedStep();
        });
      }

      if (guidedQuickSwitch) {
        guidedQuickSwitch.addEventListener('change', renderGuidedStep);
      }

      guidedPills.forEach(function (pill) {
        pill.addEventListener('click', function () {
          currentGuidedStep = Number(pill.dataset.gotoStep);
          renderGuidedStep();
        });
      });

      if (guidedPrevBtn) {
        guidedPrevBtn.addEventListener('click', function () {
          if (currentGuidedStep > 1) {
            currentGuidedStep--;
            renderGuidedStep();
          }
        });
      }

      if (guidedNextBtn) {
        guidedNextBtn.addEventListener('click', function () {
          if (currentGuidedStep === 1 && listenCount === 0) {
            markStepDone(1, true);
          }
          if (currentGuidedStep < getMaxGuidedStep()) {
            currentGuidedStep++;
            renderGuidedStep();
          }
        });
      }

      // Step 1: Listen buttons
      const guidedListenBadge = document.getElementById('guidedListenCounterBadge');
      const guidedPlayMainBtn = document.getElementById('guidedPlayMainAudioBtn');
      const guidedStep3ListenBtn = document.getElementById('guidedStep3ListenBtn');

      function recordListenHit() {
        listenCount++;
        if (guidedListenBadge) {
          guidedListenBadge.textContent = 'Đã nghe: ' + listenCount + ' lần';
        }
        if (listenCount >= 1) {
          markStepDone(1, true);
        }
      }

      if (guidedPlayMainBtn && speakBtn) {
        guidedPlayMainBtn.addEventListener('click', function () {
          speakBtn.click();
          recordListenHit();
        });
      }
      if (guidedStep3ListenBtn && speakBtn) {
        guidedStep3ListenBtn.addEventListener('click', function () {
          speakBtn.click();
        });
      }

      document.querySelectorAll('.guided-play-saved-audio-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
          const url = btn.dataset.audioUrl;
          if (!url) return;
          stopAllAudioPlayback();
          activeAudio = new Audio(url);
          activeAudio.play().catch(function () {});
          recordListenHit();
        });
      });

      // Step 3: Active spelling check
      const guidedSpellingInput = document.getElementById('guidedSpellingInput');
      const guidedCheckSpellingBtn = document.getElementById('guidedCheckSpellingBtn');
      const guidedSpellingFeedback = document.getElementById('guidedSpellingFeedback');
      const guidedStep3HintBtn = document.getElementById('guidedStep3HintBtn');
      const guidedStep3HintText = document.getElementById('guidedStep3HintText');

      if (guidedStep3HintBtn && guidedStep3HintText) {
        guidedStep3HintBtn.addEventListener('click', function () {
          const masked = targetWordRaw.length <= 2
            ? targetWordRaw[0] + '_'
            : targetWordRaw[0] + ' ' + '_ '.repeat(targetWordRaw.length - 2) + targetWordRaw[targetWordRaw.length - 1];
          guidedStep3HintText.textContent = masked;
          guidedStep3HintText.classList.remove('d-none');
        });
      }

      function checkGuidedSpelling() {
        if (!guidedSpellingInput || !guidedSpellingFeedback) return;
        const val = guidedSpellingInput.value.trim().toLowerCase();
        if (!val) {
          guidedSpellingFeedback.innerHTML = '<span class="text-warning">⚠️ Hãy nhập từ tiếng Anh trước khi kiểm tra.</span>';
          return;
        }
        if (val === targetWordLower) {
          guidedSpellingFeedback.innerHTML = '<span class="text-success">✅ Chính xác tuyệt đối! Bạn đã nhớ mặt chữ "' + targetWordRaw + '".</span>';
          markStepDone(3, true);
        } else {
          guidedSpellingFeedback.innerHTML = '<span class="text-danger">❌ Chưa đúng (bạn gõ "' + val + '"). Hãy nghe lại âm thanh và thử lại nhé!</span>';
        }
      }

      if (guidedCheckSpellingBtn) guidedCheckSpellingBtn.addEventListener('click', checkGuidedSpelling);
      if (guidedSpellingInput) {
        guidedSpellingInput.addEventListener('keydown', function (e) {
          if (e.key === 'Enter') { e.preventDefault(); checkGuidedSpelling(); }
        });
      }

      // Step 4: Personal example sentence
      const guidedExampleInput = document.getElementById('guidedPersonalExampleInput');
      const guidedExampleFeedback = document.getElementById('guidedExampleHintFeedback');
      const guidedSaveExampleCheck = document.getElementById('guidedSaveExampleToLessonCheck');

      if (guidedExampleInput && guidedExampleFeedback) {
        guidedExampleInput.addEventListener('input', function () {
          const text = guidedExampleInput.value.trim();
          const hasWord = text.toLowerCase().includes(targetWordLower);
          if (text.length >= 8 && hasWord) {
            guidedExampleFeedback.innerHTML = '<span class="text-success fw-semibold">✅ Tuyệt vời! Câu ví dụ của bạn đã dùng đúng từ "' + targetWordRaw + '".</span>';
            markStepDone(4, true);
          } else if (text.length > 0 && !hasWord) {
            guidedExampleFeedback.innerHTML = '<span class="text-warning">💡 Hãy chắc chắn câu của bạn có chứa từ <strong>' + targetWordRaw + '</strong> nhé.</span>';
          } else {
            guidedExampleFeedback.innerHTML = 'Hãy gõ ít nhất 1 câu hoàn chỉnh có chứa từ <strong>' + targetWordRaw + '</strong>.';
          }
        });
      }

      // Step 5: Quick recall check
      const guidedRecallInput = document.getElementById('guidedRecallInput');
      const guidedCheckRecallBtn = document.getElementById('guidedCheckRecallBtn');
      const guidedRecallFeedback = document.getElementById('guidedRecallFeedback');

      function checkGuidedRecall() {
        if (!guidedRecallInput || !guidedRecallFeedback) return;
        const val = guidedRecallInput.value.trim().toLowerCase();
        if (val === targetWordLower) {
          guidedRecallFeedback.innerHTML = '<span class="text-success">🎉 Xuất sắc! Bạn đã hoàn thành trọn vẹn 5 bước học từ "' + targetWordRaw + '".</span>';
          markStepDone(5, true);
        } else {
          guidedRecallFeedback.innerHTML = '<span class="text-danger">❌ Chưa đúng, thử nhớ lại xem nhé!</span>';
        }
      }

      if (guidedCheckRecallBtn) guidedCheckRecallBtn.addEventListener('click', checkGuidedRecall);
      if (guidedRecallInput) {
        guidedRecallInput.addEventListener('keydown', function (e) {
          if (e.key === 'Enter') { e.preventDefault(); checkGuidedRecall(); }
        });
      }

      // Finish & Save from Guided Study Modal
      if (guidedFinishBtn && studyForm) {
        guidedFinishBtn.addEventListener('click', function () {
          if (studyElapsedSec <= 0) studyElapsedSec = 60; // ensure at least 1 minute logged on completion
          const isQuick = !!(guidedQuickSwitch && guidedQuickSwitch.checked);
          if (studySecondsInput) studySecondsInput.value = String(studyElapsedSec);
          if (studyCompletedStepsInput) studyCompletedStepsInput.value = String(completedStudySteps.size);
          if (studyTotalStepsInput) studyTotalStepsInput.value = isQuick ? '2' : '5';
          if (studyModeHiddenInput) studyModeHiddenInput.value = isQuick ? 'quick' : 'guided';
          if (studyStepKeysHiddenInput) studyStepKeysHiddenInput.value = Array.from(completedStudySteps).sort((a, b) => a - b).join(',');
          if (studyPersonalExampleHidden && guidedExampleInput) {
            studyPersonalExampleHidden.value = guidedExampleInput.value.trim();
          }
          if (studySaveExampleHidden && guidedSaveExampleCheck) {
            studySaveExampleHidden.value = guidedSaveExampleCheck.checked ? '1' : '0';
          }
          const detailsHidden = document.getElementById('studySessionDetailsHidden');
          if (detailsHidden) {
            const spellVal = guidedSpellingInput ? guidedSpellingInput.value.trim() : '';
            const recallVal = guidedRecallInput ? guidedRecallInput.value.trim() : '';
            detailsHidden.value = JSON.stringify({
              listen_count: listenCount,
              spelling_answer: spellVal || null,
              spelling_correct: spellVal ? (spellVal.toLowerCase() === targetWordLower) : null,
              recall_answer: recallVal || null,
              recall_correct: recallVal ? (recallVal.toLowerCase() === targetWordLower) : null,
            });
          }
          pauseStudyTimer();
          studyForm.submit();
        });
      }

      // --- Populate Study Session Detail Modal on click ---
      const detailDateEl = document.getElementById('studySessionDetailDate');
      const detailModeEl = document.getElementById('studySessionDetailMode');
      const detailDurEl = document.getElementById('studySessionDetailDuration');
      const detailStepsEl = document.getElementById('studySessionDetailSteps');
      const detailStepsListEl = document.getElementById('studySessionDetailStepsList');

      const stepDefinitions = [
        { num: 1, title: '1. 🎧 Nghe & nhại phát âm' },
        { num: 2, title: '2. 🖼️ Nắm nghĩa & hình ảnh minh họa' },
        { num: 3, title: '3. ✍️ Luyện gõ chính tả' },
        { num: 4, title: '4. 💬 Tự đặt câu ví dụ' },
        { num: 5, title: '5. ✅ Gợi nhớ nhanh & khóa kiến thức' },
      ];

      document.querySelectorAll('.view-study-session-card').forEach(function (card) {
        card.addEventListener('click', function () {
          let sess = null;
          try { sess = JSON.parse(card.dataset.session || '{}'); } catch (e) { sess = {}; }
          if (!sess) return;

          if (detailDateEl) detailDateEl.textContent = 'Thời điểm: ' + (sess.date || '—');
          if (detailModeEl) detailModeEl.textContent = sess.mode_label || '—';
          if (detailDurEl) detailDurEl.textContent = '+' + (sess.duration_minutes || 1) + 'p (' + (sess.duration_text || '00:00') + ')';
          if (detailStepsEl) detailStepsEl.textContent = (sess.completed_steps || 0) + '/' + (sess.total_steps || 5) + ' bước';

          if (detailStepsListEl) {
            const doneKeys = Array.isArray(sess.step_keys) ? sess.step_keys.map(Number) : [];
            const details = sess.details || {};
            const totalToShow = (sess.mode_key === 'quick' && (sess.total_steps || 5) <= 2) ? 2 : 5;

            let html = '';
            stepDefinitions.slice(0, totalToShow).forEach(function (sd) {
              const isDone = doneKeys.includes(sd.num);
              let extraInfo = '';

              if (sd.num === 1 && details.listen_count > 0) {
                extraInfo = '<div class="small text-muted mt-1">🔊 Số lần nghe phát âm: <strong>' + details.listen_count + ' lần</strong></div>';
              }
              if (sd.num === 3 && details.spelling_answer) {
                const badge = details.spelling_correct
                  ? '<span class="badge bg-success ms-1">Đúng</span>'
                  : '<span class="badge bg-danger ms-1">Chưa đúng</span>';
                extraInfo = '<div class="small text-muted mt-1">✍️ Đã gõ: <strong class="font-monospace text-dark">' + escapeHtmlStr(details.spelling_answer) + '</strong>' + badge + '</div>';
              }
              if (sd.num === 4 && sess.personal_example) {
                extraInfo = '<div class="small mt-1 p-2 rounded" style="background: #ffffff; border: 1px solid #e2e8f0; color: #1e293b;">💬 <em>"' + escapeHtmlStr(sess.personal_example) + '"</em></div>';
              }
              if (sd.num === 5 && details.recall_answer) {
                const badge = details.recall_correct
                  ? '<span class="badge bg-success ms-1">Đúng</span>'
                  : '<span class="badge bg-danger ms-1">Chưa đúng</span>';
                extraInfo = '<div class="small text-muted mt-1">✅ Gợi nhớ: <strong class="font-monospace text-dark">' + escapeHtmlStr(details.recall_answer) + '</strong>' + badge + '</div>';
              }

              html +=
                '<div class="p-2 rounded-3 border" style="background: ' + (isDone ? '#f0fdf4' : '#f8fafc') + '; border-color: ' + (isDone ? '#bbf7d0' : '#e2e8f0') + ' !important;">' +
                  '<div class="d-flex justify-content-between align-items-center gap-2">' +
                    '<span class="fw-semibold text-dark" style="font-size: 13px;">' + sd.title + '</span>' +
                    '<span class="badge rounded-pill" style="background: ' + (isDone ? '#dcfce7' : '#e2e8f0') + '; color: ' + (isDone ? '#166534' : '#64748b') + '; font-size: 10.5px;">' +
                      (isDone ? '✓ Hoàn thành' : '○ Chưa làm') +
                    '</span>' +
                  '</div>' +
                  extraInfo +
                '</div>';
            });

            detailStepsListEl.innerHTML = html;
          }
        });
      });
    });
  </script>
@endsection
