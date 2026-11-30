<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>Sổ tay Lịch sử Ôn tập (A5)</title>
  <style>
    @page {
      size: A5 portrait;
      margin: 10mm 10mm 12mm 13mm;
    }
    body {
      font-family: "DejaVu Sans", sans-serif;
      font-size: 9.5pt;
      color: #1e293b;
      margin: 0;
      padding: 0;
      background: #ffffff;
    }
    .page-sheet {
      page-break-after: always;
      position: relative;
      min-height: 182mm;
      border-left: 2px solid #fda4af;
      padding-left: 8mm;
      padding-bottom: 10mm;
    }
    .page-sheet:last-child {
      page-break-after: auto;
    }
    .page-cover {
      background: #1e293b;
      color: #f8fafc;
      border-left: 6px solid #3b82f6;
      padding: 12mm 9mm;
      border-radius: 6px;
      min-height: 174mm;
    }
    .cover-badge {
      display: inline-block;
      padding: 3px 9px;
      border-radius: 12px;
      background: #312e81;
      color: #c7d2fe;
      font-size: 8pt;
      font-weight: bold;
    }
    .cover-title {
      font-size: 17pt;
      font-weight: bold;
      margin: 14px 0 6px;
      line-height: 1.3;
      color: #ffffff;
    }
    .cover-sub {
      font-size: 9.5pt;
      color: #cbd5e1;
      margin-bottom: 16px;
    }
    .kpi-table {
      width: 100%;
      border-collapse: separate;
      border-spacing: 6px;
      margin-top: 10px;
    }
    .kpi-cell {
      background: #334155;
      border-radius: 6px;
      padding: 8px;
      text-align: center;
      width: 50%;
    }
    .kpi-val {
      font-size: 14pt;
      font-weight: bold;
      color: #93c5fd;
    }
    .kpi-lbl {
      font-size: 8pt;
      color: #cbd5e1;
      margin-top: 2px;
    }
    .page-header {
      border-bottom: 1.5px solid #cbd5e1;
      padding-bottom: 4px;
      margin-bottom: 8px;
    }
    .page-header-title {
      font-size: 10.5pt;
      font-weight: bold;
      color: #1d4ed8;
    }
    .page-header-sub {
      font-size: 8pt;
      color: #64748b;
      float: right;
    }
    .session-card {
      border: 1px solid #e2e8f0;
      border-radius: 5px;
      padding: 5px 7px;
      margin-bottom: 6px;
      background: #f8fafc;
    }
    .word-table {
      width: 100%;
      border-collapse: collapse;
    }
    .word-table td {
      padding: 4.5px 3px;
      border-bottom: 1px dotted #cbd5e1;
      vertical-align: top;
      font-size: 8.8pt;
      line-height: 1.35;
    }
    .badge {
      display: inline-block;
      padding: 1.5px 6px;
      border-radius: 4px;
      font-size: 7.5pt;
      font-weight: bold;
    }
    .badge-ok { background: #dcfce7; color: #166534; }
    .badge-bad { background: #fee2e2; color: #991b1b; }
    .badge-skip { background: #fef3c7; color: #92400e; }
    .page-footer {
      position: absolute;
      bottom: 0;
      left: 8mm;
      right: 0;
      border-top: 1px dashed #cbd5e1;
      padding-top: 4px;
      font-size: 7.5pt;
      color: #64748b;
    }
    .page-footer-right {
      float: right;
    }
  </style>
</head>
<body>
  @foreach($pages as $pageIdx => $page)
    @if($page['type'] === 'cover')
      <div class="page-sheet page-cover">
        <span class="cover-badge">NOTEBOOK • KHỔ A5</span>
        <span style="float: right; font-size: 8pt; color: #94a3b8;">{{ $generatedAt }}</span>

        <div class="cover-title">{{ $page['title'] }}</div>
        <div class="cover-sub">{{ $page['subtitle'] }}</div>

        <table class="kpi-table">
          <tr>
            <td class="kpi-cell">
              <div class="kpi-val">{{ $stats['session_count'] }}</div>
              <div class="kpi-lbl">Phiên đã ôn</div>
            </td>
            <td class="kpi-cell">
              <div class="kpi-val" style="color: #86efac;">{{ $stats['accuracy_pct'] }}%</div>
              <div class="kpi-lbl">Tỷ lệ chính xác</div>
            </td>
          </tr>
          <tr>
            <td class="kpi-cell">
              <div class="kpi-val" style="color: #fde68a;">{{ $stats['total_attempts'] }}</div>
              <div class="kpi-lbl">Lượt từ đã ôn</div>
            </td>
            <td class="kpi-cell">
              <div class="kpi-val" style="color: #fca5a5;">{{ $stats['wrong_attempts'] }}</div>
              <div class="kpi-lbl">Lượt sai / bỏ qua</div>
            </td>
          </tr>
        </table>

        <div style="margin-top: 22mm; border-top: 1px solid #475569; padding-top: 8px; font-size: 8.8pt; color: #cbd5e1;">
          <div>Học viên: <strong style="color: #ffffff;">{{ $userName }}</strong></div>
          <div style="margin-top: 4px;">Tổng thời gian ôn: <strong style="color: #ffffff;">{{ $stats['total_minutes'] }} phút {{ $stats['total_seconds_rem'] }} giây</strong></div>
        </div>

        <div style="position: absolute; bottom: 8mm; left: 9mm; right: 9mm; font-size: 7.5pt; color: #94a3b8;">
          <span>GB EnglishHub</span>
          <span style="float: right;">Trang 1 / {{ $totalPages }}</span>
        </div>
      </div>

    @elseif($page['type'] === 'sessions')
      <div class="page-sheet">
        <div class="page-header">
          <span class="page-header-sub">Khổ A5</span>
          <span class="page-header-title">{{ $page['title'] }}</span>
        </div>

        @foreach($page['sessions'] as $sess)
          @php
            $sMins = intdiv((int) $sess->duration_seconds, 60);
            $sSecs = (int) $sess->duration_seconds % 60;
            $sScore10 = $sess->total_words > 0 ? round(($sess->correct_count / $sess->total_words) * 10, 1) : 0;
          @endphp
          <div class="session-card">
            <div>
              <strong>{{ $sess->title }}</strong>
              <span class="badge {{ $sess->accuracy_percent >= 80 ? 'badge-ok' : 'badge-bad' }}" style="float: right;">
                {{ $sScore10 }}/10 ({{ $sess->accuracy_percent }}%)
              </span>
            </div>
            <div style="font-size: 8pt; color: #475569; margin-top: 3px;">
              <span>Đúng: {{ $sess->correct_count }} | Sai: {{ $sess->wrong_count }} | Bỏ qua: {{ $sess->skipped_count }}</span>
              <span style="float: right;">{{ $sMins }}p{{ str_pad((string) $sSecs, 2, '0', STR_PAD_LEFT) }}s • {{ optional($sess->started_at)->format('d/m/Y') }}</span>
            </div>
          </div>
        @endforeach

        <div class="page-footer">
          <span class="page-footer-right">Trang {{ $pageIdx + 1 }} / {{ $totalPages }}</span>
          <span>Mục lục phiên ôn tập</span>
        </div>
      </div>

    @elseif($page['type'] === 'words')
      <div class="page-sheet">
        <div class="page-header">
          <span class="page-header-sub">{{ $page['part_label'] }}</span>
          <span class="page-header-title" style="color: #0f172a; font-size: 9.5pt;">{{ $page['session_title'] }}</span>
        </div>

        <table class="word-table">
          @foreach($page['items'] as $it)
            <tr>
              <td style="width: 24px; color: #64748b;">#{{ $it->item_order }}</td>
              <td>
                <strong style="font-size: 9.5pt; color: #0f172a;">{{ $it->expected_word }}</strong>
                <div style="color: #334155;">Nghĩa: {{ $it->expected_meaning ?: '—' }}</div>
                @if(trim((string) $it->typed_meaning) !== '' || trim((string) $it->typed_word) !== '')
                  <div style="color: #64748b; font-size: 8pt;">
                    Đã ghi: <em>{{ trim((string) $it->typed_word) !== '' ? $it->typed_word . ' — ' : '' }}{{ $it->typed_meaning ?: '—' }}</em>
                  </div>
                @endif
              </td>
              <td style="width: 52px; text-align: right;">
                @if($it->result === 'correct')
                  <span class="badge badge-ok">Đúng</span>
                @elseif($it->result === 'skipped')
                  <span class="badge badge-skip">Bỏ qua</span>
                @else
                  <span class="badge badge-bad">Sai</span>
                @endif
              </td>
            </tr>
          @endforeach
        </table>

        <div class="page-footer">
          <span class="page-footer-right">Trang {{ $pageIdx + 1 }} / {{ $totalPages }}</span>
          <span>{{ $page['session_date'] }}</span>
        </div>
      </div>

    @else
      <div class="page-sheet">
        <div style="text-align: center; padding-top: 50mm; color: #64748b;">
          <strong>{{ $page['title'] }}</strong>
          <div style="margin-top: 6px; font-size: 8.5pt;">Chưa có dữ liệu từ đã ôn để xuất sổ tay.</div>
        </div>
        <div class="page-footer">
          <span class="page-footer-right">Trang {{ $pageIdx + 1 }} / {{ $totalPages }}</span>
          <span>Sổ tay lịch sử</span>
        </div>
      </div>
    @endif
  @endforeach
</body>
</html>
