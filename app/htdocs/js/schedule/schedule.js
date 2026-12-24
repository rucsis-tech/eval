/**
 * P18 開催日程（日リストは schedule.tpl。曜日・本日ハイライトを補完）
 */
(function () {
    'use strict';

    var DOW = ['日', '月', '火', '水', '木', '金', '土'];
    var DOW_CLS = { '0': 'sun', '6': 'sat' };

    // 本日の日付（年-月-日）
    function todayYmdLocal() {
        var d = new Date();
        var m = d.getMonth() + 1;
        var day = d.getDate();
        return d.getFullYear() + '-' + (m < 10 ? '0' : '') + m + '-' + (day < 10 ? '0' : '') + day;
    }

    var todayYmd = todayYmdLocal();
    // 曜日・本日ハイライト
    document.querySelectorAll('.day-card[data-day]').forEach(function (card) {
        var ymd = card.getAttribute('data-day');
        if (!ymd) return;
        var parts = ymd.split('-');
        if (parts.length !== 3) return;
        var dt = new Date(Number(parts[0]), Number(parts[1]) - 1, Number(parts[2]));
        if (isNaN(dt.getTime())) return;
        var w = dt.getDay();
        var dowEl = card.querySelector('.d-dow');
        if (dowEl) {
            dowEl.textContent = DOW[w] || '';
            if (DOW_CLS[String(w)]) dowEl.classList.add(DOW_CLS[String(w)]);
        }
        // 本日
        if (ymd === todayYmd) {
            card.classList.add('today');
            if (!card.querySelector('.today-mk')) {
                var mk = document.createElement('span');
                mk.className = 'today-mk';
                mk.textContent = '本日';
                card.insertBefore(mk, card.firstChild);
            }
        }
    });
})();