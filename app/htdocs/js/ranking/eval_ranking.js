/**
 * P6 本日の好走確率ランキング（日別パネル・DB描画は Smarty）
 */
(function () {
  'use strict';

  const GUEST_MASK_LIMIT = 3;

  let area = 'all';
  let mode = 'win';

  function activePanel() {
    return document.querySelector('.rk-day-panel:not([hidden])');
  }

  function esc(s) {
    const d = document.createElement('div');
    d.textContent = s == null ? '' : String(s);
    return d.innerHTML;
  }

  function setProbModeVisibility(li) {
    li.querySelectorAll('[data-prob-kind]').forEach((el) => {
      el.hidden = el.dataset.probKind !== mode;
    });
    li.querySelectorAll('[data-prob-label]').forEach((el) => {
      el.hidden = el.dataset.probLabel !== mode;
    });
    const fin = li.querySelector('.st-fin');
    if (fin) {
      fin.closest('[data-prob-label]').hidden = mode !== 'win';
    }
  }

  function clearRowContent(row) {
    row.querySelectorAll('.rk-body, .rk-prob, .rk-ev, .rk-go').forEach((el) => el.remove());
  }

  function ensureRowContent(row, li) {
    if (row.querySelector('.rk-body')) {
      return;
    }
    const d = li.dataset;
    const areaLbl = d.area === 'jra' ? '中央' : '地方';
    const chakujun = parseInt(d.chakujun || '0', 10);
    const posHtml = chakujun > 0
      ? `<span class="pos-b${chakujun <= 3 ? ' p' + chakujun : ''}">${chakujun}着</span>`
      : '';
    const hassoHtml = d.hassoDisp ? `<span class="rc-t">発走 ${esc(d.hassoDisp)}</span>` : '';
    const evHi = d.evHi === '1';
    const winMid = d.probWinMid === '1';
    const fukuMid = d.probFukuMid === '1';
    const isFinal = d.isFinal === '1';
    const probWin = esc(d.tanshoDisp);
    const probFuku = esc(d.fukushoDisp);
    const evDisp = esc(d.evDisp);

    const body = document.createElement('span');
    body.className = 'rk-body';
    body.innerHTML = `<span class="rk-name">${esc(d.bamei)}<small>${esc(d.kishumei)}</small></span>`
      + `<span class="rk-race"><span class="lc">${areaLbl}</span><b>${esc(d.placeName)}${esc(d.raceNo)}R</b>`
      + posHtml + hassoHtml + '</span>';

    const prob = document.createElement('span');
    prob.className = 'rk-prob';
    prob.innerHTML = `<span class="v${winMid ? ' mid' : ''}" data-prob-kind="win">${probWin}%</span>`
      + `<span class="v${fukuMid ? ' mid' : ''}" data-prob-kind="fuku" hidden>${probFuku}%</span>`
      + `<span class="u" data-prob-label="win">${isFinal ? '<span class="st-fin">最終</span>' : '勝利確率'}</span>`
      + '<span class="u" data-prob-label="fuku" hidden>複勝確率</span>';

    const ev = document.createElement('span');
    ev.className = 'rk-ev';
    ev.innerHTML = `<span class="v${evHi ? ' hi' : ''}">${evDisp}%</span>`
      + (evHi ? '<span class="myomi">妙味</span>' : '<span class="u">単勝期待値</span>');

    const go = document.createElement('span');
    go.className = 'rk-go';
    go.textContent = '›';

    row.appendChild(body);
    row.appendChild(prob);
    row.appendChild(ev);
    row.appendChild(go);
  }

  function applyRowLockState(li, rank, locked, lockMsg) {
    const row = li.querySelector('.rk-row');
    if (!row) return;
    const d = li.dataset;
    const hasResult = d.hasResult === '1';
    const placeRace = `${d.placeName || ''}${d.raceNo || ''}R`;

    if (locked) {
      row.classList.add('locked');
      row.setAttribute('data-lockmsg', lockMsg);
      row.setAttribute('href', '#');
      row.setAttribute('title', lockMsg);
      clearRowContent(row);
    } else {
      row.classList.remove('locked');
      row.removeAttribute('data-lockmsg');
      row.setAttribute('href', d.href || '#');
      row.setAttribute('title', `タップで${placeRace}の${hasResult ? '結果・払戻し' : '出馬表'}へ`);
      ensureRowContent(row, li);
      setProbModeVisibility(li);
    }

    const no = row.querySelector('.rk-no');
    if (no) {
      no.textContent = String(rank);
      no.className = 'rk-no' + (rank <= 3 ? ' r' + rank : '');
    }
  }

  function applyFilters() {
    const panel = activePanel();
    if (!panel) return;
    const ul = panel.querySelector('.rk-list');
    if (!ul) return;
    const items = [...ul.querySelectorAll('li.rk-item')];
    if (!items.length) return;

    const maskGuest = panel.dataset.guestMask === '1';
    const lockMsg = panel.dataset.guestLockMsg || '無料登録で4位以下を表示';
    const sortKey = mode === 'win' ? 'win' : 'fuku';
    items.sort((a, b) => parseFloat(b.dataset[sortKey] || 0) - parseFloat(a.dataset[sortKey] || 0));

    let visibleRank = 0;
    items.forEach((li) => {
      const showArea = area === 'all' || li.dataset.area === area;
      li.hidden = !showArea;
      ul.appendChild(li);
      if (!showArea) {
        return;
      }

      visibleRank += 1;
      const locked = maskGuest && visibleRank > GUEST_MASK_LIMIT;
      applyRowLockState(li, visibleRank, locked, lockMsg);
    });
  }

  document.querySelectorAll('.filter button[data-area]').forEach((b) => b.addEventListener('click', (e) => {
    if (b.disabled || b.classList.contains('is-off')) {
      return;
    }
    e.preventDefault();
    area = b.dataset.area;
    document.querySelectorAll('.filter button[data-area]').forEach((x) => x.classList.toggle('on', x === b));
    applyFilters();
  }));

  document.querySelectorAll('.filter button[data-mode]').forEach((b) => b.addEventListener('click', (e) => {
    e.preventDefault();
    mode = b.dataset.mode;
    document.querySelectorAll('.filter button[data-mode]').forEach((x) => x.classList.toggle('on', x === b));
    applyFilters();
  }));

  const dayNav = document.getElementById('dayNav');
  if (dayNav) {
    dayNav.addEventListener('click', (e) => {
      const btn = e.target.closest('.dn-tab');
      if (!btn) return;
      e.preventDefault();
      const code = btn.dataset.dateCode;
      dayNav.querySelectorAll('.dn-tab').forEach((b) => b.classList.toggle('on', b === btn));
      document.querySelectorAll('.rk-day-panel').forEach((p) => {
        p.hidden = p.dataset.dateCode !== code;
      });
      applyFilters();
    });
  }

  document.querySelectorAll('.rk-list').forEach((ul) => {
    ul.addEventListener('click', (e) => {
      const row = e.target.closest('.rk-row.locked');
      if (row) e.preventDefault();
    });
  });

  applyFilters();
})();