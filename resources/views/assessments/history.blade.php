@extends('assessments.app')

@section('title', 'Lịch sử thi: ' . $assessment->title)

@section('content')
<style>
  .history-tab-btn {
    border: 1px solid #cbd5e1;
    background: #fff;
    color: #334155;
    font-weight: 600;
    padding: 7px 14px;
    border-radius: 8px;
    font-size: 0.875rem;
    cursor: pointer;
    transition: all .15s ease;
  }
  .history-tab-btn:hover { border-color: #2563eb; color: #2563eb; }
  .history-tab-btn.active {
    background: #2563eb;
    border-color: #2563eb;
    color: #fff;
    box-shadow: 0 3px 10px rgba(37, 99, 235, 0.22);
  }
  .score-chart-wrap {
    position: relative;
    width: 100%;
    overflow-x: auto;
    padding: 8px 4px 4px;
  }
  .chart-tooltip {
    position: absolute;
    pointer-events: none;
    background: #0f172a;
    color: #fff;
    padding: 10px 12px;
    border-radius: 10px;
    font-size: 0.8rem;
    line-height: 1.5;
    box-shadow: 0 10px 25px rgba(15, 23, 42, 0.28);
    min-width: 195px;
    z-index: 30;
    display: none;
  }
  .chart-point-hit { cursor: pointer; }
</style>

@php
  $passingScore = (float) ($assessment->passing_score ?: 50);
  $chartAttempts = $attempts->map(function ($att) use ($assessment) {
      return [
          'id' => $att->id,
          'attempt_number' => $att->attempt_number,
          'label' => 'Lần #' . $att->attempt_number,
          'mode' => $att->mode === 'wrong_only' ? 'Ôn câu sai' : 'Toàn bộ đề',
          'percentage' => round((float) $att->percentage, 1),
          'earned_points' => round((float) $att->earned_points, 2),
          'max_points' => round((float) $att->max_points, 2),
          'correct' => (int) $att->correct_count,
          'wrong' => (int) $att->wrong_count,
          'blank' => (int) $att->blank_count,
          'delta' => $att->delta_percent,
          'is_passed' => (bool) $att->is_passed,
          'duration' => $att->duration_formatted,
          'finished_at' => $att->finished_at ? $att->finished_at->format('d/m/Y H:i') : '-',
          'url' => route('assessments.result', ['id' => $assessment->id, 'attempt' => $att->id]),
      ];
  })->values();
@endphp

<div class="container py-4" style="max-width: 1180px;">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
      <h1 class="h3 fw-bold mb-1">
        <i class="bi bi-clock-history text-primary me-2"></i>Lịch sử các lần thi
      </h1>
      <p class="text-muted mb-0">
        Đề thi: <strong>{{ $assessment->title }}</strong> ({{ $assessment->details->count() }} câu hỏi • Đạt ≥ {{ (int) $passingScore }}%)
      </p>
    </div>
    <div class="d-flex flex-wrap gap-2">
      <a href="{{ route('assessments.do', ['id' => $assessment->id, 'retake' => 1]) }}" class="btn btn-primary fw-semibold">
        <i class="bi bi-arrow-repeat me-1"></i> Làm lại đề này
      </a>
      <a href="{{ route('assessments.index') }}" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> Kho đề thi
      </a>
    </div>
  </div>

  {{-- Stats Row --}}
  <div class="row row-cols-2 row-cols-md-5 g-3 mb-4">
    <div class="col">
      <div class="card border-0 shadow-sm text-center p-3 h-100">
        <div class="small text-muted">Tổng số lần thi</div>
        <div class="fs-3 fw-bold text-primary">{{ $stats['total_attempts'] }}</div>
        <div class="small text-success">{{ $stats['passed_count'] }} lần đạt</div>
      </div>
    </div>
    <div class="col">
      <div class="card border-0 shadow-sm text-center p-3 h-100">
        <div class="small text-muted">Điểm cao nhất</div>
        <div class="fs-3 fw-bold text-success">{{ $stats['best_percent'] }}%</div>
      </div>
    </div>
    <div class="col">
      <div class="card border-0 shadow-sm text-center p-3 h-100">
        <div class="small text-muted">Điểm trung bình</div>
        <div class="fs-3 fw-bold text-info">{{ $stats['avg_percent'] }}%</div>
      </div>
    </div>
    <div class="col">
      <div class="card border-0 shadow-sm text-center p-3 h-100">
        <div class="small text-muted">Lần thi gần nhất</div>
        <div class="fs-3 fw-bold text-dark">{{ $stats['latest_percent'] }}%</div>
      </div>
    </div>
    <div class="col">
      <div class="card border-0 shadow-sm text-center p-3 h-100">
        <div class="small text-muted">Tổng thời gian làm</div>
        <div class="fs-4 fw-bold text-warning mt-1">{{ $stats['total_duration_formatted'] }}</div>
        <div class="small text-muted">TB: {{ $stats['avg_duration_formatted'] }} / lần</div>
      </div>
    </div>
  </div>

  {{-- Progress Card with Tabs: Bảng theo dõi & Biểu đồ điểm --}}
  <div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
      <h5 class="fw-bold mb-0">Theo dõi tiến bộ qua từng lần thi</h5>

      @if($attemptsDesc->isNotEmpty())
        <div class="d-flex align-items-center gap-2" role="tablist">
          <button type="button" class="history-tab-btn active" data-history-tab="table">
            <i class="bi bi-table me-1"></i>Bảng chi tiết
          </button>
          <button type="button" class="history-tab-btn" data-history-tab="chart">
            <i class="bi bi-graph-up-arrow me-1"></i>Biểu đồ điểm
          </button>
        </div>
      @endif
    </div>

    @if($attemptsDesc->isEmpty())
      <div class="card-body text-center py-5 text-muted">
        <p class="mb-3">Bạn chưa hoàn thành lượt thi nào cho đề này.</p>
        <a href="{{ route('assessments.do', ['id' => $assessment->id, 'retake' => 1]) }}" class="btn btn-primary">
          <i class="bi bi-play-circle me-1"></i> Bắt đầu làm bài ngay
        </a>
      </div>
    @else
      {{-- TAB 1: BẢNG CHI TIẾT --}}
      <div id="history-panel-table">
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th class="text-center">Lần thi</th>
                <th class="text-center">Chế độ</th>
                <th class="text-center">Đúng / Sai / Trống</th>
                <th class="text-center">Điểm số</th>
                <th class="text-center">Tỷ lệ (%)</th>
                <th class="text-center">Tiến bộ</th>
                <th class="text-center">Thời gian làm</th>
                <th>Hoàn thành lúc</th>
                <th class="text-end">Thao tác</th>
              </tr>
            </thead>
            <tbody>
              @foreach($attemptsDesc as $att)
                <tr>
                  <td class="text-center">
                    <span class="badge bg-dark text-white">Lần #{{ $att->attempt_number }}</span>
                  </td>
                  <td class="text-center">
                    @if($att->mode === 'wrong_only')
                      <span class="badge bg-warning text-dark">Ôn câu sai</span>
                    @else
                      <span class="badge bg-primary bg-opacity-10 text-primary">Toàn bộ đề</span>
                    @endif
                  </td>
                  <td class="text-center small">
                    <span class="text-success fw-bold">{{ $att->correct_count }}</span> /
                    <span class="text-danger fw-bold">{{ $att->wrong_count }}</span> /
                    <span class="text-muted">{{ $att->blank_count }}</span>
                  </td>
                  <td class="text-center fw-semibold">{{ $att->earned_points }} / {{ $att->max_points }}</td>
                  <td class="text-center">
                    <span class="badge {{ $att->is_passed ? 'bg-success' : 'bg-danger' }} fs-6">
                      {{ round((float) $att->percentage, 1) }}%
                    </span>
                  </td>
                  <td class="text-center small fw-bold">
                    @if($att->delta_percent === null)
                      <span class="text-muted">—</span>
                    @elseif($att->delta_percent > 0)
                      <span class="text-success"><i class="bi bi-arrow-up-right"></i> +{{ $att->delta_percent }}%</span>
                    @elseif($att->delta_percent < 0)
                      <span class="text-danger"><i class="bi bi-arrow-down-right"></i> {{ $att->delta_percent }}%</span>
                    @else
                      <span class="text-secondary">0%</span>
                    @endif
                  </td>
                  <td class="text-center small text-muted">{{ $att->duration_formatted }}</td>
                  <td class="small text-muted">{{ $att->finished_at ? $att->finished_at->format('d/m/Y H:i') : '-' }}</td>
                  <td class="text-end">
                    <a href="{{ route('assessments.result', ['id' => $assessment->id, 'attempt' => $att->id]) }}"
                       class="btn btn-sm btn-outline-primary">
                      <i class="bi bi-eye me-1"></i>Xem bài làm
                    </a>
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      </div>

      {{-- TAB 2: BIỂU ĐỒ ĐIỂM LÊN / XUỐNG --}}
      <div id="history-panel-chart" class="card-body d-none">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
          <div class="d-flex flex-wrap align-items-center gap-3 small text-muted">
            <span><span class="d-inline-block rounded-circle me-1" style="width:10px;height:10px;background:#16a34a;"></span>Tăng điểm / Đạt</span>
            <span><span class="d-inline-block rounded-circle me-1" style="width:10px;height:10px;background:#dc2626;"></span>Giảm điểm</span>
            <span><span class="d-inline-block rounded-circle me-1" style="width:10px;height:10px;background:#2563eb;"></span>Lần đầu / Giữ nguyên</span>
            <span><span class="d-inline-block me-1" style="width:16px;border-top:2px dashed #16a34a;vertical-align:middle;"></span>Mốc đạt ({{ (int) $passingScore }}%)</span>
          </div>

          <div class="btn-group btn-group-sm" role="group" id="chartMetricSwitch">
            <button type="button" class="btn btn-primary active" data-metric="percentage">Tỷ lệ (%)</button>
            <button type="button" class="btn btn-outline-primary" data-metric="points">Điểm số</button>
          </div>
        </div>

        <div class="score-chart-wrap" id="scoreChartContainer">
          <svg id="scoreProgressSvg" width="100%" height="340" role="img" aria-label="Biểu đồ điểm các lần thi"></svg>
          <div id="scoreChartTooltip" class="chart-tooltip"></div>
        </div>

        <div class="small text-muted text-center mt-2">
          <i class="bi bi-mouse me-1"></i>Di chuột vào từng điểm để xem chi tiết, hoặc bấm vào điểm để mở lại bài làm của lần thi đó.
        </div>
      </div>
    @endif
  </div>

  {{-- Most Missed Questions --}}
  @if($mostMissed->isNotEmpty())
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h6 class="fw-bold mb-0"><i class="bi bi-exclamation-octagon text-danger me-2"></i>Các câu hỏi bạn hay làm sai nhất</h6>
        <a href="{{ route('assessments.do', ['id' => $assessment->id, 'retake' => 1, 'mode' => 'wrong_only']) }}"
           class="btn btn-sm btn-warning fw-semibold text-dark">
          <i class="bi bi-bullseye me-1"></i> Ôn lại câu sai
        </a>
      </div>
      <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th>Câu hỏi</th>
              <th>Đáp án đúng</th>
              <th class="text-center">Số lần sai / Tổng thử</th>
            </tr>
          </thead>
          <tbody>
            @foreach($mostMissed as $item)
              @if($item->detail)
                <tr>
                  <td class="small">{{ \Illuminate\Support\Str::limit($item->detail->question, 110) }}</td>
                  <td class="small text-success fw-semibold">{{ \Illuminate\Support\Str::limit($item->detail->answer, 50) }}</td>
                  <td class="text-center">
                    <span class="badge bg-danger">{{ $item->wrong_tries }} / {{ $item->total_tries }}</span>
                  </td>
                </tr>
              @endif
            @endforeach
          </tbody>
        </table>
      </div>
    </div>
  @endif
</div>

@if($attemptsDesc->isNotEmpty())
<script>
document.addEventListener('DOMContentLoaded', function () {
  const attemptsData = @json($chartAttempts);
  const passingScore = {{ $passingScore }};
  let currentMetric = 'percentage';

  const tabBtns = document.querySelectorAll('[data-history-tab]');
  const tablePanel = document.getElementById('history-panel-table');
  const chartPanel = document.getElementById('history-panel-chart');
  const svg = document.getElementById('scoreProgressSvg');
  const tooltip = document.getElementById('scoreChartTooltip');
  const container = document.getElementById('scoreChartContainer');

  function switchTab(tabName) {
    tabBtns.forEach(b => b.classList.toggle('active', b.dataset.historyTab === tabName));
    if (tabName === 'chart') {
      tablePanel.classList.add('d-none');
      chartPanel.classList.remove('d-none');
      renderChart();
    } else {
      chartPanel.classList.add('d-none');
      tablePanel.classList.remove('d-none');
    }
  }

  tabBtns.forEach(btn => {
    btn.addEventListener('click', () => switchTab(btn.dataset.historyTab));
  });

  document.querySelectorAll('#chartMetricSwitch button').forEach(btn => {
    btn.addEventListener('click', function () {
      document.querySelectorAll('#chartMetricSwitch button').forEach(b => {
        b.classList.remove('btn-primary', 'active');
        b.classList.add('btn-outline-primary');
      });
      this.classList.add('btn-primary', 'active');
      this.classList.remove('btn-outline-primary');
      currentMetric = this.dataset.metric;
      renderChart();
    });
  });

  function renderChart() {
    if (!svg || !attemptsData.length) return;

    const minWidth = Math.max(container.clientWidth - 12, attemptsData.length * 110, 560);
    const width = minWidth;
    const height = 340;
    const pad = { top: 36, right: 44, bottom: 52, left: 56 };
    const plotW = width - pad.left - pad.right;
    const plotH = height - pad.top - pad.bottom;

    const maxPointsGlobal = Math.max(...attemptsData.map(a => a.max_points || 10), 1);
    const yMax = currentMetric === 'percentage' ? 100 : maxPointsGlobal;

    const getVal = (a) => currentMetric === 'percentage' ? a.percentage : a.earned_points;
    const getUnit = () => currentMetric === 'percentage' ? '%' : 'đ';

    const xFor = (i) => {
      if (attemptsData.length === 1) return pad.left + plotW / 2;
      return pad.left + (i / (attemptsData.length - 1)) * plotW;
    };
    const yFor = (val) => pad.top + plotH - (Math.max(0, Math.min(yMax, val)) / yMax) * plotH;

    let html = `
      <defs>
        <linearGradient id="scoreAreaGrad" x1="0" y1="0" x2="0" y2="1">
          <stop offset="0%" stop-color="#2563eb" stop-opacity="0.22"/>
          <stop offset="100%" stop-color="#2563eb" stop-opacity="0.01"/>
        </linearGradient>
      </defs>
    `;

    // Horizontal grid lines (0%, 25%, 50%, 75%, 100%)
    const ticks = 4;
    for (let t = 0; t <= ticks; t++) {
      const val = (yMax / ticks) * t;
      const y = yFor(val);
      const label = currentMetric === 'percentage' ? `${Math.round(val)}%` : `${Number(val.toFixed(1))}`;
      html += `<line x1="${pad.left}" y1="${y}" x2="${width - pad.right}" y2="${y}" stroke="#e2e8f0" stroke-width="1"/>`;
      html += `<text x="${pad.left - 10}" y="${y + 4}" text-anchor="end" font-size="12" fill="#64748b">${label}</text>`;
    }

    // Passing threshold line
    const passVal = currentMetric === 'percentage' ? passingScore : (passingScore / 100) * yMax;
    const passY = yFor(passVal);
    html += `<line x1="${pad.left}" y1="${passY}" x2="${width - pad.right}" y2="${passY}" stroke="#16a34a" stroke-width="1.5" stroke-dasharray="6,5"/>`;
    html += `<text x="${width - pad.right}" y="${passY - 6}" text-anchor="end" font-size="11" font-weight="600" fill="#16a34a">Mốc đạt (${Math.round(passingScore)}%)</text>`;

    // Compute coordinates
    const coords = attemptsData.map((a, i) => ({
      x: xFor(i),
      y: yFor(getVal(a)),
      val: getVal(a),
      data: a,
    }));

    // Area under line
    if (coords.length >= 2) {
      const baseY = pad.top + plotH;
      const areaPath = [
        `M ${coords[0].x} ${baseY}`,
        ...coords.map(c => `L ${c.x} ${c.y}`),
        `L ${coords[coords.length - 1].x} ${baseY}`,
        'Z',
      ].join(' ');
      html += `<path d="${areaPath}" fill="url(#scoreAreaGrad)"/>`;

      // Colored segments (green = up, red = down, blue = flat)
      for (let i = 1; i < coords.length; i++) {
        const prev = coords[i - 1];
        const curr = coords[i];
        const segColor = curr.val > prev.val ? '#16a34a' : (curr.val < prev.val ? '#dc2626' : '#2563eb');
        html += `<line x1="${prev.x}" y1="${prev.y}" x2="${curr.x}" y2="${curr.y}" stroke="${segColor}" stroke-width="3" stroke-linecap="round"/>`;
      }
    }

    // Points, value labels & X-axis labels
    coords.forEach((c, idx) => {
      const a = c.data;
      let ptColor = '#2563eb';
      if (idx > 0) {
        const prevVal = coords[idx - 1].val;
        ptColor = c.val > prevVal ? '#16a34a' : (c.val < prevVal ? '#dc2626' : '#2563eb');
      } else if (a.is_passed) {
        ptColor = '#16a34a';
      }

      const deltaTag = a.delta !== null
        ? (a.delta > 0 ? ` (+${a.delta}%)` : (a.delta < 0 ? ` (${a.delta}%)` : ''))
        : '';

      html += `
        <g class="chart-point-hit" data-idx="${idx}">
          <circle cx="${c.x}" cy="${c.y}" r="14" fill="transparent"/>
          <circle cx="${c.x}" cy="${c.y}" r="6.5" fill="#fff" stroke="${ptColor}" stroke-width="3"/>
          <text x="${c.x}" y="${c.y - 13}" text-anchor="middle" font-size="12" font-weight="700" fill="${ptColor}">
            ${c.val}${getUnit()}${currentMetric === 'percentage' ? deltaTag : ''}
          </text>
        </g>
        <text x="${c.x}" y="${pad.top + plotH + 22}" text-anchor="middle" font-size="12" font-weight="600" fill="#1e293b">${a.label}</text>
        <text x="${c.x}" y="${pad.top + plotH + 38}" text-anchor="middle" font-size="10.5" fill="#64748b">${a.finished_at}</text>
      `;
    });

    svg.setAttribute('viewBox', `0 0 ${width} ${height}`);
    svg.setAttribute('width', width);
    svg.innerHTML = html;

    // Bind hover tooltip & click navigation
    svg.querySelectorAll('.chart-point-hit').forEach(group => {
      const idx = parseInt(group.dataset.idx, 10);
      const c = coords[idx];
      const a = c.data;

      group.addEventListener('mouseenter', () => {
        const deltaHtml = a.delta === null
          ? '<span style="color:#94a3b8;">Lần thi đầu tiên</span>'
          : (a.delta > 0
              ? `<span style="color:#4ade80;font-weight:700;">▲ +${a.delta}% so với lần trước</span>`
              : (a.delta < 0
                  ? `<span style="color:#f87171;font-weight:700;">▼ ${a.delta}% so với lần trước</span>`
                  : '<span style="color:#94a3b8;">Không đổi so với lần trước</span>'));

        tooltip.innerHTML = `
          <div style="font-weight:700;font-size:0.88rem;margin-bottom:4px;">${a.label} • ${a.mode}</div>
          <div>Tỷ lệ: <strong>${a.percentage}%</strong> (${a.earned_points}/${a.max_points}đ)</div>
          <div>Đúng / Sai / Trống: <strong style="color:#4ade80;">${a.correct}</strong> / <strong style="color:#f87171;">${a.wrong}</strong> / ${a.blank}</div>
          <div>Thời gian: ${a.duration}</div>
          <div style="margin-top:4px;">${deltaHtml}</div>
          <div style="margin-top:4px;font-size:0.72rem;color:#93c5fd;">Bấm để xem chi tiết bài làm →</div>
        `;
        tooltip.style.display = 'block';

        const leftPos = Math.min(Math.max(8, c.x - 95), width - 215);
        const topPos = c.y > 150 ? (c.y - 138) : (c.y + 18);
        tooltip.style.left = `${leftPos}px`;
        tooltip.style.top = `${topPos}px`;
      });

      group.addEventListener('mouseleave', () => {
        tooltip.style.display = 'none';
      });

      group.addEventListener('click', () => {
        window.location.href = a.url;
      });
    });
  }

  window.addEventListener('resize', () => {
    if (!chartPanel.classList.contains('d-none')) {
      renderChart();
    }
  });
});
</script>
@endif
@endsection
