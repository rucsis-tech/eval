{* ===================================================================
   templates/layout/base.tpl
   共通の通常レイアウト
   =================================================================== *}
<!DOCTYPE html>
<html lang="ja">
<head>
{include file="layout/head.tpl"}

{* キャンペーンモーダル用 *}
{if $show_campaign_modal|default:false}
<link rel="stylesheet" href="/css/partials/modal.css">
{/if}

{block name="extra_css"}{/block}
</head>
<body{if $body_page_class|default:'' != ''} class="{$body_page_class|escape:'html'}"{/if}>
    <div class="sp">

        {* 共通ヘッダー *}
        {include file="layout/header.tpl"}

        {* キャンペーンモーダル用 *}
        {if $show_campaign_modal|default:false}
        {include file="partials/modal.tpl"}
        {/if}

        {include file="layout/nav_pc.tpl"}
        {include file="layout/gnav.tpl"}

        {* メインコンテンツ *}
        {block name="content"}{/block}

        {* 共通フッター（表示するページのみ show_footer を true。未指定は非表示） *}
        {block name="footer"}
        {if $show_footer|default:false}
        {include file="layout/footer.tpl"}
        {/if}
        {/block}

        {if $show_reg_banner|default:false}
            {* 無料登録バナー：ログイン前のみ表示 *}
            {if empty($Smarty->Member->uid)}
                <div class="reg-banner" id="regBanner">
                    <span class="rb-ico"><svg viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6M22 11h-6"/></svg></span>
                    <div class="rb-text">
                        <p class="rb-main">無料会員登録でもっと便利に</p>
                        <p class="rb-sub">登録だけで<b>各種無料参考情報</b>が利用可能に</p>
                    </div>
                    <a class="rb-btn" href="/auth/entry">無料登録</a>
                    <span class="close" id="regClose" aria-label="閉じる">×</span>
                </div>
            {/if}
        {/if}

        {include file="layout/drawer.tpl"}
        {include file="partials/app_back.tpl"}

    </div>
    <script src="/js/common.js"></script>

    {* キャンペーンモーダル用（暫定: modal_data.js。DB 後は Smarty 描画のみで modal_data.js 省略可） *}
    {if $show_campaign_modal|default:false}
    <script src="/js/partials/modal_data.js"></script>
    <script src="/js/partials/modal.js"></script>
    {/if}

    {block name="scripts"}{/block}
</body>
</html>
