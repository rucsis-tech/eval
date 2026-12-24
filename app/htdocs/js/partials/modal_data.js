/**
 * キャンペーンモーダル暫定データ（DB 未実装）
 * sim_win5.js の MOCK_ORDER と同様、本番は PHP/Smarty 描画に差し替え予定。
 */
(function () {
    'use strict';

    const MAX_PER_SESSION = 3;

    const MODALS_CATALOG = [
        {
            id: 'cp-spat4',
            type: 'campaign',
            priority: 80,
            audience: ['guest', 'free', 'paid'],
            visual: 'v-tie',
            lbl: 'タイアップ企画',
            title: 'SPAT4×Eval MODE<br>連携キャンペーン開催中',
            desc: '期間中の投票で最大10,000ptプレゼント（〜7/31）',
            cta: 'キャンペーン詳細を見る ▶',
            href: '/lp/campaign?id=cp-spat4',
        },
        {
            id: 'cp-reg',
            type: 'campaign',
            priority: 70,
            audience: ['guest'],
            visual: 'v-reg',
            lbl: '新規登録特典',
            title: '今なら無料登録で<br>100ptプレゼント',
            desc: '登録は30秒・メールアドレスだけでOK（〜8/31）',
            cta: '無料登録する ▶',
            href: '/auth/entry',
        },
        {
            id: 'cp-subfree',
            type: 'campaign',
            priority: 60,
            audience: ['free'],
            visual: 'v-sub',
            lbl: '期間限定',
            title: 'プレミアムプラン<br>初月無料キャンペーン',
            desc: '全レースの確率・期待値が今なら初月0円（〜8/10）',
            cta: '初月無料で試す ▶',
            href: '/settle/settle_subsc',
        },
        {
            id: 'cp-up',
            type: 'campaign',
            priority: 55,
            audience: ['light'],
            visual: 'v-sub',
            lbl: 'アップグレード',
            title: '中央も地方も全部見る<br>プレミアムへ',
            desc: '差額のみで今月から切替可能',
            cta: 'プランを見る ▶',
            href: '/settle/settle_subsc',
        },
        {
            id: 'cp-ptsale',
            type: 'campaign',
            priority: 40,
            audience: ['free', 'paid'],
            visual: 'v-pt',
            lbl: 'ptセール',
            title: 'ポイント20%増量セール',
            desc: '期間中のpt購入で20%ボーナス（〜7/27）',
            cta: 'ポイントを購入する ▶',
            href: '/settle/settle_point',
        },
    ];

    const matchAud = (m, st) =>
        (m.audience || []).includes(st) ||
        ((m.audience || []).includes('paid') && (st === 'premium' || st === 'light'));

    function resolveList(audience) {
        return MODALS_CATALOG.filter(m => matchAud(m, audience))
            .sort(
                (a, b) =>
                    (b.type === 'system') - (a.type === 'system') ||
                    (b.priority || 0) - (a.priority || 0)
            )
            .slice(0, MAX_PER_SESSION)
            .map(m => ({
                id: m.id,
                visual: m.visual,
                lbl: m.lbl,
                title: m.title,
                desc: m.desc,
                cta: m.cta,
                href: m.href,
            }));
    }

    window.EvmCampaignModalMock = { resolveList };
})();