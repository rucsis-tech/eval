/**
 * P6 本日の好走確率ランキング（日別パネル・DB描画は Smarty）
 */
(function () {
  'use strict';

  let area = 'all';
  let mode = 'win';

  function activePanel() {
    return document.querySelector('.rk-day-panel:not([hidden])');
  }

  function applyFilters() {
    const panel = activePanel();
    if (!panel) return;
    const ul = panel.querySelector('.rk-list');
    if (!ul) return;
    const items = [...ul.querySelectorAll('li.rk-item')];
    if (!items.length) return;

    const sortKey = mode === 'win' ? 'win' : 'fuku';
    items.sort((a, b) => parseFloat(b.dataset[sortKey] || 0) - parseFloat(a.dataset[sortKey] || 0));

    items.forEach((li, i) => {
      const rank = i + 1;
      const showArea = area === 'all' || li.dataset.area === area;
      li.hidden = !showArea;
      ul.appendChild(li);

      const no = li.querySelector('.rk-no');
      if (no) {
        no.textContent = String(rank);
        no.className = 'rk-no' + (rank <= 3 ? ' r' + rank : '');
      }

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