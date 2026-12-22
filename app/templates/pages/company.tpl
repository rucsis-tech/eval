{* S1 運営会社（表型・モック key: company／フォーカスレイアウト） *}
{extends file="layout/base_focus.tpl"}

{block name="extra_css"}
    <link rel="stylesheet" href="/css/pages/static.css">
{/block}

{block name="content"}
        <div class="page-head">
            <h1>運営会社</h1>
        </div>

        <div class="kv-wrap">
            <table class="kv">
                <tr><th>会社名</th><td>Mune Utility株式会社</td></tr>
                <tr><th>所在地</th><td>〒150-0021 東京都渋谷区恵比寿西2-4-8 ウィンド恵比寿ビル 8F</td></tr>
                <tr><th>事業内容</th><td>WEBサービスの企画・開発・運営<br>デザイン・プロダクトデザイン<br>人材採用・育成・マネジメント支援</td></tr>
                <tr><th>お問い合わせ</th><td>Eval MODEに関するお問い合わせは<a href="/inquiry/form">お問い合わせフォーム</a>より受け付けています</td></tr>
            </table>
        </div>
        <p class="note">※ 正式な表記は法務確認後に確定します。</p>
{/block}