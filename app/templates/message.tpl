{* エラー用メッセージ *}
{extends file="layout/base_focus.tpl"}

{block name="extra_css"}
    <link rel="stylesheet" href="/css/pages/static.css">
{/block}

{block name="content"}
        <div class="page-head">
            <h1 class="FaC FwB Mb3">{$title}</h1>
        </div>

        <div class="kv-wrap">
            <p class="FaC Mb5">{$message}</p>

            {if isset($btn_link)}
                <a href="{$btn_link}"><button type="button" class="Btn Bc2 FwB Bs50">{$btn_text}</button></a>
            {/if}

        </div>
{/block}
