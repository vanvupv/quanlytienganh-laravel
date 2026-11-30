/**
 * Modular Grammar Review Controller (Client-Side)
 * - Live Stopwatch
 * - Copy & Diff Workspace (1/2/3-col auto layout + line-preserving LCS diff)
 * - Custom Review Method Builder Modal
 */
(function () {
  'use strict';

  function escapeHtml(str) {
    return (str || '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  function normalizeWord(w) {
    return w.toLowerCase().replace(/[^\p{L}\p{N}+?\/-]+/gu, '');
  }

  function tokenizeFlat(text) {
    const parts = (text || '').trim().split(/\s+/).filter(Boolean);
    const out = [];
    for (const raw of parts) {
      const norm = normalizeWord(raw);
      if (norm) out.push({ raw, norm });
    }
    return out;
  }

  /**
   * Line-preserving LCS word diff that groups consecutive tokens of the same type
   * into smooth inline phrases and preserves original line structure.
   */
  function computeLineAwareDiff(refText, stuText) {
    const rawLines = (refText || '').trim().split(/\r\n|\r|\n/);
    const ref = [];
    const lineBreakAfter = new Set();

    rawLines.forEach(line => {
      const words = line.trim().split(/\s+/).filter(Boolean);
      let added = false;
      for (const raw of words) {
        const norm = normalizeWord(raw);
        if (norm) {
          ref.push({ raw, norm });
          added = true;
        }
      }
      if (added) {
        lineBreakAfter.add(ref.length - 1);
      }
    });

    const stu = tokenizeFlat(stuText);
    const n = ref.length;
    const m = stu.length;

    if (n === 0) {
      return { accuracy: 100, matched: 0, total: 0, missing: 0, extra: m, lines: [] };
    }

    const rawTokens = [];
    let matched = 0;
    let missing = 0;
    let extra = 0;

    if (m === 0) {
      ref.forEach((t, idx) => {
        rawTokens.push({ type: 'missing', text: t.raw });
        missing++;
        if (lineBreakAfter.has(idx)) rawTokens.push({ type: 'newline', text: '\n' });
      });
    } else if (n * m > 90000) {
      // Fast bag-of-words fallback for very long texts
      const stuCounts = new Map();
      stu.forEach(t => stuCounts.set(t.norm, (stuCounts.get(t.norm) || 0) + 1));
      ref.forEach((t, idx) => {
        if ((stuCounts.get(t.norm) || 0) > 0) {
          rawTokens.push({ type: 'match', text: t.raw });
          stuCounts.set(t.norm, stuCounts.get(t.norm) - 1);
          matched++;
        } else {
          rawTokens.push({ type: 'missing', text: t.raw });
          missing++;
        }
        if (lineBreakAfter.has(idx)) rawTokens.push({ type: 'newline', text: '\n' });
      });
      extra = Math.max(0, m - matched);
    } else {
      const dp = Array.from({ length: n + 1 }, () => new Uint16Array(m + 1));
      for (let i = n - 1; i >= 0; i--) {
        for (let j = m - 1; j >= 0; j--) {
          dp[i][j] = ref[i].norm === stu[j].norm
            ? dp[i + 1][j + 1] + 1
            : Math.max(dp[i + 1][j], dp[i][j + 1]);
        }
      }
      let i = 0, j = 0;
      while (i < n && j < m) {
        if (ref[i].norm === stu[j].norm) {
          rawTokens.push({ type: 'match', text: ref[i].raw });
          matched++;
          if (lineBreakAfter.has(i)) rawTokens.push({ type: 'newline', text: '\n' });
          i++; j++;
        } else if (dp[i + 1][j] >= dp[i][j + 1]) {
          rawTokens.push({ type: 'missing', text: ref[i].raw });
          missing++;
          if (lineBreakAfter.has(i)) rawTokens.push({ type: 'newline', text: '\n' });
          i++;
        } else {
          rawTokens.push({ type: 'extra', text: stu[j].raw });
          extra++;
          j++;
        }
      }
      while (i < n) {
        rawTokens.push({ type: 'missing', text: ref[i].raw });
        missing++;
        if (lineBreakAfter.has(i)) rawTokens.push({ type: 'newline', text: '\n' });
        i++;
      }
      while (j < m) {
        rawTokens.push({ type: 'extra', text: stu[j].raw });
        extra++;
        j++;
      }
    }

    // Group into lines & merge consecutive tokens of same type into smooth phrases
    const lines = [];
    let currentLine = [];
    for (const tok of rawTokens) {
      if (tok.type === 'newline') {
        if (currentLine.length > 0) {
          lines.push(currentLine);
          currentLine = [];
        }
        continue;
      }
      const prev = currentLine[currentLine.length - 1];
      if (prev && prev.type === tok.type) {
        prev.text += ' ' + tok.text;
      } else {
        currentLine.push({ type: tok.type, text: tok.text });
      }
    }
    if (currentLine.length > 0) lines.push(currentLine);

    const recall = n > 0 ? matched / n : 0;
    const precision = m > 0 ? matched / m : 0;
    const f1 = (recall + precision) > 0 ? (2 * recall * precision) / (recall + precision) : 0;

    return {
      accuracy: Math.round(f1 * 100),
      matched,
      total: n,
      missing,
      extra,
      lines
    };
  }

  function renderDiffHtml(diffResult) {
    if (!diffResult.lines.length) {
      return '<div class="text-muted small fst-italic p-3">Chưa có nội dung để đối chiếu.</div>';
    }
    const rows = diffResult.lines.map((lineTokens, idx) => {
      const hasMatch = lineTokens.some(t => t.type === 'match');
      const hasIssue = lineTokens.some(t => t.type === 'missing' || t.type === 'extra');
      const statusCls = (hasMatch && !hasIssue) ? 'is-ok' : (hasMatch ? 'is-partial' : 'is-miss');

      const segments = lineTokens.map(seg => {
        const cls = seg.type === 'match'
          ? 'gr-seg-match'
          : (seg.type === 'missing' ? 'gr-seg-missing' : 'gr-seg-extra');
        return `<span class="${cls}">${escapeHtml(seg.text)}</span>`;
      }).join('');

      return `
        <div class="gr-diff-line ${statusCls}">
          <span class="gr-diff-ln">${idx + 1}</span>
          <div class="gr-diff-content">${segments}</div>
        </div>
      `;
    }).join('');

    return `<div class="gr-diff-lines">${rows}</div>`;
  }

  // -------------------------------------------------------------------------
  // Module 1: Stopwatch
  // -------------------------------------------------------------------------
  function initStopwatch() {
    let seconds = 0;
    const timerEl = document.getElementById('live-timer');
    const hiddenEl = document.getElementById('duration_seconds');
    if (!timerEl) return;

    const interval = setInterval(() => {
      seconds++;
      if (hiddenEl) hiddenEl.value = seconds;
      const mins = String(Math.floor(seconds / 60)).padStart(2, '0');
      const secs = String(seconds % 60).padStart(2, '0');
      timerEl.textContent = `${mins}:${secs}`;
    }, 1000);

    const form = document.getElementById('review-submission-form');
    if (form) {
      form.addEventListener('submit', () => clearInterval(interval));
    }
  }

  // -------------------------------------------------------------------------
  // Module 2: Copy & Diff Workspace
  // -------------------------------------------------------------------------
  function initCopyDiffWorkspace() {
    const toggleExclude = document.getElementById('toggleExcludeExamples');
    const cards = document.querySelectorAll('.copy-doc-card');
    if (!cards.length) return;

    function refreshReferences() {
      const excludeEx = toggleExclude ? toggleExclude.checked : true;
      cards.forEach(card => {
        const fullText = card.querySelector('.js-ref-full')?.value || '';
        const noExText = card.querySelector('.js-ref-noex')?.value || fullText;
        const displayEl = card.querySelector('.js-ref-text-display');
        const badgeEl = card.querySelector('.js-ref-mode-badge');
        const targetEl = card.querySelector('.js-target-word-count');

        if (displayEl) displayEl.textContent = excludeEx ? noExText : fullText;
        if (badgeEl) badgeEl.textContent = excludeEx ? 'Đã lọc bỏ ví dụ' : 'Toàn bộ tài liệu (gồm ví dụ)';
        if (targetEl) targetEl.textContent = excludeEx ? targetEl.dataset.noex : targetEl.dataset.full;
      });
    }

    if (toggleExclude) {
      refreshReferences();
      toggleExclude.addEventListener('change', refreshReferences);
    }

    cards.forEach(card => {
      const gridEl = card.querySelector('.js-copy-grid');
      const textarea = card.querySelector('.js-copy-input');
      const writtenEl = card.querySelector('.js-written-word-count');
      const toggleRefBtn = card.querySelector('.js-toggle-ref');
      const refBox = card.querySelector('.js-ref-box');
      const previewBtn = card.querySelector('.js-preview-diff');
      const diffBox = card.querySelector('.js-live-diff-box');
      const scoreEl = card.querySelector('.js-live-diff-score');
      const statsEl = card.querySelector('.js-live-diff-stats');
      const diffOut = card.querySelector('.js-live-diff-output');

      function updateColumns() {
        if (!gridEl) return;
        const count = 1
          + (refBox && !refBox.classList.contains('d-none') ? 1 : 0)
          + (diffBox && !diffBox.classList.contains('d-none') ? 1 : 0);
        gridEl.setAttribute('data-cols', String(count));
      }

      function runLiveDiff() {
        if (!textarea || !diffOut || !scoreEl) return;
        const excludeEx = toggleExclude ? toggleExclude.checked : true;
        const refText = excludeEx
          ? (card.querySelector('.js-ref-noex')?.value || '')
          : (card.querySelector('.js-ref-full')?.value || '');

        const res = computeLineAwareDiff(refText, textarea.value);
        scoreEl.textContent = `${res.accuracy}% khớp`;
        scoreEl.classList.toggle('is-high', res.accuracy >= 80);
        scoreEl.classList.toggle('is-mid', res.accuracy >= 40 && res.accuracy < 80);
        if (statsEl) {
          statsEl.textContent = `${res.matched}/${res.total} từ`;
        }
        diffOut.innerHTML = renderDiffHtml(res);
      }

      if (textarea && writtenEl) {
        textarea.addEventListener('input', () => {
          writtenEl.textContent = tokenizeFlat(textarea.value).length;
          if (diffBox && !diffBox.classList.contains('d-none')) {
            runLiveDiff();
          }
        });
      }

      if (toggleRefBtn && refBox) {
        toggleRefBtn.addEventListener('click', () => {
          const isHidden = refBox.classList.contains('d-none');
          refBox.classList.toggle('d-none');
          toggleRefBtn.textContent = isHidden ? '🙈 Ẩn tài liệu gốc' : '👁️ Xem tài liệu gốc';
          updateColumns();
        });
      }

      if (previewBtn && diffBox && textarea) {
        previewBtn.addEventListener('click', () => {
          const isHidden = diffBox.classList.contains('d-none');
          if (isHidden) {
            runLiveDiff();
            diffBox.classList.remove('d-none');
            previewBtn.textContent = '✕ Ẩn đối chiếu';
          } else {
            diffBox.classList.add('d-none');
            previewBtn.textContent = '🔍 Đối chiếu thử';
          }
          updateColumns();
        });
      }

      if (toggleExclude) {
        toggleExclude.addEventListener('change', () => {
          if (diffBox && !diffBox.classList.contains('d-none')) {
            runLiveDiff();
          }
        });
      }

      updateColumns();
    });
  }

  // -------------------------------------------------------------------------
  // Module 3: Custom Review Method Builder Modal + Hint Toggles
  // -------------------------------------------------------------------------
  function initCustomMethods() {
    document.querySelectorAll('.js-toggle-hint').forEach(btn => {
      btn.addEventListener('click', () => {
        const hintEl = btn.nextElementSibling;
        if (hintEl) hintEl.classList.toggle('d-none');
      });
    });

    const appEl = document.getElementById('grammarReviewApp');
    const modalEl = document.getElementById('customMethodModal');
    const cmForm = document.getElementById('customMethodForm');
    if (!appEl || !modalEl || !cmForm) return;

    const storeUrl = appEl.dataset.storeUrl || '';
    const updateUrlTemplate = appEl.dataset.updateUrlTemplate || '';
    let seedItems = [];
    try {
      const seedScript = document.getElementById('grammarSeedCustomItems');
      if (seedScript) seedItems = JSON.parse(seedScript.textContent || '[]');
    } catch (e) {
      seedItems = [];
    }

    const cmHttpMethod = document.getElementById('customMethodHttpMethod');
    const cmTitle = document.getElementById('customMethodModalTitle');
    const cmName = document.getElementById('cm_name');
    const cmDesc = document.getElementById('cm_description');
    const cmPassing = document.getElementById('cm_passing_score');
    const itemsContainer = document.getElementById('customItemsContainer');

    function showModal() {
      if (window.bootstrap) {
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
      }
    }

    function reindexRows() {
      itemsContainer.querySelectorAll('.cm-item-row').forEach((row, idx) => {
        row.querySelector('.js-item-num').textContent = idx + 1;
        row.querySelectorAll('[data-field]').forEach(input => {
          input.name = `items[${idx}][${input.dataset.field}]`;
        });
      });
    }

    function addItemRow(data = {}) {
      const type = data.type || 'short_answer';
      const row = document.createElement('div');
      row.className = 'cm-item-row card border shadow-sm p-3 rounded-3 bg-white';
      row.innerHTML = `
        <div class="d-flex justify-content-between align-items-center mb-2.5 flex-wrap gap-2">
          <div class="d-flex align-items-center gap-2">
            <span class="badge bg-dark js-item-num">1</span>
            <select class="form-select form-select-sm fw-semibold" data-field="type" style="width: auto; border-radius: 7px;">
              <option value="short_answer" ${type === 'short_answer' ? 'selected' : ''}>🔹 Điền công thức / Đáp án ngắn</option>
              <option value="essay" ${type === 'essay' ? 'selected' : ''}>✍️ Chép tự luận & Đối chiếu</option>
              <option value="translation" ${type === 'translation' ? 'selected' : ''}>✏️ Dịch Việt → Anh</option>
              <option value="checklist" ${type === 'checklist' ? 'selected' : ''}>☑️ Checklist ý chính tự chấm</option>
            </select>
          </div>
          <div class="d-flex align-items-center gap-2">
            <div class="input-group input-group-sm" style="width: 115px;">
              <span class="input-group-text">Điểm</span>
              <input type="number" class="form-control" data-field="weight" min="1" max="100" value="${data.weight || 10}">
            </div>
            <button type="button" class="btn btn-sm btn-outline-danger js-remove-item" title="Xóa mục này">✕</button>
          </div>
        </div>
        <input type="hidden" data-field="id" value="${escapeHtml(data.id || '')}">
        <div class="row g-2.5">
          <div class="col-12">
            <label class="form-label small fw-bold text-secondary mb-1">Câu hỏi / Yêu cầu ôn tập <span class="text-danger">*</span></label>
            <input type="text" class="form-control form-control-sm" data-field="prompt" required
                   value="${escapeHtml(data.prompt || '')}"
                   placeholder="VD: Viết công thức thể phủ định thì Hiện tại hoàn thành...">
          </div>
          <div class="col-md-8">
            <label class="form-label small fw-bold text-secondary mb-1">Đáp án mẫu (để chấm điểm / đối chiếu)</label>
            <textarea class="form-control form-control-sm" rows="2" data-field="expected_answer"
                      placeholder="Nhập đáp án chuẩn hoặc đoạn lý thuyết mẫu để đối chiếu...">${escapeHtml(data.expected_answer || '')}</textarea>
          </div>
          <div class="col-md-4">
            <label class="form-label small fw-bold text-secondary mb-1">Gợi ý nhỏ (tùy chọn)</label>
            <textarea class="form-control form-control-sm" rows="2" data-field="hint"
                      placeholder="VD: Nhớ trợ động từ have/has...">${escapeHtml(data.hint || '')}</textarea>
          </div>
        </div>
      `;
      row.querySelector('.js-remove-item').addEventListener('click', () => {
        row.remove();
        reindexRows();
      });
      itemsContainer.appendChild(row);
      reindexRows();
    }

    function openCreateModal() {
      cmForm.action = storeUrl;
      cmHttpMethod.value = 'POST';
      cmTitle.textContent = '🛠️ Tạo Phương Pháp Ôn Tập Tùy Chỉnh';
      cmName.value = '';
      cmDesc.value = '';
      cmPassing.value = 80;
      itemsContainer.innerHTML = '';
      addItemRow({ type: 'short_answer', weight: 10 });
      showModal();
    }

    function openEditModal(method) {
      cmForm.action = updateUrlTemplate.replace('__ID__', method.id);
      cmHttpMethod.value = 'PUT';
      cmTitle.textContent = '✏️ Chỉnh Sửa Phương Pháp Ôn Tập';
      cmName.value = method.name || '';
      cmDesc.value = method.description || '';
      cmPassing.value = method.passing_score || 80;
      itemsContainer.innerHTML = '';
      const items = Array.isArray(method.items) ? method.items : [];
      if (!items.length) addItemRow({ type: 'short_answer', weight: 10 });
      else items.forEach(it => addItemRow(it));
      showModal();
    }

    document.getElementById('btnOpenCreateCustomMethod')?.addEventListener('click', openCreateModal);
    document.getElementById('btnCreateCustomMethodInline')?.addEventListener('click', openCreateModal);
    document.querySelectorAll('.js-trigger-create-custom').forEach(b => b.addEventListener('click', openCreateModal));

    document.querySelectorAll('.js-edit-custom-method').forEach(btn => {
      btn.addEventListener('click', () => {
        try {
          openEditModal(JSON.parse(btn.dataset.method));
        } catch (e) {
          console.error(e);
        }
      });
    });

    document.querySelectorAll('.js-add-item').forEach(btn => {
      btn.addEventListener('click', () => addItemRow({ type: btn.dataset.type, weight: 10 }));
    });

    document.getElementById('btnSeedFromLesson')?.addEventListener('click', () => {
      if (!seedItems.length) {
        alert('Bài học này chưa có mục đánh dấu tự động để gợi ý. Bạn có thể tự thêm câu hỏi bên dưới.');
        return;
      }
      itemsContainer.innerHTML = '';
      seedItems.forEach(it => addItemRow(it));
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    initStopwatch();
    initCopyDiffWorkspace();
    initCustomMethods();
  });
})();
