{* P3 商品詳細 — コンテンツ形式は PHP が content_tpl で指定（今回: local = ①地方 好走確率） *}
{extends file="layout/base.tpl"}

{block name="extra_css"}
    <link rel="stylesheet" href="/css/tools/tools_detail.css">
{/block}

{block name="content"}
    <div class="pc-wrap pc-item pc-grid"
         id="toolsDetailRoot"
         data-tool-type="{$tool_type|escape}"
         data-tool-id="{$tool_id|escape}"
         data-content-tpl="{$content_tpl|escape}"
         data-member-type="{$member_type|escape}"
         data-price-type="{$price_type|escape}"
         data-venue="{$local_venue_idx}"
         data-race-bango="{$local_race_bango}"
         data-user-point="{$user_point}"
         data-is-login="{if $is_login}1{else}0{/if}">

        <div class="g-full">
            <div class="back-bar"><a href="/tools/tools_top"><span class="ar">‹</span> おすすめ攻略ツール一覧へ</a></div>
        </div>

        <div class="g-main">
            {* 商品ヘッダー・説明は JS のモック商品データで描画（本番は Smarty + DB） *}
            <div class="prod-head">
                <span class="p-cat" id="catLabel"></span><span class="p-new" id="prodNew" hidden>NEW</span>
                <h1 id="prodName"></h1>
                <div class="p-meta" id="prodMeta"></div>
            </div>

            <div class="price-band" id="priceBand"></div>

            <p class="desc" id="prodDesc"></p>
            <div class="desc-points">
                <p class="dp-t">この商品でわかること</p>
                <ul id="prodPoints"></ul>
            </div>

            <div class="sec-title">
                <h2 id="ctTitle"></h2>
                <span class="en">CONTENTS</span>
                <span class="fresh" id="ctFresh"></span>
            </div>
            <div id="contentArea"></div>
        </div>

        <div class="g-side">
            <div class="cta-wrap" id="ctaWrap"></div>
        </div>

        <div class="g-full g-after">
            <p class="note" id="footNote"></p>

            {* 購入シート（pt / 場別購入は将来。freebie モックでは未使用） *}
            <div class="sheet-ov" id="sheetOv">
                <div class="sheet" id="sheet"></div>
            </div>
        </div>

    </div>
{/block}

{block name="scripts"}
    <script src="/js/tools/tools_detail.js"></script>
{/block}