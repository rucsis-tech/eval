/**
 * P2 おすすめ攻略ツール（モックデータ駆動）
 */
(function () {
    'use strict';

    var GENRES = [
        { id: 'g0', sort: 0, visible: true, head: true, name: '地方競馬 好走確率', en: 'LOCAL RACING', desc: '補正なし・勝利／複勝確率' },
        { id: 'g2', sort: 2, visible: true, name: 'ファクター特化' },
        { id: 'g3', sort: 3, visible: true, name: 'まとめ・時短' },
        { id: 'g4', sort: 4, visible: true, name: 'エキスパート予想' }
    ];
    var PRODUCTS = [
        { id: 't001', genre: 'g0', sort: 1, visible: true, tpl: 'local', icon: '🏇', color: 'navy', name: '地方競馬 好走確率（本日 11/12）', desc: '開催全場・全レースの勝利確率と複勝確率（前日公開値・補正なし）', price: { type: 'subfree', value: 300 }, isNew: true },
        { id: 't002', genre: 'g0', sort: 2, visible: true, tpl: 'local', icon: '🌙', color: 'gray', name: '地方競馬 好走確率（明日 11/13）', desc: '翌日分は前日18:00ごろ公開。開催場ごとの購入も可', price: { type: 'subfree', value: 300 }, isNew: false },
        // { id: 't201', genre: 'g2', sort: 1, visible: true, icon: '📈', color: 'green', name: '本日のラップ分析情報', desc: '想定ラップから導く展開利・該当馬を開催別にまとめ', price: { type: 'pt', value: 300 }, isNew: true },
        // { id: 't202', genre: 'g2', sort: 2, visible: true, icon: '🧬', color: 'gold', name: '本日の血統分析情報', desc: 'コース適性×血統傾向で確率を裏付ける該当馬リスト', price: { type: 'pt', value: 300 }, isNew: false },
        // { id: 't203', genre: 'g2', sort: 3, visible: true, tpl: 'index', icon: '📊', color: 'green', name: 'Eval指数（11/22 中央 全レース）', desc: '全出走馬の指数とS〜Cランク。レース一覧から各レースへ', price: { type: 'pt', value: 300 }, isNew: true },
        // { id: 't204', genre: 'g2', sort: 4, visible: true, tpl: 'file', icon: '📄', color: 'red', name: '重賞データブック：マイルCS', desc: '過去10年の傾向レポート（PDF）＋集計用データ（CSV）', price: { type: 'pt', value: 800 }, isNew: true },
        // { id: 't301', genre: 'g3', sort: 1, visible: true, icon: '🐎', color: 'red', name: '本日の推奨馬リスト', desc: '連対率40%超×人気乖離で選ぶ全開催の軸候補', price: { type: 'pt', value: 500 }, isNew: true },
        // { id: 't302', genre: 'g3', sort: 2, visible: true, icon: '🎯', color: 'navy', name: '高好走確率リスト（SABCランク）', desc: '好走確率50%以上／40%以上の該当馬を毎日自動更新', price: { type: 'sub' }, isNew: false },
        // { id: 't303', genre: 'g3', sort: 3, visible: true, icon: '🚫', color: 'gray', name: '危険な人気馬リスト', desc: '人気と確率が乖離した“過剰人気”を事前に警告', price: { type: 'pt', value: 300 }, isNew: false },
        // { id: 't401', genre: 'g4', sort: 1, visible: true, tpl: 'yoso', icon: '🎯', color: 'red', name: '【11/22 京都】10R・11R 予想パック', desc: '展開読みの予想家による見解・印・買い目（金額つき）', price: { type: 'pt', value: 500 }, isNew: true },
        // { id: 't402', genre: 'g4', sort: 2, visible: true, tpl: 'yoso', icon: '📝', color: 'navy', name: '【マイルCS】見解だけ（印なし）', desc: 'テキストのみの読み物型。買い目は載せない形式', price: { type: 'pt', value: 100 }, isNew: false }
    ];

    function esc(s) {
        return String(s).replace(/[&<>"]/g, function (m) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[m];
        });
    }

    function priceHTML(p) {
        if (p.type === 'free') return '<span class="g-price free">無料</span>';
        if (p.type === 'sub') return '<span class="g-price sub">サブスク</span>';
        if (p.type === 'subfree') {
            return '<span class="g-price subfree"><b>会員無料</b><small>／' + p.value.toLocaleString() + 'pt</small></span>';
        }
        return '<span class="g-price">' + p.value.toLocaleString() + 'pt</span>';
    }

    function itemsOf(g) {
        return PRODUCTS.filter(function (p) { return p.genre === g.id && p.visible; })
            .sort(function (a, b) { return a.sort - b.sort; });
    }

    function card(p) {
        var href = '/tools/tools_detail?id=' + encodeURIComponent(p.id);
        if (p.tpl) {
            href += '&tpl=' + encodeURIComponent(p.tpl);
        }
        return '<a href="' + /*href*/ + '" data-id="' + esc(p.id) + '" style="pointer-events: none; opacity: 0.5;">' +
            '<span class="g-ico g-' + p.color + '">' + p.icon + '</span>' +
            '<span class="g-body">' +
            '<span class="g-title">' + esc(p.name) + (p.isNew ? '<span class="new">NEW</span>' : '') + '</span>' +
            '<span class="g-desc">' + esc(p.desc) + '</span>' +
            '</span>' + priceHTML(p.price) + '</a>';
    }

    var sectionsEl = document.getElementById('genreSections');
    if (!sectionsEl) return;

    var genres = GENRES.filter(function (g) { return g.visible; }).sort(function (a, b) { return a.sort - b.sort; });
    var headed = genres.filter(function (g) { return g.head && itemsOf(g).length; });
    var flat = genres.filter(function (g) { return !g.head; }).reduce(function (acc, g) {
        return acc.concat(itemsOf(g));
    }, []);

    sectionsEl.innerHTML = headed.map(function (g) {
        return '<section>' +
            '<div class="sec-title"><h2>' + esc(g.name) + '</h2><span class="rel-tag">先行配信</span>' +
            '<span class="cat-desc">' + esc(g.desc) + '</span></div>' +
            '<div class="goods">' + itemsOf(g).map(card).join('') + '</div></section>';
    }).join('') + (flat.length ? '<section>' +
        '<div class="sec-title"><h2>ツール一覧</h2><span class="en">TOOLS</span></div>' +
        '<div class="goods">' + flat.map(card).join('') + '</div></section>' : '');

    function mockIcon(kind, c1, c2, txt) {
        var inner = '';
        if (kind === 'person') {
            inner = '<circle cx="50" cy="41" r="17" fill="' + c2 + '"/><ellipse cx="50" cy="96" rx="33" ry="27" fill="' + c2 + '"/>';
        } else if (kind === 'mono') {
            inner = '<text x="50" y="50" dy=".36em" text-anchor="middle" font-family="Helvetica,Arial,sans-serif" font-weight="900" font-size="' + (txt.length > 1 ? 34 : 46) + '" fill="' + c2 + '">' + txt + '</text>';
        } else if (kind === 'stripes') {
            inner = [0, 1, 2, 3, 4, 5].map(function (i) {
                return '<rect x="' + (-40 + i * 26) + '" y="-20" width="12" height="160" fill="' + c2 + '" transform="rotate(30 50 50)"/>';
            }).join('');
        } else if (kind === 'target') {
            inner = '<circle cx="50" cy="50" r="30" fill="none" stroke="' + c2 + '" stroke-width="7"/><circle cx="50" cy="50" r="15" fill="none" stroke="' + c2 + '" stroke-width="7"/><circle cx="50" cy="50" r="4" fill="' + c2 + '"/>';
        } else if (kind === 'shoe') {
            inner = '<path d="M30 30 v18 a20 20 0 0 0 40 0 v-18" fill="none" stroke="' + c2 + '" stroke-width="10" stroke-linecap="round"/><circle cx="34" cy="42" r="2.6" fill="' + c1 + '"/><circle cx="66" cy="42" r="2.6" fill="' + c1 + '"/>';
        } else if (kind === 'logo') {
            inner = '<path d="M50 18 L80 50 L50 82 L20 50 Z" fill="' + c2 + '"/><path d="M50 34 L66 50 L50 66 L34 50 Z" fill="' + c1 + '"/>';
        }
        var bg = kind === 'person'
            ? '<defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="' + c1 + '"/><stop offset="1" stop-color="' + (txt || c1) + '"/></linearGradient></defs><rect width="100" height="100" fill="url(#g)"/>'
            : '<rect width="100" height="100" fill="' + c1 + '"/>';
        return 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100">' + bg + inner + '</svg>');
    }

    var AMB_OFFICIAL_ICON = mockIcon('logo', '#0d2b52', '#00c98d');
    var AMBASSADORS = [
        { name: 'うまログ太郎', icon: mockIcon('person', '#ff9a5a', '#fff3e6', '#e0485e') },
        { name: 'Kei｜地方競馬', icon: mockIcon('mono', '#14233d', '#5fb4ff', 'K') },
        { name: '血統メモ', icon: mockIcon('stripes', '#2b1d3f', '#a77bff') },
        { name: 'みお🐴', icon: mockIcon('person', '#ffd1dc', '#ffffff', '#ff8fb1') },
        { name: 'WIN5職人', icon: mockIcon('target', '#0f2a22', '#c8f31d') },
        { name: 'データ馬場', icon: mockIcon('mono', '#f3f5f8', '#0b0c10', 'DB') },
        { name: 'ナイター大井', icon: mockIcon('shoe', '#101a3a', '#f0c44a') },
        { name: 'さくら｜一口馬主', icon: mockIcon('person', '#7fd6c2', '#f4fffb', '#2f8f9d') },
        { name: 'ハル@回収率重視の三連単フォーメーション研究所', icon: mockIcon('mono', '#e6394f', '#ffffff', 'H') },
        { name: 'ゆうき｜POG', icon: mockIcon('person', '#5b8def', '#eaf1ff', '#283a8f') }
    ];

    var off = document.getElementById('ambOfficialIcon');
    if (off) { off.src = AMB_OFFICIAL_ICON; off.alt = 'Eval'; }
    var ambCount = document.getElementById('ambCount');
    if (ambCount) ambCount.textContent = AMBASSADORS.length + '名が活用法や的中報告を発信中';
    var ambStack = document.getElementById('ambStack');
    if (ambStack) {
        ambStack.innerHTML = AMBASSADORS.slice(0, 5).map(function (a) {
            return '<img src="' + a.icon + '" alt="" loading="lazy">';
        }).join('');
    }
})();