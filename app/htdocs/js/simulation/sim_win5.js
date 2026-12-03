/**
 * P4a WIN5 的中確率算出
 * 出走表: Smarty（DB）／ステッパー・選択・結果: モック準拠
 * order・marks・勝率分布: 暫定 JS
 */
(function () {
  'use strict';

  const metaEl = document.getElementById('win5StepperMeta');
  const RACE_META = metaEl ? JSON.parse(metaEl.textContent || '[]') : [];
  const raceCount = RACE_META.length;
  const SUM_VIEW = raceCount; // 結果タブ（5レース時は data-v=5）

  if (!raceCount) {
    return;
  }

  // 暫定: モックの強さ順・印（DB 未実装）
  const MOCK_ORDER = [
    [4, 3, 7, 1, 12, 8, 2, 16, 5, 10, 6, 11, 9, 14, 13, 15],
    [1, 6, 2, 10, 5, 7, 3, 14, 8, 11, 4, 12, 9, 13],
    [13, 4, 1, 7, 5, 11, 3, 9, 2, 10, 6, 12, 8, 14],
    [13, 11, 10, 5, 7, 4, 8, 6, 12, 3, 1, 9, 15, 14, 16, 2],
    [17, 5, 1, 10, 7, 4, 2, 12, 9, 3, 11, 6, 14, 8, 16, 13, 15, 18],
  ];
  const MOCK_MARKS = [
    { 3: '◎', 1: '◯', 7: '▲', 12: '△' },
    { 1: '◎', 6: '◯', 2: '▲', 10: '△' },
    { 13: '◎', 4: '◯', 1: '▲', 7: '△' },
    { 13: '◎', 11: '◯', 10: '▲', 4: '△', 6: '△', 2: '×', 12: '☆' },
    { 17: '◎', 5: '◯', 1: '▲', 10: '△' },
  ];

  function panelEl(idx) {
    return document.querySelector(`.race-panel[data-race-idx="${idx}"]`);
  }

  function getUmabansInPanel(panel) {
    return Array.from(panel.querySelectorAll('tbody tr[data-umaban]'))
      .map(tr => parseInt(tr.dataset.umaban, 10))
      .filter(n => n > 0);
  }

  function normalizeOrder(order, umabans) {
    const set = new Set(umabans);
    const out = (order || []).filter(n => set.has(n));
    const seen = new Set(out);
    umabans.forEach(n => {
      if (!seen.has(n)) out.push(n);
    });
    return out;
  }

  // 勝利確率：各レースのorder（強さ順・印/本命と整合）に順位分布を割り当て（合計≒97%）
  function computeWinMap(order) {
    const w = order.map((_, i) => 1 / Math.pow(i + 2.2, 1.6));  // 1番人気≒28-30%の現実的な分布
    const total = w.reduce((s, x) => s + x, 0);
    const map = new Map();
    order.forEach((umaban, rankIdx) => {
      const win = Math.max(0.1, Math.round((w[rankIdx] / total) * 970) / 10);
      map.set(umaban, win);
    });
    return map;
  }

  // 暫定: order から勝率・期待値・印を DOM に反映
  function applyRaceData(raceIdx) {
    const panel = panelEl(raceIdx);
    if (!panel) return;
    const umabans = getUmabansInPanel(panel);
    const order = normalizeOrder(MOCK_ORDER[raceIdx] || [], umabans);
    const winMap = computeWinMap(order);
    const marks = MOCK_MARKS[raceIdx] || {};

    panel.querySelectorAll('tbody tr[data-umaban]').forEach(tr => {
      const umaban = parseInt(tr.dataset.umaban, 10);
      const win = winMap.get(umaban) ?? 0.1;                    // %
      const ev = 60 + ((umaban * 17 + raceIdx * 31) * 13) % 81; // 期待値：60〜140%を決定的に分散（100%超＝妙味）

      tr.dataset.win = String(win);
      tr.dataset.ev = String(ev);

      const winTd = tr.querySelector('td.rate.win');
      const evTd = tr.querySelector('td.rate.ev');
      if (winTd) {
        winTd.textContent = `${win.toFixed(1)}%`;
        winTd.classList.toggle('hi', win >= 10);
      }
      if (evTd) {
        evTd.textContent = `${ev}%`;
        evTd.classList.toggle('hi', ev >= 100);
      }

      const mark = marks[umaban] || '';
      const mkEl = tr.querySelector('.mk');
      if (mkEl) {
        mkEl.textContent = mark || '−';
        mkEl.classList.toggle('none', !mark);
      }
    });
  }

  // 選択状態（初期は未選択）
  const sel = Array.from({ length: raceCount }, () => []);

  let view = 0;

  const stepper = document.getElementById('stepper');
  const raceView = document.getElementById('raceView');
  const sumView = document.getElementById('sumView');
  const prevBtn = document.getElementById('prevBtn');
  const nextBtn = document.getElementById('nextBtn');

  function getRow(raceIdx, umaban) {
    const panel = panelEl(raceIdx);
    if (!panel) return null;
    return panel.querySelector(`tbody tr[data-umaban="${umaban}"]`);
  }

  function getWin(raceIdx, umaban) {
    const tr = getRow(raceIdx, umaban);
    if (!tr || tr.dataset.win === undefined) return 0;
    return parseFloat(tr.dataset.win) || 0;
  }

  // ---- ステッパー（モック準拠） ----
  function renderStepper() {
    const allFilled = sel.every(s => s.length > 0);
    stepper.innerHTML =
      RACE_META.map(
        (r, i) => `
    <div class="step${view === i ? ' on' : ''}${sel[i].length ? ' filled' : ''}" data-v="${i}">
      <span class="s-no">${i + 1}</span>
      <span class="s-race">${r.name || ''}</span>
      <span class="s-cnt">${sel[i].length ? sel[i].length + '頭' : '未選択'}</span>
    </div>`
      ).join('') +
      `<div class="step result${allFilled ? ' ready' : ''}${view === SUM_VIEW ? ' on' : ''}" data-v="${SUM_VIEW}">
      <span class="s-no">✓</span>
      <span class="s-race">結果</span>
      <span class="s-cnt">${allFilled ? '算出可' : '入力中'}</span>
    </div>`;
  }

  if (stepper && !stepper.dataset.bound) {
    stepper.dataset.bound = '1';
    stepper.addEventListener('click', e => {
      const el = e.target.closest('.step');
      if (!el) return;
      const v = +el.dataset.v;
      if (v === SUM_VIEW && !sel.every(s => s.length > 0)) return;
      view = v;
      renderAll();
    });
  }

  function bindPickHandlers() {
    document.querySelectorAll('.race-panel .pick').forEach(el => {
      const panel = el.closest('.race-panel');
      const raceIdx = parseInt(panel.dataset.raceIdx, 10);
      el.addEventListener('change', () => {
        const n = parseInt(el.dataset.num, 10);
        if (el.checked) {
          if (!sel[raceIdx].includes(n)) sel[raceIdx].push(n);
        } else {
          sel[raceIdx] = sel[raceIdx].filter(x => x !== n);
        }
        renderStepper();
        updateNavBtns();
      });
    });
  }

  function syncCheckboxState() {
    document.querySelectorAll('.race-panel').forEach(panel => {
      const raceIdx = parseInt(panel.dataset.raceIdx, 10);
      panel.querySelectorAll('.pick').forEach(el => {
        const n = parseInt(el.dataset.num, 10);
        el.checked = sel[raceIdx].includes(n);
      });
    });
  }

  function renderRacePanels() {
    document.querySelectorAll('.race-panel').forEach(panel => {
      const raceIdx = parseInt(panel.dataset.raceIdx, 10);
      panel.hidden = raceIdx !== view;
    });
  }

  function updateNavBtns() {
    if (!prevBtn || !nextBtn) return;
    prevBtn.hidden = view === 0;
    const last = view === raceCount - 1;
    nextBtn.textContent = last ? '的中確率を算出 ▶' : '次のレースへ ▶';
    if (view < raceCount) {
      nextBtn.classList.toggle('disabled', sel[view].length === 0);
    } else {
      nextBtn.classList.remove('disabled');
    }
  }

  // ---- サマリービュー（モック準拠） ----
  function renderSummary() {
    const rows = RACE_META.map((r, i) => {
      const nums = [...sel[i]].sort((a, b) => a - b);
      const badges = nums
        .map(n => {
          const tr = getRow(i, n);
          const waku = tr?.querySelector('.waku')?.className.match(/\bw(\d+)/)?.[1] || '1';
          return `<span class="waku w${waku}">${n}</span>`;
        })
        .join('');
      let oneName = '';
      if (nums.length === 1) {
        const tr = getRow(i, nums[0]);
        const name = tr?.querySelector('.name')?.childNodes[0]?.textContent?.trim() || '';
        oneName = name ? `<span class="one-name">${name}</span>` : '';
      }
      const empty = nums.length === 0 ? '<span class="none">未選択</span>' : '';
      return `<div class="sum-row" data-v="${i}">
      <span class="r-no">(${i + 1})</span>
      <span class="r-race">${r.name || ''}</span>
      <span class="r-sel">${badges}${oneName}${empty}</span>
      <span class="chev">›</span>
    </div>`;
    }).join('');
    const sumList = document.getElementById('sumList');
    if (sumList) sumList.innerHTML = rows;

    const pts = sel.reduce((s, x) => s * x.length, 1);
    const hit = sel.reduce(
      (p, nums, i) => p * nums.reduce((s, n) => s + getWin(i, n), 0) / 100,
      1
    );
    document.getElementById('sumPts').textContent = pts.toLocaleString() + '点';
    const hp = hit * 100;
    document.getElementById('sumHit').textContent =
      hp >= 1 ? `${hp.toFixed(2)}%` : `${hp.toFixed(3)}%`;
  }

  const sumList = document.getElementById('sumList');
  if (sumList && !sumList.dataset.bound) {
    sumList.dataset.bound = '1';
    sumList.addEventListener('click', e => {
      const row = e.target.closest('.sum-row');
      if (!row) return;
      view = +row.dataset.v;
      renderAll();
    });
  }

  function renderAll() {
    renderStepper();
    const isSum = view === SUM_VIEW;
    raceView.hidden = isSum;
    sumView.hidden = !isSum;
    if (isSum) {
      renderSummary();
    } else {
      renderRacePanels();
      syncCheckboxState();
      updateNavBtns();
    }
    window.scrollTo({ top: 0, behavior: 'instant' });
  }

  for (let i = 0; i < raceCount; i++) {
    applyRaceData(i);
  }
  bindPickHandlers();

  if (prevBtn) {
    prevBtn.addEventListener('click', e => {
      e.preventDefault();
      if (view > 0 && view < SUM_VIEW) {
        view--;
        renderAll();
      }
    });
  }
  if (nextBtn) {
    nextBtn.addEventListener('click', e => {
      e.preventDefault();
      if (view >= raceCount) return;
      if (sel[view].length === 0) return;
      view = view === raceCount - 1 ? SUM_VIEW : view + 1;
      renderAll();
    });
  }

  renderAll();
})();