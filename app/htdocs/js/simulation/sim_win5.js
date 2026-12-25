/**
 * P4a WIN5 的中確率算出
 * 出走表・勝率（A側）・期待値: Smarty（DB）／印: TOP と同じ localStorage
 */
(function () {
  'use strict';

  const metaEl = document.getElementById('win5StepperMeta');
  const RACE_META = metaEl ? JSON.parse(metaEl.textContent || '[]') : [];
  const raceCount = RACE_META.length;
  const SUM_VIEW = raceCount;

  const win5Boot = window.WIN5_PAGE || {};
  const canViewProbs = !!win5Boot.canViewProbs;
  const SUM_HIT_LOCKED_MSG = '結果表示はサブスク限定です';

  const MARK_STORAGE_KEY = 'evm_top_race_marks_v1';

  if (!raceCount) {
    return;
  }

  function panelEl(idx) {
    return document.querySelector(`.race-panel[data-race-idx="${idx}"]`);
  }

  function readMarkStore() {
    try {
      const raw = localStorage.getItem(MARK_STORAGE_KEY);
      if (!raw) return {};
      const parsed = JSON.parse(raw);
      return parsed && typeof parsed === 'object' ? parsed : {};
    } catch (e) {
      return {};
    }
  }

  function applyMkSpan(mk, mark) {
    if (!mk) return;
    if (!mark) {
      mk.textContent = '−';
      mk.classList.add('none');
      return;
    }
    mk.textContent = mark;
    mk.classList.remove('none');
  }

  function restoreRaceMarksFromStorage() {
    const store = readMarkStore();
    document.querySelectorAll('.race-panel').forEach(panel => {
      const raceCode = String(panel.dataset.raceCode || '').trim();
      if (!raceCode) return;
      const marks = store[raceCode];
      if (!marks || typeof marks !== 'object') return;
      panel.querySelectorAll('tbody tr[data-umaban]').forEach(tr => {
        const ub = String(tr.dataset.umaban || '');
        const mkEl = tr.querySelector('.mk');
        if (mkEl) applyMkSpan(mkEl, marks[ub] || '');
      });
    });
  }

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

  function allRacesHaveSelection() {
    return sel.every(s => s.length > 0);
  }

  function getWin(raceIdx, umaban) {
    if (canViewProbs) {
      const tr = getRow(raceIdx, umaban);
      if (!tr || tr.dataset.win === undefined) return 0;
      return parseFloat(tr.dataset.win) || 0;
    }
    return 0;
  }

  function renderStepper() {
    const allFilled = allRacesHaveSelection();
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
      if (v === SUM_VIEW && !allRacesHaveSelection()) return;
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
      const needAll = view === raceCount - 1;
      const canProceed = needAll ? allRacesHaveSelection() : sel[view].length > 0;
      nextBtn.classList.toggle('disabled', !canProceed);
    } else {
      nextBtn.classList.remove('disabled');
    }
  }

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
    document.getElementById('sumPts').textContent = pts.toLocaleString() + '点';
    const sumHitEl = document.getElementById('sumHit');
    if (!canViewProbs) {
      if (sumHitEl) {
        sumHitEl.textContent = SUM_HIT_LOCKED_MSG;
        sumHitEl.classList.add('locked-msg');
      }
      return;
    }
    if (sumHitEl) {
      sumHitEl.classList.remove('locked-msg');
    }
    const hit = sel.reduce(
      (p, nums, i) => p * nums.reduce((s, n) => s + getWin(i, n), 0) / 100,
      1
    );
    const hp = hit * 100;
    if (sumHitEl) {
      sumHitEl.textContent = hp >= 1 ? `${hp.toFixed(2)}%` : `${hp.toFixed(3)}%`;
    }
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

  restoreRaceMarksFromStorage();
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
      if (view === raceCount - 1) {
        if (!allRacesHaveSelection()) return;
        view = SUM_VIEW;
      } else {
        if (sel[view].length === 0) return;
        view++;
      }
      renderAll();
    });
  }

  renderAll();
})();