{{-- Reusable clean line-by-line visual diff renderer --}}
@php
  $lines = [];
  $currentLine = [];
  foreach (($tokens ?? []) as $tok) {
      if (($tok['type'] ?? '') === 'newline') {
          if (!empty($currentLine)) {
              $lines[] = $currentLine;
              $currentLine = [];
          }
      } else {
          $currentLine[] = $tok;
      }
  }
  if (!empty($currentLine)) {
      $lines[] = $currentLine;
  }
@endphp

<div class="gr-diff-lines">
  @forelse($lines as $lineIdx => $lineTokens)
    @php
      $hasMatch = collect($lineTokens)->contains(fn($t) => ($t['type'] ?? '') === 'match');
      $hasMissOrExtra = collect($lineTokens)->contains(fn($t) => in_array($t['type'] ?? '', ['missing', 'extra'], true));
      $lineStatus = ($hasMatch && !$hasMissOrExtra) ? 'is-ok' : ($hasMatch ? 'is-partial' : 'is-miss');
    @endphp
    <div class="gr-diff-line {{ $lineStatus }}">
      <span class="gr-diff-ln">{{ $lineIdx + 1 }}</span>
      <div class="gr-diff-content">
        @foreach($lineTokens as $tok)
          @php $type = $tok['type'] ?? 'match'; @endphp
          @if($type === 'match')
            <span class="gr-seg-match">{{ $tok['text'] }}</span>
          @elseif($type === 'missing')
            <span class="gr-seg-missing">{{ $tok['text'] }}</span>
          @else
            <span class="gr-seg-extra">{{ $tok['text'] }}</span>
          @endif
        @endforeach
      </div>
    </div>
  @empty
    <div class="text-muted small fst-italic p-2">Không có dữ liệu đối chiếu.</div>
  @endforelse
</div>
