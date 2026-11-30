<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <title>{{ $assessment->title }}</title>
  <style>
    body {
      font-family: "DejaVu Sans", sans-serif;
      font-size: 11px;
      color: #1e293b;
      line-height: 1.5;
      margin: 18px 22px;
    }
    .header { text-align: center; border-bottom: 2px solid #1e3a8a; padding-bottom: 10px; margin-bottom: 14px; }
    .header h1 { font-size: 16px; color: #1e3a8a; margin: 0 0 6px; }
    .meta { font-size: 9.5px; color: #475569; }
    .student-box {
      border: 1px solid #cbd5e1;
      background: #f8fafc;
      padding: 8px 12px;
      margin-bottom: 14px;
      font-size: 10.5px;
    }
    .section-title {
      background: #eff6ff;
      border-left: 4px solid #2563eb;
      color: #1e3a8a;
      font-weight: bold;
      font-size: 12px;
      padding: 6px 10px;
      margin: 14px 0 8px;
    }
    .passage-box {
      border: 1px solid #cbd5e1;
      background: #f8fafc;
      padding: 8px 12px;
      margin-bottom: 10px;
      font-size: 10.5px;
    }
    .passage-title { font-weight: bold; color: #0f766e; margin-bottom: 4px; }
    .question-block { margin-bottom: 10px; page-break-inside: avoid; }
    .q-title { font-weight: bold; margin-bottom: 4px; }
    .q-meta { font-weight: normal; font-size: 9.5px; color: #64748b; }
    .options-list { margin: 2px 0 4px 16px; }
    .option-row { margin-bottom: 2px; }
    .answer-box {
      margin: 4px 0 0 16px;
      padding: 4px 8px;
      background: #f0fdf4;
      border-left: 3px solid #16a34a;
      font-size: 10px;
    }
    .answer-key { color: #15803d; font-weight: bold; }
    .explanation { color: #475569; font-style: italic; margin-top: 2px; }
    .blank-lines { margin: 4px 0 6px 16px; color: #94a3b8; }
  </style>
</head>
<body>
  <div class="header">
    <h1>{{ $assessment->title }}</h1>
    <div class="meta">
      {{ $includeAnswers ? 'BẢN CÓ ĐÁP ÁN & LỜI GIẢI' : 'BẢN ĐỀ THI (HỌC VIÊN)' }}
      &nbsp;|&nbsp; Số câu: {{ $assessment->details->count() }}
      &nbsp;|&nbsp; Thời gian: {{ (int) ($assessment->duration ?: 30) }} phút
      &nbsp;|&nbsp; Tổng điểm: {{ (float) ($assessment->total_points ?: $assessment->details->sum('point')) }}
      &nbsp;|&nbsp; Đạt ≥ {{ (int) ($assessment->passing_score ?: 50) }}%
    </div>
  </div>

  @if(!$includeAnswers)
    <div class="student-box">
      Họ và tên: ........................................................................
      &nbsp;&nbsp;&nbsp; Ngày thi: ....../....../20......
      &nbsp;&nbsp;&nbsp; Điểm: ............
    </div>
  @endif

  @php
    $currentSection = null;
    $printedPassages = [];
    $qNum = 1;
  @endphp

  @foreach($assessment->details as $detail)
    @php
      $secTitle = trim((string) ($detail->section_title ?: 'Phần chung'));
      $qType = $detail->question_type ?: 'fill_blank';
      $pointStr = rtrim(rtrim(number_format((float) ($detail->point ?: 1), 2, '.', ''), '0'), '.');
    @endphp

    @if($secTitle !== $currentSection)
      @php $currentSection = $secTitle; @endphp
      <div class="section-title">{{ $secTitle }}</div>
    @endif

    @if($qType === 'reading_group' && !empty($detail->passage_group) && !isset($printedPassages[$detail->passage_group]) && !empty($detail->passage_content))
      @php $printedPassages[$detail->passage_group] = true; @endphp
      <div class="passage-box">
        <div class="passage-title">Passage [{{ $detail->passage_group }}]:</div>
        <div>{!! nl2br(e($detail->passage_content)) !!}</div>
      </div>
    @endif

    <div class="question-block">
      <div class="q-title">
        Câu {{ $qNum }} <span class="q-meta">[{{ $qType }}] [{{ $pointStr }}đ]:</span>
        {!! nl2br(e($detail->question)) !!}
      </div>

      @if(in_array($qType, ['single_choice', 'multiple_choice', 'reading_group'], true) && is_array($detail->options) && !empty($detail->options))
        <div class="options-list">
          @foreach($detail->options as $opt)
            <div class="option-row"><strong>{{ $opt['key'] ?? '' }}.</strong> {{ $opt['text'] ?? '' }}</div>
          @endforeach
        </div>
      @elseif($qType === 'true_false')
        @php $tfOpts = is_array($detail->options) && !empty($detail->options) ? $detail->options : ['True', 'False']; @endphp
        <div class="options-list">
          @foreach($tfOpts as $o)
            [ &nbsp; ] {{ $o }} &nbsp;&nbsp;&nbsp;&nbsp;
          @endforeach
        </div>
      @elseif($qType === 'matching' && is_array($detail->options))
        @php
          $left = $detail->options['left'] ?? [];
          $right = $detail->options['right'] ?? [];
          $leftStr = implode('; ', array_map(fn ($i) => ($i['key'] ?? '') . ':' . ($i['text'] ?? ''), $left));
          $rightStr = implode('; ', array_map(fn ($i) => ($i['key'] ?? '') . ':' . ($i['text'] ?? ''), $right));
        @endphp
        <div class="options-list">
          <div><strong>Left:</strong> {{ $leftStr }}</div>
          <div><strong>Right:</strong> {{ $rightStr }}</div>
        </div>
      @elseif($qType === 'essay' && !$includeAnswers)
        <div class="blank-lines">
          ........................................................................................................................................<br>
          ........................................................................................................................................<br>
          ........................................................................................................................................
        </div>
      @elseif($qType === 'fill_blank' && !$includeAnswers)
        <div class="blank-lines">Trả lời: ........................................................................</div>
      @endif

      @if($includeAnswers)
        <div class="answer-box">
          @if(!empty($detail->answer))
            <div class="answer-key">Đáp án: {{ $detail->answer }}</div>
          @endif
          @if(!empty($detail->explanation))
            <div class="explanation">Giải thích: {{ $detail->explanation }}</div>
          @endif
        </div>
      @endif
    </div>

    @php $qNum++; @endphp
  @endforeach
</body>
</html>
