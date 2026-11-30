<div class="modal fade" id="lessonHubReviewHistoryModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
      <div class="modal-header border-0 py-3 px-4 text-white" style="background: linear-gradient(135deg, #1e293b, #0f172a); border-top-left-radius: 16px; border-top-right-radius: 16px;">
        <div>
          <h5 class="modal-title fw-bold mb-0">📜 Quá Trình & Lịch Sử Ôn Tập</h5>
          <div class="small text-white-50">{{ $lesson->title }} ({{ $lesson->reviews->count() }} lượt ôn)</div>
        </div>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body p-4" style="background: #f8fafc;">
        @if($lesson->reviews->isEmpty())
          <div class="text-center text-muted py-4">Chưa có lượt ôn tập nào cho bài học này.</div>
        @else
          <div class="d-flex flex-column gap-2.5">
            @foreach($lesson->reviews as $rIdx => $rev)
              @php
                $mode = $rev->review_mode ?? ($rev->answers['mode'] ?? 'structured_recall');
                if ($mode === 'copy_diff') {
                    $modeBadge = ['label' => '✍️ Chép & Đối chiếu', 'bg' => '#dcfce7', 'color' => '#15803d'];
                } elseif ($mode === 'custom') {
                    $mName = $rev->answers['method_name'] ?? ($rev->customMethod->name ?? 'Tùy chỉnh');
                    $modeBadge = ['label' => '🛠️ ' . $mName, 'bg' => '#f3e8ff', 'color' => '#6d28d9'];
                } else {
                    $modeBadge = ['label' => '📋 Tái hiện theo khung', 'bg' => '#dbeafe', 'color' => '#1d4ed8'];
                }
                $mins = floor(((int) $rev->duration_seconds) / 60);
                $secs = ((int) $rev->duration_seconds) % 60;
              @endphp
              <div class="p-3 bg-white rounded-3 border d-flex justify-content-between align-items-center flex-wrap gap-2 shadow-sm">
                <div>
                  <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                    <span class="fw-bold text-dark small">Lần #{{ $lesson->reviews->count() - $rIdx }}</span>
                    <span class="badge rounded-pill" style="background: {{ $modeBadge['bg'] }}; color: {{ $modeBadge['color'] }}; font-size: 11px;">
                      {{ $modeBadge['label'] }}
                    </span>
                    <span class="badge {{ $rev->passed ? 'bg-success' : 'bg-danger' }}" style="font-size: 11px;">
                      {{ $rev->score }}/100đ · {{ $rev->passed ? 'Đạt' : 'Chưa đạt' }}
                    </span>
                  </div>
                  <div class="small text-muted" style="font-size: 12px;">
                    🕒 {{ $rev->created_at ? $rev->created_at->format('H:i · d/m/Y') : '' }}
                    <span class="mx-1">•</span>
                    ⏱️ {{ $mins > 0 ? $mins . 'p ' : '' }}{{ $secs }}s
                  </div>
                </div>
                <a href="{{ route('grammar.reviews.show', $rev->id) }}" class="btn btn-sm btn-primary fw-bold px-3" style="border-radius: 8px; font-size: 12px;">
                  📊 Xem lại bài ôn
                </a>
              </div>
            @endforeach
          </div>
        @endif
      </div>
    </div>
  </div>
</div>
