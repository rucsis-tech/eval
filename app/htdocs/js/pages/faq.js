/**
 * S5 よくある質問 — カテゴリチップ・回答内アンカーのスムーズスクロール
 */
(function () {
  'use strict';

  document.addEventListener('click', (e) => {
    const a = e.target.closest('.faq-jump, [data-faq-jump]');
    if (!a) return;
    const href = a.getAttribute('href');
    if (!href || href.charAt(0) !== '#') return;
    const el = document.querySelector(href);
    if (!el) return;
    e.preventDefault();
    el.scrollIntoView({ behavior: 'smooth', block: 'start' });
  });
})();