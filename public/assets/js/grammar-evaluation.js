/**
 * Modular Grammar Evaluation Panel (Local Laravel + AI Gemini / ChatGPT)
 */
(function () {
  'use strict';

  function esc(str) {
    return String(str || '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  document.addEventListener('DOMContentLoaded', function () {
    const root = document.getElementById('grammarEvaluationModule');
    if (!root) return;

    const evalUrl = root.dataset.evaluateUrl;
    const csrf = root.dataset.csrf;
    const resultBox = document.getElementById('evalResultContainer');
    const statusAlert = document.getElementById('evalStatusAlert');
    const tempKeyInput = document.getElementById('aiTempApiKeyInput');
    const tabs = Array.from(document.querySelectorAll('.js-eval-tab'));

    let evaluations = {};
    try {
      const el = document.getElementById('grammarSavedEvaluations');
      if (el) evaluations = JSON.parse(el.textContent || '{}') || {};
    } catch (e) {
      evaluations = {};
    }

    let activeTab = 'local';

    function showAlert(type, msg) {
      if (!statusAlert) return;
      statusAlert.className = `alert alert-${type} border-0 rounded-3 small py-2 px-3 mb-3`;
      statusAlert.innerHTML = msg;
    }

    function hideAlert() {
      if (statusAlert) statusAlert.classList.add('d-none');
    }

    function renderEvaluation(engine) {
      const data = evaluations[engine];
      if (!data) {
        const label = engine === 'gemini' ? 'Google Gemini' : (engine === 'openai' ? 'OpenAI ChatGPT' : 'Laravel');
        resultBox.innerHTML = `
          <div class="p-4 text-center rounded-3 border bg-light" style="border-style: dashed !important;">
            <div class="text-muted small mb-2">Chưa có kết quả đánh giá từ <strong>${esc(label)}</strong> cho bài ôn này.</div>
            <button type="button" class="btn btn-sm btn-primary fw-bold px-3 js-inline-trigger" data-engine="${esc(engine)}" style="border-radius: 8px;">
              🚀 Chạy đánh giá ${esc(label)} ngay
            </button>
          </div>
        `;
        resultBox.querySelector('.js-inline-trigger')?.addEventListener('click', () => runEvaluation(engine));
        return;
      }

      const score = Number(data.overall_score || 0);
      const scoreColor = score >= 85 ? '#059669' : (score >= 65 ? '#d97706' : '#dc2626');

      const criteriaHtml = (data.criteria || []).map(c => {
        const sc = Number(c.score || 0);
        const barCls = sc >= 85 ? 'bg-success' : (sc >= 65 ? 'bg-warning' : 'bg-danger');
        return `
          <div class="mb-2.5">
            <div class="d-flex justify-content-between small mb-1">
              <span class="fw-semibold text-dark">${esc(c.label)} ${c.weight ? `<span class="text-muted fw-normal">(${esc(c.weight)})</span>` : ''}</span>
              <strong style="color:${sc >= 85 ? '#059669' : (sc >= 65 ? '#b45309' : '#dc2626')};">${sc}/100</strong>
            </div>
            <div class="progress" style="height: 7px; border-radius: 999px; background: #e2e8f0;">
              <div class="progress-bar ${barCls}" style="width: ${sc}%; border-radius: 999px;"></div>
            </div>
          </div>
        `;
      }).join('');

      const strengthsHtml = (data.strengths || []).length
        ? `<ul class="mb-0 ps-3 small text-dark" style="line-height: 1.6;">${data.strengths.map(s => `<li>${esc(s)}</li>`).join('')}</ul>`
        : '<div class="small text-muted fst-italic">Chưa có ghi nhận điểm mạnh nổi bật.</div>';

      const gapsHtml = (data.mistakes_and_gaps || []).length
        ? `<ul class="mb-0 ps-3 small text-dark" style="line-height: 1.6;">${data.mistakes_and_gaps.map(g => `<li>${esc(g)}</li>`).join('')}</ul>`
        : '<div class="small text-success fw-semibold">🎉 Không phát hiện lỗ hổng kiến thức đáng kể!</div>';

      resultBox.innerHTML = `
        <div class="row g-3 align-items-stretch">
          <!-- Left: Overall Score & Rubric Criteria -->
          <div class="col-lg-5">
            <div class="p-3.5 rounded-3 border bg-light h-100">
              <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                <div>
                  <div class="small text-muted fw-semibold" style="font-size: 11px;">${esc(data.engine_label || engine)}</div>
                  <div class="fw-bold text-dark" style="font-size: 15px;">Xếp loại: <span style="color:${scoreColor};">${esc(data.grade || '')}</span></div>
                </div>
                <div class="text-center px-3 py-1.5 rounded-3 bg-white border shadow-sm">
                  <div class="fw-extrabold" style="font-size: 24px; line-height: 1; color:${scoreColor};">${score}</div>
                  <div class="text-muted" style="font-size: 10px;">/ 100 điểm</div>
                </div>
              </div>
              <div class="small text-dark mb-3" style="line-height: 1.55;">${esc(data.summary || '')}</div>
              ${criteriaHtml}
              <div class="text-muted mt-2" style="font-size: 11px;">🕒 Đánh giá lúc: ${esc(data.evaluated_at || '')}</div>
            </div>
          </div>

          <!-- Right: Strengths, Gaps, Study Advice -->
          <div class="col-lg-7 d-flex flex-column gap-3">
            <div class="p-3 rounded-3 border" style="background: #f0fdf4; border-color: #bbf7d0 !important;">
              <div class="fw-bold text-success small mb-1.5">✅ Điểm làm tốt</div>
              ${strengthsHtml}
            </div>

            <div class="p-3 rounded-3 border" style="background: #fffbeb; border-color: #fde68a !important;">
              <div class="fw-bold small mb-1.5" style="color: #b45309;">⚠️ Điểm hổng / Cần bổ sung</div>
              ${gapsHtml}
            </div>

            ${data.study_advice ? `
              <div class="p-3 rounded-3 border" style="background: #eff6ff; border-color: #bfdbfe !important;">
                <div class="fw-bold text-primary small mb-1">💡 Gợi ý ôn tập vòng tiếp theo</div>
                <div class="small text-dark" style="line-height: 1.55;">${esc(data.study_advice)}</div>
              </div>
            ` : ''}
          </div>
        </div>
      `;
    }

    function setActiveTab(engine) {
      activeTab = engine;
      tabs.forEach(t => t.classList.toggle('active', t.dataset.tab === engine));
      renderEvaluation(engine);
    }

    async function runEvaluation(engine) {
      hideAlert();
      const label = engine === 'gemini' ? 'Google Gemini' : (engine === 'openai' ? 'OpenAI ChatGPT' : 'Laravel');
      showAlert('info', `⏳ Đang chạy đánh giá bằng <strong>${esc(label)}</strong>...`);

      const buttons = root.querySelectorAll('.js-run-eval');
      buttons.forEach(b => b.disabled = true);

      try {
        const res = await fetch(evalUrl, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': csrf
          },
          body: JSON.stringify({
            engine: engine,
            api_key: tempKeyInput ? tempKeyInput.value.trim() : ''
          })
        });

        const json = await res.json();
        if (!res.ok || !json.success) {
          showAlert('danger', '❌ ' + esc(json.message || 'Không thể đánh giá lúc này.'));
          return;
        }

        evaluations[engine] = json.evaluation;
        const badge = root.querySelector(`.js-tab-badge[data-badge="${engine}"]`);
        if (badge) badge.textContent = `${json.evaluation.overall_score}đ`;

        showAlert('success', `✅ Đã hoàn tất &amp; lưu đánh giá từ <strong>${esc(json.evaluation.engine_label)}</strong> (${json.evaluation.overall_score}/100 điểm).`);
        setActiveTab(engine);
      } catch (err) {
        showAlert('danger', '❌ Lỗi kết nối máy chủ: ' + esc(err.message));
      } finally {
        buttons.forEach(b => b.disabled = false);
      }
    }

    tabs.forEach(tab => {
      tab.addEventListener('click', () => setActiveTab(tab.dataset.tab));
    });

    root.querySelectorAll('.js-run-eval').forEach(btn => {
      btn.addEventListener('click', () => runEvaluation(btn.dataset.engine));
    });

    // Initial render
    setActiveTab('local');
  });
})();
