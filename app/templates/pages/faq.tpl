{* S5 よくある質問 *}
{extends file="layout/base_focus.tpl"}

{block name="extra_css"}
    <link rel="stylesheet" href="/css/pages/static.css">
    <link rel="stylesheet" href="/css/pages/faq.css?v=20261225">
{/block}

{block name="content"}
        <div class="page-head">
            <h1>よくある質問</h1>
            <p class="meta">FAQ</p>
        </div>

        <p class="faq-lead">お問い合わせの前に、よくいただくご質問をご確認ください。</p>

        <div class="faq-cats" id="faqCats">
            {foreach from=$faq_categories item=cat}
                <a href="#faq-{$cat.id|escape}" class="faq-jump">{$cat.name|escape}</a>
            {/foreach}
            <a href="#faq-price" class="faq-jump">料金プラン</a>
            <a href="#faq-feat" class="faq-jump">会員別の機能</a>
        </div>

        {foreach from=$faq_categories item=cat}
        <section class="faq-sec" id="faq-{$cat.id|escape}">
            <h2>{$cat.name|escape}</h2>
            {foreach from=$cat.items item=qa}
            <details class="qa">
                <summary>
                    <span class="mk">Q</span>
                    <span class="qt">{$qa.q|escape}</span>
                    <span class="chev">›</span>
                </summary>
                <div class="ans">{$qa.a_html nofilter}</div>
            </details>
            {/foreach}
        </section>
        {/foreach}

        <section class="faq-sec" id="faq-price">
            <h2>料金プラン</h2>
            <table class="price-tbl">
                <thead>
                    <tr><th>サブスク（月額）</th><th>対象</th><th>料金（税込）</th></tr>
                </thead>
                <tbody>
                    {foreach from=$faq_price_plans item=plan}
                    <tr>
                        <td>{$plan.name|escape}</td>
                        <td>{$plan.target|escape}</td>
                        <td class="num">
                            {if $plan.price_yen === null}
                                <small>準備中</small>
                            {else}
                                ¥{$plan.price_yen|number_format:0}<small>/月</small>
                            {/if}
                        </td>
                    </tr>
                    {/foreach}
                </tbody>
            </table>
            <p class="sec-note">※ 初月無料キャンペーン・招待コードの特典がある場合は、申込画面に適用後の料金を表示します。いつでも解約でき、解約後も期間の終わりまで利用できます。</p>
            <table class="price-tbl price-tbl-packs">
                <thead>
                    <tr><th>ポイントパック</th><th>ボーナス</th><th>価格（税込）</th></tr>
                </thead>
                <tbody>
                    {if $faq_price_packs|@count > 0}
                        {foreach from=$faq_price_packs item=pack}
                        <tr>
                            <td class="num pt" style="text-align:left">{($pack.buy_pt + $pack.bonus_pt)|number_format:0}pt</td>
                            <td>{if $pack.bonus_pt > 0}+{$pack.bonus_pt|number_format:0}pt{else}―{/if}</td>
                            <td class="num">¥{$pack.price_yen|number_format:0}</td>
                        </tr>
                        {/foreach}
                    {else}
                        <tr>
                            <td colspan="3" class="price-packs-empty">準備中（パックの種類・価格は、決まり次第こちらに掲載します）</td>
                        </tr>
                    {/if}
                </tbody>
            </table>
            <p class="sec-note">※ 1pt＝1円。有効期限は購入日から180日（キャンペーンパックは個別に表示）。購入後の払い戻しはできません。<br>
            ※ レースの解放に必要なポイント数は各レースの画面に、攻略ツールの価格は各商品ページに表示します。</p>
        </section>

        <section class="faq-sec" id="faq-feat">
            <h2>会員別の機能一覧</h2>
            <table class="feat-tbl">
                <thead>
                    <tr><th></th><th>非ログイン</th><th>無料会員</th><th>サブスク</th></tr>
                </thead>
                <tbody>
                    <tr><th>無料公開レースの好走確率・期待値</th><td class="ok">○</td><td class="ok">○</td><td class="ok">○</td></tr>
                    <tr><th>通常レースの好走確率・期待値</th><td class="no">－</td><td>チケット<br>またはポイント</td><td class="ok">○</td></tr>
                    <tr><th>チケット対象外レース（重賞など）</th><td class="no">－</td><td>ポイント</td><td class="ok">○</td></tr>
                    <tr><th>サブスク限定レース</th><td class="no">－</td><td class="no">－</td><td>対象プラン</td></tr>
                    <tr><th>的中確率シミュレーション</th><td>見られるレースのみ</td><td>見られるレースのみ</td><td class="ok">○</td></tr>
                    <tr><th>WIN5的中確率シミュレーション</th><td class="no">－</td><td>組み合わせの<br>的中確率のみ</td><td class="ok">○</td></tr>
                    <tr><th>好走確率ランキング</th><td>一部</td><td>一部</td><td>全頭</td></tr>
                    <tr><th>予想印の入力・保存</th><td class="no">－</td><td class="ok">○</td><td class="ok">○</td></tr>
                    <tr><th>攻略ツールの購入（ポイント）</th><td class="no">－</td><td class="ok">○</td><td class="ok">○</td></tr>
                    <tr><th>的中実績・トピックス・開催日程</th><td class="ok">○</td><td class="ok">○</td><td class="ok">○</td></tr>
                </tbody>
            </table>
            <p class="sec-note">※ 無料会員には毎日 無料チケットを付与。サブスクの対象レースは加入プラン（中央・地方）によって異なります。</p>
        </section>

        <div class="faq-contact">
            <p>解決しない場合は、お問い合わせフォームからご連絡ください。<br>通常2〜3営業日以内に返信します。</p>
            <a href="/inquiry/form">お問い合わせ</a>
        </div>
{/block}

{block name="scripts"}
    <script src="/js/pages/faq.js?v=20261225"></script>
{/block}