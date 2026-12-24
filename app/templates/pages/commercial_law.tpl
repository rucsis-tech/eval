{* S4 特定商取引法に基づく表示（表型・モック key: tokusho／フォーカスレイアウト） *}
{extends file="layout/base_focus.tpl"}

{block name="extra_css"}
    <link rel="stylesheet" href="/css/pages/static.css">
{/block}

{block name="content"}
        <div class="page-head">
            <h1>特定商取引法に基づく表示</h1>
        </div>

        <div class="kv-wrap">
            <table class="kv">
                <tr><th>販売事業者</th><td>Mune Utility株式会社</td></tr>
                <tr><th>運営責任者</th><td>代表取締役 宗村 亮平</td></tr>
                <tr><th>所在地</th><td>〒150-0021 東京都渋谷区恵比寿西2-4-8 ウィンド恵比寿ビル 8F</td></tr>
                <tr><th>電話番号</th><td>ご請求があれば遅滞なく開示します</td></tr>
                <tr><th>お問い合わせ</th><td><a href="/inquiry/form">お問い合わせフォーム</a>より受け付けています</td></tr>
                <tr><th>販売価格</th><td>各商品・プランの申込画面に表示（すべて税込）</td></tr>
                <tr><th>支払方法</th><td>クレジットカード／Apple Pay／Google Pay／キャリア決済</td></tr>
                <tr><th>提供時期</th><td>決済完了後、直ちに利用できます</td></tr>
                <tr><th>返品・キャンセル</th><td>デジタルコンテンツの性質上、決済完了後の返金はできません。サブスクはいつでも解約でき、期間満了まで利用できます</td></tr>
                <tr><th>動作環境</th><td>推奨環境ページをご確認ください</td></tr>
            </table>
        </div>
        <p class="note">※ 正式な表記は法務確認後に確定します。</p>
{/block}