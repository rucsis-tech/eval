/**
 * P9 アンケート一覧（タブ切替のみ。カードは enquete_top.tpl / Smarty）
 */
(function () {
    'use strict';

    var listOpen = document.getElementById('svListOpen');
    var listClosed = document.getElementById('svListClosed');
    if (!listOpen || !listClosed) return;

    function showTab(tab) {
        listOpen.hidden = tab !== 'open';
        listClosed.hidden = tab !== 'closed';
    }

    document.querySelectorAll('.c-tabs a').forEach(function (t) {
        t.addEventListener('click', function (e) {
            e.preventDefault();
            var tab = t.dataset.tab || 'open';
            document.querySelectorAll('.c-tabs a').forEach(function (x) {
                x.classList.toggle('on', x === t);
            });
            showTab(tab);
        });
    });

    showTab('open');
})();