@php
  $savedEvaluations = $review->answers['evaluations'] ?? [];
  $hasGeminiKey = !empty($aiConfig['has_gemini_key']);
  $hasOpenAiKey = !empty($aiConfig['has_openai_key']);
  $geminiModel = $aiConfig['gemini_model'] ?? 'gemini-2.5-flash';
  $openaiModel = $aiConfig['openai_model'] ?? 'gpt-4o-mini';
@endphp

<div class="card border-0 shadow-sm p-4 mb-4 rounded-4 bg-white"
     id="grammarEvaluationModule"
     data-evaluate-url="{{ route('grammar.reviews.evaluate', $review->id) }}"
     data-csrf="{{ csrf_token() }}"
     style="border-left: 4px solid #6366f1 !important;">

  <!-- Header & Action Buttons -->
  <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 pb-3 mb-3 border-bottom">
    <div>
      <h4 class="fw-bold text-dark mb-1" style="font-size: 17px;">
        🧠 Đánh Giá Bài Ôn Với Bài Mẫu (Tự động &amp; AI)
      </h4>
      <div class="small text-muted">
        Phân tích độ đầy đủ kiến thức, công thức, diễn đạt so với bài mẫu bằng thuật toán Laravel hoặc chấm chuyên sâu bằng <strong>Google Gemini / ChatGPT</strong>.
      </div>
    </div>

    <div class="d-flex flex-wrap gap-2">
      <button type="button" class="btn btn-sm btn-outline-primary fw-bold px-3 py-1.5 js-run-eval" data-engine="local" style="border-radius: 8px; font-size: 12px;">
        ⚡ Chấm lại (Laravel)
      </button>
      <button type="button" class="btn btn-sm fw-bold px-3 py-1.5 text-white js-run-eval" data-engine="gemini"
              style="border-radius: 8px; font-size: 12px; background: linear-gradient(135deg, #2563eb, #7c3aed); border: none;">
        ✨ Đánh giá AI Gemini
      </button>
      <button type="button" class="btn btn-sm btn-dark fw-bold px-3 py-1.5 js-run-eval" data-engine="openai" style="border-radius: 8px; font-size: 12px;">
        🤖 Đánh giá ChatGPT
      </button>
    </div>
  </div>

  <!-- Optional API Key Quick Bar (collapsed by default, auto-opens if key not in .env) -->
  <div class="mb-3 p-3 rounded-3 border bg-light {{ ($hasGeminiKey && $hasOpenAiKey) ? 'd-none' : '' }}" id="aiKeyConfigBox" style="border-color: #e2e8f0 !important;">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
      <span class="small fw-bold text-dark">🔑 Trạng thái kết nối AI</span>
      <div class="d-flex gap-2 flex-wrap small" style="font-size: 11.5px;">
        <span class="badge {{ $hasGeminiKey ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning-emphasis' }} border">
          Gemini ({{ $geminiModel }}): {{ $hasGeminiKey ? 'Đã cấu hình .env' : 'Chưa có GEMINI_API_KEY' }}
        </span>
        <span class="badge {{ $hasOpenAiKey ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning-emphasis' }} border">
          ChatGPT ({{ $openaiModel }}): {{ $hasOpenAiKey ? 'Đã cấu hình .env' : 'Chưa có OPENAI_API_KEY' }}
        </span>
      </div>
    </div>
    <div class="row g-2 align-items-center">
      <div class="col-md-8">
        <input type="password" id="aiTempApiKeyInput" class="form-control form-control-sm bg-white"
               placeholder="Nhập tạm API Key (Gemini hoặc OpenAI) để test ngay — hoặc thêm GEMINI_API_KEY / OPENAI_API_KEY vào file .env"
               style="border-radius: 8px;">
      </div>
      <div class="col-md-4 small text-muted" style="font-size: 11.5px;">
        Key nhập tạm chỉ dùng cho lượt chấm này, không lưu vào database.
      </div>
    </div>
  </div>

  <!-- Status / Error Alert -->
  <div id="evalStatusAlert" class="alert d-none border-0 rounded-3 small py-2 px-3 mb-3"></div>

  <!-- Tabs to switch between Local / Gemini / ChatGPT evaluations -->
  <ul class="nav nav-pills gap-2 mb-3" id="evalEngineTabs" role="tablist">
    <li class="nav-item">
      <button type="button" class="nav-link active fw-semibold py-1.5 px-3 small js-eval-tab" data-tab="local" style="border-radius: 8px;">
        ⚡ Tự động (Laravel)
      </button>
    </li>
    <li class="nav-item">
      <button type="button" class="nav-link fw-semibold py-1.5 px-3 small js-eval-tab" data-tab="gemini" style="border-radius: 8px;">
        ✨ AI Gemini <span class="badge bg-light text-dark ms-1 js-tab-badge" data-badge="gemini">{{ !empty($savedEvaluations['gemini']) ? ($savedEvaluations['gemini']['overall_score'] . 'đ') : 'Chưa chấm' }}</span>
      </button>
    </li>
    <li class="nav-item">
      <button type="button" class="nav-link fw-semibold py-1.5 px-3 small js-eval-tab" data-tab="openai" style="border-radius: 8px;">
        🤖 ChatGPT <span class="badge bg-light text-dark ms-1 js-tab-badge" data-badge="openai">{{ !empty($savedEvaluations['openai']) ? ($savedEvaluations['openai']['overall_score'] . 'đ') : 'Chưa chấm' }}</span>
      </button>
    </li>
  </ul>

  <!-- Evaluation Result Container -->
  <div id="evalResultContainer"></div>
</div>

<script type="application/json" id="grammarSavedEvaluations">@json($savedEvaluations)</script>
<script src="{{ asset('assets/js/grammar-evaluation.js') }}?v={{ time() }}"></script>
