/**
 * 商品詳細 — ①地方競馬 好走確率（コンテンツ形式: local）
 *
 * 本番: 商品・出馬表・CTA・価格帯は Smarty。ここは購入シート開閉・表ソート・ヘッダ pt 表示のみ。
 * 開催場・レース切替は location.href でページ再読込（?tool_type&tool_id&venue&r&rc）
 */
(function () {
    'use strict';

    var root = document.getElementById('toolsDetailRoot');
    if (!root) {
        return;
    }

    var page = {
        memberType: root.getAttribute('data-member-type') || 'guest',
        userPoint: parseInt(root.getAttribute('data-user-point') || '0', 10) || 0
    };

    var yen = function (n) {
        return Number(n).toLocaleString();
    };

    /** ソートは同一ページ内のみ（URL に載せない） */
    var lcSort = 'num';

    function syncHeaderPoint() {
        var hBal = document.querySelector('.h-point .p-num');
        if (hBal) {
            hBal.textContent = page.memberType === 'guest' ? '−' : yen(page.userPoint);
        }
    }

    function parseProbCell(td) {
        if (!td) {
            return 0;
        }
        var t = (td.textContent || '').replace(/[^\d.]/g, '');
        var n = parseFloat(t);
        return isNaN(n) ? 0 : n;
    }

    function sortTableBody(table, sortKey) {
        var tbody = table.querySelector('tbody');
        if (!tbody) {
            return;
        }
        var rows = Array.prototype.slice.call(tbody.querySelectorAll('tr'));
        rows.sort(function (a, b) {
            if (sortKey === 'win') {
                return parseProbCell(b.cells[2]) - parseProbCell(a.cells[2]);
            }
            if (sortKey === 'place') {
                return parseProbCell(b.cells[3]) - parseProbCell(a.cells[3]);
            }
            var na = parseInt((a.cells[0] && a.cells[0].textContent) || '0', 10) || 0;
            var nb = parseInt((b.cells[0] && b.cells[0].textContent) || '0', 10) || 0;
            return na - nb;
        });
        rows.forEach(function (row) {
            tbody.appendChild(row);
        });
    }

    function updateSortIndicators(table, sortKey) {
        table.querySelectorAll('th[data-sort]').forEach(function (th) {
            var col = th.getAttribute('data-sort') || '';
            var span = th.querySelector('.s');
            if (!span) {
                return;
            }
            if (col === sortKey) {
                span.classList.remove('idle');
            } else {
                span.classList.add('idle');
            }
        });
    }

    function bindTableSort() {
        var area = document.getElementById('contentArea') || root;
        area.querySelectorAll('.lc-t th[data-sort]').forEach(function (th) {
            if (th.getAttribute('data-sort-bound') === '1') {
                return;
            }
            th.setAttribute('data-sort-bound', '1');
            th.addEventListener('click', function () {
                var sortKey = th.getAttribute('data-sort') || 'num';
                lcSort = sortKey;
                var table = th.closest('.lc-t');
                if (!table) {
                    return;
                }
                sortTableBody(table, sortKey);
                updateSortIndicators(table, sortKey);
            });
        });
    }

    function hideAllSheetPanels() {
        var sheet = document.getElementById('sheet');
        if (!sheet) {
            return;
        }
        sheet.querySelectorAll('[data-sheet-panel]').forEach(function (panel) {
            panel.hidden = true;
        });
    }

    function sheetPanelForBuy(what) {
        if (what === 'all') {
            return document.getElementById('sheetConfirmAll');
        }
        if (what && String(what).indexOf('v') === 0) {
            var vi = parseInt(String(what).slice(1), 10);
            if (!isNaN(vi)) {
                return document.getElementById('sheetConfirmVenue' + vi);
            }
        }
        return null;
    }

    function openSheet(what) {
        var sheetOv = document.getElementById('sheetOv');
        var panel = sheetPanelForBuy(what);
        if (!sheetOv || !panel) {
            return;
        }

        hideAllSheetPanels();
        panel.hidden = false;
        sheetOv.classList.add('show');
        sheetOv.setAttribute('aria-hidden', 'false');
    }

    function closeSheet() {
        var sheetOv = document.getElementById('sheetOv');
        if (sheetOv) {
            sheetOv.classList.remove('show');
            sheetOv.setAttribute('aria-hidden', 'true');
        }
        hideAllSheetPanels();
    }

    function initPurchaseSheetUi() {
        var sheet = document.getElementById('sheet');
        if (!sheet) {
            return;
        }

        sheet.addEventListener('click', function (e) {
            var closeEl = e.target.closest('[data-close]');
            if (!closeEl) {
                return;
            }
            e.preventDefault();
            closeSheet();
        });
    }

    var sheetOv = document.getElementById('sheetOv');
    if (sheetOv) {
        sheetOv.addEventListener('click', function (e) {
            if (e.target === sheetOv) {
                closeSheet();
            }
        });
    }

    initPurchaseSheetUi();

    root.addEventListener('click', function (e) {
        var buyBtn = e.target.closest('[data-buy]');
        if (!buyBtn) {
            return;
        }
        e.preventDefault();
        openSheet(buyBtn.getAttribute('data-buy') || 'all');
    });

    syncHeaderPoint();
    bindTableSort();
})();