/**
 * 商品詳細 — ①地方競馬 好走確率（コンテンツ形式: local）
 *
 * モック: 馬・確率データは本ファイルの LOCAL / makeField で生成。
 * 本番: 商品ヘッダー・一覧は Smarty（TOP と同様）、ここはソート等の UI のみに縮小予定。
 *
 * 遷移: 開催場・レースは SPA ではなく location.href でページ再読込（?tool_type&tool_id&venue&r）
 */
(function () {
    'use strict';

    var root = document.getElementById('toolsDetailRoot');
    if (!root) {
        return;
    }

    /** @typedef {'guest'|'free'|'subsc'} MemberType */
    /** @typedef {'subfree'|'pt'|'subsc'|'freebie'} PriceType */

    var page = {
        toolType: root.getAttribute('data-tool-type') || '',
        toolId: root.getAttribute('data-tool-id') || '',
        contentTpl: root.getAttribute('data-content-tpl') || 'local',
        memberType: /** @type {MemberType} */ (root.getAttribute('data-member-type') || 'guest'),
        priceType: /** @type {PriceType} */ (root.getAttribute('data-price-type') || 'freebie'),
        venueIdx: parseInt(root.getAttribute('data-venue') || '0', 10) || 0,
        raceBango: parseInt(root.getAttribute('data-race-bango') || '1', 10) || 1,
        userPoint: parseInt(root.getAttribute('data-user-point') || '0', 10) || 0,
        isLogin: root.getAttribute('data-is-login') === '1'
    };

    /** モック用保有ポイント（購入シート完了で減算。本番は API 決済） */
    var balance = page.userPoint;

    var yen = function (n) {
        return Number(n).toLocaleString();
    };

    var esc = function (s) {
        return String(s != null ? s : '').replace(/[&<>"]/g, function (m) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[m];
        });
    };

    function rnd(seed) {
        var h = 0;
        var str = String(seed);
        var i;
        for (i = 0; i < str.length; i++) {
            h = (h * 31 + str.charCodeAt(i)) >>> 0;
        }
        return function () {
            h = (h * 1103515245 + 12345) >>> 0;
            return (h >>> 8) / 16777216;
        };
    }

    var NAMES = [
        'エヴァルライト', 'グリーンシグナル', 'データストリーム', 'プロブフォンテン', 'マスターオッズ',
        'シンボリック', 'ライブアロー', 'ネオファクター', 'クロスレンジ', 'ブライトモード',
        'サザンクロッカー', 'ハイパーボリック', 'スカイテーブル', 'リアルタイマー', 'ゴールドウェイト',
        'フェアバリュー', 'ミッドナイトラン', 'セカンドオピニオン', 'ベイズフォルテ'
    ];
    var JOCKEYS = [
        '御神本訓史', '笹川翼', '矢野貴之', '森泰斗', '赤岡修次', '山口勲',
        '和田譲治', '本田正重', '吉原寛人', '西啓太', '永森大智', '飛田愛斗'
    ];

    function makeField(seed, n) {
        var r = rnd(seed);
        var raw = [];
        var sum = 0;
        var i;
        for (i = 0; i < n; i++) {
            var v = Math.pow(r(), 2.2) + 0.02;
            raw.push(v);
            sum += v;
        }
        return raw.map(function (v, idx) {
            var win = v / sum * 100;
            var place = Math.min(92, win * 2.4 + 6 + r() * 6);
            var waku = n <= 8 ? idx + 1 : Math.min(8, Math.ceil((idx + 1) / (n / 8)));
            return {
                num: idx + 1,
                waku: waku,
                name: NAMES[(idx * 7 + seed.length) % NAMES.length],
                jockey: JOCKEYS[(idx * 5 + seed.length) % JOCKEYS.length],
                win: win,
                place: place
            };
        });
    }

    /** 商品メタ（モック。本番は Smarty / API） */
    var PRODUCT_LOCAL = {
        cat: '地方競馬',
        name: '地方競馬 好走確率（12/20 土）',
        price: 300,
        venuePrice: 100,
        isNew: false,
        meta: [
            ['提供', 'Eval公式'],
            ['公開', '12/19 18:00'],
            ['対象', '12/20（土）地方 4場 44R']
        ],
        desc: 'Evalの好走確率を<b>地方競馬</b>でも。開催全場・全レースの<b>勝利確率</b>と<b>複勝確率</b>を掲載します。地方は<b>前日公開値（オッズによる最終補正なし）</b>で、期待値はありません。',
        points: [
            '全場・全レースの勝利確率／複勝確率',
            '開催場ごと（100pt）または全場まとめて（300pt）購入',
            'サブスク会員は追加料金なしで閲覧'
        ],
        title: '地方競馬 好走確率',
        fresh: '12/19 18:00公開（補正なし）'
    };

    /** 開催場・レース（モック。本番は DB レース一覧） */
    var LOCAL = [
        {
            v: '大井', night: true,
            races: (function () {
                var times = ['14:50', '15:20', '15:50', '16:25', '17:00', '17:35', '18:10', '18:45', '19:15', '19:45', '20:15', '20:50'];
                var names = ['C3', 'C3', 'C2', 'C2', 'C1', 'C1', 'B3', 'B3', 'B2', 'ゆりかもめ特別', 'ハイセイコー記念（SI）', 'B1'];
                var dists = ['ダ1200', 'ダ1200', 'ダ1400', 'ダ1400', 'ダ1600', 'ダ1200', 'ダ1600', 'ダ1800', 'ダ1400', 'ダ1600', 'ダ1600', 'ダ1200'];
                var counts = [12, 14, 12, 13, 14, 11, 12, 14, 13, 12, 16, 12];
                return times.map(function (time, i) {
                    return { r: i + 1, time: time, name: names[i], dist: dists[i], n: counts[i] };
                });
            }())
        },
        {
            v: '船橋', night: false,
            races: (function () {
                var times = ['10:40', '11:10', '11:40', '12:10', '12:40', '13:15', '13:50', '14:25', '15:00', '15:35', '16:10'];
                var names = ['C3', 'C3', 'C2', 'C2', 'C1', 'C1', 'B3', 'B2', 'B1', '船橋記念', 'A2'];
                return times.map(function (time, i) {
                    return { r: i + 1, time: time, name: names[i], dist: 'ダ1500', n: [10, 12, 11, 12, 12, 10, 11, 12, 12, 14, 11][i] };
                });
            }())
        },
        {
            v: '高知', night: true,
            races: (function () {
                var times = ['15:00', '15:30', '16:00', '16:35', '17:10', '17:45', '18:20', '18:55', '19:30', '20:05', '20:40'];
                var names = ['C3', 'C3', 'C2', 'C2', 'C1', 'C1', 'B', 'B', 'A', '黒潮スプリント', 'A'];
                return times.map(function (time, i) {
                    return { r: i + 1, time: time, name: names[i], dist: 'ダ1300', n: [9, 10, 10, 11, 10, 12, 11, 12, 10, 12, 11][i] };
                });
            }())
        },
        {
            v: '佐賀', night: false,
            races: (function () {
                var times = ['10:45', '11:15', '11:45', '12:20', '12:55', '13:30', '14:05', '14:40', '15:15', '15:50'];
                var names = ['C2', 'C2', 'C1', 'C1', 'B2', 'B2', 'B1', 'A2', '九州ジュニア', 'A1'];
                return times.map(function (time, i) {
                    return { r: i + 1, time: time, name: names[i], dist: 'ダ1400', n: [10, 11, 10, 12, 11, 10, 12, 11, 12, 10][i] };
                });
            }())
        }
    ];

    /**
     * モック: 大井 1〜4R だけ価格種別を変えてロック UI を確認する（本番は DB の price_type）
     * 1R subfree / 2R pt / 3R subsc / 4R freebie（要ログイン）
     * それ以外は freebie（ログイン済みなら閲覧可）
     */
    var OOI_VENUE_IDX = 0;
    var OOI_DEMO_RACE_PRICE = {
        1: 'subfree',
        2: 'pt',
        3: 'subsc',
        4: 'freebie'
    };

    /** モック: 購入済み扱い（無料会員デモでは常に未購入） */
    var ownedAll = false;
    var ownedVenues = new Set();

    var LOCK_SVG = '<svg viewBox="0 0 24 24"><rect x="5" y="11" width="14" height="9" rx="2"/>' +
        '<path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>';

    /** ソートは同一ページ内のみ（URL に載せない） */
    var lcSort = 'num';

    function getRacePriceType(venueIdx, raceBango) {
        if (venueIdx === OOI_VENUE_IDX && OOI_DEMO_RACE_PRICE[raceBango]) {
            return OOI_DEMO_RACE_PRICE[raceBango];
        }
        return 'freebie';
    }

    /**
     * TOP と同趣旨: 指定場でレース番号 wantR を解決（無ければ当該場の最終 R）
     */
    function resolveRaceBangoForVenue(venueIdx, wantR) {
        var races = LOCAL[venueIdx].races;
        var maxR = races[races.length - 1].r;
        if (wantR <= maxR) {
            return wantR;
        }
        return maxR;
    }

    function raceByBango(venueIdx, bango) {
        var races = LOCAL[venueIdx].races;
        var i;
        for (i = 0; i < races.length; i++) {
            if (races[i].r === bango) {
                return races[i];
            }
        }
        return races[races.length - 1];
    }

    /** 実装用: タブ・レース選択でフルリロード */
    function buildDetailUrl(venueIdx, raceBango) {
        var base = '/tools/tools_detail';
        var q = [
            'tool_type=' + encodeURIComponent(page.toolType),
            'tool_id=' + encodeURIComponent(page.toolId),
            'venue=' + encodeURIComponent(String(venueIdx)),
            'r=' + encodeURIComponent(String(raceBango))
        ];
        return base + '?' + q.join('&');
    }

    /**
     * レース単位の閲覧可否（モック HTML の canView 相当）
     * @param {PriceType} priceType
     * @param {number} [venueIdx]
     */
    function canViewContent(priceType, venueIdx) {
        if (page.memberType === 'guest') {
            return false;
        }
        if (priceType === 'freebie') {
            return true;
        }
        if (priceType === 'subsc') {
            return page.memberType === 'subsc';
        }
        if (priceType === 'subfree' && page.memberType === 'subsc') {
            return true;
        }
        if (ownedAll) {
            return true;
        }
        if (venueIdx !== undefined && ownedVenues.has(venueIdx)) {
            return true;
        }
        if (priceType === 'pt' || priceType === 'subfree') {
            return false;
        }
        return false;
    }

    function lockMessage(priceType) {
        if (page.memberType === 'guest') {
            return '閲覧には無料登録が必要です';
        }
        if (priceType === 'subsc') {
            return 'サブスク会員限定のコンテンツです';
        }
        if (priceType === 'subfree') {
            return 'サブスク会員は無料／' + yen(PRODUCT_LOCAL.price) + 'ptで購入して閲覧';
        }
        if (priceType === 'freebie') {
            return 'ログインすると閲覧できます';
        }
        return yen(PRODUCT_LOCAL.price) + 'ptで購入すると閲覧できます';
    }

    function lockOverlayHtml(priceType, lockSub) {
        var btns = '';
        if (page.memberType === 'guest') {
            btns = '<a class="lime" href="/auth/entry">無料登録して続ける</a>';
        } else if (priceType === 'subsc') {
            btns = '<a class="sub" href="/settle/settle_subsc">サブスクを見る</a>';
        } else if (priceType === 'freebie') {
            btns = '<a class="lime" href="/auth/login">ログインする</a>';
        } else {
            btns = '<a class="pt" href="#" data-buy="all">' + yen(PRODUCT_LOCAL.price) + 'ptで購入</a>';
            if (priceType === 'subfree') {
                btns += '<a class="sub" href="/settle/settle_subsc">サブスクなら無料</a>';
            }
        }
        var subHtml = lockSub ? '<p class="l-sub">' + lockSub + '</p>' : '';
        return '<div class="lock-ov"><span class="l-ico">' + LOCK_SVG + '</span>' +
            '<p class="l-msg">' + esc(lockMessage(priceType)) + '</p>' + subHtml +
            '<div class="l-btns">' + btns + '</div></div>';
    }

    function sortIndicator(col) {
        return lcSort === col ? '<span class="s">▼</span>' : '<span class="s idle">▼</span>';
    }

    /**
     * ロック中プレビュー（馬名・騎手は表示。好走確率は DOM に載せない＋ blurable でぼかす）
     * field は makeField の戻り値（win/place は HTML に出力しない）
     */
    function renderLockedHorseTable(field) {
        var rows = field.slice().sort(function (a, b) { return a.num - b.num; });
        var maskedProb = '<td class="v lc-prob-masked" aria-hidden="true">―</td>';
        return '<table class="lc-t lc-t-locked" data-locked="1">' +
            '<thead><tr>' +
            '<th style="width:44px" data-sort="num">馬番' + sortIndicator('num') + '</th>' +
            '<th>馬名（騎手）</th>' +
            '<th style="width:78px" class="lc-th-masked">勝利確率</th>' +
            '<th style="width:78px" class="lc-th-masked">複勝確率</th>' +
            '</tr></thead><tbody>' +
            rows.map(function (h) {
                return '<tr><td><span class="waku w' + h.waku + '">' + h.num + '</span></td>' +
                    '<td class="name">' + esc(h.name) + '<small>' + esc(h.jockey) + '</small></td>' +
                    maskedProb + maskedProb + '</tr>';
            }).join('') +
            '</tbody></table>';
    }

    function renderUnlockedHorseTable(field) {
        var winRank = field.slice().sort(function (a, b) { return b.win - a.win; }).slice(0, 3).map(function (h) { return h.num; });
        var rows = field.slice().sort(function (a, b) {
            if (lcSort === 'win') return b.win - a.win;
            if (lcSort === 'place') return b.place - a.place;
            return a.num - b.num;
        });
        return '<table class="lc-t"><thead><tr>' +
            '<th style="width:44px" data-sort="num">馬番' + sortIndicator('num') + '</th><th>馬名（騎手）</th>' +
            '<th style="width:78px" data-sort="win">勝利確率' + sortIndicator('win') + '</th>' +
            '<th style="width:78px" data-sort="place">複勝確率' + sortIndicator('place') + '</th></tr></thead><tbody>' +
            rows.map(function (h) {
                return '<tr><td><span class="waku w' + h.waku + '">' + h.num + '</span></td>' +
                    '<td class="name">' + esc(h.name) + '<small>' + esc(h.jockey) + '</small></td>' +
                    '<td class="v' + (winRank.indexOf(h.num) >= 0 ? ' hi' : '') + '">' + h.win.toFixed(1) + '%</td>' +
                    '<td class="v' + (h.place >= 50 ? ' hi' : '') + '">' + h.place.toFixed(1) + '%</td></tr>';
            }).join('') +
            '</tbody></table>';
    }

    function renderLocalContent() {
        var vi = Math.max(0, Math.min(page.venueIdx, LOCAL.length - 1));
        var rNo = resolveRaceBangoForVenue(vi, page.raceBango);
        var V = LOCAL[vi];
        var R = raceByBango(vi, rNo);
        var activePriceType = getRacePriceType(vi, R.r);
        var ok = canViewContent(activePriceType, vi);
        var field = makeField(V.v + R.r, R.n);
        var table = ok ? renderUnlockedHorseTable(field) : renderLockedHorseTable(field);

        var venueLinks = LOCAL.map(function (x, i) {
            var switchR = resolveRaceBangoForVenue(i, rNo);
            var href = buildDetailUrl(i, switchR);
            var cls = i === vi ? ' class="on"' : '';
            var night = x.night ? '<span class="nt" title="ナイター">🌙</span>' : '';
            return '<a href="' + esc(href) + '"' + cls + '>' + esc(x.v) + night + '</a>';
        }).join('');

        var raceLinks = V.races.map(function (x) {
            var href = buildDetailUrl(vi, x.r);
            var cls = x.r === R.r ? ' class="on"' : '';
            var pt = getRacePriceType(vi, x.r);
            var lk = canViewContent(pt, vi) ? '' : '<span class="lk">🔒</span>';
            return '<a href="' + esc(href) + '"' + cls + '>' + x.r + 'R<small>' + esc(x.time) + lk + '</small></a>';
        }).join('');

        var body = '<div class="lc-wrap">' +
            '<div class="lc-venues">' + venueLinks + '</div>' +
            '<div class="lc-races">' + raceLinks + '</div>' +
            '<div class="lc-head"><b>' + esc(V.v) + R.r + 'R</b><b>' + esc(R.name) + '</b>' + esc(R.dist) + '・' + R.n + '頭' +
            '<span class="nocorr">補正なし</span><span class="tm">発走 ' + esc(R.time) + '</span></div>' +
            table +
            '<p class="ct-note">※ 地方競馬の好走確率は<b>前日公開値（オッズによる最終補正なし）</b>です。期待値・シミュレーションには対応していません。赤字＝勝利確率の上位3頭／複勝確率50%以上。見出しタップで並べ替え。</p>' +
            '</div>';

        if (!ok) {
            var lockSub = '';
            if (page.memberType !== 'guest' &&
                (activePriceType === 'subfree' || activePriceType === 'pt')) {
                lockSub = 'この場だけなら <b style="color:var(--pt-soft)">' +
                    PRODUCT_LOCAL.venuePrice + 'pt</b>（下の購入ボタンから）';
            }
            return '<div class="lc-wrap">' +
                '<div class="lc-venues">' + venueLinks + '</div>' +
                '<div class="lc-races">' + raceLinks + '</div>' +
                '<div class="lc-head"><b>' + esc(V.v) + R.r + 'R</b><b>' + esc(R.name) + '</b>' + esc(R.dist) + '・' + R.n + '頭' +
                '<span class="nocorr">補正なし</span><span class="tm">発走 ' + esc(R.time) + '</span></div>' +
                '<div class="lock-wrap"><div class="blurable">' + table + '</div>' +
                lockOverlayHtml(activePriceType, lockSub) + '</div>' +
                '<p class="ct-note">※ 地方競馬の好走確率は<b>前日公開値（オッズによる最終補正なし）</b>です。期待値・シミュレーションには対応していません。赤字＝勝利確率の上位3頭／複勝確率50%以上。見出しタップで並べ替え。</p>' +
                '</div>';
        }
        return body;
    }

    function getActivePriceType() {
        var vi = Math.max(0, Math.min(page.venueIdx, LOCAL.length - 1));
        var rNo = resolveRaceBangoForVenue(vi, page.raceBango);
        var R = raceByBango(vi, rNo);
        return getRacePriceType(vi, R.r);
    }

    function renderProductHeader() {
        var p = PRODUCT_LOCAL;
        var cat = document.getElementById('catLabel');
        var name = document.getElementById('prodName');
        var prodNew = document.getElementById('prodNew');
        var meta = document.getElementById('prodMeta');
        var desc = document.getElementById('prodDesc');
        var points = document.getElementById('prodPoints');
        var ctTitle = document.getElementById('ctTitle');
        var ctFresh = document.getElementById('ctFresh');

        if (cat) cat.textContent = p.cat;
        if (name) name.textContent = p.name;
        if (prodNew) prodNew.hidden = !p.isNew;
        if (meta) {
            meta.innerHTML = p.meta.map(function (m) {
                return '<span>' + esc(m[0]) + '：<b>' + esc(m[1]) + '</b></span>';
            }).join('');
        }
        if (desc) desc.innerHTML = p.desc;
        if (points) {
            points.innerHTML = p.points.map(function (x) {
                return '<li>' + esc(x) + '</li>';
            }).join('');
        }
        if (ctTitle) ctTitle.textContent = p.title;
        if (ctFresh) ctFresh.textContent = p.fresh;
    }

    function renderPriceBand() {
        var pb = document.getElementById('priceBand');
        if (!pb) return;

        var priceType = getActivePriceType();
        var vi = Math.max(0, Math.min(page.venueIdx, LOCAL.length - 1));
        var viewing = canViewContent(priceType, vi);

        var right = '';
        if (page.memberType === 'guest') {
            right = '';
        } else if (priceType === 'freebie' && viewing) {
            right = '<span class="pb-owned">閲覧できます</span>';
        } else if (page.memberType === 'subsc' && (priceType === 'subfree' || priceType === 'subsc') && viewing) {
            right = '<span class="pb-owned">サブスクで閲覧中</span>';
        } else if (page.isLogin) {
            right = '<span class="pb-bal">保有ポイント <b>' + yen(balance) + 'pt</b></span>';
        }

        if (priceType === 'freebie') {
            pb.innerHTML = '<div><p class="pb-label">価格</p><p class="pb-price free">無料<small>（要ログイン）</small></p></div>' + right;
        } else if (priceType === 'subsc') {
            pb.innerHTML = '<div><p class="pb-label">価格</p><p class="pb-price free" style="font-size:14px;">サブスク会員限定</p></div>' + right;
        } else if (priceType === 'subfree') {
            pb.innerHTML = '<div><p class="pb-label">価格</p><div class="pb-pair">' +
                '<p class="pb-price subfree">サブスク会員 無料</p><span class="pb-or">／それ以外</span>' +
                '<p class="pb-price">' + yen(PRODUCT_LOCAL.price) + '<small>pt</small></p></div>' +
                '<p class="pb-label" style="margin-top:2px;">開催場ごと ' + PRODUCT_LOCAL.venuePrice + 'pt</p></div>' + right;
        } else {
            pb.innerHTML = '<div><p class="pb-label">価格</p><p class="pb-price">' + yen(PRODUCT_LOCAL.price) + '<small>pt</small></p></div>' + right;
        }
    }

    function renderCta() {
        var cw = document.getElementById('ctaWrap');
        if (!cw) return;

        var priceType = getActivePriceType();
        var vi = Math.max(0, Math.min(page.venueIdx, LOCAL.length - 1));
        var viewing = canViewContent(priceType, vi);
        var p = PRODUCT_LOCAL;

        if (viewing) {
            if (priceType === 'freebie' && page.memberType !== 'guest') {
                cw.innerHTML = '<p class="cta-note">無料で閲覧できます。</p>';
            } else if (page.memberType === 'subsc' && priceType !== 'freebie') {
                cw.innerHTML = '<p class="cta-note">サブスク会員のため追加料金なしで閲覧できます。</p>';
            } else {
                cw.innerHTML = '';
            }
            return;
        }

        if (page.memberType === 'guest') {
            var guestCtaLabel = priceType === 'freebie' ? '閲覧する' : 'すすむ';
            cw.innerHTML = '<a class="cta-main lime" href="/auth/entry">無料登録して' + guestCtaLabel + ' ›</a>' +
                '<a class="cta-sub" href="/auth/login">アカウントをお持ちの方は<b>ログイン</b></a>';
            return;
        }

        if (priceType === 'subsc') {
            cw.innerHTML = '<a class="cta-main subsc" href="/settle/settle_subsc">サブスクのプランを見る ›</a>' +
                '<p class="cta-note">プラン加入で対象商品がすべて見放題になります。</p>';
            return;
        }

        if (priceType === 'freebie') {
            cw.innerHTML = '<a class="cta-main lime" href="/auth/login">ログインして閲覧する ›</a>';
            return;
        }

        var needPt = p.price;
        var shortfall = balance < needPt;
        if (shortfall) {
            cw.innerHTML = '<a class="cta-main green" href="/settle/settle_point">ポイントが足りません — ポイント購入へ ›</a>' +
                '<p class="cta-note">保有 ' + yen(balance) + 'pt ／ 必要 ' + yen(needPt) + 'pt</p>';
            return;
        }

        var h = '<button type="button" class="cta-main pt" data-buy="all">全場まとめて ' + yen(needPt) + 'ptで購入</button>';
        h += '<p class="cta-note" style="margin-top:12px;">開催場ごとに購入（各' + p.venuePrice + 'pt）</p>';
        h += '<div class="cta-venue-btns">';
        LOCAL.forEach(function (x, i) {
            if (ownedVenues.has(i)) {
                h += '<span class="pb-owned cta-venue-owned">' + esc(x.v) + ' 購入済み</span>';
            } else {
                h += '<button type="button" class="cta-main pt cta-venue-buy" data-buy="v' + i + '">' +
                    esc(x.v) + ' ' + p.venuePrice + 'pt</button>';
            }
        });
        h += '</div>';
        if (priceType === 'subfree') {
            h += '<a class="cta-sub" href="/settle/settle_subsc"><b>サブスク会員なら無料</b>で見放題 ›</a>';
        }
        h += '<p class="cta-note">保有ポイント ' + yen(balance) + 'pt</p>';
        cw.innerHTML = h;
        bindPurchaseTriggers(cw);
    }

    /**
     * 購入確認ボトムシート（モック HTML の openSheet 相当）
     * @param {string} what 'all' | 'v0' … 開催場インデックス付き
     */
    function openSheet(what) {
        var sheetOv = document.getElementById('sheetOv');
        var sh = document.getElementById('sheet');
        if (!sheetOv || !sh) {
            return;
        }

        var p = PRODUCT_LOCAL;
        var isVenue = what && String(what).indexOf('v') === 0;
        var vi = isVenue ? parseInt(String(what).slice(1), 10) : null;
        var price = isVenue ? p.venuePrice : p.price;
        var itemName = p.name;

        if (isVenue && vi !== null && LOCAL[vi]) {
            itemName = p.name.replace('（', '【' + LOCAL[vi].v + '】（');
        } else {
            itemName = p.name + '【全場】';
        }

        if (balance < price) {
            window.location.href = '/settle/settle_point';
            return;
        }

        sh.innerHTML =
            '<div class="grip"></div>' +
            '<div class="sh-head"><span class="sh-title">購入内容の確認</span><span class="sh-close" data-close>✕</span></div>' +
            '<div class="sh-item"><span><span class="si-name">' + esc(itemName) + '</span><br>' +
            '<span class="si-cat">' + esc(p.cat) + '</span></span>' +
            '<span class="si-price">' + yen(price) + 'pt</span></div>' +
            '<div class="sh-bal"><span>保有ポイント</span><b>' + yen(balance) + 'pt → ' + yen(balance - price) + 'pt</b></div>' +
            '<p class="sh-terms">情報商品の性質上、<b style="color:#f2f4f8;">購入後の返金はできません</b>。' +
            'サブスク会員になると全場を無料で閲覧できます。</p>' +
            '<button type="button" class="sh-cta" id="buyBtn">' + yen(price) + 'ptで購入する</button>' +
            '<a class="sh-cancel" href="#" data-close>キャンセル</a>';

        sh.querySelectorAll('[data-close]').forEach(function (el) {
            el.addEventListener('click', function (e) {
                e.preventDefault();
                closeSheet();
            });
        });

        var buyBtn = document.getElementById('buyBtn');
        if (buyBtn) {
            buyBtn.addEventListener('click', function () {
                balance -= price;
                if (isVenue && vi !== null) {
                    ownedVenues.add(vi);
                } else {
                    ownedAll = true;
                }

                sh.innerHTML =
                    '<div class="grip"></div><div class="done-view"><div class="d-mark">' +
                    '<svg viewBox="0 0 24 24"><path d="M4 12.5l5 5L20 6.5"/></svg></div>' +
                    '<p class="d-title">購入が完了しました</p>' +
                    '<p class="d-sub">そのままコンテンツをご覧いただけます</p></div>' +
                    '<button type="button" class="sh-cta sh-cta-done" data-close>コンテンツを見る</button>';

                sh.querySelectorAll('[data-close]').forEach(function (el) {
                    el.addEventListener('click', function (e) {
                        e.preventDefault();
                        closeSheet();
                        render();
                    });
                });
            });
        }

        sheetOv.classList.add('show');
    }

    function closeSheet() {
        var sheetOv = document.getElementById('sheetOv');
        if (sheetOv) {
            sheetOv.classList.remove('show');
        }
    }

    function bindPurchaseTriggers(container) {
        if (!container) {
            return;
        }
        container.querySelectorAll('[data-buy]').forEach(function (btn) {
            btn.addEventListener('click', function (e) {
                e.preventDefault();
                openSheet(btn.getAttribute('data-buy') || 'all');
            });
        });
    }

    function renderFootNote() {
        var fn = document.getElementById('footNote');
        if (fn) {
            fn.innerHTML = '※ 情報商品の性質上、<b>購入後の返金はできません</b>。地方競馬の確率は前日公開値（補正なし）です。日付ものの商品は当日レース終了まで閲覧できます。';
        }
    }

    function bindContentEvents() {
        var area = document.getElementById('contentArea');
        if (area) {
            bindPurchaseTriggers(area);
        }
        document.querySelectorAll('.lc-t th[data-sort]').forEach(function (th) {
            th.addEventListener('click', function () {
                lcSort = th.getAttribute('data-sort') || 'num';
                var contentArea = document.getElementById('contentArea');
                if (contentArea) {
                    contentArea.innerHTML = renderLocalContent();
                    bindContentEvents();
                }
            });
        });
    }

    function render() {
        var hBal = document.querySelector('.h-point .p-num');
        if (hBal) {
            hBal.textContent = page.memberType === 'guest' ? '−' : yen(balance);
        }

        renderProductHeader();
        renderPriceBand();
        renderCta();
        renderFootNote();

        var area = document.getElementById('contentArea');
        if (area && page.contentTpl === 'local') {
            area.innerHTML = renderLocalContent();
            bindContentEvents();
        }
    }

    var sheetOv = document.getElementById('sheetOv');
    if (sheetOv) {
        sheetOv.addEventListener('click', function (e) {
            if (e.target === sheetOv) {
                closeSheet();
            }
        });
    }

    render();
})();