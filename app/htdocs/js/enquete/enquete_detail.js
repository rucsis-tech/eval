/**
 * P9 アンケート詳細（回答フォームは enquete_detail.tpl / Smarty。本 JS は検証・送信遷移のみ）
 */
(function () {
    'use strict';

    var submitBtn = document.getElementById('submitBtn');
    var dtWrap = document.getElementById('dtWrap');
    if (!dtWrap) return;

    if (!submitBtn) return;

    function questionBlocks() {
        return Array.from(dtWrap.querySelectorAll('.q-block[data-question-index]'));
    }

    function validate() {
        var ok = questionBlocks().every(function (block) {
            var q = block.getAttribute('data-question-index');
            var picks = block.querySelectorAll('.pick[data-q="' + q + '"]');
            if (!picks.length) return true;
            return block.querySelectorAll('.pick[data-q="' + q + '"]:checked').length > 0;
        });
        submitBtn.classList.toggle('disabled', !ok);
    }

    dtWrap.querySelectorAll('.pick').forEach(function (el) {
        el.addEventListener('change', validate);
    });

    submitBtn.addEventListener('click', function () {
        if (submitBtn.classList.contains('disabled')) return;
        // 回答 API 未接続のためサンクスへ遷移（表示バリエーションは thanks 側 PHP）
        location.href = '/enquete/enquete_thanks';
    });

    validate();
})();