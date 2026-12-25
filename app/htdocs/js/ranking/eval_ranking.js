/**
 * P6 本日の好走確率ランキング（日別パネル・一覧は PHP 生成の切替のみ）
 */
(function () {
  'use strict';

  let area = 'all';
  let mode = 'win';

  function activePanel() {
    return document.querySelector('.rk-day-panel:not([hidden])');
  }

  function showActiveList() {
    const panel = activePanel();
    if (!panel) return;
    panel.querySelectorAll('.rk-list').forEach((ul) => {
      const match = ul.dataset.mode === mode && ul.dataset.area === area;
      ul.hidden = !match;
    });
  }

  document.querySelectorAll('.filter button[data-area]').forEach((b) => b.addEventListener('click', (e) => {
    if (b.disabled || b.classList.contains('is-off')) {
      return;
    }
    e.preventDefault();
    area = b.dataset.area;
    document.querySelectorAll('.filter button[data-area]').forEach((x) => x.classList.toggle('on', x === b));
    showActiveList();
  }));

  document.querySelectorAll('.filter button[data-mode]').forEach((b) => b.addEventListener('click', (e) => {
    e.preventDefault();
    mode = b.dataset.mode;
    document.querySelectorAll('.filter button[data-mode]').forEach((x) => x.classList.toggle('on', x === b));
    showActiveList();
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
      showActiveList();
    });
  }

  document.querySelectorAll('.rk-list').forEach((ul) => {
    ul.addEventListener('click', (e) => {
      const row = e.target.closest('.rk-row.locked');
      if (row) e.preventDefault();
    });
  });

  showActiveList();
})();